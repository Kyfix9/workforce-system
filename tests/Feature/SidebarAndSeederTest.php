<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class SidebarAndSeederTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_manager_sidebar_shows_pending_and_review_counters(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-01', '2027-03-01');
        $this->makeLeave($tech, '2027-03-08', '2027-03-08');
        $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-02', ['needs_review' => true]);

        $html = $this->actingAs($manager)->get('/dashboard')->getContent();
        $this->assertMatchesRegularExpression('/data-counter="manager.leave.index">2</', $html);
        $this->assertMatchesRegularExpression('/bg-red-500 text-white[^>]*data-counter="manager.review.index">1</', $html);
    }

    public function test_employee_sidebar_has_own_links_only(): void
    {
        $tech = $this->makeTechnician();
        $this->actingAs($tech->user)->get('/dashboard')->assertSee('My Leave')->assertSee('My Schedule')->assertDontSee('Working Locations')->assertDontSee('Leave Requests');
    }

    public function test_admin_sidebar_has_management_links(): void
    {
        $this->actingAs($this->makeAdmin())->get('/dashboard')->assertSee('Employees &amp; Accounts', false)->assertSee('Working Locations')->assertSee('Reports')->assertDontSee('Needs Review');
    }

    public function test_seeder_builds_the_demo_data(): void
    {
        config(['app.demo_date' => '2027-01-13']);
        $this->seed();

        $this->assertSame(22, User::count());
        $this->assertSame(20, Employee::where('is_technician', true)->count());
        $this->assertSame(22, Site::count());
        $this->assertSame(1, User::where('role', 'administrator')->count());
        $this->assertSame('Ahmad Faiz', User::where('email', 'tech1@example.com')->value('name'));
        $this->assertFalse(User::where('email', 'staff@example.com')->exists());
        $this->assertSame('2027-02-05', ScheduleAssignment::max('end_date') ? substr(ScheduleAssignment::max('end_date'), 0, 10) : null);
        $this->assertTrue(ScheduleAssignment::where('status', 'superseded')->exists());
        $this->assertTrue(ScheduleAssignment::active()->where('needs_review', true)->exists());
        $this->assertSame(['approved', 'pending', 'rejected'], LeaveRequest::distinct()->orderBy('status')->pluck('status')->all());
    }

    public function test_seeded_technicians_are_never_at_two_sites_on_one_day(): void
    {
        config(['app.demo_date' => '2027-01-13']);
        $this->seed();

        foreach (ScheduleAssignment::active()->get()->groupBy('technician_employee_id') as $list) {
            $list = $list->values();
            for ($i = 0; $i < $list->count(); $i++) {
                for ($j = $i + 1; $j < $list->count(); $j++) {
                    $this->assertFalse(DateRange::overlaps($list[$i]->start_date, $list[$i]->end_date, $list[$j]->start_date, $list[$j]->end_date),
                        "Technician {$list[$i]->technician_employee_id} is double-booked");
                }
            }
        }
    }

    public function test_seeded_assignments_on_approved_leave_are_flagged(): void
    {
        config(['app.demo_date' => '2027-01-13']);
        $this->seed();

        foreach (LeaveRequest::where('status', 'approved')->get() as $leave) {
            $unflagged = ScheduleAssignment::active()->where('technician_employee_id', $leave->employee_id)
                ->overlapping($leave->start_date, $leave->end_date)->where('needs_review', false)->count();
            $this->assertSame(0, $unflagged);
        }
    }

    public function test_some_technicians_work_at_several_sites_in_a_month(): void
    {
        config(['app.demo_date' => '2027-01-13']);
        $this->seed();

        $multi = ScheduleAssignment::active()->whereBetween('start_date', ['2027-01-11', '2027-02-07'])->get()
            ->groupBy('technician_employee_id')->filter(fn ($rows) => $rows->pluck('site_id')->unique()->count() >= 2)->count();
        $this->assertGreaterThanOrEqual(3, $multi);
    }

    public function test_kelantan_terengganu_kedah_sites_work_sunday_to_thursday(): void
    {
        config(['app.demo_date' => '2027-01-13']);
        $this->seed();

        $sunThu = Site::where('work_week', 'sun_thu')->pluck('site_name')->sort()->values()->all();
        $this->assertSame(['Jabatan Imigresen Kelantan', 'MADA Kedah', 'Pejabat FELCRA Terengganu'], $sunThu);

        $rows = ScheduleAssignment::active()->whereHas('site', fn ($q) => $q->where('work_week', 'sun_thu'))->with('site')->get();
        $this->assertGreaterThan(5, $rows->count());
        foreach ($rows as $a) {
            $this->assertTrue($a->site->isWorkingDay($a->start_date), "starts on a day off: {$a->start_date}");
            $this->assertTrue($a->site->isWorkingDay($a->end_date), "ends on a day off: {$a->end_date}");
        }
        $this->assertTrue($rows->contains(fn ($a) => $a->start_date->isSunday()), 'some jobs start on Sunday');
    }
}
