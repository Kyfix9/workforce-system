<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Support\DateRange;
use App\Support\WorkWeek;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Turns assignments and leave into a grid for the schedule board:
 * days (columns) x technicians (rows), with boxes ("segments") placed on the grid.
 *
 * Each assignment/leave is split into one box per stretch of working days,
 * so a box never crosses a day off. Overlapping items stack in lanes.
 */
class RosterBuilder
{
    public const WEEK_OPTIONS = [1, 2, 4];

    /** Width the small "Sun–Thu" tag takes inside a box. */
    public const TAG_PX = 52;

    /**
     * Read ?start=YYYY-MM-DD&weeks=N from the request. The window starts on a Monday.
     *
     * @return array{0: Carbon, 1: int}
     */
    public static function windowFrom(Request $request, int $defaultWeeks = 2): array
    {
        $weeks = (int) $request->query('weeks', $defaultWeeks);
        if (! in_array($weeks, self::WEEK_OPTIONS, true)) {
            $weeks = $defaultWeeks;
        }

        try {
            $start = $request->filled('start') ? Carbon::parse($request->query('start')) : today();
        } catch (\Throwable) {
            $start = today();
        }

        return [$start->startOfWeek(Carbon::MONDAY)->startOfDay(), $weeks];
    }

    /**
     * @param  Collection<int, Employee>  $technicians
     */
    public function build(Carbon $start, int $weeks, Collection $technicians): array
    {
        $count = $weeks * 7;
        $start = $start->copy()->startOfDay();
        $end = $start->copy()->addDays($count - 1);
        $today = today()->toDateString();

        $days = [];
        foreach (DateRange::days($start, $end) as $i => $day) {
            $days[] = [
                'index' => $i,
                'date' => $day->toDateString(),
                'dow' => $day->format('D'),
                'day' => $day->format('j'),
                'month' => $day->format('M'),
                'is_today' => $day->toDateString() === $today,
                'is_weekend' => $day->isWeekend(),
            ];
        }

        $ids = $technicians->pluck('id');

        $assignments = ScheduleAssignment::with('site')
            ->whereIn('technician_employee_id', $ids)
            ->active()
            ->overlapping($start, $end)
            ->orderBy('start_date')
            ->get()
            ->groupBy('technician_employee_id');

        $leaves = LeaveRequest::query()
            ->whereIn('employee_id', $ids)
            ->whereIn('status', [LeaveRequest::STATUS_APPROVED, LeaveRequest::STATUS_PENDING])
            ->overlapping($start, $end)
            ->orderBy('start_date')
            ->get()
            ->groupBy('employee_id');

        // What each technician is doing today (for the chip next to the name).
        $todayAssignments = ScheduleAssignment::with('site')
            ->whereIn('technician_employee_id', $ids)->active()
            ->overlapping($today, $today)->get()->groupBy('technician_employee_id');
        $todayLeave = LeaveRequest::whereIn('employee_id', $ids)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->overlapping($today, $today)->pluck('employee_id')->flip();

        $rows = [];
        foreach ($technicians as $tech) {
            $items = [];
            foreach ($assignments->get($tech->id, collect()) as $a) {
                $items[] = $this->assignmentItem($a);
            }
            foreach ($leaves->get($tech->id, collect()) as $l) {
                $items[] = $this->leaveItem($l);
            }

            $rows[] = $this->buildRow($tech, $items, $start, $count, $todayAssignments->get($tech->id), $todayLeave->has($tech->id));
        }

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'weeks' => $weeks,
            'count' => $count,
            'days' => $days,
            'rows' => $rows,
            'prev' => $start->copy()->subDays($count)->toDateString(),
            'next' => $start->copy()->addDays($count)->toDateString(),
        ];
    }

    private function assignmentItem(ScheduleAssignment $a): array
    {
        $site = $a->site;

        return [
            'type' => 'assign',
            'start' => $a->start_date->toDateString(),
            'end' => $a->end_date->toDateString(),
            'week' => $site->work_week,
            'label' => $site->site_name,
            'short' => $site->shortName(),
            'colour' => $site->colour(),
            'review' => (bool) $a->needs_review,
            'sun_thu' => $site->isSunToThu(),
            'assignment_id' => $a->id,
            'tip' => [
                'title' => $site->site_name,
                'kind' => $a->needs_review ? 'Assignment – needs review' : 'Assignment',
                'dates' => $a->dateLabel(),
                'place' => $site->address ?: 'No address recorded',
                'week' => 'Working week: '.$site->workWeekLabel(),
            ],
        ];
    }

    private function leaveItem(LeaveRequest $l): array
    {
        $approved = $l->status === LeaveRequest::STATUS_APPROVED;
        $type = $l->leave_type;

        return [
            'type' => $approved ? 'leave' : 'pending',
            'start' => $l->start_date->toDateString(),
            'end' => $l->end_date->toDateString(),
            'week' => LeaveRequest::WORK_WEEK,
            'label' => $approved ? "On leave ({$type})" : 'Leave requested',
            'short' => $approved ? 'Leave' : 'Req.',
            'colour' => null,
            'review' => false,
            'sun_thu' => false,
            'assignment_id' => null,
            'tip' => [
                'title' => $approved ? 'On leave ('.$type.')' : 'Leave requested ('.$type.', pending)',
                'kind' => $l->typeLabel(),
                'dates' => $l->dateLabel(),
                'place' => $l->reason ? 'Reason: '.$l->reason : 'Away from all sites',
                'week' => 'Counted on a Monday to Friday week',
            ],
        ];
    }

    private function buildRow(Employee $tech, array $items, Carbon $start, int $count, ?Collection $todayJobs, bool $onLeaveToday): array
    {
        $first = $start->toDateString();

        // Column range of each item inside the window.
        foreach ($items as &$item) {
            $item['c1'] = max(0, $start->diffInDays(Carbon::parse($item['start']), false));
            $item['c2'] = min($count - 1, $start->diffInDays(Carbon::parse($item['end']), false));
        }
        unset($item);

        usort($items, fn ($a, $b) => [$a['c1'], $a['c2']] <=> [$b['c1'], $b['c2']]);

        // Greedy lanes: put each item in the first lane that is free from its first column.
        $laneEnds = [];
        foreach ($items as &$item) {
            $lane = 0;
            while (isset($laneEnds[$lane]) && $laneEnds[$lane] >= $item['c1']) {
                $lane++;
            }
            $laneEnds[$lane] = $item['c2'];
            $item['lane'] = $lane;
        }
        unset($item);

        // Which columns are days off in this row (assignment site's week wins, otherwise Monday to Friday).
        $off = [];
        for ($c = 0; $c < $count; $c++) {
            $off[$c] = ! WorkWeek::isWorkingDay(WorkWeek::MON_FRI, $start->copy()->addDays($c));
        }
        foreach ($items as $item) {
            if ($item['type'] !== 'assign') {
                continue;
            }
            for ($c = $item['c1']; $c <= $item['c2']; $c++) {
                $off[$c] = ! WorkWeek::isWorkingDay($item['week'], $start->copy()->addDays($c));
            }
        }

        $segments = [];
        foreach ($items as $item) {
            $dayOffs = [];
            $boxes = [];
            $run = null;
            for ($c = $item['c1']; $c <= $item['c2'] + 1; $c++) {
                $working = $c <= $item['c2'] && WorkWeek::isWorkingDay($item['week'], $start->copy()->addDays($c));
                if (! $working && $c <= $item['c2']) {
                    $dayOffs[] = $c;
                }
                if ($working) {
                    $run ??= $c;
                } elseif ($run !== null) {
                    $boxes[] = $this->segment($item, $run, $c - $run, $count, $start);
                    $run = null;
                }
            }
            foreach ($boxes as $box) {
                $box['day_offs'] = $dayOffs;
                $segments[] = $box;
            }
        }

        $sundayWork = [];
        foreach ($segments as $seg) {
            foreach ($seg['sunday_offsets'] as $o) {
                $sundayWork[] = $seg['col'] + $o;
            }
        }

        $chip = 'Not assigned';
        $chipType = 'none';
        if ($todayJobs && $todayJobs->isNotEmpty()) {
            $chip = 'At '.$todayJobs->first()->site->site_name;
            $chipType = 'site';
        } elseif ($onLeaveToday) {
            $chip = 'On leave today';
            $chipType = 'leave';
        }

        return [
            'employee_id' => $tech->id,
            'name' => $tech->name,
            'code' => $tech->employee_code,
            'chip' => $chip,
            'chip_type' => $chipType,
            'lanes' => max(1, count($laneEnds)),
            'off' => $off,
            'sunday_work' => $sundayWork,
            'segments' => $segments,
            'empty' => $segments === [],
        ];
    }

    private function segment(array $item, int $col, int $span, int $count, Carbon $start): array
    {
        // Sundays inside this box (only possible for Sunday-to-Thursday sites), as offsets from the box's first column.
        $sundays = [];
        for ($i = 0; $i < $span; $i++) {
            if ($start->copy()->addDays($col + $i)->isSunday()) {
                $sundays[] = $i;
            }
        }

        // Use the full label when it fits on two lines; otherwise a short word, so text is never cut off.
        $compact = ! self::fitsTwoLines($item['label'], $span, $count);

        return [
            'type' => $item['type'],
            'col' => $col,
            'span' => $span,
            'lane' => $item['lane'],
            'label' => $item['label'],
            'short_label' => $item['short'],
            'compact' => $compact,
            'colour' => $item['colour'],
            'review' => $item['review'],
            'sun_thu' => $item['sun_thu'],
            // The tag is shown only when the full label still fits beside it: the label always wins.
            'show_sun_thu_tag' => $item['sun_thu'] && ! $compact && self::fitsTwoLines($item['label'], $span, $count, self::TAG_PX),
            'assignment_id' => $item['assignment_id'],
            'day_offs' => [],
            'sunday_offsets' => $sundays,
            'tip' => $item['tip'],
        ];
    }

    /**
     * Rough check whether a label fits in two lines of a box `span` columns wide.
     * Column widths follow the board's minimum widths (96 / 54 / 34 px) on a typical laptop screen.
     */
    public static function fitsTwoLines(string $label, int $span, int $count, int $reservePx = 0): bool
    {
        $columnPx = match (true) {
            $count <= 7 => 130,
            $count <= 14 => 66,
            default => 38,
        };
        $charsPerLine = max(1, (int) floor(($span * $columnPx - 20 - $reservePx) / 6.4));

        // Greedy word wrap, the same way the browser breaks lines.
        $lines = 1;
        $used = 0;
        foreach (preg_split('/\s+/', trim($label)) as $word) {
            $len = mb_strlen($word);
            if ($len > $charsPerLine) {
                return false;
            }
            if ($used === 0) {
                $used = $len;
            } elseif ($used + 1 + $len <= $charsPerLine) {
                $used += 1 + $len;
            } else {
                $lines++;
                $used = $len;
            }
        }

        return $lines <= 2;
    }
}
