<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\AuthController;
use App\Models\ActivityLog;
use App\Models\Teacher;
use App\Models\User;
use App\Rules\RealEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAccountCommand extends Command
{
    protected $signature = 'account:create {role : Rôle du compte (director, secretary ou teacher)}';

    protected $description = 'Créer un compte utilisateur (director, secretary ou teacher) avec une vraie adresse e-mail';

    private const ALLOWED_ROLES = ['director', 'secretary', 'teacher'];

    public function handle(): int
    {
        $role = strtolower(trim((string) $this->argument('role')));

        if ($role === 'developer') {
            $this->error('Le rôle developer n\'est pas autorisé ici. Utilisez la commande dédiée : php artisan dev:create-account');
            return self::FAILURE;
        }

        if (! in_array($role, self::ALLOWED_ROLES, true)) {
            $this->error('Rôle invalide. Rôles autorisés : director, secretary, teacher.');
            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nom complet'));
        if ($name === '') {
            $this->error('Le nom complet est obligatoire.');
            return self::FAILURE;
        }

        $emailInput = trim((string) $this->ask('Adresse e-mail'));
        $normalizedEmail = strtolower($emailInput);

        if (str_ends_with($normalizedEmail, '@studycenter.com')) {
            $this->error('Les adresses @studycenter.com (démonstration) sont interdites.');
            return self::FAILURE;
        }

        $validator = Validator::make(
            ['email' => $normalizedEmail],
            ['email' => ['required', 'email', 'max:255', new RealEmail()]]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));
            return self::FAILURE;
        }

        if (User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            $this->error('Un compte existe déjà avec cette adresse e-mail.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Mot de passe (min. 14 caractères, majuscule, minuscule et chiffre)');
        if (! $this->isStrongPassword($password)) {
            $this->error('Le mot de passe doit contenir au moins 14 caractères, une majuscule, une minuscule et un chiffre.');
            return self::FAILURE;
        }

        $confirmation = (string) $this->secret('Confirmez le mot de passe');
        if ($password !== $confirmation) {
            $this->error('Les mots de passe ne correspondent pas.');
            return self::FAILURE;
        }

        $permissions = null;
        if ($role === 'secretary') {
            $permissions = User::defaultPersonnelPermissions();
            if ($this->confirm('Autoriser la suppression (can_delete) ?', false)) {
                $permissions[] = 'can_delete';
            }
            if ($this->confirm('Autoriser la comptabilité et les rapports (reports) ?', false)) {
                $permissions[] = 'reports';
            }
            $permissions = array_values(array_unique($permissions));
        } elseif ($role === 'teacher') {
            $permissions = User::defaultTeacherPermissions();
        }

        $teacherToLink = null;
        if ($role === 'teacher') {
            $availableTeachers = Teacher::whereNull('user_id')->orderBy('id')->get(['id', 'name', 'subject']);
            if ($availableTeachers->isNotEmpty()) {
                $this->table(
                    ['ID', 'Nom', 'Matière'],
                    $availableTeachers->map(fn (Teacher $t) => [$t->id, $t->name, $t->subject])->all()
                );
                $chosenId = trim((string) $this->ask('ID de la fiche enseignant à lier (laisser vide pour ignorer)', ''));
                if ($chosenId !== '') {
                    $teacherToLink = Teacher::whereNull('user_id')->find((int) $chosenId);
                    if (! $teacherToLink) {
                        $this->error('Fiche enseignant introuvable ou déjà liée à un compte.');
                        return self::FAILURE;
                    }
                }
            }
        }

        $user = User::create([
            'name' => $name,
            'email' => $normalizedEmail,
            'password' => Hash::make($password),
            'role' => $role,
            'permissions' => $permissions,
            'is_active' => true,
        ]);

        if ($teacherToLink) {
            $teacherToLink->update(['user_id' => $user->id]);
        }

        $maskedEmail = AuthController::maskEmail($normalizedEmail);

        ActivityLog::record(
            'console',
            'account',
            'created',
            "Création du compte {$role} via console ({$maskedEmail})",
            [
                'user_id' => $user->id,
                'role' => $role,
                'email' => $maskedEmail,
                'teacher_id' => $teacherToLink?->id,
            ]
        );

        $this->info("Compte {$role} créé avec succès (ID #{$user->id}, e-mail : {$maskedEmail}).");

        return self::SUCCESS;
    }

    private function isStrongPassword(string $password): bool
    {
        return mb_strlen($password) >= 14
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/\d/', $password) === 1;
    }
}
