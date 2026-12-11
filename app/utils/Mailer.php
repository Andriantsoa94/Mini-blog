<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Envoi d'e-mails simulé : pas de serveur SMTP en démonstration.
 * Chaque message est ajouté à la fin de app/log/mails.log (dossier ignoré par git).
 */
final class Mailer
{
    public static function fichier(): string
    {
        return __DIR__ . '/../log/mails.log';
    }

    /** Renvoie true si le message a bien été écrit dans le fichier. */
    public static function envoyer(string $destinataire, string $sujet, string $corps): bool
    {
        $dossier = dirname(self::fichier());
        if (!is_dir($dossier) && !mkdir($dossier, 0775, true)) {
            return false;
        }

        $message = "==========\n"
            . 'Date : ' . date('d/m/Y H:i:s') . "\n"
            . "À : $destinataire\n"
            . "Sujet : $sujet\n\n"
            . $corps . "\n\n";

        return file_put_contents(self::fichier(), $message, FILE_APPEND | LOCK_EX) !== false;
    }
}
