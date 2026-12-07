<?php
declare(strict_types=1);

namespace app\utils;

use app\controllers\LoginController;

final class Csrf
{
	public const CHAMP = 'csrf';

	public static function jeton(): string
	{
		LoginController::demarrerSession();
		if (empty($_SESSION[self::CHAMP]) || !is_string($_SESSION[self::CHAMP])) {
			$_SESSION[self::CHAMP] = bin2hex(random_bytes(32));
		}
		return $_SESSION[self::CHAMP];
	}

	public static function champ(): string
	{
		return '<input type="hidden" name="' . self::CHAMP . '" value="' . htmlspecialchars(self::jeton()) . '">';
	}

	public static function valide(mixed $recu): bool
	{
		LoginController::demarrerSession();
		$attendu = $_SESSION[self::CHAMP] ?? null;
		return is_string($attendu) && $attendu !== '' && is_string($recu) && hash_equals($attendu, $recu);
	}

	public static function renouveler(): void
	{
		unset($_SESSION[self::CHAMP]);
	}
}
