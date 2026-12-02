<?php

namespace Tests\Feature;

use App\Http\Controllers\TrainingReportController;
use App\Models\User;
use App\Services\OrganizationHierarchyService;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Hgr1GmpMatrixTest extends TestCase
{
    public function test_report_filters_render_shared_hierarchy_codes_without_duplicate_labels(): void
    {
        $this->view('evaluations.reports.partials.filter_bar', [
            'divisions' => [(object) ['CODE' => 'IFT', 'DESCRIPT' => 'IFT - IT']],
            'departments' => [(object) ['CODE' => 'IFS', 'DESCRIPT' => 'IFS - Software']],
            'sections' => [],
        ])
            ->assertSee('<option value="IFT">IFT - IT</option>', false)
            ->assertSee('<option value="IFS">IFS - Software</option>', false)
            ->assertDontSee('IFS - IFS - Software');
    }

    public function test_matrix_visibility_requires_the_existing_matrix_permissions(): void
    {
        Cache::put(OrganizationHierarchyService::CACHE_KEY, [
            'divisions' => [], 'departments' => [], 'sections' => [],
            'divToDept' => [], 'deptToSec' => [], 'divSecMap' => [],
        ]);

        foreach ([['04', true, true], ['05', false, false], ['01', true, false]] as [$level, $permission, $expected]) {
            $user = Mockery::mock(User::class)->makePartial();
            $user->shouldReceive('getALevel')->with('TEVAL')->andReturn($level);
            $user->shouldReceive('hasPermission')->with('training_management')->andReturn($permission);
            $this->actingAs($user);

            $view = app(TrainingReportController::class)->index(request());
            $this->assertSame($expected, $view->getData()['canViewGmpMatrix']);
        }
    }

    public function test_matrix_catalog_entry_is_shown_only_when_authorized(): void
    {
        $this->view('evaluations.reports.partials.catalog_sidebar', ['canViewGmpMatrix' => true])
            ->assertSee('GMP &amp; Audit Compliances', false)
            ->assertSee('gmp_qualification_matrix')
            ->assertSee('12 REPORTS');

        $this->view('evaluations.reports.partials.catalog_sidebar', ['canViewGmpMatrix' => false])
            ->assertDontSee('gmp_qualification_matrix')
            ->assertSee('11 REPORTS');
    }

    public function test_matrix_routes_remain_restricted_to_training_management(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->with('training_management')->andReturn(false);
        $this->actingAs($user);

        $this->get(route('training.gmp_matrix', ['embedded' => 1]))->assertForbidden();
        $this->withoutExceptionHandling();
        try {
            $this->getJson(route('api.training.gmp_matrix_data'));
            $this->fail('The matrix data route accepted an unauthorized request.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_embedded_matrix_includes_its_own_export_and_print_controls(): void
    {
        request()->query->set('embedded', '1');

        $this->view('evaluations.gmp_matrix', ['hierarchy' => []])
            ->assertSee('matrix-embedded-actions')
            ->assertSee('id="btn-export-csv"', false)
            ->assertSee('id="btn-print-matrix"', false)
            ->assertSee('id="btn-generate-matrix"', false)
            ->assertDontSee('GMP Training Qualification Matrix (Competency Grid)');
    }
}
