<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public static function protectedPages(): array
    {
        return [['/dashboard'], ['/my/leave'], ['/manager/leave'], ['/manager/schedule'], ['/admin/employees'], ['/admin/sites'], ['/reports/leave'], ['/notifications']];
    }

    /** @dataProvider protectedPages */
    public function test_guest_is_redirected_to_login(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_employee_cannot_open_manager_pages(): void
    {
        $tech = $this->makeTechnician();
        $this->actingAs($tech->user)->get('/manager/leave')->assertForbidden()->assertSee('This page is not for your role');
        $this->actingAs($tech->user)->get('/manager/schedule/new')->assertForbidden();
    }

    public function test_employee_cannot_open_admin_or_report_pages(): void
    {
        $tech = $this->makeTechnician();
        $this->actingAs($tech->user)->get('/admin/employees')->assertForbidden();
        $this->actingAs($tech->user)->get('/reports/schedule')->assertForbidden();
    }

    public function test_manager_cannot_manage_accounts_or_sites(): void
    {
        $manager = $this->makeManager();
        $this->actingAs($manager)->get('/admin/employees')->assertForbidden();
        $this->actingAs($manager)->get('/admin/sites/create')->assertForbidden();
    }

    public function test_administrator_cannot_decide_leave_or_change_schedules(): void
    {
        $admin = $this->makeAdmin();
        $leave = $this->makeLeave($this->makeTechnician(), '2027-03-01', '2027-03-02');

        $this->actingAs($admin)->post("/manager/leave/{$leave->id}/approve")->assertForbidden();
        $this->actingAs($admin)->get('/manager/schedule/new')->assertForbidden();
        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_manager_and_admin_cannot_open_employee_pages(): void
    {
        $this->actingAs($this->makeManager())->get('/my/leave')->assertForbidden();
        $this->actingAs($this->makeAdmin())->get('/my/schedule')->assertForbidden();
    }

    public function test_each_role_sees_its_dashboard(): void
    {
        $tech = $this->makeTechnician('Ahmad Faiz');
        $this->actingAs($tech->user)->get('/dashboard')->assertOk()->assertSee('Hello, Ahmad Faiz')->assertSee('Request leave');
        $this->actingAs($this->makeManager())->get('/dashboard')->assertOk()->assertSee('Operations dashboard')->assertSee('New assignment');
        $this->actingAs($this->makeAdmin())->get('/dashboard')->assertOk()->assertSee('Administrator dashboard')->assertDontSee('+ New assignment');
    }

    public function test_reports_are_open_to_manager_and_admin(): void
    {
        $this->actingAs($this->makeManager())->get('/reports/leave')->assertOk();
        $this->actingAs($this->makeAdmin())->get('/reports/schedule')->assertOk();
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_login_page_shows_split_layout_and_demo_buttons_locally(): void
    {
        $this->app['env'] = 'local';
        $this->makeSite('Jabatan Imigresen Kelantan');

        $this->get('/login')->assertOk()
            ->assertSee('Every technician,', false)
            ->assertSee('Show password')->assertSee('Keep me signed in')->assertSee('Forgot password?')
            ->assertSee('tech1@example.com')
            ->assertSee('Jabatan Imigresen Kelantan');
    }

    public function test_demo_buttons_are_hidden_outside_local(): void
    {
        $this->app['env'] = 'production';
        $this->get('/login')->assertOk()->assertDontSee('tech1@example.com');
    }
}
