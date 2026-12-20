<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ruang fisik sekolah yang dapat dipakai lintas modul.
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('code', 50)->nullable()->unique();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('room_type', 50)->default('general')->index();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // Notifikasi lintas modul beserta status baca penerima.
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 100);
            $table->string('title');
            $table->text('body');
            $table->string('action_url', 2048)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        // Metadata file yang disimpan tanpa isi biner di database.
        Schema::create('file_assets', function (Blueprint $table) {
            $table->id();
            $table->string('original_name');
            $table->string('storage_path');
            $table->string('disk', 100);
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->char('checksum', 64)->nullable()->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('attachable');
            $table->timestamps();
        });

        // Riwayat aktivitas dan perubahan data lintas modul.
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('module_key', 100)->nullable()->index();
            $table->string('action', 150);
            $table->nullableMorphs('subject');
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('occurred_at')->useCurrent()->index();
            $table->index(['actor_user_id', 'occurred_at']);
        });

        // Kalender sekolah untuk kegiatan dan tanggal penting.
        Schema::create('school_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('event_type', 100)->index();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_all_day')->default(false);
            $table->string('status', 30)->default('scheduled')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_calendar_events');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('file_assets');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('rooms');
    }
};
