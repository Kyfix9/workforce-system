<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class LeaveReviewTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_manager_sees_pending_requests(): void
    {
        $leave = $this->makeLeave($this->makeTechnician('Danial Hakim'), '2027-03-01', '2027-03-02');
        $this->actingAs($this->makeManager())->get('/manager/leave')->assertOk()->assertSee('Danial Hakim')->assertSee('Approve')->assertSee('Reject');
    }

    public function test_manager_can_approve(): void
    {
        $manager = $this->makeManager();
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-02');

        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/approve", ['remarks' => 'OK'])->assertSessionHas('status');

        $leave->refresh();
        $this->assertSame('approved', $leave->status);
        $this->assertSame($manager->id, $leave->reviewed_by);
        $this->assertNotNull($leave->reviewed_at);
        $this->assertSame('OK', $leave->remarks);
    }

    public function test_approval_without_remarks_is_allowed(): void
    {
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-02');
        $this->actingAs($this->makeManager())->post("/manager/leave/{$leave->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('approved', $leave->fresh()->status);
    }

    public function test_reject_requires_remarks(): void
    {
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-02');
        $this->actingAs($this->makeManager())->post("/manager/leave/{$leave->id}/reject", ['remarks' => ''])->assertSessionHasErrors('remarks');
        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_reject_with_remarks(): void
    {
        $manager = $this->makeManager();
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-02');
        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/reject", ['remarks' => 'Short of staff'])->assertSessionHasNoErrors();

        $leave->refresh();
        $this->assertSame('rejected', $leave->status);
        $this->assertSame('Short of staff', $leave->remarks);
        $this->assertSame($manager->id, $leave->reviewed_by);
    }

    public function test_second_decision_is_refused(): void
    {
        $manager = $this->makeManager();
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-02');
        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/approve");

        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/reject", ['remarks' => 'Changed my mind'])->assertSessionHasErrors('decision');
        $this->assertSame('approved', $leave->fresh()->status);
    }

    public function test_rejected_request_cannot_be_approved_later(): void
    {
        $manager = $this->makeManager();
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-02', 'rejected');
        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/approve")->assertSessionHasErrors('decision');
        $this->assertSame('rejected', $leave->fresh()->status);
    }

    public function test_pending_list_warns_about_assignments_that_would_need_review(): void
    {
        $tech = $this->makeTechnician();
        $this->makeManager();
        $this->makeAssignment($tech, $this->makeSite('Hospital Pulau Pinang'), '2027-03-01', '2027-03-05');
        $this->makeLeave($tech, '2027-03-03', '2027-03-03');

        $this->actingAs($this->makeManager('Other Manager'))->get('/manager/leave')->assertSee('will be marked')->assertSee('Hospital Pulau Pinang');
    }

    public function test_employee_cannot_decide_leave(): void
    {
        $tech = $this->makeTechnician();
        $leave = $this->makeLeave($tech, '2027-03-01', '2027-03-02');
        $this->actingAs($tech->user)->post("/manager/leave/{$leave->id}/approve")->assertForbidden();
        $this->assertSame('pending', $leave->fresh()->status);
    }
}
