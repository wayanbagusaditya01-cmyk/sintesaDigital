<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jadwal pembelajaran mingguan dengan konteks tahun ajaran dan kelas Core.
        Schema::create('academic_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teaching_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('class_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->unsignedSmallInteger('lesson_period')->nullable();
            $table->string('time_label', 50)->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->index(
                ['academic_year_id', 'semester_id', 'day_of_week'],
                'academic_schedule_period_index',
            );
            $table->index(
                ['class_id', 'day_of_week'],
                'academic_schedule_class_index',
            );
            $table->index(
                ['teacher_profile_id', 'day_of_week'],
                'academic_schedule_teacher_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_schedules');
    }
};
