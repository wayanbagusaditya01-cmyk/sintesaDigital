<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class PklNotification
{
    public static function forPlacement(
        int $placementId,
        string $title,
        string $body,
        string $actionUrl,
    ): void {
        $userId = DB::table('pkl_placements')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('users', 'users.person_id', '=', 'student_profiles.person_id')
            ->where('pkl_placements.id', $placementId)
            ->where('users.is_active', true)
            ->value('users.id');

        if (! $userId) {
            return;
        }

        DB::table('notifications')->insert([
            'user_id' => $userId,
            'type' => 'pkl',
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
