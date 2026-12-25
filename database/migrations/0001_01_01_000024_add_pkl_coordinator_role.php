<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->updateOrInsert(
            ['name' => 'PklCoordinator'],
            [
                'description' => 'Koordinator operasional modul PKL.',
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('name', 'PklCoordinator')->value('id');
        if ($roleId && ! DB::table('user_roles')->where('role_id', $roleId)->exists()) {
            DB::table('roles')->where('id', $roleId)->delete();
        }
    }
};
