<?php

namespace App\Http\Controllers\StudentAffairs;

use App\Models\Academics\AcademicSchedule;
use App\Models\Academics\AcademicTeachingJournal;
use App\Models\Core\FileAsset;
use App\Models\Core\TeacherProfile;
use App\Models\StudentAffairs\StudentAssignment;
use App\Models\StudentAffairs\StudentAssignmentSubmission;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\StudentAffairs\ViolationType;
use App\Support\StudentAffairsFileStore;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class TeacherController
{
    public function dashboard(Request $request): View
    {
        $teacher = $this->teacher($request);
        $classIds = $this->classIds($teacher);
        $studentCount = DB::table('student_enrollments')->whereIn('class_id', $classIds)
            ->where('status', 'active')->whereDate('starts_on', '<=', today())
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))
            ->distinct('student_profile_id')->count('student_profile_id');
        $assignments = StudentAssignment::query()->where('teacher_profile_id', $teacher->id)->where('status', 'active')->count();
        $pendingSubmissions = StudentAssignmentSubmission::query()->whereHas('studentAssignment', fn ($q) => $q->where('teacher_profile_id', $teacher->id))
            ->whereNull('graded_at')->count();
        $reports = StudentViolation::query()->where('reported_by_user_id', $request->user()->id)->count();

        return $this->page('dashboard', compact('studentCount', 'assignments', 'pendingSubmissions', 'reports'));
    }

    public function attendance(Request $request): View
    {
        $teacher = $this->teacher($request);
        $classIds = $this->classIds($teacher);
        $records = DB::table('student_attendance_records')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_attendance_records.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('student_enrollments', function ($join): void {
                $join->on('student_enrollments.student_profile_id', '=', 'student_profiles.id')
                    ->where('student_enrollments.status', '=', 'active');
            })
            ->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->whereIn('student_enrollments.class_id', $classIds)
            ->whereDate('student_attendance_records.recorded_on', $request->query('date', today()->toDateString()))
            ->orderBy('classes.name')->orderBy('people.last_name')->orderBy('people.first_name')
            ->select([
                'people.first_name',
                'people.last_name',
                'classes.name',
                'student_attendance_records.status',
                'student_attendance_records.check_in_at',
                'student_attendance_records.check_out_at',
            ])
            ->paginate(30)->withQueryString();

        return $this->page('attendance', compact('records'));
    }

    public function journals(Request $request): View
    {
        $teacher = $this->teacher($request);

        return $this->page('journals', [
            'schedules' => AcademicSchedule::query()->where('teacher_profile_id', $teacher->id)->where('status', 'active')
                ->whereHas('academicYear', fn ($query) => $query->where('status', 'active'))
                ->with(['class', 'subject'])->orderBy('day_of_week')->orderBy('lesson_period')->get(),
            'journals' => AcademicTeachingJournal::query()->where('teacher_profile_id', $teacher->id)
                ->with(['class', 'subject', 'academicSchedule'])->orderByDesc('journal_date')->paginate(20)->withQueryString(),
        ]);
    }

    public function storeJournal(Request $request): RedirectResponse
    {
        $teacher = $this->teacher($request);
        $values = $this->journalValues($request);
        $schedule = AcademicSchedule::query()->where('teacher_profile_id', $teacher->id)
            ->where('status', 'active')->findOrFail($values['academic_schedule_id']);

        AcademicTeachingJournal::query()->create([
            'academic_schedule_id' => $schedule->id,
            'teacher_profile_id' => $teacher->id,
            'class_id' => $schedule->class_id,
            'subject_id' => $schedule->subject_id,
            'academic_year_id' => $schedule->academic_year_id,
            'semester_id' => $schedule->semester_id,
            'journal_date' => $values['journal_date'],
            'lesson_period' => $values['lesson_period'] ?? $schedule->lesson_period,
            'meeting_number' => $values['meeting_number'] ?? null,
            'competency_summary' => $values['competency_summary'] ?? null,
            'notes' => $values['notes'] ?? null,
        ]);

        return back()->with('success', 'Jurnal mengajar berhasil disimpan.');
    }

    public function updateJournal(Request $request, int $journal): RedirectResponse
    {
        $teacher = $this->teacher($request);
        $record = AcademicTeachingJournal::query()->where('teacher_profile_id', $teacher->id)->findOrFail($journal);
        $values = $request->validate([
            'journal_date' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'competency_summary' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);
        $record->update($values);

        return back()->with('success', 'Jurnal mengajar berhasil diperbarui.');
    }

    public function deleteJournal(Request $request, int $journal): RedirectResponse
    {
        $teacher = $this->teacher($request);
        AcademicTeachingJournal::query()->where('teacher_profile_id', $teacher->id)->findOrFail($journal)->delete();

        return back()->with('success', 'Jurnal mengajar berhasil dihapus.');
    }

    public function assignments(Request $request): View
    {
        $teacher = $this->teacher($request);

        return $this->page('assignments', [
            'assignments' => StudentAssignment::query()->where('teacher_profile_id', $teacher->id)
                ->with(['class', 'subject'])->withCount('studentAssignmentSubmissions')
                ->orderByDesc('deadline_at')->paginate(15)->withQueryString(),
            'classes' => $this->teachingOptions($teacher)->join('classes', 'classes.id', '=', 'teaching_assignments.class_id')
                ->select('teaching_assignments.class_id', 'classes.name')->distinct()->orderBy('classes.name')->get(),
            'subjects' => DB::table('teaching_assignments')->join('subjects', 'subjects.id', '=', 'teaching_assignments.subject_id')
                ->where('teaching_assignments.teacher_profile_id', $teacher->id)->where('teaching_assignments.status', 'active')
                ->whereDate('teaching_assignments.starts_on', '<=', today())
                ->where(fn ($q) => $q->whereNull('teaching_assignments.ends_on')->orWhereDate('teaching_assignments.ends_on', '>=', today()))
                ->select('subjects.id', 'subjects.name')->distinct()->orderBy('subjects.name')->get(),
        ]);
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $teacher = $this->teacher($request);
        $values = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'deadline_at' => ['required', 'date', 'after:now'],
            'assignment_nature' => ['required', 'in:individual,group'],
            'submission_type' => ['required', 'in:online,offline'],
            'location' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,zip', 'max:10240'],
        ]);
        $teaching = $this->teachingOptions($teacher)
            ->where('teaching_assignments.class_id', $values['class_id'])
            ->where('teaching_assignments.subject_id', $values['subject_id'])->exists();
        abort_unless($teaching, 403, 'Mata pelajaran dan kelas tersebut bukan penugasan aktif Anda.');

        $asset = null;
        try {
            DB::transaction(function () use ($request, $teacher, $values, &$asset): void {
                $asset = $request->hasFile('attachment')
                    ? StudentAffairsFileStore::store($request->file('attachment'), $request->user(), 'student-affairs/assignment-materials')
                    : null;
                StudentAssignment::query()->create([
                    'teacher_profile_id' => $teacher->id,
                    'subject_id' => $values['subject_id'],
                    'class_id' => $values['class_id'],
                    'title' => $values['title'],
                    'description' => $values['description'],
                    'deadline_at' => $values['deadline_at'],
                    'assignment_nature' => $values['assignment_nature'],
                    'submission_type' => $values['submission_type'],
                    'location' => $values['location'] ?? null,
                    'attachment_file_asset_id' => $asset?->id,
                    'status' => 'active',
                ]);
            });
        } catch (Throwable $exception) {
            if ($asset) {
                Storage::disk($asset->disk)->delete($asset->storage_path);
            }
            throw $exception;
        }

        return back()->with('success', 'Tugas berhasil diterbitkan.');
    }

    public function submissions(Request $request, int $assignment): View
    {
        $teacher = $this->teacher($request);
        $task = StudentAssignment::query()->where('teacher_profile_id', $teacher->id)->findOrFail($assignment);
        $submissions = StudentAssignmentSubmission::query()->where('student_assignment_id', $task->id)
            ->with(['studentProfile.person', 'answerFileAsset'])->orderByDesc('submitted_at')
            ->paginate(30)->withQueryString();

        return $this->page('submissions', compact('task', 'submissions'));
    }

    public function gradeSubmission(Request $request, int $submission): RedirectResponse
    {
        $teacher = $this->teacher($request);
        $values = $request->validate([
            'score' => ['required', 'numeric', 'between:0,100'],
            'feedback' => ['nullable', 'string', 'max:3000'],
        ]);
        $record = StudentAssignmentSubmission::query()
            ->whereHas('studentAssignment', fn ($q) => $q->where('teacher_profile_id', $teacher->id))
            ->findOrFail($submission);
        $record->update([
            'score' => $values['score'],
            'feedback' => $values['feedback'] ?? null,
            'graded_by_teacher_profile_id' => $teacher->id,
            'graded_at' => now(),
            'status' => 'graded',
        ]);

        return back()->with('success', 'Hasil tugas berhasil dinilai.');
    }

    public function submissionFile(Request $request, int $submission)
    {
        $teacher = $this->teacher($request);
        $record = StudentAssignmentSubmission::query()
            ->whereHas('studentAssignment', fn ($q) => $q->where('teacher_profile_id', $teacher->id))
            ->findOrFail($submission);
        $asset = FileAsset::query()->findOrFail($record->answer_file_asset_id);
        abort_unless(Storage::disk($asset->disk)->exists($asset->storage_path), 404, 'Berkas pengumpulan tidak ditemukan.');

        return Storage::disk($asset->disk)->download($asset->storage_path, $asset->original_name);
    }

    public function violations(Request $request): View
    {
        $teacher = $this->teacher($request);
        $classIds = $this->classIds($teacher);
        $students = DB::table('student_enrollments')->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->whereIn('student_enrollments.class_id', $classIds)->where('student_enrollments.status', 'active')
            ->whereDate('student_enrollments.starts_on', '<=', today())
            ->where(fn ($q) => $q->whereNull('student_enrollments.ends_on')->orWhereDate('student_enrollments.ends_on', '>=', today()))
            ->orderBy('people.last_name')->orderBy('people.first_name')
            ->get(['student_profiles.id', 'people.first_name', 'people.middle_name', 'people.last_name', 'classes.name as class_name']);

        return $this->page('violations', [
            'students' => $students,
            'types' => ViolationType::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get(),
            'violations' => StudentViolation::query()->where('reported_by_user_id', $request->user()->id)
                ->with(['studentProfile.person', 'violationType'])->latest('occurred_on')->paginate(15)->withQueryString(),
        ]);
    }

    public function storeViolation(Request $request): RedirectResponse
    {
        $teacher = $this->teacher($request);
        $values = $request->validate([
            'student_profile_id' => ['required', 'integer', 'exists:student_profiles,id'],
            'violation_type_id' => ['required', 'integer', 'exists:violation_types,id'],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);
        $classIds = $this->classIds($teacher);
        $enrollment = DB::table('student_enrollments')->where('student_profile_id', $values['student_profile_id'])
            ->whereIn('class_id', $classIds)->where('status', 'active')->whereDate('starts_on', '<=', $values['occurred_on'])
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $values['occurred_on']))->first();
        abort_unless($enrollment, 403, 'Siswa tersebut bukan anggota kelas yang Anda ajar.');
        $type = ViolationType::query()->where('is_active', true)->findOrFail($values['violation_type_id']);

        DB::transaction(function () use ($request, $values, $type, $enrollment): void {
            $pointsBefore = (int) StudentViolation::query()->where('student_profile_id', $values['student_profile_id'])->sum('points_deducted');
            StudentViolation::query()->create([
                'student_profile_id' => $values['student_profile_id'],
                'student_enrollment_id' => $enrollment->id,
                'violation_type_id' => $type->id,
                'reported_by_user_id' => $request->user()->id,
                'occurred_on' => $values['occurred_on'],
                'description' => $values['description'] ?? null,
                'follow_up' => $type->sanction,
                'handling_status' => 'processing',
                'points_before' => min(65535, $pointsBefore),
                'points_deducted' => $type->points,
                'points_after' => min(65535, $pointsBefore + $type->points),
            ]);
        });

        return back()->with('success', 'Catatan pelanggaran diteruskan ke petugas Kesiswaan.');
    }

    private function teacher(Request $request): TeacherProfile
    {
        return TeacherProfile::query()->where('person_id', $request->user()->person_id)
            ->where('employment_status', 'active')->firstOrFail();
    }

    private function teachingOptions(TeacherProfile $teacher): Builder
    {
        return DB::table('teaching_assignments')->where('teaching_assignments.teacher_profile_id', $teacher->id)
            ->where('teaching_assignments.status', 'active')->whereDate('teaching_assignments.starts_on', '<=', today())
            ->where(fn ($q) => $q->whereNull('teaching_assignments.ends_on')->orWhereDate('teaching_assignments.ends_on', '>=', today()));
    }

    private function classIds(TeacherProfile $teacher): array
    {
        $today = today()->toDateString();
        $teachingClassIds = DB::table('teaching_assignments')->where('teacher_profile_id', $teacher->id)->where('status', 'active')
            ->whereDate('starts_on', '<=', $today)->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today))
            ->pluck('class_id')->all();
        $homeroomClassIds = DB::table('homeroom_assignments')->where('teacher_profile_id', $teacher->id)->where('status', 'active')
            ->whereDate('starts_on', '<=', $today)->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today))
            ->pluck('class_id')->all();

        return array_values(array_unique(array_merge($teachingClassIds, $homeroomClassIds)));
    }

    private function journalValues(Request $request): array
    {
        return $request->validate([
            'academic_schedule_id' => ['required', 'integer', 'exists:academic_schedules,id'],
            'journal_date' => ['required', 'date', 'before_or_equal:today'],
            'lesson_period' => ['nullable', 'integer', 'min:1', 'max:20'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'competency_summary' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);
    }

    private function page(string $page, array $data = []): View
    {
        return view('student-affairs.portal.teacher', $data + ['page' => $page]);
    }
}
