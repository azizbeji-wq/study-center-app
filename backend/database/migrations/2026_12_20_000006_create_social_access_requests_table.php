<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('center_id')->constrained('centers')->cascadeOnDelete();
            $table->string('provider', 20)->default('facebook');
            $table->string('provider_user_id', 191);
            $table->string('email')->nullable();
            $table->string('full_name');
            $table->string('phone', 40)->nullable();
            $table->enum('requested_role', ['teacher', 'secretary'])->default('teacher');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('center_id');
            $table->index('provider_user_id');
            $table->index(['center_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_access_requests');
    }
};
