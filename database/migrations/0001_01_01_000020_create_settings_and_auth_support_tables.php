<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $modules = [
        ['module_key' => 'core', 'name' => 'Core', 'description' => 'Layanan bersama dan konfigurasi sekolah.', 'is_core' => true],
        ['module_key' => 'admissions', 'name' => 'SPMB', 'description' => 'Penerimaan siswa baru.', 'is_core' => false],
        ['module_key' => 'student-affairs', 'name' => 'Kesiswaan', 'description' => 'Layanan dan presensi siswa.', 'is_core' => true],
        ['module_key' => 'internships', 'name' => 'PKL', 'description' => 'Pengelolaan praktik kerja lapangan.', 'is_core' => false],
        ['module_key' => 'academics', 'name' => 'Akademik', 'description' => 'Jadwal dan data akademik.', 'is_core' => false],
        ['module_key' => 'exams', 'name' => 'Ujian', 'description' => 'Ujian dan penilaian.', 'is_core' => false],
    ];

    public function up(): void
    {
        Schema::table('school_profile', function (Blueprint $table): void {
            $table->string('website')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('principal_person_id')->nullable()->constrained('people')->nullOnDelete();
        });

        Schema::create('user_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('preference_key', 100);
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'preference_key']);
        });

        $now = now();
        foreach ($this->modules as $module) {
            DB::table('modules')->insertOrIgnore($module + [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($this->modules as $module) {
            $moduleId = DB::table('modules')->where('module_key', $module['module_key'])->value('id');
            DB::table('school_modules')->insertOrIgnore([
                'module_id' => $moduleId,
                'is_enabled' => in_array($module['module_key'], ['core', 'student-affairs'], true),
                'settings' => null,
                'activated_at' => in_array($module['module_key'], ['core', 'student-affairs'], true) ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');

        Schema::table('school_profile', function (Blueprint $table): void {
            $table->dropForeign(['principal_person_id']);
            $table->dropColumn(['website', 'is_active', 'principal_person_id']);
        });

    }
};
