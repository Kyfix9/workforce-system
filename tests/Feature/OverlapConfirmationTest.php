<?php

namespace Tests\Feature;

use App\Models\ScheduleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class OverlapConfirmationTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    private \App\Models\User $manager;
    private \App\Models\User $otherManager;
    private \App\Models\Employee $tech;
    private \App\Models\Site $siteA;
    private \App\Models\Site $siteB;
    private ScheduleAssignment $existing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->makeManager('First Manager');
        $this->otherManager = $this->makeManager('Second Manager');
        $this->tech = $this->makeTechnician('Imran Shah');
        $this->siteA = $this->makeSite('Site A');
        $this->siteB = $this->makeSite('Site B');
        $this->existing = $this->makeAssignment($this->tech, $this->siteA, '2027-03-01', '2027-03-05');
    }

    private function postNew(array $extra = [], string $start = '2027-03-04', string $end = '2027-03-10')
    {
        return $this->actingAs($this->manager)->post('/manager/schedule', $this->assignmentPayload($this->tech, $this->siteB, $start, $end, $extra));
    }

    public function test_overlap_is_refused_first(): void
    {
        $this->postNew()->assertSessionHasErrors('schedule')->assertSessionHas('overlap_confirmable', true);
        $this->assertSame(1, ScheduleAssignment::count());
    }

    public function test_refusal_message_asks_for_confirmation(): void
    {
        $this->postNew();
        $this->assertStringContainsString('already has another assignment at Site A', session('errors')->first('schedule'));
    }

    public function test_back_to_back_is_allowed(): void
    {
        $this->postNew([], '2027-03-06', '2027-03-10')->assertSessionHasNoErrors();
        $this->assertSame(2, ScheduleAssignment::count());
    }

    public function test_superseded_assignment_is_ignored(): void
    {
        $this->existing->update(['status' => 'superseded']);
        $this->postNew()->assertSessionHasNoErrors();
    }

    public function test_form_shows_confirmation_box_after_refusal(): void
    {
        $this->from("/manager/schedule/new")->postNew()->assertRedirect('/manager/schedule/new');
        $this->actingAs($this->manager)->get('/manager/schedule/new')
            ->assertSee('Please confirm: one technician at two sites')
            ->assertSee('I confirm that this technician will work at two sites on the same days')
            ->assertSee('Save anyway')
            ->assertSee('name="confirm_overlap"', false);
    }

    public function test_form_has_no_confirmation_box_normally(): void
    {
        $this->actingAs($this->manager)->get('/manager/schedule/new')->assertDontSee('Save anyway')->assertDontSee('name="confirm_overlap"', false);
    }

    public function test_confirmed_overlap_is_saved(): void
    {
        $this->postNew(['confirm_overlap' => 1])->assertSessionHasNoErrors()->assertRedirect('/manager/schedule');
        $this->assertSame(2, ScheduleAssignment::active()->count());
    }

    public function test_confirmed_overlap_notifies_every_manager(): void
    {
        $this->postNew(['confirm_overlap' => 1]);

        foreach ([$this->manager, $this->otherManager] as $m) {
            $n = $m->notifications()->where('data->kind', 'site_overlap')->first();
            $this->assertNotNull($n, "{$m->name} should be notified");
            $this->assertStringContainsString('Technician at two sites', $n->data['message']);
            $this->assertStringContainsString('Imran Shah', $n->data['message']);
        }
    }

    public function test_normal_save_does_not_send_overlap_notification(): void
    {
        $this->postNew([], '2027-03-08', '2027-03-10');
        $this->assertSame(0, $this->manager->notifications()->where('data->kind', 'site_overlap')->count());
    }

    public function test_confirmation_with_value_zero_does_not_override(): void
    {
        $this->postNew(['confirm_overlap' => 0])->assertSessionHasErrors('schedule');
        $this->assertSame(1, ScheduleAssignment::count());
    }

    public function test_confirmation_does_not_override_inactive_technician(): void
    {
        $this->tech->update(['employment_status' => 'inactive']);
        $this->postNew(['confirm_overlap' => 1])->assertSessionHasErrors('schedule');
        $this->assertSame(1, ScheduleAssignment::count());
    }

    public function test_confirmation_does_not_override_date_order(): void
    {
        $this->postNew(['confirm_overlap' => 1], '2027-03-10', '2027-03-04')->assertSessionHasErrors('end_date');
        $this->assertSame(1, ScheduleAssignment::count());
    }

    public function test_reschedule_into_overlap_also_needs_confirmation(): void
    {
        $other = $this->makeAssignment($this->tech, $this->siteB, '2027-03-15', '2027-03-19');
        $payload = $this->assignmentPayload($this->tech, $this->siteB, '2027-03-04', '2027-03-08');

        $this->actingAs($this->manager)->put("/manager/schedule/{$other->id}", $payload)->assertSessionHasErrors('schedule')->assertSessionHas('overlap_confirmable', true);
        $this->assertSame('scheduled', $other->fresh()->status);

        $this->actingAs($this->manager)->put("/manager/schedule/{$other->id}", $payload + ['confirm_overlap' => 1])->assertSessionHasNoErrors();
        $this->assertSame('superseded', $other->fresh()->status);
        $this->assertSame(1, $this->otherManager->notifications()->where('data->kind', 'site_overlap')->count());
    }

    public function test_reschedule_never_overrides_leave_even_when_confirmed(): void
    {
        $other = $this->makeAssignment($this->tech, $this->siteB, '2027-03-15', '2027-03-19');
        $this->makeLeave($this->tech, '2027-03-08', '2027-03-08', 'approved');

        $this->actingAs($this->manager)->put("/manager/schedule/{$other->id}",
            $this->assignmentPayload($this->tech, $this->siteB, '2027-03-04', '2027-03-08', ['confirm_overlap' => 1]))
            ->assertSessionHasErrors('schedule');
        $this->assertSame('scheduled', $other->fresh()->status);
    }
}
