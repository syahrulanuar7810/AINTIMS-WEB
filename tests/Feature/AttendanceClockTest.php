<?php

namespace Tests\Feature;

use App\Services\Training\AttendanceClockService;
use App\Http\Controllers\TrainingAttendanceController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceClockTest extends TestCase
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

        Schema::create('HR_0026', function (Blueprint $table) {
            $table->string('TRS')->primary();
            $table->string('TName')->nullable();
            $table->string('Status')->default('OPEN');
            $table->integer('Actual')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('migrations', function (Blueprint $table) {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status')->nullable();
            $table->boolean('attended')->default(false);
            $table->timestamps();
            $table->primary(['TRS', 'EmpNo']);
        });
        Schema::create('SY_0100', function (Blueprint $table) {
            $table->string('EmpNo');
            $table->string('EmpName');
            $table->string('Dept')->nullable();
        });
        Schema::connection('sqlsrv')->create('HR_0026', function (Blueprint $table) {
            $table->string('TRS')->primary();
            $table->string('Status')->default('OPEN');
            $table->integer('Actual')->default(0);
        });
        $this->createLegacyParticipants();

        $migration = require database_path('migrations\\2026_11_29_000001_create_training_attendance_clock_events.php');
        $migration->up();
        DB::table('migrations')->insert(['migration' => '2026_11_29_000001_create_training_attendance_clock_events', 'batch' => 1]);
        DB::table('HR_0026')->insert(['TRS' => 'TRS1', 'TName' => 'Training']);
        DB::connection('sqlsrv')->table('HR_0026')->insert(['TRS' => 'TRS1']);
        DB::table('SY_0100')->insert(['EmpNo' => 'E1', 'EmpName' => 'Employee One', 'Dept' => 'IT']);
    }

    private function createLegacyParticipants(): void
    {
        Schema::connection('sqlsrv')->create('HR_0027', function (Blueprint $table) {
            $table->string('TRS');
            $table->string('EmpNo');
            $table->string('Status')->nullable();
            $table->string('Registered')->nullable();
            $table->string('EditUser')->nullable();
            $table->string('EditDate')->nullable();
            $table->string('EditTime')->nullable();
        });
    }

    private function participant(string $localStatus = 'Registered', bool $attended = false, string $legacyStatus = 'Registered'): object
    {
        DB::table('HR_0027')->insert(['TRS' => 'TRS1', 'EmpNo' => 'E1', 'Status' => $localStatus, 'attended' => $attended]);
        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS1', 'EmpNo' => 'E1', 'Status' => $legacyStatus]);
        return DB::table('HR_0027')->first();
    }

    private function clockFields(): array
    {
        $state = app(AttendanceClockService::class)->todayState('TRS1', (object) ['EmpNo' => 'E1']);
        return [
            'clock_date' => $state['date'],
            'expected_direction' => $state['direction'],
            'expected_last_event_id' => $state['last_event_id'],
        ];
    }

    public function test_scans_alternate_and_retry_does_not_create_an_extra_event(): void
    {
        $participant = $this->participant();
        $service = app(AttendanceClockService::class);
        $requestId = (string) Str::uuid();
        $first = $service->record('TRS1', $participant, $requestId);
        $this->assertSame('IN', $first->direction);
        $this->assertTrue((bool) $first->legacy_sync_pending);
        $service->syncLegacy($first);
        $this->assertSame('ATTENDED', DB::connection('sqlsrv')->table('HR_0027')->value('Status'));

        $this->assertSame($first->id, $service->record('TRS1', $participant, $requestId)->id);
        foreach (['OUT', 'IN', 'OUT', 'IN'] as $direction) {
            $this->assertSame($direction, $service->record('TRS1', $participant, (string) Str::uuid())->direction);
        }
        $this->assertSame(5, DB::table('training_attendance_clock_events')->count());
        $this->assertSame(1, DB::table('HR_0026')->value('Actual'));
    }

    public function test_late_imported_clock_in_does_not_override_a_newer_clock_out(): void
    {
        $participant = $this->participant();
        $this->travelTo(now()->setTime(9, 0));
        $service = app(AttendanceClockService::class);
        $service->record('TRS1', $participant, (string) Str::uuid());
        $this->travelTo(now()->setTime(10, 0));
        $service->record('TRS1', $participant, (string) Str::uuid());
        DB::table('training_attendance_clock_events')->insert([
            'trs' => 'TRS1', 'participant_trs' => 'TRS1', 'emp_no' => 'E1',
            'direction' => 'IN', 'scanned_at' => now()->setTime(8, 0),
            'request_id' => (string) Str::uuid(), 'legacy_sync_pending' => false,
        ]);

        $this->assertSame('IN', $service->todayState('TRS1', $participant)['direction']);
    }

    public function test_clock_history_reports_missing_portal_migration_then_returns_imported_events(): void
    {
        $controller = app(TrainingAttendanceController::class);
        $this->assertSame(503, $controller->clockEvents('TRS1')->getStatusCode());

        (require database_path('migrations\\2026_11_29_000002_add_portal_checkin_id_to_attendance_clock_events.php'))->up();
        DB::table('migrations')->insert(['migration' => '2026_11_29_000002_add_portal_checkin_id_to_attendance_clock_events', 'batch' => 1]);
        DB::table('training_attendance_clock_events')->insert([
            'trs' => 'TRS1', 'participant_trs' => 'TRS1', 'emp_no' => 'E1',
            'direction' => 'IN', 'scanned_at' => '2026-11-29 08:15:00',
            'request_id' => (string) Str::uuid(), 'legacy_sync_pending' => false,
            'portal_checkin_id' => 42,
        ]);
        $response = $controller->clockEvents('TRS1');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('29/11/2026 08:15:00', $response->getData(true)['events'][0]['time']);
    }

    public function test_portal_clock_events_reuse_checkin_and_import_clock_out_idempotently(): void
    {
        $this->participant();
        (require database_path('migrations\\2026_11_29_000002_add_portal_checkin_id_to_attendance_clock_events.php'))->up();
        DB::table('training_attendance_clock_events')->insert([
            'trs' => 'TRS1', 'participant_trs' => 'TRS1', 'emp_no' => 'E1', 'direction' => 'IN',
            'scanned_at' => '2026-11-29 08:00:00', 'request_id' => (string) Str::uuid(),
            'legacy_sync_pending' => false, 'portal_checkin_id' => 42,
        ]);
        $in = [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'direction' => 'IN',
            'scanned_at' => '2026-11-29 08:00:00', 'request_id' => (string) Str::uuid(),
            'attendance_id' => 42,
        ];
        $out = [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'direction' => 'OUT',
            'scanned_at' => '2026-11-29 17:00:00', 'request_id' => (string) Str::uuid(),
            'attendance_id' => null,
        ];
        $service = app(AttendanceClockService::class);
        $service->importPortalEvent('TRS1', $in);
        $service->importPortalEvent('TRS1', $out);
        $service->importPortalEvent('TRS1', $in);
        $service->importPortalEvent('TRS1', $out);
        $this->assertSame(2, DB::table('training_attendance_clock_events')->count());
        $this->assertSame('OUT', DB::table('training_attendance_clock_events')->where('request_id', $out['request_id'])->value('direction'));
        $this->assertSame('Registered', DB::table('HR_0027')->value('Status'));

        $this->expectException(\RuntimeException::class);
        $out['direction'] = 'IN';
        $service->importPortalEvent('TRS1', $out);
    }

    public function test_portal_clock_in_waits_for_its_associated_checkin(): void
    {
        $this->participant();
        (require database_path('migrations\\2026_11_29_000002_add_portal_checkin_id_to_attendance_clock_events.php'))->up();
        $this->expectException(\RuntimeException::class);
        app(AttendanceClockService::class)->importPortalEvent('TRS1', [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'direction' => 'IN',
            'scanned_at' => '2026-11-29 08:00:00', 'request_id' => (string) Str::uuid(),
            'attendance_id' => 42,
        ]);
    }

    public function test_historical_attendance_starts_a_new_day_with_in_and_preserves_verification(): void
    {
        $participant = $this->participant('VERIFIED', true, 'VERIFIED');
        $event = app(AttendanceClockService::class)->record('TRS1', $participant, (string) Str::uuid());

        $this->assertSame('IN', $event->direction);
        $this->assertSame(1, DB::table('training_attendance_clock_events')->count());
        $this->assertSame('VERIFIED', DB::table('HR_0027')->value('Status'));
    }

    public function test_legacy_attendance_is_preserved_when_the_local_mirror_is_stale(): void
    {
        $participant = $this->participant('Registered', false, 'ATTENDED');
        $event = app(AttendanceClockService::class)->record('TRS1', $participant, (string) Str::uuid());
        $this->assertSame('IN', $event->direction);
        $this->assertFalse((bool) $event->legacy_sync_pending);
        $this->assertEquals(1, DB::table('HR_0027')->value('attended'));
    }

    public function test_legacy_registered_yes_does_not_trigger_first_attendance_sync_again(): void
    {
        $participant = $this->participant();
        DB::connection('sqlsrv')->table('HR_0027')->update(['Registered' => 'YES']);
        $event = app(AttendanceClockService::class)->record('TRS1', $participant, (string) Str::uuid());
        $this->assertSame('IN', $event->direction);
        $this->assertFalse((bool) $event->legacy_sync_pending);
    }

    public function test_failed_legacy_sync_remains_pending_and_can_be_retried(): void
    {
        $participant = $this->participant();
        $service = app(AttendanceClockService::class);
        $event = $service->record('TRS1', $participant, (string) Str::uuid());
        Schema::connection('sqlsrv')->drop('HR_0027');
        $this->assertFalse($service->syncPending());
        $this->assertSame(1, DB::table('training_attendance_clock_events')->where('legacy_sync_pending', true)->count());

        $this->createLegacyParticipants();
        DB::connection('sqlsrv')->table('HR_0027')->insert(['TRS' => 'TRS1', 'EmpNo' => 'E1', 'Status' => 'Registered']);
        $this->assertTrue($service->syncPending());
        $this->assertSame('ATTENDED', DB::connection('sqlsrv')->table('HR_0027')->value('Status'));
        $this->assertSame(0, DB::table('training_attendance_clock_events')->where('legacy_sync_pending', true)->count());
    }

    public function test_retry_does_not_overwrite_a_later_legacy_verification(): void
    {
        $participant = $this->participant();
        $service = app(AttendanceClockService::class);
        $event = $service->record('TRS1', $participant, (string) Str::uuid());
        DB::connection('sqlsrv')->table('HR_0027')->update([
            'Status' => 'VERIFIED', 'EditUser' => 'TRAINER', 'EditTime' => '15:30:00',
        ]);
        $service->syncLegacy($event);
        $legacy = DB::connection('sqlsrv')->table('HR_0027')->first();
        $this->assertSame('VERIFIED', $legacy->Status);
        $this->assertSame('TRAINER', $legacy->EditUser);
        $this->assertSame('15:30:00', $legacy->EditTime);
        $this->assertSame(0, DB::table('training_attendance_clock_events')->where('legacy_sync_pending', true)->count());
    }

    public function test_direct_clock_request_rejects_an_unregistered_employee(): void
    {
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TRS1',
            'emp_no' => 'E1',
            'request_id' => (string) Str::uuid(),
        ] + $this->clockFields())->assertForbidden();
        $this->assertSame(0, DB::table('training_attendance_clock_events')->count());
    }

    public function test_registration_in_a_different_session_does_not_authorize_a_scan(): void
    {
        DB::table('HR_0027')->insert(['TRS' => 'TEE1', 'EmpNo' => 'E1', 'Status' => 'Registered']);
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid(),
        ] + $this->clockFields())->assertForbidden();
        $this->assertSame(0, DB::table('training_attendance_clock_events')->count());
    }

    public function test_tee_session_does_not_resolve_to_a_trs_with_the_same_digits(): void
    {
        $this->participant();
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TEE1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid(),
        ] + $this->clockFields())->assertNotFound();
        $this->assertSame(0, DB::table('training_attendance_clock_events')->count());
    }

    public function test_scan_saved_before_legacy_failure_is_reported_as_pending_and_retried(): void
    {
        $participant = $this->participant();
        $requestId = (string) Str::uuid();
        app(AttendanceClockService::class)->record('TRS1', $participant, $requestId);
        Schema::connection('sqlsrv')->drop('HR_0027');
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => $requestId,
        ] + $this->clockFields())->assertOk()->assertJsonPath('details.direction', 'IN')->assertJsonPath('legacy_sync_pending', true);
        $this->assertSame(1, DB::table('training_attendance_clock_events')->count());
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid(),
        ] + $this->clockFields())->assertOk()->assertJsonPath('details.direction', 'OUT')->assertJsonPath('legacy_sync_pending', true);
    }

    public function test_direct_clock_request_returns_the_recorded_direction_and_server_time(): void
    {
        $this->participant('VERIFIED', true, 'VERIFIED');
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(12, 30, 0));
        $request = ['trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid()] + $this->clockFields();
        $this->postJson('/public/qr-attendance/checkin', $request)
            ->assertOk()->assertJsonPath('details.direction', 'IN')
            ->assertJsonPath('details.time', '29/11/2026 12:30:00');
        $this->postJson('/public/qr-attendance/checkin', $request)
            ->assertOk()->assertJsonPath('details.direction', 'IN');
        $this->assertSame(1, DB::table('training_attendance_clock_events')->count());
    }

    public function test_previously_attended_staff_can_verify_and_new_attendance_syncs_through_the_endpoint(): void
    {
        $this->participant();
        $firstId = (string) Str::uuid();
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => $firstId,
        ] + $this->clockFields())->assertOk()->assertJsonPath('details.direction', 'IN')->assertJsonPath('legacy_sync_pending', false);
        $this->assertSame('ATTENDED', DB::connection('sqlsrv')->table('HR_0027')->value('Status'));
        $this->postJson('/public/qr-attendance/verify', ['trs' => 'TRS1', 'emp_no' => 'E1'])
            ->assertOk()->assertJsonPath('registered', true);
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid(),
        ] + $this->clockFields())->assertOk()->assertJsonPath('details.direction', 'OUT');
    }

    public function test_verification_reports_todays_latest_clock_in_and_resets_the_next_day(): void
    {
        $participant = $this->participant();
        $service = app(AttendanceClockService::class);
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(8, 0));
        $event = $service->record('TRS1', $participant, (string) Str::uuid());
        $this->travelTo(now()->setTime(17, 0));
        $this->postJson('/public/qr-attendance/verify', ['trs' => 'TRS1', 'emp_no' => 'E1'])
            ->assertOk()->assertJsonPath('clock.direction', 'OUT')
            ->assertJsonPath('clock.clock_in_time', '8:00 am')
            ->assertJsonPath('clock.last_event_id', (string) $event->id);
        $out = ['trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid()] + $this->clockFields();
        $this->postJson('/public/qr-attendance/checkin', $out)->assertOk()->assertJsonPath('details.direction', 'OUT');
        $this->postJson('/public/qr-attendance/verify', ['trs' => 'TRS1', 'emp_no' => 'E1'])
            ->assertJsonPath('clock.direction', 'IN')->assertJsonPath('clock.clock_in_time', null);

        $this->travelTo(now()->addDay()->setTime(8, 0));
        $this->postJson('/public/qr-attendance/verify', ['trs' => 'TRS1', 'emp_no' => 'E1'])
            ->assertJsonPath('clock.direction', 'IN')->assertJsonPath('clock.last_event_id', null);
        $this->postJson('/public/qr-attendance/checkin', [
            'trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid(),
        ] + $this->clockFields())->assertOk()->assertJsonPath('details.direction', 'IN');
    }

    public function test_stale_confirmation_is_rejected_but_a_recorded_request_can_be_retried(): void
    {
        $this->participant();
        $request = ['trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid()] + $this->clockFields();
        $this->postJson('/public/qr-attendance/checkin', $request)->assertOk()->assertJsonPath('details.direction', 'IN');
        $this->postJson('/public/qr-attendance/checkin', $request)->assertOk()->assertJsonPath('details.direction', 'IN');
        $request['request_id'] = (string) Str::uuid();
        $this->postJson('/public/qr-attendance/checkin', $request)
            ->assertStatus(409)->assertJsonPath('code', 'CLOCK_STATE_CHANGED');
        $this->assertSame(1, DB::table('training_attendance_clock_events')->count());
    }

    public function test_confirmation_from_before_midnight_requires_reverification(): void
    {
        $this->participant();
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(23, 59, 59));
        $request = ['trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid()] + $this->clockFields();
        $this->travelTo(now()->addSecond());
        $this->postJson('/public/qr-attendance/checkin', $request)->assertStatus(409);
        $this->assertSame(0, DB::table('training_attendance_clock_events')->count());
    }

    public function test_form_encoded_first_scan_accepts_an_empty_last_event_id(): void
    {
        $this->participant();
        $request = ['trs' => 'TRS1', 'emp_no' => 'E1', 'request_id' => (string) Str::uuid()] + $this->clockFields();
        $request['expected_last_event_id'] = '';
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/public/qr-attendance/checkin', $request)
            ->assertOk()->assertJsonPath('details.direction', 'IN');
    }

    public function test_verification_reports_when_clock_history_is_unavailable(): void
    {
        $this->participant();
        Schema::drop('training_attendance_clock_events');
        $this->postJson('/public/qr-attendance/verify', ['trs' => 'TRS1', 'emp_no' => 'E1'])
            ->assertStatus(503)->assertJsonPath('success', false);
    }
}
