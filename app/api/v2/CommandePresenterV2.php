<?php
declare(strict_types=1);

namespace app\api\v2;

final class CommandePresenterV2
{
    public static function formater(array $c): array
    {
        return [
            'id'      => (int) $c['id'],
            'client'  => (string) ($c['client'] ?? ''),
            'montant' => [
                'valeur' => (float) $c['total'],
                'devise' => 'MGA',
            ],
            'statut'        => (string) $c['status'],
            'date_commande' => date('Y-m-d', (int) $c['created_at']),
        ];
    }
}
