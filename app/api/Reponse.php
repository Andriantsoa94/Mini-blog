<?php
declare(strict_types=1);

namespace app\api;

use Flight;

final class Reponse
{
    public static function ok(mixed $donnees, int $code = 200): void
    {
        Flight::json($donnees, $code);
    }

    public static function erreur(string $message, int $code = 400): void
    {
        Flight::json(['erreur' => $message], $code);
    }
}
