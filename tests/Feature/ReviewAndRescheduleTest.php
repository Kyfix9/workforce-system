<?php

namespace Tests\Feature;

use App\Models\ScheduleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class ReviewAndRescheduleTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_approving_leave_flags_overlapping_assignments(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $hit = $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-05');
        $miss = $this->makeAssignment($tech, $site, '2027-03-08', '2027-03-12');
        $leave = $this->makeLeave($tech, '2027-03-04', '2027-03-05');

        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/approve");

        $this->assertTrue($hit->fresh()->needs_review);
        $this->assertFalse($miss->fresh()->needs_review);
        $this->assertSame(2, ScheduleAssignment::count(), 'nothing is deleted');
    }

    public function test_rejecting_leave_changes_nothing(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $a = $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-05');
        $leave = $this->makeLeave($tech, '2027-03-04', '2027-03-05');

        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/reject", ['remarks' => 'No']);
        $this->assertFalse($a->fresh()->needs_review);
    }

    public function test_superseded_rows_are_not_flagged(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $old = $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-05', ['status' => 'superseded']);
        $leave = $this->makeLeave($tech, '2027-03-04', '2027-03-05');
        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/approve");
        $this->assertFalse($old->fresh()->needs_review);
    }

    public function test_needs_review_page_lists_flagged_assignments(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician('Jamal Hashim');
        $this->makeAssignment($tech, $this->makeSite('MADA Kedah'), '2027-03-01', '2027-03-05', ['needs_review' => true]);
        $this->actingAs($manager)->get('/manager/needs-review')->assertOk()->assertSee('Jamal Hashim')->assertSee('MADA Kedah')->assertSee('Reschedule');
    }

    public function test_reschedule_creates_new_row_and_supersedes_old(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $old = $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-05', ['needs_review' => true]);

        $this->actingAs($manager)->put("/manager/schedule/{$old->id}", $this->assignmentPayload($tech, $site, '2027-03-08', '2027-03-12'))
            ->assertRedirect('/manager/schedule')->assertSessionHasNoErrors();

        $old->refresh();
        $this->assertSame('superseded', $old->status);
        $this->assertFalse($old->needs_review);
        $new = ScheduleAssignment::active()->sole();
        $this->assertSame('2027-03-08', $new->start_date->toDateString());
        $this->assertFalse($new->needs_review);
        $this->assertSame(2, ScheduleAssignment::count());
    }

    public function test_reschedule_can_overlap_its_own_old_dates(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $old = $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-05');

        $this->actingAs($manager)->put("/manager/schedule/{$old->id}", $this->assignmentPayload($tech, $site, '2027-03-02', '2027-03-06'))
            ->assertSessionHasNoErrors();
    }

    public function test_reschedule_into_approved_leave_is_refused(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $old = $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-05');
        $this->makeLeave($tech, '2027-03-09', '2027-03-09', 'approved');

        $this->actingAs($manager)->put("/manager/schedule/{$old->id}", $this->assignmentPayload($tech, $site, '2027-03-08', '2027-03-12'))
            ->assertSessionHasErrors('schedule');
        $this->assertSame('scheduled', $old->fresh()->status);
        $this->assertSame(1, ScheduleAssignment::count());
    }

    public function test_superseded_assignment_cannot_be_rescheduled_again(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $old = $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-05', ['status' => 'superseded']);

        $this->actingAs($manager)->get("/manager/schedule/{$old->id}/reschedule")->assertNotFound();
        $this->actingAs($manager)->put("/manager/schedule/{$old->id}", $this->assignmentPayload($tech, $site, '2027-03-08', '2027-03-12'))
            ->assertSessionHasErrors('schedule');
        $this->assertSame(1, ScheduleAssignment::count());
    }

    public function test_moving_job_to_another_technician_notifies_both(): void
    {
        $manager = $this->makeManager();
        $first = $this->makeTechnician('Kumar Raj');
        $second = $this->makeTechnician('Lutfi Azman');
        $site = $this->makeSite();
        $old = $this->makeAssignment($first, $site, '2027-03-01', '2027-03-05');

        $this->actingAs($manager)->put("/manager/schedule/{$old->id}", $this->assignmentPayload($second, $site, '2027-03-01', '2027-03-05'));

        $this->assertSame('unassigned', $first->user->notifications()->first()->data['kind']);
        $this->assertSame('assigned', $second->user->notifications()->first()->data['kind']);
    }

    public function test_reschedule_page_explains_history_and_review(): void
    {
        $manager = $this->makeManager();
        $a = $this->makeAssignment($this->makeTechnician(), $this->makeSite(), '2027-03-01', '2027-03-05', ['needs_review' => true]);
        $this->actingAs($manager)->get("/manager/schedule/{$a->id}/reschedule")->assertOk()
            ->assertSee('superseded')->assertSee('approved leave overlaps it');
    }
}
