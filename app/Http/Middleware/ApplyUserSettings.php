<?php

namespace App\Http\Middleware;

use App\Models\Core\SchoolSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserSettings
{
    private const DATE_FORMATS = ['d/m/Y', 'd-m-Y', 'Y-m-d'];

    public function handle(Request $request, Closure $next): Response
    {
        $schoolSettings = SchoolSetting::query()
            ->whereIn('setting_key', ['timezone', 'date_format'])
            ->get()
            ->mapWithKeys(fn (SchoolSetting $setting): array => [$setting->setting_key => $setting->setting_value]);
        $userPreferences = $request->user()->preferences()
            ->whereIn('preference_key', ['timezone', 'date_format'])
            ->get()
            ->mapWithKeys(fn ($preference): array => [$preference->preference_key => $preference->value]);
        $timezone = $userPreferences->get('timezone')
            ?? $schoolSettings->get('timezone')
            ?? config('app.timezone');
        $dateFormat = $userPreferences->get('date_format')
            ?? $schoolSettings->get('date_format')
            ?? 'd/m/Y';

        abort_unless(in_array($timezone, timezone_identifiers_list(), true), 500, 'Zona waktu tersimpan tidak valid.');
        abort_unless(in_array($dateFormat, self::DATE_FORMATS, true), 500, 'Format tanggal tersimpan tidak valid.');

        date_default_timezone_set($timezone);
        Carbon::setLocale('id');
        config(['app.date_format' => $dateFormat]);

        return $next($request);
    }
}
