<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_cards', function (Blueprint $table): void {
            $table->text('access_token_encrypted')->nullable()->after('access_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('exam_cards', function (Blueprint $table): void {
            $table->dropColumn('access_token_encrypted');
        });
    }
};
