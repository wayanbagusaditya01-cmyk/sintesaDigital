<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data ekstrakurikuler beserta pembina melalui profil guru Core.
        Schema::create('extracurricular_activities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->foreignId('advisor_teacher_profile_id')->nullable()->constrained('teacher_profiles')->nullOnDelete();
            $table->string('meeting_day', 30)->nullable();
            $table->time('meeting_start_at')->nullable();
            $table->time('meeting_end_at')->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Keanggotaan siswa pada ekstrakurikuler dengan histori periode.
        Schema::create('extracurricular_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->foreignId('extracurricular_activity_id')->constrained()->cascadeOnDelete();
            $table->string('role', 50)->default('member');
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'extracurricular_member_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->unique(
                ['student_profile_id', 'extracurricular_activity_id', 'joined_on'],
                'extracurricular_membership_unique',
            );
            $table->index(
                ['extracurricular_activity_id', 'left_on'],
                'extracurricular_member_left_index',
            );
        });

        // Catatan prestasi siswa beserta lampiran sertifikat.
        Schema::create('student_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->string('name', 200);
            $table->string('level', 50)->default('school');
            $table->string('category', 100)->nullable();
            $table->unsignedSmallInteger('points')->default(0);
            $table->date('achieved_on');
            $table->foreignId('certificate_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'student_achievement_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->index(
                ['student_profile_id', 'achieved_on'],
                'student_achievement_profile_index',
            );
            $table->index(
                ['level', 'achieved_on'],
                'student_achievement_level_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_achievements');
        Schema::dropIfExists('extracurricular_memberships');
        Schema::dropIfExists('extracurricular_activities');
    }
};
