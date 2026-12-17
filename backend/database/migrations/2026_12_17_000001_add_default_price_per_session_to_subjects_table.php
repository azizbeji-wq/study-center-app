<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subjects')) {
            Schema::table('subjects', function (Blueprint $table) {
                if (!Schema::hasColumn('subjects', 'default_price_per_session')) {
                    $table->decimal('default_price_per_session', 8, 2)
                        ->nullable()
                        ->after('color');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('subjects')) {
            Schema::table('subjects', function (Blueprint $table) {
                if (Schema::hasColumn('subjects', 'default_price_per_session')) {
                    $table->dropColumn('default_price_per_session');
                }
            });
        }
    }
};
