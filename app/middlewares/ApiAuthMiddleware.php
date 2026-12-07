<?php
declare(strict_types=1);

namespace app\middlewares;

use app\controllers\LoginController;
use app\models\LoginModel;
use flight\Engine;

/**
 * Protection des routes d'API : même vérification que AuthMiddleware
 * (connexion, expiration, rôle relu en base), mais répond en JSON 401
 * au lieu de rediriger vers la page de connexion.
 */
class ApiAuthMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		LoginController::demarrerSession();

		$connecte = isset($_SESSION['user']) && time() <= ($_SESSION['expire_le'] ?? 0);
		$user = $connecte
			? (new LoginModel($this->app->db()))->getUserById((int) $_SESSION['user']['id'])
			: false;

		if ($user === false) {
			$this->app->jsonHalt(['erreur' => 'Authentification requise'], 401);
		}

		$_SESSION['user'] = $user;
		$_SESSION['expire_le'] = time() + LoginController::DUREE_SESSION;
	}
}
