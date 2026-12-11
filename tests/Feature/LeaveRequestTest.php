<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    private function submit($employee, array $data)
    {
        return $this->actingAs($employee->user)->post('/my/leave', array_merge([
            'leave_type' => 'annual', 'start_date' => '2027-03-01', 'end_date' => '2027-03-03', 'reason' => 'Holiday',
        ], $data));
    }

    public function test_employee_can_open_request_form(): void
    {
        $this->actingAs($this->makeTechnician()->user)->get('/my/leave/request')
            ->assertOk()->assertSee('Days off (Saturday and Sunday) do not need to be requested');
    }

    public function test_employee_can_submit_leave(): void
    {
        $tech = $this->makeTechnician();
        $this->submit($tech, [])->assertRedirect('/my/leave')->assertSessionHas('status');

        $leave = LeaveRequest::first();
        $this->assertSame('pending', $leave->status);
        $this->assertSame($tech->id, $leave->employee_id);
        $this->assertSame(3, $leave->workingDays());
    }

    public function test_emergency_leave_is_accepted(): void
    {
        $this->submit($this->makeTechnician(), ['leave_type' => 'emergency'])->assertSessionHasNoErrors();
        $this->assertSame('emergency', LeaveRequest::first()->leave_type);
    }

    public function test_unknown_leave_type_is_refused(): void
    {
        $this->submit($this->makeTechnician(), ['leave_type' => 'medical'])->assertSessionHasErrors('leave_type');
        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_end_before_start_is_refused(): void
    {
        $this->submit($this->makeTechnician(), ['start_date' => '2027-03-05', 'end_date' => '2027-03-04'])->assertSessionHasErrors('end_date');
        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_missing_dates_are_refused(): void
    {
        $this->submit($this->makeTechnician(), ['start_date' => '', 'end_date' => 'not-a-date'])->assertSessionHasErrors(['start_date', 'end_date']);
    }

    public function test_request_with_only_days_off_is_refused(): void
    {
        // Saturday 6 and Sunday 7 March 2027
        $this->submit($this->makeTechnician(), ['start_date' => '2027-03-06', 'end_date' => '2027-03-07'])
            ->assertSessionHasErrors('start_date');
        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_request_spanning_a_weekend_counts_only_working_days(): void
    {
        $this->submit($this->makeTechnician(), ['start_date' => '2027-03-04', 'end_date' => '2027-03-09'])->assertSessionHasNoErrors();
        $this->assertSame(4, LeaveRequest::first()->workingDays()); // Thu, Fri, Mon, Tue
    }

    public function test_single_day_leave_is_allowed(): void
    {
        $this->submit($this->makeTechnician(), ['start_date' => '2027-03-02', 'end_date' => '2027-03-02'])->assertSessionHasNoErrors();
    }

    public function test_overlapping_own_pending_request_is_refused(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-02', '2027-03-04');
        $this->submit($tech, [])->assertSessionHasErrors('start_date');
        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_overlap_with_own_rejected_request_is_allowed(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-02', '2027-03-04', 'rejected');
        $this->submit($tech, [])->assertSessionHasNoErrors();
    }

    public function test_employee_sees_only_own_leave(): void
    {
        $me = $this->makeTechnician('Me Myself');
        $other = $this->makeTechnician('Someone Else');
        $this->makeLeave($me, '2027-03-01', '2027-03-01', 'pending', 'annual', ['reason' => 'My own reason']);
        $this->makeLeave($other, '2027-03-01', '2027-03-01', 'pending', 'annual', ['reason' => 'Secret other reason']);

        $this->actingAs($me->user)->get('/my/leave')->assertOk()->assertSee('My own reason')->assertDontSee('Secret other reason');
    }

    public function test_leave_list_shows_status_and_remarks(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-01', '2027-03-01', 'rejected', 'annual', ['remarks' => 'Busy week, sorry']);
        $this->actingAs($tech->user)->get('/my/leave')->assertSee('Rejected')->assertSee('Busy week, sorry');
    }

    public function test_manager_cannot_submit_leave_through_employee_route(): void
    {
        $this->actingAs($this->makeManager())->post('/my/leave', ['leave_type' => 'annual', 'start_date' => '2027-03-01', 'end_date' => '2027-03-01'])->assertForbidden();
    }
}
