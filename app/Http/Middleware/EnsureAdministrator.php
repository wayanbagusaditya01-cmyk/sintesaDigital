<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->roles()
                ->where('name', 'Administrator')
                ->where('roles.is_active', true)
                ->exists(),
            403,
            'Halaman ini hanya dapat diakses administrator.',
        );

        return $next($request);
    }
}
