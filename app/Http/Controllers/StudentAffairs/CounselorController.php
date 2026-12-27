<?php

namespace App\Http\Controllers\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\TeacherProfile;
use App\Models\StudentAffairs\CounselingSession;
use App\Models\StudentAffairs\StudentLeaveRequest;
use App\Models\StudentAffairs\StudentViolation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CounselorController
{
    public function dashboard(Request $request): View
    {
        $profile = $this->profile($request);

        return $this->page('dashboard', [
            'pendingLeaves' => StudentLeaveRequest::query()->where('status', 'pending')->count(),
            'openViolations' => $this->caseQuery($request)->whereNotIn('handling_status', ['resolved', 'completed'])->count(),
            'upcomingSessions' => $this->sessionQuery($request)->whereIn('status', ['scheduled', 'in_progress'])->where('scheduled_at', '>=', now())->count(),
            'profile' => $profile,
        ]);
    }

    public function leaves(): View
    {
        return $this->page('leaves', [
            'leaves' => StudentLeaveRequest::query()->with(['studentProfile.person', 'studentProfile.studentEnrollments' => fn ($q) => $q->where('status', 'active')->with('class')])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderBy('starts_on')->paginate(25)->withQueryString(),
        ]);
    }

    public function reviewLeave(Request $request, int $leave): RedirectResponse
    {
        $values = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $record = StudentLeaveRequest::query()->findOrFail($leave);
        abort_unless($record->status === 'pending', 409, 'Permohonan ini sudah ditinjau.');
        $record->update([
            'status' => $values['status'],
            'reviewed_by_user_id' => $request->user()->id,
            'review_notes' => $values['review_notes'] ?? null,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Permohonan izin berhasil diperbarui.');
    }

    public function leaveEvidence(int $leave)
    {
        $record = StudentLeaveRequest::query()->findOrFail($leave);
        $asset = FileAsset::query()->findOrFail($record->evidence_file_asset_id);
        abort_unless(Storage::disk($asset->disk)->exists($asset->storage_path), 404, 'Berkas bukti tidak ditemukan.');

        return Storage::disk($asset->disk)->download($asset->storage_path, $asset->original_name);
    }

    public function violations(Request $request): View
    {
        return $this->page('violations', [
            'violations' => $this->caseQuery($request)->with(['studentProfile.person', 'violationType', 'reportedByUser'])
                ->orderByRaw("CASE WHEN handling_status IN ('processing', 'pending', 'menunggu') THEN 0 ELSE 1 END")
                ->latest('occurred_on')->paginate(20)->withQueryString(),
        ]);
    }

    public function updateViolation(Request $request, int $violation): RedirectResponse
    {
        $values = $request->validate([
            'handling_status' => ['required', Rule::in(['processing', 'resolved', 'referred'])],
            'follow_up' => ['nullable', 'string', 'max:3000'],
        ]);
        $record = $this->caseQuery($request)->findOrFail($violation);
        abort_unless(! in_array($record->handling_status, ['resolved', 'completed'], true), 409, 'Kasus ini sudah ditutup.');
        $record->update([
            'handled_by_user_id' => $request->user()->id,
            'handling_status' => $values['handling_status'],
            'follow_up' => $values['follow_up'] ?? $record->follow_up,
        ]);

        return back()->with('success', 'Tindak lanjut kasus berhasil disimpan.');
    }

    public function counseling(Request $request): View
    {
        return $this->page('counseling', [
            'sessions' => $this->sessionQuery($request)->with(['studentProfile.person'])
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")
                ->orderBy('scheduled_at')->paginate(20)->withQueryString(),
        ]);
    }

    public function updateCounseling(Request $request, int $session): RedirectResponse
    {
        $values = $request->validate([
            'status' => ['required', Rule::in(['scheduled', 'in_progress', 'completed', 'cancelled'])],
            'counseling_result' => ['nullable', 'string', 'max:5000'],
        ]);
        $record = $this->sessionQuery($request)->findOrFail($session);
        $record->update([
            'status' => $values['status'],
            'counseling_result' => $values['counseling_result'] ?? $record->counseling_result,
        ]);

        return back()->with('success', 'Catatan konseling rahasia berhasil diperbarui.');
    }

    private function profile(Request $request): TeacherProfile
    {
        return TeacherProfile::query()->where('person_id', $request->user()->person_id)
            ->where('employment_status', 'active')->firstOrFail();
    }

    private function caseQuery(Request $request)
    {
        return StudentViolation::query()->where(function ($query) use ($request): void {
            $query->whereNull('handled_by_user_id')->orWhere('handled_by_user_id', $request->user()->id);
        });
    }

    private function sessionQuery(Request $request)
    {
        $profile = $this->profile($request);

        return CounselingSession::query()->where(function ($query) use ($request, $profile): void {
            $query->where('counselor_user_id', $request->user()->id)
                ->orWhere('counselor_teacher_profile_id', $profile->id);
        });
    }

    private function page(string $page, array $data = []): View
    {
        return view('student-affairs.portal.counselor', $data + ['page' => $page]);
    }
}