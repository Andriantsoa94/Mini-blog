<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\PasswordResetModel;
use app\utils\Flash;
use app\utils\FormGuard;
use app\utils\I18n;
use app\utils\Liens;
use app\utils\Mailer;
use Flight;

class PasswordResetController
{
    /** Au plus 3 demandes par adresse et par 15 minutes. */
    public const MAX_DEMANDES = 3;
    public const FENETRE = 900;

    public const MESSAGE_ENVOI = "Si ce compte existe, un lien vient d'être envoyé.";

    public function __construct()
    {
        LoginController::demarrerSession();
    }

    public function demande(): void
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            $saisie = Flash::prendre('saisie') ?? [];
            Flight::render('mdp_oublie', [
                'error' => Flash::prendre('erreur'),
                'email' => $saisie['email'] ?? '',
            ]);
            return;
        }

        $email = is_string($request->data->email) ? trim($request->data->email) : '';

        if (!FormGuard::verifierJeton('mdp_oublie', $request->data->_token ?? null)) {
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', ['email' => $email]);
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $check = FormGuard::valider('mdp_oublie', ['email' => $email]);
        if ($check['erreurs'] !== []) {
            Flash::erreurs($check['erreurs'], $check['valeurs']);
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $email = mb_strtolower($email);

        try {
            $model = new PasswordResetModel(Flight::db());

            $depuis = time() - self::FENETRE;
            if ($model->compterDemandes($email, $depuis) >= self::MAX_DEMANDES) {
                $reste = $model->premiereDemande($email, $depuis) + self::FENETRE - time();
                $minutes = max(1, (int) ceil($reste / 60));
                Flash::erreur(I18n::t('Trop de demandes. Réessayez dans {n} minute(s).', ['n' => $minutes]), ['email' => $email]);
                Flight::redirect('/mot-de-passe-oublie');
                return;
            }
            // Comptée même si l'adresse n'existe pas : la limite ne révèle rien sur les comptes.
            $model->enregistrerDemande($email, (string) $request->ip);

            $user = $model->trouverUtilisateurParEmail($email);
            if ($user !== false) {
                $brut = bin2hex(random_bytes(32));
                $model->creer((int) $user['id'], hash('sha256', $brut), time() + PasswordResetModel::DUREE);
                $lien = Liens::absolu('/reinitialiser/' . $brut);
                $corps = "Bonjour {$user['nom']},\n\n"
                    . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 30 minutes, usage unique) :\n"
                    . $lien . "\n\n"
                    . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.";
                if (!Mailer::envoyer($email, 'Réinitialisation de votre mot de passe', $corps)) {
                    error_log('Réinitialisation : e-mail non écrit pour ' . $email);
                }
            }
        } catch (\Throwable $e) {
            // Un échec ne doit pas révéler si le compte existe : même message dans tous les cas.
            error_log('Réinitialisation : ' . $e->getMessage());
        }

        Flash::succes(self::MESSAGE_ENVOI);
        Flight::redirect('/login');
    }

    public const MESSAGE_LIEN_INVALIDE = 'Ce lien est invalide ou a expiré. Faites une nouvelle demande.';

    /** Page du nouveau mot de passe : GET affiche le formulaire, POST l'enregistre. */
    public function nouveau(string $token): void
    {
        $request = Flight::request();
        // Le jeton est dans l'URL : ne jamais le transmettre dans l'en-tête Referer.
        Flight::response()->header('Referrer-Policy', 'no-referrer');

        $ligne = false;
        try {
            $model = new PasswordResetModel(Flight::db());
            $ligne = $model->trouver(hash('sha256', $token));
        } catch (\Throwable $e) {
            error_log('Réinitialisation : ' . $e->getMessage());
        }

        if ($ligne === false || $ligne['used_at'] !== null || (int) $ligne['expires_at'] <= time()) {
            Flash::erreur(self::MESSAGE_LIEN_INVALIDE);
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $retour = '/reinitialiser/' . $token;

        if ($request->method === 'GET') {
            Flash::prendre('saisie');
            Flight::render('reinitialiser', [
                'error' => Flash::prendre('erreur'),
                'token' => $token,
            ]);
            return;
        }

        $pwd = is_string($request->data->pwd) ? $request->data->pwd : '';
        $confirmation = is_string($request->data->pwd_confirm) ? $request->data->pwd_confirm : '';

        if (!FormGuard::verifierJeton('reinit', $request->data->_token ?? null)) {
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.');
            Flight::redirect($retour);
            return;
        }

        $check = FormGuard::valider('reinit', ['pwd' => $pwd, 'pwd_confirm' => $confirmation]);
        $erreurs = $check['erreurs'];
        if (!isset($erreurs['pwd']) && !isset($erreurs['pwd_confirm']) && !hash_equals($pwd, $confirmation)) {
            $erreurs['pwd_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        if ($erreurs !== []) {
            Flash::erreurs($erreurs);
            Flight::redirect($retour);
            return;
        }

        try {
            $ok = $model->reinitialiser((int) $ligne['id'], (int) $ligne['user_id'], password_hash($pwd, PASSWORD_DEFAULT));
        } catch (\Throwable $e) {
            error_log('Réinitialisation : ' . $e->getMessage());
            Flash::erreur('Réinitialisation impossible, réessayez.');
            Flight::redirect($retour);
            return;
        }

        if (!$ok) {
            Flash::erreur(self::MESSAGE_LIEN_INVALIDE);
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        Flash::succes('Mot de passe modifié. Connectez-vous.');
        Flight::redirect('/login');
    }
}
