<?php
declare(strict_types=1);

namespace app\middlewares;

use app\utils\Role;
use flight\Engine;

/**
 * Réserve une route aux administrateurs. Contrôle fait CÔTÉ SERVEUR :
 * cacher un bouton dans l'interface ne protège rien, l'URL reste appelable.
 * À placer APRÈS AuthMiddleware (qui recharge l'utilisateur depuis la base).
 */
class AdminMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		if (!Role::estAdmin($_SESSION['user'] ?? null)) {
			$this->app->halt(403, $this->app->view()->fetch('403'));
		}
	}
}
