<?php

namespace Tests\Feature;

use App\Http\Controllers\TrainingReportController;
use App\Services\OrganizationHierarchyService;
use Illuminate\Database\Query\Grammars\MySqlGrammar;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Hgr1OjtMatrixScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $sqlite = config('database.connections.sqlite');
        $sqlite['url'] = null;
        $sqlite['database'] = ':memory:';
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => $sqlite,
            'database.connections.sqlsrv' => $sqlite,
        ]);
        DB::purge('sqlite');
        DB::purge('sqlsrv');

        Cache::put(OrganizationHierarchyService::CACHE_KEY, [
            'divToDept' => ['IFT' => ['IFS', 'ITO'], 'FIN' => ['ACC']],
        ]);

        Schema::create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('Post');
            $table->string('Dept');
            $table->string('Div');
            $table->string('seccode')->nullable();
        });
        Schema::create('ojt_programs', function (Blueprint $table) {
            $table->string('ojt_code');
            $table->string('dept_code')->nullable();
            $table->string('division_code')->nullable();
        });
        Schema::create('ojt_curriculum', function (Blueprint $table) {
            $table->string('ojt_code');
            $table->string('topic_no');
        });
        Schema::create('training_topics', function (Blueprint $table) {
            $table->string('topic_no');
            $table->string('title');
            $table->boolean('is_active');
            $table->integer('frequency_months')->default(0);
            $table->string('frequency')->default('');
            $table->string('sop_no')->nullable();
        });
        $createHistory = function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('Title');
            $table->date('TDate');
            $table->string('Category')->nullable();
            $table->string('Status')->nullable();
            $table->string('TopicNo')->nullable();
            $table->string('SOPNo')->nullable();
        };
        Schema::create('HR_0020', $createHistory);
        Schema::connection('sqlsrv')->create('HR_0020', $createHistory);
        Schema::create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('TName');
            $table->string('OJTNo')->nullable();
            $table->date('TSDate');
        });
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status')->nullable();
        });

        DB::table('SY_0100')->insert([
            ['EmpNo' => '1', 'EmpName' => 'One', 'Post' => 'Officer', 'Dept' => 'IFS', 'Div' => 'IFT', 'seccode' => 'SDM'],
            ['EmpNo' => '2', 'EmpName' => 'Two', 'Post' => 'Officer', 'Dept' => 'ITO', 'Div' => ' IFT ', 'seccode' => 'MTS'],
            ['EmpNo' => '3', 'EmpName' => 'Three', 'Post' => 'Officer', 'Dept' => 'ACC', 'Div' => 'FIN', 'seccode' => 'ACC'],
        ]);
        DB::table('ojt_programs')->insert([
            ['ojt_code' => 'DIV', 'dept_code' => null, 'division_code' => 'IFT'],
            ['ojt_code' => 'DEPT', 'dept_code' => 'ITO', 'division_code' => null],
            ['ojt_code' => 'OTHER', 'dept_code' => 'ACC', 'division_code' => 'FIN'],
        ]);
        DB::table('ojt_curriculum')->insert([
            ['ojt_code' => 'DIV', 'topic_no' => 'TR1'],
            ['ojt_code' => 'DEPT', 'topic_no' => 'TR2'],
            ['ojt_code' => 'OTHER', 'topic_no' => 'TR3'],
        ]);
        DB::table('training_topics')->insert([
            ['topic_no' => 'TR1', 'title' => 'Division topic', 'is_active' => true],
            ['topic_no' => 'TR2', 'title' => 'Department topic', 'is_active' => true],
            ['topic_no' => 'TR3', 'title' => 'Other topic', 'is_active' => true],
        ]);
    }

    private function matrix(array $filters)
    {
        return app(TrainingReportController::class)->getData(Request::create(
            '/reports/data',
            'GET',
            ['report_type' => 'ojt_matrix'] + $filters
        ));
    }

    public function test_division_only_includes_its_staff_and_division_and_department_topics(): void
    {
        $response = $this->matrix(['division' => 'IFT', 'dept' => '']);
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertSame('division', $data['scope_type']);
        $this->assertSame('IFT', $data['scope_code']);
        $this->assertSame(['1', '2'], array_column($data['rows'], 'EmpNo'));
        $this->assertSame(['TR1', 'TR2'], array_column($data['topics_meta'], 'topic_no'));
        $this->assertSame(2, $data['stats']['total_staff']);
        $this->assertSame(2, $data['stats']['total_topics']);
    }

    public function test_division_query_quotes_reserved_column_with_mysql_grammar(): void
    {
        $connection = DB::connection();
        $connection->setQueryGrammar(new MySqlGrammar($connection));
        $connection->enableQueryLog();

        $response = $this->matrix(['division' => 'IFT']);
        $this->assertSame(200, $response->getStatusCode());
        $queries = collect($connection->getQueryLog())->pluck('query')->implode("\n");
        $this->assertStringContainsString('UPPER(TRIM(`Div`)) = ?', $queries);
    }

    public function test_department_takes_precedence_and_no_scope_is_rejected(): void
    {
        $data = $this->matrix(['division' => 'IFT', 'dept' => 'IFS'])->getData(true);
        $this->assertSame('department', $data['scope_type']);
        $this->assertSame('IFS', $data['scope_code']);
        $this->assertSame('IFS', $data['dept']);

        foreach ([[], ['division' => 'ALL'], ['division' => ' ', 'dept' => ' ']] as $filters) {
            $response = $this->matrix($filters);
            $this->assertSame(400, $response->getStatusCode());
            $this->assertSame('Please select a division or department for the OJT Matrix.', $response->getData(true)['error']);
        }
    }

    public function test_division_with_no_staff_retains_scope_in_empty_response(): void
    {
        $data = $this->matrix(['division' => 'EMPTY'])->getData(true);
        $this->assertSame('division', $data['scope_type']);
        $this->assertSame('EMPTY', $data['scope_code']);
        $this->assertSame([], $data['rows']);
        $this->assertSame(0, $data['stats']['total_staff']);
    }
}
