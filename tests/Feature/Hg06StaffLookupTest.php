<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Training\TrainingDetailQueryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Hg06StaffLookupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $sqlite = array_replace(config('database.connections.sqlite'), ['url' => null, 'database' => ':memory:']);
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => $sqlite,
            'database.connections.sqlsrv' => $sqlite,
        ]);

        foreach (['sqlite' => ['Dept', 'Post'], 'sqlsrv' => ['DeptCode', 'PostCode']] as $connection => [$dept, $post]) {
            DB::purge($connection);
            Schema::connection($connection)->create('SY_0100', function (Blueprint $table) use ($dept, $post) {
                $table->string('EmpNo')->primary();
                $table->string('EmpName');
                $table->string('ResignStatus')->nullable();
                $table->string($dept)->nullable();
                $table->string($post)->nullable();
            });
        }

        $this->actingAs(new User(['EmpNo' => 'C1200']));
    }

    public function test_typing_and_exact_lookup_return_the_mirrored_staff_profile(): void
    {
        DB::table('SY_0100')->insert([
            'EmpNo' => 'C1200', 'EmpName' => "Test O'Neil", 'Dept' => 'IT', 'Post' => 'OFFICER',
        ]);

        $this->getJson(route('employee.search', ['term' => "O'Neil"]))
            ->assertOk()->assertJsonPath('0.empno', 'C1200');

        $this->getJson(route('employee.search', ['term' => 'c1200', 'exact' => 1]))
            ->assertOk()->assertJsonPath('0.empname', "Test O'Neil")
            ->assertJsonPath('0.dept', 'IT')->assertJsonPath('0.position', 'OFFICER');

        $this->getJson(route('employee.search', ['term' => 'C12', 'exact' => 1]))
            ->assertOk()->assertExactJson([]);
    }

    public function test_directory_falls_back_to_legacy_columns_and_excludes_resigned_staff(): void
    {
        DB::connection('sqlsrv')->table('SY_0100')->insert([
            ['EmpNo' => 'C1200', 'EmpName' => 'Active Staff', 'ResignStatus' => null, 'DeptCode' => 'IT', 'PostCode' => 'TECH'],
            ['EmpNo' => 'C1201', 'EmpName' => 'Former Staff', 'ResignStatus' => ' Y ', 'DeptCode' => 'IT', 'PostCode' => 'TECH'],
        ]);

        $this->getJson(route('employee.active_directory'))->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.empno', 'C1200')->assertJsonPath('0.dept', 'IT')->assertJsonPath('0.position', 'TECH');

        $this->getJson(route('employee.search', ['term' => 'C1201', 'exact' => 1]))
            ->assertOk()->assertExactJson([]);
    }

    public function test_directory_can_retry_after_both_sources_fail(): void
    {
        Schema::drop('SY_0100');
        Schema::connection('sqlsrv')->drop('SY_0100');

        $this->getJson(route('employee.active_directory'))->assertServiceUnavailable();

        Schema::create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('ResignStatus')->nullable();
        });
        DB::table('SY_0100')->insert(['EmpNo' => 'C1200', 'EmpName' => 'Active Staff']);

        $this->getJson(route('employee.active_directory'))
            ->assertOk()->assertJsonPath('0.empno', 'C1200');
    }

    public function test_registration_details_load_without_inline_portal_refresh(): void
    {
        $this->mock(TrainingDetailQueryService::class)->shouldReceive('getTrainingDetails')
            ->once()->with('TRS2600004', false)->andReturn(response()->json(['participants' => []]));

        $this->getJson(route('training.self_register.details', ['trs' => 'TRS2600004']))
            ->assertOk()->assertJsonPath('participants', []);
    }

    private function createSessionDetailTables(): void
    {
        foreach ([
            'HR_0026' => ['TRS', 'TName', 'training_type', 'training_category', 'delivery_mode', 'required_form_code'],
            'HR_0027' => ['TRS', 'EmpNo', 'Status'],
            'IN_0150A' => ['Topic', 'TopicNo'],
            'IN_0150' => ['Topic', 'TopicNo'],
            'IN_0150H' => ['TopicNo', 'DeptCode', 'SectCode', 'Position', 'OJTCodeNo'],
            'training_topics' => ['topic_no', 'title', 'deleted_at'],
            'quizzes' => ['trs', 'title'],
            'quiz_attempts' => ['trs', 'emp_no', 'submitted_at'],
        ] as $tableName => $columns) {
            Schema::create($tableName, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->string($column)->nullable();
                }
            });
        }
    }

    public function test_roster_keeps_numeric_employee_numbers_when_using_the_legacy_staff_directory(): void
    {
        $this->createSessionDetailTables();
        DB::table('HR_0026')->insert(['TRS' => 'TRS2600004', 'TName' => 'Training', 'training_type' => 'SKILL']);
        DB::table('SY_0100')->insert(['EmpNo' => '24069', 'EmpName' => 'Mirror Staff']);
        DB::connection('sqlsrv')->table('SY_0100')->insert([
            'EmpNo' => '11147', 'EmpName' => 'Legacy Staff', 'DeptCode' => 'IT', 'PostCode' => 'TECH',
        ]);
        DB::table('HR_0027')->insert([
            ['TRS' => 'TRS2600004', 'EmpNo' => '24069', 'Status' => 'Registered'],
            ['TRS' => 'TRS2600004', 'EmpNo' => '11147', 'Status' => 'Registered'],
        ]);

        $participants = collect($this->getJson(route('training.self_register.details', ['trs' => 'TRS2600004']))
            ->assertOk()->assertJsonCount(2, 'participants')->json('participants'))->keyBy('empno');

        $this->assertSame('MIRROR STAFF', $participants[24069]['name']);
        $this->assertSame('LEGACY STAFF', $participants[11147]['name']);
        $this->assertSame('IT', $participants[11147]['deptcode']);
        $this->assertSame('TECH', $participants[11147]['position']);
    }

    public function test_session_details_accept_the_training_suffix_without_guessing_an_unlinked_topic(): void
    {
        $this->createSessionDetailTables();
        DB::table('HR_0026')->insert([
            ['TRS' => 'TRS2600011', 'TName' => 'DATA INTEGRITY AWARENESS', 'training_type' => 'OJT'],
            ['TRS' => 'TRS2600004', 'TName' => 'BASIC KNOWLEDGE OF BEARING (VENDOR TRAINING)', 'training_type' => 'OJT'],
        ]);
        DB::table('IN_0150A')->insert([
            ['Topic' => 'DATA INTEGRITY AWARENESS TRAINING', 'TopicNo' => 'TR3395'],
            ['Topic' => 'AINSYSTEM: PROCUREMENT MODULE', 'TopicNo' => 'TR0004'],
        ]);

        $details = app(TrainingDetailQueryService::class);
        $this->assertSame('TR3395', $details->getTrainingDetails('TRS2600011', false)->getData()->session->TopicNo);
        $this->assertSame('', $details->getTrainingDetails('TRS2600004', false)->getData()->session->TopicNo);
    }
}
