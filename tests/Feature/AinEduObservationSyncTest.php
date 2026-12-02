<?php

namespace Tests\Feature;

use App\Services\AinEduObservationSyncService;
use App\Models\Tms\JobObservation;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AinEduObservationSyncTest extends TestCase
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
        Http::preventStrayRequests();

        Schema::create('tms_user_trainings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id')->nullable();
            $table->string('legacy_trs');
            $table->string('emp_no');
            $table->string('attendance_status')->default('PENDING');
            $table->string('overall_status')->default('IN_PROGRESS');
            $table->unsignedTinyInteger('resit_count')->default(0);
            $table->string('ojt_status')->nullable();
            $table->decimal('ojt_score', 5, 2)->nullable();
            $table->text('ojt_remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('tms_job_observations', function (Blueprint $table) {
            $table->id();
            $table->integer('user_training_id');
            $table->string('supervisor_emp_no');
            $table->string('supervisor_name')->nullable();
            $table->integer('observation_number');
            $table->dateTime('evaluation_date');
            $table->string('overall_result');
            $table->integer('total_tasks');
            $table->integer('compliant_tasks');
            $table->decimal('compliance_rate', 5, 2);
            $table->text('supervisor_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('tms_job_observation_checklists', function (Blueprint $table) {
            $table->id();
            $table->integer('observation_id');
            $table->integer('sort_order');
            $table->string('task_description', 500);
            $table->string('criteria', 500)->nullable();
            $table->string('result');
            $table->boolean('is_compliant');
            $table->timestamps();
        });
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('OJT_Status')->nullable();
            $table->decimal('OJT_Score', 5, 2)->nullable();
            $table->text('OJT_Remarks')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('tms_training_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_trs');
            $table->softDeletes();
        });
        Schema::connection('sqlsrv')->create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status')->default('ATTENDED');
        });
        $legacyMigration = require database_path('migrations/sqlsrv/2026_11_26_000002_add_ojt_score_to_legacy_participants.php');
        $legacyMigration->up();
        $migration = require base_path('database\\migrations\\2026_11_26_000001_add_ainedu_observation_identity_and_scores.php');
        $migration->up();
    }

    private function record(int $id, string $date, array $scores): array
    {
        return [
            'id' => $id,
            'trs' => 'TRS1',
            'trainee_emp_no' => 'E1',
            'supervisor_emp_no' => 'S1',
            'supervisor_name' => 'Supervisor',
            'supervisor_comments' => 'Comments',
            'evaluated_at' => $date,
            'scores_json' => json_encode(array_map(
                fn ($score) => ['task_description' => 'Task', 'criteria' => 'Criteria', 'score' => $score],
                $scores
            ), JSON_THROW_ON_ERROR),
        ];
    }

    public function test_observation_migration_can_be_rolled_back(): void
    {
        $migration = require base_path('database\\migrations\\2026_11_26_000001_add_ainedu_observation_identity_and_scores.php');
        $migration->down();

        $this->assertFalse(Schema::hasColumn('tms_job_observations', 'ainedu_observation_id'));
        $this->assertFalse(Schema::hasColumn('tms_job_observation_checklists', 'portal_score'));
    }

    private function registerParticipant(): void
    {
        DB::table('tms_user_trainings')->insert(['id' => 1, 'legacy_trs' => 'TRS1', 'emp_no' => 'E1']);
        DB::table('HR_0027')->insert(['TRS' => 'TRS1', 'EmpNo' => 'E1']);
        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS1', 'EmpNo' => 'E1']);
    }

    public function test_portal_scores_are_preserved_and_failed_acknowledgement_retries_without_duplicates(): void
    {
        $this->registerParticipant();
        $record = $this->record(11, '2026-07-01 10:00:00', [4, 2]);
        $ackCalls = 0;
        Http::fake(function (Request $request) use ($record, &$ackCalls) {
            if (str_contains($request->url(), '/observation/records')) {
                return Http::response(['success' => true, 'observations' => [$record]]);
            }
            $ackCalls++;
            return $ackCalls === 1
                ? Http::response(['success' => false], 500)
                : Http::response(['success' => true, 'updated' => 1]);
        });

        try {
            app(AinEduObservationSyncService::class)->sync('TRS1');
            $this->fail('A failed acknowledgement must be reported.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('acknowledgement failed', $exception->getMessage());
        }
        $this->assertSame(1, app(AinEduObservationSyncService::class)->sync('TRS1'));
        $this->assertSame(1, DB::table('tms_job_observations')->count());
        $observation = DB::table('tms_job_observations')->first();
        $this->assertSame('COMPETENT', $observation->overall_result);
        $this->assertEquals(75, $observation->compliance_rate);
        $this->assertSame(1, $observation->compliant_tasks);
        $this->assertSame([4, 2], DB::table('tms_job_observation_checklists')->orderBy('sort_order')->pluck('portal_score')->all());
        $this->assertSame('COMPETENT', DB::table('HR_0027')->value('OJT_Status'));
        $this->assertEquals(75, DB::table('tms_user_trainings')->value('ojt_score'));
        $this->assertEquals(75, DB::connection('sqlsrv')->table('HR_0027')->value('OJT_Score'));
        $this->assertSame('C', DB::connection('sqlsrv')->table('HR_0027')->value('Status'));
        $html = view('observation.result', [
            'observation' => JobObservation::with(['checklists', 'userTraining'])->firstOrFail(),
        ])->render();
        $this->assertStringContainsString('Portal Weighted Score (75% passing)', $html);
        $this->assertStringContainsString('2/4', $html);
    }

    public function test_hg15_prints_imported_scores_in_the_two_page_desktop_form(): void
    {
        $this->registerParticipant();
        config(['database.connections.mysql' => config('database.connections.sqlite')]);
        DB::purge('mysql');
        DB::connection('mysql')->setPdo(DB::connection('sqlite')->getPdo());
        Schema::table('HR_0027', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('TName');
            $table->softDeletes();
        });
        Schema::create('te_0001', function (Blueprint $table) {
            $table->string('refnum');
            $table->string('empno');
            $table->softDeletes();
        });
        Schema::create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('Dept');
            $table->string('SecCode');
        });
        DB::table('HR_0026')->insert(['TRS' => 'TRS1', 'TName' => 'Bearing Training']);
        DB::table('SY_0100')->insert(['EmpNo' => 'E1', 'EmpName' => 'Example Trainee', 'Dept' => 'ENG', 'SecCode' => 'MECH']);

        $scores = [4, 3, 2, 1, 4, 3, 2, 1, 4, 3];
        $record = $this->record(25, '2026-07-01 10:00:00', $scores);
        Http::fake([
            '*/observation/records?trs=TRS1' => Http::response(['success' => true, 'observations' => [$record]]),
            '*/observation/mark-synced' => Http::response(['success' => true, 'updated' => 1]),
        ]);
        $this->assertSame(1, app(AinEduObservationSyncService::class)->sync('TRS1'));

        $print = $this->get(route('observation.print', ['mode' => 'print', 'trs' => 'TRS1', 'emp_no' => 'E1']));
        $print->assertOk()->assertViewIs('observation.job_observation_form')
            ->assertViewHas('scores', array_combine(range(1, 10), $scores))
            ->assertViewHas('totalScore', 27)
            ->assertViewHas('overallResult', 'NOT_YET_COMPETENT')
            ->assertSee('id="page-1"', false)->assertSee('id="page-2"', false)
            ->assertSee('class="chk-square checked" id="chk-not-yet"', false)
            ->assertDontSee('class="chk-square checked" id="chk-competent"', false)
            ->assertDontSee('id="btn-save-top"', false)
            ->assertSee('Example Trainee')->assertSee('Bearing Training')->assertSee('Supervisor')->assertSee('Comments');

        $this->get(route('observation.print', ['mode' => 'print', 'trs' => 'TRS2', 'emp_no' => 'E1']))
            ->assertOk()->assertViewHas('scores', []);
    }

    public function test_older_observations_do_not_overwrite_newer_results(): void
    {
        $this->registerParticipant();
        $records = [
            $this->record(12, '2026-07-02 10:00:00', [4, 4]),
            $this->record(10, '2026-07-01 10:00:00', [1, 1]),
        ];
        Http::fake(function (Request $request) use ($records) {
            return str_contains($request->url(), '/observation/records')
                ? Http::response(['success' => true, 'observations' => $records])
                : Http::response(['success' => true, 'updated' => 1]);
        });

        $this->assertSame(2, app(AinEduObservationSyncService::class)->sync('TRS1'));
        $this->assertSame(2, DB::table('tms_job_observations')->count());
        $this->assertSame('COMPETENT', DB::table('HR_0027')->value('OJT_Status'));
        $this->assertEquals(100, DB::table('HR_0027')->value('OJT_Score'));
        $this->assertEquals(100, DB::connection('sqlsrv')->table('HR_0027')->value('OJT_Score'));
    }

    public function test_participant_without_roster_entry_does_not_acknowledge_the_portal_record(): void
    {
        // No HR_0027 participant and no TMS session exist for TRS1/E1, so the self-heal
        // cannot fabricate a registration — the record must not be acknowledged.
        Http::fake(['*' => Http::response([
            'success' => true,
            'observations' => [$this->record(13, '2026-07-01 10:00:00', [3])],
        ])]);

        try {
            app(AinEduObservationSyncService::class)->sync('TRS1');
            $this->fail('A missing participant must be reported.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('unique local participant', $exception->getMessage());
        }
        $this->assertSame(0, DB::table('tms_job_observations')->count());
        Http::assertSentCount(1);
    }

    public function test_legacy_participant_is_self_healed_into_a_tms_registration(): void
    {
        // Reproduces the HG15 bug: participant exists in HR_0027 and a TMS session exists,
        // but the tms_user_trainings registration row was never created (legacy session).
        // The sync must auto-create the registration, import the observation and write the
        // OJT result back to HR_0027 so the Supervisor Task Center shows it as evaluated.
        DB::table('HR_0027')->insert(['TRS' => 'TRS1', 'EmpNo' => 'E1']);
        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS1', 'EmpNo' => 'E1']);
        $sessionId = DB::table('tms_training_sessions')->insertGetId(['legacy_trs' => 'TRS1']);

        $record = $this->record(16, '2026-07-01 10:00:00', [4, 4]);
        Http::fake(function (Request $request) use ($record) {
            return str_contains($request->url(), '/observation/records')
                ? Http::response(['success' => true, 'observations' => [$record]])
                : Http::response(['success' => true, 'updated' => 1]);
        });

        $this->assertSame(1, app(AinEduObservationSyncService::class)->sync('TRS1'));

        $training = DB::table('tms_user_trainings')->where('legacy_trs', 'TRS1')->where('emp_no', 'E1')->first();
        $this->assertNotNull($training, 'The missing TMS registration should have been created.');
        $this->assertSame($sessionId, (int) $training->session_id);
        $this->assertEquals(100, $training->ojt_score);

        $this->assertSame('COMPETENT', DB::table('HR_0027')->value('OJT_Status'));
        $this->assertEquals(100, DB::table('HR_0027')->value('OJT_Score'));
        $this->assertSame(1, DB::table('tms_job_observations')->count());
    }

    public function test_score_below_the_portal_threshold_is_not_competent(): void
    {
        $this->registerParticipant();
        $scores = array_fill(0, 25, 3);
        $scores[0] = 2;
        $record = $this->record(14, '2026-07-01 10:00:00', $scores);
        Http::fake(function (Request $request) use ($record) {
            return str_contains($request->url(), '/observation/records')
                ? Http::response(['success' => true, 'observations' => [$record]])
                : Http::response(['success' => true, 'updated' => 1]);
        });

        $this->assertSame(1, app(AinEduObservationSyncService::class)->sync('TRS1'));
        $this->assertEquals(74, DB::table('HR_0027')->value('OJT_Score'));
        $this->assertSame('NOT_YET_COMPETENT', DB::table('HR_0027')->value('OJT_Status'));
        $this->assertEquals(74, DB::connection('sqlsrv')->table('HR_0027')->value('OJT_Score'));
        $this->assertSame('R', DB::connection('sqlsrv')->table('HR_0027')->value('Status'));
    }

    public function test_worker_imports_pending_evaluations_without_an_active_session_and_retries_missing_legacy_rows(): void
    {
        $this->registerParticipant();
        DB::table('tms_user_trainings')->insert(['legacy_trs' => 'TRS2', 'emp_no' => 'E1']);
        DB::table('HR_0027')->insert(['TRS' => 'TRS2', 'EmpNo' => 'E1']);
        $missingLegacyRow = array_replace($this->record(10, '2026-07-01 10:00:00', [4]), ['trs' => 'TRS2']);
        $pending = [$missingLegacyRow, $this->record(11, '2026-07-01 10:00:00', [3])];
        $acknowledged = [];

        Http::fake(function (Request $request) use (&$pending, &$acknowledged) {
            if ($request->method() === 'GET') {
                $this->assertStringEndsWith('/observation/records', $request->url());

                return Http::response(['success' => true, 'observations' => $pending]);
            }

            $acknowledged[] = $request->data()['ids'][0];

            return Http::response(['success' => true, 'updated' => 1]);
        });

        $this->artisan('ainedu:sync-observations')->assertFailed();
        $this->assertSame([11], $acknowledged);
        $this->assertEquals(75, DB::table('HR_0027')->where('TRS', 'TRS1')->value('OJT_Score'));
        $this->assertNull(DB::table('HR_0027')->where('TRS', 'TRS2')->value('OJT_Score'));
        $this->assertDatabaseMissing('tms_job_observations', ['ainedu_observation_id' => 10]);

        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS2', 'EmpNo' => 'E1']);
        $pending = [$missingLegacyRow];
        $this->artisan('ainedu:sync-observations')->assertSuccessful();
        $this->assertSame([11, 10], $acknowledged);
        $this->assertEquals(100, DB::connection('sqlsrv')->table('HR_0027')->where('TRS', 'TRS2')->value('OJT_Score'));
    }

    public function test_existing_hg08_worker_imports_ojt_with_the_legacy_sql_server_schema(): void
    {
        $this->registerParticipant();
        Schema::create('migrations', function (Blueprint $table) {
            $table->string('migration');
        });
        Schema::connection('sqlsrv')->table('HR_0027', function (Blueprint $table) {
            $table->dropColumn('OJT_Score');
        });
        Schema::create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('Status');
            $table->date('TSDate');
        });
        DB::table('HR_0026')->insert(['TRS' => 'TRS1', 'Status' => 'CLOSED', 'TSDate' => '2026-01-01']);

        $record = $this->record(12, '2026-07-01 10:00:00', [3, 4]);
        Http::fake([
            '*/observation/records' => Http::response(['success' => true, 'observations' => [$record]]),
            '*/observation/mark-synced' => Http::response(['success' => true, 'updated' => 1]),
        ]);

        $this->artisan('ainedu:sync-attendance')->assertSuccessful();

        $this->assertEquals(87.5, DB::table('HR_0027')->value('OJT_Score'));
        $this->assertSame('C', DB::connection('sqlsrv')->table('HR_0027')->value('Status'));
        Http::assertSentCount(2);
    }

    public function test_hg15_poll_imports_the_portal_result_before_returning_the_score(): void
    {
        $this->registerParticipant();
        Schema::connection('sqlsrv')->create('SY_0055N', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('ProgID');
            $table->string('ALevel');
        });
        DB::connection('sqlsrv')->table('SY_0055N')->insert(['EmpNo' => 'S1', 'ProgID' => 'TEVAL', 'ALevel' => '03']);
        Schema::create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('supercode')->nullable();
        });
        DB::table('SY_0100')->insert([
            ['EmpNo' => 'S1', 'EmpName' => 'Supervisor', 'supercode' => null],
            ['EmpNo' => 'E1', 'EmpName' => 'Trainee', 'supercode' => 'S1'],
        ]);
        Schema::create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->date('TSDate');
            foreach (['TName', 'TrainerType', 'training_type', 'OJTNo', 'methodology'] as $column) {
                $table->string($column)->nullable();
            }
        });
        DB::table('HR_0026')->insert(['TRS' => 'TRS1', 'TSDate' => '2026-07-01', 'training_type' => 'OJT']);
        Schema::table('HR_0027', function (Blueprint $table) {
            $table->decimal('quiz_score', 5, 2)->nullable();
            $table->string('quiz_remarks')->nullable();
            $table->string('verification_status')->nullable();
        });
        Http::fake([
            '*/observation/records' => Http::response(['success' => true, 'observations' => [$this->record(17, '2026-07-01 10:00:00', [4, 3])]]),
            '*/observation/mark-synced' => Http::response(['success' => true, 'updated' => 1]),
        ]);

        $this->actingAs(new User(['EmpNo' => 'S1']));
        foreach (range(1, 2) as $poll) {
            $this->getJson('/supervisor/dashboard/ojt-data')->assertOk()
                ->assertJsonPath('data.0.ojt_score', 87.5)
                ->assertJsonPath('data.0.ojt_status', 'COMPETENT');
        }
        Http::assertSentCount(2);
    }

    public function test_changed_source_record_is_not_acknowledged_on_retry(): void
    {
        $this->registerParticipant();
        $record = $this->record(15, '2026-07-01 10:00:00', [3]);
        $ackCalls = 0;
        Http::fake(function (Request $request) use (&$record, &$ackCalls) {
            if (str_contains($request->url(), '/observation/records')) {
                return Http::response(['success' => true, 'observations' => [$record]]);
            }
            $ackCalls++;
            return Http::response(['success' => false], 500);
        });

        try {
            app(AinEduObservationSyncService::class)->sync('TRS1');
            $this->fail('A failed acknowledgement must be reported.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('acknowledgement failed', $exception->getMessage());
        }
        $record = $this->record(15, '2026-07-01 10:00:00', [4]);
        try {
            app(AinEduObservationSyncService::class)->sync('TRS1');
            $this->fail('A modified source record must not be acknowledged.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('changed after import', $exception->getMessage());
        }
        $this->assertSame(1, $ackCalls);
        $this->assertEquals(75, DB::table('HR_0027')->value('OJT_Score'));
    }
}
