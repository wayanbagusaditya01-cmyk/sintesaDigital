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
            ->whereIn('preference_key', [
                'timezone',
                'date_format',
                'language',
                'appearance_mode',
                'appearance_density',
                'appearance_theme',
            ])
            ->get()
            ->mapWithKeys(fn ($preference): array => [$preference->preference_key => $preference->value]);
        $timezone = $userPreferences->get('timezone')
            ?? $schoolSettings->get('timezone')
            ?? config('app.timezone');
        $dateFormat = $userPreferences->get('date_format')
            ?? $schoolSettings->get('date_format')
            ?? 'd/m/Y';
        $language = $userPreferences->get('language') ?? 'id';
        $appearance = [
            'mode' => $userPreferences->get('appearance_mode') ?? 'light',
            'density' => $userPreferences->get('appearance_density') ?? 'comfortable',
            'theme' => $userPreferences->get('appearance_theme') ?? 'default',
        ];

        abort_unless(in_array($timezone, timezone_identifiers_list(), true), 500, 'Zona waktu tersimpan tidak valid.');
        abort_unless(in_array($dateFormat, self::DATE_FORMATS, true), 500, 'Format tanggal tersimpan tidak valid.');
        abort_unless(in_array($language, ['id', 'en'], true), 500, 'Bahasa tersimpan tidak valid.');
        abort_unless(isset(config('appearance.modes')[$appearance['mode']]), 500, 'Mode tampilan tersimpan tidak valid.');
        abort_unless(isset(config('appearance.densities')[$appearance['density']]), 500, 'Kerapatan tampilan tersimpan tidak valid.');
        abort_unless(isset(config('appearance.themes')[$appearance['theme']]), 500, 'Tema tampilan tersimpan tidak valid.');

        date_default_timezone_set($timezone);
        Carbon::setLocale($language);
        config(['app.date_format' => $dateFormat, 'app.locale' => $language]);
        view()->share('appearanceSettings', $appearance);
        view()->share('appearanceTheme', config('appearance.themes.'.$appearance['theme']));

        return $next($request);
    }
}
