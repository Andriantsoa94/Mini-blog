<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\utils\Flash;
use app\utils\Liens;
use app\utils\Mailer;
use Flight;
use PDO;

class VerificationEmailController
{
    public const MESSAGE_LIEN_INVALIDE = 'Ce lien est invalide ou a expiré. Demandez-en un nouveau depuis votre profil.';

    public function __construct()
    {
        LoginController::demarrerSession();
    }

    /**
     * Crée un jeton et écrit l'e-mail de vérification (via Mailer) à l'adresse donnée.
     * Utilisé à l'inscription, au renvoi et au changement d'adresse.
     */
    public static function envoyerLien(PDO $db, int $userId, string $nom, string $adresse, bool $changement = false): bool
    {
        $brut = bin2hex(random_bytes(32));
        (new EmailVerificationModel($db))->creer($userId, hash('sha256', $brut), time() + EmailVerificationModel::DUREE);
        $lien = Liens::absolu('/verifier-email/' . $brut);

        $intro = $changement
            ? 'Pour confirmer votre nouvelle adresse e-mail, ouvrez ce lien'
            : 'Pour vérifier votre adresse e-mail, ouvrez ce lien';
        $corps = "Bonjour $nom,\n\n"
            . "$intro (valable 24 heures, usage unique) :\n"
            . $lien . "\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.";

        return Mailer::envoyer($adresse, $changement ? 'Confirmez votre nouvelle adresse e-mail' : 'Vérifiez votre adresse e-mail', $corps);
    }

    /** GET /verifier-email/@token : le lien reçu par e-mail. */
    public function verifier(string $token): void
    {
        // Le jeton est dans l'URL : ne jamais le transmettre dans l'en-tête Referer.
        Flight::response()->header('Referrer-Policy', 'no-referrer');

        try {
            $model = new EmailVerificationModel(Flight::db());
            $ligne = $model->trouver(hash('sha256', $token));
            $resultat = $ligne === false
                ? 'invalide'
                : $model->confirmer((int) $ligne['id'], (int) $ligne['user_id']);
        } catch (\Throwable $e) {
            error_log('Vérification e-mail : ' . $e->getMessage());
            $resultat = 'erreur';
        }

        if ($resultat === 'ok') {
            Flash::succes('Adresse e-mail vérifiée.');
        } elseif ($resultat === 'prise') {
            Flash::erreur('Cette adresse e-mail est déjà utilisée par un autre compte.');
        } elseif ($resultat === 'erreur') {
            Flash::erreur('Vérification impossible, réessayez.');
        } else {
            Flash::erreur(self::MESSAGE_LIEN_INVALIDE);
        }
        Flight::redirect(isset($_SESSION['user']['id']) ? '/profil' : '/login');
    }
}
