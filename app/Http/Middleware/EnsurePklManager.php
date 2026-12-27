<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsurePklManager
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $isAdministrator = $user->roles()
            ->where('roles.name', 'Administrator')
            ->where('roles.is_active', true)
            ->exists();
        $isCoordinator = $user->roles()
            ->where('roles.name', 'PklCoordinator')
            ->where('roles.is_active', true)
            ->exists();

        abort_unless($isAdministrator || $isCoordinator, 403, 'Halaman ini hanya dapat diakses koordinator PKL.');

        if (! $isAdministrator) {
            abort_unless(
                DB::table('modules')
                    ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                    ->where('modules.module_key', 'internships')
                    ->where('school_modules.is_enabled', true)
                    ->exists(),
                403,
                'Modul PKL sedang dinonaktifkan.',
            );
        }

        return $next($request);
    }
}
