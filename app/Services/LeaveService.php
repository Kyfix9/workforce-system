<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeaveService
{
    public function __construct(
        private ScheduleConflictService $conflicts,
        private WorkflowNotifier $notifier,
    ) {
    }

    public function submit(Employee $employee, array $data): LeaveRequest
    {
        $leave = $employee->leaveRequests()->create([
            'leave_type' => $data['leave_type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'] ?? null,
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->notifier->leaveSubmitted($leave);

        return $leave;
    }

    /**
     * Approve or reject. One decision per request: returns an error message if already decided.
     */
    public function decide(LeaveRequest $leave, string $decision, User $reviewer, ?string $remarks = null): ?string
    {
        $result = DB::transaction(function () use ($leave, $decision, $reviewer, $remarks) {
            $locked = LeaveRequest::lockForUpdate()->findOrFail($leave->id);

            if (! $locked->isPending()) {
                return ['error' => "This request was already {$locked->status}. A decision cannot be changed."];
            }

            $locked->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'remarks' => $remarks,
            ]);

            $flagged = $decision === LeaveRequest::STATUS_APPROVED
                ? $this->conflicts->flagAssignmentsAffectedBy($locked)
                : collect();

            return ['error' => null, 'leave' => $locked, 'flagged' => $flagged];
        });

        if ($result['error']) {
            return $result['error'];
        }

        $this->notifier->leaveDecided($result['leave']);
        $this->notifier->needsReview($result['leave'], $result['flagged']);

        return null;
    }
}
