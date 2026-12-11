<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Which days of the week are working days.
 *  - mon_fri: Monday to Friday (days off: Saturday, Sunday)
 *  - sun_thu: Sunday to Thursday (days off: Friday, Saturday), used in Kelantan, Terengganu and Kedah
 */
class WorkWeek
{
    public const MON_FRI = 'mon_fri';
    public const SUN_THU = 'sun_thu';

    public const OPTIONS = [
        self::MON_FRI => 'Monday to Friday',
        self::SUN_THU => 'Sunday to Thursday',
    ];

    /** States whose public offices usually work Sunday to Thursday. */
    public const SUN_THU_STATES = ['kelantan', 'terengganu', 'kedah'];

    public static function label(?string $week): string
    {
        return self::OPTIONS[$week] ?? self::OPTIONS[self::MON_FRI];
    }

    public static function isWorkingDay(?string $week, $date): bool
    {
        $dow = Carbon::parse($date)->dayOfWeek; // 0 = Sunday ... 6 = Saturday

        if ($week === self::SUN_THU) {
            return $dow >= Carbon::SUNDAY && $dow <= Carbon::THURSDAY;
        }

        return $dow >= Carbon::MONDAY && $dow <= Carbon::FRIDAY;
    }

    public static function countWorkingDays(?string $week, $start, $end): int
    {
        $count = 0;
        foreach (DateRange::days($start, $end) as $day) {
            if (self::isWorkingDay($week, $day)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Suggest a work week from an address (Kelantan, Terengganu, Kedah => Sunday to Thursday).
     */
    public static function suggestFromAddress(?string $address): string
    {
        $text = strtolower((string) $address);
        foreach (self::SUN_THU_STATES as $state) {
            if (str_contains($text, $state)) {
                return self::SUN_THU;
            }
        }

        return self::MON_FRI;
    }
}
