<?php

use Illuminate\\Support\\Facades\\Artisan;

Artisan::command('zone-ticket:about', function () {
    $this->info('Zone-Ticket — gestion des tickets WiFi physiques préexistants.');
})->purpose('Affiche les informations de Zone-Ticket');
