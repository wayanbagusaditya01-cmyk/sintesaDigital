<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan kehadiran harian siswa beserta konteks penempatan kelas.
        Schema::create('student_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('recorded_on');
            $table->time('check_in_at')->nullable();
            $table->time('check_out_at')->nullable();
            $table->string('status', 30)->default('present');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->foreignId('photo_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'student_attendance_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->unique(['student_profile_id', 'recorded_on']);
            $table->index(
                ['recorded_on', 'status'],
                'student_attendance_status_index',
            );
            $table->index(
                ['student_enrollment_id', 'recorded_on'],
                'student_attendance_enrollment_index',
            );
        });

        // Permohonan izin atau ketidakhadiran siswa beserta hasil verifikasinya.
        Schema::create('student_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->string('leave_type', 30);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedSmallInteger('duration_days')->default(1);
            $table->text('reason');
            $table->foreignId('evidence_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->string('status', 30)->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'student_leave_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->index(
                ['student_profile_id', 'starts_on'],
                'student_leave_profile_date_index',
            );
            $table->index(
                ['status', 'starts_on'],
                'student_leave_status_date_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_leave_requests');
        Schema::dropIfExists('student_attendance_records');
    }
};
