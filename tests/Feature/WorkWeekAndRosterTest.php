<?php

namespace Tests\Feature;

use App\Services\RosterBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class WorkWeekAndRosterTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-03 09:00:00'); // a Wednesday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function board($techs, int $weeks = 2): array
    {
        return app(RosterBuilder::class)->build(Carbon::parse('2027-03-01'), $weeks, collect($techs));
    }

    public function test_site_working_days(): void
    {
        $monFri = $this->makeSite('A', 'mon_fri');
        $sunThu = $this->makeSite('B', 'sun_thu');

        $this->assertTrue($monFri->isWorkingDay('2027-03-05'));   // Friday
        $this->assertFalse($monFri->isWorkingDay('2027-03-07'));  // Sunday
        $this->assertFalse($sunThu->isWorkingDay('2027-03-05'));  // Friday
        $this->assertTrue($sunThu->isWorkingDay('2027-03-07'));   // Sunday
        $this->assertSame(5, $monFri->countWorkingDays('2027-03-01', '2027-03-07'));
        $this->assertSame(5, $sunThu->countWorkingDays('2027-03-01', '2027-03-07'));
    }

    public function test_assignment_over_a_weekend_is_split_into_separate_boxes(): void
    {
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite('Perbadanan Labuan'), '2027-03-03', '2027-03-10');

        $segments = $this->board([$tech])['rows'][0]['segments'];

        $this->assertCount(2, $segments);
        $this->assertSame([2, 3], [$segments[0]['col'], $segments[0]['span']]); // Wed–Fri
        $this->assertSame([7, 3], [$segments[1]['col'], $segments[1]['span']]); // Mon–Wed
        $this->assertSame('Perbadanan Labuan', $segments[0]['label']);
        $this->assertSame('Perbadanan Labuan', $segments[1]['label']);
        $this->assertSame([5, 6], $segments[0]['day_offs']);
    }

    public function test_sun_thu_site_breaks_on_friday_and_saturday(): void
    {
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite('Jabatan Imigresen Kelantan', 'sun_thu'), '2027-03-01', '2027-03-11');

        $segments = $this->board([$tech])['rows'][0]['segments'];
        $this->assertSame([[0, 4], [6, 5]], array_map(fn ($s) => [$s['col'], $s['span']], $segments));
        $row = $this->board([$tech])['rows'][0];
        $this->assertTrue($row['off'][4]);   // Friday is a day off here
        $this->assertFalse($row['off'][6]);  // Sunday is a working day here
    }

    public function test_sun_thu_tag_only_on_wide_enough_boxes(): void
    {
        $tech = $this->makeTechnician();
        $site = $this->makeSite('Pejabat FELCRA Terengganu', 'sun_thu');
        $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-04');   // 4 days
        $this->makeAssignment($this->makeTechnician('Two'), $site, '2027-03-02', '2027-03-02'); // 1 day

        $board = $this->board([$tech, \App\Models\Employee::where('employee_code', '!=', $tech->employee_code)->where('is_technician', true)->first()]);
        $this->assertTrue($board['rows'][0]['segments'][0]['show_sun_thu_tag']);
        $this->assertTrue($board['rows'][0]['segments'][0]['sun_thu']);
        $this->assertFalse($board['rows'][1]['segments'][0]['show_sun_thu_tag']);
    }

    public function test_mon_fri_site_has_no_sun_thu_tag(): void
    {
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-05');
        $this->assertFalse($this->board([$tech])['rows'][0]['segments'][0]['show_sun_thu_tag']);
    }

    public function test_tooltip_data_contains_place_dates_and_work_week(): void
    {
        $tech = $this->makeTechnician();
        $site = $this->makeSite('Majlis Bandaraya Johor Bahru', 'mon_fri', ['address' => 'Jalan Dato Onn, Johor Bahru']);
        $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-02');

        $tip = $this->board([$tech])['rows'][0]['segments'][0]['tip'];
        $this->assertSame('Majlis Bandaraya Johor Bahru', $tip['title']);
        $this->assertSame('Jalan Dato Onn, Johor Bahru', $tip['place']);
        $this->assertSame('01 Mar 2027 – 02 Mar 2027', $tip['dates']);
        $this->assertSame('Working week: Monday to Friday', $tip['week']);
    }

    public function test_leave_bars_are_split_and_typed(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-04', '2027-03-08', 'approved', 'emergency');
        $this->makeLeave($tech, '2027-03-10', '2027-03-10', 'pending');
        $this->makeLeave($tech, '2027-03-11', '2027-03-11', 'rejected');

        $segments = $this->board([$tech])['rows'][0]['segments'];
        $this->assertSame(['leave', 'leave', 'pending'], array_column($segments, 'type'));
        $this->assertSame('On leave (emergency)', $segments[0]['label']);
        $this->assertSame('Leave requested', $segments[2]['label']);
    }

    public function test_overlapping_items_stack_in_lanes(): void
    {
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-05');
        $this->makeLeave($tech, '2027-03-03', '2027-03-03', 'pending');

        $row = $this->board([$tech])['rows'][0];
        $this->assertSame(2, $row['lanes']);
        $this->assertSame([0, 1], array_column($row['segments'], 'lane'));
    }

    public function test_short_label_used_for_one_day_box_on_wide_view(): void
    {
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite('Jabatan Imigresen Negeri Selangor'), '2027-03-02', '2027-03-02');

        $seg = $this->board([$tech], 4)['rows'][0]['segments'][0];
        $this->assertTrue($seg['compact']);
        $this->assertSame('JINS', $seg['short_label']);
        $this->assertFalse($this->board([$tech], 1)['rows'][0]['segments'][0]['compact']);
    }

    public function test_row_chip_shows_site_today_or_not_assigned(): void
    {
        $busy = $this->makeTechnician('Busy');
        $free = $this->makeTechnician('Free');
        $this->makeAssignment($busy, $this->makeSite('UiTM Shah Alam'), '2027-03-01', '2027-03-05');

        $rows = $this->board([$busy, $free])['rows'];
        $this->assertSame('At UiTM Shah Alam', $rows[0]['chip']);
        $this->assertSame('Not assigned', $rows[1]['chip']);
        $this->assertTrue($rows[1]['empty']);
    }

    public function test_superseded_assignments_are_not_drawn(): void
    {
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-05', ['status' => 'superseded']);
        $this->assertTrue($this->board([$tech])['rows'][0]['empty']);
    }

    public function test_window_starts_on_monday_and_accepts_only_1_2_4_weeks(): void
    {
        [$start, $weeks] = RosterBuilder::windowFrom(request()->merge(['start' => '2027-03-04', 'weeks' => 3]));
        $this->assertSame('2027-03-01', $start->toDateString());
        $this->assertSame(2, $weeks);
    }

    public function test_board_renders_on_manager_dashboard(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician('Omar Khalid');
        $this->makeAssignment($tech, $this->makeSite('Hospital Pulau Pinang', 'sun_thu'), '2027-03-01', '2027-03-04', ['needs_review' => true]);
        $this->makeLeave($this->makeTechnician('Prakash Nair'), '2027-03-03', '2027-03-03', 'approved');
        $this->makeTechnician('Idle Technician');

        $this->actingAs($manager)->get('/dashboard?start=2027-03-01&weeks=2')->assertOk()
            ->assertSee('Omar Khalid')->assertSee('Hospital Pulau Pinang')
            ->assertSee('data-sun-thu', false)->assertSee('roster-review', false)->assertSee('data-day-off', false)
            ->assertSee('On leave today:')->assertSee('Prakash Nair (annual)')
            ->assertSee('Free this period')
            ->assertSee('Earlier')->assertSee('Later')->assertSee('4 weeks');
    }

    public function test_employee_dashboard_board_shows_only_own_row(): void
    {
        $me = $this->makeTechnician('Qayyum Ismail');
        $this->makeTechnician('Razak Yusof');
        $this->actingAs($me->user)->get('/dashboard')->assertOk()->assertSee('Qayyum Ismail')->assertDontSee('Razak Yusof');
    }

    public function test_long_label_on_narrow_box_uses_short_word_instead_of_cutting(): void
    {
        $this->assertTrue(RosterBuilder::fitsTwoLines('Jabatan Imigresen Negeri Selangor', 5, 14));
        $this->assertFalse(RosterBuilder::fitsTwoLines('Jabatan Imigresen Negeri Selangor', 2, 28));
        $this->assertTrue(RosterBuilder::fitsTwoLines('MADA Kedah', 2, 28));

        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite('Jabatan Pendaftaran Negara Kuala Lumpur'), '2027-03-01', '2027-03-02');
        $seg = $this->board([$tech], 4)['rows'][0]['segments'][0];
        $this->assertTrue($seg['compact']);
        $this->assertSame('JPNKL', $seg['short_label']);
    }

    public function test_sun_thu_tag_never_squeezes_the_label(): void
    {
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $this->makeSite('Pejabat FELCRA Terengganu', 'sun_thu'), '2027-03-08', '2027-03-11'); // Mon..Thu

        $wide = $this->board([$tech], 2)['rows'][0]['segments'][0];
        $this->assertSame(4, $wide['span']);
        $this->assertTrue($wide['show_sun_thu_tag']);
        $this->assertFalse($wide['compact']);

        // On the 4-week view the full name plus the tag does not fit: keep the full name, drop the tag.
        $narrow = $this->board([$tech], 4)['rows'][0]['segments'][0];
        $this->assertFalse($narrow['compact']);
        $this->assertSame('Pejabat FELCRA Terengganu', $narrow['label']);
        $this->assertFalse($narrow['show_sun_thu_tag']);
    }

    public function test_working_sundays_are_marked(): void
    {
        $tech = $this->makeTechnician('Sunday Worker');
        $other = $this->makeTechnician('Weekday Worker');
        $this->makeAssignment($tech, $this->makeSite('MADA Kedah', 'sun_thu'), '2027-03-07', '2027-03-11'); // Sun..Thu
        $this->makeAssignment($other, $this->makeSite('Mon-Fri Site'), '2027-03-08', '2027-03-12');

        $rows = $this->board([$tech, $other])['rows'];
        $this->assertSame([0], $rows[0]['segments'][0]['sunday_offsets']);
        $this->assertSame([6], $rows[0]['sunday_work']);       // Sunday 7 March is column 6
        $this->assertSame([], $rows[1]['sunday_work']);

        $manager = $this->makeManager();
        $this->actingAs($manager)->get('/dashboard?start=2027-03-01&weeks=2')
            ->assertSee('data-sunday-work', false)->assertSee('data-sunday-mark', false)->assertSee('Working on Sunday');
    }
}
