<?php
declare(strict_types=1);

namespace app\utils;

/** Construit les adresses de la liste en conservant les critères dans l'URL. */
final class Liste
{
	/**
	 * @param array<string,mixed> $criteres critères actuels
	 * @param array<string,mixed> $changes  critères à modifier
	 */
	public static function url(array $criteres, array $changes = []): string
	{
		$params = array_merge($criteres, $changes);
		if ((int) ($params['page'] ?? 1) <= 1) {
			unset($params['page']);
		}
		$params = array_filter($params, fn($v) => $v !== null && $v !== '');
		return '/' . ($params ? '?' . http_build_query($params) : '');
	}
}
