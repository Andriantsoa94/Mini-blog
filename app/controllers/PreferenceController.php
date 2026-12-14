<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\PreferenceModel;
use app\utils\Flash;
use app\utils\FormGuard;
use app\utils\I18n;
use Flight;

/** Page /preferences : langue et notifications, enregistrées en base pour l'utilisateur connecté. */
class PreferenceController
{
    public function index(): void
    {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $model = new PreferenceModel(Flight::db());
        $request = Flight::request();

        if ($request->method === 'GET') {
            $saisie = Flash::prendre('saisie');
            Flight::render('preferences', [
                'valeurs' => (is_array($saisie) ? $saisie : []) + $model->get($userId),
                'langues' => PreferenceModel::LANGUES,
            ]);
            return;
        }

        $data = $request->data;
        $payload = [
            'langue' => is_string($data->langue) ? $data->langue : '',
            'notifications' => is_string($data->notifications) ? $data->notifications : '',
        ];

        if (!FormGuard::verifierJeton('preferences_form', $data->_token ?? null)) {
            Flash::erreur(I18n::t('preferences.jeton'));
            Flight::redirect('/preferences');
            return;
        }

        $check = FormGuard::valider('preferences_form', $payload);
        if ($check['erreurs'] !== []) {
            $erreurs = [];
            foreach (array_keys($check['erreurs']) as $champ) {
                $erreurs[$champ] = I18n::t('preferences.erreur_' . $champ);
            }
            Flash::erreurs($erreurs, $check['valeurs']);
            Flight::redirect('/preferences');
            return;
        }

        try {
            $model->enregistrer($userId, $payload['langue'], $payload['notifications'] === '1');
        } catch (\PDOException $e) {
            error_log('Préférences : ' . $e->getMessage());
            Flash::erreur(I18n::t('preferences.echec'), $check['valeurs']);
            Flight::redirect('/preferences');
            return;
        }

        I18n::oublier(); // le message suivant s'affiche déjà dans la nouvelle langue
        Flash::succes(I18n::t('preferences.enregistrees'));
        Flight::redirect('/preferences');
    }
}
