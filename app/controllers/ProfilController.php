<?php

namespace app\controllers;

use app\models\LoginModel;
use app\utils\Csrf;
use app\utils\Flash;
use Flight;

class ProfilController
{
    public function afficher()
    {
        $profil = (new LoginModel(Flight::db()))->getProfil((int) $_SESSION['user']['id']);

        Flight::render('profil', [
            'profil' => $profil,
            'error'  => Flash::prendre('erreur'),
            'pwdMin' => LoginController::PWD_MIN,
        ]);
    }

    public function changerMotDePasse()
    {
        $request = Flight::request();
        $model   = new LoginModel(Flight::db());
        $user    = $_SESSION['user'];
        $ip      = $request->ip;
        $depuis  = time() - LoginController::DUREE_BLOCAGE;

        $ancien       = $request->data->ancien ?? '';
        $nouveau      = $request->data->nouveau ?? '';
        $confirmation = $request->data->confirmation ?? '';

        $error = null;
        if (!is_string($ancien) || !is_string($nouveau) || !is_string($confirmation)
            || $ancien === '' || $nouveau === '' || $confirmation === '') {
            $error = 'Veuillez remplir tous les champs.';
        } elseif ($model->compterTentatives($user['nom'], $ip, $depuis) >= LoginController::MAX_TENTATIVES) {
            $error = 'Trop de tentatives. Réessayez dans ' . (LoginController::DUREE_BLOCAGE / 60) . ' minute(s).';
        } elseif (!$model->verifierMotDePasse($user['id'], $ancien)) {
            $model->ajouterTentative($user['nom'], $ip);
            $error = 'Mot de passe actuel incorrect.';
        } elseif (mb_strlen($nouveau) < LoginController::PWD_MIN) {
            $error = 'Nouveau mot de passe : ' . LoginController::PWD_MIN . ' caractères minimum.';
        } elseif ($nouveau !== $confirmation) {
            $error = 'La confirmation ne correspond pas.';
        } elseif ($nouveau === $ancien) {
            $error = "Le nouveau mot de passe doit être différent de l'ancien.";
        }

        if ($error !== null) {
            Flash::erreur($error);
            Flight::redirect('/profil');
            return;
        }

        $model->updatePassword($user['id'], $nouveau);
        $model->effacerTentatives($user['nom'], $ip);

        $jeton = $_COOKIE['auth_token'] ?? '';
        $model->revoquerAutresJetons($user['id'], hash('sha256', is_string($jeton) ? $jeton : ''));

        session_regenerate_id(true);
        Csrf::renouveler();

        Flash::succes('Mot de passe modifié. Vos autres sessions sont déconnectées.');
        Flight::redirect('/profil');
    }
}
