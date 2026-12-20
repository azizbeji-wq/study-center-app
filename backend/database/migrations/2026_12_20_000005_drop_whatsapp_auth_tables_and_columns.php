<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('whatsapp_access_requests');

        if (Schema::hasTable('login_verification_codes')) {
            Schema::table('login_verification_codes', function (Blueprint $table) {
                if (Schema::hasColumn('login_verification_codes', 'code_lookup')) {
                    $table->dropIndex(['code_lookup']);
                    $table->dropColumn('code_lookup');
                }
                if (Schema::hasColumn('login_verification_codes', 'verified_at')) {
                    $table->dropColumn('verified_at');
                }
                if (Schema::hasColumn('login_verification_codes', 'phone')) {
                    $table->dropIndex(['phone']);
                    $table->dropColumn('phone');
                }
                if (Schema::hasColumn('login_verification_codes', 'channel')) {
                    $table->dropColumn('channel');
                }
            });
        }
    }

    public function down(): void
    {
        // Rollback volontairement vide : l'authentification WhatsApp a été supprimée.
    }
};
