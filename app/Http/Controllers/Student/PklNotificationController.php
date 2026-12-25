<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PklNotificationController
{
    public function index(Request $request): View
    {
        $unread = $request->boolean('unread');
        $notifications = DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->where('type', 'pkl')
            ->when($unread, fn ($query) => $query->whereNull('read_at'))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();
        $unreadCount = DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->where('type', 'pkl')
            ->whereNull('read_at')
            ->count();

        return view('student.internships.notifications', compact('notifications', 'unread', 'unreadCount'));
    }

    public function read(Request $request, int $notification): RedirectResponse
    {
        $record = DB::table('notifications')
            ->where('id', $notification)
            ->where('user_id', $request->user()->id)
            ->where('type', 'pkl')
            ->firstOrFail();
        DB::table('notifications')->where('id', $record->id)->update([
            'read_at' => $record->read_at ?? now(),
            'updated_at' => now(),
        ]);

        $path = parse_url((string) $record->action_url, PHP_URL_PATH);
        $query = parse_url((string) $record->action_url, PHP_URL_QUERY);
        if (is_string($path) && str_starts_with($path, '/')) {
            return redirect()->to($path.($query ? '?'.$query : ''));
        }

        return redirect()->route('student.pkl.notifications');
    }

    public function readAll(Request $request): RedirectResponse
    {
        DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->where('type', 'pkl')
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return back(fallback: route('student.pkl.notifications'))->with('success', 'Semua notifikasi PKL ditandai telah dibaca.');
    }
}
