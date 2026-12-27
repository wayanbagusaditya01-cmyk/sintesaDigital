<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kehadiran guru berdasarkan konteks tanggal akademik.
        Schema::create('academic_teacher_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->date('recorded_on');
            $table->string('status', 30);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(
                ['teacher_profile_id', 'recorded_on'],
                'academic_teacher_attendance_teacher_date_unique',
            );
            $table->index(
                ['recorded_on', 'status'],
                'academic_teacher_attendance_status_index',
            );
        });

        // Kehadiran siswa dalam pembelajaran, terpisah dari absensi Kesiswaan dan PKL.
        Schema::create('academic_student_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id');
            $table->foreignId('academic_schedule_id')->nullable()->constrained('academic_schedules')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->date('recorded_on');
            $table->string('status', 30);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'academic_attendance_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->unique(
                ['student_profile_id', 'academic_schedule_id', 'recorded_on'],
                'academic_student_attendance_session_unique',
            );
            $table->index(
                ['student_enrollment_id', 'recorded_on'],
                'academic_student_attendance_enrollment_index',
            );
            $table->index(
                ['recorded_on', 'status'],
                'academic_student_attendance_status_index',
            );
        });

        // Jurnal pelaksanaan pembelajaran.
        Schema::create('academic_teaching_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_schedule_id')->nullable()->constrained('academic_schedules')->nullOnDelete();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->date('journal_date');
            $table->unsignedSmallInteger('lesson_period')->nullable();
            $table->unsignedSmallInteger('meeting_number')->nullable();
            $table->string('competency_summary', 500)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(
                ['teacher_profile_id', 'journal_date'],
                'academic_journal_teacher_index',
            );
            $table->index(
                ['class_id', 'journal_date'],
                'academic_journal_class_index',
            );
            $table->index(
                ['subject_id', 'journal_date'],
                'academic_journal_subject_index',
            );
        });

        // Jadwal piket guru.
        Schema::create('academic_duty_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->string('time_label', 50)->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->index(
                ['academic_year_id', 'semester_id', 'day_of_week'],
                'academic_duty_period_index',
            );
            $table->index(
                ['teacher_profile_id', 'day_of_week'],
                'academic_duty_teacher_index',
            );
        });

        // Pengganti tugas piket pada tanggal tertentu.
        Schema::create('academic_duty_replacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('original_teacher_profile_id')->nullable()->constrained('teacher_profiles')->nullOnDelete();
            $table->date('replacement_date');
            $table->string('shift', 50)->default('all');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(
                ['replacement_date', 'teacher_profile_id'],
                'academic_duty_replacement_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_duty_replacements');
        Schema::dropIfExists('academic_duty_rosters');
        Schema::dropIfExists('academic_teaching_journals');
        Schema::dropIfExists('academic_student_attendance_records');
        Schema::dropIfExists('academic_teacher_attendance_records');
    }
};
