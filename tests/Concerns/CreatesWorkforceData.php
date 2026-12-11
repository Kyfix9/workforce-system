<?php

namespace Tests\Concerns;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use App\Models\User;

/**
 * Small helpers so each test can build exactly the data it needs.
 * Reference week used in most tests: Monday 1 March 2027 to Sunday 7 March 2027.
 */
trait CreatesWorkforceData
{
    private int $codeCounter = 100;

    protected function makeUser(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['role' => $role], $attributes));
        $user->employee()->create([
            'employee_code' => 'EMP'.$this->codeCounter++,
            'department' => $role === User::ROLE_EMPLOYEE ? 'Field Service' : 'Operations',
            'is_technician' => false,
            'employment_status' => 'active',
        ]);

        return $user->load('employee');
    }

    protected function makeAdmin(): User
    {
        return $this->makeUser(User::ROLE_ADMINISTRATOR, ['name' => 'Test Admin']);
    }

    protected function makeManager(string $name = 'Test Manager'): User
    {
        return $this->makeUser(User::ROLE_MANAGER, ['name' => $name]);
    }

    protected function makeTechnician(string $name = 'Tech One', array $profile = []): Employee
    {
        $user = $this->makeUser(User::ROLE_EMPLOYEE, ['name' => $name]);
        $user->employee->update(array_merge(['is_technician' => true], $profile));

        return $user->employee->fresh('user');
    }

    protected function makeOfficeEmployee(string $name = 'Office Staff'): Employee
    {
        return $this->makeUser(User::ROLE_EMPLOYEE, ['name' => $name])->employee->fresh('user');
    }

    protected function makeSite(string $name = 'Test Site', string $week = 'mon_fri', array $attributes = []): Site
    {
        return Site::create(array_merge([
            'site_name' => $name,
            'address' => 'Jalan Ujian, Kuala Lumpur',
            'contact_name' => 'Encik Test',
            'contact_phone' => '03-1234 5678',
            'work_week' => $week,
        ], $attributes));
    }

    protected function makeAssignment(Employee $tech, Site $site, string $start, string $end, array $attributes = []): ScheduleAssignment
    {
        return ScheduleAssignment::create(array_merge([
            'technician_employee_id' => $tech->id,
            'site_id' => $site->id,
            'assigned_by_user_id' => User::where('role', 'manager')->value('id') ?? $this->makeManager('Seed Manager')->id,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'scheduled',
            'needs_review' => false,
        ], $attributes));
    }

    protected function makeLeave(Employee $employee, string $start, string $end, string $status = 'pending', string $type = 'annual', array $attributes = []): LeaveRequest
    {
        return LeaveRequest::create(array_merge([
            'employee_id' => $employee->id,
            'leave_type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
            'reason' => 'Test reason',
        ], $attributes));
    }

    protected function assignmentPayload(Employee $tech, Site $site, string $start, string $end, array $extra = []): array
    {
        return array_merge([
            'technician_employee_id' => $tech->id,
            'site_id' => $site->id,
            'start_date' => $start,
            'end_date' => $end,
            'notes' => 'Test job',
        ], $extra);
    }
}
