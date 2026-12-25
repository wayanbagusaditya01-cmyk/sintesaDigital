<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        abort_unless(
            DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('modules.module_key', $moduleKey)
                ->where('school_modules.is_enabled', true)
                ->exists(),
            404,
            'Modul ini sedang tidak aktif.',
        );

        return $next($request);
    }
}
