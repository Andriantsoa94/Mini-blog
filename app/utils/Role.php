<?php
declare(strict_types=1);

namespace app\utils;

final class Role
{
	public const ADMIN  = 1;
	public const CLIENT = 2;

	public const LIBELLES = [
		self::ADMIN  => 'admin',
		self::CLIENT => 'client',
	];

	public static function estAdmin(?array $user): bool
	{
		return $user !== null && (int) ($user['idType'] ?? 0) === self::ADMIN;
	}
}
