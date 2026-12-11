<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Decides who is told what. Called after the database transaction has committed.
 * URLs are stored as relative paths so they work on any host.
 */
class WorkflowNotifier
{
    public function leaveSubmitted(LeaveRequest $leave): void
    {
        $leave->loadMissing('employee.user');
        $this->toManagers(new WorkflowNotification(
            'leave_submitted',
            'New leave request',
            sprintf('%s requested %s from %s to %s.', $leave->employee->name, strtolower($leave->typeLabel()),
                $leave->start_date->format('d M Y'), $leave->end_date->format('d M Y')),
            route('manager.leave.index', [], false),
        ));
    }

    public function leaveDecided(LeaveRequest $leave): void
    {
        $leave->loadMissing('employee.user');
        $approved = $leave->status === LeaveRequest::STATUS_APPROVED;
        $message = sprintf('Your %s from %s to %s was %s.', strtolower($leave->typeLabel()),
            $leave->start_date->format('d M Y'), $leave->end_date->format('d M Y'), $leave->status);
        if ($leave->remarks) {
            $message .= ' Remarks: '.$leave->remarks;
        }

        $leave->employee->user?->notify(new WorkflowNotification(
            $approved ? 'leave_approved' : 'leave_rejected',
            $approved ? 'Leave approved' : 'Leave rejected',
            $message,
            route('employee.leave.index', [], false),
        ));
    }

    public function needsReview(LeaveRequest $leave, Collection $flagged): void
    {
        if ($flagged->isEmpty()) {
            return;
        }

        $leave->loadMissing('employee.user');
        $this->toManagers(new WorkflowNotification(
            'needs_review',
            'Assignments need review',
            sprintf('%d assignment(s) for %s overlap approved leave (%s – %s).', $flagged->count(), $leave->employee->name,
                $leave->start_date->format('d M Y'), $leave->end_date->format('d M Y')),
            route('manager.review.index', [], false),
        ));
    }

    public function assigned(ScheduleAssignment $assignment, bool $rescheduled = false): void
    {
        $assignment->loadMissing('technician.user', 'site');
        $assignment->technician->user?->notify(new WorkflowNotification(
            'assigned',
            $rescheduled ? 'Assignment rescheduled' : 'New assignment',
            sprintf('You are %s at %s from %s to %s.', $rescheduled ? 'now scheduled' : 'assigned',
                $assignment->site->site_name, $assignment->start_date->format('d M Y'), $assignment->end_date->format('d M Y')),
            route('employee.schedule', [], false),
        ));
    }

    public function unassigned(ScheduleAssignment $old): void
    {
        $old->loadMissing('technician.user', 'site');
        $old->technician->user?->notify(new WorkflowNotification(
            'unassigned',
            'Assignment moved',
            sprintf('Your assignment at %s from %s to %s was given to another technician.', $old->site->site_name,
                $old->start_date->format('d M Y'), $old->end_date->format('d M Y')),
            route('employee.schedule', [], false),
        ));
    }

    public function siteOverlap(ScheduleAssignment $assignment, Collection $others, User $by): void
    {
        $assignment->loadMissing('technician.user', 'site');
        $this->toManagers(new WorkflowNotification(
            'site_overlap',
            'Technician at two sites',
            sprintf('Technician at two sites: %s is at %s (%s) and also at %s. Confirmed by %s.',
                $assignment->technician->name, $assignment->site->site_name, $assignment->dateLabel(),
                $others->map(fn ($o) => $o->site->site_name.' ('.$o->dateLabel().')')->implode(', '), $by->name),
            route('manager.assignments.index', [], false),
        ));
    }

    private function toManagers(WorkflowNotification $notification): void
    {
        Notification::send(User::managers()->get(), $notification);
    }
}
