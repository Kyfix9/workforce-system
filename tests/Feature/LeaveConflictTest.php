<?php

namespace Tests\Feature;

use App\Models\ScheduleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class LeaveConflictTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    private \App\Models\User $manager;
    private \App\Models\Site $site;

    private function tryAssign($tech, string $start, string $end, array $extra = [])
    {
        return $this->actingAs($this->manager)->post('/manager/schedule', $this->assignmentPayload($tech, $this->site, $start, $end, $extra));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->makeManager();
        $this->site = $this->makeSite();
    }

    public function test_approved_leave_blocks_assignment(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-03', '2027-03-04', 'approved');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05')->assertSessionHasErrors('schedule');
        $this->assertSame(0, ScheduleAssignment::count());
    }

    public function test_pending_leave_does_not_block(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-03', '2027-03-04', 'pending');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05')->assertSessionHasNoErrors();
        $this->assertSame(1, ScheduleAssignment::count());
    }

    public function test_rejected_leave_does_not_block(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-03', '2027-03-04', 'rejected');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05')->assertSessionHasNoErrors();
    }

    public function test_leave_first_day_is_inclusive(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-05', '2027-03-08', 'approved');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05')->assertSessionHasErrors('schedule');
    }

    public function test_leave_last_day_is_inclusive(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-02-25', '2027-03-01', 'approved');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05')->assertSessionHasErrors('schedule');
    }

    public function test_day_after_leave_is_free(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-02-25', '2027-02-28', 'approved');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05')->assertSessionHasNoErrors();
    }

    public function test_another_employees_leave_does_not_block(): void
    {
        $tech = $this->makeTechnician('Free Tech');
        $this->makeLeave($this->makeTechnician('Away Tech'), '2027-03-01', '2027-03-05', 'approved');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05')->assertSessionHasNoErrors();
    }

    public function test_confirmation_never_overrides_approved_leave(): void
    {
        $tech = $this->makeTechnician();
        $this->makeLeave($tech, '2027-03-03', '2027-03-03', 'approved');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05', ['confirm_overlap' => 1])->assertSessionHasErrors('schedule');
        $this->assertSame(0, ScheduleAssignment::count());
    }

    public function test_error_message_says_leave_cannot_be_overridden(): void
    {
        $tech = $this->makeTechnician('Hafiz Zulkifli');
        $this->makeLeave($tech, '2027-03-03', '2027-03-03', 'approved', 'emergency');
        $this->tryAssign($tech, '2027-03-01', '2027-03-05');
        $this->assertStringContainsString('Approved leave cannot be overridden', session('errors')->first('schedule'));
    }
}
