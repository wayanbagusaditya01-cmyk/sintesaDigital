<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Izin administrator bagi guru untuk memantau ruang ujian.
        Schema::create('teacher_room_monitoring_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(
                ['teacher_profile_id', 'room_id'],
                'teacher_room_permission_unique',
            );
        });

        // Penugasan guru sebagai pengawas untuk sesi ujian di ruang.
        Schema::create('exam_proctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_room_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
            $table->unique(
                ['exam_room_session_id', 'teacher_profile_id'],
                'exam_room_proctor_unique',
            );
        });

        // Detail riwayat pelanggaran yang tercatat selama pengerjaan.
        Schema::create('exam_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 100);
            $table->text('details');
            $table->json('metadata')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('occurred_at')->useCurrent()->index();
            $table->timestamps();
            $table->index(['exam_attempt_id', 'event_type']);
        });

        // Permintaan pembukaan akses siswa dengan satu permintaan per pengerjaan.
        Schema::create('exam_access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 30)->default('menunggu')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('requested_at')->useCurrent();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('exam_access_requests');
        Schema::dropIfExists('exam_violations');
        Schema::dropIfExists('exam_proctors');
        Schema::dropIfExists('teacher_room_monitoring_permissions');
    }
};
