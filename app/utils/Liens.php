<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Liens absolus placés dans les e-mails.
 * Le domaine vient de la configuration (variable d'environnement APP_URL), jamais de l'en-tête Host,
 * qu'un attaquant peut falsifier pour faire envoyer un lien piégé à la victime.
 */
final class Liens
{
	public const URL_PAR_DEFAUT = 'http://localhost:8000';

	public static function absolu(string $chemin): string
	{
		$base = getenv('APP_URL');
		if (!is_string($base) || $base === '') {
			$base = self::URL_PAR_DEFAUT;
		}
		return rtrim($base, '/') . '/' . ltrim($chemin, '/');
	}
}
