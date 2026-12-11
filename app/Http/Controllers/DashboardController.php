<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use App\Services\RosterBuilder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, RosterBuilder $roster)
    {
        $user = $request->user();

        if ($user->isEmployee()) {
            return $this->employee($request, $roster);
        }

        [$start, $weeks] = RosterBuilder::windowFrom($request);
        $technicians = Employee::with('user')->assignable()->orderBy('employee_code')->get();
        $board = $roster->build($start, $weeks, $technicians);

        $onLeaveToday = LeaveRequest::with('employee.user')
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->overlapping(today(), today())->get();

        $stats = [
            'technicians' => $technicians->count(),
            'pending_leave' => LeaveRequest::where('status', LeaveRequest::STATUS_PENDING)->count(),
            'needs_review' => ScheduleAssignment::active()->where('needs_review', true)->count(),
            'sites' => Site::count(),
            'active_today' => ScheduleAssignment::active()->overlapping(today(), today())->distinct()->count('technician_employee_id'),
        ];

        return view('dashboard.staff', [
            'board' => $board,
            'onLeaveToday' => $onLeaveToday,
            'stats' => $stats,
            'readOnly' => ! $user->isManager(),
        ]);
    }

    private function employee(Request $request, RosterBuilder $roster)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'Your account has no employee profile. Please contact the administrator.');

        [$start, $weeks] = RosterBuilder::windowFrom($request);
        $board = $roster->build($start, $weeks, collect([$employee->load('user')]));

        $counts = $employee->leaveRequests()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('dashboard.employee', [
            'employee' => $employee,
            'board' => $board,
            'counts' => $counts,
            'upcomingCount' => $employee->assignments()->active()->whereDate('end_date', '>=', today())->count(),
            'recentLeave' => $employee->leaveRequests()->latest()->limit(5)->get(),
            'upcoming' => $employee->assignments()->with('site')->active()
                ->whereDate('end_date', '>=', today())->orderBy('start_date')->limit(5)->get(),
        ]);
    }
}
