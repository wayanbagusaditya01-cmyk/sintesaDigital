<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jadwal ujian dengan pengaturan waktu dan status pelaksanaan terpisah.
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('teacher_profiles')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('question_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('makeup_of_schedule_id')->nullable()->constrained('exam_schedules')->nullOnDelete();
            $table->string('title', 150);
            $table->string('exam_type', 50);
            $table->string('delivery_type', 20)->default('reguler');
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('visibility_status', 20)->default('nonaktif')->index();
            $table->string('execution_status', 20)->default('belum_dimulai')->index();
            $table->string('start_time_mode', 20)->default('jadwal');
            $table->string('end_time_mode', 20)->default('jadwal');
            $table->string('duration_calculation_mode', 30)->default('jadwal');
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(0);
            $table->boolean('show_scores')->default(false);
            $table->timestamps();
            $table->index(['academic_year_id', 'semester_id']);
            $table->index(['delivery_type', 'makeup_of_schedule_id']);
        });

        // Penghubung jadwal ujian dengan kelas-kelas Core yang menjadi peserta.
        Schema::create('exam_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['exam_schedule_id', 'class_id']);
        });

        // Daftar dan bobot soal yang digunakan pada jadwal ujian.
        Schema::create('exam_question_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('question_number');
            $table->decimal('score_weight', 8, 2);
            $table->timestamps();
            $table->unique(
                ['exam_schedule_id', 'question_number'],
                'exam_question_item_number_unique',
            );
            $table->unique(
                ['exam_schedule_id', 'question_id'],
                'exam_question_item_unique',
            );
        });

        // Sesi ruang untuk membuka dan menjalankan ujian per ruang.
        Schema::create('exam_room_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('tertutup')->index();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('opened_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['exam_schedule_id', 'room_id']);
            $table->unique(
                ['exam_schedule_id', 'id'],
                'exam_room_sessions_schedule_id_id_unique',
            );
        });

        // Penempatan enrollment siswa ke satu ruang pada jadwal tertentu.
        Schema::create('exam_room_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_room_session_id');
            $table->foreignId('student_enrollment_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->foreign(['exam_schedule_id', 'exam_room_session_id'])
                ->references(['exam_schedule_id', 'id'])
                ->on('exam_room_sessions')
                ->cascadeOnDelete();
            $table->unique(
                ['exam_schedule_id', 'student_enrollment_id'],
                'exam_room_student_unique',
            );
        });

        // Kartu ujian siswa dengan token yang disimpan dalam bentuk hash.
        Schema::create('exam_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->unique()->constrained()->restrictOnDelete();
            $table->char('access_token_hash', 64)->unique();
            $table->timestamps();
        });

        // Siswa yang terdaftar untuk mengikuti ujian susulan tertentu.
        Schema::create('makeup_exam_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('makeup_exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('student_enrollment_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(
                ['makeup_exam_schedule_id', 'student_enrollment_id'],
                'makeup_exam_candidate_unique',
            );
            $table->index(
                ['parent_exam_schedule_id', 'student_enrollment_id'],
                'makeup_exam_parent_student_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('makeup_exam_candidates');
        Schema::dropIfExists('exam_cards');
        Schema::dropIfExists('exam_room_students');
        Schema::dropIfExists('exam_room_sessions');
        Schema::dropIfExists('exam_question_items');
        Schema::dropIfExists('exam_classes');
        Schema::dropIfExists('exam_schedules');
    }
};
