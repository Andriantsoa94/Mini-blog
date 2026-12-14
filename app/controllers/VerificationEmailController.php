<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\utils\Flash;
use app\utils\I18n;
use app\utils\Liens;
use app\utils\Mailer;
use Flight;
use PDO;

class VerificationEmailController
{
    /** Au plus 3 envois par compte et par 15 minutes (inscription, renvoi et changement d'adresse). */
    public const MAX_ENVOIS = 3;
    public const FENETRE = 900;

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

    /**
     * Refuse l'envoi si la limite est atteinte : renvoie le message d'erreur à afficher, ou null si l'envoi est permis.
     */
    public static function limiteAtteinte(PDO $db, int $userId): ?string
    {
        $model = new EmailVerificationModel($db);
        $depuis = time() - self::FENETRE;
        if ($model->compterEnvois($userId, $depuis) < self::MAX_ENVOIS) {
            return null;
        }
        $reste = $model->premierEnvoi($userId, $depuis) + self::FENETRE - time();
        $minutes = max(1, (int) ceil($reste / 60));
        return I18n::t('Trop de demandes. Réessayez dans {n} minute(s).', ['n' => $minutes]);
    }

    /** POST /verifier-email/renvoyer : renvoie le lien à l'adresse à vérifier (ou à la nouvelle adresse en attente). */
    public function renvoyer(): void
    {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $db = Flight::db();

        $stmt = $db->prepare('SELECT nom, email, email_verified_at, pending_email FROM user WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $adresse = $user === false ? '' : (string) ($user['pending_email'] ?? '');
        $changement = $adresse !== '';
        if ($user !== false && !$changement && $user['email_verified_at'] === null) {
            $adresse = (string) ($user['email'] ?? '');
        }

        if ($user === false || $adresse === '') {
            Flash::succes('Votre adresse e-mail est déjà vérifiée.');
            Flight::redirect('/profil');
            return;
        }

        $limite = self::limiteAtteinte($db, $userId);
        if ($limite !== null) {
            Flash::erreur($limite);
            Flight::redirect('/profil');
            return;
        }

        try {
            $ok = self::envoyerLien($db, $userId, (string) $user['nom'], $adresse, $changement);
        } catch (\Throwable $e) {
            error_log('Renvoi du lien de vérification : ' . $e->getMessage());
            $ok = false;
        }

        if ($ok) {
            Flash::succes(I18n::t("Un nouveau lien vient d'être envoyé à {adresse}.", ['adresse' => $adresse]));
        } else {
            Flash::erreur('Envoi impossible, réessayez.');
        }
        Flight::redirect('/profil');
    }
}
