<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Profil khusus siswa yang terhubung dengan identitas individu.
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained()->restrictOnDelete();
            $table->string('student_number', 50)->nullable()->unique();
            $table->string('national_student_number', 30)->nullable()->unique();
            $table->date('admission_date')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
        });

        // Profil khusus guru beserta nomor identitas kepegawaiannya.
        Schema::create('teacher_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained()->restrictOnDelete();
            $table->string('employee_number', 50)->nullable()->unique();
            $table->string('teacher_registration_number', 50)->nullable()->unique();
            $table->string('employment_status', 30)->default('active')->index();
            $table->timestamps();
        });

        // Profil khusus tenaga kependidikan beserta nomor stafnya.
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained()->restrictOnDelete();
            $table->string('staff_number', 50)->nullable()->unique();
            $table->string('employment_status', 30)->default('active')->index();
            $table->timestamps();
        });

        // Profil khusus administrator yang terhubung dengan identitas individu.
        schema::create('admin_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained()->restrictOnDelete();
            $table->string('admin_number', 50)->nullable()->unique();
            $table->string('employment_status', 30)->default('active')->index();
            $table->timestamps();
        });

        // Wali individu yang dapat dikaitkan dengan satu atau lebih profil siswa.
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained()->restrictOnDelete();
            $table->string('occupation', 100)->nullable();
            $table->timestamps();
        });

        // Relasi banyak-ke-banyak siswa dengan wali beserta perannya.
        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->restrictOnDelete();
            $table->string('relationship', 50);
            $table->boolean('is_primary')->default(false);
            $table->boolean('can_receive_notifications')->default(true);
            $table->timestamps();
            $table->unique(['student_profile_id', 'guardian_id']);
            $table->index(['student_profile_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('teacher_profiles');
        Schema::dropIfExists('student_profiles');
        schema::dropIfExists('admin_profiles');
    }
};
