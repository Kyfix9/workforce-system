<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Employees and accounts: one form creates the login account (users) and the profile (employees) together.
 */
class EmployeeController extends Controller
{
    /** One "Type" filter instead of separate Role and Technician filters. */
    public const TYPES = [
        'technicians' => 'Technicians',
        'office' => 'Office staff (not technicians)',
        'managers' => 'Operations Managers',
        'administrators' => 'Administrators',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        $employees = Employee::with('user')
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->select('employees.*')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('employees.employee_code', 'like', "%{$search}%")
                        ->orWhere('employees.department', 'like', "%{$search}%");
                });
            })
            ->when(in_array($request->query('status'), ['active', 'inactive'], true), fn ($q) => $q->where('employees.employment_status', $request->query('status')))
            ->when($request->query('type'), fn ($q, $type) => match ($type) {
                // Technicians and office staff both have the Employee role; the technician flag tells them apart.
                'technicians' => $q->where('users.role', User::ROLE_EMPLOYEE)->where('employees.is_technician', true),
                'office' => $q->where('users.role', User::ROLE_EMPLOYEE)->where('employees.is_technician', false),
                'managers' => $q->where('users.role', User::ROLE_MANAGER),
                'administrators' => $q->where('users.role', User::ROLE_ADMINISTRATOR),
                default => $q,
            })
            ->orderBy('employees.employee_code')
            ->paginate(20)->withQueryString();

        return view('admin.employees.index', ['employees' => $employees, 'types' => self::TYPES]);
    }

    public function create()
    {
        return view('admin.employees.form', ['employee' => null, 'roles' => User::ROLES, 'nextCode' => Employee::nextCode()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null));

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $user->employee()->create($this->profile($data));
        });

        return redirect()->route('admin.employees.index')->with('status', "Account and employee profile created for {$data['name']}.");
    }

    public function edit(Employee $employee)
    {
        return view('admin.employees.form', ['employee' => $employee->load('user'), 'roles' => User::ROLES, 'nextCode' => null]);
    }

    public function update(Request $request, Employee $employee)
    {
        $data = $request->validate($this->rules($employee));

        if ($employee->user_id === $request->user()->id && $data['role'] !== User::ROLE_ADMINISTRATOR) {
            return back()->withInput()->withErrors(['role' => 'You cannot remove your own administrator role.']);
        }

        DB::transaction(function () use ($data, $employee) {
            $user = $employee->user;
            $user->fill(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();

            $employee->update($this->profile($data));
        });

        return redirect()->route('admin.employees.index')->with('status', "Saved changes for {$data['name']}.");
    }

    private function rules(?Employee $employee): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($employee?->user_id)],
            'password' => [$employee ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'employee_code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('employees', 'employee_code')->ignore($employee?->id)],
            'department' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'is_technician' => ['nullable', 'boolean'],
            'employment_status' => ['required', Rule::in([Employee::STATUS_ACTIVE, Employee::STATUS_INACTIVE])],
        ];
    }

    private function profile(array $data): array
    {
        return [
            'employee_code' => $data['employee_code'],
            'department' => $data['department'],
            'phone' => $data['phone'] ?? null,
            'is_technician' => (bool) ($data['is_technician'] ?? false),
            'employment_status' => $data['employment_status'],
        ];
    }
}
