<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_leave_report_counts_working_days_only(): void
    {
        $manager = $this->makeManager();
        $this->makeLeave($this->makeTechnician('Syed Amirul'), '2027-03-04', '2027-03-09', 'approved'); // Thu..Tue = 4 working days

        $this->actingAs($manager)->get('/reports/leave')->assertOk()
            ->assertSee('Working days')->assertSee('Syed Amirul')
            ->assertViewHas('summary', fn ($s) => $s['approved'] === 1 && $s['approved_days'] === 4);
    }

    public function test_leave_report_clips_to_filter_period(): void
    {
        $manager = $this->makeManager();
        $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-12', 'approved'); // 10 working days

        $this->actingAs($manager)->get('/reports/leave?from=2027-03-08&to=2027-03-31')
            ->assertViewHas('summary', fn ($s) => $s['approved_days'] === 5);
    }

    public function test_leave_report_filters_by_status_and_employee(): void
    {
        $manager = $this->makeManager();
        $a = $this->makeTechnician('Alpha');
        $b = $this->makeTechnician('Bravo');
        $this->makeLeave($a, '2027-03-01', '2027-03-01', 'approved');
        $this->makeLeave($b, '2027-03-02', '2027-03-02', 'rejected');

        $this->actingAs($manager)->get('/reports/leave?status=rejected')->assertViewHas('rows', fn ($rows) => $rows->count() === 1 && $rows->first()->employee_id === $b->id);
        $this->actingAs($manager)->get("/reports/leave?employee={$a->id}")->assertViewHas('rows', fn ($rows) => $rows->count() === 1 && $rows->first()->employee_id === $a->id);
    }

    public function test_schedule_report_uses_site_work_week(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite('Mon-Fri site'), '2027-03-01', '2027-03-07');           // 5
        $this->makeAssignment($tech, $this->makeSite('Sun-Thu site', 'sun_thu'), '2027-03-12', '2027-03-14'); // Fri, Sat, Sun => 1

        $this->actingAs($manager)->get('/reports/schedule')->assertOk()
            ->assertViewHas('summary', fn ($s) => $s['assignments'] === 2 && $s['working_days'] === 6 && $s['technicians'] === 1);
    }

    public function test_schedule_report_status_filter_and_review_count(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-02', ['needs_review' => true]);
        $this->makeAssignment($tech, $site, '2027-02-01', '2027-02-02', ['status' => 'superseded']);

        $this->actingAs($manager)->get('/reports/schedule')->assertViewHas('summary', fn ($s) => $s['assignments'] === 1 && $s['needs_review'] === 1);
        $this->actingAs($manager)->get('/reports/schedule?status=superseded')->assertViewHas('summary', fn ($s) => $s['assignments'] === 1 && $s['needs_review'] === 0);
        $this->actingAs($manager)->get('/reports/schedule?status=all')->assertViewHas('summary', fn ($s) => $s['assignments'] === 2);
    }

    public function test_leave_csv_export(): void
    {
        $manager = $this->makeManager();
        $this->makeLeave($this->makeTechnician('Tan Kok Wai'), '2027-03-01', '2027-03-05', 'approved');

        $res = $this->actingAs($manager)->get('/reports/leave?export=csv');
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Working days', $csv);
        $this->assertStringContainsString('Tan Kok Wai', $csv);
        $this->assertStringContainsString('2027-03-01,2027-03-05,5,Approved', $csv);
    }

    public function test_schedule_csv_export_neutralises_formulas(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician('=HYPERLINK("http://x")');
        $this->makeAssignment($tech, $this->makeSite('@SUM(A1)'), '2027-03-01', '2027-03-02', ['notes' => '+cmd']);

        $csv = $this->actingAs($manager)->get('/reports/schedule?export=csv')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'@SUM(A1)", $csv);
        $this->assertStringContainsString("'+cmd", $csv);
        $this->assertStringContainsString('Working days', $csv);
    }

    public function test_admin_can_export_too(): void
    {
        $this->actingAs($this->makeAdmin())->get('/reports/schedule?export=csv')->assertOk();
    }
}
