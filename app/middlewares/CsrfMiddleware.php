<?php
declare(strict_types=1);

namespace app\middlewares;

use app\utils\Csrf;
use flight\Engine;

class CsrfMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		$request = $this->app->request();
		if ($request->method !== 'POST') {
			return;
		}
		if (!Csrf::valide($request->data[Csrf::CHAMP] ?? null)) {
			$this->app->halt(403, $this->app->view()->fetch('403', [
				'message' => 'Formulaire expiré. Rechargez la page.',
			]));
		}
	}
}
