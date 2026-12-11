<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\ScheduleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creating and rescheduling assignments. Both run inside a transaction with a row lock,
 * so two managers cannot double-book the same technician at the same moment.
 */
class AssignmentService
{
    public function __construct(
        private ScheduleConflictService $conflicts,
        private WorkflowNotifier $notifier,
    ) {
    }

    /**
     * @return array{assignment: ?ScheduleAssignment, errors: string[]}
     */
    public function create(array $data, User $by, bool $confirmOverlap = false): array
    {
        $result = DB::transaction(function () use ($data, $by, $confirmOverlap) {
            $technician = Employee::with('user')->lockForUpdate()->findOrFail($data['technician_employee_id']);

            $errors = $this->conflicts->validate($technician, $data['start_date'], $data['end_date'], null, $confirmOverlap);
            if ($errors) {
                return ['assignment' => null, 'errors' => $errors, 'others' => collect()];
            }

            $others = $this->conflicts->overlappingAssignments($technician, $data['start_date'], $data['end_date']);

            $assignment = ScheduleAssignment::create([
                'technician_employee_id' => $technician->id,
                'site_id' => $data['site_id'],
                'assigned_by_user_id' => $by->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => ScheduleAssignment::STATUS_SCHEDULED,
                'needs_review' => false,
                'notes' => $data['notes'] ?? null,
            ]);

            return ['assignment' => $assignment, 'errors' => [], 'others' => $others];
        });

        if ($result['assignment']) {
            $this->notifier->assigned($result['assignment']);
            if ($result['others']->isNotEmpty()) {
                $this->notifier->siteOverlap($result['assignment'], $result['others'], $by);
            }
        }

        return ['assignment' => $result['assignment'], 'errors' => $result['errors']];
    }

    /**
     * Never edits in place: the old row becomes "superseded" and a new "scheduled" row is created.
     *
     * @return array{assignment: ?ScheduleAssignment, errors: string[]}
     */
    public function reschedule(ScheduleAssignment $current, array $data, User $by, bool $confirmOverlap = false): array
    {
        $result = DB::transaction(function () use ($current, $data, $by, $confirmOverlap) {
            $old = ScheduleAssignment::lockForUpdate()->findOrFail($current->id);

            if (! $old->isActive()) {
                return ['assignment' => null, 'errors' => ['This assignment was already replaced. Open the current version instead.'], 'old' => $old, 'others' => collect()];
            }

            $technician = Employee::with('user')->lockForUpdate()->findOrFail($data['technician_employee_id']);

            $errors = $this->conflicts->validate($technician, $data['start_date'], $data['end_date'], $old->id, $confirmOverlap);
            if ($errors) {
                return ['assignment' => null, 'errors' => $errors, 'old' => $old, 'others' => collect()];
            }

            $others = $this->conflicts->overlappingAssignments($technician, $data['start_date'], $data['end_date'], $old->id);

            $old->update(['status' => ScheduleAssignment::STATUS_SUPERSEDED, 'needs_review' => false]);

            $new = ScheduleAssignment::create([
                'technician_employee_id' => $technician->id,
                'site_id' => $data['site_id'],
                'assigned_by_user_id' => $by->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => ScheduleAssignment::STATUS_SCHEDULED,
                'needs_review' => false,
                'notes' => $data['notes'] ?? null,
            ]);

            return ['assignment' => $new, 'errors' => [], 'old' => $old, 'others' => $others];
        });

        if ($new = $result['assignment']) {
            $old = $result['old'];
            $moved = $old->technician_employee_id !== $new->technician_employee_id;
            if ($moved) {
                $this->notifier->unassigned($old);
            }
            $this->notifier->assigned($new, ! $moved);
            if ($result['others']->isNotEmpty()) {
                $this->notifier->siteOverlap($new, $result['others'], $by);
            }
        }

        return ['assignment' => $result['assignment'], 'errors' => $result['errors']];
    }
}
