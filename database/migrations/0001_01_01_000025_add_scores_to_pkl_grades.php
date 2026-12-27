<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pkl_grades', function (Blueprint $table): void {
            $table->json('scores')->nullable()->after('score');
        });
    }

    public function down(): void
    {
        Schema::table('pkl_grades', function (Blueprint $table): void {
            $table->dropColumn('scores');
        });
    }
};
