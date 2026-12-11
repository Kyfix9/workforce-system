<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use App\Services\AssignmentService;
use App\Services\ScheduleConflictService;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public const TABS = [
        'active' => 'Active',
        'review' => 'Needs review',
        'history' => 'History (superseded)',
    ];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'active';

        $query = ScheduleAssignment::with('technician.user', 'site', 'assignedBy')
            ->when($tab === 'active', fn ($q) => $q->active())
            ->when($tab === 'review', fn ($q) => $q->active()->where('needs_review', true))
            ->when($tab === 'history', fn ($q) => $q->where('status', ScheduleAssignment::STATUS_SUPERSEDED))
            ->when($request->filled('technician'), fn ($q) => $q->where('technician_employee_id', $request->integer('technician')))
            ->when($request->filled('site'), fn ($q) => $q->where('site_id', $request->integer('site')))
            ->when($this->date($request, 'from'), fn ($q, $from) => $q->whereDate('end_date', '>=', $from))
            ->when($this->date($request, 'to'), fn ($q, $to) => $q->whereDate('start_date', '<=', $to))
            ->orderBy($tab === 'history' ? 'updated_at' : 'start_date', $tab === 'history' ? 'desc' : 'asc');

        return view('manager.assignments.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'assignments' => $query->paginate(15)->withQueryString(),
            'technicians' => Employee::with('user')->where('is_technician', true)->orderBy('employee_code')->get(),
            'sites' => Site::orderBy('site_name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('manager.assignments.form', $this->formData($request) + [
            'assignment' => null,
            'defaults' => [
                'technician_employee_id' => $request->query('technician'),
                'start_date' => $request->query('start'),
                'end_date' => $request->query('end'),
            ],
        ]);
    }

    public function store(Request $request, AssignmentService $service, ScheduleConflictService $conflicts)
    {
        $data = $this->validated($request);
        $confirm = $request->boolean('confirm_overlap');

        $result = $service->create($data, $request->user(), $confirm);

        if ($result['errors']) {
            return $this->refused($request, $result['errors'], $data, null, $conflicts);
        }

        return redirect()->route('manager.assignments.index')
            ->with('status', 'Assignment saved for '.$result['assignment']->technician->name.'.');
    }

    public function edit(Request $request, ScheduleAssignment $assignment)
    {
        abort_unless($assignment->isActive(), 404);
        $assignment->load('technician.user', 'site');

        return view('manager.assignments.form', $this->formData($request) + [
            'assignment' => $assignment,
            'defaults' => [],
        ]);
    }

    public function update(Request $request, ScheduleAssignment $assignment, AssignmentService $service, ScheduleConflictService $conflicts)
    {
        $data = $this->validated($request);
        $confirm = $request->boolean('confirm_overlap');

        $result = $service->reschedule($assignment, $data, $request->user(), $confirm);

        if ($result['errors']) {
            return $this->refused($request, $result['errors'], $data, $assignment->id, $conflicts);
        }

        return redirect()->route('manager.assignments.index')
            ->with('status', 'Assignment rescheduled. The previous version is kept in History.');
    }

    public function review()
    {
        return view('manager.assignments.review', [
            'assignments' => ScheduleAssignment::with('technician.user', 'site')
                ->active()->where('needs_review', true)->orderBy('start_date')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'technician_employee_id' => ['required', 'integer', 'exists:employees,id'],
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'confirm_overlap' => ['nullable', 'boolean'],
        ], [
            'end_date.after_or_equal' => 'The end date cannot be before the start date.',
        ]);
    }

    private function refused(Request $request, array $errors, array $data, ?int $ignoreId, ScheduleConflictService $conflicts)
    {
        $technician = Employee::with('user')->find($data['technician_employee_id']);
        $report = $technician ? $conflicts->report($technician, $data['start_date'], $data['end_date'], $ignoreId) : null;

        return back()
            ->withInput($request->except('confirm_overlap'))
            ->withErrors(['schedule' => $errors])
            ->with('conflict', $report)
            ->with('overlap_confirmable', (bool) ($report['has_site_overlap'] ?? false));
    }

    private function formData(Request $request): array
    {
        return [
            'technicians' => Employee::with('user')->assignable()->orderBy('employee_code')->get(),
            'sites' => Site::orderBy('site_name')->get(),
        ];
    }

    private function date(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return $value && strtotime($value) ? date('Y-m-d', strtotime($value)) : null;
    }
}
