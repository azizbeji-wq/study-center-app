<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_verification_codes', function (Blueprint $table) {
            if (!Schema::hasColumn('login_verification_codes', 'channel')) {
                $table->string('channel', 20)->default('email')->after('user_id');
            }
            if (!Schema::hasColumn('login_verification_codes', 'phone')) {
                $table->string('phone', 32)->nullable()->after('channel');
                $table->index('phone');
            }
            if (!Schema::hasColumn('login_verification_codes', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('expires_at');
            }
            if (!Schema::hasColumn('login_verification_codes', 'code_lookup')) {
                $table->string('code_lookup', 32)->nullable()->after('code_hash');
                $table->index('code_lookup');
            }
        });
    }

    public function down(): void
    {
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
};
