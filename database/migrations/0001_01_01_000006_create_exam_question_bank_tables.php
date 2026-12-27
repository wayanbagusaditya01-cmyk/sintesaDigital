<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paket soal yang dimiliki guru untuk mata pelajaran tertentu.
        Schema::create('question_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('normalized_name', 100);
            $table->timestamps();
            $table->unique(
                ['teacher_profile_id', 'subject_id', 'normalized_name'],
                'question_packages_owner_subject_name_unique',
            );
        });

        // Soal bank yang menggunakan identitas guru dan mata pelajaran Core.
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('teacher_profiles')->restrictOnDelete();
            $table->foreignId('question_package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('question_type', 30);
            $table->longText('content');
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->text('grading_guide')->nullable();
            $table->timestamps();
            $table->index(['subject_id', 'question_type']);
        });

        // Pilihan jawaban soal, termasuk kunci dan urutan tampilnya.
        Schema::create('answer_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->longText('content');
            $table->string('image_path')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['question_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_packages');
    }
};
