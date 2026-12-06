<?php

namespace app\controllers;

use app\models\LoginModel;
use Flight;
use Flight\Engine;

class LoginController
{
    const ROLE_CLIENT = 2;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function login()
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            Flight::render('login', ['error' => null, 'nom' => '']);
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
