<?php

namespace App\\Http\\Controllers;

use Illuminate\\View\\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'metrics' => [
                ['label' => 'Tickets reçus', 'value' => '0', 'hint' => 'Période en cours'],
                ['label' => 'Tickets attribués', 'value' => '0', 'hint' => 'Cumul des attributions'],
                ['label' => 'Tickets vendus', 'value' => '0', 'hint' => 'Ventes validées'],
                ['label' => 'Stock receveur', 'value' => '0', 'hint' => 'Quantité disponible'],
                ['label' => 'Stock vendeurs', 'value' => '0', 'hint' => 'Quantité restante cumulée'],
                ['label' => 'Recettes encaissées', 'value' => '0 GNF', 'hint' => 'Versements rapprochés'],
                ['label' => 'Reste à recouvrer', 'value' => '0 GNF', 'hint' => 'Ventes non réglées'],
                ['label' => 'Commissions', 'value' => '0 GNF', 'hint' => 'Estimations de la période'],
            ],
        ]);
    }
}
