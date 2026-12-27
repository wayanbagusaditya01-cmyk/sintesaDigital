<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class PklNotificationController
{
    public function downloadLetter(Request $request, int $notification): StreamedResponse
    {
        $letter = DB::table('notifications')
            ->join('pkl_cover_letter_requests', 'pkl_cover_letter_requests.id', '=', 'notifications.pkl_cover_letter_request_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_cover_letter_requests.student_profile_id')
            ->join('users', 'users.person_id', '=', 'student_profiles.person_id')
            ->where('notifications.id', $notification)->where('notifications.user_id', $request->user()->id)
            ->where('users.id', $request->user()->id)->where('notifications.type', 'pkl')
            ->where('pkl_cover_letter_requests.status', 'sent')
            ->first(['pkl_cover_letter_requests.letter_file_path', 'pkl_cover_letter_requests.letter_file_name']);
        abort_unless($letter?->letter_file_path && Storage::disk('local')->exists($letter->letter_file_path), 404);

        return Storage::disk('local')->download($letter->letter_file_path, $letter->letter_file_name);
    }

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
