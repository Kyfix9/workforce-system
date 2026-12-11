<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use App\Support\Csv;
use Illuminate\Http\Request;

/**
 * Reports for managers and administrators. All day counts are WORKING days:
 * assignments use the site's work week, leave uses Monday to Friday.
 */
class ReportController extends Controller
{
    public function index()
    {
        return redirect()->route('reports.leave');
    }

    public function leave(Request $request)
    {
        $filters = $this->filters($request, ['status', 'employee']);

        $rows = LeaveRequest::with('employee.user', 'reviewer')
            ->when($filters['from'] && $filters['to'], fn ($q) => $q->overlapping($filters['from'], $filters['to']))
            ->when($filters['from'] && ! $filters['to'], fn ($q) => $q->whereDate('end_date', '>=', $filters['from']))
            ->when($filters['to'] && ! $filters['from'], fn ($q) => $q->whereDate('start_date', '<=', $filters['to']))
            ->when(in_array($filters['status'], ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['employee'], fn ($q, $id) => $q->where('employee_id', $id))
            ->orderBy('start_date')->get();

        if ($request->query('export') === 'csv') {
            return Csv::download('leave-report.csv',
                ['Employee code', 'Employee', 'Leave type', 'First day', 'Last day', 'Working days', 'Status', 'Reason', 'Reviewed by', 'Remarks'],
                $rows->map(fn ($l) => [
                    $l->employee->employee_code, $l->employee->name, $l->typeLabel(),
                    $l->start_date->toDateString(), $l->end_date->toDateString(),
                    $l->workingDays($filters['from'], $filters['to']), ucfirst($l->status),
                    $l->reason, $l->reviewer?->name, $l->remarks,
                ]));
        }

        return view('reports.leave', [
            'rows' => $rows,
            'filters' => $filters,
            'summary' => [
                'pending' => $rows->where('status', 'pending')->count(),
                'approved' => $rows->where('status', 'approved')->count(),
                'rejected' => $rows->where('status', 'rejected')->count(),
                'approved_days' => $rows->where('status', 'approved')->sum(fn ($l) => $l->workingDays($filters['from'], $filters['to'])),
            ],
            'employees' => Employee::with('user')->orderBy('employee_code')->get(),
        ]);
    }

    public function schedule(Request $request)
    {
        $filters = $this->filters($request, ['status', 'technician', 'site']);
        $status = in_array($filters['status'], ['scheduled', 'superseded', 'all'], true) ? $filters['status'] : 'scheduled';
        $filters['status'] = $status;

        $rows = ScheduleAssignment::with('technician.user', 'site')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($filters['from'], fn ($q, $from) => $q->whereDate('end_date', '>=', $from))
            ->when($filters['to'], fn ($q, $to) => $q->whereDate('start_date', '<=', $to))
            ->when($filters['technician'], fn ($q, $id) => $q->where('technician_employee_id', $id))
            ->when($filters['site'], fn ($q, $id) => $q->where('site_id', $id))
            ->orderBy('start_date')->get();

        if ($request->query('export') === 'csv') {
            return Csv::download('schedule-report.csv',
                ['Technician code', 'Technician', 'Site', 'Working week', 'Start', 'End', 'Working days', 'Status', 'Needs review', 'Notes'],
                $rows->map(fn ($a) => [
                    $a->technician->employee_code, $a->technician->name, $a->site->site_name, $a->site->workWeekLabel(),
                    $a->start_date->toDateString(), $a->end_date->toDateString(),
                    $a->workingDays($filters['from'], $filters['to']), ucfirst($a->status),
                    $a->needs_review ? 'Yes' : 'No', $a->notes,
                ]));
        }

        return view('reports.schedule', [
            'rows' => $rows,
            'filters' => $filters,
            'summary' => [
                'assignments' => $rows->count(),
                'working_days' => $rows->sum(fn ($a) => $a->workingDays($filters['from'], $filters['to'])),
                'technicians' => $rows->pluck('technician_employee_id')->unique()->count(),
                'needs_review' => $rows->where('needs_review', true)->count(),
            ],
            'technicians' => Employee::with('user')->where('is_technician', true)->orderBy('employee_code')->get(),
            'sites' => Site::orderBy('site_name')->get(),
        ]);
    }

    private function filters(Request $request, array $extra): array
    {
        $date = fn ($key) => ($v = $request->query($key)) && strtotime($v) ? date('Y-m-d', strtotime($v)) : null;
        $filters = ['from' => $date('from'), 'to' => $date('to')];
        foreach ($extra as $key) {
            $value = $request->query($key);
            $filters[$key] = in_array($key, ['employee', 'technician', 'site'], true)
                ? ($value !== null && ctype_digit((string) $value) ? (int) $value : null)
                : ($value ?: null);
        }

        return $filters;
    }
}
