<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master tahun ajaran dan rentang waktu berlakunya.
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 30)->default('planned')->index();
            $table->timestamps();
        });

        // Pembagian semester dalam masing-masing tahun ajaran.
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 30)->default('planned')->index();
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
        });

        // Tingkat pendidikan atau tingkat kelas yang fleksibel.
        Schema::create('grade_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->nullable()->unique();
            $table->string('name', 100);
            $table->string('education_stage', 50)->nullable()->index();
            $table->unsignedSmallInteger('sort_order')->nullable();
            $table->timestamps();
        });

        // Master jurusan atau program keahlian yang bersifat opsional.
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->nullable()->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Rombongan belajar berdasarkan tahun ajaran dan tingkat pendidikan.
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
            $table->index(['grade_level_id', 'academic_year_id']);
        });

        // Riwayat keanggotaan siswa pada kelas beserta masa berlakunya.
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->index(['student_profile_id', 'status']);
            $table->index(['class_id', 'status']);
            $table->unique(['id', 'student_profile_id'], 'student_enrollments_id_profile_unique');
        });

        // Master mata pelajaran yang dapat dikaitkan dengan jurusan.
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 50)->nullable()->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // Riwayat penugasan guru sebagai wali kelas.
        Schema::create('homeroom_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->unique(['class_id', 'starts_on']);
            $table->index(['teacher_profile_id', 'status']);
        });

        // Penugasan guru untuk mengajar mata pelajaran pada kelas.
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->unique(
                ['teacher_profile_id', 'subject_id', 'class_id', 'starts_on'],
                'teaching_assignment_unique',
            );
            $table->index(['class_id', 'subject_id']);
        });

        // Riwayat jabatan atau penugasan tenaga kependidikan.
        Schema::create('staff_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->index(['staff_profile_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_assignments');
        Schema::dropIfExists('teaching_assignments');
        Schema::dropIfExists('homeroom_assignments');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('grade_levels');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
    }
};
