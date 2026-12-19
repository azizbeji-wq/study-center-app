<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateDeveloperAccount extends Command
{
    protected $signature = 'dev:create-account';

    protected $description = 'Créer un compte Support technique (rôle developer) de manière interactive';

    public function handle(): int
    {
        $email = trim((string) $this->ask('Adresse e-mail du compte developer'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Adresse e-mail invalide.');
            return self::FAILURE;
        }

        $normalizedEmail = strtolower($email);

        if (User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            $this->error('Un compte existe déjà avec cette adresse e-mail.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Mot de passe (minimum 14 caractères)');

        if (mb_strlen($password) < 14) {
            $this->error('Le mot de passe doit contenir au moins 14 caractères.');
            return self::FAILURE;
        }

        $confirmation = (string) $this->secret('Confirmez le mot de passe');

        if ($password !== $confirmation) {
            $this->error('Les mots de passe ne correspondent pas.');
            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nom affiché', 'Support technique'));
        if ($name === '') {
            $name = 'Support technique';
        }

        $user = User::create([
            'name' => $name,
            'email' => $normalizedEmail,
            'password' => Hash::make($password),
            'role' => 'developer',
            'permissions' => [],
            'is_active' => true,
        ]);

        $this->info("Compte Support technique créé avec succès (ID #{$user->id}, e-mail : {$user->email}).");

        return self::SUCCESS;
    }
}
