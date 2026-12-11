<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('student_profiles')
                ->cascadeOnDelete();

            $table->foreignId('placement_id')
                ->constrained('internship_placements')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('week_number');
            $table->date('reporting_period_start');
            $table->date('reporting_period_end');

            $table->string('file_path');
            $table->string('original_filename');
            $table->string('mime_type', 100)->default('application/pdf');
            $table->unsignedBigInteger('file_size');

            $table->string('status', 30)->default('submitted');
            $table->text('comments')->nullable();

            $table->timestamp('submitted_at');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['placement_id', 'week_number'], 'unique_placement_weekly_report');
            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_reports');
    }
};
