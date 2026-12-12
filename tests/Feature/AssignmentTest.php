<?php

namespace Tests\Feature;

use App\Models\ScheduleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_manager_can_open_new_assignment_form(): void
    {
        $this->makeTechnician('Eric Lim');
        $this->makeOfficeEmployee('Office Person');
        $this->actingAs($this->makeManager())->get('/manager/schedule/new')->assertOk()
            ->assertSee('Eric Lim')->assertDontSee('Office Person');
    }

    public function test_valid_assignment_is_saved(): void
    {
        $manager = $this->makeManager();
        $tech = $this->makeTechnician();
        $site = $this->makeSite();

        $this->actingAs($manager)->post('/manager/schedule', $this->assignmentPayload($tech, $site, '2027-03-01', '2027-03-05'))
            ->assertRedirect('/manager/schedule')->assertSessionHasNoErrors();

        $a = ScheduleAssignment::first();
        $this->assertSame('scheduled', $a->status);
        $this->assertSame($manager->id, $a->assigned_by_user_id);
        $this->assertFalse($a->needs_review);
    }

    public function test_end_before_start_is_refused(): void
    {
        $this->actingAs($this->makeManager())
            ->post('/manager/schedule', $this->assignmentPayload($this->makeTechnician(), $this->makeSite(), '2027-03-05', '2027-03-01'))
            ->assertSessionHasErrors('end_date');
        $this->assertSame(0, ScheduleAssignment::count());
    }

    public function test_non_technician_is_refused(): void
    {
        $this->actingAs($this->makeManager())
            ->post('/manager/schedule', $this->assignmentPayload($this->makeOfficeEmployee(), $this->makeSite(), '2027-03-01', '2027-03-02'))
            ->assertSessionHasErrors('schedule');
        $this->assertSame(0, ScheduleAssignment::count());
    }

    public function test_inactive_technician_is_refused(): void
    {
        $tech = $this->makeTechnician('Retired Tech', ['employment_status' => 'inactive']);
        $this->actingAs($this->makeManager())
            ->post('/manager/schedule', $this->assignmentPayload($tech, $this->makeSite(), '2027-03-01', '2027-03-02'))
            ->assertSessionHasErrors('schedule');
        $this->assertSame(0, ScheduleAssignment::count());
    }

    public function test_unknown_site_is_refused(): void
    {
        $tech = $this->makeTechnician();
        $this->actingAs($this->makeManager())
            ->post('/manager/schedule', ['technician_employee_id' => $tech->id, 'site_id' => 999, 'start_date' => '2027-03-01', 'end_date' => '2027-03-02'])
            ->assertSessionHasErrors('site_id');
    }

    public function test_technician_sees_only_own_schedule(): void
    {
        $me = $this->makeTechnician('Farid Iskandar');
        $other = $this->makeTechnician('Gopal Krishnan');
        $this->makeAssignment($me, $this->makeSite('My Site'), now()->toDateString(), now()->addDays(3)->toDateString());
        $this->makeAssignment($other, $this->makeSite('Other Site'), now()->toDateString(), now()->addDays(3)->toDateString());

        $this->actingAs($me->user)->get('/my/schedule')->assertOk()->assertSee('My Site')->assertDontSee('Other Site')->assertDontSee('Gopal Krishnan');
    }

    public function test_schedule_list_tabs(): void
    {
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-02', ['notes' => 'Active job']);
        $this->makeAssignment($tech, $site, '2027-03-08', '2027-03-09', ['notes' => 'Flagged job', 'needs_review' => true]);
        $this->makeAssignment($tech, $site, '2027-02-01', '2027-02-02', ['notes' => 'Old version', 'status' => 'superseded']);
        $manager = $this->makeManager('Another Manager');

        $this->actingAs($manager)->get('/manager/schedule')->assertSee('Active job')->assertSee('Flagged job')->assertDontSee('Old version');
        $this->actingAs($manager)->get('/manager/schedule?tab=review')->assertSee('Flagged job')->assertDontSee('Active job');
        $this->actingAs($manager)->get('/manager/schedule?tab=history')->assertSee('Old version')->assertDontSee('Flagged job');
    }

    public function test_schedule_list_filters_by_technician_site_and_dates(): void
    {
        $a = $this->makeTechnician('Alpha Tech');
        $b = $this->makeTechnician('Beta Tech');
        $s1 = $this->makeSite('Site One');
        $s2 = $this->makeSite('Site Two');
        $this->makeAssignment($a, $s1, '2027-03-01', '2027-03-02', ['notes' => 'job-a1']);
        $this->makeAssignment($b, $s2, '2027-04-01', '2027-04-02', ['notes' => 'job-b2']);
        $m = $this->makeManager('Filter Manager');

        $this->actingAs($m)->get("/manager/schedule?technician={$a->id}")->assertSee('job-a1')->assertDontSee('job-b2');
        $this->actingAs($m)->get("/manager/schedule?site={$s2->id}")->assertSee('job-b2')->assertDontSee('job-a1');
        $this->actingAs($m)->get('/manager/schedule?from=2027-03-15&to=2027-04-30')->assertSee('job-b2')->assertDontSee('job-a1');
    }

    public function test_schedule_list_is_paginated(): void
    {
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        for ($i = 0; $i < 20; $i++) {
            $day = now()->addWeeks($i)->startOfWeek()->toDateString();
            $this->makeAssignment($tech, $site, $day, $day);
        }
        $this->actingAs($this->makeManager('Page Manager'))->get('/manager/schedule')->assertOk()->assertSee('page=2', false);
    }

    public function test_new_assignment_notifies_the_technician(): void
    {
        $tech = $this->makeTechnician();
        $this->actingAs($this->makeManager())->post('/manager/schedule', $this->assignmentPayload($tech, $this->makeSite('Pusat Sains Negara'), '2027-03-01', '2027-03-02'));

        $n = $tech->user->notifications()->first();
        $this->assertSame('assigned', $n->data['kind']);
        $this->assertStringContainsString('Pusat Sains Negara', $n->data['message']);
    }

    public function test_my_schedule_lists_scroll_inside_fixed_boxes(): void
    {
        $tech = $this->makeTechnician();
        $site = $this->makeSite();
        for ($i = 1; $i <= 12; $i++) {
            $day = now()->addWeeks($i)->startOfWeek()->toDateString();
            $this->makeAssignment($tech, $site, $day, $day);
        }

        $html = $this->actingAs($tech->user)->get('/my/schedule')->assertOk()->assertSee('12 assignment(s)')->getContent();
        $this->assertSame(2, substr_count($html, 'data-scroll-box'));
        $this->assertStringContainsString('max-h-80 overflow-auto', $html);
    }
}
