<?php

namespace app\controllers;

use app\models\LoginModel;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\FormGuard;
use app\utils\I18n;
use app\utils\Journal;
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

        if (!FormGuard::verifierJeton('login', $request->data->_token ?? null)) {
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', ['nom' => $nom]);
            Flight::redirect('/login');
            return;
        }

        $check = FormGuard::valider('login', ['nom' => $nom, 'pwd' => $pwd]);
        if ($check['erreurs'] !== []) {
            Flash::erreurs($check['erreurs'], $check['valeurs']);
            Flight::redirect('/login');
            return;
        }

        $model  = new LoginModel(Flight::db());
        $ip     = $request->ip;
        $depuis = time() - self::DUREE_BLOCAGE;

        if ($model->compterTentatives($nom, $ip, $depuis) >= self::MAX_TENTATIVES) {
            $reste   = $model->premiereTentative($nom, $ip, $depuis) + self::DUREE_BLOCAGE - time();
            $minutes = max(1, (int) ceil($reste / 60));
            Flash::erreur(I18n::t('Trop de tentatives. Réessayez dans {n} minute(s).', ['n' => $minutes]), ['nom' => $nom]);
            Flight::redirect('/login');
            return;
        }

        $user = $model->login($nom, $pwd);

        if ($user === false) {
            $model->ajouterTentative($nom, $ip);
            Journal::ecrire(Flight::db(), 'connexion_echouee', 'utilisateur', null, $nom);
            $restantes = self::MAX_TENTATIVES - $model->compterTentatives($nom, $ip, $depuis);
            $error = $restantes > 0
                ? I18n::t('Nom ou mot de passe incorrect. Il vous reste {n} tentative(s).', ['n' => $restantes])
                : I18n::t('Trop de tentatives. Réessayez dans {n} minute(s).', ['n' => intdiv(self::DUREE_BLOCAGE, 60)]);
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
            Flight::render('register', [
                'error' => Flash::prendre('erreur'),
                'nom' => $saisie['nom'] ?? '',
                'email' => $saisie['email'] ?? '',
            ]);
            return;
        }

        $nom      = trim($request->data->nom ?? '');
        $email    = is_string($request->data->email) ? trim($request->data->email) : '';
        $pwd      = $request->data->pwd ?? '';

        if (!FormGuard::verifierJeton('register', $request->data->_token ?? null)) {
            if (FormGuard::rejeuTraite($request->data->_token ?? null, '/login')) {
                return;
            }
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', ['nom' => $nom, 'email' => $email]);
            Flight::redirect('/register');
            return;
        }

        $check = FormGuard::valider('register', ['nom' => $nom, 'email' => $email, 'pwd' => $pwd]);
        if ($check['erreurs'] !== []) {
            Flash::erreurs($check['erreurs'], $check['valeurs']);
            Flight::redirect('/register');
            return;
        }

        $erreurs = [];
        if ($model->nomExiste($nom)) {
            $erreurs['nom'] = 'Ce nom est déjà utilisé.';
        }
        if ($model->emailExiste($email)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if ($erreurs !== []) {
            Flash::erreurs($erreurs, ['nom' => $nom, 'email' => $email]);
            Flight::redirect('/register');
            return;
        }

        try {
            $userId = $model->createUser($nom, $pwd, self::ROLE_CLIENT, $email);
        } catch (\PDOException $e) {
            error_log('Inscription impossible : ' . $e->getMessage());
            Flash::erreur('Inscription impossible, réessayez.', ['nom' => $nom, 'email' => $email]);
            Flight::redirect('/register');
            return;
        }

        // Un échec d'envoi ne bloque pas l'inscription : le lien pourra être renvoyé depuis le profil (A9).
        try {
            VerificationEmailController::envoyerLien(Flight::db(), (int) $userId, $nom, mb_strtolower($email));
        } catch (\Throwable $e) {
            error_log('Inscription : lien de vérification non envoyé : ' . $e->getMessage());
        }

        Flash::succes('Compte créé. Un lien de vérification vient d\'être envoyé à votre adresse e-mail. Connectez-vous.');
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
