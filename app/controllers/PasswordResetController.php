<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\PasswordResetModel;
use app\utils\Flash;
use app\utils\FormGuard;
use app\utils\Liens;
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
                Flash::erreur("Trop de demandes. Réessayez dans {$minutes} minute(s).", ['email' => $email]);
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
                // Provisoire : remplacé par Mailer::envoyer() en A5.
                error_log('Lien de réinitialisation pour ' . $email . ' : ' . $lien);
                // Pour tester : le dernier lien est aussi dans app/log/dernier-lien.txt (une seule ligne).
                $dossier = dirname(__DIR__) . '/log';
                if (is_dir($dossier) || mkdir($dossier, 0775, true)) {
                    file_put_contents($dossier . '/dernier-lien.txt', $lien . PHP_EOL, LOCK_EX);
                }
            }
        } catch (\Throwable $e) {
            // Un échec ne doit pas révéler si le compte existe : même message dans tous les cas.
            error_log('Réinitialisation : ' . $e->getMessage());
        }

        Flash::succes(self::MESSAGE_ENVOI);
        Flight::redirect('/login');
    }
}
