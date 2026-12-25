<?php

namespace App\Http\Controllers\Modules;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Intervention\Image\Format;
use Intervention\Image\Laravel\Facades\Image;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamPagesController
{
    public function questionForm(Request $request, ?int $question = null): View
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $record = $question === null
            ? null
            : DB::table('questions')->where('id', $question)->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))->firstOrFail();
        if ($record && $this->questionIsInUse($record->id)) {
            abort(409, 'Soal tidak dapat diubah setelah digunakan dalam ujian.');
        }
        if ($record) {
            $record->question_type = match ($record->question_type) {
                'multiple_choice' => 'pilihan_ganda',
                'true_false' => 'benar_salah',
                'essay' => 'esai',
                default => $record->question_type,
            };
        }

        return view('modules.exams.exam-question-form', [
            'question' => $record,
            'answers' => $record
                ? DB::table('answer_options')->where('question_id', $record->id)->orderBy('sort_order')->get()
                : collect(),
            'subjects' => DB::table('subjects')
                ->when($teacherId, fn (Builder $query) => $query->whereIn('id', DB::table('teaching_assignments')
                    ->select('subject_id')
                    ->where('teacher_profile_id', $teacherId)
                    ->where('status', 'active')))
                ->orderBy('name')->get(['id', 'name']),
            'teachers' => DB::table('teacher_profiles')
                ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->when($teacherId, fn (Builder $query) => $query->where('teacher_profiles.id', $teacherId))
                ->orderBy('people.last_name')
                ->orderBy('people.first_name')
                ->get([
                    'teacher_profiles.id',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $teacher): object {
                    $teacher->name = $this->personName($teacher);

                    return $teacher;
                }),
            'packages' => DB::table('question_packages')
                ->join('subjects', 'subjects.id', '=', 'question_packages.subject_id')
                ->when($teacherId, fn (Builder $query) => $query->where('question_packages.teacher_profile_id', $teacherId))
                ->orderBy('question_packages.name')
                ->get(['question_packages.id', 'question_packages.teacher_profile_id', 'question_packages.subject_id', 'question_packages.name', 'subjects.name as subject_name']),
            'isTeacher' => $teacherId !== null,
        ]);
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        return $this->saveQuestion($request);
    }

    public function updateQuestion(Request $request, int $question): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $record = DB::table('questions')->where('id', $question)->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))->firstOrFail();
        abort_if($this->questionIsInUse($question), 409, 'Soal tidak dapat diubah setelah digunakan dalam ujian.');

        return $this->saveQuestion($request, $record);
    }

    private function saveQuestion(Request $request, ?object $existing = null): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        if ($teacherId !== null) {
            $request->merge(['created_by' => $teacherId]);
        }
        $data = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'created_by' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'question_package_id' => ['nullable', 'integer', 'exists:question_packages,id'],
            'question_type' => ['required', Rule::in(['pilihan_ganda', 'benar_salah', 'esai'])],
            'content' => ['required', 'string', 'max:50000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'grading_guide' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'options' => ['nullable', 'array'],
            'options.*.content' => ['nullable', 'string', 'max:10000'],
            'options.*.image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'options.*.remove_image' => ['nullable', 'boolean'],
            'correct_option' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'E'])],
        ]);
        if ($teacherId !== null && ! DB::table('teaching_assignments')
            ->where('teacher_profile_id', $teacherId)
            ->where('subject_id', $data['subject_id'])
            ->where('status', 'active')
            ->exists()) {
            throw ValidationException::withMessages([
                'subject_id' => 'Mata pelajaran tersebut bukan mata pelajaran yang Anda ampu.',
            ]);
        }
        if (! empty($data['question_package_id'])
            && ! DB::table('question_packages')
                ->where('id', $data['question_package_id'])
                ->where('subject_id', $data['subject_id'])
                ->where('teacher_profile_id', $data['created_by'])
                ->exists()) {
            throw ValidationException::withMessages([
                'question_package_id' => 'Paket soal harus dimiliki guru dan mata pelajaran yang dipilih.',
            ]);
        }
        $letters = $data['question_type'] === 'pilihan_ganda' ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B'];
        if ($data['question_type'] !== 'esai') {
            foreach ($letters as $letter) {
                if (trim((string) ($data['options'][$letter]['content'] ?? '')) === '') {
                    throw ValidationException::withMessages([
                        "options.{$letter}.content" => "Pilihan {$letter} wajib diisi.",
                    ]);
                }
            }
            if (! in_array($data['correct_option'] ?? null, $letters, true)) {
                throw ValidationException::withMessages([
                    'correct_option' => 'Pilih jawaban yang benar.',
                ]);
            }
        }
        if ($data['question_type'] === 'esai' && empty($data['grading_guide'])) {
            $data['grading_guide'] = null;
        }

        $storedPaths = [];
        $obsoletePaths = [];
        try {
            $questionId = DB::transaction(function () use ($data, $request, $existing, $letters, &$storedPaths, &$obsoletePaths): int {
                $imagePath = $existing?->image_path;
                if ($request->hasFile('image')) {
                    $imagePath = $this->storeUploadedQuestionImage($request->file('image'));
                    $storedPaths[] = $imagePath;
                    if ($existing?->image_path) {
                        $obsoletePaths[] = $existing->image_path;
                    }
                } elseif (($data['remove_image'] ?? false) && $existing?->image_path) {
                    $imagePath = null;
                    $obsoletePaths[] = $existing->image_path;
                }
                $values = [
                    'subject_id' => $data['subject_id'],
                    'created_by' => $data['created_by'],
                    'question_package_id' => $data['question_package_id'] ?? null,
                    'question_type' => $data['question_type'],
                    'content' => trim($data['content']),
                    'image_path' => $imagePath,
                    'description' => $data['description'] ?? null,
                    'grading_guide' => $data['question_type'] === 'esai' ? ($data['grading_guide'] ?? null) : null,
                    'updated_at' => now(),
                ];
                if ($existing) {
                    DB::table('questions')->where('id', $existing->id)->update($values);
                    $questionId = (int) $existing->id;
                    $oldOptions = DB::table('answer_options')
                        ->where('question_id', $questionId)
                        ->orderBy('sort_order')
                        ->get()
                        ->keyBy('sort_order');
                    DB::table('answer_options')->where('question_id', $questionId)->delete();
                } else {
                    $values['created_at'] = now();
                    $questionId = DB::table('questions')->insertGetId($values);
                    $oldOptions = collect();
                }

                $newOptionImagePaths = [];
                if ($data['question_type'] !== 'esai') {
                    foreach ($letters as $index => $letter) {
                        $optionData = $data['options'][$letter] ?? [];
                        $optionContent = $data['question_type'] === 'benar_salah'
                            ? ($letter === 'A' ? 'Benar' : 'Salah')
                            : trim($optionData['content']);
                        $oldOption = $oldOptions->get($index + 1);
                        $optionImagePath = null;
                        if ($request->hasFile("options.{$letter}.image")) {
                            $optionImagePath = $this->storeUploadedQuestionImage($request->file("options.{$letter}.image"));
                            $storedPaths[] = $optionImagePath;
                        } elseif (! ($optionData['remove_image'] ?? false) && $existing) {
                            $optionImagePath = $oldOption?->image_path;
                        }
                        if ($optionImagePath) {
                            $newOptionImagePaths[] = $optionImagePath;
                        }
                        DB::table('answer_options')->insert([
                            'question_id' => $questionId,
                            'content' => $optionContent,
                            'image_path' => $optionImagePath,
                            'is_correct' => $letter === ($data['correct_option'] ?? null),
                            'sort_order' => $index + 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
                foreach ($oldOptions as $oldOption) {
                    if ($oldOption->image_path && ! in_array($oldOption->image_path, $newOptionImagePaths, true)) {
                        $obsoletePaths[] = $oldOption->image_path;
                    }
                }

                return $questionId;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }
        Storage::disk('public')->delete($obsoletePaths);

        return $this->examRedirect($request, 'questions')
            ->with('success', $existing ? 'Soal berhasil diperbarui.' : 'Soal berhasil ditambahkan.');
    }

    public function showQuestion(int $question): View
    {
        $record = DB::table('questions')
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->join('teacher_profiles', 'teacher_profiles.id', '=', 'questions.created_by')
            ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
            ->where('questions.id', $question)
            ->first([
                'questions.*',
                'subjects.name as subject_name',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ]);
        abort_if($record === null, 404);
        $record->teacher_name = $this->personName($record);

        return view('modules.exams.exam-question-detail', [
            'question' => $record,
            'options' => DB::table('answer_options')->where('question_id', $question)->orderBy('sort_order')->get(),
            'inUse' => $this->questionIsInUse($question),
        ]);
    }

    public function deleteQuestion(Request $request, int $question): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $paths = DB::transaction(function () use ($question, $teacherId): array|false {
            $record = DB::table('questions')->where('id', $question)->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))->lockForUpdate()->firstOrFail();
            if ($this->questionIsInUse($question)) {
                return false;
            }
            $paths = DB::table('answer_options')->where('question_id', $question)->whereNotNull('image_path')->pluck('image_path')->all();
            if ($record->image_path) {
                $paths[] = $record->image_path;
            }
            DB::table('questions')->where('id', $question)->delete();

            return $paths;
        });
        if ($paths === false) {
            return $this->examRedirect($request, 'questions')
                ->with('error', 'Soal tidak dapat dihapus karena sudah digunakan dalam ujian atau memiliki riwayat pengerjaan.');
        }
        Storage::disk('public')->delete($paths);

        return $this->examRedirect($request, 'questions')->with('success', 'Soal berhasil dihapus.');
    }

    public function bulkDeleteQuestions(Request $request): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:questions,id'],
        ]);
        if ($teacherId !== null && DB::table('questions')->whereIn('id', $data['ids'])->where('created_by', $teacherId)->count() !== count($data['ids'])) {
            abort(404);
        }
        $deleted = 0;
        $failed = [];
        $paths = [];
        foreach ($data['ids'] as $questionId) {
            $deletedPaths = DB::transaction(function () use ($questionId, $teacherId): array|false {
                $question = DB::table('questions')->where('id', $questionId)->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))->lockForUpdate()->firstOrFail();
                if ($this->questionIsInUse($questionId)) {
                    return false;
                }
                $imagePaths = DB::table('answer_options')->where('question_id', $questionId)->whereNotNull('image_path')->pluck('image_path')->all();
                if ($question->image_path) {
                    $imagePaths[] = $question->image_path;
                }
                DB::table('questions')->where('id', $questionId)->delete();

                return $imagePaths;
            });
            if ($deletedPaths === false) {
                $failed[] = (string) $questionId;
            } else {
                $deleted++;
                $paths = array_merge($paths, $deletedPaths);
            }
        }
        Storage::disk('public')->delete($paths);
        $message = "{$deleted} soal berhasil dihapus.";
        if ($failed !== []) {
            $message .= ' Soal yang sudah digunakan atau memiliki riwayat tidak dihapus (ID: '.implode(', ', $failed).').';
        }

        return $this->examRedirect($request, 'questions')
            ->with($failed === [] ? 'success' : 'error', $message);
    }

    public function downloadQuestionTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Soal');
        $sheet->fromArray([
            'Tipe Soal', 'Soal', 'Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Pilihan E',
            'Jawaban Benar', 'Pedoman Penilaian', 'Gambar', 'Gambar Pilihan A', 'Gambar Pilihan B',
            'Gambar Pilihan C', 'Gambar Pilihan D', 'Gambar Pilihan E',
        ], null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:O1');
        $sheet->getStyle('A1:O1')->getFont()->setBold(true);
        foreach (['A' => 20, 'B' => 45, 'C' => 24, 'D' => 24, 'E' => 24, 'F' => 24, 'G' => 24, 'H' => 20, 'I' => 42, 'J' => 20, 'K' => 20, 'L' => 20, 'M' => 20, 'N' => 20, 'O' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $instructions = $spreadsheet->createSheet();
        $instructions->setTitle('Petunjuk');
        $instructions->fromArray([
            ['Bagian', 'Format'],
            ['Tipe Soal', 'pilihan_ganda, benar_salah (S/B, Benar-Salah), atau esai'],
            ['Pilihan Ganda', 'Isi Pilihan A-E dan Jawaban Benar dengan huruf A-E.'],
            ['Benar-Salah', 'Pilihan A adalah Benar, Pilihan B adalah Salah; Jawaban Benar diisi Benar atau Salah.'],
            ['Esai', 'Isi Pedoman Penilaian bila diperlukan; pilihan dan Jawaban Benar dikosongkan.'],
            ['Gambar', 'Sematkan gambar di kolom gambar pada baris soal yang sesuai. Format xlsx mendukung gambar tertanam.'],
        ]);
        $instructions->getStyle('A1:B1')->getFont()->setBold(true);
        $instructions->getColumnDimension('A')->setWidth(22);
        $instructions->getColumnDimension('B')->setWidth(100);

        return response()->streamDownload(function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'template-soal.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importQuestions(Request $request): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        if ($teacherId !== null) {
            $request->merge(['created_by' => $teacherId]);
        }
        $data = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'created_by' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'package_name' => ['nullable', 'string', 'max:100'],
            'import_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);
        if ($teacherId !== null && ! DB::table('teaching_assignments')
            ->where('teacher_profile_id', $teacherId)
            ->where('subject_id', $data['subject_id'])
            ->where('status', 'active')
            ->exists()) {
            throw ValidationException::withMessages([
                'subject_id' => 'Mata pelajaran tersebut bukan mata pelajaran yang Anda ampu.',
            ]);
        }
        $extension = strtolower($data['import_file']->getClientOriginalExtension());
        if ($extension === 'xlsx' && ! class_exists(\ZipArchive::class)) {
            throw ValidationException::withMessages([
                'import_file' => 'Aktifkan ekstensi PHP ZIP untuk membaca file .xlsx.',
            ]);
        }

        $rows = [];
        $rowErrors = [];
        try {
            $spreadsheet = IOFactory::load($data['import_file']->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $lastRow = $sheet->getHighestDataRow();
            if ($lastRow < 2) {
                throw ValidationException::withMessages(['import_file' => 'File harus memiliki header dan minimal satu baris soal.']);
            }
            if ($lastRow > 501) {
                throw ValidationException::withMessages(['import_file' => 'Maksimal 500 soal dapat diimpor dalam satu file.']);
            }
            $headers = [];
            $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
            for ($column = 1; $column <= $lastColumn; $column++) {
                $headerValue = $sheet->getCell(Coordinate::stringFromColumnIndex($column).'1')->getValue();
                $header = $this->normalizeImportHeader((string) $headerValue);
                if ($header !== '') {
                    if (isset($headers[$header])) {
                        throw ValidationException::withMessages([
                            'import_file' => "Header '{$headerValue}' muncul lebih dari satu kali.",
                        ]);
                    }
                    $headers[$header] = $column;
                }
            }
            foreach (['tipe_soal', 'soal'] as $requiredHeader) {
                if (! isset($headers[$requiredHeader])) {
                    throw ValidationException::withMessages([
                        'import_file' => "Kolom '{$requiredHeader}' wajib tersedia pada baris pertama.",
                    ]);
                }
            }
            $imageColumns = [
                'gambar' => $headers['gambar'] ?? null,
                'gambar_pilihan_a' => $headers['gambar_pilihan_a'] ?? null,
                'gambar_pilihan_b' => $headers['gambar_pilihan_b'] ?? null,
                'gambar_pilihan_c' => $headers['gambar_pilihan_c'] ?? null,
                'gambar_pilihan_d' => $headers['gambar_pilihan_d'] ?? null,
                'gambar_pilihan_e' => $headers['gambar_pilihan_e'] ?? null,
            ];
            $images = $this->readEmbeddedQuestionImages($sheet, $imageColumns, $extension === 'xlsx');
            for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
                $row = [];
                foreach ($headers as $header => $column) {
                    $value = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$rowNumber)->getValue();
                    $row[$header] = is_scalar($value) || $value instanceof RichText ? trim((string) $value) : '';
                }
                if (count(array_filter($row, fn ($value) => $value !== '')) === 0) {
                    continue;
                }
                $row['question_type'] = $this->normalizeImportedQuestionType($row['tipe_soal'] ?? '');
                $row['content'] = $row['soal'] ?? '';
                $rules = [
                    'question_type' => ['required', Rule::in(['pilihan_ganda', 'benar_salah', 'esai'])],
                    'content' => ['required', 'string', 'max:50000'],
                ];
                if ($row['question_type'] === 'pilihan_ganda') {
                    foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
                        $row['option_'.$letter] = $row['pilihan_'.$letter] ?? '';
                        $rules['option_'.$letter] = ['required', 'string', 'max:10000'];
                    }
                    $row['correct_option'] = strtoupper($row['jawaban_benar'] ?? '');
                    $rules['correct_option'] = ['required', Rule::in(['A', 'B', 'C', 'D', 'E'])];
                } elseif ($row['question_type'] === 'benar_salah') {
                    $correct = strtolower($row['jawaban_benar'] ?? '');
                    $row['correct_option'] = in_array($correct, ['benar', 'a'], true) ? 'A' : (in_array($correct, ['salah', 'b'], true) ? 'B' : '');
                    $rules['correct_option'] = ['required', Rule::in(['A', 'B'])];
                    $row['option_a'] = 'Benar';
                    $row['option_b'] = 'Salah';
                } else {
                    $row['grading_guide'] = $row['pedoman_penilaian'] ?? null;
                }
                $validator = Validator::make($row, $rules);
                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $message) {
                        $rowErrors[] = "Baris {$rowNumber}: {$message}";
                    }

                    continue;
                }
                $optionImages = array_filter([
                    'A' => $images[$rowNumber]['gambar_pilihan_a'] ?? null,
                    'B' => $images[$rowNumber]['gambar_pilihan_b'] ?? null,
                    'C' => $images[$rowNumber]['gambar_pilihan_c'] ?? null,
                    'D' => $images[$rowNumber]['gambar_pilihan_d'] ?? null,
                    'E' => $images[$rowNumber]['gambar_pilihan_e'] ?? null,
                ]);
                $allowedOptionImages = match ($row['question_type']) {
                    'pilihan_ganda' => ['A', 'B', 'C', 'D', 'E'],
                    'benar_salah' => ['A', 'B'],
                    default => [],
                };
                if (array_diff(array_keys($optionImages), $allowedOptionImages) !== []) {
                    $rowErrors[] = "Baris {$rowNumber}: Gambar pilihan tidak sesuai dengan jenis soal.";

                    continue;
                }
                $rows[] = [
                    'question_type' => $row['question_type'],
                    'content' => $row['content'],
                    'options' => array_filter([
                        'A' => $row['option_a'] ?? null,
                        'B' => $row['option_b'] ?? null,
                        'C' => $row['option_c'] ?? null,
                        'D' => $row['option_d'] ?? null,
                        'E' => $row['option_e'] ?? null,
                    ], fn ($value) => $value !== null),
                    'correct_option' => $row['correct_option'] ?? null,
                    'grading_guide' => $row['grading_guide'] ?? null,
                    'image' => $images[$rowNumber]['gambar'] ?? null,
                    'option_images' => $optionImages,
                ];
            }
            $spreadsheet->disconnectWorksheets();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages([
                'import_file' => 'File tidak dapat dibaca. Pastikan format dan isi file sesuai panduan.',
            ]);
        }
        if ($rowErrors !== []) {
            throw ValidationException::withMessages(['import_file' => $rowErrors]);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['import_file' => 'Tidak ada baris soal yang dapat diimpor.']);
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($data, $rows, &$storedPaths): void {
                $packageId = null;
                $packageName = trim($data['package_name'] ?? '');
                if ($packageName !== '') {
                    $normalizedName = Str::lower(preg_replace('/\s+/u', ' ', $packageName) ?? $packageName);
                    $existingPackage = DB::table('question_packages')
                        ->where('teacher_profile_id', $data['created_by'])
                        ->where('subject_id', $data['subject_id'])
                        ->where('normalized_name', $normalizedName)
                        ->first();
                    $packageId = $existingPackage?->id ?? DB::table('question_packages')->insertGetId([
                        'teacher_profile_id' => $data['created_by'],
                        'subject_id' => $data['subject_id'],
                        'name' => $packageName,
                        'normalized_name' => $normalizedName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                foreach ($rows as $row) {
                    $questionImage = $row['image'] === null ? null : $this->storeQuestionImageBytes($row['image']);
                    if ($questionImage) {
                        $storedPaths[] = $questionImage;
                    }
                    $questionId = DB::table('questions')->insertGetId([
                        'subject_id' => $data['subject_id'],
                        'created_by' => $data['created_by'],
                        'question_package_id' => $packageId,
                        'question_type' => $row['question_type'],
                        'content' => $row['content'],
                        'image_path' => $questionImage,
                        'grading_guide' => $row['grading_guide'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    foreach ($row['options'] as $letter => $content) {
                        $optionImage = $row['option_images'][$letter] ?? null;
                        $optionImagePath = $optionImage === null ? null : $this->storeQuestionImageBytes($optionImage);
                        if ($optionImagePath) {
                            $storedPaths[] = $optionImagePath;
                        }
                        DB::table('answer_options')->insert([
                            'question_id' => $questionId,
                            'content' => $content,
                            'image_path' => $optionImagePath,
                            'is_correct' => $letter === $row['correct_option'],
                            'sort_order' => ord($letter) - ord('A') + 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        return $this->examRedirect($request, 'questions')
            ->with('success', count($rows).' soal berhasil diimpor.');
    }

    private function questionIsInUse(int $questionId): bool
    {
        return DB::table('exam_question_items')->where('question_id', $questionId)->exists()
            || DB::table('exam_attempt_questions')->where('source_question_id', $questionId)->exists();
    }

    private function storeUploadedQuestionImage(UploadedFile $image): string
    {
        return $this->storeQuestionImageBytes($image->get());
    }

    private function storeQuestionImageBytes(string $contents): string
    {
        $encodedImage = Image::decode($contents)
            ->scaleDown(1600, 1600)
            ->encodeUsingFormat(Format::WEBP, quality: 80);
        $path = 'questions/'.Str::uuid().'.webp';
        if (! Storage::disk('public')->put($path, (string) $encodedImage)) {
            throw new \RuntimeException('Gambar soal gagal disimpan.');
        }

        return $path;
    }

    private function normalizeImportHeader(string $header): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))), '_');
    }

    private function normalizeImportedQuestionType(string $type): string
    {
        return match (strtolower(trim($type))) {
            'pilihan ganda', 'pilihan_ganda', 'pg' => 'pilihan_ganda',
            's/b', 'sb', 'benar/salah', 'benar-salah', 'benar salah', 'benar_salah' => 'benar_salah',
            'essay', 'esai' => 'esai',
            default => strtolower(trim($type)),
        };
    }

    private function readEmbeddedQuestionImages(Worksheet $sheet, array $imageColumns, bool $enabled): array
    {
        if (! $enabled) {
            return [];
        }
        $images = [];
        foreach ($sheet->getDrawingCollection() as $drawing) {
            [$columnName, $rowNumber] = Coordinate::coordinateFromString($drawing->getCoordinates());
            $columnIndex = Coordinate::columnIndexFromString($columnName);
            $imageColumn = array_search($columnIndex, $imageColumns, true);
            if ($imageColumn === false) {
                throw ValidationException::withMessages([
                    'import_file' => 'Gambar harus ditempatkan pada kolom gambar yang sesuai dengan template.',
                ]);
            }
            if ($drawing instanceof Drawing) {
                $contents = file_get_contents($drawing->getPath());
            } elseif ($drawing instanceof MemoryDrawing) {
                ob_start();
                call_user_func($drawing->getRenderingFunction(), $drawing->getImageResource());
                $contents = ob_get_clean();
            } else {
                continue;
            }
            if (! is_string($contents) || strlen($contents) > 5 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'import_file' => "Gambar pada baris {$rowNumber} tidak terbaca atau melebihi 5 MB.",
                ]);
            }
            if (isset($images[(int) $rowNumber][$imageColumn])) {
                throw ValidationException::withMessages([
                    'import_file' => "Lebih dari satu gambar ditemukan pada kolom {$imageColumn} baris {$rowNumber}.",
                ]);
            }
            $images[(int) $rowNumber][$imageColumn] = $contents;
        }

        return $images;
    }

    public function questionPackages(Request $request): View
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'paket' => ['nullable', 'integer', 'exists:question_packages,id'],
        ]);
        $packages = DB::table('question_packages')
            ->join('subjects', 'subjects.id', '=', 'question_packages.subject_id')
            ->join('teacher_profiles', 'teacher_profiles.id', '=', 'question_packages.teacher_profile_id')
            ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
            ->leftJoinSub(
                DB::table('questions')
                    ->select('question_package_id')
                    ->selectRaw('COUNT(*) as questions_count')
                    ->whereNotNull('question_package_id')
                    ->groupBy('question_package_id'),
                'package_questions',
                'package_questions.question_package_id',
                '=',
                'question_packages.id',
            )
            ->when($teacherId, fn (Builder $query) => $query->where('question_packages.teacher_profile_id', $teacherId))
            ->where('question_packages.name', 'like', '%'.($filters['cari'] ?? '').'%')
            ->orderBy('question_packages.name')
            ->get([
                'question_packages.id',
                'question_packages.name',
                'question_packages.subject_id',
                'question_packages.teacher_profile_id',
                'subjects.name as subject_name',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                DB::raw('COALESCE(package_questions.questions_count, 0) as questions_count'),
            ])
            ->map(function (object $package): object {
                $package->teacher_name = $this->personName($package);

                return $package;
            });
        $selectedPackage = isset($filters['paket'])
            ? $packages->firstWhere('id', $filters['paket'])
            : null;
        $packageQuestions = $selectedPackage
            ? DB::table('questions')
                ->join('teacher_profiles', 'teacher_profiles.id', '=', 'questions.created_by')
                ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->where('questions.question_package_id', $selectedPackage->id)
                ->when($teacherId, fn (Builder $query) => $query->where('questions.created_by', $teacherId))
                ->orderByDesc('questions.id')
                ->get([
                    'questions.id',
                    'questions.content',
                    'questions.question_type',
                    'questions.created_by',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $question): object {
                    $question->teacher_name = $this->personName($question);

                    return $question;
                })
            : collect();
        $availableQuestions = $selectedPackage
            ? DB::table('questions')
                ->join('teacher_profiles', 'teacher_profiles.id', '=', 'questions.created_by')
                ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->where('questions.subject_id', $selectedPackage->subject_id)
                ->when($teacherId, fn (Builder $query) => $query->where('questions.created_by', $teacherId))
                ->where(function (Builder $query) use ($selectedPackage): void {
                    $query->whereNull('questions.question_package_id')
                        ->orWhere('questions.question_package_id', '!=', $selectedPackage->id);
                })
                ->orderByDesc('questions.id')
                ->get([
                    'questions.id',
                    'questions.content',
                    'questions.question_type',
                    'questions.question_package_id',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $question): object {
                    $question->teacher_name = $this->personName($question);

                    return $question;
                })
            : collect();

        return view($teacherId ? 'teacher.exams.packages' : 'modules.exams.exam-question-packages', [
            'packages' => $packages,
            'selectedPackage' => $selectedPackage,
            'packageQuestions' => $packageQuestions,
            'availableQuestions' => $availableQuestions,
            'subjects' => DB::table('subjects')
                ->when($teacherId, fn (Builder $query) => $query->whereIn('id', DB::table('teaching_assignments')
                    ->select('subject_id')
                    ->where('teacher_profile_id', $teacherId)
                    ->where('status', 'active')))
                ->orderBy('name')->get(['id', 'name']),
            'teachers' => DB::table('teacher_profiles')
                ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->when($teacherId, fn (Builder $query) => $query->where('teacher_profiles.id', $teacherId))
                ->orderBy('people.first_name')
                ->get([
                    'teacher_profiles.id',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $teacher): object {
                    $teacher->name = $this->personName($teacher);

                    return $teacher;
                }),
            'filters' => $filters,
            'isTeacher' => $teacherId !== null,
        ]);
    }

    public function storeQuestionPackage(Request $request): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        if ($teacherId !== null) {
            $request->merge(['teacher_profile_id' => $teacherId]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'teacher_profile_id' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);
        if ($teacherId !== null && ! DB::table('teaching_assignments')
            ->where('teacher_profile_id', $teacherId)
            ->where('subject_id', $data['subject_id'])
            ->where('status', 'active')
            ->exists()) {
            throw ValidationException::withMessages(['subject_id' => 'Mata pelajaran tersebut bukan mata pelajaran yang Anda ampu.']);
        }
        $name = trim($data['name']);
        $normalizedName = Str::lower($name);
        $package = DB::table('question_packages')
            ->where('teacher_profile_id', $data['teacher_profile_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('normalized_name', $normalizedName)
            ->first();

        if (! $package) {
            $packageId = DB::table('question_packages')->insertGetId([
                'teacher_profile_id' => $data['teacher_profile_id'],
                'subject_id' => $data['subject_id'],
                'name' => $name,
                'normalized_name' => $normalizedName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $packageId = $package->id;
        }

        return $this->packageRedirect($request, $packageId)
            ->with('success', $package ? 'Paket dengan nama tersebut sudah tersedia.' : 'Paket soal berhasil dibuat.');
    }

    public function updateQuestionPackage(Request $request, int $package): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $current = DB::table('question_packages')->where('id', $package)->when($teacherId, fn (Builder $query) => $query->where('teacher_profile_id', $teacherId))->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);
        $name = trim($data['name']);
        if (DB::table('question_packages')
            ->where('teacher_profile_id', $current->teacher_profile_id)
            ->where('subject_id', $current->subject_id)
            ->where('normalized_name', Str::lower($name))
            ->where('id', '!=', $package)
            ->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama paket tersebut sudah digunakan untuk guru dan mata pelajaran ini.',
            ]);
        }
        DB::table('question_packages')->where('id', $package)->update([
            'name' => $name,
            'normalized_name' => Str::lower($name),
            'updated_at' => now(),
        ]);

        return $this->packageRedirect($request, $package)
            ->with('success', 'Nama paket soal berhasil diperbarui.');
    }

    public function attachPackageQuestions(Request $request, int $package): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $packageRecord = DB::table('question_packages')->where('id', $package)->when($teacherId, fn (Builder $query) => $query->where('teacher_profile_id', $teacherId))->firstOrFail();
        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1', 'max:500'],
            'question_ids.*' => ['required', 'integer', 'distinct', 'exists:questions,id'],
        ]);
        $matchingQuestions = DB::table('questions')
            ->where('subject_id', $packageRecord->subject_id)
            ->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))
            ->whereIn('id', $data['question_ids'])
            ->count();

        if ($matchingQuestions !== count($data['question_ids'])) {
            throw ValidationException::withMessages([
                'question_ids' => 'Pilih soal dari mata pelajaran yang sama dengan paket.',
            ]);
        }

        DB::transaction(function () use ($data, $package): void {
            DB::table('questions')->whereIn('id', $data['question_ids'])->update([
                'question_package_id' => $package,
                'updated_at' => now(),
            ]);
        });

        return $this->packageRedirect($request, $package)
            ->with('success', count($data['question_ids']).' soal berhasil ditambahkan ke paket.');
    }

    public function detachPackageQuestion(Request $request, int $package, int $question): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        DB::table('question_packages')->where('id', $package)->when($teacherId, fn (Builder $query) => $query->where('teacher_profile_id', $teacherId))->firstOrFail();
        $affected = DB::table('questions')
            ->where('id', $question)
            ->where('question_package_id', $package)
            ->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))
            ->update(['question_package_id' => null, 'updated_at' => now()]);
        abort_unless($affected === 1, 404);

        return $this->packageRedirect($request, $package)
            ->with('success', 'Soal dikeluarkan dari paket dan tetap tersimpan di Bank Soal.');
    }

    public function destroyQuestionPackage(Request $request, int $package): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        DB::transaction(function () use ($package, $teacherId): void {
            DB::table('question_packages')->where('id', $package)->when($teacherId, fn (Builder $query) => $query->where('teacher_profile_id', $teacherId))->firstOrFail();
            DB::table('questions')->where('question_package_id', $package)->update([
                'question_package_id' => null,
                'updated_at' => now(),
            ]);
            DB::table('question_packages')->where('id', $package)->delete();
        });

        return $this->packageRedirect($request)
            ->with('success', 'Paket soal dihapus. Soal tetap tersimpan di Bank Soal.');
    }

    public function bulkDeleteQuestionPackages(Request $request): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:question_packages,id'],
        ]);
        if ($teacherId !== null && DB::table('question_packages')->whereIn('id', $data['ids'])->where('teacher_profile_id', $teacherId)->count() !== count($data['ids'])) {
            abort(404);
        }
        DB::transaction(function () use ($data, $teacherId): void {
            DB::table('questions')->whereIn('question_package_id', $data['ids'])->update([
                'question_package_id' => null,
                'updated_at' => now(),
            ]);
            DB::table('question_packages')->whereIn('id', $data['ids'])->when($teacherId, fn (Builder $query) => $query->where('teacher_profile_id', $teacherId))->delete();
        });

        return $this->packageRedirect($request)
            ->with('success', count($data['ids']).' paket dihapus; seluruh soal tetap tersimpan.');
    }

    public function examCards(Request $request): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'class_ids' => ['nullable', 'array', 'max:100'],
            'class_ids.*' => ['required', 'integer', 'distinct', 'exists:classes,id'],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $currentEnrollments = $this->currentEnrollmentSubquery();
        $cards = DB::table('exam_cards')
            ->join('student_profiles', 'student_profiles.id', '=', 'exam_cards.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->leftJoinSub($currentEnrollments, 'current_enrollment', 'current_enrollment.student_profile_id', '=', 'student_profiles.id')
            ->leftJoin('classes', 'classes.id', '=', 'current_enrollment.class_id')
            ->select([
                'exam_cards.id',
                'exam_cards.access_token_encrypted',
                'student_profiles.id as student_profile_id',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'classes.id as class_id',
                'classes.name as class_name',
            ])
            ->when(
                $filters['cari'] ?? null,
                fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                    $query->where('people.first_name', 'like', '%'.$search.'%')
                        ->orWhere('people.middle_name', 'like', '%'.$search.'%')
                        ->orWhere('people.last_name', 'like', '%'.$search.'%')
                        ->orWhere('student_profiles.student_number', 'like', '%'.$search.'%');
                }),
            )
            ->when($filters['class_ids'] ?? [], fn (Builder $query, array $classIds) => $query->whereIn('classes.id', $classIds))
            ->orderBy('people.last_name')
            ->orderBy('people.first_name')
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->withQueryString()
            ->through(function (object $card): object {
                $card->student_name = $this->personName($card);
                $card->access_token = $this->decryptCardToken($card->access_token_encrypted);

                return $card;
            });
        $eligibleStudents = DB::table('student_profiles')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->leftJoinSub($currentEnrollments, 'current_enrollment', 'current_enrollment.student_profile_id', '=', 'student_profiles.id')
            ->leftJoin('classes', 'classes.id', '=', 'current_enrollment.class_id')
            ->where('student_profiles.status', 'active')
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('exam_cards')
                    ->whereColumn('exam_cards.student_profile_id', 'student_profiles.id');
            })
            ->orderBy('people.last_name')
            ->orderBy('people.first_name')
            ->get([
                'student_profiles.id',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'classes.id as class_id',
                'classes.name as class_name',
            ])
            ->map(function (object $student): object {
                $student->student_name = $this->personName($student);

                return $student;
            });

        return view('modules.exams.exam-cards', [
            'cards' => $cards,
            'eligibleStudents' => $eligibleStudents,
            'classes' => DB::table('classes')->orderBy('name')->get(['id', 'name']),
            'schedules' => DB::table('exam_schedules')
                ->whereIn('visibility_status', ['active', 'aktif', 'published'])
                ->orderBy('starts_at')
                ->get(['id', 'title', 'starts_at']),
            'filters' => $filters,
            'perPage' => (int) ($filters['per_page'] ?? 10),
        ]);
    }

    public function createExamCards(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_profile_ids' => ['required', 'array', 'min:1'],
            'student_profile_ids.*' => ['required', 'integer', 'distinct', 'exists:student_profiles,id'],
        ]);
        $tokens = DB::transaction(function () use ($data): array {
            $createdTokens = [];
            foreach ($data['student_profile_ids'] as $studentId) {
                $student = DB::table('student_profiles')->where('id', $studentId)->lockForUpdate()->first();
                if (! $student || $student->status !== 'active') {
                    throw ValidationException::withMessages([
                        'student_profile_ids' => 'Semua siswa yang dipilih harus aktif.',
                    ]);
                }
                if (DB::table('exam_cards')->where('student_profile_id', $studentId)->exists()) {
                    throw ValidationException::withMessages([
                        'student_profile_ids' => 'Salah satu siswa sudah memiliki kartu ujian.',
                    ]);
                }

                $token = $this->newUniqueCardToken();
                DB::table('exam_cards')->insert([
                    'student_profile_id' => $studentId,
                    'access_token_hash' => hash('sha256', $token),
                    'access_token_encrypted' => Crypt::encryptString($token),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $createdTokens[] = [
                    'student_profile_id' => $studentId,
                    'token' => $token,
                ];
            }

            return $createdTokens;
        });

        return redirect()->route('modules.exams.cards')
            ->with('success', count($tokens).' kartu ujian berhasil dibuat.')
            ->with('generatedCardTokens', $tokens);
    }

    public function printExamCards(Request $request): View
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:exam_cards,id'],
            'schedule_id' => ['nullable', 'integer', 'exists:exam_schedules,id'],
        ]);
        $cards = DB::transaction(function () use ($data): array {
            $selectedCards = DB::table('exam_cards')
                ->whereIn('id', $data['ids'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            if ($selectedCards->count() !== count($data['ids'])) {
                abort(404);
            }

            $preparedCards = [];
            foreach ($data['ids'] as $cardId) {
                $card = $selectedCards->get($cardId);
                $token = $this->decryptCardToken($card->access_token_encrypted);
                if ($token === null) {
                    $token = $this->newUniqueCardToken();
                    DB::table('exam_cards')->where('id', $cardId)->update([
                        'access_token_hash' => hash('sha256', $token),
                        'access_token_encrypted' => Crypt::encryptString($token),
                        'updated_at' => now(),
                    ]);
                }
                $preparedCards[$cardId] = $token;
            }

            return $preparedCards;
        });
        $cards = DB::table('exam_cards')
            ->join('student_profiles', 'student_profiles.id', '=', 'exam_cards.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->leftJoinSub($this->currentEnrollmentSubquery(), 'current_enrollment', 'current_enrollment.student_profile_id', '=', 'student_profiles.id')
            ->whereIn('exam_cards.id', $data['ids'])
            ->get([
                'exam_cards.id',
                'student_profiles.id as student_profile_id',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'current_enrollment.enrollment_id',
            ])
            ->map(function (object $card) use ($cards): object {
                $card->student_name = $this->personName($card);
                $card->token = $cards[$card->id];

                return $card;
            });
        $schedule = isset($data['schedule_id'])
            ? DB::table('exam_schedules')->where('id', $data['schedule_id'])->first()
            : null;
        $roomByStudent = $schedule
            ? DB::table('exam_room_students')
                ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_room_students.student_enrollment_id')
                ->join('exam_room_sessions', function ($join) use ($schedule): void {
                    $join->on('exam_room_sessions.id', '=', 'exam_room_students.exam_room_session_id')
                        ->where('exam_room_sessions.exam_schedule_id', '=', $schedule->id);
                })
                ->join('rooms', 'rooms.id', '=', 'exam_room_sessions.room_id')
                ->whereIn('student_enrollments.id', $cards->pluck('enrollment_id')->filter())
                ->pluck('rooms.name', 'exam_room_students.student_enrollment_id')
            : collect();

        return view('modules.exams.exam-card-print', [
            'cards' => $cards,
            'schedule' => $schedule,
            'roomByEnrollment' => $roomByStudent,
            'school' => DB::table('school_profile')->first(),
        ]);
    }

    public function destroyExamCard(int $card): RedirectResponse
    {
        DB::table('exam_cards')->where('id', $card)->firstOrFail();
        DB::table('exam_cards')->where('id', $card)->delete();

        return redirect()->route('modules.exams.cards')->with('success', 'Kartu ujian berhasil dihapus.');
    }

    public function bulkDeleteExamCards(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:exam_cards,id'],
        ]);
        DB::table('exam_cards')->whereIn('id', $data['ids'])->delete();

        return redirect()->route('modules.exams.cards')
            ->with('success', count($data['ids']).' kartu ujian berhasil dihapus.');
    }

    public function supervision(): View
    {
        $teachers = DB::table('teacher_profiles')
            ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
            ->leftJoin('users', 'users.person_id', '=', 'people.id')
            ->where('teacher_profiles.employment_status', 'active')
            ->orderBy('people.last_name')
            ->orderBy('people.first_name')
            ->get([
                'teacher_profiles.id',
                'users.email',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ])
            ->map(function (object $teacher): object {
                $teacher->name = $this->personName($teacher);
                $teacher->rooms = DB::table('teacher_room_monitoring_permissions')
                    ->join('rooms', 'rooms.id', '=', 'teacher_room_monitoring_permissions.room_id')
                    ->where('teacher_room_monitoring_permissions.teacher_profile_id', $teacher->id)
                    ->where('teacher_room_monitoring_permissions.is_active', true)
                    ->orderBy('rooms.name')
                    ->get(['rooms.id', 'rooms.name']);

                return $teacher;
            });

        return view('modules.exams.exam-supervision', [
            'teachers' => $teachers,
            'rooms' => DB::table('rooms')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateSupervision(Request $request, int $teacher): RedirectResponse
    {
        abort_unless(DB::table('teacher_profiles')->where('id', $teacher)->exists(), 404);
        $data = $request->validate([
            'room_ids' => ['sometimes', 'array', 'max:100'],
            'room_ids.*' => ['required', 'integer', 'distinct', 'exists:rooms,id'],
        ]);
        $roomIds = $data['room_ids'] ?? [];
        DB::transaction(function () use ($teacher, $roomIds, $request): void {
            DB::table('teacher_room_monitoring_permissions')
                ->where('teacher_profile_id', $teacher)
                ->whereNotIn('room_id', $roomIds ?: [0])
                ->update(['is_active' => false, 'updated_at' => now()]);
            foreach ($roomIds as $roomId) {
                DB::table('teacher_room_monitoring_permissions')->updateOrInsert(
                    ['teacher_profile_id' => $teacher, 'room_id' => $roomId],
                    [
                        'granted_by' => $request->user()->id,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        });

        return redirect()->route('modules.exams.supervision')->with('success', 'Izin pemantauan ruangan berhasil diperbarui.');
    }

    public function accessRequests(Request $request): View
    {
        $filters = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('tanggal_mulai'), ['after_or_equal:tanggal_mulai']),
            ],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $query = DB::table('exam_access_requests')
            ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_access_requests.exam_attempt_id')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people as students', 'students.id', '=', 'student_profiles.person_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->join('teacher_profiles', 'teacher_profiles.id', '=', 'exam_schedules.created_by')
            ->join('people as teachers', 'teachers.id', '=', 'teacher_profiles.person_id')
            ->orderByRaw("CASE WHEN exam_access_requests.status IN ('menunggu', 'pending') THEN 0 ELSE 1 END")
            ->orderByDesc('exam_access_requests.requested_at')
            ->select([
                'exam_access_requests.id',
                'exam_access_requests.reason',
                'exam_access_requests.status',
                'exam_access_requests.requested_at',
                'exam_attempts.id as attempt_id',
                'exam_attempts.status as attempt_status',
                'exam_schedules.title',
                'subjects.name as subject_name',
                'students.first_name as student_first_name',
                'students.middle_name as student_middle_name',
                'students.last_name as student_last_name',
                'teachers.first_name as teacher_first_name',
                'teachers.middle_name as teacher_middle_name',
                'teachers.last_name as teacher_last_name',
            ])
            ->when($filters['tanggal_mulai'] ?? null, fn (Builder $query, string $date) => $query->whereDate('exam_access_requests.requested_at', '>=', $date))
            ->when($filters['tanggal_selesai'] ?? null, fn (Builder $query, string $date) => $query->whereDate('exam_access_requests.requested_at', '<=', $date));
        $requests = $query->paginate((int) ($filters['per_page'] ?? 10))->withQueryString()->through(function (object $request): object {
            $request->student_name = $this->personName((object) [
                'first_name' => $request->student_first_name,
                'middle_name' => $request->student_middle_name,
                'last_name' => $request->student_last_name,
            ]);
            $request->teacher_name = $this->personName((object) [
                'first_name' => $request->teacher_first_name,
                'middle_name' => $request->teacher_middle_name,
                'last_name' => $request->teacher_last_name,
            ]);

            return $request;
        });

        return view('modules.exams.exam-access-requests', [
            'requests' => $requests,
            'filters' => $filters,
            'perPage' => (int) ($filters['per_page'] ?? 10),
        ]);
    }

    public function reviewAccessRequest(Request $request, int $accessRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($request, $accessRequest, $data): void {
            $access = DB::table('exam_access_requests')->where('id', $accessRequest)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($access->status, ['menunggu', 'pending'], true), 409, 'Permintaan ini sudah diputuskan.');
            $attempt = DB::table('exam_attempts')->where('id', $access->exam_attempt_id)->lockForUpdate()->firstOrFail();

            if ($data['decision'] === 'disetujui') {
                $schedule = DB::table('exam_schedules')->where('id', $attempt->exam_schedule_id)->lockForUpdate()->firstOrFail();
                abort_unless(
                    in_array($attempt->status, ['blocked', 'diblokir'], true)
                    && $attempt->submitted_at === null,
                    409,
                    'Sesi ujian ini tidak lagi dapat diaktifkan.',
                );
                abort_unless(
                    in_array($schedule->visibility_status, ['active', 'aktif', 'published'], true)
                    && in_array($schedule->execution_status, ['berlangsung', 'in_progress'], true)
                    && Carbon::parse($schedule->starts_at)->lte(now())
                    && Carbon::parse($schedule->ends_at)->gte(now()),
                    409,
                    'Jadwal ujian sudah tidak tersedia.',
                );
                DB::table('exam_attempts')->where('id', $attempt->id)->update([
                    'status' => 'in_progress',
                    'focus_violation_cycle_count' => 0,
                    'access_recovery_count' => $attempt->access_recovery_count + 1,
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

        return redirect()->route('modules.exams.access-requests')
            ->with('success', 'Keputusan permintaan akses berhasil disimpan.');
    }

    public function schedules(Request $request): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teacher_profiles,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'status' => ['nullable', Rule::in(['active', 'nonaktif', 'belum_dimulai', 'berlangsung', 'dihentikan', 'selesai'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $query = DB::table('exam_schedules')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->join('teacher_profiles', 'teacher_profiles.id', '=', 'exam_schedules.created_by')
            ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
            ->leftJoin('academic_years', 'academic_years.id', '=', 'exam_schedules.academic_year_id')
            ->select([
                'exam_schedules.*',
                'subjects.name as subject_name',
                'academic_years.name as academic_year_name',
                'people.first_name as teacher_first_name',
                'people.middle_name as teacher_middle_name',
                'people.last_name as teacher_last_name',
            ])
            ->selectSub(
                DB::table('exam_question_items')->selectRaw('COUNT(*)')
                    ->whereColumn('exam_question_items.exam_schedule_id', 'exam_schedules.id'),
                'questions_count',
            )
            ->selectSub(
                DB::table('exam_attempts')->selectRaw('COUNT(*)')
                    ->whereColumn('exam_attempts.exam_schedule_id', 'exam_schedules.id'),
                'attempts_count',
            )
            ->when($filters['cari'] ?? null, fn (Builder $query, string $search) => $query->where('exam_schedules.title', 'like', '%'.$search.'%'))
            ->when($filters['subject_id'] ?? null, fn (Builder $query, int $subjectId) => $query->where('exam_schedules.subject_id', $subjectId))
            ->when($filters['teacher_id'] ?? null, fn (Builder $query, int $teacherId) => $query->where('exam_schedules.created_by', $teacherId))
            ->when($filters['class_id'] ?? null, fn (Builder $query, int $classId) => $query->whereExists(function (Builder $query) use ($classId): void {
                $query->selectRaw('1')->from('exam_classes')
                    ->whereColumn('exam_classes.exam_schedule_id', 'exam_schedules.id')
                    ->where('exam_classes.class_id', $classId);
            }))
            ->when($filters['status'] ?? null, function (Builder $query, string $status): void {
                in_array($status, ['active', 'nonaktif'], true)
                    ? $query->where('exam_schedules.visibility_status', $status)
                    : $query->where('exam_schedules.execution_status', $status);
            })
            ->orderByDesc('exam_schedules.starts_at');
        $schedules = $query->paginate((int) ($filters['per_page'] ?? 10))->withQueryString()->through(function (object $schedule): object {
            $schedule->teacher_name = $this->personName((object) [
                'first_name' => $schedule->teacher_first_name,
                'middle_name' => $schedule->teacher_middle_name,
                'last_name' => $schedule->teacher_last_name,
            ]);
            $schedule->classes = DB::table('exam_classes')
                ->join('classes', 'classes.id', '=', 'exam_classes.class_id')
                ->where('exam_classes.exam_schedule_id', $schedule->id)
                ->orderBy('classes.name')
                ->pluck('classes.name')
                ->all();

            return $schedule;
        });

        return view('modules.exams.exam-schedules', [
            'schedules' => $schedules,
            'filters' => $filters,
            'perPage' => (int) ($filters['per_page'] ?? 10),
            'subjects' => DB::table('subjects')->orderBy('name')->get(['id', 'name']),
            'teachers' => DB::table('teacher_profiles')->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->orderBy('people.first_name')->get(['teacher_profiles.id', 'people.first_name', 'people.middle_name', 'people.last_name']),
            'classes' => DB::table('classes')->orderBy('name')->get(['id', 'name']),
            'stats' => [
                'visible' => DB::table('exam_schedules')->whereIn('visibility_status', ['active', 'aktif', 'published'])->count(),
                'ongoing' => DB::table('exam_schedules')->whereIn('execution_status', ['berlangsung', 'in_progress'])->count(),
                'hidden' => DB::table('exam_schedules')->whereIn('visibility_status', ['nonaktif', 'inactive'])->count(),
                'finished' => DB::table('exam_schedules')->where('execution_status', 'selesai')->count(),
            ],
        ]);
    }

    public function scheduleForm(Request $request, ?int $schedule = null): View
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $record = $schedule === null
            ? null
            : DB::table('exam_schedules')->where('id', $schedule)->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))->firstOrFail();
        if ($record && DB::table('exam_attempts')->where('exam_schedule_id', $record->id)->exists()) {
            abort(409, 'Jadwal tidak dapat diubah setelah siswa mulai mengerjakan.');
        }
        $teachingAssignments = DB::table('teaching_assignments')
            ->where('teacher_profile_id', $teacherId)
            ->where('status', 'active');
        $taughtClassIds = $teacherId === null ? null : (clone $teachingAssignments)->pluck('class_id')->all();
        $taughtYearIds = $teacherId === null ? null : DB::table('classes')->whereIn('id', $taughtClassIds ?: [0])->distinct()->pluck('academic_year_id')->all();

        return view('modules.exams.exam-schedule-form', [
            'schedule' => $record,
            'teachers' => DB::table('teacher_profiles')
                ->join('people', 'people.id', '=', 'teacher_profiles.person_id')
                ->where('teacher_profiles.employment_status', 'active')
                ->when($teacherId, fn (Builder $query) => $query->where('teacher_profiles.id', $teacherId))
                ->orderBy('people.first_name')
                ->get([
                    'teacher_profiles.id',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                ])
                ->map(function (object $teacher): object {
                    $teacher->name = $this->personName($teacher);

                    return $teacher;
                }),
            'subjects' => DB::table('subjects')->where('is_active', true)
                ->when($teacherId, fn (Builder $query) => $query->whereIn('id', (clone $teachingAssignments)->select('subject_id')))
                ->orderBy('name')->get(['id', 'name']),
            'years' => DB::table('academic_years')->when($teacherId, fn (Builder $query) => $query->whereIn('id', $taughtYearIds ?: [0]))->orderByDesc('starts_on')->get(['id', 'name', 'status']),
            'semesters' => DB::table('semesters')->when($teacherId, fn (Builder $query) => $query->whereIn('academic_year_id', $taughtYearIds ?: [0]))->orderByDesc('starts_on')->get(['id', 'academic_year_id', 'name']),
            'classes' => DB::table('classes')->when($teacherId, fn (Builder $query) => $query->whereIn('id', $taughtClassIds ?: [0]))->orderBy('name')->get(['id', 'academic_year_id', 'name']),
            'questionPackages' => DB::table('question_packages')
                ->join('subjects', 'subjects.id', '=', 'question_packages.subject_id')
                ->when($teacherId, fn (Builder $query) => $query->where('question_packages.teacher_profile_id', $teacherId))
                ->orderBy('question_packages.name')
                ->get(['question_packages.id', 'question_packages.subject_id', 'question_packages.name', 'subjects.name as subject_name']),
            'questions' => DB::table('questions')
                ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
                ->when($teacherId, fn (Builder $query) => $query->where('questions.created_by', $teacherId))
                ->orderByDesc('questions.id')
                ->get(['questions.id', 'questions.subject_id', 'questions.content', 'questions.question_type', 'subjects.name as subject_name']),
            'parentSchedules' => DB::table('exam_schedules')
                ->where('delivery_type', 'reguler')
                ->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))
                ->orderByDesc('starts_at')
                ->get(['id', 'title', 'subject_id']),
            'selectedClasses' => $record
                ? DB::table('exam_classes')->where('exam_schedule_id', $record->id)->pluck('class_id')->map(fn ($id) => (int) $id)->all()
                : [],
            'selectedQuestions' => $record
                ? DB::table('exam_question_items')->where('exam_schedule_id', $record->id)->orderBy('question_number')->get()->keyBy('question_id')
                : collect(),
            'candidateEnrollments' => DB::table('exam_classes')
                ->join('exam_schedules as parent_schedules', 'parent_schedules.id', '=', 'exam_classes.exam_schedule_id')
                ->join('student_enrollments', 'student_enrollments.class_id', '=', 'exam_classes.class_id')
                ->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
                ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
                ->join('people', 'people.id', '=', 'student_profiles.person_id')
                ->where('parent_schedules.delivery_type', 'reguler')
                ->when($teacherId, fn (Builder $query) => $query->where('parent_schedules.created_by', $teacherId))
                ->where('student_enrollments.status', 'active')
                ->orderBy('parent_schedules.title')
                ->orderBy('classes.name')
                ->orderBy('people.last_name')
                ->get([
                    'parent_schedules.id as parent_schedule_id',
                    'student_enrollments.id as enrollment_id',
                    'student_profiles.student_number',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                    'classes.name as class_name',
                ])
                ->map(function (object $student): object {
                    $student->student_name = $this->personName($student);

                    return $student;
                }),
            'selectedCandidates' => $record
                ? DB::table('makeup_exam_candidates')
                    ->where('makeup_exam_schedule_id', $record->id)
                    ->pluck('student_enrollment_id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [],
            'isTeacher' => $teacherId !== null,
        ]);
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        return $this->saveSchedule($request);
    }

    public function updateSchedule(Request $request, int $schedule): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $record = DB::table('exam_schedules')->where('id', $schedule)->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))->firstOrFail();
        abort_if(DB::table('exam_attempts')->where('exam_schedule_id', $schedule)->exists(), 409, 'Jadwal tidak dapat diubah setelah siswa mulai mengerjakan.');

        return $this->saveSchedule($request, $record);
    }

    private function saveSchedule(Request $request, ?object $existing = null): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        if ($teacherId !== null) {
            $request->merge(['created_by' => $teacherId]);
        }
        $base = $request->validate([
            'delivery_type' => ['required', Rule::in(['reguler', 'susulan'])],
            'makeup_of_schedule_id' => ['nullable', 'integer', 'exists:exam_schedules,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'candidate_enrollment_ids' => ['nullable', 'array', 'max:1000'],
            'candidate_enrollment_ids.*' => ['required', 'integer', 'distinct', 'exists:student_enrollments,id'],
        ]);
        if ($existing && $existing->delivery_type !== $base['delivery_type']) {
            throw ValidationException::withMessages([
                'delivery_type' => 'Jenis pelaksanaan tidak dapat diubah setelah jadwal dibuat.',
            ]);
        }
        if ($base['delivery_type'] === 'susulan') {
            return $this->saveMakeupSchedule($base, $existing, $teacherId);
        }
        if (! empty($base['makeup_of_schedule_id'])) {
            throw ValidationException::withMessages([
                'makeup_of_schedule_id' => 'Ujian reguler tidak dapat memiliki ujian induk.',
            ]);
        }

        return $this->saveRegularSchedule($request, $base, $existing);
    }

    private function saveRegularSchedule(Request $request, array $base, ?object $existing): RedirectResponse
    {
        $teacherId = $this->teacherRouteProfileId($request);
        $data = $request->validate([
            'created_by' => ['required', 'integer', 'exists:teacher_profiles,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'question_package_id' => ['nullable', 'integer', 'exists:question_packages,id'],
            'package_mode' => ['nullable', Rule::in(['seluruh', 'sebagian'])],
            'title' => ['required', 'string', 'max:150'],
            'exam_type' => ['required', Rule::in($existing && ! in_array($existing->exam_type, ['SAS', 'STS', 'Ujian Harian'], true)
                ? ['SAS', 'STS', 'Ujian Harian', $existing->exam_type]
                : ['SAS', 'STS', 'Ujian Harian'])],
            'description' => ['nullable', 'string', 'max:5000'],
            'show_scores' => ['nullable', 'boolean'],
            'class_ids' => ['required', 'array', 'min:1', 'max:100'],
            'class_ids.*' => ['required', 'integer', 'distinct', 'exists:classes,id'],
            'question_ids' => ['nullable', 'array', 'max:100'],
            'question_ids.*' => ['required', 'integer', 'distinct', 'exists:questions,id'],
            'weights' => ['nullable', 'array'],
            'weights.*' => ['required', 'numeric', 'min:1', 'max:100'],
            'late_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);
        if ($teacherId !== null && (int) $data['created_by'] !== $teacherId) {
            abort(403);
        }
        $manualQuestionIds = array_map('intval', $data['question_ids'] ?? []);
        $questionIds = $manualQuestionIds;
        $packageQuestionIds = [];
        if (! empty($data['question_package_id'])) {
            $package = DB::table('question_packages')
                ->where('id', $data['question_package_id'])
                ->where('subject_id', $data['subject_id'])
                ->when($teacherId, fn (Builder $query) => $query->where('teacher_profile_id', $teacherId))
                ->first();
            if (! $package) {
                throw ValidationException::withMessages([
                    'question_package_id' => 'Paket soal harus sesuai dengan mata pelajaran ujian.',
                ]);
            }
            $packageQuestionIds = DB::table('questions')
                ->where('question_package_id', $package->id)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            if ($packageQuestionIds === []) {
                throw ValidationException::withMessages([
                    'question_package_id' => 'Paket soal masih kosong dan belum dapat digunakan.',
                ]);
            }
            if (($data['package_mode'] ?? 'seluruh') === 'seluruh') {
                $questionIds = array_values(array_unique([...$manualQuestionIds, ...$packageQuestionIds]));
            } elseif (array_intersect($manualQuestionIds, $packageQuestionIds) === []) {
                throw ValidationException::withMessages([
                    'question_ids' => 'Pilih setidaknya satu soal dari paket yang dipilih.',
                ]);
            }
        }
        if ($questionIds === []) {
            throw ValidationException::withMessages([
                'question_ids' => 'Pilih soal dari Bank Soal atau seluruh isi paket soal.',
            ]);
        }
        if (count($questionIds) > 100) {
            throw ValidationException::withMessages([
                'question_ids' => 'Maksimal 100 soal dapat dimasukkan ke satu ujian.',
            ]);
        }
        if (DB::table('questions')->whereIn('id', $questionIds)->where('subject_id', $data['subject_id'])
            ->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))
            ->count() !== count($questionIds)) {
            throw ValidationException::withMessages([
                'question_ids' => 'Semua soal harus berasal dari mata pelajaran ujian.',
            ]);
        }
        $weights = $data['weights'] ?? [];
        $totalWeight = 0.0;
        foreach ($questionIds as $questionId) {
            if (! array_key_exists($questionId, $weights) && ! array_key_exists((string) $questionId, $weights)) {
                throw ValidationException::withMessages([
                    'weights' => 'Tentukan bobot untuk setiap soal yang dipilih.',
                ]);
            }
            $totalWeight += (float) ($weights[$questionId] ?? $weights[(string) $questionId]);
        }
        if (abs($totalWeight - 100) > 0.001) {
            throw ValidationException::withMessages([
                'weights' => $totalWeight > 100
                    ? 'Total bobot soal berlebih. Total bobot harus tepat 100.'
                    : 'Total bobot soal harus tepat 100.',
            ]);
        }
        if (DB::table('classes')->whereIn('id', $data['class_ids'])->where('academic_year_id', $data['academic_year_id'])->count() !== count($data['class_ids'])) {
            throw ValidationException::withMessages([
                'class_ids' => 'Semua kelas harus berasal dari tahun ajaran ujian.',
            ]);
        }
        if ($teacherId !== null && DB::table('teaching_assignments')
            ->where('teacher_profile_id', $teacherId)
            ->where('subject_id', $data['subject_id'])
            ->where('status', 'active')
            ->whereIn('class_id', $data['class_ids'])
            ->count() !== count($data['class_ids'])) {
            throw ValidationException::withMessages([
                'class_ids' => 'Semua kelas harus sesuai dengan penugasan mata pelajaran Anda.',
            ]);
        }
        if (! empty($data['semester_id'])
            && ! DB::table('semesters')->where('id', $data['semester_id'])->where('academic_year_id', $data['academic_year_id'])->exists()) {
            throw ValidationException::withMessages([
                'semester_id' => 'Semester harus berasal dari tahun ajaran yang dipilih.',
            ]);
        }

        $startsAt = Carbon::parse($base['starts_at']);
        $endsAt = Carbon::parse($base['ends_at']);
        $examSettings = DB::table('school_settings')
            ->whereIn('setting_key', ['exam_start_mode', 'exam_end_mode', 'exam_countdown_mode'])
            ->get(['setting_key', 'setting_value'])
            ->mapWithKeys(fn (object $setting): array => [
                $setting->setting_key => json_decode($setting->setting_value, true),
            ])
            ->all();
        $scheduleId = DB::transaction(function () use ($data, $existing, $questionIds, $weights, $startsAt, $endsAt, $examSettings): int {
            $values = [
                'created_by' => $data['created_by'],
                'subject_id' => $data['subject_id'],
                'academic_year_id' => $data['academic_year_id'],
                'semester_id' => $data['semester_id'] ?? null,
                'question_package_id' => $data['question_package_id'] ?? null,
                'makeup_of_schedule_id' => null,
                'title' => trim($data['title']),
                'exam_type' => $data['exam_type'],
                'delivery_type' => 'reguler',
                'description' => $data['description'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'duration_minutes' => max(1, (int) $startsAt->diffInMinutes($endsAt)),
                'late_tolerance_minutes' => $data['late_tolerance_minutes'] ?? 0,
                'show_scores' => $data['show_scores'] ?? false,
                'start_time_mode' => $examSettings['exam_start_mode'] ?? 'jadwal',
                'end_time_mode' => $examSettings['exam_end_mode'] ?? 'jadwal',
                'duration_calculation_mode' => $examSettings['exam_countdown_mode'] ?? 'jadwal',
                'updated_at' => now(),
            ];
            if ($existing) {
                DB::table('exam_schedules')->where('id', $existing->id)->update($values);
                $scheduleId = (int) $existing->id;
                DB::table('exam_classes')->where('exam_schedule_id', $scheduleId)->delete();
                DB::table('exam_question_items')->where('exam_schedule_id', $scheduleId)->delete();
            } else {
                $values['visibility_status'] = 'nonaktif';
                $values['execution_status'] = 'belum_dimulai';
                $values['created_at'] = now();
                $scheduleId = DB::table('exam_schedules')->insertGetId($values);
            }
            foreach ($data['class_ids'] as $classId) {
                DB::table('exam_classes')->insert([
                    'exam_schedule_id' => $scheduleId,
                    'class_id' => $classId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            foreach ($questionIds as $index => $questionId) {
                DB::table('exam_question_items')->insert([
                    'exam_schedule_id' => $scheduleId,
                    'question_id' => $questionId,
                    'question_number' => $index + 1,
                    'score_weight' => $weights[$questionId] ?? $weights[(string) $questionId],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $scheduleId;
        });

        return $this->scheduleRedirect($request)
            ->with('success', $existing ? 'Jadwal ujian berhasil diperbarui.' : 'Jadwal ujian berhasil dibuat dan masih nonaktif.');
    }

    private function saveMakeupSchedule(array $data, ?object $existing, ?int $teacherId = null): RedirectResponse
    {
        $data = validator($data, [
            'makeup_of_schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'candidate_enrollment_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'candidate_enrollment_ids.*' => ['required', 'integer', 'distinct', 'exists:student_enrollments,id'],
        ])->validate();
        $parent = DB::table('exam_schedules')->where('id', $data['makeup_of_schedule_id'])->when($teacherId, fn (Builder $query) => $query->where('created_by', $teacherId))->firstOrFail();
        if ($parent->delivery_type !== 'reguler') {
            throw ValidationException::withMessages([
                'makeup_of_schedule_id' => 'Ujian induk harus berupa ujian reguler.',
            ]);
        }
        if ($existing && (int) $existing->makeup_of_schedule_id !== (int) $parent->id) {
            throw ValidationException::withMessages([
                'makeup_of_schedule_id' => 'Ujian induk tidak dapat diganti setelah jadwal susulan dibuat.',
            ]);
        }
        $candidateIds = array_map('intval', $data['candidate_enrollment_ids']);
        $candidateCount = DB::table('exam_classes')
            ->join('student_enrollments', 'student_enrollments.class_id', '=', 'exam_classes.class_id')
            ->where('exam_classes.exam_schedule_id', $parent->id)
            ->where('student_enrollments.status', 'active')
            ->whereIn('student_enrollments.id', $candidateIds)
            ->count();
        if ($candidateCount !== count($candidateIds)) {
            throw ValidationException::withMessages([
                'candidate_enrollment_ids' => 'Semua siswa harus berasal dari kelas ujian induk dan masih aktif.',
            ]);
        }

        $scheduleId = DB::transaction(function () use ($data, $parent, $existing, $candidateIds): int {
            $startsAt = Carbon::parse($data['starts_at']);
            $endsAt = Carbon::parse($data['ends_at']);
            $values = [
                'created_by' => $parent->created_by,
                'subject_id' => $parent->subject_id,
                'academic_year_id' => $parent->academic_year_id,
                'semester_id' => $parent->semester_id,
                'question_package_id' => $parent->question_package_id,
                'makeup_of_schedule_id' => $parent->id,
                'title' => $parent->title,
                'exam_type' => $parent->exam_type,
                'delivery_type' => 'susulan',
                'description' => $parent->description,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'duration_minutes' => max(1, (int) $startsAt->diffInMinutes($endsAt)),
                'late_tolerance_minutes' => $parent->late_tolerance_minutes,
                'show_scores' => $parent->show_scores,
                'start_time_mode' => $parent->start_time_mode,
                'end_time_mode' => $parent->end_time_mode,
                'duration_calculation_mode' => $parent->duration_calculation_mode,
                'updated_at' => now(),
            ];
            if ($existing) {
                DB::table('exam_schedules')->where('id', $existing->id)->update($values);
                $scheduleId = (int) $existing->id;
                DB::table('exam_classes')->where('exam_schedule_id', $scheduleId)->delete();
                DB::table('exam_question_items')->where('exam_schedule_id', $scheduleId)->delete();
                DB::table('makeup_exam_candidates')->where('makeup_exam_schedule_id', $scheduleId)->delete();
            } else {
                $values['visibility_status'] = 'nonaktif';
                $values['execution_status'] = 'belum_dimulai';
                $values['created_at'] = now();
                $scheduleId = DB::table('exam_schedules')->insertGetId($values);
            }
            $parentClasses = DB::table('exam_classes')->where('exam_schedule_id', $parent->id)->get();
            foreach ($parentClasses as $examClass) {
                DB::table('exam_classes')->insert([
                    'exam_schedule_id' => $scheduleId,
                    'class_id' => $examClass->class_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $parentQuestions = DB::table('exam_question_items')->where('exam_schedule_id', $parent->id)->orderBy('question_number')->get();
            foreach ($parentQuestions as $item) {
                DB::table('exam_question_items')->insert([
                    'exam_schedule_id' => $scheduleId,
                    'question_id' => $item->question_id,
                    'question_number' => $item->question_number,
                    'score_weight' => $item->score_weight,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            foreach ($candidateIds as $enrollmentId) {
                DB::table('makeup_exam_candidates')->insert([
                    'parent_exam_schedule_id' => $parent->id,
                    'makeup_exam_schedule_id' => $scheduleId,
                    'student_enrollment_id' => $enrollmentId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $scheduleId;
        });

        return redirect()->route('modules.exams.schedules')
            ->with('success', $existing ? 'Jadwal ujian susulan berhasil diperbarui.' : 'Jadwal ujian susulan berhasil dibuat.');
    }

    public function updateScheduleStatus(Request $request, int $schedule): RedirectResponse
    {
        $data = $request->validate([
            'visibility_status' => ['required', Rule::in(['active', 'nonaktif'])],
        ]);
        $changed = DB::transaction(function () use ($schedule, $data): bool {
            $scheduleRecord = DB::table('exam_schedules')->where('id', $schedule)->lockForUpdate()->firstOrFail();
            if ($scheduleRecord->execution_status !== 'belum_dimulai'
                || DB::table('exam_attempts')->where('exam_schedule_id', $schedule)->exists()) {
                return false;
            }
            DB::table('exam_schedules')->where('id', $schedule)->update([
                'visibility_status' => $data['visibility_status'],
                'updated_at' => now(),
            ]);

            return true;
        });
        if (! $changed) {
            return redirect()->route('modules.exams.schedules')
                ->with('error', 'Status tidak dapat diubah karena ujian sudah dimulai atau memiliki sesi siswa.');
        }

        return redirect()->route('modules.exams.schedules')->with('success', 'Status jadwal ujian berhasil diperbarui.');
    }

    public function bulkScheduleAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['aktifkan', 'nonaktifkan', 'hapus'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:exam_schedules,id'],
        ]);
        $processed = 0;
        $failed = [];
        foreach ($data['ids'] as $id) {
            $success = DB::transaction(function () use ($id, $data): bool {
                $schedule = DB::table('exam_schedules')->where('id', $id)->lockForUpdate()->first();
                if (! $schedule || $schedule->execution_status !== 'belum_dimulai'
                    || DB::table('exam_attempts')->where('exam_schedule_id', $id)->exists()) {
                    return false;
                }
                if ($data['action'] === 'hapus') {
                    DB::table('exam_schedules')->where('id', $id)->delete();
                } else {
                    DB::table('exam_schedules')->where('id', $id)->update([
                        'visibility_status' => $data['action'] === 'aktifkan' ? 'active' : 'nonaktif',
                        'updated_at' => now(),
                    ]);
                }

                return true;
            });
            $success ? $processed++ : $failed[] = (string) $id;
        }

        $message = "{$processed} jadwal diproses.";
        if ($failed !== []) {
            $message .= ' Jadwal berikut dilindungi karena sudah berjalan atau memiliki sesi: '.implode(', ', $failed).'.';
        }

        return redirect()->route('modules.exams.schedules')
            ->with($failed === [] ? 'success' : 'error', $message);
    }

    public function deleteSchedule(int $schedule): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($schedule): bool {
            $record = DB::table('exam_schedules')->where('id', $schedule)->lockForUpdate()->firstOrFail();
            if ($record->execution_status !== 'belum_dimulai'
                || DB::table('exam_attempts')->where('exam_schedule_id', $schedule)->exists()) {
                return false;
            }
            DB::table('exam_schedules')->where('id', $schedule)->delete();

            return true;
        });
        if (! $deleted) {
            return redirect()->route('modules.exams.schedules')
                ->with('error', 'Jadwal yang sudah berjalan atau memiliki sesi siswa tidak dapat dihapus.');
        }

        return redirect()->route('modules.exams.schedules')->with('success', 'Jadwal ujian berhasil dihapus.');
    }

    public function roomPlacement(Request $request): View
    {
        $filters = $request->validate([
            'exam_schedule_id' => ['nullable', 'integer', 'exists:exam_schedules,id'],
        ]);
        $schedule = isset($filters['exam_schedule_id'])
            ? DB::table('exam_schedules')->where('id', $filters['exam_schedule_id'])->first()
            : null;
        $students = collect();
        $assignments = collect();
        $sessions = collect();
        if ($schedule) {
            $studentsQuery = DB::table('student_enrollments')
                ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
                ->join('people', 'people.id', '=', 'student_profiles.person_id')
                ->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
                ->where('student_enrollments.status', 'active')
                ->orderBy('classes.name')
                ->orderBy('people.last_name');
            if ($schedule->delivery_type === 'susulan') {
                $studentsQuery->join('makeup_exam_candidates', function ($join) use ($schedule): void {
                    $join->on('makeup_exam_candidates.student_enrollment_id', '=', 'student_enrollments.id')
                        ->where('makeup_exam_candidates.makeup_exam_schedule_id', '=', $schedule->id);
                });
            } else {
                $studentsQuery->join('exam_classes', function ($join) use ($schedule): void {
                    $join->on('exam_classes.class_id', '=', 'classes.id')
                        ->where('exam_classes.exam_schedule_id', '=', $schedule->id);
                });
            }
            $students = $studentsQuery
                ->orderBy('people.first_name')
                ->get([
                    'student_enrollments.id as enrollment_id',
                    'student_profiles.student_number',
                    'people.first_name',
                    'people.middle_name',
                    'people.last_name',
                    'classes.name as class_name',
                ])
                ->map(function (object $student): object {
                    $student->student_name = $this->personName($student);

                    return $student;
                });
            $sessions = DB::table('exam_room_sessions')
                ->join('rooms', 'rooms.id', '=', 'exam_room_sessions.room_id')
                ->where('exam_room_sessions.exam_schedule_id', $schedule->id)
                ->orderBy('rooms.name')
                ->get([
                    'exam_room_sessions.id',
                    'exam_room_sessions.room_id',
                    'exam_room_sessions.status',
                    'rooms.name as room_name',
                    'rooms.capacity',
                ]);
            $assignments = DB::table('exam_room_students')
                ->where('exam_schedule_id', $schedule->id)
                ->pluck('exam_room_session_id', 'student_enrollment_id');
        }

        return view('modules.exams.exam-room-placement', [
            'schedules' => DB::table('exam_schedules')->orderByDesc('starts_at')->get(['id', 'title', 'starts_at']),
            'schedule' => $schedule,
            'students' => $students,
            'sessions' => $sessions,
            'assignments' => $assignments,
            'rooms' => DB::table('rooms')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'capacity']),
            'locked' => $schedule
                ? DB::table('exam_attempts')->where('exam_schedule_id', $schedule->id)->exists()
                : false,
        ]);
    }

    public function saveRoomPlacement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'exam_schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'room_ids' => ['nullable', 'array', 'max:100'],
            'room_ids.*' => ['required', 'integer', 'distinct', 'exists:rooms,id'],
            'assignments' => ['nullable', 'array', 'max:1000'],
            'assignments.*' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);
        $scheduleId = (int) $data['exam_schedule_id'];
        DB::transaction(function () use ($data, $scheduleId): void {
            $schedule = DB::table('exam_schedules')->where('id', $scheduleId)->lockForUpdate()->firstOrFail();
            if (DB::table('exam_attempts')->where('exam_schedule_id', $scheduleId)->exists()) {
                throw ValidationException::withMessages([
                    'exam_schedule_id' => 'Penempatan tidak dapat diubah setelah siswa mulai mengerjakan.',
                ]);
            }
            $roomIds = array_map('intval', $data['room_ids'] ?? []);
            $assignments = $data['assignments'] ?? [];
            $activeRoomCount = DB::table('rooms')->where('is_active', true)->whereIn('id', $roomIds)->count();
            if ($activeRoomCount !== count($roomIds)) {
                throw ValidationException::withMessages([
                    'room_ids' => 'Semua ruangan yang dipilih harus aktif.',
                ]);
            }
            $enrollmentIds = array_map('intval', array_keys($assignments));
            $validEnrollments = DB::table('student_enrollments')
                ->where('student_enrollments.status', 'active')
                ->whereIn('student_enrollments.id', $enrollmentIds);
            if ($schedule->delivery_type === 'susulan') {
                $validEnrollments->join('makeup_exam_candidates', function ($join) use ($scheduleId): void {
                    $join->on('makeup_exam_candidates.student_enrollment_id', '=', 'student_enrollments.id')
                        ->where('makeup_exam_candidates.makeup_exam_schedule_id', '=', $scheduleId);
                });
            } else {
                $validEnrollments
                    ->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
                    ->join('exam_classes', function ($join) use ($scheduleId): void {
                        $join->on('exam_classes.class_id', '=', 'classes.id')
                            ->where('exam_classes.exam_schedule_id', '=', $scheduleId);
                    });
            }
            $validEnrollmentCount = $validEnrollments->count('student_enrollments.id');
            if ($validEnrollmentCount !== count($enrollmentIds)) {
                throw ValidationException::withMessages([
                    'assignments' => 'Daftar siswa memuat peserta yang tidak terdaftar pada ujian ini.',
                ]);
            }
            $assignmentCounts = [];
            foreach ($assignments as $enrollmentId => $roomId) {
                if ($roomId === null || $roomId === '') {
                    continue;
                }
                $roomId = (int) $roomId;
                if (! in_array($roomId, $roomIds, true)) {
                    throw ValidationException::withMessages([
                        'assignments' => 'Pilih ruangan yang juga dicentang dalam daftar ruangan ujian.',
                    ]);
                }
                $assignmentCounts[$roomId] = ($assignmentCounts[$roomId] ?? 0) + 1;
            }
            $rooms = DB::table('rooms')->whereIn('id', $roomIds)->get(['id', 'capacity'])->keyBy('id');
            foreach ($assignmentCounts as $roomId => $count) {
                $capacity = $rooms->get($roomId)?->capacity;
                if ($capacity !== null && $count > $capacity) {
                    throw ValidationException::withMessages([
                        'assignments' => 'Jumlah peserta melebihi kapasitas ruangan yang dipilih.',
                    ]);
                }
            }

            DB::table('exam_room_sessions')
                ->where('exam_schedule_id', $scheduleId)
                ->whereIn('status', ['terbuka', 'open'])
                ->update(['status' => 'tertutup', 'closed_at' => now(), 'updated_at' => now()]);
            DB::table('exam_room_students')->where('exam_schedule_id', $scheduleId)->delete();
            $removedSessions = DB::table('exam_room_sessions')
                ->where('exam_schedule_id', $scheduleId)
                ->whereNotIn('room_id', $roomIds ?: [0])
                ->pluck('id');
            if ($removedSessions->isNotEmpty()
                && DB::table('exam_proctors')->whereIn('exam_room_session_id', $removedSessions)->exists()) {
                throw ValidationException::withMessages([
                    'room_ids' => 'Ruangan yang tidak dipilih masih memiliki pengawas. Lepas penugasan pengawas sebelum menghapusnya.',
                ]);
            }
            DB::table('exam_room_sessions')->whereIn('id', $removedSessions)->delete();
            $sessions = [];
            foreach ($roomIds as $roomId) {
                DB::table('exam_room_sessions')->updateOrInsert(
                    ['exam_schedule_id' => $scheduleId, 'room_id' => $roomId],
                    ['status' => 'tertutup', 'opened_by' => null, 'opened_at' => null, 'closed_at' => null, 'updated_at' => now(), 'created_at' => now()],
                );
                $sessions[$roomId] = DB::table('exam_room_sessions')
                    ->where('exam_schedule_id', $scheduleId)
                    ->where('room_id', $roomId)
                    ->value('id');
            }
            foreach ($assignments as $enrollmentId => $roomId) {
                if ($roomId === null || $roomId === '') {
                    continue;
                }
                DB::table('exam_room_students')->insert([
                    'exam_schedule_id' => $scheduleId,
                    'exam_room_session_id' => $sessions[(int) $roomId],
                    'student_enrollment_id' => $enrollmentId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('modules.exams.rooms', ['exam_schedule_id' => $scheduleId])
            ->with('success', 'Penempatan peserta ujian berhasil disimpan.');
    }

    public function recap(Request $request): View
    {
        $filters = $request->validate([
            'exam_schedule_id' => ['nullable', 'integer', 'exists:exam_schedules,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'belum_dinilai' => ['nullable', 'boolean'],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $attemptQuery = $this->recapQuery($filters);
        $scheduleId = isset($filters['exam_schedule_id']) ? (int) $filters['exam_schedule_id'] : null;
        $reportClasses = $scheduleId
            ? DB::table('exam_classes')
                ->join('classes', 'classes.id', '=', 'exam_classes.class_id')
                ->where('exam_classes.exam_schedule_id', $scheduleId)
                ->orderBy('classes.name')
                ->get(['classes.id', 'classes.name'])
            : collect();
        $reportClassIndex = $reportClasses->search(
            fn (object $class): bool => isset($filters['class_id']) && (int) $class->id === (int) $filters['class_id'],
        );
        if ($reportClassIndex === false && $reportClasses->isNotEmpty()) {
            $reportClassIndex = 0;
        }
        $reportClass = $reportClassIndex === false ? null : $reportClasses->get($reportClassIndex);

        return view('modules.exams.exam-recap', [
            'schedules' => DB::table('exam_schedules')->orderByDesc('starts_at')->get(['id', 'title']),
            'classes' => $scheduleId
                ? $reportClasses
                : DB::table('classes')->orderBy('name')->get(['id', 'name']),
            'attempts' => $attemptQuery->paginate((int) ($filters['per_page'] ?? 25))
                ->withQueryString()
                ->through(function (object $attempt): object {
                    $attempt->student_name = $this->personName($attempt);

                    return $attempt;
                }),
            'filters' => $filters,
            'selectedScheduleId' => $filters['exam_schedule_id'] ?? null,
            'reportSchedule' => $scheduleId ? DB::table('exam_schedules')->where('id', $scheduleId)->first() : null,
            'perPage' => (int) ($filters['per_page'] ?? 25),
            'reportClasses' => $reportClasses,
            'reportClass' => $reportClass,
            'reportStudents' => $scheduleId && $reportClass
                ? $this->recapParticipants($scheduleId, (int) $reportClass->id)
                : collect(),
            'reportClassPosition' => $reportClassIndex === false ? null : $reportClassIndex + 1,
            'previousReportClassId' => $reportClassIndex !== false && $reportClassIndex > 0
                ? $reportClasses->get($reportClassIndex - 1)->id
                : null,
            'nextReportClassId' => $reportClassIndex !== false && $reportClassIndex < $reportClasses->count() - 1
                ? $reportClasses->get($reportClassIndex + 1)->id
                : null,
        ]);
    }

    private function recapParticipants(int $scheduleId, ?int $classId = null): Collection
    {
        $schedule = DB::table('exam_schedules')->where('id', $scheduleId)->firstOrFail();
        $latestAttempts = DB::table('exam_attempts')
            ->where('exam_schedule_id', $scheduleId)
            ->selectRaw('MAX(id) as id, student_enrollment_id')
            ->groupBy('student_enrollment_id');
        $participants = DB::table('student_enrollments')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->leftJoinSub($latestAttempts, 'latest_attempt', 'latest_attempt.student_enrollment_id', '=', 'student_enrollments.id')
            ->leftJoin('exam_attempts', 'exam_attempts.id', '=', 'latest_attempt.id')
            ->where('student_enrollments.status', 'active')
            ->when($classId !== null, fn (Builder $query) => $query->where('classes.id', $classId))
            ->when($schedule->delivery_type === 'susulan', function (Builder $query) use ($scheduleId): void {
                $query->join('makeup_exam_candidates', function ($join) use ($scheduleId): void {
                    $join->on('makeup_exam_candidates.student_enrollment_id', '=', 'student_enrollments.id')
                        ->where('makeup_exam_candidates.makeup_exam_schedule_id', '=', $scheduleId);
                });
            }, function (Builder $query) use ($scheduleId): void {
                $query->join('exam_classes', function ($join) use ($scheduleId): void {
                    $join->on('exam_classes.class_id', '=', 'student_enrollments.class_id')
                        ->where('exam_classes.exam_schedule_id', '=', $scheduleId);
                });
            })
            ->orderBy('classes.name')
            ->orderBy('people.last_name')
            ->orderBy('people.first_name')
            ->get([
                'student_enrollments.id as enrollment_id',
                'classes.id as class_id',
                'classes.name as class_name',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'exam_attempts.id as attempt_id',
                'exam_attempts.status as attempt_status',
                'exam_attempts.started_at',
                'exam_attempts.submitted_at',
                'exam_attempts.final_score',
            ]);

        return $participants->map(function (object $participant): object {
            $participant->student_name = $this->personName($participant);
            $dateStarted = $participant->started_at
                ? Carbon::parse($participant->started_at)->format('d-m-Y')
                : null;
            $dateSubmitted = $participant->submitted_at
                ? Carbon::parse($participant->submitted_at)->format('d-m-Y')
                : null;
            $participant->remark = match ($participant->attempt_status) {
                null => 'Belum mengerjakan',
                'in_progress' => $dateStarted ? 'Sedang mengerjakan sejak '.$dateStarted : 'Sedang mengerjakan',
                'blocked' => $dateStarted ? 'Diblokir setelah mulai pada '.$dateStarted : 'Diblokir',
                'submitted' => $dateSubmitted ? 'Mengikuti ujian pada tanggal '.$dateSubmitted : 'Selesai',
                default => ucfirst(str_replace('_', ' ', $participant->attempt_status)),
            };

            return $participant;
        });
    }

    public function recapDetail(int $attempt): View
    {
        $attemptRecord = DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('exam_attempts.id', $attempt)
            ->first([
                'exam_attempts.*',
                'exam_schedules.title',
                'subjects.name as subject_name',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ]);
        abort_if($attemptRecord === null, 404);
        $attemptRecord->student_name = $this->personName($attemptRecord);
        $answers = DB::table('exam_attempt_questions')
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
                'selected_option.id as selected_option_id',
                'selected_option.content_snapshot as selected_option_content',
            ])
            ->map(function (object $question): object {
                $question->options = DB::table('exam_attempt_options')
                    ->where('exam_attempt_question_id', $question->id)
                    ->orderBy('sort_order')
                    ->get(['id', 'content_snapshot', 'is_correct_snapshot']);

                return $question;
            });

        return view('modules.exams.exam-recap-detail', [
            'attempt' => $attemptRecord,
            'answers' => $answers,
        ]);
    }

    public function gradeEssayAnswer(Request $request, int $question): RedirectResponse
    {
        $data = $request->validate([
            'manual_score' => ['required', 'numeric', 'min:0'],
            'teacher_feedback' => ['nullable', 'string', 'max:3000'],
        ]);
        $attemptId = DB::transaction(function () use ($request, $question, $data): int {
            $record = DB::table('exam_attempt_questions')
                ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_attempt_questions.exam_attempt_id')
                ->where('exam_attempt_questions.id', $question)
                ->lockForUpdate()
                ->first([
                    'exam_attempt_questions.exam_attempt_id',
                    'exam_attempt_questions.question_type_snapshot',
                    'exam_attempt_questions.score_weight',
                    'exam_attempts.submitted_at',
                ]);
            abort_if($record === null, 404);
            abort_unless(in_array($record->question_type_snapshot, ['essay', 'esai', 'uraian'], true), 422, 'Hanya jawaban esai yang dapat dinilai manual.');
            abort_unless($record->submitted_at !== null, 409, 'Siswa belum menyelesaikan ujian.');
            if ((float) $data['manual_score'] > (float) $record->score_weight) {
                throw ValidationException::withMessages([
                    'manual_score' => 'Nilai manual tidak boleh melebihi bobot soal.',
                ]);
            }

            DB::table('exam_answers')->updateOrInsert(
                ['exam_attempt_question_id' => $question],
                [
                    'manual_score' => $data['manual_score'],
                    'teacher_feedback' => $data['teacher_feedback'] ?? null,
                    'graded_by' => $request->user()->id,
                    'graded_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ],
            );
            $pendingEssays = DB::table('exam_attempt_questions')
                ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
                ->where('exam_attempt_questions.exam_attempt_id', $record->exam_attempt_id)
                ->whereIn('exam_attempt_questions.question_type_snapshot', ['essay', 'esai', 'uraian'])
                ->whereNull('exam_answers.manual_score')
                ->exists();
            if (! $pendingEssays) {
                $totalScore = DB::table('exam_attempt_questions')
                    ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
                    ->where('exam_attempt_questions.exam_attempt_id', $record->exam_attempt_id)
                    ->sum(DB::raw('COALESCE(exam_answers.manual_score, exam_answers.automatic_score, 0)'));
                DB::table('exam_attempts')->where('id', $record->exam_attempt_id)->update([
                    'final_score' => $totalScore,
                    'updated_at' => now(),
                ]);
            }

            return (int) $record->exam_attempt_id;
        });

        return redirect()->route('modules.exams.recap.detail', $attemptId)
            ->with('success', 'Nilai dan umpan balik jawaban berhasil disimpan.');
    }

    public function recapPrint(Request $request): View
    {
        $filters = $request->validate([
            'exam_schedule_id' => ['nullable', 'integer', 'exists:exam_schedules,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'belum_dinilai' => ['nullable', 'boolean'],
        ]);
        $scheduleId = isset($filters['exam_schedule_id']) ? (int) $filters['exam_schedule_id'] : null;
        $attempts = $this->recapQuery($filters)->get()->map(function (object $attempt): object {
            $attempt->student_name = $this->personName($attempt);

            return $attempt;
        });
        $reportParticipants = $scheduleId ? $this->recapParticipants($scheduleId) : collect();
        $reportGroups = $scheduleId
            ? DB::table('exam_classes')
                ->join('classes', 'classes.id', '=', 'exam_classes.class_id')
                ->where('exam_classes.exam_schedule_id', $scheduleId)
                ->orderBy('classes.name')
                ->get(['classes.id', 'classes.name'])
                ->map(fn (object $class): object => (object) [
                    'name' => $class->name,
                    'participants' => $reportParticipants->where('class_id', $class->id)->values(),
                ])
            : collect();

        return view('modules.exams.exam-recap-print', [
            'attempts' => $attempts,
            'reportGroups' => $reportGroups,
            'filters' => $filters,
            'schedule' => isset($filters['exam_schedule_id'])
                ? DB::table('exam_schedules')->where('id', $filters['exam_schedule_id'])->first()
                : null,
            'class' => isset($filters['class_id'])
                ? DB::table('classes')->where('id', $filters['class_id'])->first()
                : null,
        ]);
    }

    public function recapExport(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'exam_schedule_id' => ['nullable', 'integer', 'exists:exam_schedules,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'belum_dinilai' => ['nullable', 'boolean'],
        ]);
        $attempts = $this->recapQuery($filters)->get();
        $reportParticipants = isset($filters['exam_schedule_id'])
            ? $this->recapParticipants((int) $filters['exam_schedule_id'])
            : collect();
        $hasReport = isset($filters['exam_schedule_id']);

        return response()->streamDownload(function () use ($attempts, $reportParticipants, $hasReport): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            if ($hasReport) {
                $sheet->setTitle('Rekapitulasi Kelas');
                $sheet->fromArray([['No', 'Nama Siswa', 'NIS', 'Kelas', 'Nilai', 'Keterangan']]);
                foreach ($reportParticipants as $index => $participant) {
                    $sheet->fromArray([[
                        $index + 1,
                        $participant->student_name,
                        $participant->student_number,
                        $participant->class_name,
                        $participant->final_score,
                        $participant->remark,
                    ]], null, 'A'.($index + 2));
                }
                $detailSheet = $spreadsheet->createSheet();
                $detailSheet->setTitle('Rincian Pengerjaan');
                $detailSheet->fromArray([['Nama Siswa', 'NIS', 'Ujian', 'Mata Pelajaran', 'Waktu Mulai', 'Waktu Selesai', 'Status', 'Nilai']]);
                $sheet = $detailSheet;
            } else {
                $sheet->fromArray([
                    ['Nama Siswa', 'NIS', 'Ujian', 'Mata Pelajaran', 'Waktu Mulai', 'Waktu Selesai', 'Status', 'Nilai'],
                ]);
            }
            foreach ($attempts as $index => $attempt) {
                $sheet->fromArray([[
                    $this->personName($attempt),
                    $attempt->student_number,
                    $attempt->title,
                    $attempt->subject_name,
                    $attempt->started_at,
                    $attempt->submitted_at,
                    $attempt->status,
                    $attempt->final_score,
                ]], null, 'A'.($index + 2));
            }
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'rekap-ujian.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function recapQuery(array $filters): Builder
    {
        return DB::table('exam_attempts')
            ->join('exam_schedules', 'exam_schedules.id', '=', 'exam_attempts.exam_schedule_id')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'exam_attempts.student_enrollment_id')
            ->join('student_profiles', 'student_profiles.id', '=', 'student_enrollments.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->select([
                'exam_attempts.id',
                'exam_attempts.status',
                'exam_attempts.started_at',
                'exam_attempts.submitted_at',
                'exam_attempts.final_score',
                'exam_schedules.title',
                'subjects.name as subject_name',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
            ])
            ->when(
                isset($filters['exam_schedule_id']),
                fn (Builder $query) => $query->where('exam_schedules.id', $filters['exam_schedule_id']),
            )
            ->when(
                isset($filters['class_id']),
                fn (Builder $query) => $query->where('student_enrollments.class_id', $filters['class_id']),
            )
            ->when(
                ! empty($filters['belum_dinilai']),
                fn (Builder $query) => $query->whereExists(function (Builder $subquery): void {
                    $subquery->selectRaw('1')
                        ->from('exam_attempt_questions')
                        ->leftJoin('exam_answers', 'exam_answers.exam_attempt_question_id', '=', 'exam_attempt_questions.id')
                        ->whereColumn('exam_attempt_questions.exam_attempt_id', 'exam_attempts.id')
                        ->whereIn('exam_attempt_questions.question_type_snapshot', ['essay', 'esai', 'uraian'])
                        ->whereNull('exam_answers.manual_score');
                }),
            )
            ->orderByDesc('exam_attempts.updated_at')
            ->orderByDesc('exam_attempts.id');
    }

    private function currentEnrollmentSubquery(): Builder
    {
        $latestEnrollment = DB::table('student_enrollments as active_enrollment')
            ->join('classes as active_class', 'active_class.id', '=', 'active_enrollment.class_id')
            ->where('active_enrollment.status', 'active')
            ->whereIn('active_class.academic_year_id', DB::table('academic_years')->where('status', 'active')->select('id'))
            ->selectRaw('MAX(active_enrollment.id) as id')
            ->groupBy('active_enrollment.student_profile_id');

        return DB::table('student_enrollments')
            ->joinSub($latestEnrollment, 'latest_enrollment', 'latest_enrollment.id', '=', 'student_enrollments.id')
            ->select(
                'student_enrollments.id as enrollment_id',
                'student_enrollments.student_profile_id',
                'student_enrollments.class_id',
            );
    }

    private function personName(object $person): string
    {
        return trim(implode(' ', array_filter([
            $person->first_name ?? null,
            $person->middle_name ?? null,
            $person->last_name ?? null,
        ], fn ($part): bool => $part !== null && $part !== '')));
    }

    private function teacherRouteProfileId(Request $request): ?int
    {
        if (! $request->routeIs('teacher.exams.*')) {
            return null;
        }

        $profileId = DB::table('teacher_profiles')
            ->where('person_id', $request->user()->person_id)
            ->where('employment_status', 'active')
            ->value('id');
        abort_unless($profileId, 403, 'Profil guru aktif tidak ditemukan.');

        return (int) $profileId;
    }

    private function examRedirect(Request $request, string $section): RedirectResponse
    {
        return $request->routeIs('teacher.exams.*')
            ? redirect()->route('teacher.exams.questions')
            : redirect()->route('modules.records.index', ['exams', $section]);
    }

    private function packageRedirect(Request $request, ?int $package = null): RedirectResponse
    {
        return $request->routeIs('teacher.exams.*')
            ? redirect()->route('teacher.exams.packages', $package ? ['paket' => $package] : [])
            : redirect()->route('modules.exams.packages', $package ? ['paket' => $package] : []);
    }

    private function scheduleRedirect(Request $request): RedirectResponse
    {
        return $request->routeIs('teacher.exams.*')
            ? redirect()->route('teacher.exams.schedules')
            : redirect()->route('modules.exams.schedules');
    }

    private function decryptCardToken(?string $encryptedToken): ?string
    {
        if ($encryptedToken === null) {
            return null;
        }
        try {
            return Crypt::decryptString($encryptedToken);
        } catch (DecryptException $exception) {
            report($exception);

            return null;
        }
    }

    private function newUniqueCardToken(): string
    {
        do {
            $token = Str::upper(Str::random(12));
        } while (DB::table('exam_cards')->where('access_token_hash', hash('sha256', $token))->exists());

        return $token;
    }
}
