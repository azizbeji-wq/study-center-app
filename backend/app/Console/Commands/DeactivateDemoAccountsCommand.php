<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\AuthController;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeactivateDemoAccountsCommand extends Command
{
    protected $signature = 'account:deactivate-demo {--apply : Désactiver réellement les comptes de démonstration et révoquer leurs jetons}';

    protected $description = 'Repérer et désactiver les comptes de démonstration (@studycenter.com) sans les supprimer';

    public function handle(): int
    {
        $demoUsers = User::whereRaw('LOWER(email) LIKE ?', ['%@studycenter.com'])
            ->orderBy('id')
            ->get();

        if ($demoUsers->isEmpty()) {
            $this->info('Aucun compte de démonstration (@studycenter.com) trouvé.');
            return self::SUCCESS;
        }

        $rows = $demoUsers->map(function (User $u) {
            $lastActivity = DB::table('personal_access_tokens')
                ->where('tokenable_type', User::class)
                ->where('tokenable_id', $u->id)
                ->max('last_used_at');

            return [
                $u->id,
                $u->role,
                $u->is_active ? 'actif' : 'inactif',
                $lastActivity ?: '—',
            ];
        })->all();

        $this->table(['ID', 'Rôle', 'Statut', 'Dernière connexion'], $rows);

        $activeDemoUsers = $demoUsers->filter(fn (User $u) => (bool) $u->is_active)->values();

        if (! $this->option('apply')) {
            $this->info("Simulation uniquement ({$activeDemoUsers->count()} compte(s) actif(s)). Relancez avec --apply pour désactiver.");
            return self::SUCCESS;
        }

        if ($activeDemoUsers->isEmpty()) {
            $this->info('Tous les comptes de démonstration sont déjà inactifs. Aucune modification effectuée.');
            return self::SUCCESS;
        }

        $hasOtherActiveDirector = User::where('role', 'director')
            ->where('is_active', true)
            ->whereRaw('LOWER(email) NOT LIKE ?', ['%@studycenter.com'])
            ->exists();

        if (! $hasOtherActiveDirector) {
            $this->error('Refus : aucun autre compte directeur actif (hors @studycenter.com) n\'existe. Créez d\'abord un directeur avec : php artisan account:create director');
            return self::FAILURE;
        }

        if (! $this->confirm("Confirmer la désactivation de {$activeDemoUsers->count()} compte(s) de démonstration et la révocation de leurs jetons ?", false)) {
            $this->info('Opération annulée. Aucune modification effectuée.');
            return self::SUCCESS;
        }

        foreach ($activeDemoUsers as $user) {
            $user->forceFill(['is_active' => false])->save();
            $revokedCount = $user->tokens()->delete();
            $maskedEmail = AuthController::maskEmail((string) $user->email);

            ActivityLog::record(
                'console',
                'account',
                'demo_deactivated',
                "Désactivation du compte de démonstration #{$user->id} ({$user->role}, {$maskedEmail})",
                [
                    'user_id' => $user->id,
                    'role' => $user->role,
                    'email' => $maskedEmail,
                    'tokens_revoked' => $revokedCount,
                ]
            );
        }

        $this->info("{$activeDemoUsers->count()} compte(s) de démonstration désactivé(s) et jetons révoqués. Aucun compte n'a été supprimé.");

        return self::SUCCESS;
    }
}
