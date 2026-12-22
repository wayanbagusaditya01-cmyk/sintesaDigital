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
                $this->get(route('modules.records.index', [$moduleKey, $table]))
                    ->assertOk();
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
        DB::table('modules')->insert([
            'module_key' => 'enabled-test',
            'name' => 'Enabled test',
            'is_core' => true,
        ]);

        $this->get(route('modules.records.create', ['core', 'modules']))
            ->assertOk()
            ->assertSee('name="is_core"', false)
            ->assertSee('type="checkbox"', false);

        $this->get(route('modules.records.index', ['core', 'modules']))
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
        ])->assertRedirect(route('modules.records.index', ['core', 'people']));

        $person = DB::table('people')->first();
        $this->assertSame('Ayu', $person->first_name);

        $this->put(route('modules.records.update', ['core', 'people', $person->id]), [
            'first_name' => 'Ayu Putri',
            'last_name' => 'Santika',
        ])->assertRedirect(route('modules.records.show', ['core', 'people', $person->id]));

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

    public function test_core_module_tables_are_grouped_by_purpose(): void
    {
        $this->get(route('modules.show', 'core'))
            ->assertOk()
            ->assertSee('Pengaturan sekolah')
            ->assertSee('Warga sekolah &amp; akses', false)
            ->assertSee('Data induk akademik');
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
}
