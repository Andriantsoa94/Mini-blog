<?php
declare(strict_types=1);

namespace app\utils;

final class Flash
{
	public static function erreur(string $message, array $saisie = []): void
	{
		$_SESSION['flash']['erreur'] = $message;
		$_SESSION['flash']['saisie'] = $saisie;
	}

	public static function erreurs(array $erreurs, array $saisie = []): void
	{
		$_SESSION['flash']['erreurs'] = $erreurs;
		$_SESSION['flash']['saisie'] = $saisie;
	}

	public static function prendreErreurs(): array
	{
		$erreurs = $_SESSION['flash']['erreurs'] ?? [];
		unset($_SESSION['flash']['erreurs']);
		return is_array($erreurs) ? $erreurs : [];
	}

	public static function succes(string $message): void
	{
		$_SESSION['flash']['succes'] = $message;
	}

	public static function prendre(string $cle): mixed
	{
		$valeur = $_SESSION['flash'][$cle] ?? null;
		unset($_SESSION['flash'][$cle]);
		return $valeur;
	}
}
