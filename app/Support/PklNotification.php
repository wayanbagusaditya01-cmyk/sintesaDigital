<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class PklNotification
{
    public static function forCoordinators(string $title, string $body, ?string $actionUrl = null, ?int $coverLetterId = null): void
    {
        $coordinatorIds = DB::table('users')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('users.is_active', true)
            ->where('roles.name', 'PklCoordinator')
            ->where('roles.is_active', true)
            ->pluck('users.id');

        if ($coordinatorIds->isEmpty()) {
            return;
        }

        $now = now();
        DB::table('notifications')->insert($coordinatorIds->map(fn (int $userId): array => [
            'user_id' => $userId,
            'type' => 'pkl_cover_letter',
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'pkl_cover_letter_request_id' => $coverLetterId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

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
