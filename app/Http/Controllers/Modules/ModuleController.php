<?php

namespace App\Http\Controllers\Modules;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ModuleController
{
    private const FIELD_LABELS = [
        'id' => 'ID',
        'name' => 'Nama',
        'title' => 'Judul',
        'description' => 'Deskripsi',
        'code' => 'Kode',
        'status' => 'Status',
        'is_active' => 'Aktif',
        'is_enabled' => 'Aktif',
        'is_core' => 'Modul inti',
        'email' => 'Email',
        'phone' => 'Telepon',
        'address' => 'Alamat',
        'website' => 'Situs web',
        'first_name' => 'Nama depan',
        'middle_name' => 'Nama tengah',
        'last_name' => 'Nama belakang',
        'date_of_birth' => 'Tanggal lahir',
        'place_of_birth' => 'Tempat lahir',
        'gender' => 'Jenis kelamin',
        'religion' => 'Agama',
        'password' => 'Kata sandi',
        'created_at' => 'Dibuat pada',
        'updated_at' => 'Diperbarui pada',
        'created_by' => 'Dibuat oleh',
        'updated_by' => 'Diperbarui oleh',
        'user_id' => 'Akun pengguna',
        'role_id' => 'Peran',
        'module_id' => 'Modul',
        'person_id' => 'Warga sekolah',
        'student_profile_id' => 'Profil siswa',
        'teacher_profile_id' => 'Profil guru',
        'staff_profile_id' => 'Profil staf',
        'academic_year_id' => 'Tahun ajaran',
        'semester_id' => 'Semester',
        'department_id' => 'Jurusan',
        'class_id' => 'Rombongan belajar',
        'starts_on' => 'Tanggal mulai',
        'ends_on' => 'Tanggal selesai',
        'opens_on' => 'Tanggal dibuka',
        'closes_on' => 'Tanggal ditutup',
        'is_primary' => 'Utama',
        'settings' => 'Pengaturan',
        'metadata' => 'Metadata',
    ];

    private const FIELD_WORDS = [
        'academic' => 'Akademik',
        'account' => 'Akun',
        'active' => 'Aktif',
        'admission' => 'Penerimaan',
        'applicant' => 'Pendaftar',
        'application' => 'Pendaftaran',
        'attendance' => 'Presensi',
        'attempt' => 'Pengerjaan',
        'answer' => 'Jawaban',
        'birth' => 'Lahir',
        'class' => 'Kelas',
        'created' => 'Dibuat',
        'date' => 'Tanggal',
        'department' => 'Jurusan',
        'document' => 'Dokumen',
        'enabled' => 'Aktif',
        'end' => 'Selesai',
        'exam' => 'Ujian',
        'file' => 'Berkas',
        'grade' => 'Nilai',
        'guardian' => 'Wali',
        'internship' => 'PKL',
        'location' => 'Lokasi',
        'mentor' => 'Pembimbing',
        'module' => 'Modul',
        'number' => 'Nomor',
        'option' => 'Pilihan',
        'order' => 'Urutan',
        'path' => 'Jalur',
        'payment' => 'Pembayaran',
        'period' => 'Periode',
        'permission' => 'Hak akses',
        'person' => 'Warga sekolah',
        'photo' => 'Foto',
        'place' => 'Tempat',
        'program' => 'Program',
        'question' => 'Soal',
        'record' => 'Data',
        'review' => 'Tinjauan',
        'role' => 'Peran',
        'room' => 'Ruang',
        'schedule' => 'Jadwal',
        'score' => 'Nilai',
        'semester' => 'Semester',
        'staff' => 'Staf',
        'start' => 'Mulai',
        'student' => 'Siswa',
        'submitted' => 'Dikirim',
        'teacher' => 'Guru',
        'time' => 'Waktu',
        'type' => 'Jenis',
        'updated' => 'Diperbarui',
        'user' => 'Pengguna',
        'year' => 'Tahun',
    ];

    public function index(): View
    {
        abort_unless(Schema::hasTable('modules') && Schema::hasTable('school_modules'), 503, 'Status modul belum tersedia.');

        $activeModuleKeys = DB::table('modules')
            ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
            ->where('school_modules.is_enabled', true)
            ->pluck('modules.module_key')
            ->all();

        $modules = collect(config('modules.domains'))
            ->except('system')
            ->only($activeModuleKeys)
            ->map(fn (array $module, string $key): array => [
                'key' => $key,
                'name' => $module['name'],
                'description' => $module['description'],
                'icon' => $module['icon'] ?? 'grid',
            ])
            ->values();

        return view('modules.index', compact('modules'));
    }

    public function show(Request $request, string $module): View
    {
        $definition = $this->moduleDefinition($module);
        $groupDefinitions = config("modules.table_groups.{$module}", [
            $definition['name'] => array_keys($definition['tables']),
        ]);
        $tableDefinitions = $definition['tables'];
        if ($module === 'core') {
            $workspaceTableKeys = collect($groupDefinitions)->flatten()->unique()->all();
            $tableDefinitions = collect($definition['tables'])->only($workspaceTableKeys)->all();
        }

        $tables = collect($tableDefinitions)
            ->map(fn (string $label, string $table): array => [
                'key' => $table,
                'label' => $label,
                'available' => Schema::hasTable($table),
                'count' => Schema::hasTable($table) ? DB::table($table)->count() : null,
                'editable' => Schema::hasTable($table) && $this->isEditable($table),
            ])
            ->values();
        $tableIndex = $tables->keyBy('key');
        $tableGroups = collect($groupDefinitions)
            ->map(fn (array $tableKeys, string $name): array => [
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => config("modules.table_group_descriptions.{$module}.{$name}"),
                'tables' => collect($tableKeys)
                    ->map(fn (string $table): ?array => $tableIndex->get($table))
                    ->filter()
                    ->values(),
            ])
            ->filter(fn (array $group): bool => $group['tables']->isNotEmpty())
            ->values();
        $activeGroupSlug = $this->workspaceGroup($module, null, $request->query('group'));

        if ($module === 'core') {
            $periodSettings = DB::table('school_settings')
                ->whereIn('setting_key', ['academic_year_id', 'semester_id'])
                ->get(['setting_key', 'setting_value'])
                ->mapWithKeys(fn (object $setting): array => [
                    $setting->setting_key => json_decode($setting->setting_value, true),
                ]);

            return view('modules.core', [
                'moduleKey' => $module,
                'module' => $definition,
                'tableGroups' => $tableGroups,
                'activeGroupSlug' => $activeGroupSlug,
                'activeGroup' => $tableGroups->firstWhere('slug', $activeGroupSlug),
                'academicYears' => DB::table('academic_years')->orderByDesc('starts_on')->get(['id', 'name']),
                'semesters' => DB::table('semesters')
                    ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
                    ->orderByDesc('semesters.starts_on')
                    ->get([
                        'semesters.id',
                        'semesters.name',
                        'semesters.academic_year_id',
                        'academic_years.name as academic_year_name',
                    ]),
                'activeAcademicYearId' => $periodSettings->get('academic_year_id'),
                'activeSemesterId' => $periodSettings->get('semester_id'),
            ]);
        }

        return view('modules.show', [
            'moduleKey' => $module,
            'module' => $definition,
            'tableGroups' => $tableGroups,
            'activeGroupSlug' => $activeGroupSlug,
            'activeGroup' => $tableGroups->firstWhere('slug', $activeGroupSlug),
        ]);
    }

    public function records(Request $request, string $module, string $table): View
    {
        $resource = $this->resourceDefinition($module, $table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $columns = $this->displayColumns($table);
        $primaryKey = $this->primaryKey($table);
        $searchColumns = collect($columns)
            ->filter(fn (array $column): bool => in_array($column['type_name'], ['varchar', 'char', 'text'], true))
            ->pluck('name')
            ->all();
        $query = DB::table($table);
        $search = trim((string) $request->query('q', ''));

        if ($search !== '' && $searchColumns !== []) {
            $query->where(function (Builder $builder) use ($searchColumns, $search): void {
                foreach ($searchColumns as $column) {
                    $builder->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        $records = $query->orderByDesc($primaryKey)->paginate(15)->withQueryString();

        return view('modules.records.index', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'columns' => $columns,
            'primaryKey' => $primaryKey,
            'records' => $records,
            'search' => $search,
            'workspaceGroup' => $workspaceGroup,
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'createUrl' => $this->resourceUrl('modules.records.create', $module, $table, $workspaceGroup),
        ]);
    }

    public function create(Request $request, string $module, string $table): View
    {
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));

        return view('modules.records.form', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'fields' => $this->formFields($table),
            'record' => null,
            'recordKey' => null,
            'workspaceGroup' => $workspaceGroup,
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'formAction' => $this->resourceUrl('modules.records.store', $module, $table, $workspaceGroup),
        ]);
    }

    public function store(Request $request, string $module, string $table): RedirectResponse
    {
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $values = $this->validatedValues($request, $table);

        if ($table === 'school_profile' && DB::table($table)->exists()) {
            return back()->withInput()->withErrors([
                'record' => 'Identitas sekolah hanya dapat memiliki satu data.',
            ]);
        }

        try {
            $this->persist($table, $values);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'record' => 'Data tidak dapat disimpan. Periksa nilai unik dan relasi yang dipilih.',
            ]);
        }

        return redirect()
            ->to($this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup))
            ->with('success', $resource['label'].' berhasil ditambahkan.');
    }

    public function record(Request $request, string $module, string $table, string $record): View
    {
        $resource = $this->resourceDefinition($module, $table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $data = $this->findRecord($table, $record);

        return view('modules.records.show', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'fields' => $this->recordFields($table, $data),
            'record' => $data,
            'recordKey' => $record,
            'editable' => $this->isEditable($table),
            'workspaceGroup' => $workspaceGroup,
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'editUrl' => $this->resourceUrl('modules.records.edit', $module, $table, $workspaceGroup, $record),
        ]);
    }

    public function edit(Request $request, string $module, string $table, string $record): View
    {
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $data = $this->findRecord($table, $record);

        return view('modules.records.form', [
            'moduleKey' => $module,
            'module' => $this->moduleDefinition($module),
            'resource' => $resource,
            'fields' => $this->formFields($table, $data),
            'record' => $data,
            'recordKey' => $record,
            'workspaceGroup' => $workspaceGroup,
            'workspaceUrl' => $this->workspaceUrl($module, $workspaceGroup),
            'resourceIndexUrl' => $this->resourceUrl('modules.records.index', $module, $table, $workspaceGroup),
            'formAction' => $this->resourceUrl('modules.records.update', $module, $table, $workspaceGroup, $record),
        ]);
    }

    public function update(Request $request, string $module, string $table, string $record): RedirectResponse
    {
        $resource = $this->resourceDefinition($module, $table);
        $this->ensureEditable($table);
        $this->findRecord($table, $record);
        $workspaceGroup = $this->workspaceGroup($module, $table, $request->query('group'));
        $values = $this->validatedValues($request, $table, $record);

        try {
            $this->persist($table, $values, $record);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'record' => 'Perubahan tidak dapat disimpan. Periksa nilai unik dan relasi yang dipilih.',
            ]);
        }

        return redirect()
            ->to($this->resourceUrl('modules.records.show', $module, $table, $workspaceGroup, $record))
            ->with('success', $resource['label'].' berhasil diperbarui.');
    }

    private function workspaceGroup(string $module, ?string $table = null, mixed $requestedGroup = null): ?string
    {
        $groups = config("modules.table_groups.{$module}", []);
        if ($groups === []) {
            return null;
        }

        $groupSlugs = collect($groups)->keys()->map(fn (string $name): string => Str::slug($name));

        if (is_string($requestedGroup) && $groupSlugs->contains($requestedGroup)) {
            return $requestedGroup;
        }

        if ($table !== null) {
            foreach ($groups as $name => $tables) {
                if (in_array($table, $tables, true)) {
                    return Str::slug($name);
                }
            }
        }

        return $groupSlugs->first();
    }

    private function workspaceUrl(string $module, ?string $group): string
    {
        $url = route('modules.show', $module);

        return $group
            ? $url.'?'.http_build_query(['group' => $group])
            : $url;
    }

    private function resourceUrl(
        string $routeName,
        string $module,
        string $table,
        ?string $group,
        ?string $record = null,
    ): string {
        $parameters = [$module, $table];
        if ($record !== null) {
            $parameters[] = $record;
        }

        $url = route($routeName, $parameters);

        return $group
            ? $url.'?'.http_build_query(['group' => $group])
            : $url;
    }

    private function moduleDefinition(string $module): array
    {
        $definition = config("modules.domains.{$module}");
        abort_unless(is_array($definition), 404);

        if ($module !== 'system') {
            abort_unless(Schema::hasTable('modules') && Schema::hasTable('school_modules'), 503, 'Status modul belum tersedia.');
            $isEnabled = DB::table('modules')
                ->join('school_modules', 'school_modules.module_id', '=', 'modules.id')
                ->where('modules.module_key', $module)
                ->where('school_modules.is_enabled', true)
                ->exists();
            abort_unless($isEnabled, 403, 'Modul ini sedang nonaktif.');
        }

        return $definition;
    }

    private function resourceDefinition(string $module, string $table): array
    {
        $definition = $this->moduleDefinition($module);
        abort_unless(isset($definition['tables'][$table]), 404);
        abort_unless(Schema::hasTable($table), 503, 'Struktur basis data belum tersedia. Jalankan migrasi sebelum membuka modul ini.');

        return [
            'table' => $table,
            'label' => $definition['tables'][$table],
            'editable' => $this->isEditable($table),
        ];
    }

    private function isEditable(string $table): bool
    {
        if (! in_array($table, config('modules.editable_tables', []), true)) {
            return false;
        }

        return ! collect(Schema::getForeignKeys($table))
            ->contains(fn (array $foreignKey): bool => count($foreignKey['columns']) > 1);
    }

    private function ensureEditable(string $table): void
    {
        abort_unless($this->isEditable($table), 403, 'Data pada bagian ini hanya dapat dilihat.');
    }

    private function primaryKey(string $table): string
    {
        $primaryIndex = collect(Schema::getIndexes($table))
            ->first(fn (array $index): bool => $index['primary']);

        abort_unless(
            $primaryIndex && count($primaryIndex['columns']) === 1,
            500,
            'Data modul memerlukan primary key satu kolom.',
        );

        return $primaryIndex['columns'][0];
    }

    private function findRecord(string $table, string $record): object
    {
        $data = DB::table($table)->where($this->primaryKey($table), $record)->first();
        abort_unless($data, 404);

        return $data;
    }

    private function displayColumns(string $table): array
    {
        return collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], config('modules.hidden_columns', []), true))
            ->reject(fn (array $column): bool => in_array($column['name'], ['created_at', 'updated_at'], true))
            ->map(fn (array $column): array => $column + [
                'is_boolean' => $this->isBooleanColumn($column),
                'label' => $this->fieldLabel($column['name']),
            ])
            ->take(5)
            ->values()
            ->all();
    }

    private function recordFields(string $table, object $record): array
    {
        return collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], config('modules.hidden_columns', []), true))
            ->map(fn (array $column): array => [
                'name' => $column['name'],
                'label' => $this->fieldLabel($column['name']),
                'value' => $record->{$column['name']} ?? null,
                'json' => $this->isJsonColumn($column),
                'type_name' => strtolower($column['type_name']),
            ])
            ->values()
            ->all();
    }

    private function formFields(string $table, ?object $record = null): array
    {
        $foreignKeys = collect(Schema::getForeignKeys($table))
            ->filter(fn (array $key): bool => count($key['columns']) === 1)
            ->keyBy(fn (array $key): string => $key['columns'][0]);

        return collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => in_array($column['name'], [
                'id',
                'created_at',
                'updated_at',
                ...config('modules.hidden_columns', []),
            ], true))
            ->reject(fn (array $column): bool => ! empty($column['generation']))
            ->map(function (array $column) use ($record, $foreignKeys): array {
                $name = $column['name'];
                $foreignKey = $foreignKeys->get($name);
                $default = $this->normaliseDefault($column['default']);
                $value = $record !== null ? $record->{$name} : $default;
                if ($record && in_array($column['type_name'], ['datetime', 'timestamp'], true) && $value) {
                    $value = Carbon::parse($value)->format('Y-m-d\TH:i');
                }

                if ($this->isJsonColumn($column) && is_string($value)) {
                    $decoded = json_decode($value, true);
                    $value = json_last_error() === JSON_ERROR_NONE
                        ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                        : $value;
                }

                return [
                    'name' => $name,
                    'label' => $this->fieldLabel($name),
                    'required' => ! $column['nullable'] && $column['default'] === null && ! $column['auto_increment'],
                    'type' => $this->inputType($column),
                    'value' => $value,
                    'json' => $this->isJsonColumn($column),
                    'foreign' => $foreignKey ? $this->foreignOptions($foreignKey) : null,
                    'nullable' => $column['nullable'],
                    'default' => $column['default'],
                    'length' => $this->columnLength($column),
                ];
            })
            ->values()
            ->all();
    }

    private function foreignOptions(array $foreignKey): array
    {
        $table = $foreignKey['foreign_table'];
        $key = $foreignKey['foreign_columns'][0];
        $columns = Schema::getColumnListing($table);
        $labelColumn = collect(['name', 'title', 'code', 'email', 'first_name'])
            ->first(fn (string $candidate): bool => in_array($candidate, $columns, true))
            ?? $key;
        $select = array_values(array_unique([$key, $labelColumn]));

        return [
            'table' => $table,
            'key' => $key,
            'rows' => DB::table($table)
                ->orderBy($key)
                ->limit(200)
                ->get($select)
                ->map(fn (object $row): array => [
                    'value' => $row->{$key},
                    'label' => $row->{$labelColumn}.' (#'.$row->{$key}.')',
                ])
                ->all(),
        ];
    }

    private function inputType(array $column): string
    {
        $type = strtolower($column['type']);
        $typeName = strtolower($column['type_name']);

        if ($this->isBooleanColumn($column)) {
            return 'boolean';
        }

        if ($this->isJsonColumn($column)) {
            return 'json';
        }

        if (in_array($typeName, ['date'], true)) {
            return 'date';
        }

        if ($typeName === 'time') {
            return 'time';
        }

        if (in_array($typeName, ['datetime', 'timestamp'], true)) {
            return 'datetime-local';
        }

        if (in_array($typeName, ['text', 'mediumtext', 'longtext'], true)) {
            return 'textarea';
        }

        if (in_array($typeName, ['integer', 'bigint', 'smallint', 'tinyint'], true)) {
            return 'number';
        }

        if (in_array($typeName, ['decimal', 'numeric', 'float', 'double', 'real'], true)) {
            return 'decimal';
        }

        return 'text';
    }

    private function isBooleanColumn(array $column): bool
    {
        return str_contains(strtolower($column['type']), 'tinyint(1)')
            || in_array(strtolower($column['type_name']), ['boolean', 'bool'], true)
            || (strtolower($column['type_name']) === 'tinyint' && $column['name'] !== 'day_of_week');
    }

    private function isJsonColumn(array $column): bool
    {
        return str_contains(strtolower($column['type']), 'json')
            || in_array($column['name'], [
                'setting_value',
                'settings',
                'before_data',
                'after_data',
                'metadata',
                'work_days',
                'checklist',
                'applicant_snapshot',
            ], true);
    }

    private function columnLength(array $column): ?int
    {
        if (preg_match('/\((\d+)\)/', $column['type'], $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private function normaliseDefault(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        if (strlen($value) > 1 && $value[0] === "'" && str_ends_with($value, "'")) {
            return str_replace("''", "'", substr($value, 1, -1));
        }

        return $value;
    }

    private function fieldLabel(string $name): string
    {
        if (isset(self::FIELD_LABELS[$name])) {
            return self::FIELD_LABELS[$name];
        }

        $label = Str::headline($name);
        foreach (self::FIELD_WORDS as $word => $translation) {
            $label = preg_replace('/\b'.preg_quote($word, '/').'\b/i', $translation, $label);
        }

        return $label;
    }

    private function validatedValues(Request $request, string $table, ?string $record = null): array
    {
        $fields = $this->formFields($table);
        $rules = [];

        foreach ($fields as $field) {
            $fieldRules = [$field['required'] ? 'required' : 'nullable'];

            if ($field['foreign']) {
                $fieldRules[] = 'integer';
                $fieldRules[] = 'exists:'.$field['foreign']['table'].','.$field['foreign']['key'];
            } elseif ($field['type'] === 'boolean') {
                $fieldRules[] = 'boolean';
            } elseif ($field['type'] === 'number') {
                $fieldRules[] = 'integer';
            } elseif ($field['type'] === 'decimal') {
                $fieldRules[] = 'numeric';
            } elseif ($field['type'] === 'date') {
                $fieldRules[] = 'date';
            } elseif ($field['type'] === 'time') {
                $fieldRules[] = 'date_format:H:i';
            } elseif ($field['type'] === 'datetime-local') {
                $fieldRules[] = 'date';
            } elseif ($field['json']) {
                $fieldRules[] = 'json';
            } else {
                $fieldRules[] = 'string';
                if ($field['length']) {
                    $fieldRules[] = 'max:'.$field['length'];
                }
            }

            $rules[$field['name']] = $fieldRules;
        }

        $attributes = collect($fields)
            ->mapWithKeys(fn (array $field): array => [$field['name'] => $field['label']])
            ->all();
        $validator = Validator::make($request->all(), $rules, [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
            'numeric' => 'Kolom :attribute harus berupa angka.',
            'date' => 'Kolom :attribute harus berupa tanggal yang valid.',
            'date_format' => 'Format :attribute tidak valid.',
            'boolean' => 'Kolom :attribute harus bernilai aktif atau tidak aktif.',
            'json' => 'Kolom :attribute harus berisi JSON yang valid.',
            'exists' => 'Pilihan pada :attribute tidak tersedia.',
            'max' => 'Kolom :attribute melebihi batas yang diizinkan.',
            'min' => 'Nilai :attribute berada di bawah batas minimum.',
            'between' => 'Nilai :attribute di luar batas yang diizinkan.',
        ], $attributes);
        $validator->after(function ($validator) use ($table, $request, $record): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach (Schema::getIndexes($table) as $index) {
                if (! $index['unique'] || count($index['columns']) === 0) {
                    continue;
                }

                $values = [];
                foreach ($index['columns'] as $column) {
                    $value = $request->input($column);
                    if (! $request->has($column) || $value === null || ! is_scalar($value)) {
                        continue 2;
                    }

                    $values[$column] = $value;
                }

                $query = DB::table($table);
                foreach ($values as $column => $value) {
                    $query->where($column, $value);
                }

                if ($record !== null) {
                    $query->where($this->primaryKey($table), '<>', $record);
                }

                if ($query->exists()) {
                    $validator->errors()->add(
                        array_key_first($values),
                        'Kombinasi nilai ini sudah digunakan.',
                    );
                }
            }
        });

        $values = $validator->validate();
        foreach ($fields as $field) {
            $name = $field['name'];
            if (! array_key_exists($name, $values)) {
                continue;
            }

            if ($values[$name] === null && $field['default'] !== null) {
                unset($values[$name]);
            } elseif ($values[$name] !== null && $field['type'] === 'datetime-local') {
                $values[$name] = Carbon::parse($values[$name])->format('Y-m-d H:i:s');
            } elseif ($values[$name] !== null && $field['type'] === 'time') {
                $values[$name] = Carbon::parse($values[$name])->format('H:i:s');
            }
        }

        return $values;
    }

    private function persist(string $table, array $values, ?string $record = null): void
    {
        $now = now();

        if (Schema::hasColumn($table, 'updated_at')) {
            $values['updated_at'] = $now;
        }

        if ($record === null) {
            if (Schema::hasColumn($table, 'created_at')) {
                $values['created_at'] = $now;
            }

            DB::table($table)->insert($values);

            return;
        }

        DB::table($table)->where($this->primaryKey($table), $record)->update($values);
    }
}
