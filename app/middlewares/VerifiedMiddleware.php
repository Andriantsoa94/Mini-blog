<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

class VerifiedMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		$stmt = $this->app->db()->prepare('SELECT email_verified_at FROM user WHERE id = :id');
		$stmt->bindValue(':id', (int) ($_SESSION['user']['id'] ?? 0), \PDO::PARAM_INT);
		$stmt->execute();

		if ($stmt->fetchColumn() === null) {
			$this->app->halt(403, $this->app->view()->fetch('403', [
				'message' => "Vérifiez d'abord votre adresse e-mail : le lien se trouve dans l'e-mail reçu à l'inscription.",
			]));
		}
	}
}
