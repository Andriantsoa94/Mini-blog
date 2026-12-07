<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Seul endroit où les rôles sont définis.
 * Deux rôles suffisent : ajouter un rôle = l'ajouter ici ET dans database/base.sql.
 */
final class Role
{
	public const ADMIN  = 1;
	public const CLIENT = 2;

	public const LIBELLES = [
		self::ADMIN  => 'admin',
		self::CLIENT => 'client',
	];

	/** @param array<string,mixed>|null $user utilisateur en session */
	public static function estAdmin(?array $user): bool
	{
		return $user !== null && (int) ($user['idType'] ?? 0) === self::ADMIN;
	}
}
