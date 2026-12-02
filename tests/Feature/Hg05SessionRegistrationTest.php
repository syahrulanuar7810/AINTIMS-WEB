<?php

namespace Tests\Feature;

use App\Models\LocalTraining;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Hg05SessionRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $sqlite = array_replace(config('database.connections.sqlite'), ['url' => null, 'database' => ':memory:']);
        config(['database.default' => 'mysql', 'database.connections.mysql' => $sqlite, 'database.connections.sqlsrv' => $sqlite]);
        DB::purge('mysql');
        DB::purge('sqlsrv');

        foreach (['mysql', 'sqlsrv'] as $connection) {
            $this->table('HR_0026', [
                'TRS', 'TName', 'TSDate', 'TEDate', 'TSTime', 'TETime', 'Venue', 'TrainerType', 'Trainer', 'Target',
                'Register', 'Actual', 'Status', 'OJTNo', 'AddUser', 'EditUser', 'TEE_Status', 'methodology',
                'training_type', 'training_category', 'delivery_mode', 'required_form_code', 'BudgetCategory',
                'TrainerFee', 'created_at', 'updated_at', 'deleted_at',
            ], $connection);
            $this->table('HR_0027', ['TRS', 'EmpNo', 'Status', 'attended', 'OJT_Score', 'AddUser', 'AddDate', 'AddTime', 'created_at', 'updated_at'], $connection);
            $this->table('SY_0040', ['MSYO', 'KEYCD1', 'MSEQ', 'KEYCD2', 'LOCK', 'LOCKBY'], $connection);
            DB::connection($connection)->table('SY_0040')->insert([
                'MSYO' => 'Training Session', 'KEYCD1' => date('y'), 'MSEQ' => 0, 'KEYCD2' => 'TRS',
            ]);
        }
        $this->table('SY_0055N', ['EmpNo', 'ProgID', 'ALevel'], 'sqlsrv');
        DB::connection('sqlsrv')->table('SY_0055N')->insert(['EmpNo' => 'E0', 'ProgID' => 'TEVAL', 'ALevel' => '04']);
        $this->actingAs(new User(['EmpNo' => 'E0', 'EmpName' => 'Coordinator']));

        $this->table('IN_0150A', ['TopicNo', 'Topic']);
        $this->table('IN_0150H', ['TopicNo', 'OJTCodeNo']);
        $this->table('IN_0150F', ['TopicNo', 'SOPNo']);
        $this->table('IN_0150', ['TopicNo', 'Topic', 'deleted_at']);
        $this->table('te_0001', ['refnum', 'empno', 'topic', 'entryin', 'status', 'tresult', 'deleted_at']);
        $this->table('SY_0050', ['EmpNo', 'EmpName']);
        $this->table('external_trainers', ['name', 'salutation', 'field', 'created_at', 'updated_at']);
        $this->table('venues', ['name', 'created_at', 'updated_at']);
    }

    private function table(string $name, array $columns, string $connection = 'mysql'): void
    {
        Schema::connection($connection)->create($name, function (Blueprint $table) use ($columns) {
            foreach ($columns as $column) $table->string($column)->nullable();
        });
    }

    private function save(array $fields)
    {
        return LocalTraining::withoutEvents(fn () => $this->postJson(route('training.session.store_hg05'), $fields + [
            'TRS' => 'NEW', 'TName' => 'Free-text title', 'TSDate' => '2026-11-20', 'TEDate' => '2026-11-20',
            'Target' => 5, 'TrainingType' => 'SKILL', 'TEERequired' => 'NO', 'TrainerType' => 'INTERNAL',
            'participants' => [], 'removed_participants' => [],
        ]));
    }

    public function test_skill_gets_a_trs_and_saves_trainer_types_independently_of_tee(): void
    {
        $internal = $this->save(['TEERequired' => 'YES', 'TrainerEmpNo' => 'C1234', 'OJTNo' => 'STALE'])->assertOk();
        $external = $this->save(['TrainerType' => 'EXI', 'TrainerNameExt' => 'Guest Presenter', 'TrainerSalutation' => 'Dr'])->assertOk();

        $this->assertNotSame($internal->json('trs'), $external->json('trs'));
        $this->assertDatabaseHas('HR_0026', [
            'TRS' => $internal->json('trs'), 'training_type' => 'SKILL', 'TName' => 'FREE-TEXT TITLE',
            'OJTNo' => null, 'TrainerType' => 'IN', 'Trainer' => 'C1234', 'TEE_Status' => 'Yes',
        ]);
        $this->assertDatabaseHas('HR_0026', [
            'TRS' => $external->json('trs'), 'training_type' => 'SKILL', 'TrainerType' => 'EXI', 'Trainer' => 'DR GUEST PRESENTER',
        ]);
    }

    public function test_ojt_catalog_filters_by_sop_and_saves_a_master_topic_without_an_ojt_code(): void
    {
        DB::table('IN_0150A')->insert([
            ['TopicNo' => 'TR1000', 'Topic' => 'Pump Maintenance'],
            ['TopicNo' => 'TR1001', 'Topic' => 'Valve Maintenance'],
        ]);
        DB::table('IN_0150F')->insert(['TopicNo' => 'TR1000', 'SOPNo' => 'SOP-700']);
        DB::table('IN_0150H')->insert(['TopicNo' => 'TR1001', 'OJTCodeNo' => 'OJT-700']);

        $this->getJson(route('api.training.available_topics', [
            'catalog' => 'hg05', 'selection' => 'SOPNO', 'sop' => 'SOP-700', 'search' => 'maintenance',
        ]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.TopicNo', 'TR1000');
        $this->save(['TrainingType' => 'OJT', 'TopicNo' => 'TR1000', 'OJTNo' => 'OJT-700'])->assertUnprocessable();
        $saved = $this->save(['TrainingType' => 'OJT', 'TopicNo' => 'TR1000'])->assertOk();
        $this->assertDatabaseHas('HR_0026', [
            'TRS' => $saved->json('trs'), 'training_type' => 'OJT', 'OJTNo' => 'TR1000', 'TName' => 'PUMP MAINTENANCE',
        ]);
    }

    public function test_edit_preserves_attendance_assessment_and_registration_added_since_opening_the_form(): void
    {
        $trs = $this->save(['participants' => ['E1', 'E2']])->assertOk()->json('trs');
        DB::table('HR_0027')->where(['TRS' => $trs, 'EmpNo' => 'E1'])->update(['Status' => 'Attended', 'attended' => 1, 'OJT_Score' => 88]);
        DB::table('HR_0027')->insert(['TRS' => $trs, 'EmpNo' => 'E3', 'Status' => 'Registered']);
        DB::connection('sqlsrv')->table('HR_0027')->where(['TRS' => $trs, 'EmpNo' => 'E1'])->update(['Status' => 'Verified', 'OJT_Score' => 88]);
        DB::table('te_0001')->insert(['empno' => 'E1', 'topic' => 'FREE-TEXT TITLE', 'entryin' => '2026-11-20', 'status' => 'Completed', 'tresult' => 'Pass']);

        $this->save(['TRS' => $trs, 'TName' => 'Updated Title', 'participants' => ['E1', 'E4'], 'removed_participants' => ['E2']])
            ->assertOk()->assertJsonPath('trs', $trs);

        $this->assertDatabaseHas('HR_0027', ['TRS' => $trs, 'EmpNo' => 'E1', 'Status' => 'Attended', 'attended' => 1, 'OJT_Score' => 88]);
        $this->assertDatabaseHas('HR_0027', ['TRS' => $trs, 'EmpNo' => 'E1', 'Status' => 'Verified', 'OJT_Score' => 88], 'sqlsrv');
        $this->assertDatabaseMissing('HR_0027', ['TRS' => $trs, 'EmpNo' => 'E2']);
        $this->assertDatabaseHas('HR_0027', ['TRS' => $trs, 'EmpNo' => 'E3']);
        $this->assertDatabaseHas('HR_0027', ['TRS' => $trs, 'EmpNo' => 'E4', 'Status' => 'Registered']);
        $this->assertDatabaseHas('te_0001', ['empno' => 'E1', 'status' => 'Completed', 'tresult' => 'Pass']);
    }
}
