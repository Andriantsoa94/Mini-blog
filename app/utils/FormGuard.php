<?php
declare(strict_types=1);

namespace app\utils;

final class FormGuard
{
    private static ?array $norms = null;

    public static function norms(): array
    {
        if (self::$norms === null) {
            self::$norms = require __DIR__ . '/../config/form_norms.php';
        }
        return self::$norms;
    }

    public static function genererJeton(string $formName): string
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            session_start();
        }
        $token = bin2hex(random_bytes(16));
        $_SESSION['form_tokens'][$formName] = $token;
        return $token;
    }

    public static function verifierJeton(string $formName, ?string $token): bool
    {
        $expected = $_SESSION['form_tokens'][$formName] ?? null;
        unset($_SESSION['form_tokens'][$formName]);
        if (!is_string($expected) || !is_string($token) || $token === '') {
            return false;
        }
        if (!hash_equals($expected, $token)) {
            return false;
        }
        // Jeton valide, donc consommé : on s'en souvient pour reconnaître un envoi rejoué (50 derniers jetons)
        $_SESSION['form_tokens_used'][hash('sha256', $token)] = time();
        $_SESSION['form_tokens_used'] = array_slice($_SESSION['form_tokens_used'], -50, null, true);
        return true;
    }

    /** Ce jeton a-t-il déjà été accepté dans cette session ? (envoi rejoué : l'action a déjà réussi) */
    public static function estRejeu(?string $token): bool
    {
        return is_string($token) && $token !== ''
            && isset($_SESSION['form_tokens_used'][hash('sha256', $token)]);
    }

    /**
     * À appeler quand verifierJeton() a échoué, avant le message d'erreur : si l'envoi est un rejeu,
     * l'action a déjà été enregistrée. On le dit, on redirige, et on renvoie true (l'appelant fait « return »).
     */
    public static function rejeuTraite(?string $token, string $redirection): bool
    {
        if (!self::estRejeu($token)) {
            return false;
        }
        Flash::succes('Cette demande a déjà été enregistrée.');
        \Flight::redirect($redirection);
        return true;
    }

    /**
     * Valide les données soumises selon app/config/form_norms.php avant tout appel BDD.
     *
     * @return array{erreurs: array<string, string>, valeurs: array<string, mixed>}
     */
    public static function valider(string $formName, array $data, bool $isUpdate = false): array
    {
        $all = self::norms();
        $form = $all[$formName] ?? null;
        if ($form === null) {
            throw new \InvalidArgumentException("Norme de formulaire inconnue : $formName");
        }

        $erreurs = [];
        $valeurs = [];

        foreach ($form['fields'] as $name => $rules) {
            $type = $rules['type'] ?? 'text';
            if ($type === 'file') {
                continue;
            }

            $raw = $data[$name] ?? '';
            $str = is_string($raw) ? ($type === 'password' ? $raw : trim($raw)) : '';

            if (!empty($rules['preserve'])) {
                $valeurs[$name] = $str;
            }

            $isRequired = !empty($rules['required']) || (!$isUpdate && !empty($rules['required_on_create']));
            $label = I18n::t($rules['label'] ?? $name);
            $messages = $rules['messages'] ?? [];

            if ($isRequired && $str === '') {
                $erreurs[$name] = $messages['required'] ?? I18n::t('{label} est obligatoire.', ['label' => $label]);
                continue;
            }

            if ($str === '') {
                continue;
            }

            if (isset($rules['minlength']) && mb_strlen($str) < (int)$rules['minlength']) {
                $erreurs[$name] = $messages['minlength'] ?? I18n::t('{label} doit contenir au moins {n} caractères.', ['label' => $label, 'n' => $rules['minlength']]);
                continue;
            }

            if (isset($rules['maxlength']) && mb_strlen($str) > (int)$rules['maxlength']) {
                $erreurs[$name] = $messages['maxlength'] ?? I18n::t('{label} ne doit pas dépasser {n} caractères.', ['label' => $label, 'n' => $rules['maxlength']]);
                continue;
            }

            if (isset($rules['choices']) && !in_array($str, $rules['choices'], true)) {
                $erreurs[$name] = $messages['choices'] ?? I18n::t('{label} : valeur non autorisée.', ['label' => $label]);
                continue;
            }

            if ($type === 'email' && filter_var($str, FILTER_VALIDATE_EMAIL) === false) {
                $erreurs[$name] = $messages['email'] ?? I18n::t('{label} doit être une adresse e-mail valide.', ['label' => $label]);
                continue;
            }

            if ($type === 'number') {
                if (!empty($rules['integer'])) {
                    if (filter_var($str, FILTER_VALIDATE_INT) === false) {
                        $erreurs[$name] = $messages['numeric'] ?? I18n::t('{label} doit être un entier valide.', ['label' => $label]);
                        continue;
                    }
                    $num = (int)$str;
                } else {
                    if (!is_numeric($str)) {
                        $erreurs[$name] = $messages['numeric'] ?? I18n::t('{label} doit être un nombre valide.', ['label' => $label]);
                        continue;
                    }
                    $num = (float)$str;
                }

                if (isset($rules['min']) && $num < $rules['min']) {
                    $erreurs[$name] = $messages['min'] ?? I18n::t('{label} doit être supérieur ou égal à {n}.', ['label' => $label, 'n' => $rules['min']]);
                    continue;
                }
                if (isset($rules['max']) && $num > $rules['max']) {
                    $erreurs[$name] = $messages['max'] ?? I18n::t('{label} doit être inférieur ou égal à {n}.', ['label' => $label, 'n' => $rules['max']]);
                    continue;
                }
            }
        }

        return ['erreurs' => $erreurs, 'valeurs' => $valeurs];
    }
}
