<?php

namespace Tests\Feature;

use App\Notifications\WorkflowNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_submitting_leave_notifies_all_managers(): void
    {
        $m1 = $this->makeManager('M One');
        $m2 = $this->makeManager('M Two');
        $admin = $this->makeAdmin();
        $tech = $this->makeTechnician('Mohd Syafiq');

        $this->actingAs($tech->user)->post('/my/leave', ['leave_type' => 'annual', 'start_date' => '2027-03-01', 'end_date' => '2027-03-02']);

        foreach ([$m1, $m2] as $m) {
            $this->assertSame('leave_submitted', $m->notifications()->first()->data['kind']);
        }
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_approval_notifies_employee(): void
    {
        $tech = $this->makeTechnician();
        $leave = $this->makeLeave($tech, '2027-03-01', '2027-03-02');
        $this->actingAs($this->makeManager())->post("/manager/leave/{$leave->id}/approve");

        $n = $tech->user->notifications()->first();
        $this->assertSame('leave_approved', $n->data['kind']);
        $this->assertSame('/my/leave', $n->data['url']);
    }

    public function test_rejection_notifies_employee_with_remarks(): void
    {
        $tech = $this->makeTechnician();
        $leave = $this->makeLeave($tech, '2027-03-01', '2027-03-02');
        $this->actingAs($this->makeManager())->post("/manager/leave/{$leave->id}/reject", ['remarks' => 'Audit week']);

        $n = $tech->user->notifications()->first();
        $this->assertSame('leave_rejected', $n->data['kind']);
        $this->assertStringContainsString('Audit week', $n->data['message']);
    }

    public function test_needs_review_notification_goes_to_managers(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician('Nazri Rahman');
        $this->makeAssignment($tech, $this->makeSite(), '2027-03-01', '2027-03-05');
        $leave = $this->makeLeave($tech, '2027-03-03', '2027-03-03');
        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/approve");

        $n = $manager->notifications()->where('data->kind', 'needs_review')->first();
        $this->assertNotNull($n);
        $this->assertStringContainsString('1 assignment(s) for Nazri Rahman overlap approved leave', $n->data['message']);
    }

    public function test_no_needs_review_notification_when_nothing_overlaps(): void
    {
        $manager = $this->makeManager();
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-03', '2027-03-03');
        $this->actingAs($manager)->post("/manager/leave/{$leave->id}/approve");
        $this->assertSame(0, $manager->notifications()->where('data->kind', 'needs_review')->count());
    }

    public function test_user_sees_own_notifications_page(): void
    {
        $tech = $this->makeTechnician();
        $tech->user->notify(new WorkflowNotification('assigned', 'New assignment', 'You are going to Labuan.', '/my/schedule'));
        $this->actingAs($tech->user)->get('/notifications')->assertOk()->assertSee('You are going to Labuan.');
    }

    public function test_reading_a_notification_marks_it_and_follows_link(): void
    {
        $tech = $this->makeTechnician();
        $tech->user->notify(new WorkflowNotification('assigned', 'New assignment', 'msg', '/my/schedule'));
        $n = $tech->user->notifications()->first();

        $this->actingAs($tech->user)->post("/notifications/{$n->id}/read")->assertRedirect('/my/schedule');
        $this->assertNotNull($n->fresh()->read_at);
    }

    public function test_external_links_are_not_followed(): void
    {
        $tech = $this->makeTechnician();
        $tech->user->notify(new WorkflowNotification('x', 'x', 'x', '//evil.example.com'));
        $n = $tech->user->notifications()->first();
        $this->actingAs($tech->user)->post("/notifications/{$n->id}/read")->assertRedirect('/notifications');
    }

    public function test_user_cannot_read_someone_elses_notification(): void
    {
        $owner = $this->makeTechnician('Owner');
        $intruder = $this->makeTechnician('Intruder');
        $owner->user->notify(new WorkflowNotification('assigned', 'Private', 'Private message', '/my/schedule'));
        $n = $owner->user->notifications()->first();

        $this->actingAs($intruder->user)->post("/notifications/{$n->id}/read")->assertNotFound();
        $this->assertNull($n->fresh()->read_at);
        $this->actingAs($intruder->user)->get('/notifications')->assertDontSee('Private message');
    }

    public function test_mark_all_read(): void
    {
        $tech = $this->makeTechnician();
        $other = $this->makeTechnician('Other');
        $tech->user->notify(new WorkflowNotification('a', 'A', 'a'));
        $tech->user->notify(new WorkflowNotification('b', 'B', 'b'));
        $other->user->notify(new WorkflowNotification('c', 'C', 'c'));

        $this->actingAs($tech->user)->post('/notifications/read-all')->assertSessionHas('status');
        $this->assertSame(0, $tech->user->unreadNotifications()->count());
        $this->assertSame(1, $other->user->unreadNotifications()->count());
    }

    public function test_bell_shows_unread_count(): void
    {
        $tech = $this->makeTechnician();
        $tech->user->notify(new WorkflowNotification('a', 'Bell title', 'a'));
        $this->actingAs($tech->user)->get('/dashboard')->assertSee('Bell title')->assertSee('1 unread')->assertSee('Mark all read')->assertSee('View all');
    }
}
