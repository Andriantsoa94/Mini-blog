<?php
declare(strict_types=1);

namespace app\middlewares;

use app\controllers\LoginController;
use app\models\LoginModel;
use flight\Engine;

class RequireValidTokenMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		$rawToken = $this->jetonRecu();
		if ($rawToken === null) {
			$this->refuser('Jeton requis');
		}

		$row = (new LoginModel($this->app->db()))->trouverJeton(hash('sha256', $rawToken));

		if (!$row || $row['revoked_at'] !== null || time() >= (int) $row['expires_at']) {
			$this->refuser('Jeton invalide ou expiré');
		}

		$this->app->set('auth_user_id', (int) $row['user_id']);
	}

	private function jetonRecu(): ?string
	{
		$header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
		if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
			return $matches[1];
		}
		$cookie = $_COOKIE['auth_token'] ?? '';
		return is_string($cookie) && $cookie !== '' ? $cookie : null;
	}

	private function refuser(string $message): void
	{
		if (str_starts_with($this->app->request()->url, '/api/')) {
			$this->app->jsonHalt(['error' => $message], 401);
		}

		LoginController::demarrerSession();
		$_SESSION = [];
		session_destroy();
		setcookie('auth_token', '', ['expires' => 1, 'path' => '/']);
		$this->app->redirect('/login');
		exit;
	}
}
