<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()?->roles()->where('name', 'Student')->where('roles.is_active', true)->exists()) {
            return redirect()->route('student.exams.index');
        }
        if ($request->user()?->roles()->where('name', 'Teacher')->where('roles.is_active', true)->exists()) {
            return redirect()->route('teacher.exams.dashboard');
        }
        if (
            $request->user()?->roles()->where('name', 'Counselor')->where('roles.is_active', true)->exists()
            && DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('modules.module_key', 'student-affairs')
                ->where('school_modules.is_enabled', true)
                ->exists()
        ) {
            return redirect()->route('counselor.affairs.dashboard');
        }
        if ($request->user()?->roles()->where('name', 'PklMentor')->where('roles.is_active', true)->exists()) {
            return redirect()->route('mentor.pkl.dashboard');
        }
        if (
            $request->user()?->roles()->where('name', 'PklCoordinator')->where('roles.is_active', true)->exists()
            && DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('modules.module_key', 'internships')
                ->where('school_modules.is_enabled', true)
                ->exists()
        ) {
            return redirect()->route('modules.internships.home');
        }

        $users = $this->count('users', fn (Builder $query) => $query->where('is_active', true));
        $modules = $this->enabledModules();
        $moduleConfigurationAvailable = Schema::hasTable('modules') && Schema::hasTable('school_modules');
        $pendingTasks = $this->pendingTasks();
        $todayActivities = $this->count('activity_logs', fn (Builder $query) => $query
            ->where('occurred_at', '>=', today())
            ->where('occurred_at', '<', today()->addDay()));

        $activities = Schema::hasTable('activity_logs') && Schema::hasTable('users')
            ? DB::table('activity_logs')
                ->leftJoin('users', 'users.id', '=', 'activity_logs.actor_user_id')
                ->orderByDesc('activity_logs.occurred_at')
                ->limit(6)
                ->get([
                    'activity_logs.action',
                    'activity_logs.module_key',
                    'activity_logs.occurred_at',
                    'users.name as actor_name',
                ])
                ->map(fn (object $activity): array => [
                    'activity' => $activity->action,
                    'actor' => $activity->actor_name ?? 'Pengguna tidak diketahui',
                    'module' => config("modules.domains.{$activity->module_key}.name", $activity->module_key ? $activity->module_key : 'Data dasar'),
                    'time' => Carbon::parse($activity->occurred_at)->diffForHumans(),
                ])
                ->all()
            : [];

        $announcements = Schema::hasTable('announcements')
            ? DB::table('announcements')
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->where(fn (Builder $query) => $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()))
                ->orderByDesc('published_at')
                ->limit(3)
                ->get(['title', 'content', 'published_at'])
            : collect();

        $moduleRecords = $this->moduleRecords();
        $search = trim((string) $request->query('q', ''));
        $searchResults = $search === ''
            ? collect()
            : $moduleRecords->filter(fn (object $module): bool => str_contains(
                mb_strtolower($module->name.' '.$module->description),
                mb_strtolower($search),
            ))->values();

        $notifications = auth()->check() && Schema::hasTable('notifications')
            ? DB::table('notifications')
                ->where('user_id', auth()->id())
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
            : collect();

        return view('dashboard', [
            'stats' => [
                ['label' => 'Pengguna aktif', 'value' => $users, 'note' => $users === null ? 'Data belum tersedia' : 'Akun yang dapat digunakan'],
                ['label' => 'Modul aktif', 'value' => $moduleConfigurationAvailable ? $modules->count() : null, 'note' => $moduleConfigurationAvailable ? 'Sesuai pengaturan sekolah' : 'Konfigurasi belum tersedia'],
                ['label' => 'Tugas tertunda', 'value' => $pendingTasks, 'note' => $pendingTasks === null ? 'Data antrean belum tersedia' : 'Antrean lintas modul'],
                ['label' => 'Aktivitas hari ini', 'value' => $todayActivities, 'note' => $todayActivities === null ? 'Log aktivitas belum tersedia' : 'Catatan pada log aktivitas'],
            ],
            'tasks' => $this->taskQueues(),
            'activities' => $activities,
            'announcements' => $announcements,
            'modules' => $modules,
            'moduleConfigurationAvailable' => $moduleConfigurationAvailable,
            'announcementAvailable' => Schema::hasTable('announcements'),
            'search' => $search,
            'searchResults' => $searchResults,
            'notifications' => $notifications,
        ]);
    }

    private function count(string $table, \Closure $filter): ?int
    {
        return Schema::hasTable($table) ? $filter(DB::table($table))->count() : null;
    }

    private function enabledModules()
    {
        if (! Schema::hasTable('modules') || ! Schema::hasTable('school_modules')) {
            return collect();
        }

        return DB::table('modules')
            ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
            ->where('school_modules.is_enabled', true)
            ->orderBy('modules.name')
            ->get(['modules.module_key', 'modules.name', 'modules.description'])
            ->map(fn (object $module): object => $this->presentModule($module));
    }

    private function moduleRecords()
    {
        if (! Schema::hasTable('modules') || ! Schema::hasTable('school_modules')) {
            return collect();
        }

        return DB::table('modules')
            ->leftJoin('school_modules', 'school_modules.module_id', '=', 'modules.id')
            ->where('school_modules.is_enabled', true)
            ->orderBy('modules.name')
            ->get(['modules.module_key', 'modules.name', 'modules.description'])
            ->map(fn (object $module): object => $this->presentModule($module));
    }

    private function presentModule(object $module): object
    {
        $definition = config("modules.domains.{$module->module_key}");
        if (is_array($definition)) {
            $module->name = $definition['name'];
            $module->description = $definition['description'];
            $module->icon = $definition['icon'] ?? 'grid';
        }

        return $module;
    }

    private function pendingTasks(): ?int
    {
        $queues = [
            ['admission_application_documents', ['submitted']],
            ['student_leave_requests', ['pending']],
            ['pkl_journal_entries', ['submitted']],
            ['exam_access_requests', ['menunggu', 'pending']],
            ['duty_reports', ['pending']],
        ];
        $available = false;
        $total = 0;

        foreach ($queues as [$table, $statuses]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $available = true;
            $total += DB::table($table)->whereIn('status', $statuses)->count();
        }

        return $available ? $total : null;
    }

    private function taskQueues(): array
    {
        $queues = [
            ['SPMB', 'admission_application_documents', ['submitted']],
            ['Kesiswaan', 'student_leave_requests', ['pending']],
            ['PKL', 'pkl_journal_entries', ['submitted']],
            ['Ujian', 'exam_access_requests', ['menunggu', 'pending']],
            ['Piket kelas', 'duty_reports', ['pending']],
        ];

        return collect($queues)
            ->filter(fn (array $queue): bool => Schema::hasTable($queue[1]))
            ->map(fn (array $queue): array => [
                'module' => $queue[0],
                'count' => DB::table($queue[1])->whereIn('status', $queue[2])->count(),
            ])
            ->filter(fn (array $queue): bool => $queue['count'] > 0)
            ->values()
            ->all();
    }
}
