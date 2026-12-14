<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\DashboardModel;
use app\models\OrderModel;
use app\models\ProductModel;
use Flight;

class DashboardController
{
    public function index(): void
    {
        $periode = (string) (Flight::request()->query->periode ?? '30j');
        if (!array_key_exists($periode, DashboardModel::PERIODES)) {
            $periode = '30j';
        }

        $model = new DashboardModel(Flight::db());
        $kpis = $model->indicateurs($periode);
        $serie = $model->evolutionParJour($periode);
        $maxCa = 0.0;
        foreach ($serie as $point) {
            if ($point['ca'] > $maxCa) {
                $maxCa = $point['ca'];
            }
        }

        Flight::render('dashboard', [
            'kpis'            => $kpis,
            'serie'           => $serie,
            'maxCa'           => $maxCa > 0 ? $maxCa : 1.0,
            'periode'         => $periode,
            'periodes'        => DashboardModel::PERIODES,
            'libellePeriode'  => DashboardModel::PERIODES[$periode],
            'alertes'         => $model->alertes(),
            'seuilStock'      => ProductModel::SEUIL_STOCK_BAS,
            'delaiRetard'     => OrderModel::DELAI_RETARD_JOURS,
        ]);
    }
}
