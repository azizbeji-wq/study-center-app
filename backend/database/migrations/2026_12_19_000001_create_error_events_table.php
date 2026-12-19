<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('error_events')) {
            Schema::create('error_events', function (Blueprint $table) {
                $table->id();
                $table->timestamp('occurred_at')->index();
                $table->string('exception_class', 255);
                $table->string('message', 300);
                $table->string('route', 255)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('status_code')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('error_events');
    }
};
