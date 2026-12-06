<?php
declare(strict_types=1);

namespace app\middlewares;

use app\controllers\LoginController;
use app\models\LoginModel;
use flight\Engine;

class AuthMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		LoginController::demarrerSession();

		if (!isset($_SESSION['user'])) {
			// On mémorise la page demandée pour y revenir après la connexion
			if ($this->app->request()->method === 'GET') {
				$_SESSION['retour'] = $this->app->request()->url;
			}
			$this->app->redirect('/login');
			exit;
		}

		if (time() > ($_SESSION['expire_le'] ?? 0)) {
			$_SESSION = [];
			session_destroy();
			$this->app->redirect('/login?expire=1');
			exit;
		}

		// Le rôle n'est jamais pris du client (formulaire, cookie, URL) ni d'une
		// session ancienne : on relit l'utilisateur en base à chaque requête.
		$user = (new LoginModel($this->app->db()))->getUserById((int) $_SESSION['user']['id']);
		if ($user === false) {
			$_SESSION = [];
			session_destroy();
			$this->app->redirect('/login');
			exit;
		}
		$_SESSION['user'] = $user;

		$_SESSION['expire_le'] = time() + LoginController::DUREE_SESSION;
	}
}
