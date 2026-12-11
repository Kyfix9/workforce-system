<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Support\DateRange;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * All scheduling rules in one place:
 *  - only active technicians can be assigned
 *  - end date not before start date
 *  - no two active assignments on the same days (unless the manager confirms on purpose)
 *  - never during approved leave (this can never be overridden)
 */
class ScheduleConflictService
{
    /**
     * Check a proposed assignment. Returns a list of human-readable errors (empty = OK).
     *
     * @param  int|null  $ignoreId  assignment being replaced (when rescheduling)
     * @param  bool  $allowSiteOverlap  true when the manager has confirmed "two sites on the same days"
     * @return string[]
     */
    public function validate(Employee $technician, $start, $end, ?int $ignoreId = null, bool $allowSiteOverlap = false): array
    {
        $errors = [];

        if (! $technician->isAssignable()) {
            $errors[] = "{$technician->name} is not an active technician and cannot be assigned to a site.";
        }

        if (DateRange::day($end) < DateRange::day($start)) {
            $errors[] = 'The end date cannot be before the start date.';

            return $errors; // the overlap checks make no sense with a reversed range
        }

        foreach ($this->overlappingApprovedLeave($technician, $start, $end) as $leave) {
            $errors[] = sprintf(
                '%s is on approved %s from %s to %s. Approved leave cannot be overridden.',
                $technician->name,
                strtolower($leave->typeLabel()),
                $leave->start_date->format('d M Y'),
                $leave->end_date->format('d M Y'),
            );
        }

        if (! $allowSiteOverlap) {
            foreach ($this->overlappingAssignments($technician, $start, $end, $ignoreId) as $other) {
                $errors[] = sprintf(
                    '%s already has another assignment at %s from %s to %s. Confirm below if they should work at two sites on the same days.',
                    $technician->name,
                    $other->site->site_name,
                    $other->start_date->format('d M Y'),
                    $other->end_date->format('d M Y'),
                );
            }
        }

        return $errors;
    }

    /**
     * Active (scheduled) assignments of the technician that share at least one day with the range.
     */
    public function overlappingAssignments(Employee $technician, $start, $end, ?int $ignoreId = null): Collection
    {
        if (DateRange::day($end) < DateRange::day($start)) {
            return collect();
        }

        return ScheduleAssignment::query()
            ->with('site')
            ->where('technician_employee_id', $technician->id)
            ->active()
            ->overlapping($start, $end)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Approved leave of the employee that shares at least one day with the range.
     * Pending and rejected leave never block.
     */
    public function overlappingApprovedLeave(Employee $employee, $start, $end): Collection
    {
        if (DateRange::day($end) < DateRange::day($start)) {
            return collect();
        }

        return LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->overlapping($start, $end)
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Explain where a proposed range clashes, for the conflict panel.
     *
     * @return array{
     *   start: string, end: string,
     *   clashes: array<int, array{type: string, label: string, start: string, end: string}>,
     *   days: array<int, array{date: string, clash: bool}>,
     *   runs: array<int, array{clash: bool, start: string, end: string, days: int}>,
     *   free: array<int, array{start: string, end: string, days: int}>,
     *   has_site_overlap: bool, has_leave: bool
     * }|null
     */
    public function report(Employee $technician, $start, $end, ?int $ignoreId = null): ?array
    {
        if (! $start || ! $end || DateRange::day($end) < DateRange::day($start)) {
            return null;
        }

        $start = DateRange::day($start);
        $end = DateRange::day($end);
        $clashes = [];

        foreach ($this->overlappingAssignments($technician, $start, $end, $ignoreId) as $a) {
            [$s, $e] = DateRange::intersection($start, $end, $a->start_date, $a->end_date);
            $clashes[] = ['type' => 'assignment', 'label' => 'Assignment at '.$a->site->site_name, 'start' => $s->toDateString(), 'end' => $e->toDateString()];
        }

        foreach ($this->overlappingApprovedLeave($technician, $start, $end) as $l) {
            [$s, $e] = DateRange::intersection($start, $end, $l->start_date, $l->end_date);
            $clashes[] = ['type' => 'leave', 'label' => 'Approved '.strtolower($l->typeLabel()), 'start' => $s->toDateString(), 'end' => $e->toDateString()];
        }

        if ($clashes === []) {
            return null;
        }

        $days = [];
        foreach (DateRange::days($start, $end) as $day) {
            $date = $day->toDateString();
            $clash = collect($clashes)->contains(fn ($c) => $c['start'] <= $date && $date <= $c['end']);
            $days[] = ['date' => $date, 'clash' => $clash];
        }

        // Group consecutive days with the same state into runs.
        $runs = [];
        foreach ($days as $d) {
            $last = array_key_last($runs);
            if ($last !== null && $runs[$last]['clash'] === $d['clash']) {
                $runs[$last]['end'] = $d['date'];
                $runs[$last]['days']++;
            } else {
                $runs[] = ['clash' => $d['clash'], 'start' => $d['date'], 'end' => $d['date'], 'days' => 1];
            }
        }

        $free = array_values(array_map(
            fn ($r) => ['start' => $r['start'], 'end' => $r['end'], 'days' => $r['days']],
            array_filter($runs, fn ($r) => ! $r['clash'])
        ));

        return [
            'start' => $start,
            'end' => $end,
            'clashes' => $clashes,
            'days' => $days,
            'runs' => $runs,
            'free' => $free,
            'has_site_overlap' => collect($clashes)->contains('type', 'assignment'),
            'has_leave' => collect($clashes)->contains('type', 'leave'),
        ];
    }

    /**
     * When leave is approved, mark the employee's active assignments that overlap it as "needs review".
     * Nothing is deleted. Returns the flagged assignments.
     */
    public function flagAssignmentsAffectedBy(LeaveRequest $leave): Collection
    {
        $affected = ScheduleAssignment::query()
            ->with('site')
            ->where('technician_employee_id', $leave->employee_id)
            ->active()
            ->overlapping($leave->start_date, $leave->end_date)
            ->get();

        foreach ($affected as $assignment) {
            if (! $assignment->needs_review) {
                $assignment->update(['needs_review' => true]);
            }
        }

        return $affected;
    }

    public static function formatDate(string $date): string
    {
        return Carbon::parse($date)->format('d M Y');
    }
}
