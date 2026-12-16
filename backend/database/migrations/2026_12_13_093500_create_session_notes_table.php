<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->date('session_date');
            $table->text('summary');
            $table->text('homework')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'session_date', 'teacher_id'], 'session_notes_group_date_teacher_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_notes');
    }
};
