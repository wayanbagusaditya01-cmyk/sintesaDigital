<?php

namespace App\Http\Controllers\Student;

use App\Support\AssessmentFormExport;
use App\Support\PklNotification;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InternshipController
{
    public function coverLetter(Request $request): View
    {
        $student = $this->studentContext($request);
        $coverLetter = DB::table('pkl_cover_letter_requests')
            ->where('student_profile_id', $student->student_profile_id)
            ->first();

        return view('student.internships.cover-letter', compact('student', 'coverLetter'));
    }

    public function saveCoverLetter(Request $request): RedirectResponse
    {
        $student = $this->studentContext($request);
        $values = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'student_number' => ['required', 'string', 'max:50'],
            'class_name' => ['required', 'string', 'max:100'],
            'major_name' => ['required', 'string', 'max:150'],
            'company_name' => ['required', 'string', 'max:150'],
            'company_address' => ['required', 'string', 'max:5000'],
            'company_leader_name' => ['required', 'string', 'max:150'],
            'industry_mentor_name' => ['nullable', 'string', 'max:150'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'principal_name' => ['required', 'string', 'max:150'],
            'school_mentor_name' => ['required', 'string', 'max:150'],
            'letter_number' => ['required', 'string', 'max:100'],
            'letter_date' => ['required', 'date'],
            'purpose' => ['required', 'string', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:32'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'work_position' => ['nullable', 'string', 'max:150'],
            'student_count' => ['required', 'integer', 'min:1', 'max:999'],
            'additional_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $existing = DB::table('pkl_cover_letter_requests')
            ->where('student_profile_id', $student->student_profile_id)
            ->first();
        $values = [...$values, 'status' => 'submitted', 'updated_at' => now()];

        if ($existing) {
            DB::table('pkl_cover_letter_requests')->where('id', $existing->id)->update($values);
            $coverLetterId = $existing->id;
        } else {
            $coverLetterId = DB::table('pkl_cover_letter_requests')->insertGetId([
                ...$values,
                'student_profile_id' => $student->student_profile_id,
                'created_at' => now(),
            ]);
        }

        PklNotification::forCoordinators(
            $existing ? 'Pembaruan Surat Pengantar PKL' : 'Pengajuan Surat Pengantar PKL Baru',
            implode("\n", [
                'Siswa: '.$values['full_name'],
                'NIS/NISN: '.$values['student_number'],
                'Kelas/Jurusan: '.$values['class_name'].' / '.$values['major_name'],
                'Tempat PKL: '.$values['company_name'],
                'Pimpinan: '.$values['company_leader_name'],
                'Periode: '.Carbon::parse($values['starts_on'])->format('d/m/Y').' - '.Carbon::parse($values['ends_on'])->format('d/m/Y'),
                'Pembimbing industri: '.($values['industry_mentor_name'] ?: 'Belum ditentukan'),
                'Nomor surat: '.$values['letter_number'],
                'Keperluan: '.$values['purpose'],
            ]),
            route('modules.internships.home'),
            $coverLetterId,
        );

        return redirect()->route('student.pkl.cover-letter')->with('success', 'Data surat pengantar PKL berhasil disimpan.');
    }

    public function cvTemplate(): View
    {
        return view('student.internships.cv-template', ['templates' => $this->cvTemplateCatalog()]);
    }

    public function downloadCvTemplate(string $template): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $definition = collect($this->cvTemplateCatalog())->firstWhere('slug', $template);
        abort_unless($definition, 404);

        $path = resource_path('documents/cv-templates/'.$definition['filename']);
        abort_unless(is_file($path), 404, 'File template CV tidak ditemukan.');

        return response()->download($path, $definition['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    public function dashboard(Request $request): View
    {
        $studentId = $this->studentId($request);
        $placement = $this->studentPlacement($studentId);

        return view('student.internships.dashboard', [
            'placement' => $placement,
            'attendanceCount' => $placement ? DB::table('pkl_attendance_records')->where('pkl_placement_id', $placement->id)->count() : 0,
            'presentCount' => $placement ? DB::table('pkl_attendance_records')->where('pkl_placement_id', $placement->id)->where('status', 'present')->count() : 0,
            'journalCount' => $placement ? DB::table('pkl_journal_entries')->where('pkl_placement_id', $placement->id)->count() : 0,
            'pendingJournals' => $placement ? DB::table('pkl_journal_entries')->where('pkl_placement_id', $placement->id)->whereIn('status', ['submitted', 'pending'])->count() : 0,
        ]);
    }

    public function placement(Request $request): View
    {
        return view('student.internships.placement', ['placement' => $this->studentPlacement($this->studentId($request))]);
    }

    public function attendance(Request $request): View
    {
        $placement = $this->studentPlacement($this->studentId($request));
        $attendance = $placement
            ? DB::table('pkl_attendance_records')->where('pkl_placement_id', $placement->id)
                ->whereDate('attendance_date', today())->first()
            : null;
        $records = $placement
            ? DB::table('pkl_attendance_records')->where('pkl_placement_id', $placement->id)
                ->leftJoin('file_assets', 'file_assets.id', '=', 'pkl_attendance_records.photo_file_asset_id')
                ->select('pkl_attendance_records.*', 'file_assets.storage_path as leave_photo_path', 'file_assets.disk as leave_photo_disk')
                ->orderByDesc('attendance_date')->paginate(15)->withQueryString()
            : collect();

        return view('student.internships.attendance', compact('placement', 'attendance', 'records'));
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $placement = $this->activePlacement($request);
        $place = $this->placeForAttendance($placement);
        $now = now();
        $start = $this->scheduledAt($place->check_in_start, $now);
        $lastStart = $this->scheduledAt($place->check_out_start, $now);
        if ($now->lt($start) || $now->gte($lastStart)) {
            throw ValidationException::withMessages(['attendance' => 'Absensi masuk belum dibuka atau waktu masuk hari ini sudah berakhir.']);
        }
        $location = $this->validatedLocation($request, $place);
        if (DB::table('pkl_attendance_records')->where('pkl_placement_id', $placement->id)->whereDate('attendance_date', $now)->exists()) {
            throw ValidationException::withMessages(['attendance' => 'Absensi hari ini sudah tercatat.']);
        }
        $checkInEnd = $this->scheduledAt($place->check_in_end, $now);
        DB::table('pkl_attendance_records')->insert([
            'pkl_placement_id' => $placement->id,
            'attendance_date' => $now->toDateString(),
            'status' => 'present',
            'time_in' => $now->format('H:i:s'),
            'late_minutes' => $now->gt($checkInEnd) ? (int) $checkInEnd->diffInMinutes($now) : null,
            'check_in_latitude' => $location['latitude'],
            'check_in_longitude' => $location['longitude'],
            'check_in_accuracy_meters' => $location['accuracy'],
            'check_in_distance_meters' => $location['distance'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->route('student.pkl.attendance')->with('success', 'Absensi masuk berhasil dicatat.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $placement = $this->activePlacement($request);
        $place = $this->placeForAttendance($placement);
        $now = now();
        $attendance = DB::table('pkl_attendance_records')
            ->where('pkl_placement_id', $placement->id)
            ->whereDate('attendance_date', $now)
            ->first();
        abort_unless($attendance && $attendance->status === 'present' && $attendance->time_out === null, 409, 'Lakukan absen masuk terlebih dahulu atau absensi sudah selesai.');
        $location = $this->validatedLocation($request, $place);
        $checkOutStart = $this->scheduledAt($place->check_out_start, $now);
        DB::table('pkl_attendance_records')->where('id', $attendance->id)->update([
            'time_out' => $now->format('H:i:s'),
            'early_leave_minutes' => $now->lt($checkOutStart) ? (int) $now->diffInMinutes($checkOutStart) : null,
            'check_out_latitude' => $location['latitude'],
            'check_out_longitude' => $location['longitude'],
            'check_out_accuracy_meters' => $location['accuracy'],
            'check_out_distance_meters' => $location['distance'],
            'updated_at' => $now,
        ]);

        return redirect()->route('student.pkl.attendance')->with('success', 'Absensi pulang berhasil dicatat.');
    }

    public function leave(Request $request): RedirectResponse
    {
        $placement = $this->activePlacement($request);
        $periodStart = max($placement->period_starts_on, $placement->starts_on ?: $placement->period_starts_on);
        $periodEnd = min($placement->period_ends_on, $placement->ends_on ?: $placement->period_ends_on, today()->toDateString());
        $data = $request->validate([
            'attendance_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$periodStart, 'before_or_equal:'.$periodEnd],
            'notes' => ['required', 'string', 'max:1000'],
            'leave_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $date = Carbon::parse($data['attendance_date']);
        $this->assertWorkday($placement->pkl_place_id, $date);
        if (DB::table('pkl_attendance_records')->where('pkl_placement_id', $placement->id)->whereDate('attendance_date', $date)->exists()) {
            throw ValidationException::withMessages(['attendance_date' => 'Absensi untuk tanggal tersebut sudah tercatat.']);
        }
        $photoAssetId = $request->hasFile('leave_photo')
            ? $this->storeAsset($request, $request->file('leave_photo'), 'pkl/leave', 'local')
            : null;
        try {
            DB::table('pkl_attendance_records')->insert([
                'pkl_placement_id' => $placement->id,
                'attendance_date' => $date->toDateString(),
                'status' => 'leave',
                'notes' => trim($data['notes']),
                'photo_file_asset_id' => $photoAssetId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $exception) {
            if ($photoAssetId) {
                $this->deleteAssetIfUnreferenced($photoAssetId);
            }
            throw $exception;
        }

        return redirect()->route('student.pkl.attendance')->with('success', 'Izin berhasil dicatat.');
    }

    public function downloadLeaveEvidence(Request $request, int $attendance): StreamedResponse
    {
        $profileId = $this->studentId($request);
        $asset = DB::table('pkl_attendance_records')
            ->join('pkl_placements', 'pkl_placements.id', '=', 'pkl_attendance_records.pkl_placement_id')
            ->join('file_assets', 'file_assets.id', '=', 'pkl_attendance_records.photo_file_asset_id')
            ->where('pkl_attendance_records.id', $attendance)
            ->where('pkl_placements.student_profile_id', $profileId)
            ->first(['file_assets.storage_path', 'file_assets.disk', 'file_assets.original_name']);
        abort_unless($asset, 404);

        return Storage::disk($asset->disk)->download($asset->storage_path, $asset->original_name);
    }

    public function journals(Request $request): View
    {
        $placement = $this->studentPlacement($this->studentId($request));
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'revision', 'submitted', 'approved'])],
            'edit' => ['nullable', 'integer'],
        ]);
        $query = $placement
            ? DB::table('pkl_journal_entries')->where('pkl_placement_id', $placement->id)
            : DB::table('pkl_journal_entries')->whereRaw('1 = 0');
        $journals = (clone $query)
            ->when($filters['q'] ?? null, fn (Builder $builder, string $search) => $builder->where(fn (Builder $where) => $where
                ->where('title', 'like', '%'.$search.'%')->orWhere('activity', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status) => $builder->where('status', $status))
            ->orderByDesc('activity_date')->paginate(15)->withQueryString();
        $journal = isset($filters['edit']) ? (clone $query)->where('id', $filters['edit'])->firstOrFail() : null;
        abort_if($journal && ! in_array($journal->status, ['draft', 'revision'], true), 404);

        return view('student.internships.journals', compact('placement', 'journals', 'journal', 'filters'));
    }

    public function saveJournal(Request $request, ?int $journal = null): RedirectResponse
    {
        $placement = $this->activePlacement($request);
        $minDate = max($placement->period_starts_on, $placement->starts_on ?: $placement->period_starts_on);
        $maxDate = min($placement->period_ends_on, $placement->ends_on ?: $placement->period_ends_on, today()->toDateString());
        $data = $request->validate([
            'activity_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$minDate, 'before_or_equal:'.$maxDate],
            'title' => ['required', 'string', 'max:150'],
            'activity' => ['required', 'string', 'max:20000'],
            'documentation_url' => ['nullable', 'url:http,https', 'max:2048'],
            'documentation' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'action' => ['required', Rule::in(['draft', 'submit'])],
        ]);
        $record = $journal === null
            ? null
            : DB::table('pkl_journal_entries')->where('id', $journal)->where('pkl_placement_id', $placement->id)->firstOrFail();
        abort_if($record && ! in_array($record->status, ['draft', 'revision'], true), 409, 'Jurnal yang sudah dikirim tidak dapat diubah.');
        $fileAssetId = $record?->documentation_file_asset_id;
        if ($request->hasFile('documentation')) {
            $fileAssetId = $this->storeAsset($request, $request->file('documentation'));
        }
        $values = [
            'activity_date' => $data['activity_date'],
            'title' => trim($data['title']),
            'activity' => trim($data['activity']),
            'documentation_url' => $data['documentation_url'] ?? null,
            'documentation_file_asset_id' => $fileAssetId,
            'status' => $data['action'] === 'submit' ? 'submitted' : ($record?->status ?? 'draft'),
            'updated_at' => now(),
        ];
        if ($record) {
            DB::table('pkl_journal_entries')->where('id', $journal)->update($values);
        } else {
            DB::table('pkl_journal_entries')->insert([
                ...$values,
                'pkl_placement_id' => $placement->id,
                'created_at' => now(),
            ]);
        }

        return redirect()->route('student.pkl.journals')->with('success', 'Jurnal berhasil disimpan.');
    }

    public function deleteJournal(Request $request, int $journal): RedirectResponse
    {
        $placement = $this->activePlacement($request);
        $record = DB::table('pkl_journal_entries')
            ->where('id', $journal)->where('pkl_placement_id', $placement->id)->firstOrFail();
        abort_unless($record->status === 'draft', 403, 'Hanya jurnal draf yang dapat dihapus.');
        DB::table('pkl_journal_entries')->where('id', $journal)->delete();
        if ($record->documentation_file_asset_id) {
            $this->deleteAssetIfUnreferenced((int) $record->documentation_file_asset_id);
        }

        return redirect()->route('student.pkl.journals')->with('success', 'Draf jurnal berhasil dihapus.');
    }

    public function grades(Request $request): View
    {
        $placement = $this->studentPlacement($this->studentId($request));
        $assessmentExport = $placement ? AssessmentFormExport::forPlacement((int) $placement->id) : null;
        $grades = $placement
            ? DB::table('pkl_grades')
                ->leftJoin('pkl_mentors', 'pkl_mentors.id', '=', 'pkl_grades.pkl_mentor_id')
                ->leftJoin('people', 'people.id', '=', 'pkl_mentors.person_id')
                ->where('pkl_grades.pkl_placement_id', $placement->id)
                ->where('pkl_grades.status', 'published')
                ->orderBy('pkl_grades.published_at')
                ->get(['pkl_grades.score', 'pkl_grades.scores', 'pkl_grades.feedback', 'pkl_grades.published_at', 'pkl_mentors.mentor_type', 'people.first_name', 'people.middle_name', 'people.last_name'])
                ->map(function (object $grade): object {
                    $grade->scores = json_decode($grade->scores ?? '[]', true) ?: [];

                    return $grade;
                })
            : collect();

        return view('student.internships.grades', compact('placement', 'grades', 'assessmentExport'));
    }

    public function gradeForm(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $placement = $this->studentPlacement($this->studentId($request));
        abort_unless($placement, 404);
        $export = AssessmentFormExport::forPlacement((int) $placement->id);
        abort_unless($export, 404, 'Form tersedia setelah nilai lengkap dari kedua pembimbing diterbitkan.');

        return $export->download();
    }

    private function studentId(Request $request): int
    {
        $profileId = DB::table('student_profiles')
            ->where('person_id', $request->user()->person_id)
            ->where('status', 'active')
            ->value('id');
        abort_unless($profileId, 403, 'Profil siswa aktif tidak ditemukan.');

        return (int) $profileId;
    }

    private function studentContext(Request $request): object
    {
        $studentId = $this->studentId($request);

        return DB::table('student_profiles')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->leftJoin('student_enrollments', function ($join): void {
                $join->on('student_enrollments.student_profile_id', '=', 'student_profiles.id')
                    ->where('student_enrollments.status', 'active');
            })
            ->leftJoin('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->leftJoin('departments', 'departments.id', '=', 'classes.department_id')
            ->where('student_profiles.id', $studentId)
            ->first([
                'student_profiles.id as student_profile_id',
                'student_profiles.student_number',
                'student_profiles.national_student_number',
                DB::raw("TRIM(CONCAT_WS(' ', people.first_name, people.middle_name, people.last_name)) as full_name"),
                'classes.name as class_name',
                'departments.name as major_name',
                DB::raw('(SELECT principal_name FROM school_profile ORDER BY id LIMIT 1) as principal_name'),
            ]) ?: abort(403, 'Profil siswa tidak ditemukan.');
    }

    private function cvTemplateCatalog(): array
    {
        return [
            ['slug' => 'umum-ats', 'name' => 'CV PKL Umum ATS', 'description' => 'Format umum yang ringkas dan mudah dibaca sistem rekrutmen.', 'filename' => 'template-cv-umum-ats.docx', 'preview' => 'umum-ats', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'siswa-smk-praktik', 'name' => 'CV Siswa SMK Praktik', 'description' => 'Menonjolkan pendidikan, praktik, keterampilan, dan kesiapan PKL.', 'filename' => 'template-cv-siswa-smk-praktik.docx', 'preview' => 'siswa-smk-praktik', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'pplg-rpl', 'name' => 'CV PPLG atau RPL', 'description' => 'Template untuk siswa pengembang perangkat lunak dan produk digital.', 'filename' => 'template-cv-pplg-rpl.docx', 'preview' => 'pplg-rpl', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'dkv-kreatif', 'name' => 'CV DKV Kreatif', 'description' => 'Ruang yang lebih kuat untuk karya, software, dan pengalaman kreatif.', 'filename' => 'template-cv-dkv-kreatif.docx', 'preview' => 'dkv-kreatif', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'tjkt-jaringan', 'name' => 'CV TJKT Jaringan', 'description' => 'Cocok untuk profil jaringan, infrastruktur, dan dukungan teknis.', 'filename' => 'template-cv-tjkt-jaringan.docx', 'preview' => 'tjkt-jaringan', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'bisnis-digital', 'name' => 'CV Bisnis Digital', 'description' => 'Menata pengalaman pemasaran, bisnis, administrasi, dan digital.', 'filename' => 'template-cv-bisnis-digital.docx', 'preview' => 'bisnis-digital', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'multidisiplin-jurusan', 'name' => 'CV Multidisiplin Jurusan', 'description' => 'Fleksibel untuk siswa dengan kombinasi pengalaman lintas bidang.', 'filename' => 'template-cv-multidisiplin-jurusan.docx', 'preview' => 'multidisiplin-jurusan', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'berbasis-portofolio', 'name' => 'CV Berbasis Portofolio', 'description' => 'Mengutamakan proyek, karya, pencapaian, dan tautan portofolio.', 'filename' => 'template-cv-berbasis-portofolio.docx', 'preview' => 'berbasis-portofolio', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
            ['slug' => 'ringkas-1-halaman', 'name' => 'CV Ringkas 1 Halaman', 'description' => 'Format padat untuk menyampaikan profil siswa secara cepat.', 'filename' => 'template-cv-ringkas-1-halaman.docx', 'preview' => 'ringkas-1-halaman', 'source' => 'Koleksi Sintesa', 'license' => 'Internal'],
        ];
    }

    private function studentPlacement(int $studentId): ?object
    {
        return DB::table('pkl_placements')
            ->join('pkl_periods', 'pkl_periods.id', '=', 'pkl_placements.pkl_period_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->leftJoin('pkl_mentors as school_mentor', 'school_mentor.id', '=', 'pkl_placements.school_mentor_id')
            ->leftJoin('teacher_profiles', 'teacher_profiles.id', '=', 'school_mentor.teacher_profile_id')
            ->leftJoin('people as school_people', 'school_people.id', '=', 'teacher_profiles.person_id')
            ->leftJoin('pkl_mentors as industry_mentor', 'industry_mentor.id', '=', 'pkl_placements.industry_mentor_id')
            ->leftJoin('people as industry_people', 'industry_people.id', '=', 'industry_mentor.person_id')
            ->where('pkl_placements.student_profile_id', $studentId)
            ->where('pkl_placements.status', 'active')
            ->orderByDesc('pkl_placements.starts_on')
            ->first([
                'pkl_placements.*',
                'pkl_periods.name as period_name',
                'pkl_periods.starts_on as period_starts_on',
                'pkl_periods.ends_on as period_ends_on',
                'pkl_periods.status as period_status',
                'pkl_places.name as place_name',
                'pkl_places.address as place_address',
                'pkl_places.latitude',
                'pkl_places.longitude',
                'pkl_places.attendance_radius_meters',
                'pkl_places.work_days',
                'pkl_places.check_in_start',
                'pkl_places.check_in_end',
                'pkl_places.check_out_start',
                'pkl_places.check_out_end',
                'school_people.first_name as school_first_name',
                'school_people.middle_name as school_middle_name',
                'school_people.last_name as school_last_name',
                'industry_people.first_name as industry_first_name',
                'industry_people.middle_name as industry_middle_name',
                'industry_people.last_name as industry_last_name',
            ]);
    }

    private function activePlacement(Request $request): object
    {
        $placement = $this->studentPlacement($this->studentId($request));
        abort_unless($placement && $placement->period_status === 'active', 403, 'Penempatan atau periode PKL aktif tidak tersedia.');
        abort_unless((bool) DB::table('pkl_places')->where('id', $placement->pkl_place_id)->value('is_active'), 403, 'Tempat PKL tidak aktif.');
        $today = today()->toDateString();
        abort_unless($today >= $placement->period_starts_on && $today <= $placement->period_ends_on, 403, 'Di luar periode pelaksanaan PKL.');
        abort_unless((! $placement->starts_on || $today >= $placement->starts_on) && (! $placement->ends_on || $today <= $placement->ends_on), 403, 'Di luar rentang penempatan PKL.');

        return $placement;
    }

    private function placeForAttendance(object $placement): object
    {
        abort_unless($placement->latitude !== null && $placement->longitude !== null, 422, 'Lokasi tempat PKL belum diatur.');
        $this->assertWorkday($placement->pkl_place_id, now());

        return $placement;
    }

    private function assertWorkday(int $placeId, Carbon $date): void
    {
        $place = DB::table('pkl_places')->where('id', $placeId)->first();
        $days = json_decode($place->work_days ?: '[1,2,3,4,5]', true) ?: [];
        abort_unless(in_array($date->dayOfWeekIso, array_map('intval', $days), true), 422, 'Tanggal ini bukan hari kerja di tempat PKL.');
        abort_if(DB::table('pkl_place_holidays')->where('pkl_place_id', $placeId)
            ->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->exists(), 422, 'Tempat PKL sedang libur pada tanggal tersebut.');
    }

    private function scheduledAt(?string $time, Carbon $date): Carbon
    {
        return Carbon::parse($date->toDateString().' '.($time ?: '00:00:00'));
    }

    private function validatedLocation(Request $request, object $place): array
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);
        $accuracy = (int) ceil((float) $data['accuracy']);
        if ($accuracy > 100) {
            throw ValidationException::withMessages(['location' => 'Akurasi GPS harus 100 meter atau lebih baik.']);
        }
        $distance = (int) round($this->distanceMeters((float) $data['latitude'], (float) $data['longitude'], (float) $place->latitude, (float) $place->longitude));
        if ($distance > $place->attendance_radius_meters) {
            throw ValidationException::withMessages(['location' => "Anda berada {$distance} meter dari tempat PKL; batas radius {$place->attendance_radius_meters} meter."]);
        }

        return ['latitude' => $data['latitude'], 'longitude' => $data['longitude'], 'accuracy' => $accuracy, 'distance' => $distance];
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $radius = 6371000;
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLon = deg2rad($lon2 - $lon1);
        $a = sin($deltaLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLon / 2) ** 2;

        return 2 * $radius * asin(min(1, sqrt($a)));
    }

    private function storeAsset(Request $request, UploadedFile $file, string $directory = 'pkl/journals', string $disk = 'public'): int
    {
        $path = $file->store($directory, $disk);
        if (! $path) {
            throw new \RuntimeException('File dokumentasi jurnal gagal disimpan.');
        }
        try {
            return (int) DB::table('file_assets')->insertGetId([
                'original_name' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'disk' => $disk,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
    }

    private function deleteAssetIfUnreferenced(int $assetId): void
    {
        if (DB::table('pkl_journal_entries')->where('documentation_file_asset_id', $assetId)->exists()
            || DB::table('pkl_attendance_records')->where('photo_file_asset_id', $assetId)->exists()) {
            return;
        }
        $asset = DB::table('file_assets')->where('id', $assetId)->first();
        if ($asset) {
            Storage::disk($asset->disk)->delete($asset->storage_path);
            DB::table('file_assets')->where('id', $assetId)->delete();
        }
    }
}
