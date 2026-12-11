<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Services\RosterBuilder;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __invoke(Request $request, RosterBuilder $roster)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'Your account has no employee profile.');

        [$start, $weeks] = RosterBuilder::windowFrom($request, 4);

        return view('employee.schedule', [
            'board' => $roster->build($start, $weeks, collect([$employee->load('user')])),
            'upcoming' => $employee->assignments()->with('site')->active()
                ->whereDate('end_date', '>=', today())->orderBy('start_date')->get(),
            'past' => $employee->assignments()->with('site')->active()
                ->whereDate('end_date', '<', today())->orderByDesc('start_date')->limit(10)->get(),
        ]);
    }
}
