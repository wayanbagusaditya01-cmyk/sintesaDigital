<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel ringkasan biaya, potongan, dan status daftar ulang pendaftar.
        Schema::create('admission_fee_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('tuition_discount_percent', 5, 2)->nullable();
            $table->string('tuition_discount_duration', 50)->nullable();
            $table->decimal('development_fee_discount_percent', 5, 2)->nullable();
            $table->string('development_fee_discount_duration', 50)->nullable();
            $table->decimal('path_discount_percent', 5, 2)->nullable();
            $table->decimal('program_discount_percent', 5, 2)->nullable();
            $table->decimal('period_discount_percent', 5, 2)->nullable();
            $table->decimal('minimum_reenrollment_amount', 12, 2)->nullable();
            $table->text('discount_notes')->nullable();
            $table->string('reenrollment_status', 50)->default('pending');
            $table->string('uniform_status', 50)->default('unpaid');
            $table->boolean('is_refunded')->default(false);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->timestamp('refunded_at')->nullable();
            $table->text('refund_notes')->nullable();
            $table->timestamps();
        });

        // Tabel transaksi pembayaran dan kuitansi pendaftaran.
        Schema::create('admission_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_number', 50)->unique();
            $table->string('transaction_type', 30)->default('payment');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('payment_method', 50)->default('cash');
            $table->date('paid_on');
            $table->text('notes')->nullable();
            $table->foreignId('received_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receiver_name_snapshot', 100)->nullable();
            $table->timestamps();
            $table->index(
                ['admission_application_id', 'paid_on'],
                'admission_payment_date_index',
            );
        });

        // Tabel rincian komponen untuk setiap transaksi pembayaran.
        Schema::create('admission_payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_payment_id')->constrained()->cascadeOnDelete();
            $table->string('category', 50);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_payment_items');
        Schema::dropIfExists('admission_payments');
        Schema::dropIfExists('admission_fee_summaries');
    }
};
