<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use App\Support\WorkWeek;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $employee = $this->employee($request);

        return view('employee.leave.index', [
            'requests' => $employee->leaveRequests()->with('reviewer')->latest()->paginate(15),
        ]);
    }

    public function create()
    {
        return view('employee.leave.create', ['types' => LeaveRequest::TYPES]);
    }

    public function store(Request $request, LeaveService $leaves)
    {
        $employee = $this->employee($request);

        $data = $request->validate([
            'leave_type' => ['required', Rule::in(array_keys(LeaveRequest::TYPES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [
            'end_date.after_or_equal' => 'The last day cannot be before the first day.',
        ]);

        if (WorkWeek::countWorkingDays(LeaveRequest::WORK_WEEK, $data['start_date'], $data['end_date']) === 0) {
            return back()->withInput()->withErrors([
                'start_date' => 'These dates are all days off (Saturday and Sunday). Days off do not need a leave request.',
            ]);
        }

        $clash = $employee->leaveRequests()
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->overlapping($data['start_date'], $data['end_date'])
            ->first();
        if ($clash) {
            return back()->withInput()->withErrors([
                'start_date' => "You already have a {$clash->status} request for {$clash->dateLabel()}.",
            ]);
        }

        $leaves->submit($employee, $data);

        return redirect()->route('employee.leave.index')->with('status', 'Leave request sent. A manager will review it.');
    }

    private function employee(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'Your account has no employee profile.');

        return $employee;
    }
}
