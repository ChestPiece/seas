<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('email', 150)->unique();
            $t->string('password');
            $t->enum('role', ['admin', 'teacher', 'student']);
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('teachers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('employee_no', 30)->unique();
            $t->string('department', 100)->nullable();
            $t->string('phone', 20)->nullable();
            $t->timestamps();
        });
        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('reg_no', 30)->unique();
            $t->string('program', 50)->nullable();
            $t->string('batch', 20)->nullable();
            $t->string('phone', 20)->nullable();
            $t->timestamps();
        });
        Schema::create('semesters', function (Blueprint $t) {
            $t->id();
            $t->string('title', 50)->unique();
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });
        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('title', 150);
            $t->unsignedTinyInteger('credit_hours')->default(3);
            $t->text('description')->nullable();
            $t->timestamps();
        });
        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->restrictOnDelete();
            $t->foreignId('semester_id')->constrained()->restrictOnDelete();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->string('name', 20);
            $t->timestamps();
            $t->unique(['course_id', 'semester_id', 'name']);
        });
        Schema::create('enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('section_id')->constrained()->cascadeOnDelete();
            $t->date('enrolled_on');
            $t->timestamps();
            $t->unique(['student_id', 'section_id']);
        });
        Schema::create('attendance', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->date('class_date');
            $t->enum('status', ['present', 'absent', 'late', 'leave']);
            $t->string('remarks', 150)->nullable();
            $t->timestamps();
            $t->unique(['enrollment_id', 'class_date']);
        });
        Schema::create('lms_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->date('activity_date');
            $t->unsignedInteger('logins')->default(0);
            $t->unsignedInteger('lecture_views')->default(0);
            $t->unsignedInteger('study_minutes')->default(0);
            $t->unsignedInteger('activity_count')->default(0);
            $t->dateTime('last_login_at')->nullable();
            $t->timestamps();
            $t->unique(['enrollment_id', 'activity_date']);
        });
        Schema::create('assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('section_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['quiz', 'assignment', 'midterm', 'final', 'other']);
            $t->string('title', 100);
            $t->decimal('total_marks', 5, 2);
            $t->date('due_date');
            $t->timestamps();
            $t->unique(['section_id', 'title']);
        });
        Schema::create('assessment_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->decimal('obtained_marks', 5, 2)->default(0);
            $t->boolean('attempted')->default(true);
            $t->timestamps();
            $t->unique(['assessment_id', 'enrollment_id']);
        });
        Schema::create('submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->dateTime('submitted_at')->nullable();
            $t->enum('status', ['on_time', 'late', 'missing', 'resubmitted']);
            $t->timestamps();
            $t->unique(['assessment_id', 'enrollment_id']);
        });
        Schema::create('engagement_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->decimal('score', 5, 2);
            $t->enum('category', ['highly_engaged', 'moderately_engaged', 'low_engaged', 'at_risk']);
            $t->enum('risk_level', ['low', 'medium', 'high']);
            $t->string('model_used', 30);
            // Not in the proposal: the five indicator values behind the score breakdown panel.
            $t->json('indicators');
            $t->dateTime('calculated_at');
            $t->timestamps();
        });
        Schema::create('recommendations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('engagement_score_id')->constrained()->cascadeOnDelete();
            $t->string('message');
            $t->enum('priority', ['low', 'medium', 'high']);
            $t->boolean('is_read')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['recommendations', 'engagement_scores', 'submissions', 'assessment_results', 'assessments', 'lms_activities',
            'attendance', 'enrollments', 'sections', 'courses', 'semesters', 'students', 'teachers', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
