<?php

namespace app\utils;

use Flight;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

class TwigView
{
    private Environment $twig;

    public function __construct(string $dossier)
    {
        $this->twig = new Environment(new FilesystemLoader($dossier));
        $this->twig->addFunction(new TwigFunction('flash', [Flash::class, 'prendre']));
        $this->twig->addFunction(new TwigFunction('liste_url', [Liste::class, 'url']));
        $this->twig->addFunction(new TwigFunction('est_admin', [Role::class, 'estAdmin']));
        $this->twig->addFunction(new TwigFunction('csrf_token', [FormGuard::class, 'genererJeton']));
        $this->twig->addFunction(new TwigFunction('csrf_field', [Csrf::class, 'champ'], ['is_safe' => ['html']]));
    }

    public function render(string $vue, ?array $donnees = null): void
    {
        echo $this->fetch($vue, $donnees);
    }

    public function fetch(string $vue, ?array $donnees = null): string
    {
        return $this->twig->render($vue . '.twig', ($donnees ?? []) + [
            'erreurs'     => Flash::prendreErreurs(),
            'utilisateur' => $_SESSION['user'] ?? null,
            'chemin'      => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH),
            'nonce'       => (string) Flight::get('csp_nonce'),
            'site'        => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        ]);
    }
}
