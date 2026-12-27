<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('modules')
            ->where('module_key', 'exams')
            ->update(['is_core' => false]);
    }

    public function down(): void
    {
        DB::table('modules')
            ->where('module_key', 'exams')
            ->update(['is_core' => false]);
    }
};
