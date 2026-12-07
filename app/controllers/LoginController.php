<?php

namespace app\controllers;

use app\models\LoginModel;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Role;
use Flight;
use Flight\Engine;

class LoginController
{
    const MAX_TENTATIVES = 5;
    const DUREE_BLOCAGE = 60 * 15;
    const DUREE_JETON = 60 * 30;
    const ROLE_CLIENT = Role::CLIENT;
    const NOM_MAX = 50;
    const PWD_MIN = 8;

    public function __construct()
    {
        self::demarrerSession();
    }

    public static function demarrerSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'path'     => '/',
                'httponly' => true,
                'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function login()
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            $error  = Flash::prendre('erreur');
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
        Csrf::renouveler();

        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $now       = time();
        $expiresAt = $now + self::DUREE_JETON;

        $model->creerJeton((int) $user['id'], $tokenHash, $expiresAt, $now);

        setcookie('auth_token', $rawToken, [
            'expires'  => $expiresAt,
            'path'     => '/',
            'httponly' => true,
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);

        $retour = $_SESSION['retour'] ?? '/';
        unset($_SESSION['retour']);
        if (!is_string($retour) || !str_starts_with($retour, '/') || str_starts_with($retour, '//')) {
            $retour = '/';
        }
        Flight::redirect($retour);
    }

    public function register()
    {
        $model = new LoginModel(Flight::db());
        $request = Flight::request();

        if ($request->method === 'GET') {
            $saisie = Flash::prendre('saisie') ?? [];
            Flight::render('register', ['error' => Flash::prendre('erreur'), 'nom' => $saisie['nom'] ?? '']);
            return;
        }

        $nom      = trim($request->data->nom ?? '');
        $pwd      = $request->data->pwd ?? '';

        $error = null;
        if ($nom === '' || mb_strlen($nom) > self::NOM_MAX) {
            $error = 'Nom obligatoire (' . self::NOM_MAX . ' caractères max).';
        } elseif (!is_string($pwd) || mb_strlen($pwd) < self::PWD_MIN) {
            $error = 'Mot de passe : ' . self::PWD_MIN . ' caractères minimum.';
        } elseif ($model->nomExiste($nom)) {
            $error = "Ce nom n'est pas disponible.";
        }
        if ($error !== null) {
            Flash::erreur($error, ['nom' => $nom]);
            Flight::redirect('/register');
            return;
        }

        try {
            $model->createUser($nom, $pwd, self::ROLE_CLIENT);
        } catch (\PDOException $e) {
            error_log('Inscription impossible : ' . $e->getMessage());
            Flash::erreur('Inscription impossible, réessayez.', ['nom' => $nom]);
            Flight::redirect('/register');
            return;
        }

        Flash::succes('Compte créé, connectez-vous.');
        Flight::redirect('/login');
    }

    public function logout()
    {
        $rawToken = $_COOKIE['auth_token'] ?? '';
        if (is_string($rawToken) && $rawToken !== '') {
            (new LoginModel(Flight::db()))->revoquerJeton(hash('sha256', $rawToken));
        }

        $_SESSION = [];
        session_destroy();

        session_start();
        session_regenerate_id(true);
        Flash::succes('Vous êtes déconnecté.');
        Flight::redirect('/login');
    }
}
