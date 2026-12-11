<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date');
            $table->decimal('max_score', 5, 2)->default(100.00);
            $table->timestamps();

            $table->index('due_date');
        });

        Schema::create('milestone_submissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('milestone_id')
                ->constrained('milestones')
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained('student_profiles')
                ->cascadeOnDelete();

            $table->foreignId('placement_id')
                ->nullable()
                ->constrained('internship_placements')
                ->nullOnDelete();

            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();

            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->string('status', 30)->default('submitted');

            $table->timestamp('submitted_at');

            $table->foreignId('graded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['milestone_id', 'student_id'], 'unique_milestone_student_submission');
            $table->index(['student_id', 'status']);
        });

        Schema::create('evaluation_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->unsignedTinyInteger('weight');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('placement_id')
                ->constrained('internship_placements')
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained('student_profiles')
                ->cascadeOnDelete();

            $table->foreignId('evaluator_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('criterion_id')
                ->constrained('evaluation_criteria')
                ->restrictOnDelete();

            $table->decimal('score', 5, 2);
            $table->text('comments')->nullable();
            $table->timestamp('evaluated_at');
            $table->timestamps();

            $table->unique(['placement_id', 'evaluator_id', 'criterion_id'], 'unique_placement_evaluator_criterion');
            $table->index(['student_id', 'evaluated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('evaluation_criteria');
        Schema::dropIfExists('milestone_submissions');
        Schema::dropIfExists('milestones');
    }
};
