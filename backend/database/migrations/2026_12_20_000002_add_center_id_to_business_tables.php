<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables métier rattachées à un centre.
     *
     * @var list<string>
     */
    private array $tables = [
        'users',
        'students',
        'teachers',
        'groups',
        'subjects',
        'rooms',
        'payments',
        'expenses',
        'attendances',
        'schedule_items',
        'daycare_children',
        'monthly_closings',
        'session_notes',
        'schedule_requests',
        'activity_logs',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'center_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('center_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('centers')
                    ->nullOnDelete();
                $table->index('center_id');
            });
        }

        // Création (ou récupération) du centre par défaut
        $existingCenterId = DB::table('centers')
            ->where('slug', 'centre-principal')
            ->value('id');

        $defaultCenterId = $existingCenterId ?? DB::table('centers')->insertGetId([
            'name' => 'Centre Principal',
            'slug' => 'centre-principal',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Rattachement automatique des lignes existantes au centre par défaut
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'center_id')) {
                continue;
            }

            $query = DB::table($tableName)->whereNull('center_id');

            if ($tableName === 'users') {
                $query->where(function ($q) {
                    $q->where('role', '!=', 'developer')
                        ->orWhereNull('role');
                });
            }

            $query->update(['center_id' => $defaultCenterId]);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $tableName) {
            if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'center_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex([$tableName . '_center_id_index']);
                $table->dropConstrainedForeignId('center_id');
            });
        }
    }
};
