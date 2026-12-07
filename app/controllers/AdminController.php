<?php
namespace app\controllers;

use app\models\LoginModel;
use Flight;

class AdminController
{
    /** Liste des utilisateurs : route protégée par AdminMiddleware. */
    public function utilisateurs()
    {
        $model = new LoginModel(Flight::db());
        Flight::render('admin_utilisateurs', ['utilisateurs' => $model->getAll()]);
    }
}
