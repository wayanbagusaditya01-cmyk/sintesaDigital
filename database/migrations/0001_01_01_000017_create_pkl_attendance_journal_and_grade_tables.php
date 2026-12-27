<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Absensi PKL yang terhubung dengan penempatan siswa.
        Schema::create('pkl_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_placement_id')->constrained()->restrictOnDelete();
            $table->date('attendance_date');
            $table->string('status', 30);
            $table->time('time_in')->nullable();
            $table->time('time_out')->nullable();
            $table->unsignedSmallInteger('late_minutes')->nullable();
            $table->unsignedSmallInteger('early_leave_minutes')->nullable();
            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('check_in_accuracy_meters')->nullable();
            $table->unsignedInteger('check_in_distance_meters')->nullable();
            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('check_out_accuracy_meters')->nullable();
            $table->unsignedInteger('check_out_distance_meters')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('photo_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->timestamps();
            $table->unique(
                ['pkl_placement_id', 'attendance_date'],
                'pkl_attendance_placement_date_unique',
            );
            $table->index(['attendance_date', 'status']);
        });

        // Jurnal kegiatan siswa yang terikat pada penempatan PKL.
        Schema::create('pkl_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_placement_id')->constrained()->restrictOnDelete();
            $table->date('activity_date');
            $table->string('title', 150);
            $table->longText('activity');
            $table->string('documentation_url', 2048)->nullable();
            $table->foreignId('documentation_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->string('status', 30)->default('draft');
            $table->text('mentor_note')->nullable();
            $table->foreignId('reviewed_by_mentor_id')->nullable()->constrained('pkl_mentors')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(
                ['pkl_placement_id', 'activity_date'],
                'pkl_journal_placement_date_index',
            );
            $table->index(
                ['status', 'activity_date'],
                'pkl_journal_status_date_index',
            );
        });

        // Riwayat review jurnal oleh pembimbing.
        Schema::create('pkl_journal_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_journal_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pkl_mentor_id')->nullable()->constrained('pkl_mentors')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();
            $table->unique(
                ['pkl_journal_entry_id', 'pkl_mentor_id'],
                'pkl_journal_mentor_review_unique',
            );
        });

        // Nilai akhir PKL yang terhubung ke penempatan dan pembimbing.
        Schema::create('pkl_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_placement_id')->constrained()->restrictOnDelete();
            $table->foreignId('pkl_mentor_id')->nullable()->constrained('pkl_mentors')->nullOnDelete();
            $table->decimal('score', 5, 2);
            $table->text('feedback')->nullable();
            $table->string('status', 30)->default('draft');
            $table->date('graded_on')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(
                ['pkl_placement_id', 'pkl_mentor_id'],
                'pkl_grade_placement_mentor_unique',
            );
            $table->index(
                ['status', 'graded_on'],
                'pkl_grade_status_date_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pkl_grades');
        Schema::dropIfExists('pkl_journal_reviews');
        Schema::dropIfExists('pkl_journal_entries');
        Schema::dropIfExists('pkl_attendance_records');
    }
};
