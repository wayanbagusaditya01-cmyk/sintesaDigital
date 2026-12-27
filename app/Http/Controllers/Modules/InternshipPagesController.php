<?php

namespace App\Http\Controllers\Modules;

use App\Support\PklNotification;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternshipPagesController
{
    private const PAGES = [
        'periods' => ['title' => 'Periode PKL', 'table' => 'pkl_periods'],
        'places' => ['title' => 'Tempat Praktik', 'table' => 'pkl_places'],
        'mentors' => ['title' => 'Pembimbing', 'table' => 'pkl_mentors'],
        'placements' => ['title' => 'Penempatan Siswa', 'table' => 'pkl_placements'],
        'attendance' => ['title' => 'Presensi', 'table' => 'pkl_attendance_records'],
        'journals' => ['title' => 'Jurnal Kegiatan', 'table' => 'pkl_journal_entries'],
        'grades' => ['title' => 'Penilaian', 'table' => 'pkl_grades'],
    ];

    public function index(Request $request, string $page): View
    {
        $this->assertPage($page);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $data = match ($page) {
            'periods' => $this->periodRows($filters),
            'places' => $this->placeRows($filters),
            'mentors' => $this->mentorRows($filters),
            'placements' => $this->placementRows($filters),
            'attendance' => $this->attendanceRows($filters),
            'journals' => $this->journalRows($filters),
            'grades' => $this->gradeRows($filters),
        };

        return view('modules.internships.workspace', [
            'page' => $page,
            'pageInfo' => self::PAGES[$page],
            'record' => null,
            'filters' => $filters,
            ...$data,
        ]);
    }

    public function create(string $page): View
    {
        $this->assertPage($page);
        abort_unless(in_array($page, ['periods', 'places', 'mentors', 'placements'], true), 404);

        return view('modules.internships.workspace', [
            'page' => $page,
            'pageInfo' => self::PAGES[$page],
            'record' => null,
            'form' => true,
            ...$this->formOptions($page),
        ]);
    }

    public function edit(string $page, int $record): View
    {
        $this->assertPage($page);
        abort_unless(in_array($page, ['periods', 'places', 'mentors', 'placements'], true), 404);
        $table = self::PAGES[$page]['table'];
        $existing = DB::table($table)->where('id', $record)->firstOrFail();

        return view('modules.internships.workspace', [
            'page' => $page,
            'pageInfo' => self::PAGES[$page],
            'record' => $existing,
            'form' => true,
            ...$this->formOptions($page, $existing),
        ]);
    }

    public function store(Request $request, string $page): RedirectResponse
    {
        $this->assertPage($page);
        abort_unless(in_array($page, ['periods', 'places', 'mentors', 'placements'], true), 404);
        $values = match ($page) {
            'periods' => $this->validatePeriod($request),
            'places' => $this->validatePlace($request),
            'mentors' => $this->validateMentor($request),
            'placements' => $this->validatePlacement($request),
        };

        DB::transaction(function () use ($page, $values, $request): void {
            if ($page === 'periods' && $values['status'] === 'active') {
                DB::table('pkl_periods')->where('status', 'active')->update(['status' => 'completed', 'updated_at' => now()]);
            }
            if ($page === 'mentors') {
                $values = $this->createMentorAccount($request, $values);
            }
            DB::table(self::PAGES[$page]['table'])->insert([...$values, 'created_at' => now(), 'updated_at' => now()]);
        });

        return redirect()->route('modules.internships.index', $page)->with('success', self::PAGES[$page]['title'].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $page, int $record): RedirectResponse
    {
        $this->assertPage($page);
        abort_unless(in_array($page, ['periods', 'places', 'mentors', 'placements'], true), 404);
        $table = self::PAGES[$page]['table'];
        $existing = DB::table($table)->where('id', $record)->firstOrFail();
        $values = match ($page) {
            'periods' => $this->validatePeriod($request, $record),
            'places' => $this->validatePlace($request, $record),
            'mentors' => $this->validateMentor($request, $record),
            'placements' => $this->validatePlacement($request, $record),
        };

        DB::transaction(function () use ($page, $record, $values, $request): void {
            if ($page === 'periods' && $values['status'] === 'active') {
                DB::table('pkl_periods')->where('id', '!=', $record)->where('status', 'active')
                    ->update(['status' => 'completed', 'updated_at' => now()]);
            }
            if ($page === 'mentors') {
                $values = $this->createMentorAccount($request, $values);
            }
            DB::table(self::PAGES[$page]['table'])->where('id', $record)->update([...$values, 'updated_at' => now()]);
        });

        return redirect()->route('modules.internships.index', $page)->with('success', self::PAGES[$page]['title'].' berhasil diperbarui.');
    }

    public function reviewJournal(Request $request, int $journal): RedirectResponse
    {
        $values = $request->validate([
            'status' => ['required', Rule::in(['approved', 'revision'])],
            'mentor_note' => ['required', 'string', 'max:3000'],
        ]);
        $entry = DB::table('pkl_journal_entries')->where('id', $journal)->firstOrFail();
        abort_unless(in_array($entry->status, ['submitted', 'pending', 'revision'], true), 409, 'Jurnal ini tidak sedang menunggu tinjauan.');
        $status = $values['status'] === 'approved' ? 'approved' : 'revision';

        DB::transaction(function () use ($journal, $status, $values, $request): void {
            DB::table('pkl_journal_entries')->where('id', $journal)->update([
                'status' => $status,
                'mentor_note' => trim($values['mentor_note']),
                'reviewed_by_mentor_id' => null,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('pkl_journal_reviews')->insert([
                'pkl_journal_entry_id' => $journal,
                'pkl_mentor_id' => null,
                'reviewed_by_user_id' => $request->user()->id,
                'status' => $status,
                'notes' => trim($values['mentor_note']),
                'reviewed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
        PklNotification::forPlacement(
            (int) $entry->pkl_placement_id,
            $status === 'approved' ? 'Jurnal PKL disetujui' : 'Jurnal PKL perlu revisi',
            trim($values['mentor_note']),
            route('student.pkl.journals'),
        );

        return back()->with('success', $status === 'approved' ? 'Jurnal disetujui.' : 'Jurnal dikembalikan untuk revisi.');
    }

    public function saveGrade(Request $request, int $placement): RedirectResponse
    {
        DB::table('pkl_placements')->where('id', $placement)->firstOrFail();
        $values = $request->validate([
            'score' => ['required', 'numeric', 'between:0,100'],
            'feedback' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);
        $publishedAt = $values['status'] === 'published' ? now() : null;
        $grade = DB::table('pkl_grades')->where('pkl_placement_id', $placement)->whereNull('pkl_mentor_id')->first();
        $gradeValues = [
            'score' => $values['score'],
            'feedback' => $values['feedback'] ?? null,
            'status' => $values['status'],
            'graded_on' => now()->toDateString(),
            'published_at' => $publishedAt,
            'updated_at' => now(),
        ];
        if ($grade) {
            DB::table('pkl_grades')->where('id', $grade->id)->update($gradeValues);
        } else {
            DB::table('pkl_grades')->insert([
                ...$gradeValues,
                'pkl_placement_id' => $placement,
                'pkl_mentor_id' => null,
                'created_at' => now(),
            ]);
        }
        if ($values['status'] === 'published') {
            PklNotification::forPlacement(
                $placement,
                'Nilai PKL diterbitkan',
                'Koordinator PKL telah menerbitkan nilai akhir.',
                route('student.pkl.grades'),
            );
        }

        return back()->with('success', $values['status'] === 'published' ? 'Nilai PKL berhasil diterbitkan.' : 'Draf nilai PKL berhasil disimpan.');
    }

    public function downloadLeaveEvidence(int $attendance): StreamedResponse
    {
        $asset = DB::table('pkl_attendance_records')
            ->join('file_assets', 'file_assets.id', '=', 'pkl_attendance_records.photo_file_asset_id')
            ->where('pkl_attendance_records.id', $attendance)
            ->first(['file_assets.storage_path', 'file_assets.disk', 'file_assets.original_name']);
        abort_unless($asset, 404);

        return Storage::disk($asset->disk)->download($asset->storage_path, $asset->original_name);
    }

    private function periodRows(array $filters): array
    {
        $query = DB::table('pkl_periods')
            ->leftJoin('academic_years', 'academic_years.id', '=', 'pkl_periods.academic_year_id')
            ->leftJoin('pkl_placements', 'pkl_placements.pkl_period_id', '=', 'pkl_periods.id')
            ->groupBy('pkl_periods.id', 'pkl_periods.name', 'pkl_periods.starts_on', 'pkl_periods.ends_on', 'pkl_periods.status', 'academic_years.name')
            ->select('pkl_periods.id', 'pkl_periods.name', 'pkl_periods.starts_on', 'pkl_periods.ends_on', 'pkl_periods.status', 'academic_years.name as academic_year_name')
            ->selectRaw('COUNT(pkl_placements.id) as placements_count')
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where('pkl_periods.name', 'like', '%'.$search.'%'))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('pkl_periods.status', $status));

        return ['records' => $query->orderByDesc('pkl_periods.starts_on')->paginate(15)->withQueryString()];
    }

    private function placeRows(array $filters): array
    {
        $query = DB::table('pkl_places')
            ->leftJoin('pkl_placements', 'pkl_placements.pkl_place_id', '=', 'pkl_places.id')
            ->groupBy('pkl_places.id', 'pkl_places.name', 'pkl_places.address', 'pkl_places.contact', 'pkl_places.email', 'pkl_places.is_active', 'pkl_places.attendance_radius_meters')
            ->select('pkl_places.id', 'pkl_places.name', 'pkl_places.address', 'pkl_places.contact', 'pkl_places.email', 'pkl_places.is_active', 'pkl_places.attendance_radius_meters')
            ->selectRaw('COUNT(pkl_placements.id) as placements_count')
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q->where('pkl_places.name', 'like', '%'.$search.'%')->orWhere('pkl_places.address', 'like', '%'.$search.'%')))
            ->when(isset($filters['status']), fn (Builder $q) => $q->where('pkl_places.is_active', $filters['status'] === 'active'));

        return ['records' => $query->orderBy('pkl_places.name')->paginate(15)->withQueryString()];
    }

    private function mentorRows(array $filters): array
    {
        $query = DB::table('pkl_mentors')
            ->leftJoin('people as linked_people', 'linked_people.id', '=', 'pkl_mentors.person_id')
            ->leftJoin('teacher_profiles', 'teacher_profiles.id', '=', 'pkl_mentors.teacher_profile_id')
            ->leftJoin('people as teacher_people', 'teacher_people.id', '=', 'teacher_profiles.person_id')
            ->leftJoin('pkl_places', 'pkl_places.id', '=', 'pkl_mentors.pkl_place_id')
            ->select('pkl_mentors.id', 'pkl_mentors.mentor_type', 'pkl_mentors.employee_number', 'pkl_mentors.position', 'pkl_mentors.phone', 'pkl_mentors.is_active', 'pkl_places.name as place_name', 'linked_people.first_name as linked_first_name', 'linked_people.middle_name as linked_middle_name', 'linked_people.last_name as linked_last_name', 'teacher_people.first_name as teacher_first_name', 'teacher_people.middle_name as teacher_middle_name', 'teacher_people.last_name as teacher_last_name')
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q->where('linked_people.first_name', 'like', '%'.$search.'%')->orWhere('teacher_people.first_name', 'like', '%'.$search.'%')->orWhere('pkl_mentors.employee_number', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('pkl_mentors.mentor_type', $status));

        return ['records' => $query->orderBy('pkl_mentors.mentor_type')->paginate(15)->through(function (object $mentor): object {
            $mentor->mentor_name = $this->personName(
                $mentor->linked_first_name,
                $mentor->linked_middle_name,
                $mentor->linked_last_name,
            ) ?: $this->personName(
                $mentor->teacher_first_name,
                $mentor->teacher_middle_name,
                $mentor->teacher_last_name,
            ) ?: 'Pembimbing';

            return $mentor;
        })];
    }

    private function placementRows(array $filters): array
    {
        $query = DB::table('pkl_placements')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_periods', 'pkl_periods.id', '=', 'pkl_placements.pkl_period_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->leftJoin('student_enrollments', 'student_enrollments.id', '=', 'pkl_placements.student_enrollment_id')
            ->leftJoin('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->select('pkl_placements.id', 'pkl_placements.status', 'pkl_placements.starts_on', 'pkl_placements.ends_on', 'student_profiles.student_number', 'people.first_name', 'people.middle_name', 'people.last_name', 'pkl_periods.name as period_name', 'pkl_places.name as place_name', 'classes.name as class_name')
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q->where('people.first_name', 'like', '%'.$search.'%')->orWhere('people.last_name', 'like', '%'.$search.'%')->orWhere('student_profiles.student_number', 'like', '%'.$search.'%')->orWhere('pkl_places.name', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('pkl_placements.status', $status));

        return ['records' => $query->orderByDesc('pkl_placements.created_at')->paginate(15)->withQueryString()];
    }

    private function attendanceRows(array $filters): array
    {
        $query = DB::table('pkl_attendance_records')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_attendance_records.pkl_placement_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->leftJoin('file_assets', 'file_assets.id', '=', 'pkl_attendance_records.photo_file_asset_id')
            ->select('pkl_attendance_records.*', 'student_profiles.student_number', 'people.first_name', 'people.middle_name', 'people.last_name', 'pkl_places.name as place_name', 'file_assets.storage_path as leave_photo_path', 'file_assets.disk as leave_photo_disk')
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q->where('people.first_name', 'like', '%'.$search.'%')->orWhere('people.last_name', 'like', '%'.$search.'%')->orWhere('student_profiles.student_number', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('pkl_attendance_records.status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('attendance_date', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('attendance_date', '<=', $to));

        return ['records' => $query->orderByDesc('attendance_date')->paginate(20)->withQueryString()];
    }

    private function journalRows(array $filters): array
    {
        $query = DB::table('pkl_journal_entries')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_journal_entries.pkl_placement_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->select('pkl_journal_entries.*', 'student_profiles.student_number', 'people.first_name', 'people.middle_name', 'people.last_name', 'pkl_places.name as place_name')
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q->where('pkl_journal_entries.title', 'like', '%'.$search.'%')->orWhere('people.first_name', 'like', '%'.$search.'%')->orWhere('student_profiles.student_number', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('pkl_journal_entries.status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('activity_date', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('activity_date', '<=', $to));

        return ['records' => $query->orderByDesc('activity_date')->paginate(20)->withQueryString()];
    }

    private function gradeRows(array $filters): array
    {
        $mentorGrades = DB::table('pkl_grades')
            ->whereNotNull('pkl_mentor_id')
            ->groupBy('pkl_placement_id')
            ->select('pkl_placement_id')
            ->selectRaw('AVG(score) as score, MAX(published_at) as published_at');
        $query = DB::table('pkl_placements')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->leftJoin('pkl_grades', function ($join): void {
                $join->on('pkl_grades.pkl_placement_id', '=', 'pkl_placements.id')->whereNull('pkl_grades.pkl_mentor_id');
            })
            ->leftJoinSub($mentorGrades, 'mentor_grades', 'mentor_grades.pkl_placement_id', '=', 'pkl_placements.id')
            ->select('pkl_placements.id as placement_id', 'pkl_placements.status as placement_status', 'student_profiles.student_number', 'people.first_name', 'people.middle_name', 'people.last_name', 'pkl_places.name as place_name', 'pkl_grades.id as grade_id', 'pkl_grades.feedback')
            ->selectRaw('COALESCE(pkl_grades.score, mentor_grades.score) as score')
            ->selectRaw("COALESCE(pkl_grades.status, CASE WHEN mentor_grades.score IS NULL THEN NULL WHEN mentor_grades.published_at IS NULL THEN 'draft' ELSE 'published' END) as grade_status")
            ->selectRaw('COALESCE(pkl_grades.published_at, mentor_grades.published_at) as published_at')
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q->where('people.first_name', 'like', '%'.$search.'%')->orWhere('student_profiles.student_number', 'like', '%'.$search.'%')->orWhere('pkl_places.name', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->whereRaw("COALESCE(pkl_grades.status, CASE WHEN mentor_grades.score IS NULL THEN NULL WHEN mentor_grades.published_at IS NULL THEN 'draft' ELSE 'published' END) = ?", [$status]));

        return ['records' => $query->orderBy('people.last_name')->paginate(20)->withQueryString()];
    }

    private function formOptions(string $page, ?object $record = null): array
    {
        return match ($page) {
            'periods' => [
                'academicYears' => DB::table('academic_years')->orderByDesc('starts_on')->get(['id', 'name']),
            ],
            'places' => [
                'holidays' => $record
                    ? DB::table('pkl_place_holidays')->where('pkl_place_id', $record->id)->orderByDesc('starts_on')->get()
                    : collect(),
            ],
            'mentors' => [
                'people' => DB::table('people')->orderBy('first_name')->get(['id', 'first_name', 'middle_name', 'last_name']),
                'teachers' => DB::table('teacher_profiles')->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                    ->orderBy('people.first_name')->get(['teacher_profiles.id', 'people.first_name', 'people.middle_name', 'people.last_name']),
                'places' => DB::table('pkl_places')->orderBy('name')->get(['id', 'name']),
                'users' => DB::table('users')
                    ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('users.is_active', true)
                    ->where('roles.is_active', true)
                    ->whereIn('roles.name', ['PklMentor', 'Teacher'])
                    ->distinct()
                    ->orderBy('users.name')
                    ->get(['users.id', 'users.name', 'users.email']),
            ],
            'placements' => [
                'periods' => DB::table('pkl_periods')->where(function (Builder $query) use ($record): void {
                    $query->where('status', 'active');
                    if ($record) {
                        $query->orWhere('id', $record->pkl_period_id);
                    }
                })->orderByDesc('starts_on')->get(['id', 'name']),
                'places' => DB::table('pkl_places')->where(function (Builder $query) use ($record): void {
                    $query->where('is_active', true);
                    if ($record) {
                        $query->orWhere('id', $record->pkl_place_id);
                    }
                })->orderBy('name')->get(['id', 'name']),
                'mentors' => DB::table('pkl_mentors')
                    ->leftJoin('people', 'people.id', '=', 'pkl_mentors.person_id')
                    ->leftJoin('teacher_profiles', 'teacher_profiles.id', '=', 'pkl_mentors.teacher_profile_id')
                    ->leftJoin('people as teacher_people', 'teacher_people.id', '=', 'teacher_profiles.person_id')
                    ->where(function (Builder $query) use ($record): void {
                        $query->where('pkl_mentors.is_active', true);
                        if ($record) {
                            $query->orWhereIn('pkl_mentors.id', array_filter([
                                $record->school_mentor_id,
                                $record->industry_mentor_id,
                            ]));
                        }
                    })
                    ->select('pkl_mentors.id', 'pkl_mentors.mentor_type', 'pkl_mentors.pkl_place_id', 'people.first_name', 'people.middle_name', 'people.last_name', 'teacher_people.first_name as teacher_first_name', 'teacher_people.middle_name as teacher_middle_name', 'teacher_people.last_name as teacher_last_name')
                    ->orderBy('pkl_mentors.mentor_type')->get()
                    ->map(function (object $mentor): object {
                        $mentor->name = $this->personName($mentor->first_name, $mentor->middle_name, $mentor->last_name)
                            ?: $this->personName($mentor->teacher_first_name, $mentor->teacher_middle_name, $mentor->teacher_last_name)
                            ?: 'Pembimbing';

                        return $mentor;
                    }),
                'students' => DB::table('student_profiles')
                    ->join('people', 'people.id', '=', 'student_profiles.person_id')
                    ->join('student_enrollments', 'student_enrollments.student_profile_id', '=', 'student_profiles.id')
                    ->leftJoin('classes', 'classes.id', '=', 'student_enrollments.class_id')
                    ->where('student_profiles.status', 'active')
                    ->where(function (Builder $query) use ($record): void {
                        $query->where('student_enrollments.status', 'active');
                        if ($record) {
                            $query->orWhere('student_enrollments.id', $record->student_enrollment_id);
                        }
                    })
                    ->where(function (Builder $query) use ($record): void {
                        $query->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('pkl_placements')->whereColumn('pkl_placements.student_enrollment_id', 'student_enrollments.id'));
                        if ($record) {
                            $query->orWhere('student_enrollments.id', $record->student_enrollment_id);
                        }
                    })
                    ->orderBy('people.first_name')
                    ->get(['student_profiles.id as student_profile_id', 'student_enrollments.id as enrollment_id', 'student_profiles.student_number', 'people.first_name', 'people.middle_name', 'people.last_name', 'classes.name as class_name']),
            ],
        };
    }

    private function personName(?string $first, ?string $middle, ?string $last): string
    {
        return trim(implode(' ', array_filter([$first, $middle, $last])));
    }

    private function validatePeriod(Request $request, ?int $id = null): array
    {
        $values = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('pkl_periods', 'name')->ignore($id)],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on'],
            'status' => ['required', Rule::in(['waiting', 'active', 'completed'])],
        ]);

        return $values;
    }

    private function validatePlace(Request $request, ?int $id = null): array
    {
        $values = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('pkl_places', 'name')->ignore($id)],
            'address' => ['nullable', 'string', 'max:5000'],
            'contact' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'attendance_radius_meters' => ['required', 'integer', 'between:10,10000'],
            'work_days' => ['nullable', 'array'],
            'work_days.*' => ['integer', 'between:1,7'],
            'check_in_start' => ['nullable', 'date_format:H:i'],
            'check_in_end' => ['nullable', 'date_format:H:i'],
            'check_out_start' => ['nullable', 'date_format:H:i'],
            'check_out_end' => ['nullable', 'date_format:H:i'],
            'is_active' => ['required', 'boolean'],
        ]);
        $values['work_days'] = json_encode(array_values(array_unique(array_map('intval', $values['work_days'] ?? []))));
        $values['is_active'] = $request->boolean('is_active');

        if (($values['check_in_start'] ?? null) && ($values['check_in_end'] ?? null) && $values['check_in_end'] <= $values['check_in_start']) {
            throw ValidationException::withMessages(['check_in_end' => 'Batas tepat waktu harus setelah jam masuk dibuka.']);
        }
        if (($values['check_in_end'] ?? null) && ($values['check_out_start'] ?? null) && $values['check_out_start'] <= $values['check_in_end']) {
            throw ValidationException::withMessages(['check_out_start' => 'Jam pulang harus setelah batas tepat waktu.']);
        }
        if (($values['check_out_start'] ?? null) && ($values['check_out_end'] ?? null) && $values['check_out_end'] <= $values['check_out_start']) {
            throw ValidationException::withMessages(['check_out_end' => 'Batas pulang harus setelah jam pulang dibuka.']);
        }

        return $values;
    }

    private function validateMentor(Request $request, ?int $id = null): array
    {
        $createAccount = $request->boolean('create_account');
        $values = $request->validate([
            'mentor_type' => ['required', Rule::in(['school', 'industry'])],
            'person_id' => ['nullable', 'integer', 'exists:people,id'],
            'teacher_profile_id' => ['nullable', 'integer', 'exists:teacher_profiles,id', Rule::unique('pkl_mentors', 'teacher_profile_id')->ignore($id)],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('pkl_mentors', 'user_id')->ignore($id)],
            'create_account' => ['nullable', 'boolean'],
            'account_name' => [Rule::requiredIf($createAccount), 'nullable', 'string', 'max:255'],
            'account_email' => [Rule::requiredIf($createAccount), 'nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'account_password' => [Rule::requiredIf($createAccount), 'nullable', 'string', 'min:12', 'confirmed'],
            'pkl_place_id' => ['nullable', 'integer', 'exists:pkl_places,id'],
            'employee_number' => ['nullable', 'string', 'max:32'],
            'position' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => ['required', 'boolean'],
        ]);
        if ($values['mentor_type'] === 'school' && empty($values['teacher_profile_id'])) {
            throw ValidationException::withMessages(['teacher_profile_id' => 'Pilih profil guru untuk pembimbing sekolah.']);
        }
        if ($values['mentor_type'] === 'industry' && empty($values['pkl_place_id'])) {
            throw ValidationException::withMessages(['pkl_place_id' => 'Pilih tempat praktik untuk pembimbing industri.']);
        }
        if ($values['mentor_type'] === 'industry' && ! $createAccount && empty($values['person_id']) && empty($values['user_id'])) {
            throw ValidationException::withMessages(['person_id' => 'Pilih identitas pembimbing, akun yang sudah ada, atau buat akun pembimbing industri baru.']);
        }
        if ($values['mentor_type'] === 'industry' && empty($values['user_id']) && ! $createAccount) {
            throw ValidationException::withMessages(['user_id' => 'Akun pembimbing industri wajib ditautkan agar dapat masuk ke portal PKL.']);
        }
        if ($createAccount && $values['mentor_type'] !== 'industry') {
            throw ValidationException::withMessages(['create_account' => 'Akun baru hanya dapat dibuat untuk pembimbing industri.']);
        }
        if (! $createAccount && ! empty($values['user_id'])) {
            $hasExpectedRole = DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.user_id', $values['user_id'])
                ->where('roles.is_active', true)
                ->whereIn('roles.name', $values['mentor_type'] === 'industry' ? ['PklMentor'] : ['Teacher'])
                ->exists();
            if (! $hasExpectedRole) {
                throw ValidationException::withMessages([
                    'user_id' => 'Pilih akun pembimbing dengan peran yang sesuai.',
                ]);
            }
        }
        if ($values['mentor_type'] === 'school') {
            $values['person_id'] = null;
            $values['pkl_place_id'] = null;
        } else {
            $values['teacher_profile_id'] = null;
        }
        $values['is_active'] = $request->boolean('is_active');

        return $values;
    }

    private function createMentorAccount(Request $request, array $values): array
    {
        if (! $request->boolean('create_account')) {
            unset($values['create_account'], $values['account_name'], $values['account_email'], $values['account_password']);

            return $values;
        }

        $name = trim($values['account_name']);
        $parts = preg_split('/\s+/', $name, 2) ?: [$name];
        $personId = DB::table('people')->insertGetId([
            'first_name' => $parts[0],
            'last_name' => $parts[1] ?? null,
            'phone' => $values['phone'] ?? null,
            'email' => $values['account_email'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $userId = DB::table('users')->insertGetId([
            'person_id' => $personId,
            'name' => $name,
            'email' => $values['account_email'],
            'password' => Hash::make($values['account_password']),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('roles')->where('name', 'PklMentor')->where('is_active', true)->value('id');
        abort_unless($roleId, 500, 'Peran Pembimbing PKL belum disiapkan.');
        DB::table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'assigned_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $values['person_id'] = $personId;
        $values['user_id'] = $userId;
        unset($values['create_account'], $values['account_name'], $values['account_email'], $values['account_password']);

        return $values;
    }

    private function validatePlacement(Request $request, ?int $id = null): array
    {
        $values = $request->validate([
            'pkl_period_id' => ['required', 'integer', 'exists:pkl_periods,id'],
            'pkl_place_id' => ['required', 'integer', 'exists:pkl_places,id'],
            'student_profile_id' => ['required', 'integer', 'exists:student_profiles,id'],
            'student_enrollment_id' => ['required', 'integer', 'exists:student_enrollments,id'],
            'school_mentor_id' => ['nullable', 'integer', Rule::exists('pkl_mentors', 'id')->where('mentor_type', 'school')],
            'industry_mentor_id' => ['nullable', 'integer', Rule::exists('pkl_mentors', 'id')->where('mentor_type', 'industry')->where('pkl_place_id', $request->input('pkl_place_id'))],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'status' => ['required', Rule::in(['active', 'completed', 'cancelled'])],
        ]);
        $existing = $id ? DB::table('pkl_placements')->where('id', $id)->first() : null;
        if (! DB::table('pkl_periods')->where('id', $values['pkl_period_id'])->where(function (Builder $query) use ($existing, $values): void {
            $query->where('status', 'active');
            if ($existing) {
                $query->orWhere('id', $existing->pkl_period_id);
            }
        })->exists()) {
            throw ValidationException::withMessages(['pkl_period_id' => 'Pilih periode aktif.']);
        }
        if (! DB::table('pkl_places')->where('id', $values['pkl_place_id'])->where(function (Builder $query) use ($existing, $values): void {
            $query->where('is_active', true);
            if ($existing) {
                $query->orWhere('id', $existing->pkl_place_id);
            }
        })->exists()) {
            throw ValidationException::withMessages(['pkl_place_id' => 'Pilih tempat praktik aktif.']);
        }
        $enrollment = DB::table('student_enrollments')->where('id', $values['student_enrollment_id'])
            ->where('student_profile_id', $values['student_profile_id'])->where('status', 'active')->exists();
        if (! $enrollment) {
            throw ValidationException::withMessages(['student_enrollment_id' => 'Pilih rombongan belajar aktif milik siswa tersebut.']);
        }
        $duplicate = DB::table('pkl_placements')->where('student_enrollment_id', $values['student_enrollment_id'])
            ->where('pkl_period_id', $values['pkl_period_id'])->when($id, fn (Builder $q) => $q->where('id', '!=', $id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['student_profile_id' => 'Siswa sudah memiliki penempatan pada periode ini.']);
        }

        return $values;
    }

    private function assertPage(string $page): void
    {
        abort_unless(isset(self::PAGES[$page]), 404);
    }
}
