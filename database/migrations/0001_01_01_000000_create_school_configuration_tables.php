<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Profil utama sekolah untuk satu instalasi.
        Schema::create('school_profile', function (Blueprint $table) {
            $table->id();
            $table->string('singleton_key')->storedAs("'school'")->unique();
            $table->string('name');
            $table->string('npsn', 10)->nullable()->unique();
            $table->string('education_level', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('principal_name')->nullable();
            $table->string('principal_nip', 30)->nullable();
            $table->string('principal_email')->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        // Pengaturan umum sekolah dengan pasangan kunci dan nilai.
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->json('setting_value')->nullable();
            $table->string('group_name', 100)->nullable()->index();
            $table->timestamps();
        });

        // Katalog modul yang tersedia dalam ekosistem aplikasi.
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('module_key', 100)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_core')->default(false);
            $table->timestamps();
        });

        // Status aktivasi dan pengaturan modul untuk sekolah.
        Schema::create('school_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->unique()->constrained()->restrictOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->json('settings')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_modules');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('school_settings');
        Schema::dropIfExists('school_profile');
    }
};
