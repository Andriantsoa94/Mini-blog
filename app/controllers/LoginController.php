<?php

namespace app\controllers;

use app\models\LoginModel;
use app\utils\Flash;
use app\utils\Role;
use Flight;
use Flight\Engine;

class LoginController
{
    const DUREE_SESSION = 60 * 30;
    const MAX_TENTATIVES = 5;
    const DUREE_BLOCAGE = 60 * 15;
    const PWD_MIN = 8;

    public function __construct()
    {
        self::demarrerSession();
    }

    public static function demarrerSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', (string) self::DUREE_SESSION);
            session_set_cookie_params([
                'lifetime' => self::DUREE_SESSION,
                'path'     => '/',
                'httponly' => true,   // cookie illisible en JavaScript
                'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', // HTTPS uniquement si le site l'utilise
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function login()
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            $error = Flash::prendre('erreur') ?? (isset($request->query->expire)
                ? 'Votre session a expiré, veuillez vous reconnecter.'
                : null);
            $saisie = Flash::prendre('saisie') ?? [];
            Flight::render('login', ['error' => $error, 'nom' => $saisie['nom'] ?? '']);
            return;
        }

        $nom = trim($request->data->nom ?? '');
        $pwd = $request->data->pwd ?? '';

        if ($nom === '' || $pwd === '') {
            Flash::erreur('Veuillez remplir tous les champs.', ['nom' => $nom]);
            Flight::redirect('/login');
            return;
        }

        $model  = new LoginModel(Flight::db());
        $ip     = $request->ip;
        $depuis = time() - self::DUREE_BLOCAGE;

        if ($model->compterTentatives($nom, $ip, $depuis) >= self::MAX_TENTATIVES) {
            $reste   = $model->premiereTentative($nom, $ip, $depuis) + self::DUREE_BLOCAGE - time();
            $minutes = max(1, (int) ceil($reste / 60));
            Flash::erreur("Trop de tentatives. Réessayez dans {$minutes} minute(s).", ['nom' => $nom]);
            Flight::redirect('/login');
            return;
        }

        $user = $model->login($nom, $pwd);

        if ($user === false) {
            $model->ajouterTentative($nom, $ip);
            $restantes = self::MAX_TENTATIVES - $model->compterTentatives($nom, $ip, $depuis);
            $error = $restantes > 0
                ? "Nom ou mot de passe incorrect. Il vous reste {$restantes} tentative(s)."
                : 'Trop de tentatives. Réessayez dans ' . (self::DUREE_BLOCAGE / 60) . ' minute(s).';
            Flash::erreur($error, ['nom' => $nom]);
            Flight::redirect('/login');
            return;
        }

        $model->effacerTentatives($nom, $ip);

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['expire_le']  = time() + self::DUREE_SESSION;

        // Retour à la page demandée avant la connexion (adresse interne uniquement)
        $retour = $_SESSION['retour'] ?? '/';
        unset($_SESSION['retour']);
        if (!is_string($retour) || !str_starts_with($retour, '/') || str_starts_with($retour, '//')) {
            $retour = '/';
        }
        Flight::redirect($retour);
    }

    public function register()
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            $saisie = Flash::prendre('saisie') ?? [];
            Flight::render('register', ['error' => Flash::prendre('erreur'), 'nom' => $saisie['nom'] ?? '']);
            return;
        }

        $nom      = trim($request->data->nom ?? '');
        $pwd      = $request->data->pwd ?? '';

        // Validation côté serveur (l'attribut minlength du formulaire se contourne facilement)
        $error = null;
        if ($nom === '' || mb_strlen($nom) > 50) {
            $error = 'Le nom est obligatoire (50 caractères maximum).';
        } elseif (mb_strlen($pwd) < self::PWD_MIN) {
            $error = 'Le mot de passe doit contenir au moins ' . self::PWD_MIN . ' caractères.';
        }
        if ($error !== null) {
            Flash::erreur($error, ['nom' => $nom]);
            Flight::redirect('/register');
            return;
        }

        $model = new LoginModel(Flight::db());

        if ($model->nomExiste($nom)) {
            Flash::erreur('Ce nom n\'est pas disponible, choisissez-en un autre.', ['nom' => $nom]);
            Flight::redirect('/register');
            return;
        }

        try {
            // Le rôle est fixé par le serveur : un champ "idType" ou "role"
            // ajouté au formulaire par le client est ignoré.
            $model->createUser($nom, $pwd, Role::CLIENT);
            Flash::succes('Compte créé, vous pouvez vous connecter.');
        } catch (\Throwable $e) {
            // Détail technique dans les logs, message neutre pour l'utilisateur
            error_log('Inscription impossible : ' . $e->getMessage());
            Flash::erreur('L\'inscription a échoué, veuillez réessayer.', ['nom' => $nom]);
            Flight::redirect('/register');
            return;
        }

        Flight::redirect('/login');
    }

    public function logout()
    {
        $_SESSION = [];
        session_destroy();
        Flight::redirect('/login');
    }
}
