<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('student_profiles')
                ->cascadeOnDelete();

            $table->foreignId('placement_id')
                ->constrained('internship_placements')
                ->cascadeOnDelete();

            $table->date('log_date');
            $table->text('tasks_completed');
            $table->text('challenges')->nullable();
            $table->text('learnings')->nullable();

            $table->string('status', 30)->default('submitted');
            $table->text('feedback')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['placement_id', 'log_date'], 'unique_placement_daily_log');
            $table->index(['student_id', 'status']);
            $table->index('log_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_logs');
    }
};
