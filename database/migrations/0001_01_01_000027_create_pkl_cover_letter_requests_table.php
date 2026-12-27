<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pkl_cover_letter_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->unique()->constrained()->restrictOnDelete();
            $table->string('full_name', 150);
            $table->string('student_number', 50);
            $table->string('class_name', 100);
            $table->string('major_name', 150);
            $table->string('company_name', 150);
            $table->text('company_address');
            $table->string('company_leader_name', 150);
            $table->string('industry_mentor_name', 150)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('principal_name', 150);
            $table->string('school_mentor_name', 150);
            $table->string('letter_number', 100);
            $table->date('letter_date');
            $table->string('purpose', 255)->default('Permohonan Praktik Kerja Lapangan');
            $table->string('company_phone', 32)->nullable();
            $table->string('company_email')->nullable();
            $table->string('work_position', 150)->nullable();
            $table->unsignedSmallInteger('student_count')->default(1);
            $table->text('additional_notes')->nullable();
            $table->string('status', 30)->default('submitted')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pkl_cover_letter_requests');
    }
};
