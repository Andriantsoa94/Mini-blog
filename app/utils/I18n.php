<?php
declare(strict_types=1);

namespace app\utils;

use app\models\PreferenceModel;
use Flight;

final class I18n
{
    private static ?array $preferences = null;

    private static array $textes = [];

    public static function preferences(): array
    {
        if (self::$preferences === null) {
            $userId = (int) ($_SESSION['user']['id'] ?? 0);
            self::$preferences = PreferenceModel::DEFAUTS;
            if ($userId > 0) {
                try {
                    self::$preferences = (new PreferenceModel(Flight::db()))->get($userId);
                } catch (\PDOException $e) {
                    error_log('Préférences : ' . $e->getMessage());
                }
            }
        }
        return self::$preferences;
    }

    public static function oublier(): void
    {
        self::$preferences = null;
    }

    public static function langue(): string
    {
        return self::preferences()['langue'];
    }

    public static function notifications(): bool
    {
        return self::preferences()['notifications'];
    }

    public static function t(string $cle, array $parametres = []): string
    {
        $texte = self::textes(self::langue())[$cle] ?? self::textes('fr')[$cle] ?? $cle;
        $remplacements = [];
        foreach ($parametres as $nom => $valeur) {
            $remplacements['{' . $nom . '}'] = (string) $valeur;
        }
        return strtr($texte, $remplacements);
    }

    private static function textes(string $langue): array
    {
        if (!isset(self::$textes[$langue])) {
            $fichier = __DIR__ . '/../lang/' . $langue . '.php';
            self::$textes[$langue] = isset(PreferenceModel::LANGUES[$langue]) && is_file($fichier) ? require $fichier : [];
        }
        return self::$textes[$langue];
    }
}

