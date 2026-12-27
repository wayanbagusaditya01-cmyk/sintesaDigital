<?php

namespace App\Http\Controllers\Modules;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PklCoverLetterActionController
{
    public function store(Request $request, int $notification): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:processing,ready,send'],
            'letter' => ['required_if:action,send', 'file', 'mimes:docx', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $notification, $data): void {
            $link = DB::table('notifications')->where('id', $notification)
                ->where('user_id', $request->user()->id)->where('type', 'pkl_cover_letter')->firstOrFail();
            $letter = DB::table('pkl_cover_letter_requests')->where('id', $link->pkl_cover_letter_request_id)
                ->lockForUpdate()->firstOrFail();
            $transitions = ['processing' => ['submitted', 'processing'], 'ready' => ['processing', 'ready'], 'send' => ['ready', 'sent']];
            [$expected, $next] = $transitions[$data['action']];
            if ($letter->status !== $expected) {
                throw ValidationException::withMessages(['action' => 'Tahap pengajuan sudah berubah. Muat ulang halaman.']);
            }
            $studentId = DB::table('student_profiles')->join('users', 'users.person_id', '=', 'student_profiles.person_id')
                ->where('student_profiles.id', $letter->student_profile_id)->where('users.is_active', true)->value('users.id');
            abort_unless($studentId, 422, 'Akun siswa tidak tersedia.');

            $updates = ['status' => $next, 'updated_at' => now()];
            if ($data['action'] === 'send') {
                $file = $request->file('letter');
                $updates['letter_file_path'] = $file->store('pkl/cover-letters', 'local');
                $updates['letter_file_name'] = 'surat-pengantar-pkl-'.$letter->id.'.docx';
            }
            DB::table('pkl_cover_letter_requests')->where('id', $letter->id)->update($updates);
            [$title, $body] = match ($data['action']) {
                'processing' => ['Surat pengantar PKL sedang diproses', 'Koordinator PKL sedang memproses pengajuan surat pengantar Anda.'],
                'ready' => ['Surat pengantar PKL dapat diambil', 'Surat pengantar Anda sudah dapat diambil. Hubungi koordinator PKL untuk pengambilan.'],
                'send' => ['File surat pengantar PKL tersedia', 'File surat pengantar Anda tersedia untuk diunduh.'],
            };
            $studentNotification = DB::table('notifications')->insertGetId([
                'user_id' => $studentId, 'type' => 'pkl', 'title' => $title, 'body' => $body,
                'pkl_cover_letter_request_id' => $letter->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($data['action'] === 'send') {
                DB::table('notifications')->where('id', $studentNotification)->update([
                    'action_url' => route('student.pkl.notifications.letter', $studentNotification),
                ]);
            }
        });

        return back()->with('success', 'Pembaruan surat dan notifikasi siswa berhasil dikirim.');
    }
}
