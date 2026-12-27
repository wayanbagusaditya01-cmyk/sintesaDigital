<?php

use App\Http\Middleware\ApplyUserSettings;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsurePklManager;
use App\Http\Middleware\EnsurePklMentor;
use App\Http\Middleware\EnsureRoleProfile;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'administrator' => EnsureAdministrator::class,
            'role.profile' => EnsureRoleProfile::class,
            'module.enabled' => EnsureModuleEnabled::class,
            'pkl.manager' => EnsurePklManager::class,
            'pkl.mentor' => EnsurePklMentor::class,
            'user.settings' => ApplyUserSettings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
