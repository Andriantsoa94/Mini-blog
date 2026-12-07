<?php
namespace app\controllers;

use app\models\LoginModel;
use Flight;

class AdminController
{
    public function utilisateurs()
    {
        $model = new LoginModel(Flight::db());
        Flight::render('admin_utilisateurs', ['utilisateurs' => $model->getAll()]);
    }
}
