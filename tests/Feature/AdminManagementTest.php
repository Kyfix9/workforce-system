<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    private function employeePayload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Umar Baru', 'email' => 'umar@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'role' => 'employee', 'employee_code' => 'EMP900', 'department' => 'Field Service', 'phone' => '012-345 6789',
            'is_technician' => '1', 'employment_status' => 'active',
        ], $extra);
    }

    public function test_admin_creates_account_and_profile_together(): void
    {
        $this->actingAs($this->makeAdmin())->post('/admin/employees', $this->employeePayload())->assertRedirect('/admin/employees')->assertSessionHasNoErrors();

        $user = User::where('email', 'umar@example.com')->first();
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertSame('EMP900', $user->employee->employee_code);
        $this->assertTrue($user->employee->is_technician);
    }

    public function test_validation_errors_create_nothing(): void
    {
        $admin = $this->makeAdmin();
        $before = User::count();
        $this->actingAs($admin)->post('/admin/employees', $this->employeePayload(['email' => 'not-an-email', 'password_confirmation' => 'different', 'role' => 'boss', 'phone' => 'abc']))
            ->assertSessionHasErrors(['email', 'password', 'role', 'phone']);
        $this->assertSame($before, User::count());
    }

    public function test_duplicate_email_and_code_are_refused(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->post('/admin/employees', $this->employeePayload());
        $this->actingAs($admin)->post('/admin/employees', $this->employeePayload())->assertSessionHasErrors(['email', 'employee_code']);
    }

    public function test_admin_can_edit_and_deactivate_employee(): void
    {
        $admin = $this->makeAdmin();
        $tech = $this->makeTechnician('Vincent Old');

        $this->actingAs($admin)->put("/admin/employees/{$tech->id}", $this->employeePayload([
            'name' => 'Vincent New', 'email' => $tech->user->email, 'employee_code' => $tech->employee_code,
            'password' => '', 'password_confirmation' => '', 'employment_status' => 'inactive',
        ]))->assertSessionHasNoErrors();

        $tech->refresh();
        $this->assertSame('Vincent New', $tech->user->name);
        $this->assertFalse($tech->isAssignable());
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->put("/admin/employees/{$admin->employee->id}", $this->employeePayload([
            'email' => $admin->email, 'employee_code' => $admin->employee->employee_code, 'role' => 'employee', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasErrors('role');
        $this->assertSame('administrator', $admin->fresh()->role);
    }

    public function test_employee_list_search_and_filters(): void
    {
        $admin = $this->makeAdmin();
        $this->makeTechnician('Wan Technician');
        $this->makeTechnician('Xavier Retired', ['employment_status' => 'inactive']);
        $this->makeManager('Yasmin Manager');

        $this->actingAs($admin)->get('/admin/employees?q=Wan')->assertSee('Wan Technician')->assertDontSee('Xavier Retired');
        $this->actingAs($admin)->get('/admin/employees?type=technicians')->assertSee('Wan Technician')->assertSee('Xavier Retired')->assertDontSee('Yasmin Manager');
        $this->actingAs($admin)->get('/admin/employees?status=inactive')->assertSee('Xavier Retired')->assertDontSee('Wan Technician');
    }

    public function test_type_filter_for_managers_and_administrators(): void
    {
        $admin = $this->makeAdmin();
        $this->makeManager('Yusof Manager');
        $this->makeTechnician('Zul Technician');

        $this->actingAs($admin)->get('/admin/employees?type=managers')->assertSee('Yusof Manager')->assertDontSee('Zul Technician')->assertDontSee('admin@');
        $this->actingAs($admin)->get('/admin/employees?type=administrators')->assertSee('Test Admin')->assertDontSee('Yusof Manager');
        $this->actingAs($admin)->get('/admin/employees?type=nonsense')->assertOk()->assertSee('Zul Technician');
    }

    public function test_employee_list_has_one_type_filter(): void
    {
        $this->actingAs($this->makeAdmin())->get('/admin/employees')
            ->assertSee('Technicians')->assertSee('Operations Managers')->assertSee('Administrators')
            ->assertDontSee('Office staff')
            ->assertDontSee('name="role"', false)
            ->assertDontSee('name="technician"', false);
    }

    public function test_admin_creates_site_with_work_week(): void
    {
        $this->actingAs($this->makeAdmin())->post('/admin/sites', [
            'site_name' => 'Jabatan Imigresen Kelantan', 'address' => 'Kota Bharu, Kelantan',
            'contact_name' => 'Encik Ali', 'contact_phone' => '09-748 2120', 'work_week' => 'sun_thu',
        ])->assertRedirect('/admin/sites');

        $this->assertSame('sun_thu', Site::first()->work_week);
    }

    public function test_site_validation(): void
    {
        $this->actingAs($this->makeAdmin())->post('/admin/sites', ['site_name' => '', 'contact_name' => '', 'contact_phone' => 'call me', 'work_week' => 'sat_wed'])
            ->assertSessionHasErrors(['site_name', 'contact_name', 'contact_phone', 'work_week']);
        $this->assertSame(0, Site::count());
    }

    public function test_admin_can_switch_site_to_sun_thu(): void
    {
        $site = $this->makeSite();
        $this->actingAs($this->makeAdmin())->put("/admin/sites/{$site->id}", [
            'site_name' => $site->site_name, 'address' => $site->address, 'contact_name' => 'X', 'contact_phone' => '03-1', 'work_week' => 'sun_thu',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($site->fresh()->isSunToThu());
    }

    public function test_site_list_shows_work_week_and_active_assignment_count(): void
    {
        $admin = $this->makeAdmin();
        $this->makeManager();
        $site = $this->makeSite('Lapangan Terbang Kuching');
        $tech = $this->makeTechnician();
        $this->makeAssignment($tech, $site, '2027-03-01', '2027-03-02');
        $this->makeAssignment($tech, $site, '2027-02-01', '2027-02-02', ['status' => 'superseded']);

        $this->actingAs($admin)->get('/admin/sites')->assertOk()->assertSee('Lapangan Terbang Kuching')->assertSee('Monday to Friday')
            ->assertViewHas('sites', fn ($sites) => $sites->first()->active_assignments_count === 1);
    }

    public function test_site_form_has_auto_work_week_hint(): void
    {
        $this->actingAs($this->makeAdmin())->get('/admin/sites/create')->assertOk()
            ->assertSee('Working week')->assertSee('kelantan')->assertSee('mentions Kelantan, Terengganu or Kedah');
    }

    public function test_new_employee_form_suggests_next_code(): void
    {
        $admin = $this->makeAdmin();
        $this->assertSame(Employee::nextCode(), 'EMP101');
        $this->actingAs($admin)->get('/admin/employees/create')->assertSee('EMP101');
    }
}
