<?php

namespace Tests\Feature;

use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\Api\TmsTeeController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\TrainingReportController;
use App\Http\Middleware\VerifyExternalApiToken;
use App\Mail\TmsTeReminderMail;
use App\Models\User;
use App\Services\AutoSyncMirrorService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Tests\TestCase;

class OperationalSafetyTest extends TestCase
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
            'database.connections.mysql' => $sqlite,
            'database.connections.ainedu' => $sqlite,
            'mail.default' => 'array',
        ]);
        DB::purge('sqlite');
        DB::purge('sqlsrv');
        DB::purge('mysql');
        DB::purge('ainedu');

        Schema::create('migrations', function (Blueprint $table) {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });

        Schema::connection('sqlsrv')->create('SY_0050', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('Pass');
        });
        Schema::connection('sqlsrv')->create('SY_0055N', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('ProgID');
            $table->string('ALevel');
        });
    }

    public function test_credentials_are_exact_and_never_fall_back_to_mysql(): void
    {
        DB::connection('sqlsrv')->table('SY_0050')->insert([
            'EmpNo' => 'E1', 'EmpName' => 'Test', 'Pass' => ' password ',
        ]);
        Schema::connection('mysql')->create('SY_0050', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('Pass');
        });
        DB::connection('mysql')->table('SY_0050')->insert([
            'EmpNo' => 'E2', 'EmpName' => 'Mirror', 'Pass' => 'password',
        ]);

        $provider = Auth::createUserProvider('users');
        $user = $provider->retrieveByCredentials(['EmpNo' => 'E1', 'password' => ' password ']);
        $this->assertTrue($provider->validateCredentials($user, ['password' => ' password ']));
        $this->assertFalse($provider->validateCredentials($user, ['password' => 'password']));
        $this->assertNull($provider->retrieveByCredentials(['EmpNo' => 'E2', 'password' => 'password']));
    }

    public function test_external_api_requires_a_configured_token(): void
    {
        $middleware = new VerifyExternalApiToken;
        $request = Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer configured-token']);
        $next = fn () => response('ok');

        config(['services.ainedu.token' => null]);
        $this->assertSame(503, $middleware->handle($request, $next)->getStatusCode());

        config(['services.ainedu.token' => 'different-token']);
        $this->assertSame(401, $middleware->handle($request, $next)->getStatusCode());

        config(['services.ainedu.token' => 'configured-token']);
        $this->assertSame(200, $middleware->handle($request, $next)->getStatusCode());
    }

    public function test_production_sync_requires_source_credentials(): void
    {
        config(['database.connections.sqlsrv_source.password' => null]);

        $this->artisan('database:sync-production')
            ->expectsOutput('Configure DB_SOURCE_HOST, DB_SOURCE_DATABASE, DB_SOURCE_USERNAME and DB_SOURCE_PASSWORD before syncing.')
            ->assertFailed();
    }

    public function test_ainedu_roster_payload_includes_the_staff_department_and_supervisor_name(): void
    {
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
        });
        Schema::create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
        });
        Schema::connection('sqlsrv')->create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('DeptCode')->nullable();
            $table->string('SuperCode')->nullable();
        });

        DB::table('HR_0027')->insert(['TRS' => 'TRS2600004', 'EmpNo' => '11147']);
        DB::table('SY_0100')->insert(['EmpNo' => '11147', 'EmpName' => 'Mirror Staff']);
        DB::connection('sqlsrv')->table('SY_0100')->insert([
            ['EmpNo' => '11147', 'EmpName' => 'Legacy Staff', 'DeptCode' => 'IT', 'SuperCode' => '01002'],
            ['EmpNo' => '01002', 'EmpName' => 'Assigned Supervisor', 'DeptCode' => null, 'SuperCode' => null],
        ]);

        Http::preventStrayRequests();
        Http::fake(['*/self-attendance/sync-session' => Http::response(['success' => true])]);

        $this->assertTrue(AutoSyncMirrorService::pushSessionRosterToAinEdu('TRS2600004'));
        Http::assertSent(fn ($request) => $request['participants'] === [[
            'emp_no' => '11147',
            'emp_name' => 'Mirror Staff',
            'department' => 'IT',
            'supervisor' => 'Assigned Supervisor',
        ]]);
    }

    public function test_login_rejects_a_user_without_teval_access(): void
    {
        DB::connection('sqlsrv')->table('SY_0050')->insert([
            'EmpNo' => 'E9', 'EmpName' => 'Test', 'Pass' => 'correct',
        ]);

        $this->post('/login', ['username' => 'E9', 'password' => 'correct'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_missing_legacy_access_never_grants_level_four_even_when_offline_flag_is_set(): void
    {
        Cache::put('sqlsrv_offline', true);
        $user = new User(['EmpNo' => 'E3', 'EmpName' => 'Test']);

        $this->assertSame('00', $user->level);
        $this->assertFalse($user->hasPermissionLevel('04'));
        $this->assertFalse($user->hasPermission('training_management'));
    }

    public function test_legacy_access_levels_follow_the_power_hierarchy(): void
    {
        foreach (['01', '02', '03', '04', '05'] as $level) {
            DB::connection('sqlsrv')->table('SY_0055N')->insert([
                'EmpNo' => 'LEVEL'.$level, 'ProgID' => 'TEVAL', 'ALevel' => $level,
            ]);
        }
        $staff = new User(['EmpNo' => 'LEVEL01']);
        $clerk = new User(['EmpNo' => 'LEVEL02']);
        $evaluator = new User(['EmpNo' => 'LEVEL03']);
        $coordinator = new User(['EmpNo' => 'LEVEL04']);
        $auditor = new User(['EmpNo' => 'LEVEL05']);

        $this->assertFalse($staff->hasPermissionLevel('02'));
        $this->assertTrue($clerk->hasPermissionLevel('02'));
        $this->assertTrue($evaluator->hasPermissionLevel('03'));
        $this->assertTrue($coordinator->hasPermissionLevel('03'));
        $this->assertFalse($auditor->hasPermissionLevel('03'));
        $this->assertFalse($coordinator->hasPermissionLevel('00'));
    }

    public function test_mail_keeps_its_intended_recipient(): void
    {
        Mail::raw('Test message', function ($message) {
            $message->to('recipient@example.test')->subject('Test');
        });

        $sent = Mail::mailer()->getSymfonyTransport()->messages()->first();
        $this->assertSame('recipient@example.test', $sent->getOriginalMessage()->getTo()[0]->getAddress());
    }

    public function test_worker_reports_failure_when_sessions_cannot_be_loaded(): void
    {
        $this->artisan('ainedu:sync-attendance')->assertFailed();
    }

    public function test_signature_requires_a_session_and_exact_legacy_password(): void
    {
        $this->postJson('/auth/verify-signature', ['password' => 'correct'])->assertUnauthorized();

        DB::connection('sqlsrv')->table('SY_0050')->insert([
            'EmpNo' => 'E4', 'EmpName' => 'Test', 'Pass' => 'correct',
        ]);
        $this->actingAs(new User(['EmpNo' => 'E4', 'EmpName' => 'Test']));
        $this->postJson('/auth/verify-signature', ['password' => 'incorrect'])->assertForbidden();
        $this->postJson('/auth/verify-signature', ['password' => 'correct'])->assertOk()->assertJson(['success' => true]);
    }

    public function test_level_five_cannot_use_dashboard_preview_or_supervisor_routes(): void
    {
        DB::connection('sqlsrv')->table('SY_0055N')->insert([
            'EmpNo' => 'E5', 'ProgID' => 'TEVAL', 'ALevel' => '05',
        ]);
        $this->actingAs(new User(['EmpNo' => 'E5', 'EmpName' => 'Test']));
        $this->mock(EvaluationController::class)->shouldNotReceive('index');
        $this->mock(UserDashboardController::class)->shouldReceive('index')->twice()->andReturn(response('personal'));
        $this->mock(TrainingReportController::class)->shouldReceive('index')->once()->andReturn(response('report'));

        $this->get('/dashboard?test_level=04')->assertOk()->assertSee('personal');
        $this->get('/admin/dashboard?test_level=04')->assertOk()->assertSee('personal');
        $this->getJson('/supervisor/dashboard')->assertForbidden();
        $this->get('/training/print-on-demand')->assertOk()->assertSee('report');
        $this->post('/training/session/store')->assertForbidden();
    }

    public function test_sync_does_not_acknowledge_attendance_if_legacy_write_fails(): void
    {
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status');
            $table->integer('attended');
            $table->timestamps();
        });
        Schema::connection('sqlsrv')->create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status');
        });
        DB::table('HR_0027')->insert([
            'TRS' => 'TRS1', 'EmpNo' => 'E6', 'Status' => 'OPEN', 'attended' => 0,
        ]);
        Cache::put('ainedu_db_reachable', false);
        Http::fake([
            '*' => Http::response([
                'success' => true,
                'checkins' => [[
                    'id' => 1, 'trs' => 'TRS1', 'emp_no' => 'E6',
                    'checkin_at' => '2026-01-01 10:00:00', 'synced_to_aintims' => 0,
                ]],
                'quizzes' => [],
            ]),
        ]);

        $result = AutoSyncMirrorService::syncAinEduSessionRecords('TRS1');

        $this->assertFalse($result['success']);
        $this->assertSame(0, DB::table('HR_0027')->where('EmpNo', 'E6')->value('attended'));
        Http::assertSentCount(1);
    }

    public function test_sync_reports_a_rejected_acknowledgement_and_preserves_verified_status(): void
    {
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status');
            $table->integer('attended');
            $table->timestamps();
        });
        Schema::create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->integer('Actual')->default(0);
        });
        Schema::connection('sqlsrv')->create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status');
            $table->string('EditUser')->nullable();
            $table->string('EditDate')->nullable();
            $table->string('EditTime')->nullable();
        });
        Schema::connection('sqlsrv')->create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->integer('Actual')->default(0);
        });
        DB::table('HR_0027')->insert(['TRS' => 'TRS2', 'EmpNo' => 'E8', 'Status' => 'VERIFIED', 'attended' => 1]);
        DB::table('HR_0026')->insert(['TRS' => 'TRS2']);
        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS2', 'EmpNo' => 'E8', 'Status' => 'VERIFIED']);
        DB::connection('sqlsrv')->table('HR_0026')->insert(['TRS' => 'TRS2']);
        Cache::put('ainedu_db_reachable', false);
        Http::fake([
            '*/self-attendance/records*' => Http::response([
                'success' => true,
                'checkins' => [[
                    'id' => 2, 'trs' => 'TRS2', 'emp_no' => 'E8',
                    'checkin_at' => '2026-01-01 10:00:00', 'synced_to_aintims' => 0,
                ]],
                'quizzes' => [],
            ]),
            '*/self-attendance/mark-synced' => Http::response(['success' => false], 500),
        ]);

        $result = AutoSyncMirrorService::syncAinEduSessionRecords('TRS2');

        $this->assertFalse($result['success']);
        $this->assertSame('VERIFIED', DB::connection('sqlsrv')->table('HR_0027')->value('Status'));
        Http::assertSentCount(2);

        foreach (['C', 'R'] as $status) {
            DB::table('HR_0027')->update(['Status' => $status, 'attended' => 1]);
            DB::connection('sqlsrv')->table('HR_0027')->update(['Status' => $status]);
            $this->assertFalse(AutoSyncMirrorService::syncAinEduSessionRecords('TRS2')['success']);
            $this->assertSame($status, DB::table('HR_0027')->value('Status'));
            $this->assertSame($status, DB::connection('sqlsrv')->table('HR_0027')->value('Status'));
        }
    }

    public function test_portal_checkins_import_once_and_a_failed_record_does_not_block_the_roster(): void
    {
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status');
            $table->integer('attended');
            $table->timestamps();
        });
        Schema::create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->integer('Actual')->default(0);
        });
        Schema::connection('sqlsrv')->create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status');
            $table->string('EditUser')->nullable();
            $table->string('EditDate')->nullable();
            $table->string('EditTime')->nullable();
        });
        Schema::connection('sqlsrv')->create('HR_0026', function (Blueprint $table) {
            $table->string('TRS');
            $table->integer('Actual')->default(0);
        });
        (require database_path('migrations\\2026_11_29_000001_create_training_attendance_clock_events.php'))->up();
        (require database_path('migrations\\2026_11_29_000002_add_portal_checkin_id_to_attendance_clock_events.php'))->up();
        DB::table('migrations')->insert([
            ['migration' => '2026_11_29_000001_create_training_attendance_clock_events', 'batch' => 1],
            ['migration' => '2026_11_29_000002_add_portal_checkin_id_to_attendance_clock_events', 'batch' => 1],
        ]);
        DB::table('HR_0026')->insert(['TRS' => 'TRS3']);
        DB::connection('sqlsrv')->table('HR_0026')->insert(['TRS' => 'TRS3']);
        DB::table('HR_0027')->insert([
            ['TRS' => 'TRS3', 'EmpNo' => 'MISSING', 'Status' => 'Registered', 'attended' => 0],
            ['TRS' => 'TRS3', 'EmpNo' => 'E8', 'Status' => 'Registered', 'attended' => 0],
        ]);
        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS3', 'EmpNo' => 'E8', 'Status' => 'Registered']);
        Cache::put('ainedu_db_reachable', false);
        config(['services.ainedu.clock_events_enabled' => true, 'services.ainedu.clock_events_token' => 'test-token']);
        Http::fake([
            '*/self-attendance/records*' => Http::response([
                'success' => true,
                'checkins' => [
                    ['id' => 10, 'trs' => 'TRS3', 'emp_no' => 'MISSING', 'checkin_at' => '2026-11-29 08:00:00', 'synced_to_aintims' => 0],
                    ['id' => 11, 'trs' => 'TRS3', 'emp_no' => 'E8', 'checkin_at' => '2026-11-29 09:00:00', 'synced_to_aintims' => 0],
                ],
                'quizzes' => [],
            ]),
            '*/self-attendance/clock-events*' => Http::response([
                'success' => true,
                'events' => [
                    ['trs' => 'TRS3', 'emp_no' => 'MISSING', 'direction' => 'IN', 'scanned_at' => '2026-11-29 08:00:00', 'request_id' => '00000000-0000-4000-8000-000000000001', 'attendance_id' => 10],
                    ['trs' => 'TRS3', 'emp_no' => 'E8', 'direction' => 'IN', 'scanned_at' => '2026-11-29 09:00:00', 'request_id' => '00000000-0000-4000-8000-000000000002', 'attendance_id' => 11],
                    ['trs' => 'TRS3', 'emp_no' => 'E8', 'direction' => 'OUT', 'scanned_at' => '2026-11-29 17:00:00', 'request_id' => '00000000-0000-4000-8000-000000000003', 'attendance_id' => null],
                ],
            ]),
            '*/self-attendance/mark-synced' => Http::response(['success' => true]),
        ]);

        $this->assertFalse(AutoSyncMirrorService::syncAinEduSessionRecords('TRS3')['success']);
        $this->assertFalse(AutoSyncMirrorService::syncAinEduSessionRecords('TRS3')['success']);
        $this->assertEquals(0, DB::table('HR_0027')->where('EmpNo', 'MISSING')->value('attended'));
        $this->assertEquals(1, DB::table('HR_0027')->where('EmpNo', 'E8')->value('attended'));
        $this->assertSame('ATTENDED', DB::connection('sqlsrv')->table('HR_0027')->where('EmpNo', 'E8')->value('Status'));
        $event = DB::table('training_attendance_clock_events')->where('portal_checkin_id', 11)->sole();
        $this->assertSame('IN', $event->direction);
        $this->assertSame('2026-11-29 09:00:00', $event->scanned_at);
        $this->assertEquals(11, $event->portal_checkin_id);
        $this->assertSame(2, DB::table('training_attendance_clock_events')->count());
        $this->assertSame('OUT', DB::table('training_attendance_clock_events')->where('request_id', '00000000-0000-4000-8000-000000000003')->value('direction'));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/self-attendance/mark-synced')
            && $request['checkin_ids'] === [11]);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/self-attendance/clock-events')
            && $request->hasHeader('X-API-Token', 'test-token'));

        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS3', 'EmpNo' => 'MISSING', 'Status' => 'Registered']);
        $this->assertTrue(AutoSyncMirrorService::syncAinEduSessionRecords('TRS3')['success']);
        $this->assertEquals(10, DB::table('training_attendance_clock_events')->where('emp_no', 'MISSING')->value('portal_checkin_id'));
        $this->assertCount(3, Http::recorded(fn ($request) => str_contains($request->url(), '/self-attendance/clock-events')));
    }

    public function test_tee_is_scheduled_before_reminders_but_cannot_be_completed_before_six_months(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 16)->startOfDay());

        Schema::create('tms_training_modules', function (Blueprint $table) {
            $table->id();
            $table->boolean('tee_required');
            $table->integer('tee_due_days');
            $table->softDeletes();
        });
        Schema::create('tms_training_sessions', function (Blueprint $table) {
            $table->id();
            $table->integer('module_id');
            $table->softDeletes();
        });
        Schema::create('tms_user_trainings', function (Blueprint $table) {
            $table->id();
            $table->integer('session_id');
            $table->string('emp_no');
            $table->string('legacy_trs');
            $table->string('overall_status');
            $table->dateTime('completion_date');
            $table->softDeletes();
        });
        Schema::create('tms_tee_evaluations', function (Blueprint $table) {
            $table->id();
            $table->integer('user_training_id');
            $table->string('supervisor_emp_no');
            $table->string('supervisor_name');
            $table->string('supervisor_email')->nullable();
            $table->date('due_date');
            $table->string('status');
            $table->integer('reminders_sent');
            $table->dateTime('reminder_sent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::connection('sqlsrv')->create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('DirectSupervisor')->nullable();
            $table->string('DirectSupervisorEmail')->nullable();
            $table->string('Email')->nullable();
        });
        DB::connection('sqlsrv')->table('SY_0100')->insert([
            ['EmpNo' => 'E7', 'EmpName' => 'Trainee', 'DirectSupervisor' => 'S1', 'DirectSupervisorEmail' => 's@example.test', 'Email' => null],
            ['EmpNo' => 'S1', 'EmpName' => 'Supervisor', 'DirectSupervisor' => null, 'DirectSupervisorEmail' => null, 'Email' => 's@example.test'],
        ]);
        DB::table('tms_training_modules')->insert(['id' => 1, 'tee_required' => true, 'tee_due_days' => 60]);
        DB::table('tms_training_sessions')->insert(['id' => 1, 'module_id' => 1]);
        DB::table('tms_user_trainings')->insert([
            'id' => 1, 'session_id' => 1, 'emp_no' => 'E7', 'legacy_trs' => 'TRS7',
            'overall_status' => 'PASSED', 'completion_date' => '2026-01-31 12:00:00',
        ]);

        $this->artisan('tms:trigger-tee')->assertSuccessful();
        $this->assertSame(0, DB::table('tms_tee_evaluations')->count());
        $this->travel(1)->days();
        $this->artisan('tms:trigger-tee')->assertSuccessful();
        $this->assertSame('2026-07-31', \Carbon\Carbon::parse(DB::table('tms_tee_evaluations')->value('due_date'))->toDateString());
        $this->artisan('tms:trigger-tee')->assertSuccessful();
        $this->assertSame(1, DB::table('tms_tee_evaluations')->count());
        Mail::fake();
        $this->artisan('tms:send-tee-reminders')->assertSuccessful();
        $this->artisan('tms:send-tee-reminders')->assertSuccessful();
        Mail::assertQueued(TmsTeReminderMail::class, 1);
        $response = app(TmsTeeController::class)->evaluate(Request::create('/'), 1);
        $this->assertSame(422, $response->getStatusCode());
    }
}
