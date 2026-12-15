<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Periode PKL tersendiri dengan relasi akademik yang opsional.
        Schema::create('pkl_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 30)->default('waiting')->index();
            $table->timestamps();
        });

        // Master perusahaan atau tempat pelaksanaan PKL.
        Schema::create('pkl_places', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->text('address')->nullable();
            $table->string('contact', 100)->nullable();
            $table->string('email')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('attendance_radius_meters')->default(150);
            $table->json('work_days')->nullable();
            $table->time('check_in_start')->nullable();
            $table->time('check_in_end')->nullable();
            $table->time('check_out_start')->nullable();
            $table->time('check_out_end')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Hari libur pada masing-masing tempat PKL.
        Schema::create('pkl_place_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_place_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('name', 150);
            $table->timestamps();
            $table->index(
                ['pkl_place_id', 'starts_on', 'ends_on'],
                'pkl_place_holiday_period_index',
            );
        });

        // Pembimbing PKL dengan identitas dan akun Core yang opsional.
        Schema::create('pkl_mentors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('teacher_profile_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('pkl_place_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mentor_type', 30);
            $table->string('employee_number', 32)->nullable();
            $table->string('position', 150)->nullable();
            $table->string('phone', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['mentor_type', 'is_active']);
        });

        // Penempatan siswa sebagai konteks utama seluruh transaksi PKL.
        Schema::create('pkl_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('pkl_place_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id')->nullable();
            $table->foreignId('school_mentor_id')->nullable()->constrained('pkl_mentors')->nullOnDelete();
            $table->foreignId('industry_mentor_id')->nullable()->constrained('pkl_mentors')->nullOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->foreign(
                ['student_enrollment_id', 'student_profile_id'],
                'pkl_placements_enrollment_profile_fk',
            )
                ->references(['id', 'student_profile_id'])
                ->on('student_enrollments')
                ->restrictOnDelete();
            $table->index(
                ['pkl_period_id', 'student_profile_id', 'status'],
                'pkl_placement_period_student_index',
            );
            $table->index(
                ['pkl_place_id', 'status'],
                'pkl_placement_place_status_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pkl_placements');
        Schema::dropIfExists('pkl_mentors');
        Schema::dropIfExists('pkl_place_holidays');
        Schema::dropIfExists('pkl_places');
        Schema::dropIfExists('pkl_periods');
    }
};
