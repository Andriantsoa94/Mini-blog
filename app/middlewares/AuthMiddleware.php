<?php
declare(strict_types=1);

namespace app\middlewares;

use app\controllers\LoginController;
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
			$this->app->redirect('/login');
			exit;
		}

		if (time() > ($_SESSION['expire_le'] ?? 0)) {
			$_SESSION = [];
			session_destroy();
			$this->app->redirect('/login?expire=1');
			exit;
		}

		$_SESSION['expire_le'] = time() + LoginController::DUREE_SESSION;
	}
}
