<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'zone-ticket:admin';
    protected $description = 'Créer le compte super administrateur de Zone-Ticket';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nom complet'));
        $email = Str::lower(trim((string) $this->ask('Adresse e-mail')));
        $password = (string) $this->secret('Mot de passe (12 caractères minimum)');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
            $this->error('Données invalides : nom, e-mail valide et mot de passe de 12 caractères minimum requis.');
            return self::FAILURE;
        }

        if (User::where('role', 'super_admin')->exists()) {
            $this->error('Un compte super administrateur existe déjà.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Cette adresse e-mail est déjà utilisée.');
            return self::FAILURE;
        }

        User::create([
            'full_name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $this->info('Compte super administrateur créé.');
        return self::SUCCESS;
    }
}
