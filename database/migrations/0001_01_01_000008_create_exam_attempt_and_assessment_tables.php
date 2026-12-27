<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sesi pengerjaan siswa beserta ringkasan waktu, nilai, dan pelanggaran.
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_enrollment_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('deadline_at')->nullable();
            $table->decimal('final_score', 8, 2)->nullable();
            $table->unsignedInteger('focus_violation_count')->default(0);
            $table->unsignedInteger('focus_violation_cycle_count')->default(0);
            $table->unsignedInteger('access_recovery_count')->default(0);
            $table->timestamps();
            $table->unique(
                ['exam_schedule_id', 'student_enrollment_id'],
                'exam_attempt_schedule_enrollment_unique',
            );
            $table->index(
                ['exam_schedule_id', 'student_enrollment_id'],
                'exam_attempt_schedule_student_index',
            );
            $table->index(
                ['student_enrollment_id', 'status'],
                'exam_attempt_student_status_index',
            );
        });

        // Snapshot soal yang diterima siswa agar histori tidak berubah saat bank diedit.
        Schema::create('exam_attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_question_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('source_question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->unsignedSmallInteger('question_number');
            $table->string('question_type_snapshot', 30);
            $table->longText('content_snapshot');
            $table->string('image_path_snapshot')->nullable();
            $table->text('grading_guide_snapshot')->nullable();
            $table->decimal('score_weight', 8, 2);
            $table->timestamps();
            $table->unique(
                ['exam_attempt_id', 'question_number'],
                'exam_attempt_question_number_unique',
            );
        });

        // Snapshot pilihan jawaban dan urutannya untuk setiap siswa.
        Schema::create('exam_attempt_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_answer_option_id')->nullable()->constrained('answer_options')->nullOnDelete();
            $table->longText('content_snapshot');
            $table->string('image_path_snapshot')->nullable();
            $table->boolean('is_correct_snapshot')->default(false);
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
            $table->unique(
                ['exam_attempt_question_id', 'sort_order'],
                'exam_attempt_option_order_unique',
            );
        });

        // Jawaban siswa dan informasi penilaian otomatis maupun manual.
        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_question_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('selected_option_id')->nullable()->constrained('exam_attempt_options')->nullOnDelete();
            $table->mediumText('text_answer')->nullable();
            $table->decimal('automatic_score', 8, 2)->nullable();
            $table->decimal('manual_score', 8, 2)->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();
        });

        // Penanda ragu siswa pada soal tertentu dalam satu pengerjaan.
        Schema::create('exam_marked_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_question_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique('exam_attempt_question_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_marked_questions');
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_attempt_options');
        Schema::dropIfExists('exam_attempt_questions');
        Schema::dropIfExists('exam_attempts');
    }
};
