<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Messages « flash » : stockés en session le temps d'une redirection.
 * Permet le modèle Post/Redirect/Get : après un POST on redirige toujours,
 * donc rafraîchir la page ne renvoie pas le formulaire et ne perd pas l'état.
 */
final class Flash
{
	/** @param array<string,mixed> $saisie valeurs à réafficher dans le formulaire (jamais le mot de passe) */
	public static function erreur(string $message, array $saisie = []): void
	{
		$_SESSION['flash']['erreur'] = $message;
		$_SESSION['flash']['saisie'] = $saisie;
	}

	public static function succes(string $message): void
	{
		$_SESSION['flash']['succes'] = $message;
	}

	/** Lit une valeur et la supprime (elle ne s'affiche qu'une fois). */
	public static function prendre(string $cle): mixed
	{
		$valeur = $_SESSION['flash'][$cle] ?? null;
		unset($_SESSION['flash'][$cle]);
		return $valeur;
	}
}
