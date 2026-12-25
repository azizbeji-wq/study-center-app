<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index composites pour accélérer les agrégations et filtres par centre.
     *
     * @var array<string, list<array{columns: list<string>, name: string}>>
     */
    private array $indexes = [
        'students' => [
            ['columns' => ['center_id', 'status'], 'name' => 'students_center_status_idx'],
        ],
        'payments' => [
            ['columns' => ['center_id', 'status', 'date'], 'name' => 'payments_center_status_date_idx'],
            ['columns' => ['center_id', 'date'], 'name' => 'payments_center_date_idx'],
            ['columns' => ['center_id', 'student_id'], 'name' => 'payments_center_student_idx'],
        ],
        'attendances' => [
            ['columns' => ['center_id', 'session_date'], 'name' => 'attendances_center_session_date_idx'],
            ['columns' => ['center_id', 'student_id'], 'name' => 'attendances_center_student_idx'],
            ['columns' => ['center_id', 'status'], 'name' => 'attendances_center_status_idx'],
        ],
        'expenses' => [
            ['columns' => ['center_id', 'date'], 'name' => 'expenses_center_date_idx'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $tableName => $defs) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existing = $this->existingIndexNames($tableName);

            foreach ($defs as $def) {
                if (in_array($def['name'], $existing, true)) {
                    continue;
                }

                $allColumnsExist = true;
                foreach ($def['columns'] as $col) {
                    if (!Schema::hasColumn($tableName, $col)) {
                        $allColumnsExist = false;
                        break;
                    }
                }

                if (!$allColumnsExist) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($def) {
                    $table->index($def['columns'], $def['name']);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $tableName => $defs) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existing = $this->existingIndexNames($tableName);

            foreach ($defs as $def) {
                if (!in_array($def['name'], $existing, true)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($def) {
                    $table->dropIndex($def['name']);
                });
            }
        }
    }

    /**
     * @return list<string>
     */
    private function existingIndexNames(string $tableName): array
    {
        try {
            return array_values(array_map(
                fn (array $index) => (string) ($index['name'] ?? ''),
                Schema::getIndexes($tableName)
            ));
        } catch (\Throwable) {
            return [];
        }
    }
};
