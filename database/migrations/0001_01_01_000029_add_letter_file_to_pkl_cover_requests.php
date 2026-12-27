<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pkl_cover_letter_requests', function (Blueprint $table): void {
            $table->string('letter_file_path')->nullable();
            $table->string('letter_file_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pkl_cover_letter_requests', function (Blueprint $table): void {
            $table->dropColumn(['letter_file_path', 'letter_file_name']);
        });
    }
};
