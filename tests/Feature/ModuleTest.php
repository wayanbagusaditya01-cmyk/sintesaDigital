<?php

namespace Tests\Feature;

use App\Models\Admissions\AdmissionApplication;
use App\Models\Core\Person;
use App\Models\Core\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'Administrator', 'is_active' => true]);
        $user = User::create([
            'name' => 'Administrator',
            'email' => 'administrator@example.test',
            'password' => 'test-password',
            'is_active' => true,
        ]);
        $user->roles()->attach($role);

        DB::table('school_modules')->update(['is_enabled' => true]);
        $this->actingAs($user);
    }

    public function test_every_migrated_domain_table_is_registered(): void
    {
        $mappedTables = [];
        foreach (config('modules.domains') as $domain) {
            $mappedTables = array_merge($mappedTables, array_keys($domain['tables']));
        }

        $databaseTables = array_map(
            fn (string $table): string => substr($table, strrpos($table, '.') + 1),
            Schema::getTableListing(),
        );

        $this->assertSame([], array_diff($databaseTables, array_merge($mappedTables, ['migrations'])));
        $this->assertSame([], array_diff($mappedTables, $databaseTables));
    }

    public function test_every_domain_table_has_an_eloquent_model(): void
    {
        $mappedTables = [];
        foreach (config('modules.domains') as $domain) {
            $mappedTables = array_merge($mappedTables, array_keys($domain['tables']));
        }

        $modelTables = [];
        foreach (File::allFiles(app_path('Models')) as $file) {
            $relativePath = substr($file->getPathname(), strlen(app_path('Models')) + 1);
            $class = 'App\\Models\\'.str_replace(['/', '\\'], '\\', substr($relativePath, 0, -4));
            $this->assertTrue(class_exists($class), "{$class} must be autoloadable.");

            $model = new $class;
            $modelTables[] = $model->getTable();
        }

        $this->assertSame([], array_diff($mappedTables, $modelTables));
        $this->assertSame([], array_diff($modelTables, $mappedTables));
    }

    public function test_eloquent_models_expose_relations_and_cast_json_fields(): void
    {
        $application = new AdmissionApplication;
        $person = new Person;
        $user = new User;

        $this->assertInstanceOf(BelongsTo::class, $application->admissionCycle());
        $this->assertSame('array', $application->getCasts()['applicant_snapshot']);
        $this->assertInstanceOf(HasOne::class, $person->user());
        $this->assertInstanceOf(BelongsToMany::class, $user->roles());
    }

    public function test_single_column_foreign_keys_have_matching_eloquent_relations(): void
    {
        $modelsByTable = [];
        foreach (File::allFiles(app_path('Models')) as $file) {
            $relativePath = substr($file->getPathname(), strlen(app_path('Models')) + 1);
            $class = 'App\\Models\\'.str_replace(['/', '\\'], '\\', substr($relativePath, 0, -4));
            $model = new $class;
            $modelsByTable[$model->getTable()] = $model;
        }

        foreach ($modelsByTable as $table => $model) {
            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if (count($foreignKey['columns']) !== 1 || count($foreignKey['foreign_columns']) !== 1) {
                    continue;
                }

                $method = Str::camel(preg_replace('/_id$/', '', $foreignKey['columns'][0]));
                $this->assertTrue(method_exists($model, $method), "{$table} must define {$method}().");

                $relation = $model->{$method}();
                $this->assertInstanceOf(Relation::class, $relation);
                $this->assertSame($foreignKey['foreign_table'], $relation->getRelated()->getTable());
            }
        }
    }

    public function test_every_module_table_list_page_renders(): void
    {
        foreach (config('modules.domains') as $moduleKey => $module) {
            foreach (array_keys($module['tables']) as $table) {
                $response = $this->get(route('modules.records.index', [$moduleKey, $table]));
                $internalTables = $module['internal_tables'] ?? [];

                if (in_array($table, $internalTables, true)) {
                    $response->assertNotFound();
                } else {
                    $response->assertOk();
                }
            }
        }
    }

    public function test_system_records_use_their_non_id_primary_keys(): void
    {
        DB::table('cache')->insert([
            'key' => 'module-cache-entry',
            'value' => 'cached value',
            'expiration' => 1,
        ]);
        DB::table('cache_locks')->insert([
            'key' => 'module-cache-lock',
            'owner' => 'test',
            'expiration' => 1,
        ]);

        $this->get(route('modules.records.index', ['system', 'cache']))
            ->assertOk()
            ->assertSee('module-cache-entry');

        $this->get(route('modules.records.show', ['system', 'cache', 'module-cache-entry']))
            ->assertOk()
            ->assertSee('module-cache-entry')
            ->assertSee('cached value');

        $this->get(route('modules.records.show', ['system', 'cache_locks', 'module-cache-lock']))
            ->assertOk()
            ->assertSee('module-cache-lock');
    }

    public function test_boolean_columns_render_as_toggles_and_readable_values(): void
    {
        $this->get(route('modules.records.create', ['core', 'roles']))
            ->assertOk()
            ->assertSee('name="is_active"', false)
            ->assertSee('type="checkbox"', false);

        $this->get(route('modules.records.index', ['core', 'roles']))
            ->assertOk()
            ->assertSee('Ya');
    }

    public function test_domain_resource_can_create_update_and_list_records(): void
    {
        $this->get(route('modules.show', 'core'))
            ->assertOk()
            ->assertSee('Warga sekolah');

        $this->post(route('modules.records.store', ['core', 'people']), [
            'first_name' => 'Ayu',
            'last_name' => 'Santika',
        ])->assertRedirect(route('modules.records.index', ['core', 'people']).'?group=warga-sekolah');

        $person = DB::table('people')->first();
        $this->assertSame('Ayu', $person->first_name);

        $this->put(route('modules.records.update', ['core', 'people', $person->id]), [
            'first_name' => 'Ayu Putri',
            'last_name' => 'Santika',
        ])->assertRedirect(route('modules.records.show', ['core', 'people', $person->id]).'?group=warga-sekolah');

        $this->get(route('modules.records.index', ['core', 'people']))
            ->assertOk()
            ->assertSee('Ayu Putri');
    }

    public function test_dashboard_uses_indonesian_interface_text(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Tugas yang perlu ditindaklanjuti')
            ->assertSee('Pengumuman');
    }

    public function test_core_workspace_organises_operational_data_by_task(): void
    {
        $this->get(route('modules.show', 'core'))
            ->assertOk()
            ->assertSee('Data dasar')
            ->assertSee('Tahun ajaran')
            ->assertSee('Struktur akademik')
            ->assertSee('Warga sekolah')
            ->assertDontSee('school_settings')
            ->assertDontSee('<small>academic_years</small>', false);

        $this->get(route('modules.show', 'core').'?group=warga-sekolah')
            ->assertOk()
            ->assertSee('Profil siswa')
            ->assertDontSee('href="'.route('modules.records.index', ['core', 'academic_years']), false);
    }

    public function test_admissions_dashboard_is_custom_and_grouped_views_remain_available(): void
    {
        $this->get(route('modules.show', 'admissions'))
            ->assertOk()
            ->assertSee('Beranda SPMB')
            ->assertSee('Peminat dan kuota program')
            ->assertSee('Akses cepat')
            ->assertSee('Subhalaman modul')
            ->assertSee('Data pendaftar')
            ->assertSee('module-icon-clipboard', false)
            ->assertDontSee('class="resource-grid"', false);

        $this->get(route('modules.show', 'admissions').'?group=pembayaran-dan-daftar-ulang')
            ->assertOk()
            ->assertSee('Transaksi pembayaran')
            ->assertDontSee('Calon siswa')
            ->assertSee('group=pembayaran-dan-daftar-ulang');
    }

    public function test_admissions_dashboard_shows_cycle_quota_and_recent_applicant_data(): void
    {
        $now = now();
        $cycleId = DB::table('admission_cycles')->insertGetId([
            'name' => 'SPMB 2027/2028',
            'opens_on' => '2027-01-01',
            'closes_on' => '2027-06-30',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'RPL',
            'name' => 'Rekayasa Perangkat Lunak',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $periodId = DB::table('admission_periods')->insertGetId([
            'admission_cycle_id' => $cycleId,
            'name' => 'Gelombang 1',
            'opens_on' => '2027-01-01',
            'closes_on' => '2027-03-31',
            'status' => 'planned',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $programId = DB::table('admission_programs')->insertGetId([
            'admission_cycle_id' => $cycleId,
            'department_id' => $departmentId,
            'quota' => 36,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $pathId = DB::table('admission_paths')->insertGetId([
            'name' => 'Reguler',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $personId = DB::table('people')->insertGetId([
            'first_name' => 'Nadia',
            'last_name' => 'Putri',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $applicantId = DB::table('admission_applicants')->insertGetId([
            'person_id' => $personId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('admission_applications')->insert([
            'admission_applicant_id' => $applicantId,
            'admission_cycle_id' => $cycleId,
            'admission_period_id' => $periodId,
            'admission_program_id' => $programId,
            'admission_path_id' => $pathId,
            'registration_number' => 'SPMB-0001',
            'applied_on' => '2027-02-01',
            'status' => 'submitted',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->get(route('modules.show', 'admissions'))
            ->assertOk()
            ->assertSee('SPMB 2027/2028')
            ->assertSee('Rekayasa Perangkat Lunak')
            ->assertSee('36')
            ->assertSee('SPMB-0001')
            ->assertSee('Nadia Putri')
            ->assertSee('Menunggu verifikasi');
    }

    public function test_operational_module_dashboards_render_and_grouped_workspaces_remain_available(): void
    {
        $dashboards = [
            'exams' => ['Beranda Ujian', 'Jadwal asesmen terdekat'],
            'internships' => ['Beranda PKL', 'Prioritas penempatan'],
            'student-affairs' => ['Beranda Kesiswaan', 'Izin menunggu verifikasi'],
            'academics' => ['Beranda Akademik', 'Jadwal pembelajaran hari ini'],
        ];

        foreach ($dashboards as $module => [$title, $section]) {
            $this->get(route('modules.show', $module))
                ->assertOk()
                ->assertSee($title)
                ->assertSee($section);

            if ($module === 'exams') {
                $this->get(route('modules.show', $module).'?group=bank-soal')
                    ->assertOk()
                    ->assertSee('Beranda Ujian')
                    ->assertDontSee('Pelaksanaan dan hasil');

                continue;
            }

            $firstGroup = array_key_first(config("modules.table_groups.{$module}"));
            $firstTable = config("modules.table_groups.{$module}.{$firstGroup}")[0];
            $this->get(route('modules.show', $module).'?group='.Str::slug($firstGroup))
                ->assertOk()
                ->assertSee(config("modules.domains.{$module}.tables.{$firstTable}"));
        }
    }

    public function test_exam_workspace_uses_original_admin_actions_instead_of_table_subpages(): void
    {
        $this->get(route('modules.show', 'exams'))
            ->assertOk()
            ->assertSee('Bank Soal')
            ->assertSee('Kartu Asesmen')
            ->assertSee('Kelola Asesmen')
            ->assertSee('Pengawasan')
            ->assertSee('Buka Akses')
            ->assertSee('Rekapitulasi')
            ->assertSee(route('modules.records.index', ['exams', 'questions']), false)
            ->assertSee(route('modules.exams.recap'), false)
            ->assertDontSee('Pelaksanaan dan hasil')
            ->assertDontSee('Pilihan jawaban');

        $this->get(route('modules.records.index', ['exams', 'questions']))
            ->assertOk()
            ->assertSee('Menu Ujian')
            ->assertDontSee('Subhalaman Bank soal');
    }

    public function test_exam_question_bank_has_package_shortcut_filters_and_indonesian_labels(): void
    {
        $this->get(route('modules.records.index', ['exams', 'questions']))
            ->assertOk()
            ->assertSee('Paket Soal')
            ->assertSee(route('modules.records.index', ['exams', 'question_packages']), false)
            ->assertSee('name="cari"', false)
            ->assertSee('name="id_bidang"', false)
            ->assertSee('name="id_pembuat"', false)
            ->assertSee('name="tipe_soal"', false)
            ->assertSee('name="per_page"', false)
            ->assertSee('Esai')
            ->assertDontSee('Essay');
    }

    public function test_exam_question_bank_filters_results_by_type_and_search_term(): void
    {
        $now = now();
        $personId = DB::table('people')->insertGetId([
            'first_name' => 'Ayu',
            'last_name' => 'Pratama',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $teacherId = DB::table('teacher_profiles')->insertGetId([
            'person_id' => $personId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Matematika',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('questions')->insert([
            [
                'subject_id' => $subjectId,
                'created_by' => $teacherId,
                'question_type' => 'esai',
                'content' => 'SOAL_ESAI_UNIK',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subject_id' => $subjectId,
                'created_by' => $teacherId,
                'question_type' => 'pilihan_ganda',
                'content' => 'SOAL_PILIHAN_UNIK',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->get(route('modules.records.index', ['exams', 'questions']).'?tipe_soal=esai&cari=SOAL_ESAI')
            ->assertOk()
            ->assertSee('SOAL_ESAI_UNIK')
            ->assertSee('Matematika')
            ->assertSee('Ayu Pratama')
            ->assertDontSee('SOAL_PILIHAN_UNIK');
    }

    public function test_exam_recap_page_renders_an_empty_state_without_attempts(): void
    {
        $this->get(route('modules.exams.recap'))
            ->assertOk()
            ->assertSee('Rekapitulasi Asesmen')
            ->assertSee('Semua asesmen')
            ->assertSee('Belum ada hasil pengerjaan');
    }

    public function test_operational_module_dashboards_show_module_data_without_exposing_confidential_counseling(): void
    {
        $now = now();
        $personId = DB::table('people')->insertGetId([
            'first_name' => 'Nadia',
            'last_name' => 'Putri',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $studentId = DB::table('student_profiles')->insertGetId([
            'person_id' => $personId,
            'student_number' => 'S-1001',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $teacherPersonId = DB::table('people')->insertGetId([
            'first_name' => 'Budi',
            'last_name' => 'Guru',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $teacherId = DB::table('teacher_profiles')->insertGetId([
            'person_id' => $teacherPersonId,
            'employee_number' => 'T-1001',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => '2027/2028',
            'starts_on' => '2027-07-01',
            'ends_on' => '2028-06-30',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Matematika',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('exam_schedules')->insert([
            'created_by' => $teacherId,
            'subject_id' => $subjectId,
            'academic_year_id' => $yearId,
            'title' => 'Ujian Matematika',
            'exam_type' => 'Sumatif',
            'starts_at' => $now->copy()->addDay(),
            'ends_at' => $now->copy()->addDay()->addHour(),
            'duration_minutes' => 60,
            'visibility_status' => 'active',
            'execution_status' => 'belum_dimulai',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $periodId = DB::table('pkl_periods')->insertGetId([
            'name' => 'PKL Periode Aktif',
            'starts_on' => $now->toDateString(),
            'ends_on' => $now->copy()->addMonths(3)->toDateString(),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $placeId = DB::table('pkl_places')->insertGetId([
            'name' => 'Mitra Teknologi',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('pkl_placements')->insert([
            'pkl_period_id' => $periodId,
            'pkl_place_id' => $placeId,
            'student_profile_id' => $studentId,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('student_attendance_records')->insert([
            'student_profile_id' => $studentId,
            'recorded_on' => $now->toDateString(),
            'status' => 'present',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('student_leave_requests')->insert([
            'student_profile_id' => $studentId,
            'leave_type' => 'sick',
            'starts_on' => $now->toDateString(),
            'ends_on' => $now->toDateString(),
            'reason' => 'Pemeriksaan rutin',
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('counseling_sessions')->insert([
            'student_profile_id' => $studentId,
            'scheduled_at' => $now->copy()->addDay(),
            'discussion_topic' => 'PRIVATE_COUNSELING_TOPIC',
            'is_confidential' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->get(route('modules.show', 'exams'))
            ->assertOk()
            ->assertSee('Ujian Matematika')
            ->assertSee('Matematika')
            ->assertSee('Jadwal ditampilkan');

        $this->get(route('modules.show', 'internships'))
            ->assertOk()
            ->assertSee('PKL Periode Aktif')
            ->assertSee('Mitra Teknologi')
            ->assertSee('Nadia Putri');

        $this->get(route('modules.show', 'student-affairs'))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('Presensi hari ini')
            ->assertSee('Operasional Kesiswaan')
            ->assertSee('Kehadiran dan izin')
            ->assertSee('Pembinaan dan konseling')
            ->assertSee('Kegiatan siswa')
            ->assertSee('Tugas dan informasi')
            ->assertSee(route('modules.records.index', ['student-affairs', 'student_attendance_records']).'?group=kehadiran-dan-izin', false)
            ->assertDontSee('PRIVATE_COUNSELING_TOPIC');
    }

    public function test_kesiswaan_records_use_human_readable_relations_and_indonesian_labels(): void
    {
        $now = now();
        $personId = DB::table('people')->insertGetId([
            'first_name' => 'Nadia',
            'last_name' => 'Putri',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $studentId = DB::table('student_profiles')->insertGetId([
            'person_id' => $personId,
            'student_number' => 'S-1001',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $violationTypeId = DB::table('violation_types')->insertGetId([
            'name' => 'Terlambat',
            'category' => 'minor',
            'points' => 5,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('student_violations')->insert([
            'student_profile_id' => $studentId,
            'violation_type_id' => $violationTypeId,
            'reported_by_user_id' => User::query()->where('email', 'administrator@example.test')->value('id'),
            'occurred_on' => $now->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('student_leave_requests')->insert([
            'student_profile_id' => $studentId,
            'leave_type' => 'permission',
            'starts_on' => $now->toDateString(),
            'ends_on' => $now->toDateString(),
            'reason' => 'Keperluan keluarga',
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->get(route('modules.records.index', ['student-affairs', 'student_violations']))
            ->assertOk()
            ->assertSee('Siswa')
            ->assertSee('Jenis pelanggaran')
            ->assertSee('Dilaporkan oleh')
            ->assertSee('Nadia Putri')
            ->assertSee('Terlambat')
            ->assertDontSee('Reported By Pengguna Id');

        $this->get(route('modules.records.index', ['student-affairs', 'violation_types']))
            ->assertOk()
            ->assertSee('Ringan');

        $this->get(route('modules.records.index', ['student-affairs', 'student_leave_requests']))
            ->assertOk()
            ->assertSee('Izin')
            ->assertSee('Menunggu');
    }

    public function test_academic_dashboard_shows_today_schedule_and_teaching_journal(): void
    {
        $now = now();
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => '2026/2027',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $gradeId = DB::table('grade_levels')->insertGetId([
            'name' => 'Kelas XI',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $classId = DB::table('classes')->insertGetId([
            'academic_year_id' => $yearId,
            'grade_level_id' => $gradeId,
            'name' => 'XI RPL',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Matematika',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $teacherPersonId = DB::table('people')->insertGetId([
            'first_name' => 'Budi',
            'last_name' => 'Guru',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $teacherId = DB::table('teacher_profiles')->insertGetId([
            'person_id' => $teacherPersonId,
            'employee_number' => 'T-2001',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $scheduleId = DB::table('academic_schedules')->insertGetId([
            'academic_year_id' => $yearId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_profile_id' => $teacherId,
            'day_of_week' => $now->dayOfWeekIso,
            'lesson_period' => 1,
            'starts_at' => '08:00:00',
            'ends_at' => '09:30:00',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('academic_teaching_journals')->insert([
            'academic_schedule_id' => $scheduleId,
            'teacher_profile_id' => $teacherId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'academic_year_id' => $yearId,
            'journal_date' => $now->toDateString(),
            'competency_summary' => 'Persamaan kuadrat',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->get(route('modules.show', 'academics'))
            ->assertOk()
            ->assertSee('2026/2027')
            ->assertSee('Matematika')
            ->assertSee('XI RPL')
            ->assertSee('Budi Guru')
            ->assertSee('Persamaan kuadrat');
    }

    public function test_each_module_dashboard_exposes_all_registered_data_subpages(): void
    {
        foreach (['admissions', 'internships', 'student-affairs', 'academics'] as $module) {
            $response = $this->get(route('modules.show', $module))->assertOk();

            foreach (config("modules.table_groups.{$module}") as $tableKeys) {
                foreach ($tableKeys as $table) {
                    $response->assertSee(config("modules.domains.{$module}.tables.{$table}"));
                }
            }
        }
    }

    public function test_record_subpages_link_to_related_data_screens_in_the_same_workflow(): void
    {
        $this->get(route('modules.records.index', ['admissions', 'admission_cycles']))
            ->assertOk()
            ->assertSee('Subhalaman Perencanaan penerimaan')
            ->assertSee(
                'href="'.route('modules.records.index', ['admissions', 'admission_periods']).'?group=perencanaan-penerimaan"',
                false
            )
            ->assertSee('aria-current="page"', false);

        $this->get(route('modules.records.create', ['admissions', 'admission_cycles']))
            ->assertOk()
            ->assertSee('Subhalaman Perencanaan penerimaan');
    }

    public function test_non_exam_module_tabs_cover_every_registered_table(): void
    {
        foreach (config('modules.domains') as $moduleKey => $module) {
            if (in_array($moduleKey, ['core', 'exams'], true)) {
                continue;
            }

            $groupedTables = collect(config("modules.table_groups.{$moduleKey}", []))
                ->flatten()
                ->all();
            $userFacingTables = array_values(array_diff(
                array_keys($module['tables']),
                $module['internal_tables'] ?? [],
            ));

            $this->assertEqualsCanonicalizing(
                $userFacingTables,
                $groupedTables,
                "{$moduleKey} workspace tabs must include every registered table.",
            );
            $this->assertSame(
                count($groupedTables),
                count(array_unique($groupedTables)),
                "{$moduleKey} workspace tabs must not repeat a table.",
            );
        }
    }

    public function test_exam_attempt_snapshots_remain_internal_and_are_not_exposed_as_crud_pages(): void
    {
        $this->get(route('modules.show', 'exams').'?group=pelaksanaan-dan-hasil')
            ->assertOk()
            ->assertSee('Aktivitas pengerjaan terbaru')
            ->assertDontSee('Snapshot soal ujian')
            ->assertDontSee('Snapshot pilihan jawaban');

        foreach (config('modules.domains.exams.internal_tables') as $table) {
            $this->get(route('modules.records.index', ['exams', $table]))
                ->assertNotFound();
        }

        $this->assertTrue(Schema::hasTable('exam_attempt_questions'));
        $this->assertTrue(Schema::hasTable('exam_attempt_options'));
    }

    public function test_unique_fields_are_validated_and_attempt_history_is_read_only(): void
    {
        $this->post(route('modules.records.store', ['core', 'roles']), [
            'name' => 'Operator',
        ])->assertRedirect();

        $this->from(route('modules.records.create', ['core', 'roles']))
            ->post(route('modules.records.store', ['core', 'roles']), [
                'name' => 'Operator',
            ])
            ->assertSessionHasErrors('name');

        $this->get(route('modules.records.create', ['exams', 'exam_attempts']))
            ->assertForbidden();
    }

    public function test_school_configuration_and_module_status_cannot_be_changed_through_generic_crud(): void
    {
        foreach (['school_profile', 'school_settings', 'modules', 'school_modules'] as $table) {
            $this->get(route('modules.records.create', ['core', $table]))
                ->assertForbidden();
        }
    }
}
