<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleProfile
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $profile = match ($role) {
            'Student' => ['student_profiles', 'status', 'active'],
            'Teacher' => ['teacher_profiles', 'employment_status', 'active'],
            'Counselor' => ['teacher_profiles', 'employment_status', 'active'],
            default => abort(404),
        };
        $user = $request->user();

        abort_unless(
            $user
                && $user->is_active
                && $user->person_id
                && $user->roles()->where('name', $role)->where('roles.is_active', true)->exists()
                && DB::table($profile[0])->where('person_id', $user->person_id)->where($profile[1], $profile[2])->exists(),
            403,
            'Akun ini tidak memiliki profil aktif untuk mengakses halaman tersebut.',
        );

        return $next($request);
    }
}
