<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel siklus penerimaan siswa yang terpisah dari tahun ajaran.
        Schema::create('admission_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Tabel gelombang pendaftaran dalam satu siklus penerimaan.
        Schema::create('admission_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_cycle_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->date('opens_on');
            $table->date('closes_on');
            $table->string('discount_description')->nullable();
            $table->string('status', 30)->default('planned')->index();
            $table->timestamps();
            $table->unique(['admission_cycle_id', 'name']);
            $table->unique(['id', 'admission_cycle_id'], 'admission_periods_id_cycle_unique');
        });

        // Tabel jalur penerimaan yang dapat dipilih calon siswa.
        Schema::create('admission_paths', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tabel program penerimaan dan kuota jurusan per siklus.
        Schema::create('admission_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_cycle_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quota')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['admission_cycle_id', 'department_id']);
            $table->unique(['id', 'admission_cycle_id'], 'admission_programs_id_cycle_unique');
        });

        // Tabel calon siswa yang menghubungkan identitas, akun, dan profil siswa.
        Schema::create('admission_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('student_profile_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('previous_school_name', 150)->nullable();
            $table->timestamps();
        });

        // Tabel pendaftaran beserta pilihan, status, dan snapshot identitas saat mendaftar.
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_applicant_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_cycle_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('admission_period_id');
            $table->unsignedBigInteger('admission_program_id');
            $table->foreignId('admission_path_id')->constrained()->restrictOnDelete();
            $table->string('registration_number', 30)->unique();
            $table->string('sub_path_code', 100)->nullable();
            $table->string('sub_path_name')->nullable();
            $table->string('voucher_type', 50)->nullable();
            $table->string('voucher_code', 100)->nullable();
            $table->boolean('timely_enrollment_agreement')->default(true);
            $table->date('applied_on');
            $table->string('status', 50)->default('draft')->index();
            $table->json('applicant_snapshot')->nullable();
            $table->timestamps();
            $table->foreign(['admission_period_id', 'admission_cycle_id'], 'admission_applications_period_cycle_fk')
                ->references(['id', 'admission_cycle_id'])
                ->on('admission_periods')
                ->restrictOnDelete();
            $table->foreign(['admission_program_id', 'admission_cycle_id'], 'admission_applications_program_cycle_fk')
                ->references(['id', 'admission_cycle_id'])
                ->on('admission_programs')
                ->restrictOnDelete();
            $table->index(
                ['admission_cycle_id', 'status'],
                'admission_cycle_status_index',
            );
        });

        // Tabel penugasan panitia kepada akun Core dalam satu siklus penerimaan.
        Schema::create('admission_committee_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_cycle_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('role_title', 100)->nullable();
            $table->string('assignment_area', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['admission_cycle_id', 'user_id']);
        });

        // Tabel wali yang menyimpan snapshot kontak untuk histori pendaftaran.
        Schema::create('admission_application_guardians', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admission_application_id');
            $table->foreign(
                'admission_application_id',
                'admission_guardian_application_fk',
            )
                ->references('id')
                ->on('admission_applications')
                ->cascadeOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained()->nullOnDelete();
            $table->string('relationship', 50);
            $table->string('name_snapshot', 150);
            $table->string('phone_snapshot', 30)->nullable();
            $table->string('occupation_snapshot', 100)->nullable();
            $table->text('address_snapshot')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index(
                ['admission_application_id', 'is_primary'],
                'admission_guardian_primary_index',
            );
        });

        // Tabel dokumen pendaftaran yang menunjuk metadata file Core.
        Schema::create('admission_application_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admission_application_id');
            $table->unsignedBigInteger('file_asset_id');
            $table->foreign(
                'admission_application_id',
                'admission_document_application_fk',
            )
                ->references('id')
                ->on('admission_applications')
                ->cascadeOnDelete();
            $table->foreign(
                'file_asset_id',
                'admission_document_asset_fk',
            )
                ->references('id')
                ->on('file_assets')
                ->restrictOnDelete();
            $table->string('document_type', 100);
            $table->string('status', 30)->default('submitted')->index();
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->index(
                ['admission_application_id', 'document_type'],
                'admission_document_type_index',
            );
        });

        // Tabel hasil verifikasi berkas dan pendaftaran oleh panitia.
        Schema::create('admission_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admission_application_id');
            $table->unsignedBigInteger('admission_committee_member_id');
            $table->unsignedBigInteger('admission_application_document_id')->nullable();
            $table->foreign(
                'admission_application_id',
                'admission_verification_application_fk',
            )
                ->references('id')
                ->on('admission_applications')
                ->cascadeOnDelete();
            $table->foreign(
                'admission_committee_member_id',
                'admission_verification_committee_fk',
            )
                ->references('id')
                ->on('admission_committee_members')
                ->restrictOnDelete();
            $table->foreign(
                'admission_application_document_id',
                'admission_verification_document_fk',
            )
                ->references('id')
                ->on('admission_application_documents')
                ->nullOnDelete();
            $table->string('status', 50);
            $table->text('notes')->nullable();
            $table->timestamp('verified_at');
            $table->timestamps();
            $table->index(
                ['admission_application_id', 'verified_at'],
                'admission_verification_time_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_verifications');
        Schema::dropIfExists('admission_application_documents');
        Schema::dropIfExists('admission_application_guardians');
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('admission_committee_members');
        Schema::dropIfExists('admission_applicants');
        Schema::dropIfExists('admission_programs');
        Schema::dropIfExists('admission_paths');
        Schema::dropIfExists('admission_periods');
        Schema::dropIfExists('admission_cycles');
    }
};
