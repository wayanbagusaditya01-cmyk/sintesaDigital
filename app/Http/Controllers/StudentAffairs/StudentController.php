<?php

namespace App\Http\Controllers\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\StudentEnrollment;
use App\Models\Core\StudentProfile;
use App\Models\StudentAffairs\Announcement;
use App\Models\StudentAffairs\AnnouncementRead;
use App\Models\StudentAffairs\CounselingSession;
use App\Models\StudentAffairs\StudentAssignment;
use App\Models\StudentAffairs\StudentAssignmentSubmission;
use App\Models\StudentAffairs\StudentAttendanceRecord;
use App\Models\StudentAffairs\StudentLeaveRequest;
use App\Models\StudentAffairs\StudentViolation;
use App\Support\StudentAffairsFileStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class StudentController
{
    public function dashboard(Request $request): View
    {
        [$student, $enrollment] = $this->studentContext($request);
        $today = now()->toDateString();

        return $this->page('dashboard', [
            'student' => $student,
            'enrollment' => $enrollment,
            'attendanceToday' => StudentAttendanceRecord::query()
                ->where('student_profile_id', $student->id)->whereDate('recorded_on', $today)->first(),
            'attendanceCount' => StudentAttendanceRecord::query()
                ->where('student_profile_id', $student->id)->whereMonth('recorded_on', now()->month)->whereYear('recorded_on', now()->year)->count(),
            'pendingLeaves' => StudentLeaveRequest::query()->where('student_profile_id', $student->id)->where('status', 'pending')->count(),
            'activeAssignments' => $enrollment ? $this->studentAssignments($enrollment)->where('deadline_at', '>=', now())->count() : 0,
            'openViolations' => StudentViolation::query()->where('student_profile_id', $student->id)->whereNotIn('handling_status', ['resolved', 'completed'])->count(),
            'announcements' => $this->visibleAnnouncements($request)->limit(4)->get(),
            'recentLeaves' => StudentLeaveRequest::query()->where('student_profile_id', $student->id)->latest('starts_on')->limit(4)->get(),
        ]);
    }

    public function attendance(Request $request): View
    {
        [$student, $enrollment] = $this->studentContext($request);

        return $this->page('attendance', [
            'student' => $student,
            'enrollment' => $enrollment,
            'todayRecord' => StudentAttendanceRecord::query()
                ->where('student_profile_id', $student->id)->whereDate('recorded_on', now()->toDateString())->first(),
            'records' => StudentAttendanceRecord::query()->where('student_profile_id', $student->id)
                ->orderByDesc('recorded_on')->paginate(15)->withQueryString(),
            'attendanceSettings' => $this->attendanceSettings(),
        ]);
    }

    public function schedule(Request $request): View
    {
        [, $enrollment] = $this->studentContext($request);
        $schedule = $enrollment
            ? DB::table('academic_schedules')
                ->join('subjects', 'subjects.id', '=', 'academic_schedules.subject_id')
                ->join('teacher_profiles', 'teacher_profiles.id', '=', 'academic_schedules.teacher_profile_id')
                ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->leftJoin('rooms', 'rooms.id', '=', 'academic_schedules.room_id')
                ->where('academic_schedules.class_id', $enrollment->class_id)
                ->where('academic_schedules.status', 'active')
                ->where('academic_schedules.academic_year_id', $enrollment->class?->academic_year_id)
                ->orderBy('academic_schedules.day_of_week')->orderBy('academic_schedules.lesson_period')
                ->get([
                    'academic_schedules.day_of_week',
                    'academic_schedules.lesson_period',
                    'academic_schedules.time_label',
                    'academic_schedules.starts_at',
                    'academic_schedules.ends_at',
                    'subjects.name as subject_name',
                    'people.first_name',
                    'people.last_name',
                    'rooms.name as room_name',
                ])
            : collect();

        return $this->page('schedule', ['schedule' => $schedule]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        return $this->recordAttendance($request, 'check-in');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        return $this->recordAttendance($request, 'check-out');
    }

    public function leaves(Request $request): View
    {
        [$student] = $this->studentContext($request);

        return $this->page('leaves', [
            'student' => $student,
            'leaves' => StudentLeaveRequest::query()->where('student_profile_id', $student->id)
                ->with('evidenceFileAsset')->orderByDesc('starts_on')->paginate(15)->withQueryString(),
        ]);
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        [$student, $enrollment] = $this->studentContext($request);
        $values = $request->validate([
            'leave_type' => ['required', 'in:sick,permission,dispensation'],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:5120'],
        ]);
        if (Carbon::parse($values['starts_on'])->diffInDays(Carbon::parse($values['ends_on'])) > 29) {
            throw ValidationException::withMessages(['ends_on' => 'Durasi izin maksimal 30 hari.']);
        }
        $overlap = StudentLeaveRequest::query()->where('student_profile_id', $student->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('starts_on', '<=', $values['ends_on'])
            ->whereDate('ends_on', '>=', $values['starts_on'])->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['starts_on' => 'Sudah ada pengajuan aktif pada rentang tanggal tersebut.']);
        }

        $asset = null;
        try {
            DB::transaction(function () use ($request, $student, $enrollment, $values, &$asset): void {
                $asset = $request->hasFile('evidence')
                    ? StudentAffairsFileStore::store($request->file('evidence'), $request->user(), 'student-affairs/leaves')
                    : null;
                StudentLeaveRequest::query()->create([
                    'student_profile_id' => $student->id,
                    'student_enrollment_id' => $enrollment?->id,
                    'leave_type' => $values['leave_type'],
                    'starts_on' => $values['starts_on'],
                    'ends_on' => $values['ends_on'],
                    'duration_days' => (int) Carbon::parse($values['starts_on'])->diffInDays(Carbon::parse($values['ends_on'])) + 1,
                    'reason' => $values['reason'],
                    'evidence_file_asset_id' => $asset?->id,
                    'status' => 'pending',
                ]);
            });
        } catch (Throwable $exception) {
            if ($asset) {
                Storage::disk($asset->disk)->delete($asset->storage_path);
            }
            throw $exception;
        }

        return back()->with('success', 'Permohonan izin berhasil dikirim untuk ditinjau.');
    }

    public function leaveEvidence(Request $request, int $leave)
    {
        [$student] = $this->studentContext($request);
        $record = StudentLeaveRequest::query()->where('student_profile_id', $student->id)->findOrFail($leave);
        $asset = FileAsset::query()->findOrFail($record->evidence_file_asset_id);
        abort_unless(Storage::disk($asset->disk)->exists($asset->storage_path), 404, 'Berkas bukti tidak ditemukan.');

        return Storage::disk($asset->disk)->download($asset->storage_path, $asset->original_name);
    }

    public function assignments(Request $request): View
    {
        [, $enrollment] = $this->studentContext($request);
        $assignments = $enrollment
            ? $this->studentAssignments($enrollment)->with(['subject', 'teacherProfile.person', 'studentAssignmentSubmissions' => fn ($q) => $q->where('student_profile_id', $enrollment->student_profile_id)])
                ->orderBy('deadline_at')->paginate(15)->withQueryString()
            : StudentAssignment::query()->whereRaw('1 = 0')->paginate(15);

        return $this->page('assignments', ['enrollment' => $enrollment, 'assignments' => $assignments]);
    }

    public function submitAssignment(Request $request, int $assignment): RedirectResponse
    {
        [$student, $enrollment] = $this->studentContext($request);
        abort_unless($enrollment, 403, 'Profil siswa belum memiliki kelas aktif.');
        $task = $this->studentAssignments($enrollment)->whereKey($assignment)->firstOrFail();
        $values = $request->validate([
            'student_notes' => ['nullable', 'string', 'max:4000'],
            'answer' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ]);
        if (empty($values['student_notes']) && ! $request->hasFile('answer')) {
            throw ValidationException::withMessages(['answer' => 'Lampirkan hasil tugas atau isi catatan pengumpulan.']);
        }
        if ($task->deadline_at->isPast()) {
            throw ValidationException::withMessages(['answer' => 'Batas pengumpulan tugas telah lewat.']);
        }
        $existing = StudentAssignmentSubmission::query()
            ->where('student_assignment_id', $task->id)->where('student_profile_id', $student->id)->first();
        if ($existing?->graded_at) {
            throw ValidationException::withMessages(['answer' => 'Tugas yang sudah dinilai tidak dapat dikirim ulang.']);
        }

        $asset = null;
        try {
            DB::transaction(function () use ($request, $student, $task, $values, $existing, &$asset): void {
                $asset = $request->hasFile('answer')
                    ? StudentAffairsFileStore::store($request->file('answer'), $request->user(), 'student-affairs/assignments')
                    : null;
                StudentAssignmentSubmission::query()->updateOrCreate(
                    ['student_assignment_id' => $task->id, 'student_profile_id' => $student->id],
                    [
                        'answer_file_asset_id' => $asset?->id ?? $existing?->answer_file_asset_id,
                        'student_notes' => $values['student_notes'] ?? null,
                        'submitted_at' => now(),
                        'status' => 'submitted',
                    ],
                );
            });
        } catch (Throwable $exception) {
            if ($asset) {
                Storage::disk($asset->disk)->delete($asset->storage_path);
            }
            throw $exception;
        }

        return back()->with('success', 'Pengumpulan tugas berhasil dikirim.');
    }

    public function assignmentMaterial(Request $request, int $assignment)
    {
        [, $enrollment] = $this->studentContext($request);
        abort_unless($enrollment, 403);
        $task = $this->studentAssignments($enrollment)->findOrFail($assignment);
        $asset = FileAsset::query()->findOrFail($task->attachment_file_asset_id);
        abort_unless(Storage::disk($asset->disk)->exists($asset->storage_path), 404, 'Lampiran tugas tidak ditemukan.');

        return Storage::disk($asset->disk)->download($asset->storage_path, $asset->original_name);
    }

    public function guidance(Request $request): View
    {
        [$student] = $this->studentContext($request);
        $counselors = DB::table('users')
            ->join('teacher_profiles', 'teacher_profiles.person_id', '=', 'users.person_id')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('roles.name', 'Counselor')->where('roles.is_active', true)
            ->where('users.is_active', true)->where('teacher_profiles.employment_status', 'active')
            ->orderBy('users.name')->get(['users.id', 'users.name', 'teacher_profiles.id as teacher_profile_id'])->unique('id')->values();

        return $this->page('guidance', [
            'violations' => StudentViolation::query()->where('student_profile_id', $student->id)
                ->with('violationType')->orderByDesc('occurred_on')->paginate(10, ['*'], 'violations_page'),
            'sessions' => CounselingSession::query()->where('student_profile_id', $student->id)
                ->with(['counselorUser', 'counselorTeacherProfile.person'])->orderByDesc('scheduled_at')->paginate(15)->withQueryString(),
            'counselors' => $counselors,
        ]);
    }

    public function activities(Request $request): View
    {
        [$student] = $this->studentContext($request);

        return $this->page('activities', [
            'memberships' => DB::table('extracurricular_memberships')
                ->join('extracurricular_activities', 'extracurricular_activities.id', '=', 'extracurricular_memberships.extracurricular_activity_id')
                ->where('extracurricular_memberships.student_profile_id', $student->id)
                ->whereNull('extracurricular_memberships.left_on')
                ->orderBy('extracurricular_activities.name')
                ->get(['extracurricular_activities.name', 'extracurricular_activities.meeting_day', 'extracurricular_activities.meeting_start_at', 'extracurricular_activities.meeting_end_at', 'extracurricular_activities.location', 'extracurricular_memberships.role']),
            'achievements' => DB::table('student_achievements')->where('student_profile_id', $student->id)
                ->orderByDesc('achieved_on')->paginate(15)->withQueryString(),
        ]);
    }

    public function requestCounseling(Request $request): RedirectResponse
    {
        [$student, $enrollment] = $this->studentContext($request);
        $values = $request->validate([
            'counselor_user_id' => ['required', 'integer', 'exists:users,id'],
            'counselor_teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'service_type' => ['required', 'string', 'max:100'],
            'discussion_topic' => ['required', 'string', 'max:4000'],
        ]);
        $validCounselor = DB::table('users')
            ->join('teacher_profiles', 'teacher_profiles.person_id', '=', 'users.person_id')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('users.id', $values['counselor_user_id'])
            ->where('teacher_profiles.id', $values['counselor_teacher_profile_id'])
            ->where('roles.name', 'Counselor')->where('roles.is_active', true)
            ->where('users.is_active', true)->where('teacher_profiles.employment_status', 'active')->exists();
        abort_unless($validCounselor, 422, 'Konselor yang dipilih tidak aktif.');

        CounselingSession::query()->create([
            'student_profile_id' => $student->id,
            'student_enrollment_id' => $enrollment?->id,
            'counselor_user_id' => $values['counselor_user_id'],
            'counselor_teacher_profile_id' => $values['counselor_teacher_profile_id'],
            'scheduled_at' => $values['scheduled_at'],
            'service_type' => $values['service_type'],
            'discussion_topic' => $values['discussion_topic'],
            'status' => 'scheduled',
            'is_confidential' => true,
        ]);

        return back()->with('success', 'Permohonan konseling pribadi berhasil dikirim.');
    }

    public function respondToViolation(Request $request, int $violation): RedirectResponse
    {
        [$student] = $this->studentContext($request);
        $values = $request->validate(['student_response' => ['required', 'string', 'max:3000']]);
        $record = StudentViolation::query()->where('student_profile_id', $student->id)->findOrFail($violation);
        abort_unless($record->student_response === null, 409, 'Tanggapan untuk kasus ini sudah dikirim.');
        $record->update(['student_response' => $values['student_response'], 'response_completed_at' => now()]);

        return back()->with('success', 'Tanggapan berhasil dikirim kepada petugas Kesiswaan.');
    }

    public function announcements(Request $request): View
    {
        return $this->page('announcements', [
            'announcements' => $this->visibleAnnouncements($request)->orderByDesc('published_at')->paginate(15)->withQueryString(),
        ]);
    }

    public function markAnnouncementRead(Request $request, int $announcement): RedirectResponse
    {
        $record = $this->visibleAnnouncements($request)->whereKey($announcement)->firstOrFail();
        AnnouncementRead::query()->updateOrCreate(
            ['announcement_id' => $record->id, 'user_id' => $request->user()->id],
            ['read_at' => now()],
        );

        return back()->with('success', 'Pengumuman ditandai sudah dibaca.');
    }

    private function recordAttendance(Request $request, string $kind): RedirectResponse
    {
        [$student, $enrollment] = $this->studentContext($request);
        $values = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => [Rule::requiredIf($kind === 'check-in'), 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);
        $settings = $this->attendanceSettings();
        $localTime = now()->format('H:i');
        if ($kind === 'check-in' && isset($settings['check_in_start'])) {
            abort_unless($localTime >= $settings['check_in_start'], 422, 'Presensi masuk belum dibuka.');
        }
        if ($kind === 'check-out' && isset($settings['check_out_start'])) {
            abort_unless($localTime >= $settings['check_out_start'], 422, 'Presensi pulang belum dibuka.');
        }
        if (($settings['geofence_active'] ?? false) && isset($settings['latitude'], $settings['longitude'])) {
            $distance = $this->distanceMeters((float) $values['latitude'], (float) $values['longitude'], (float) $settings['latitude'], (float) $settings['longitude']);
            abort_unless($distance <= (int) ($settings['radius_meter'] ?? 300), 422, 'Lokasi berada di luar radius presensi sekolah.');
        }

        if ($kind === 'check-out') {
            $record = StudentAttendanceRecord::query()
                ->where('student_profile_id', $student->id)->whereDate('recorded_on', today())->firstOrFail();
            abort_unless($record->check_in_at, 409, 'Presensi masuk harus dilakukan sebelum presensi pulang.');
            abort_unless($record->check_out_at === null, 409, 'Presensi pulang hari ini sudah tercatat.');
            $record->update([
                'check_out_at' => now()->format('H:i:s'),
                'latitude' => $values['latitude'],
                'longitude' => $values['longitude'],
            ]);
        } else {
            $photoAsset = null;
            try {
                DB::transaction(function () use ($request, $student, $enrollment, $values, &$photoAsset): void {
                    abort_unless(
                        ! StudentAttendanceRecord::query()->where('student_profile_id', $student->id)->whereDate('recorded_on', today())->exists(),
                        409,
                        'Presensi masuk hari ini sudah tercatat.',
                    );
                    $photoAsset = StudentAffairsFileStore::store($request->file('photo'), $request->user(), 'student-affairs/attendance');
                    StudentAttendanceRecord::query()->create([
                        'student_profile_id' => $student->id,
                        'student_enrollment_id' => $enrollment?->id,
                        'recorded_by_user_id' => $request->user()->id,
                        'recorded_on' => today()->toDateString(),
                        'check_in_at' => now()->format('H:i:s'),
                        'status' => now()->format('H:i') > ($this->attendanceSettings()['check_in_deadline'] ?? '07:30') ? 'late' : 'present',
                        'latitude' => $values['latitude'],
                        'longitude' => $values['longitude'],
                        'photo_file_asset_id' => $photoAsset->id,
                    ]);
                });
            } catch (Throwable $exception) {
                if ($photoAsset) {
                    Storage::disk($photoAsset->disk)->delete($photoAsset->storage_path);
                }
                throw $exception;
            }
        }

        return back()->with('success', $kind === 'check-in' ? 'Presensi masuk berhasil dicatat.' : 'Presensi pulang berhasil dicatat.');
    }

    private function studentContext(Request $request): array
    {
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)
            ->where('status', 'active')->firstOrFail();
        $enrollment = StudentEnrollment::query()->where('student_profile_id', $student->id)
            ->where('status', 'active')->whereDate('starts_on', '<=', today())
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))
            ->latest('starts_on')->first();

        return [$student, $enrollment];
    }

    private function studentAssignments(StudentEnrollment $enrollment): Builder
    {
        return StudentAssignment::query()->where('class_id', $enrollment->class_id)->where('status', 'active');
    }

    private function visibleAnnouncements(Request $request): Builder
    {
        $roleId = DB::table('roles')->where('name', 'Student')->value('id');

        return Announcement::query()->where('status', 'published')
            ->whereNotNull('published_at')->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(function (Builder $q) use ($roleId): void {
                $q->whereNotExists(fn ($target) => $target->selectRaw('1')->from('announcement_role_targets')->whereColumn('announcement_role_targets.announcement_id', 'announcements.id'))
                    ->orWhereExists(fn ($target) => $target->selectRaw('1')->from('announcement_role_targets')->whereColumn('announcement_role_targets.announcement_id', 'announcements.id')->where('announcement_role_targets.role_id', $roleId));
            })
            ->with(['announcementReads' => fn ($q) => $q->where('user_id', $request->user()->id)]);
    }

    private function attendanceSettings(): array
    {
        return DB::table('school_settings')->whereIn('setting_key', [
            'student_attendance_geofence_active', 'student_attendance_latitude', 'student_attendance_longitude',
            'student_attendance_radius_meter', 'student_attendance_check_in_start',
            'student_attendance_check_in_deadline', 'student_attendance_check_out_start',
        ])->get(['setting_key', 'setting_value'])->mapWithKeys(fn (object $setting) => [
            str_replace('student_attendance_', '', $setting->setting_key) => json_decode($setting->setting_value, true),
        ])->all();
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return $earthRadius * 2 * asin(sqrt($a));
    }

    private function page(string $page, array $data = []): View
    {
        return view('student-affairs.portal.student', $data + ['page' => $page]);
    }
}