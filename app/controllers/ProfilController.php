<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\ProfilModel;
use app\utils\Flash;
use app\utils\FormGuard;
use Flight;

class ProfilController
{
    public function index(): void
    {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $model = new ProfilModel(Flight::db());
        $profil = $model->getById($userId);
        if (!$profil) {
            Flight::notFound();
            return;
        }

        $request = Flight::request();
        if ($request->method === 'GET') {
            Flight::render('profil', [
                'profil'  => $profil,
                'valeurs' => Flash::prendre('saisie') ?? $profil,
            ]);
            return;
        }

        $data = $request->data;

        // Refuser explicitement toute tentative d'injection de rôle depuis le profil
        if ($data->role !== null || $data->idType !== null) {
            Flight::halt(403, Flight::view()->fetch('403', [
                'message' => 'Modification du rôle interdite depuis le profil.',
            ]));
            return;
        }

        $payload = [
            'nom'         => is_string($data->nom) ? trim($data->nom) : '',
            'email'       => is_string($data->email) ? mb_strtolower(trim($data->email)) : '',
            'ancien_pwd'  => is_string($data->ancien_pwd) ? $data->ancien_pwd : '',
            'nouveau_pwd' => is_string($data->nouveau_pwd) ? $data->nouveau_pwd : '',
        ];

        if (!FormGuard::verifierJeton('profil_form', $data->_token ?? null)) {
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', [
                'nom' => $payload['nom'],
                'email' => $payload['email'],
            ]);
            Flight::redirect('/profil');
            return;
        }

        $check = FormGuard::valider('profil_form', $payload);
        $erreurs = $check['erreurs'];

        if (!isset($erreurs['nom']) && $model->nomPris($payload['nom'], $userId)) {
            $erreurs['nom'] = 'Ce nom est déjà utilisé.';
        }

        if (!isset($erreurs['email']) && $payload['email'] !== '' && $model->emailPris($payload['email'], $userId)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($payload['nouveau_pwd'] !== '') {
            if ($payload['ancien_pwd'] === '') {
                $erreurs['ancien_pwd'] = "Saisissez votre ancien mot de passe pour le modifier.";
            } elseif (!$model->verifierMotDePasse($userId, $payload['ancien_pwd'])) {
                $erreurs['ancien_pwd'] = 'Ancien mot de passe incorrect.';
            }
        }

        if ($erreurs !== []) {
            Flash::erreurs($erreurs, $check['valeurs']);
            Flight::redirect('/profil');
            return;
        }

        try {
            $model->updateProfil(
                $userId,
                $payload['nom'],
                $payload['email'],
                $payload['nouveau_pwd'] !== '' ? $payload['nouveau_pwd'] : null
            );
        } catch (\PDOException $e) {
            error_log('Mise à jour profil : ' . $e->getMessage());
            Flash::erreur('Enregistrement impossible. Réessayez.', $check['valeurs']);
            Flight::redirect('/profil');
            return;
        }

        $_SESSION['user']['nom'] = $payload['nom'];
        Flash::succes('Profil mis à jour.');
        Flight::redirect('/profil');
    }
}
