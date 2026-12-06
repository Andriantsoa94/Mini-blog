<?php

namespace app\controllers;

use app\models\LoginModel;
use Flight;
use Flight\Engine;

class LoginController
{
    const ROLE_CLIENT = 2;
    const DUREE_SESSION = 60 * 30; // 30 minutes d'inactivité

    public function __construct()
    {
        self::demarrerSession();
    }

    /**
     * Démarre la session avec une durée de vie limitée (cookie + serveur).
     * Les paramètres doivent être définis AVANT session_start().
     */
    public static function demarrerSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', (string) self::DUREE_SESSION);
            session_set_cookie_params([
                'lifetime' => self::DUREE_SESSION,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function login()
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            $error = isset($request->query->expire)
                ? 'Votre session a expiré, veuillez vous reconnecter.'
                : null;
            Flight::render('login', ['error' => $error, 'nom' => '']);
            return;
        }

        $nom = trim($request->data->nom ?? '');
        $pwd = $request->data->pwd ?? '';

        if ($nom === '' || $pwd === '') {
            Flight::render('login', ['error' => 'Veuillez remplir tous les champs.', 'nom' => $nom]);
            return;
        }

        $model = new LoginModel(Flight::db());
        $user = $model->login($nom, $pwd);

        if ($user === false) {
            Flight::render('login', ['error' => 'Nom ou mot de passe incorrect.', 'nom' => $nom]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['expire_le']  = time() + self::DUREE_SESSION;
        Flight::redirect('/');
    }

    public function register()
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            Flight::render('register', ['error' => null, 'nom' => '']);
            return;
        }

        $nom      = trim($request->data->nom ?? '');
        $pwd      = $request->data->pwd ?? '';

        $model = new LoginModel(Flight::db());
        $model->createUser($nom, $pwd, self::ROLE_CLIENT);

        Flight::redirect('/login');
    }

    public function logout()
    {
        $_SESSION = [];
        session_destroy();
        Flight::redirect('/login');
    }
}
