<?php

namespace App\Http\Controllers\Teacher;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamController
{
    public function dashboard(Request $request): View
    {
        $teacherId = $this->teacherId($request);
        $owned = DB::table('exam_schedules')->where('created_by', $teacherId);

        return view('teacher.exams.dashboard', [
            'scheduleCount' => (clone $owned)->count(),
            'ongoingCount' => (clone $owned)->whereIn('execution_status', ['berlangsung', 'in_progress'])->count(),
            'pendingAttempts' => DB::table('exam_attempts')
                ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
                ->where('exam_schedules.created_by', $teacherId)
                ->whereIn('exam_attempts.status', ['submitted', 'in_progress', 'blocked'])
                ->count(),
            'pendingAccess' => DB::table('exam_access_requests')
                ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_access_requests.exam_attempt_id')
                ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
                ->where('exam_schedules.created_by', $teacherId)
                ->whereIn('exam_access_requests.status', ['menunggu', 'pending'])
                ->count(),
            'schedules' => (clone $owned)
                ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
                ->orderByDesc('exam_schedules.starts_at')
                ->limit(8)
                ->get([
                    'exam_schedules.id',
                    'exam_schedules.title',
                    'exam_schedules.starts_at',
                    'exam_schedules.ends_at',
                    'exam_schedules.visibility_status',
                    'exam_schedules.execution_status',
                    'subjects.name as subject_name',
                ]),
        ]);
    }

    public function schedules(Request $request): View
    {
        $teacherId = $this->teacherId($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);
        $schedules = DB::table('exam_schedules')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('exam_schedules.created_by', $teacherId)
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where('exam_schedules.title', 'like', '%'.$search.'%'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('exam_schedules.execution_status', $status))
            ->orderByDesc('exam_schedules.starts_at')
            ->select([
                'exam_schedules.id',
                'exam_schedules.title',
                'exam_schedules.subject_id',
                'exam_schedules.starts_at',
                'exam_schedules.ends_at',
                'exam_schedules.visibility_status',
                'exam_schedules.execution_status',
                'subjects.name as subject_name',
            ])
            ->paginate(15)
            ->withQueryString()
            ->through(function (object $schedule): object {
                $schedule->participant_count = DB::table('exam_attempts')->where('exam_schedule_id', $schedule->id)->count();
                $schedule->class_names = DB::table('exam_classes')
                    ->join('classes', 'classes.id', '=', 'exam_classes.class_id')
                    ->where('exam_classes.exam_schedule_id', $schedule->id)
                    ->orderBy('classes.name')
                    ->pluck('classes.name')
                    ->implode(', ');

                return $schedule;
            });

        return view('teacher.exams.schedules', ['schedules' => $schedules, 'filters' => $filters]);
    }

    public function questions(Request $request): View
    {
        $teacherId = $this->teacherId($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'question_type' => ['nullable', Rule::in(['pilihan_ganda', 'benar_salah', 'esai'])],
        ]);
        $questions = DB::table('questions')
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->leftJoin('question_packages', 'question_packages.id', '=', 'questions.question_package_id')
            ->where('questions.created_by', $teacherId)
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where('questions.content', 'like', '%'.$search.'%'))
            ->when($filters['subject_id'] ?? null, fn (Builder $query, int $subject) => $query->where('questions.subject_id', $subject))
            ->when($filters['question_type'] ?? null, fn (Builder $query, string $type) => $query->where('questions.question_type', $type))
            ->orderByDesc('questions.id')
            ->select([
                'questions.id',
                'questions.content',
                'questions.subject_id',
                'questions.question_type',
                'questions.question_package_id',
                'subjects.name as subject_name',
                'question_packages.name as package_name',
            ])
            ->paginate(15)
            ->withQueryString();

        return view('teacher.exams.questions', [
            'questions' => $questions,
            'filters' => $filters,
            'subjects' => DB::table('teaching_assignments')
                ->join('subjects', 'subjects.id', '=', 'teaching_assignments.subject_id')
                ->where('teaching_assignments.teacher_profile_id', $teacherId)
                ->where('teaching_assignments.status', 'active')
                ->distinct()
                ->orderBy('subjects.name')
                ->get(['subjects.id', 'subjects.name']),
        ]);
    }

    public function monitoring(Request $request): View
    {
        $teacherId = $this->teacherId($request);
        $schedules = DB::table('exam_schedules')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where(function (Builder $query) use ($teacherId): void {
                $query->where('exam_schedules.created_by', $teacherId)
                    ->orWhereExists(fn (Builder $proctor) => $proctor
                        ->selectRaw('1')
                        ->from('exam_proctors')
                        ->join('exam_room_sessions', 'exam_room_sessions.id', '=', 'exam_proctors.exam_room_session_id')
                        ->whereColumn('exam_room_sessions.exam_schedule_id', 'exam_schedules.id')
                        ->where('exam_proctors.teacher_profile_id', $teacherId)
                        ->where('exam_proctors.status', 'active')
                        ->where(fn (Builder $active) => $active->whereNull('exam_proctors.starts_at')->orWhere('exam_proctors.starts_at', '<=', now()))
                        ->where(fn (Builder $active) => $active->whereNull('exam_proctors.ends_at')->orWhere('exam_proctors.ends_at', '>', now())))
                    ->orWhereExists(fn (Builder $permission) => $permission
                        ->selectRaw('1')
                        ->from('exam_room_sessions')
                        ->join('teacher_room_monitoring_permissions', 'teacher_room_monitoring_permissions.room_id', '=', 'exam_room_sessions.room_id')
                        ->whereColumn('exam_room_sessions.exam_schedule_id', 'exam_schedules.id')
                        ->where('teacher_room_monitoring_permissions.teacher_profile_id', $teacherId)
                        ->where('teacher_room_monitoring_permissions.is_active', true));
            })
            ->whereIn('exam_schedules.visibility_status', ['active', 'aktif', 'published'])
            ->orderByDesc('exam_schedules.starts_at')
            ->get([
                'exam_schedules.id',
                'exam_schedules.title',
                'exam_schedules.created_by',
                'exam_schedules.starts_at',
                'exam_schedules.ends_at',
                'exam_schedules.execution_status',
                'subjects.name as subject_name',
            ])
            ->map(function (object $schedule) use ($teacherId): object {
                $schedule->is_owner = (int) $schedule->created_by === $teacherId;

                return $schedule;
            });
        $scheduleIds = $schedules->pluck('id');
        $attempts = DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->leftJoin('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->whereIn('exam_attempts.exam_schedule_id', $scheduleIds->all() ?: [0]);
        $this->applyMonitoringScope($attempts, $teacherId);
        $attempts = $attempts
            ->orderBy('people.last_name')
            ->get([
                'exam_attempts.id',
                'exam_attempts.exam_schedule_id',
                'exam_attempts.status',
                'exam_attempts.started_at',
                'exam_attempts.submitted_at',
                'exam_attempts.focus_violation_count',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'classes.name as class_name',
            ])
            ->map(function (object $attempt): object {
                $attempt->student_name = trim(implode(' ', array_filter([
                    $attempt->first_name,
                    $attempt->middle_name,
                    $attempt->last_name,
                ])));
                $attempt->question_count = DB::table('exam_attempt_questions')->where('exam_attempt_id', $attempt->id)->count();
                $attempt->answered_count = DB::table('exam_answers')
                    ->join('exam_attempt_questions', 'exam_attempt_questions.id', '=', 'exam_answers.exam_attempt_question_id')
                    ->where('exam_attempt_questions.exam_attempt_id', $attempt->id)
                    ->where(function (Builder $query): void {
                        $query->whereNotNull('exam_answers.selected_option_id')
                            ->orWhereRaw("NULLIF(TRIM(exam_answers.text_answer), '') IS NOT NULL");
                    })
                    ->count();
                $attempt->violations = DB::table('exam_violations')
                    ->where('exam_attempt_id', $attempt->id)
                    ->orderByDesc('occurred_at')
                    ->limit(5)
                    ->get(['event_type', 'details', 'occurred_at']);

                return $attempt;
            });

        return view('teacher.exams.monitoring', ['schedules' => $schedules, 'attempts' => $attempts]);
    }

    public function startSchedule(Request $request, int $schedule): RedirectResponse
    {
        $teacherId = $this->teacherId($request);
        DB::transaction(function () use ($teacherId, $schedule): void {
            $record = DB::table('exam_schedules')->where('created_by', $teacherId)->where('id', $schedule)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($record->visibility_status, ['active', 'aktif', 'published'], true), 409, 'Aktifkan jadwal sebelum memulainya.');
            abort_unless(in_array($record->execution_status, ['belum_dimulai', 'dihentikan'], true), 409, 'Status jadwal tidak dapat dimulai.');
            abort_if(Carbon::parse($record->ends_at)->isPast(), 409, 'Waktu jadwal sudah berakhir.');
            DB::table('exam_schedules')->where('id', $schedule)->update([
                'execution_status' => 'berlangsung',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('teacher.exams.monitoring')->with('success', 'Ujian berhasil dimulai.');
    }

    public function stopSchedule(Request $request, int $schedule): RedirectResponse
    {
        $teacherId = $this->teacherId($request);
        $updated = DB::table('exam_schedules')
            ->where('created_by', $teacherId)
            ->where('id', $schedule)
            ->whereIn('execution_status', ['berlangsung', 'in_progress'])
            ->update(['execution_status' => 'dihentikan', 'updated_at' => now()]);
        abort_unless($updated === 1, 409, 'Hanya ujian yang sedang berlangsung yang dapat dihentikan.');

        return redirect()->route('teacher.exams.monitoring')->with('success', 'Ujian berhasil dihentikan.');
    }

    public function setScheduleVisibility(Request $request, int $schedule): RedirectResponse
    {
        $data = $request->validate(['visibility_status' => ['required', Rule::in(['active', 'nonaktif'])]]);
        $teacherId = $this->teacherId($request);
        DB::transaction(function () use ($schedule, $teacherId, $data): void {
            $record = DB::table('exam_schedules')
                ->where('id', $schedule)
                ->where('created_by', $teacherId)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($record->execution_status === 'belum_dimulai'
                && ! DB::table('exam_attempts')->where('exam_schedule_id', $schedule)->exists(), 409, 'Jadwal tidak dapat diubah setelah ujian dimulai.');
            DB::table('exam_schedules')->where('id', $schedule)->update([
                'visibility_status' => $data['visibility_status'],
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('teacher.exams.schedules')->with('success', 'Status aktivasi jadwal berhasil diperbarui.');
    }

    public function blockAttempt(Request $request, int $attempt): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:5000']]);
        $teacherId = $this->teacherId($request);
        DB::transaction(function () use ($attempt, $teacherId, $data, $request): void {
            $query = DB::table('exam_attempts')
                ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
                ->where('exam_attempts.id', $attempt)
                ->lockForUpdate();
            $this->applyMonitoringScope($query, $teacherId);
            $record = $query->first(['exam_attempts.id', 'exam_attempts.status', 'exam_attempts.submitted_at']);
            abort_unless($record, 404);
            abort_unless($record->status === 'in_progress' && $record->submitted_at === null, 409, 'Sesi ini tidak sedang berlangsung.');
            DB::table('exam_attempts')->where('id', $attempt)->update(['status' => 'blocked', 'updated_at' => now()]);
            DB::table('exam_violations')->insert([
                'exam_attempt_id' => $attempt,
                'event_type' => 'teacher_block',
                'details' => trim($data['reason']),
                'reported_by' => $request->user()->id,
                'occurred_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return $request->expectsJson()
            ? response()->json(['status' => 'blocked'])
            : redirect()->route('teacher.exams.monitoring')->with('success', 'Sesi siswa diblokir.');
    }

    public function results(Request $request): View
    {
        $teacherId = $this->teacherId($request);
        $attempts = DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('exam_schedules.created_by', $teacherId)
            ->whereIn('exam_attempts.status', ['submitted', 'in_progress', 'blocked'])
            ->orderByDesc('exam_attempts.updated_at')
            ->select([
                'exam_attempts.id',
                'exam_attempts.status',
                'exam_attempts.final_score',
                'exam_attempts.submitted_at',
                'exam_attempts.updated_at',
                'exam_schedules.title',
                'subjects.name',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ])
            ->paginate(20)
            ->withQueryString();

        return view('teacher.exams.results', ['attempts' => $attempts]);
    }

    public function resultDetail(Request $request, int $attempt): View
    {
        $record = $this->ownedAttempt($request, $attempt);
        $questions = DB::table('exam_attempt_questions')
            ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
            ->leftJoin('exam_attempt_options as selected_option', 'selected_option.id', '=', 'exam_answers.selected_option_id')
            ->where('exam_attempt_questions.exam_attempt_id', $attempt)
            ->orderBy('exam_attempt_questions.question_number')
            ->get([
                'exam_attempt_questions.id',
                'exam_attempt_questions.question_number',
                'exam_attempt_questions.question_type_snapshot',
                'exam_attempt_questions.content_snapshot',
                'exam_attempt_questions.score_weight',
                'exam_answers.text_answer',
                'exam_answers.automatic_score',
                'exam_answers.manual_score',
                'exam_answers.teacher_feedback',
                'selected_option.content_snapshot as selected_option',
            ])
            ->map(function (object $question): object {
                $question->options = DB::table('exam_attempt_options')
                    ->where('exam_attempt_question_id', $question->id)
                    ->orderBy('sort_order')
                    ->get(['id', 'content_snapshot', 'is_correct_snapshot']);

                return $question;
            });

        return view('teacher.exams.result-detail', ['attempt' => $record, 'questions' => $questions]);
    }

    public function gradeEssay(Request $request, int $question): RedirectResponse
    {
        $data = $request->validate([
            'manual_score' => ['required', 'numeric', 'min:0'],
            'teacher_feedback' => ['nullable', 'string', 'max:3000'],
        ]);
        $teacherId = $this->teacherId($request);
        $attemptId = DB::transaction(function () use ($request, $question, $data, $teacherId): int {
            $record = DB::table('exam_attempt_questions')
                ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_attempt_questions.exam_attempt_id')
                ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
                ->where('exam_schedules.created_by', $teacherId)
                ->where('exam_attempt_questions.id', $question)
                ->lockForUpdate()
                ->first([
                    'exam_attempt_questions.exam_attempt_id',
                    'exam_attempt_questions.question_type_snapshot',
                    'exam_attempt_questions.score_weight',
                    'exam_attempts.submitted_at',
                ]);
            abort_unless($record, 404);
            abort_unless(in_array($record->question_type_snapshot, ['essay', 'esai', 'uraian'], true), 422, 'Hanya jawaban esai yang dapat dinilai manual.');
            abort_unless($record->submitted_at !== null, 409, 'Siswa belum menyelesaikan ujian.');
            if ((float) $data['manual_score'] > (float) $record->score_weight) {
                throw ValidationException::withMessages(['manual_score' => 'Nilai manual tidak boleh melebihi bobot soal.']);
            }
            DB::table('exam_answers')->updateOrInsert(
                ['exam_attempt_question_id' => $question],
                [
                    'manual_score' => $data['manual_score'],
                    'teacher_feedback' => $data['teacher_feedback'] ?? null,
                    'graded_by' => $request->user()->id,
                    'graded_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
            $pending = DB::table('exam_attempt_questions')
                ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
                ->where('exam_attempt_questions.exam_attempt_id', $record->exam_attempt_id)
                ->whereIn('exam_attempt_questions.question_type_snapshot', ['essay', 'esai', 'uraian'])
                ->whereNull('exam_answers.manual_score')
                ->exists();
            if (! $pending) {
                DB::table('exam_attempts')->where('id', $record->exam_attempt_id)->update([
                    'final_score' => DB::table('exam_attempt_questions')
                        ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
                        ->where('exam_attempt_questions.exam_attempt_id', $record->exam_attempt_id)
                        ->sum(DB::raw('COALESCE(exam_answers.manual_score, exam_answers.automatic_score, 0)')),
                    'updated_at' => now(),
                ]);
            }

            return (int) $record->exam_attempt_id;
        });

        return redirect()->route('teacher.exams.results.detail', $attemptId)->with('success', 'Nilai esai berhasil disimpan.');
    }

    public function exportResults(Request $request): StreamedResponse
    {
        $teacherId = $this->teacherId($request);
        $rows = DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('exam_schedules.created_by', $teacherId)
            ->where('exam_attempts.status', 'submitted')
            ->orderByDesc('exam_attempts.submitted_at')
            ->get([
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'student_profiles.student_number',
                'exam_schedules.title',
                'subjects.name as subject_name',
                'exam_attempts.final_score',
                'exam_attempts.status',
                'exam_attempts.submitted_at',
            ]);

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat menyiapkan ekspor nilai.');
            }
            fputcsv($output, ['Nama siswa', 'Nomor siswa', 'Ujian', 'Mata pelajaran', 'Nilai', 'Status', 'Dikirim']);
            foreach ($rows as $row) {
                fputcsv($output, [
                    trim(implode(' ', array_filter([$row->first_name, $row->middle_name, $row->last_name]))),
                    $row->student_number,
                    $row->title,
                    $row->subject_name,
                    $row->final_score,
                    $row->status,
                    $row->submitted_at,
                ]);
            }
            fclose($output);
        }, 'rekap-nilai-ujian-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function accessRequests(Request $request): View
    {
        $teacherId = $this->teacherId($request);
        $requests = DB::table('exam_access_requests')
            ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_access_requests.exam_attempt_id')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->where('exam_schedules.created_by', $teacherId)
            ->orderByRaw("CASE WHEN exam_access_requests.status IN ('menunggu', 'pending') THEN 0 ELSE 1 END")
            ->orderByDesc('exam_access_requests.requested_at')
            ->select([
                'exam_access_requests.id',
                'exam_access_requests.reason',
                'exam_access_requests.status',
                'exam_access_requests.requested_at',
                'exam_access_requests.decision_notes',
                'exam_attempts.id as attempt_id',
                'exam_schedules.title',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ])
            ->paginate(20)
            ->withQueryString();

        return view('teacher.exams.access-requests', ['requests' => $requests]);
    }

    public function reviewAccessRequest(Request $request, int $accessRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $teacherId = $this->teacherId($request);
        DB::transaction(function () use ($request, $accessRequest, $data, $teacherId): void {
            $access = DB::table('exam_access_requests')
                ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_access_requests.exam_attempt_id')
                ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
                ->where('exam_access_requests.id', $accessRequest)
                ->where('exam_schedules.created_by', $teacherId)
                ->lockForUpdate()
                ->first([
                    'exam_access_requests.*',
                    'exam_attempts.status as attempt_status',
                    'exam_attempts.submitted_at',
                    'exam_attempts.deadline_at',
                    'exam_attempts.access_recovery_count',
                    'exam_attempts.id as attempt_id',
                    'exam_schedules.visibility_status',
                    'exam_schedules.execution_status',
                ]);
            abort_unless($access, 404);
            abort_unless(in_array($access->status, ['menunggu', 'pending'], true), 409, 'Permintaan ini sudah diputuskan.');
            if ($data['decision'] === 'disetujui') {
                abort_unless(
                    in_array($access->attempt_status, ['blocked', 'diblokir'], true)
                    && $access->submitted_at === null
                    && Carbon::parse($access->deadline_at)->isFuture()
                    && in_array($access->visibility_status, ['active', 'aktif', 'published'], true)
                    && in_array($access->execution_status, ['berlangsung', 'in_progress'], true),
                    409,
                    'Sesi ujian ini tidak lagi dapat dipulihkan.',
                );
                DB::table('exam_attempts')->where('id', $access->attempt_id)->update([
                    'status' => 'in_progress',
                    'focus_violation_cycle_count' => 0,
                    'access_recovery_count' => $access->access_recovery_count + 1,
                    'updated_at' => now(),
                ]);
            }
            DB::table('exam_access_requests')->where('id', $accessRequest)->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'decision_notes' => $data['decision_notes'] ?? null,
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('teacher.exams.access')->with('success', 'Keputusan permintaan akses berhasil disimpan.');
    }

    private function teacherId(Request $request): int
    {
        return (int) DB::table('teacher_profiles')
            ->where('person_id', $request->user()->person_id)
            ->where('employment_status', 'active')
            ->value('id');
    }

    private function ownedAttempt(Request $request, int $attempt): object
    {
        return DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->where('exam_schedules.created_by', $this->teacherId($request))
            ->where('exam_attempts.id', $attempt)
            ->firstOrFail([
                'exam_attempts.*',
                'exam_schedules.title',
                'exam_schedules.show_scores',
                'subjects.name as subject_name',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ]);
    }

    private function applyMonitoringScope(Builder $query, int $teacherId): void
    {
        $query->where(function (Builder $authorized) use ($teacherId): void {
            $authorized->where('exam_schedules.created_by', $teacherId)
                ->orWhereExists(function (Builder $roomAccess) use ($teacherId): void {
                    $roomAccess->selectRaw('1')
                        ->from('exam_room_students')
                        ->join('exam_room_sessions', 'exam_room_sessions.id', '=', 'exam_room_students.exam_room_session_id')
                        ->whereColumn('exam_room_students.exam_schedule_id', 'exam_attempts.exam_schedule_id')
                        ->whereColumn('exam_room_students.student_enrollment_id', 'exam_attempts.student_enrollment_id')
                        ->where(function (Builder $access) use ($teacherId): void {
                            $access->whereExists(function (Builder $proctor) use ($teacherId): void {
                                $proctor->selectRaw('1')
                                    ->from('exam_proctors')
                                    ->whereColumn('exam_proctors.exam_room_session_id', 'exam_room_sessions.id')
                                    ->where('exam_proctors.teacher_profile_id', $teacherId)
                                    ->where('exam_proctors.status', 'active')
                                    ->where(fn (Builder $active) => $active->whereNull('exam_proctors.starts_at')->orWhere('exam_proctors.starts_at', '<=', now()))
                                    ->where(fn (Builder $active) => $active->whereNull('exam_proctors.ends_at')->orWhere('exam_proctors.ends_at', '>', now()));
                            })->orWhereExists(function (Builder $permission) use ($teacherId): void {
                                $permission->selectRaw('1')
                                    ->from('teacher_room_monitoring_permissions')
                                    ->whereColumn('teacher_room_monitoring_permissions.room_id', 'exam_room_sessions.room_id')
                                    ->where('teacher_room_monitoring_permissions.teacher_profile_id', $teacherId)
                                    ->where('teacher_room_monitoring_permissions.is_active', true);
                            });
                        });
                });
        });
    }
}
