<?php
declare(strict_types=1);

namespace app\utils;

final class Liste
{
	public static function url(array $criteres, array $changes = [], string $base = '/'): string
	{
		$params = array_merge($criteres, $changes);
		if ((int) ($params['page'] ?? 1) <= 1) {
			unset($params['page']);
		}
		$tri = $params['tri'] ?? 'recent';
		if (($params['ordre'] ?? null) === ($tri === 'recent' ? 'desc' : 'asc')) {
			unset($params['ordre']);
		}
		if ($tri === 'recent') {
			unset($params['tri']);
		}
		$params = array_filter($params, fn($v) => $v !== null && $v !== '');
		return $base . ($params ? '?' . http_build_query($params) : '');
	}
}
