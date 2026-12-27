<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laporan piket kelas dengan identitas pelapor dan bukti visual.
        Schema::create('duty_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('day_name', 30);
            $table->date('reported_on');
            $table->string('status', 30)->default('pending');
            $table->json('checklist')->nullable();
            $table->foreignId('evidence_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
            $table->unique(['class_id', 'reported_on']);
        });

        // Tugas kelas yang diberikan guru berdasarkan mata pelajaran.
        Schema::create('student_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->timestamp('deadline_at');
            $table->string('assignment_nature', 50)->default('individual');
            $table->string('submission_type', 100)->default('offline');
            $table->string('location')->nullable();
            $table->foreignId('attachment_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->index(
                ['class_id', 'status'],
                'student_assignment_class_status_index',
            );
            $table->index(
                ['teacher_profile_id', 'deadline_at'],
                'student_assignment_teacher_index',
            );
        });

        // Pengumpulan tugas siswa beserta penilaian dan umpan balik.
        Schema::create('student_assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('answer_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->text('student_notes')->nullable();
            $table->timestamp('submitted_at');
            $table->string('status', 30)->default('submitted');
            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedBigInteger('graded_by_teacher_profile_id')->nullable();
            $table->foreign(
                'graded_by_teacher_profile_id',
                'student_submission_grader_fk',
            )
                ->references('id')
                ->on('teacher_profiles')
                ->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(
                ['student_assignment_id', 'student_profile_id'],
                'student_assignment_submission_unique',
            );
            $table->index(
                ['student_assignment_id', 'status'],
                'student_submission_status_index',
            );
        });

        // Pengumuman lintas modul yang ditujukan kepada peran tertentu.
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('content');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        // Tujuan pengumuman berdasarkan peran Core.
        Schema::create('announcement_role_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['announcement_id', 'role_id']);
        });

        // Status baca pengumuman untuk setiap pengguna.
        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->timestamps();
            $table->unique(['announcement_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcement_role_targets');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('student_assignment_submissions');
        Schema::dropIfExists('student_assignments');
        Schema::dropIfExists('duty_reports');
    }
};
