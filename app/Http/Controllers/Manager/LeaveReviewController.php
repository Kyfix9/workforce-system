<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use App\Services\ScheduleConflictService;
use Illuminate\Http\Request;

class LeaveReviewController extends Controller
{
    public function index(Request $request, ScheduleConflictService $conflicts)
    {
        $pending = LeaveRequest::with('employee.user')
            ->where('status', LeaveRequest::STATUS_PENDING)
            ->orderBy('start_date')->get();

        // Show the manager which assignments would need review if the leave is approved.
        $affected = $pending->mapWithKeys(fn ($leave) => [
            $leave->id => $conflicts->overlappingAssignments($leave->employee, $leave->start_date, $leave->end_date),
        ]);

        $decided = LeaveRequest::with('employee.user', 'reviewer')
            ->where('status', '!=', LeaveRequest::STATUS_PENDING)
            ->latest('reviewed_at')->limit(10)->get();

        return view('manager.leave.index', compact('pending', 'affected', 'decided'));
    }

    public function approve(Request $request, LeaveRequest $leave, LeaveService $leaves)
    {
        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:1000']]);

        if ($error = $leaves->decide($leave, LeaveRequest::STATUS_APPROVED, $request->user(), $data['remarks'] ?? null)) {
            return back()->withErrors(['decision' => $error]);
        }

        return back()->with('status', "Leave approved for {$leave->employee->name}.");
    }

    public function reject(Request $request, LeaveRequest $leave, LeaveService $leaves)
    {
        $data = $request->validate(
            ['remarks' => ['required', 'string', 'max:1000']],
            ['remarks.required' => 'Please give a reason (remarks) when rejecting leave.'],
        );

        if ($error = $leaves->decide($leave, LeaveRequest::STATUS_REJECTED, $request->user(), $data['remarks'])) {
            return back()->withErrors(['decision' => $error]);
        }

        return back()->with('status', "Leave rejected for {$leave->employee->name}.");
    }
}
