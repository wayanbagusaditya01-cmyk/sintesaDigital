<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsurePklMentor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && $user->person_id, 403);
        abort_unless(
            $user->roles()->whereIn('name', ['PklMentor', 'Teacher'])->where('roles.is_active', true)->exists()
            && DB::table('pkl_mentors')
                ->where('is_active', true)
                ->where(function ($query) use ($user): void {
                    $query->where('user_id', $user->id)
                        ->orWhereExists(fn ($person) => $person
                            ->selectRaw('1')
                            ->from('teacher_profiles')
                            ->whereColumn('teacher_profiles.id', 'pkl_mentors.teacher_profile_id')
                            ->where('teacher_profiles.person_id', $user->person_id)
                            ->where('teacher_profiles.employment_status', 'active'));
                })
                ->exists(),
            403,
            'Akun ini tidak memiliki penugasan pembimbing PKL aktif.',
        );

        return $next($request);
    }
}
