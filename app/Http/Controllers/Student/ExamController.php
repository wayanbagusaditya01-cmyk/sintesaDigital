<?php

namespace App\Http\Controllers\Student;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamController
{
    public function index(Request $request): View
    {
        $studentId = $this->studentId($request);
        $enrollmentIds = DB::table('student_enrollments')
            ->where('student_profile_id', $studentId)
            ->pluck('id');
        $latestAttempts = DB::table('exam_attempts')
            ->whereIn('student_enrollment_id', $enrollmentIds)
            ->selectRaw('MAX(id) as id, exam_schedule_id')
            ->groupBy('exam_schedule_id');
        $schedules = $this->eligibleSchedules($studentId)
            ->leftJoinSub($latestAttempts, 'latest_attempt', 'latest_attempt.exam_schedule_id', '=', 'exam_schedules.id')
            ->leftJoin('exam_attempts', 'exam_attempts.id', '=', 'latest_attempt.id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where(function (Builder $query): void {
                $query->where('exam_schedules.ends_at', '>=', now())
                    ->orWhereNotNull('exam_attempts.id');
            })
            ->orderBy('exam_schedules.starts_at')
            ->get([
                'exam_schedules.id',
                'exam_schedules.title',
                'exam_schedules.exam_type',
                'exam_schedules.starts_at',
                'exam_schedules.ends_at',
                'exam_schedules.duration_minutes',
                'exam_schedules.execution_status',
                'exam_schedules.start_time_mode',
                'exam_schedules.show_scores',
                'subjects.name as subject_name',
                'exam_attempts.id as attempt_id',
                'exam_attempts.status as attempt_status',
                'exam_attempts.final_score',
            ]);

        return view('student.exams.index', [
            'schedules' => $schedules,
            'historyCount' => DB::table('exam_attempts')
                ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
                ->where('student_enrollments.student_profile_id', $studentId)
                ->where('exam_attempts.status', 'submitted')
                ->count(),
            'inProgressCount' => DB::table('exam_attempts')
                ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
                ->where('student_enrollments.student_profile_id', $studentId)
                ->where('exam_attempts.status', 'in_progress')
                ->count(),
        ]);
    }

    public function results(Request $request): View
    {
        $studentId = $this->studentId($request);
        $attempts = DB::table('exam_attempts')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('student_enrollments.student_profile_id', $studentId)
            ->where('exam_attempts.status', 'submitted')
            ->orderByDesc('exam_attempts.submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('student.exams.results', ['attempts' => $attempts]);
    }

    public function start(Request $request, int $schedule): RedirectResponse
    {
        $studentId = $this->studentId($request);
        $eligibleSchedule = $this->eligibleSchedules($studentId)
            ->where('exam_schedules.id', $schedule)
            ->firstOrFail();
        $activeEnrollment = DB::table('student_enrollments')
            ->where('student_profile_id', $studentId)
            ->where('status', 'active')
            ->where(function (Builder $query) use ($eligibleSchedule): void {
                if ($eligibleSchedule->delivery_type === 'susulan') {
                    $query->whereExists(fn (Builder $candidate) => $candidate
                        ->selectRaw('1')
                        ->from('makeup_exam_candidates')
                        ->whereColumn('makeup_exam_candidates.student_enrollment_id', 'student_enrollments.id')
                        ->where('makeup_exam_candidates.makeup_exam_schedule_id', $eligibleSchedule->id));
                } else {
                    $query->whereExists(fn (Builder $class) => $class
                        ->selectRaw('1')
                        ->from('exam_classes')
                        ->whereColumn('exam_classes.class_id', 'student_enrollments.class_id')
                        ->where('exam_classes.exam_schedule_id', $eligibleSchedule->id));
                }
            })
            ->orderByDesc('id')
            ->firstOrFail();

        $attemptId = DB::transaction(function () use ($eligibleSchedule, $activeEnrollment): int {
            $scheduleRecord = DB::table('exam_schedules')
                ->where('id', $eligibleSchedule->id)
                ->lockForUpdate()
                ->firstOrFail();
            $attempt = DB::table('exam_attempts')
                ->where('exam_schedule_id', $scheduleRecord->id)
                ->where('student_enrollment_id', $activeEnrollment->id)
                ->lockForUpdate()
                ->first();

            if ($attempt) {
                return (int) $attempt->id;
            }

            abort_unless(
                in_array($scheduleRecord->visibility_status, ['active', 'aktif', 'published'], true)
                    && Carbon::parse($scheduleRecord->starts_at)->lte(now())
                    && Carbon::parse($scheduleRecord->ends_at)->gte(now()),
                403,
                'Jadwal ujian belum dibuka atau sudah berakhir.',
            );
            if ($scheduleRecord->start_time_mode === 'manual') {
                abort_unless(in_array($scheduleRecord->execution_status, ['berlangsung', 'in_progress'], true), 423, 'Ujian belum dimulai oleh guru atau pengawas.');
            } else {
                abort_unless(in_array($scheduleRecord->execution_status, ['belum_dimulai', 'berlangsung', 'in_progress'], true), 423, 'Ujian tidak tersedia.');
                DB::table('exam_schedules')->where('id', $scheduleRecord->id)->update([
                    'execution_status' => 'berlangsung',
                    'updated_at' => now(),
                ]);
            }

            $questions = DB::table('exam_question_items')
                ->join('questions', 'questions.id', '=', 'exam_question_items.question_id')
                ->where('exam_question_items.exam_schedule_id', $scheduleRecord->id)
                ->orderBy('exam_question_items.question_number')
                ->get([
                    'exam_question_items.id as item_id',
                    'exam_question_items.question_id',
                    'exam_question_items.question_number',
                    'exam_question_items.score_weight',
                    'questions.question_type',
                    'questions.content',
                    'questions.image_path',
                    'questions.grading_guide',
                ]);
            abort_if($questions->isEmpty(), 422, 'Ujian ini belum memiliki soal.');
            abort_unless(
                round((float) $questions->sum('score_weight'), 2) === 100.0,
                422,
                'Total bobot soal ujian harus tepat 100.',
            );
            abort_if(
                $questions->contains(fn (object $question): bool => ! in_array($question->question_type, ['pilihan_ganda', 'benar_salah', 'esai'], true)),
                422,
                'Ujian ini memuat tipe soal yang belum didukung.',
            );

            foreach ($questions as $question) {
                if ($question->question_type === 'esai') {
                    continue;
                }
                $optionCount = DB::table('answer_options')->where('question_id', $question->question_id)->count();
                abort_if($optionCount < 2 || $optionCount > 5, 422, 'Setiap soal pilihan harus memiliki dua sampai lima pilihan jawaban.');
            }

            $startedAt = now();
            $countdownMode = $scheduleRecord->duration_calculation_mode ?: 'jadwal';
            $deadline = $countdownMode === 'siswa'
                ? $startedAt->copy()->addMinutes($scheduleRecord->duration_minutes)
                : min(
                    Carbon::parse($scheduleRecord->starts_at)->addMinutes($scheduleRecord->duration_minutes),
                    Carbon::parse($scheduleRecord->ends_at),
                );
            $attemptId = DB::table('exam_attempts')->insertGetId([
                'exam_schedule_id' => $scheduleRecord->id,
                'student_enrollment_id' => $activeEnrollment->id,
                'status' => 'in_progress',
                'started_at' => $startedAt,
                'deadline_at' => $deadline,
                'created_at' => $startedAt,
                'updated_at' => $startedAt,
            ]);

            foreach ($questions as $question) {
                $attemptQuestionId = DB::table('exam_attempt_questions')->insertGetId([
                    'exam_attempt_id' => $attemptId,
                    'exam_question_item_id' => $question->item_id,
                    'source_question_id' => $question->question_id,
                    'question_number' => $question->question_number,
                    'question_type_snapshot' => $question->question_type,
                    'content_snapshot' => $question->content,
                    'image_path_snapshot' => $question->image_path,
                    'grading_guide_snapshot' => $question->grading_guide,
                    'score_weight' => $question->score_weight,
                    'created_at' => $startedAt,
                    'updated_at' => $startedAt,
                ]);
                $options = DB::table('answer_options')
                    ->where('question_id', $question->question_id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
                foreach ($options as $option) {
                    DB::table('exam_attempt_options')->insert([
                        'exam_attempt_question_id' => $attemptQuestionId,
                        'source_answer_option_id' => $option->id,
                        'content_snapshot' => $option->content,
                        'image_path_snapshot' => $option->image_path,
                        'is_correct_snapshot' => $option->is_correct,
                        'sort_order' => $option->sort_order,
                        'created_at' => $startedAt,
                        'updated_at' => $startedAt,
                    ]);
                }
            }

            return (int) $attemptId;
        });

        return redirect()->route('student.exams.attempt', $attemptId);
    }

    public function attempt(Request $request, int $attempt): View|RedirectResponse
    {
        $record = $this->ownedAttempt($request, $attempt);
        if ($record->status === 'submitted') {
            return redirect()->route('student.exams.result', $attempt);
        }
        if ($record->status === 'blocked') {
            return redirect()->route('student.exams.access');
        }
        abort_unless($record->status === 'in_progress', 409, 'Sesi ujian tidak aktif.');

        if (Carbon::parse($record->deadline_at)->isPast()) {
            $this->submitAttempt($record);

            return redirect()->route('student.exams.result', $attempt)->with('success', 'Waktu ujian habis dan jawaban telah dikirim.');
        }

        $questions = DB::table('exam_attempt_questions')
            ->where('exam_attempt_id', $attempt)
            ->orderBy('question_number')
            ->get()
            ->map(function (object $question): object {
                $question->options = DB::table('exam_attempt_options')
                    ->where('exam_attempt_question_id', $question->id)
                    ->orderBy('sort_order')
                    ->get(['id', 'content_snapshot', 'image_path_snapshot']);
                $question->answer = DB::table('exam_answers')
                    ->where('exam_attempt_question_id', $question->id)
                    ->first(['selected_option_id', 'text_answer']);
                $question->marked = DB::table('exam_marked_questions')
                    ->where('exam_attempt_question_id', $question->id)
                    ->exists();
                $question->image_url = $question->image_path_snapshot
                    ? Storage::disk('public')->url($question->image_path_snapshot)
                    : null;
                foreach ($question->options as $option) {
                    $option->image_url = $option->image_path_snapshot
                        ? Storage::disk('public')->url($option->image_path_snapshot)
                        : null;
                }

                return $question;
            });

        return view('student.exams.attempt', [
            'attempt' => $record,
            'questions' => $questions,
            'secondsRemaining' => max(0, Carbon::parse($record->deadline_at)->getTimestamp() - now()->getTimestamp()),
        ]);
    }

    public function status(Request $request, int $attempt): JsonResponse
    {
        $record = $this->ownedAttempt($request, $attempt);

        return response()->json([
            'status' => $record->status,
            'seconds_remaining' => max(0, Carbon::parse($record->deadline_at)->getTimestamp() - now()->getTimestamp()),
            'execution_status' => $record->execution_status,
        ]);
    }

    public function saveAnswer(Request $request, int $attempt, int $question): JsonResponse
    {
        $data = $request->validate([
            'selected_option_id' => ['nullable', 'integer'],
            'text_answer' => ['nullable', 'string', 'max:50000'],
        ]);
        $record = $this->ownedAttempt($request, $attempt);
        $attemptQuestion = DB::table('exam_attempt_questions')
            ->where('id', $question)
            ->where('exam_attempt_id', $attempt)
            ->firstOrFail();
        $this->assertCanAnswer($record);

        $selectedOptionId = $data['selected_option_id'] ?? null;
        $textAnswer = trim((string) ($data['text_answer'] ?? ''));
        if ($attemptQuestion->question_type_snapshot === 'esai') {
            abort_if($selectedOptionId !== null, 422, 'Jawaban esai tidak menggunakan pilihan jawaban.');
        } else {
            abort_unless(in_array($attemptQuestion->question_type_snapshot, ['pilihan_ganda', 'benar_salah'], true), 422, 'Tipe soal tidak didukung.');
            if ($selectedOptionId !== null) {
                abort_unless(
                    DB::table('exam_attempt_options')
                        ->where('id', $selectedOptionId)
                        ->where('exam_attempt_question_id', $attemptQuestion->id)
                        ->exists(),
                    422,
                    'Pilihan jawaban tidak sesuai dengan soal.',
                );
            }
        }

        DB::transaction(function () use ($attemptQuestion, $selectedOptionId, $textAnswer): void {
            $answerQuery = DB::table('exam_answers')->where('exam_attempt_question_id', $attemptQuestion->id);
            if (($attemptQuestion->question_type_snapshot === 'esai' && $textAnswer === '')
                || ($attemptQuestion->question_type_snapshot !== 'esai' && $selectedOptionId === null)) {
                $answerQuery->delete();

                return;
            }
            $automaticScore = null;
            if ($selectedOptionId !== null) {
                $selected = DB::table('exam_attempt_options')->where('id', $selectedOptionId)->firstOrFail();
                $automaticScore = $selected->is_correct_snapshot ? $attemptQuestion->score_weight : 0;
            }
            DB::table('exam_answers')->updateOrInsert(
                ['exam_attempt_question_id' => $attemptQuestion->id],
                [
                    'selected_option_id' => $selectedOptionId,
                    'text_answer' => $attemptQuestion->question_type_snapshot === 'esai' ? $textAnswer : null,
                    'automatic_score' => $automaticScore,
                    'manual_score' => null,
                    'teacher_feedback' => null,
                    'graded_by' => null,
                    'graded_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        });

        return response()->json([
            'saved' => true,
            'answered' => DB::table('exam_answers')
                ->join('exam_attempt_questions', 'exam_attempt_questions.id', '=', 'exam_answers.exam_attempt_question_id')
                ->where('exam_attempt_questions.exam_attempt_id', $attempt)
                ->count(),
        ]);
    }

    public function markQuestion(Request $request, int $attempt, int $question): JsonResponse
    {
        $data = $request->validate(['marked' => ['required', 'boolean']]);
        $record = $this->ownedAttempt($request, $attempt);
        $attemptQuestion = DB::table('exam_attempt_questions')
            ->where('id', $question)
            ->where('exam_attempt_id', $attempt)
            ->firstOrFail();
        $this->assertCanAnswer($record);

        if ($request->boolean('marked')) {
            DB::table('exam_marked_questions')->updateOrInsert(
                ['exam_attempt_question_id' => $attemptQuestion->id],
                ['created_at' => now(), 'updated_at' => now()],
            );
        } else {
            DB::table('exam_marked_questions')->where('exam_attempt_question_id', $attemptQuestion->id)->delete();
        }

        return response()->json(['marked' => $request->boolean('marked')]);
    }

    public function reportFocusViolation(Request $request, int $attempt): JsonResponse
    {
        $record = $this->ownedAttempt($request, $attempt);
        $this->assertCanAnswer($record);

        $result = DB::transaction(function () use ($record, $request): array {
            $attemptRecord = DB::table('exam_attempts')->where('id', $record->id)->lockForUpdate()->firstOrFail();
            abort_unless($attemptRecord->status === 'in_progress', 409, 'Sesi ujian tidak aktif.');
            $count = $attemptRecord->focus_violation_count + 1;
            $cycleCount = $attemptRecord->focus_violation_cycle_count + 1;
            $tolerance = $this->violationTolerance();
            $blocked = $cycleCount > $tolerance;
            DB::table('exam_attempts')->where('id', $record->id)->update([
                'focus_violation_count' => $count,
                'focus_violation_cycle_count' => $cycleCount,
                'status' => $blocked ? 'blocked' : 'in_progress',
                'updated_at' => now(),
            ]);
            DB::table('exam_violations')->insert([
                'exam_attempt_id' => $record->id,
                'event_type' => 'focus_lost',
                'details' => 'Siswa meninggalkan halaman ujian.',
                'metadata' => json_encode(['count' => $count], JSON_THROW_ON_ERROR),
                'reported_by' => $request->user()->id,
                'occurred_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['count' => $count, 'blocked' => $blocked, 'tolerance' => $tolerance];
        });

        return response()->json([
            'count' => $result['count'],
            'blocked' => $result['blocked'],
            'message' => $result['blocked'] ? 'Akses ujian diblokir. Ajukan permintaan pemulihan kepada guru.' : 'Pelanggaran tercatat.',
        ], $result['blocked'] ? 423 : 200);
    }

    public function submit(Request $request, int $attempt): JsonResponse|RedirectResponse
    {
        $record = $this->ownedAttempt($request, $attempt);
        if ($record->status !== 'submitted') {
            if (Carbon::parse($record->deadline_at)->isPast()) {
                abort_unless($record->status === 'in_progress', 409, 'Sesi ujian tidak aktif.');
            } else {
                $this->assertCanAnswer($record);
            }
            $this->submitAttempt($record);
        }

        return $request->expectsJson()
            ? response()->json(['redirect' => route('student.exams.result', $attempt)])
            : redirect()->route('student.exams.result', $attempt)->with('success', 'Jawaban ujian berhasil dikirim.');
    }

    public function requestAccess(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $attempt = $this->ownedAttempt($request, (int) $data['attempt_id']);
        abort_unless($attempt->status === 'blocked' && $attempt->submitted_at === null, 409, 'Sesi ini tidak memerlukan pemulihan akses.');
        $existing = DB::table('exam_access_requests')->where('exam_attempt_id', $attempt->id)->first();
        if ($existing && in_array($existing->status, ['menunggu', 'pending'], true)) {
            throw ValidationException::withMessages(['reason' => 'Permintaan pemulihan untuk sesi ini masih menunggu keputusan.']);
        }
        DB::table('exam_access_requests')->updateOrInsert(
            ['exam_attempt_id' => $attempt->id],
            [
                'reason' => trim($data['reason']),
                'status' => 'menunggu',
                'reviewed_by' => null,
                'requested_at' => now(),
                'reviewed_at' => null,
                'decision_notes' => null,
                'created_at' => $existing?->created_at ?? now(),
                'updated_at' => now(),
            ],
        );

        return redirect()->route('student.exams.access')->with('success', 'Permintaan pemulihan akses dikirim.');
    }

    public function accessRequests(Request $request): View
    {
        $studentId = $this->studentId($request);
        $requests = DB::table('exam_access_requests')
            ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_access_requests.exam_attempt_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('student_enrollments.student_profile_id', $studentId)
            ->orderByDesc('exam_access_requests.requested_at')
            ->get([
                'exam_access_requests.*',
                'exam_attempts.id as attempt_id',
                'exam_attempts.status as attempt_status',
                'exam_schedules.title',
                'subjects.name as subject_name',
            ]);
        $blockedAttempts = DB::table('exam_attempts')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->leftJoin('exam_access_requests', 'exam_access_requests.exam_attempt_id', '=', 'exam_attempts.id')
            ->where('student_enrollments.student_profile_id', $studentId)
            ->where('exam_attempts.status', 'blocked')
            ->whereNull('exam_access_requests.id')
            ->orderByDesc('exam_attempts.started_at')
            ->get([
                'exam_attempts.id as attempt_id',
                'exam_attempts.focus_violation_count',
                'exam_schedules.title',
                'subjects.name as subject_name',
            ]);

        return view('student.exams.access', ['requests' => $requests, 'blockedAttempts' => $blockedAttempts]);
    }

    public function result(Request $request, int $attempt): View|RedirectResponse
    {
        $record = $this->ownedAttempt($request, $attempt);
        abort_unless($record->status === 'submitted', 404, 'Hasil ujian belum tersedia.');
        abort_unless($record->show_scores, 404, 'Nilai ujian ini belum diterbitkan guru.');
        $questions = DB::table('exam_attempt_questions')
            ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
            ->leftJoin('exam_attempt_options as selected_option', 'selected_option.id', '=', 'exam_answers.selected_option_id')
            ->where('exam_attempt_questions.exam_attempt_id', $attempt)
            ->orderBy('exam_attempt_questions.question_number')
            ->get([
                'exam_attempt_questions.question_number',
                'exam_attempt_questions.question_type_snapshot',
                'exam_attempt_questions.content_snapshot',
                'exam_attempt_questions.score_weight',
                'exam_answers.text_answer',
                'exam_answers.automatic_score',
                'exam_answers.manual_score',
                'exam_answers.teacher_feedback',
                'selected_option.content_snapshot as selected_option',
            ]);

        return view('student.exams.result', ['attempt' => $record, 'questions' => $questions]);
    }

    private function studentId(Request $request): int
    {
        return (int) DB::table('student_profiles')
            ->where('person_id', $request->user()->person_id)
            ->where('status', 'active')
            ->value('id');
    }

    private function eligibleSchedules(int $studentId): Builder
    {
        return DB::table('exam_schedules')
            ->whereIn('exam_schedules.academic_year_id', function ($query): void {
                $query->select('id')->from('academic_years')->where('status', 'active');
            })
            ->whereIn('exam_schedules.visibility_status', ['active', 'aktif', 'published'])
            ->where(function (Builder $query) use ($studentId): void {
                $query->where(function (Builder $regular) use ($studentId): void {
                    $regular->where('exam_schedules.delivery_type', 'reguler')
                        ->whereExists(fn (Builder $classes) => $classes
                            ->selectRaw('1')
                            ->from('exam_classes')
                            ->join('student_enrollments', 'student_enrollments.class_id', '=', 'exam_classes.class_id')
                            ->whereColumn('exam_classes.exam_schedule_id', 'exam_schedules.id')
                            ->where('student_enrollments.student_profile_id', $studentId)
                            ->where('student_enrollments.status', 'active'));
                })->orWhere(function (Builder $makeup) use ($studentId): void {
                    $makeup->where('exam_schedules.delivery_type', 'susulan')
                        ->whereExists(fn (Builder $candidates) => $candidates
                            ->selectRaw('1')
                            ->from('makeup_exam_candidates')
                            ->join('student_enrollments', 'student_enrollments.id', '=', 'makeup_exam_candidates.student_enrollment_id')
                            ->whereColumn('makeup_exam_candidates.makeup_exam_schedule_id', 'exam_schedules.id')
                            ->where('student_enrollments.student_profile_id', $studentId)
                            ->where('student_enrollments.status', 'active'));
                });
            });
    }

    private function ownedAttempt(Request $request, int $attempt): object
    {
        return DB::table('exam_attempts')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('student_enrollments.student_profile_id', $this->studentId($request))
            ->where('exam_attempts.id', $attempt)
            ->firstOrFail([
                'exam_attempts.*',
                'exam_schedules.title',
                'subjects.name as subject_name',
                'exam_schedules.show_scores',
                'exam_schedules.execution_status',
                'exam_schedules.end_time_mode',
                'exam_schedules.duration_calculation_mode',
            ]);
    }

    private function assertCanAnswer(object $attempt): void
    {
        abort_unless($attempt->status === 'in_progress', 409, 'Sesi ujian sudah dikunci.');
        abort_if(Carbon::parse($attempt->deadline_at)->isPast(), 409, 'Waktu ujian sudah habis.');
        abort_unless(
            in_array($attempt->execution_status, ['berlangsung', 'in_progress'], true),
            409,
            'Ujian sedang dihentikan.',
        );
    }

    private function violationTolerance(): int
    {
        $value = DB::table('school_settings')->where('setting_key', 'exam_violation_tolerance')->value('setting_value');
        $decoded = is_string($value) ? json_decode($value, true) : $value;

        return max(0, min(10, (int) ($decoded ?? 3)));
    }

    private function submitAttempt(object $attempt): void
    {
        DB::transaction(function () use ($attempt): void {
            $record = DB::table('exam_attempts')->where('id', $attempt->id)->lockForUpdate()->firstOrFail();
            if ($record->status === 'submitted') {
                return;
            }
            abort_unless(in_array($record->status, ['in_progress', 'blocked'], true), 409, 'Sesi ujian tidak dapat dikirim.');
            $questions = DB::table('exam_attempt_questions')->where('exam_attempt_id', $record->id)->get();
            foreach ($questions as $question) {
                if (! DB::table('exam_answers')->where('exam_attempt_question_id', $question->id)->exists()) {
                    DB::table('exam_answers')->insert([
                        'exam_attempt_question_id' => $question->id,
                        'automatic_score' => $question->question_type_snapshot === 'esai' ? null : 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            $hasUngradedEssay = DB::table('exam_attempt_questions')
                ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
                ->where('exam_attempt_questions.exam_attempt_id', $record->id)
                ->whereIn('exam_attempt_questions.question_type_snapshot', ['esai', 'essay', 'uraian'])
                ->whereNull('exam_answers.manual_score')
                ->exists();
            $finalScore = $hasUngradedEssay
                ? null
                : DB::table('exam_attempt_questions')
                    ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
                    ->where('exam_attempt_questions.exam_attempt_id', $record->id)
                    ->sum(DB::raw('COALESCE(exam_answers.manual_score, exam_answers.automatic_score, 0)'));
            DB::table('exam_attempts')->where('id', $record->id)->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'final_score' => $finalScore,
                'updated_at' => now(),
            ]);
        });
    }
}
