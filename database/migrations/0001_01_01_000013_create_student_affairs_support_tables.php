<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master kategori dan bobot pelanggaran Kesiswaan.
        Schema::create('violation_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('category', 50)->default('minor');
            $table->unsignedSmallInteger('points')->default(0);
            $table->text('sanction')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(
                ['is_active', 'category'],
                'violation_active_category_index',
            );
        });

        // Catatan kejadian pelanggaran siswa beserta histori perubahan poin.
        Schema::create('student_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->foreignId('violation_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('reported_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('handled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('occurred_on');
            $table->text('description')->nullable();
            $table->text('follow_up')->nullable();
            $table->string('handling_status', 50)->default('processing');
            $table->unsignedSmallInteger('points_before')->default(0);
            $table->unsignedSmallInteger('points_deducted')->default(0);
            $table->unsignedSmallInteger('points_after')->default(0);
            $table->foreignId('evidence_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->text('student_response')->nullable();
            $table->timestamp('response_completed_at')->nullable();
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'student_violation_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->index(
                ['student_profile_id', 'occurred_on'],
                'student_violation_profile_date_index',
            );
            $table->index(
                ['student_enrollment_id', 'occurred_on'],
                'student_violation_enrollment_index',
            );
            $table->index(
                ['handling_status', 'occurred_on'],
                'student_violation_status_index',
            );
        });

        // Layanan konseling siswa yang dipisahkan sebagai data sensitif.
        Schema::create('counseling_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->foreignId('counselor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('counselor_teacher_profile_id')->nullable()->constrained('teacher_profiles')->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('service_type', 100)->default('individual_counseling');
            $table->text('discussion_topic');
            $table->text('counseling_result')->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->boolean('is_confidential')->default(true);
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'counseling_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->index(
                ['student_profile_id', 'scheduled_at'],
                'counseling_student_time_index',
            );
            $table->index(
                ['counselor_user_id', 'scheduled_at'],
                'counseling_counselor_time_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counseling_sessions');
        Schema::dropIfExists('student_violations');
        Schema::dropIfExists('violation_types');
    }
};
