<?php

namespace App\Http\Controllers\Mentor;

use App\Support\AssessmentRubric;
use App\Support\AssessmentFormExport;
use App\Support\PklNotification;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternshipController
{
    public function dashboard(Request $request): View
    {
        $mentor = $this->mentor($request);
        $placementIds = $this->guidedPlacementIds($mentor->id);

        return view('mentor.internships.dashboard', [
            'mentor' => $mentor,
            'studentCount' => DB::table('pkl_placements')->whereIn('id', $placementIds ?: [0])->distinct('student_profile_id')->count('student_profile_id'),
            'pendingJournals' => DB::table('pkl_journal_entries')->whereIn('pkl_placement_id', $placementIds ?: [0])->whereIn('status', ['submitted', 'pending'])->count(),
            'attendanceCount' => DB::table('pkl_attendance_records')->whereIn('pkl_placement_id', $placementIds ?: [0])->count(),
            'publishedGrades' => DB::table('pkl_grades')->whereIn('pkl_placement_id', $placementIds ?: [0])->where('pkl_mentor_id', $mentor->id)->where('status', 'published')->count(),
            'recentJournals' => $this->guidedJournals($mentor->id)->orderByDesc('pkl_journal_entries.activity_date')->limit(6)->get(),
        ]);
    }

    public function students(Request $request): View
    {
        $mentor = $this->mentor($request);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $placements = $this->guidedPlacements($mentor->id)
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('people.first_name', 'like', '%'.$search.'%')
                    ->orWhere('people.last_name', 'like', '%'.$search.'%')
                    ->orWhere('student_profiles.student_number', 'like', '%'.$search.'%')
                    ->orWhere('pkl_places.name', 'like', '%'.$search.'%');
            }))
            ->orderBy('people.last_name')
            ->paginate(20)
            ->withQueryString();

        return view('mentor.internships.students', compact('mentor', 'placements', 'filters'));
    }

    public function attendance(Request $request): View
    {
        $mentor = $this->mentor($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['present', 'leave'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $placementIds = $this->guidedPlacementIds($mentor->id);
        $records = DB::table('pkl_attendance_records')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_attendance_records.pkl_placement_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->leftJoin('file_assets', 'file_assets.id', '=', 'pkl_attendance_records.photo_file_asset_id')
            ->whereIn('pkl_placements.id', $placementIds ?: [0])
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $where) use ($search): void {
                $where->where('people.first_name', 'like', '%'.$search.'%')
                    ->orWhere('people.last_name', 'like', '%'.$search.'%')
                    ->orWhere('student_profiles.student_number', 'like', '%'.$search.'%');
            }))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('pkl_attendance_records.status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('pkl_attendance_records.attendance_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('pkl_attendance_records.attendance_date', '<=', $date))
            ->orderByDesc('pkl_attendance_records.attendance_date')
            ->select('pkl_attendance_records.*', 'student_profiles.student_number', 'people.first_name', 'people.middle_name', 'people.last_name', 'file_assets.storage_path as leave_photo_path', 'file_assets.disk as leave_photo_disk')
            ->paginate(20)
            ->withQueryString();

        return view('mentor.internships.attendance', compact('mentor', 'records', 'filters'));
    }

    public function downloadLeaveEvidence(Request $request, int $attendance): StreamedResponse
    {
        $mentor = $this->mentor($request);
        $asset = DB::table('pkl_attendance_records')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_attendance_records.pkl_placement_id')
            ->join('file_assets', 'file_assets.id', '=', 'pkl_attendance_records.photo_file_asset_id')
            ->where('pkl_attendance_records.id', $attendance)
            ->whereIn('pkl_placements.id', $this->guidedPlacementIds($mentor->id) ?: [0])
            ->first(['file_assets.storage_path', 'file_assets.disk', 'file_assets.original_name']);
        abort_unless($asset, 404);

        return Storage::disk($asset->disk)->download($asset->storage_path, $asset->original_name);
    }

    public function journals(Request $request): View
    {
        $mentor = $this->mentor($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['submitted', 'pending', 'revision', 'approved'])],
            'journal' => ['nullable', 'integer'],
        ]);
        $query = $this->guidedJournals($mentor->id)->whereNotIn('pkl_journal_entries.status', ['draft']);
        $journals = (clone $query)
            ->when($filters['q'] ?? null, fn (Builder $builder, string $search) => $builder->where(function (Builder $where) use ($search): void {
                $where->where('pkl_journal_entries.title', 'like', '%'.$search.'%')
                    ->orWhere('pkl_journal_entries.activity', 'like', '%'.$search.'%')
                    ->orWhere('people.first_name', 'like', '%'.$search.'%');
            }))
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status) => $builder->where('pkl_journal_entries.status', $status))
            ->orderByDesc('pkl_journal_entries.activity_date')
            ->paginate(15)
            ->withQueryString();
        $selected = isset($filters['journal'])
            ? (clone $query)->where('pkl_journal_entries.id', $filters['journal'])->firstOrFail()
            : $journals->firstWhere('status', 'submitted') ?? $journals->firstWhere('status', 'pending');

        return view('mentor.internships.journals', [
            'mentor' => $mentor,
            'journals' => $journals,
            'selected' => $selected,
            'filters' => $filters,
            'pendingCount' => (clone $query)->whereIn('pkl_journal_entries.status', ['submitted', 'pending'])->count(),
        ]);
    }

    public function reviewJournal(Request $request, int $journal): RedirectResponse
    {
        $mentor = $this->mentor($request);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'revision'])],
            'notes' => [$request->input('decision') === 'revision' ? 'required' : 'nullable', 'string', 'max:3000'],
        ]);
        $entry = $this->guidedJournals($mentor->id)
            ->where('pkl_journal_entries.id', $journal)
            ->lockForUpdate()
            ->firstOrFail();
        abort_unless(in_array($entry->status, ['submitted', 'pending'], true), 409, 'Jurnal ini tidak sedang menunggu tinjauan.');
        DB::transaction(function () use ($mentor, $journal, $data): void {
            DB::table('pkl_journal_entries')->where('id', $journal)->update([
                'status' => $data['decision'],
                'mentor_note' => trim((string) ($data['notes'] ?? '')),
                'reviewed_by_mentor_id' => $mentor->id,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('pkl_journal_reviews')->updateOrInsert(
                ['pkl_journal_entry_id' => $journal, 'pkl_mentor_id' => $mentor->id],
                [
                    'reviewed_by_user_id' => request()->user()->id,
                    'status' => $data['decision'],
                    'notes' => $data['notes'] ?? null,
                    'reviewed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        });
        PklNotification::forPlacement(
            (int) $entry->pkl_placement_id,
            $data['decision'] === 'approved' ? 'Jurnal PKL disetujui' : 'Jurnal PKL perlu revisi',
            $data['decision'] === 'approved' ? 'Pembimbing telah menyetujui jurnal kegiatanmu.' : trim((string) ($data['notes'] ?? 'Pembimbing meminta revisi jurnal.')),
            route('student.pkl.journals'),
        );

        return redirect()->route('mentor.pkl.journals')->with('success', $data['decision'] === 'approved' ? 'Jurnal disetujui.' : 'Jurnal dikembalikan untuk revisi.');
    }

    public function grades(Request $request): View
    {
        $mentor = $this->mentor($request);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'placement' => ['nullable', 'integer']]);
        $placements = $this->guidedPlacements($mentor->id)
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $where) use ($search): void {
                $where->where('people.first_name', 'like', '%'.$search.'%')
                    ->orWhere('people.last_name', 'like', '%'.$search.'%')
                    ->orWhere('student_profiles.student_number', 'like', '%'.$search.'%');
            }))
            ->select([
                'pkl_placements.id',
                'pkl_placements.status as placement_status',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'pkl_places.name as place_name',
            ])
            ->orderBy('people.last_name')
            ->get()
            ->map(function (object $placement) use ($mentor): object {
                $placement->grade = DB::table('pkl_grades')
                    ->where('pkl_placement_id', $placement->id)
                    ->where('pkl_mentor_id', $mentor->id)
                    ->first();
                if ($placement->grade) {
                    $placement->grade->scores = json_decode($placement->grade->scores ?? '[]', true) ?: [];
                }

                return $placement;
            });
        $selected = isset($filters['placement'])
            ? $placements->firstWhere('id', (int) $filters['placement'])
            : null;
        abort_if(isset($filters['placement']) && ! $selected, 404);
        $assessmentExport = $selected ? AssessmentFormExport::forPlacement((int) $selected->id) : null;

        return view('mentor.internships.grades', compact('mentor', 'placements', 'selected', 'filters', 'assessmentExport'));
    }

    public function exportGrade(Request $request, int $placement): BinaryFileResponse
    {
        $mentor = $this->mentor($request);
        abort_unless($this->guidedPlacements($mentor->id)->where('pkl_placements.id', $placement)->exists(), 404);
        $export = AssessmentFormExport::forPlacement($placement);
        abort_unless($export, 404, 'Form tersedia setelah nilai lengkap dari kedua pembimbing diterbitkan.');

        return $export->download();
    }

    public function saveGrade(Request $request): RedirectResponse
    {
        $mentor = $this->mentor($request);
        $data = $request->validate([
            'pkl_placement_id' => ['required', 'integer'],
            'feedback' => ['nullable', 'string', 'max:3000'],
            'action' => ['required', Rule::in(['draft', 'publish'])],
            ...AssessmentRubric::rules($mentor->mentor_type),
        ], [], AssessmentRubric::attributes($mentor->mentor_type));
        abort_unless($this->guidedPlacements($mentor->id)->where('pkl_placements.id', $data['pkl_placement_id'])->exists(), 404);
        $existing = DB::table('pkl_grades')->where('pkl_placement_id', $data['pkl_placement_id'])->where('pkl_mentor_id', $mentor->id)->first();
        $scores = AssessmentRubric::normalize($mentor->mentor_type, $data['scores']);
        $status = $data['action'] === 'publish' ? 'published' : 'draft';
        DB::table('pkl_grades')->updateOrInsert(
            ['pkl_placement_id' => $data['pkl_placement_id'], 'pkl_mentor_id' => $mentor->id],
            [
                'score' => AssessmentRubric::mentorScore($mentor->mentor_type, $scores),
                'scores' => json_encode($scores, JSON_THROW_ON_ERROR),
                'feedback' => $data['feedback'] ?? null,
                'status' => $status,
                'graded_on' => today()->toDateString(),
                'published_at' => $status === 'published' ? ($existing->published_at ?? now()) : null,
                'created_at' => $existing->created_at ?? now(),
                'updated_at' => now(),
            ],
        );
        if ($status === 'published') {
            PklNotification::forPlacement(
                (int) $data['pkl_placement_id'],
                'Nilai PKL diterbitkan',
                'Pembimbing telah menerbitkan nilai PKL-mu: '.number_format(AssessmentRubric::mentorScore($mentor->mentor_type, $scores), 2),
                route('student.pkl.grades'),
            );
        }

        return redirect()->route('mentor.pkl.grades')->with('success', $status === 'published' ? 'Nilai diterbitkan.' : 'Draf nilai disimpan.');
    }

    public function schedule(Request $request): View
    {
        $mentor = $this->mentor($request);
        $place = $this->managedPlace($request);
        $holidays = DB::table('pkl_place_holidays')->where('pkl_place_id', $place->id)->orderBy('starts_on')->get();

        return view('mentor.internships.schedule', compact('mentor', 'place', 'holidays'));
    }

    public function updateSchedule(Request $request): RedirectResponse
    {
        $place = $this->managedPlace($request);
        $data = $request->validate([
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['required', 'integer', 'between:10,10000'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', Rule::in([1, 2, 3, 4, 5, 6, 7])],
            'check_in_start' => ['required', 'date_format:H:i'],
            'check_in_end' => ['required', 'date_format:H:i', 'after:check_in_start'],
            'check_out_start' => ['required', 'date_format:H:i', 'after:check_in_end'],
            'check_out_end' => ['nullable', 'date_format:H:i', 'after:check_out_start'],
        ]);
        DB::table('pkl_places')->where('id', $place->id)->update([
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'attendance_radius_meters' => $data['attendance_radius_meters'],
            'work_days' => json_encode(collect($data['work_days'])->map(fn ($day) => (int) $day)->unique()->sort()->values()->all(), JSON_THROW_ON_ERROR),
            'check_in_start' => $data['check_in_start'],
            'check_in_end' => $data['check_in_end'],
            'check_out_start' => $data['check_out_start'],
            'check_out_end' => $data['check_out_end'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()->route('mentor.pkl.schedule')->with('success', 'Jadwal kerja dan pengaturan lokasi berhasil disimpan.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $place = $this->managedPlace($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);
        DB::table('pkl_place_holidays')->insert([...$data, 'pkl_place_id' => $place->id, 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('mentor.pkl.schedule')->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function deleteHoliday(Request $request, int $holiday): RedirectResponse
    {
        $place = $this->managedPlace($request);
        $deleted = DB::table('pkl_place_holidays')->where('id', $holiday)->where('pkl_place_id', $place->id)->delete();
        abort_unless($deleted === 1, 404);

        return redirect()->route('mentor.pkl.schedule')->with('success', 'Hari libur berhasil dihapus.');
    }

    private function mentor(Request $request): object
    {
        $personId = $request->user()->person_id;
        $teacherId = DB::table('teacher_profiles')->where('person_id', $personId)->where('employment_status', 'active')->value('id');
        return DB::table('pkl_mentors')
            ->where('is_active', true)
            ->where(function (Builder $query) use ($request, $teacherId): void {
                $query->where('user_id', $request->user()->id);
                if ($teacherId) {
                    $query->orWhere('teacher_profile_id', $teacherId);
                }
            })
            ->orderByRaw("CASE WHEN mentor_type = 'industry' THEN 0 ELSE 1 END")
            ->firstOrFail();
    }

    private function guidedPlacements(int $mentorId): Builder
    {
        return DB::table('pkl_placements')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->join('pkl_periods', 'pkl_periods.id', '=', 'pkl_placements.pkl_period_id')
            ->select([
                'pkl_placements.id',
                'pkl_placements.status as placement_status',
                'pkl_placements.starts_on',
                'pkl_placements.ends_on',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'pkl_places.name as place_name',
                'pkl_periods.name as period_name',
                'pkl_periods.starts_on as period_starts_on',
                'pkl_periods.ends_on as period_ends_on',
            ])
            ->where(function (Builder $query) use ($mentorId): void {
                $query->where('pkl_placements.school_mentor_id', $mentorId)
                    ->orWhere('pkl_placements.industry_mentor_id', $mentorId);
            });
    }

    private function guidedPlacementIds(int $mentorId): array
    {
        return $this->guidedPlacements($mentorId)->pluck('pkl_placements.id')->all();
    }

    private function guidedJournals(int $mentorId): Builder
    {
        return DB::table('pkl_journal_entries')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_journal_entries.pkl_placement_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->leftJoin('file_assets', 'file_assets.id', '=', 'pkl_journal_entries.documentation_file_asset_id')
            ->where(function (Builder $query) use ($mentorId): void {
                $query->where('pkl_placements.school_mentor_id', $mentorId)
                    ->orWhere('pkl_placements.industry_mentor_id', $mentorId);
            })
            ->select([
                'pkl_journal_entries.*',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'file_assets.storage_path as documentation_path',
            ]);
    }

    private function managedPlace(Request $request): object
    {
        $mentor = $this->mentor($request);
        abort_unless($mentor->mentor_type === 'industry' && $mentor->pkl_place_id, 403, 'Pengaturan jadwal hanya tersedia bagi pembimbing industri.');
        return DB::table('pkl_places')->where('id', $mentor->pkl_place_id)->firstOrFail();
    }
}
