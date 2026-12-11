<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Small helpers for inclusive date ranges (start and end day both count).
 */
class DateRange
{
    /**
     * True when [a1, a2] and [b1, b2] share at least one day.
     */
    public static function overlaps($a1, $a2, $b1, $b2): bool
    {
        return self::day($a1) <= self::day($b2) && self::day($b1) <= self::day($a2);
    }

    /**
     * The shared part of two ranges as [start, end], or null when they do not overlap.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public static function intersection($a1, $a2, $b1, $b2): ?array
    {
        if (! self::overlaps($a1, $a2, $b1, $b2)) {
            return null;
        }

        $start = max(self::day($a1), self::day($b1));
        $end = min(self::day($a2), self::day($b2));

        return [Carbon::parse($start), Carbon::parse($end)];
    }

    /**
     * Every day in the range, as Carbon instances.
     *
     * @return Carbon[]
     */
    public static function days($start, $end): array
    {
        $days = [];
        $day = Carbon::parse(self::day($start));
        $last = Carbon::parse(self::day($end));

        while ($day->lte($last)) {
            $days[] = $day->copy();
            $day->addDay();
        }

        return $days;
    }

    /**
     * Normalise any date-like value to a 'Y-m-d' string so comparisons are simple.
     */
    public static function day($value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return Carbon::parse($value)->toDateString();
    }
}
