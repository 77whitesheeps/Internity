<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('student_profiles')
                ->cascadeOnDelete();

            $table->foreignId('placement_id')
                ->constrained('internship_placements')
                ->cascadeOnDelete();

            $table->timestamp('clock_in');
            $table->timestamp('clock_out')->nullable();
            $table->unsignedInteger('rendered_minutes')->default(0);

            $table->string('status', 30)->default('active');
            $table->text('rejection_reason')->nullable();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['placement_id', 'status']);
            $table->index('clock_in');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_sessions');
    }
};
