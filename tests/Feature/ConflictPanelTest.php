<?php

namespace Tests\Feature;

use App\Services\ScheduleConflictService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class ConflictPanelTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_report_lists_clashes_with_exact_dates(): void
    {
        $tech = $this->makeTechnician();
        $this->makeManager();
        $this->makeAssignment($tech, $this->makeSite('Lembaga Pelabuhan Klang'), '2027-02-25', '2027-03-02');
        $this->makeLeave($tech, '2027-03-04', '2027-03-04', 'approved');

        $report = app(ScheduleConflictService::class)->report($tech, '2027-03-01', '2027-03-07');

        $this->assertCount(2, $report['clashes']);
        $this->assertSame(['type' => 'assignment', 'label' => 'Assignment at Lembaga Pelabuhan Klang', 'start' => '2027-03-01', 'end' => '2027-03-02'], $report['clashes'][0]);
        $this->assertSame('leave', $report['clashes'][1]['type']);
        $this->assertSame('2027-03-04', $report['clashes'][1]['start']);
    }

    public function test_report_builds_runs_and_free_windows(): void
    {
        $tech = $this->makeTechnician();
        $this->makeManager();
        $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-02');
        $this->makeLeave($tech, '2027-03-05', '2027-03-05', 'approved');

        $report = app(ScheduleConflictService::class)->report($tech, '2027-03-01', '2027-03-07');

        $this->assertSame([true, false, true, false], array_column($report['runs'], 'clash'));
        $this->assertSame([2, 2, 1, 2], array_column($report['runs'], 'days'));
        $this->assertSame([
            ['start' => '2027-03-03', 'end' => '2027-03-04', 'days' => 2],
            ['start' => '2027-03-06', 'end' => '2027-03-07', 'days' => 2],
        ], $report['free']);
        $this->assertTrue($report['has_site_overlap']);
        $this->assertTrue($report['has_leave']);
    }

    public function test_report_is_null_without_clashes(): void
    {
        $this->assertNull(app(ScheduleConflictService::class)->report($this->makeTechnician(), '2027-03-01', '2027-03-05'));
    }

    public function test_report_ignores_the_assignment_being_replaced(): void
    {
        $tech = $this->makeTechnician();
        $this->makeManager();
        $a = $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-05');
        $this->assertNull(app(ScheduleConflictService::class)->report($tech, '2027-03-01', '2027-03-05', $a->id));
    }

    public function test_panel_is_shown_on_the_form_with_free_day_buttons(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $this->makeLeave($tech, '2027-03-03', '2027-03-03', 'approved');

        $this->actingAs($manager)->from('/manager/schedule/new')
            ->post('/manager/schedule', $this->assignmentPayload($tech, $site, '2027-03-01', '2027-03-05'))
            ->assertRedirect('/manager/schedule/new');

        $this->actingAs($manager)->get('/manager/schedule/new')->assertOk()
            ->assertSee('Where the proposed dates clash')
            ->assertSee('Approved annual leave')
            ->assertSee('Days that are free for this technician')
            ->assertSee('2 d free')
            ->assertSee('data-free="2027-03-01|2027-03-02"', false)
            ->assertSee('Press Save to run the checks again')
            ->assertDontSee('Save anyway'); // leave only: no confirmation offered
    }

    public function test_old_input_is_kept_after_refusal(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-03', '2027-03-03', 'approved');

        $this->actingAs($manager)->from('/manager/schedule/new')
            ->post('/manager/schedule', $this->assignmentPayload($tech, $this->makeSite(), '2027-03-01', '2027-03-05', ['notes' => 'Keep this note']));
        $this->actingAs($manager)->get('/manager/schedule/new')->assertSee('Keep this note');
    }
}
