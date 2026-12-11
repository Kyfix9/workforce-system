<?php

namespace Tests\Unit;

use App\Support\Csv;
use App\Support\DateRange;
use App\Support\WorkWeek;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_overlap_is_inclusive_at_both_ends(): void
    {
        $this->assertTrue(DateRange::overlaps('2027-03-01', '2027-03-05', '2027-03-05', '2027-03-09'));
        $this->assertTrue(DateRange::overlaps('2027-03-05', '2027-03-09', '2027-03-01', '2027-03-05'));
    }

    public function test_back_to_back_ranges_do_not_overlap(): void
    {
        $this->assertFalse(DateRange::overlaps('2027-03-01', '2027-03-05', '2027-03-06', '2027-03-09'));
    }

    public function test_containment_overlaps(): void
    {
        $this->assertTrue(DateRange::overlaps('2027-03-01', '2027-03-31', '2027-03-10', '2027-03-11'));
    }

    public function test_intersection(): void
    {
        [$s, $e] = DateRange::intersection('2027-03-01', '2027-03-10', '2027-03-08', '2027-03-20');
        $this->assertSame(['2027-03-08', '2027-03-10'], [$s->toDateString(), $e->toDateString()]);
        $this->assertNull(DateRange::intersection('2027-03-01', '2027-03-02', '2027-03-03', '2027-03-04'));
    }

    public function test_days_lists_each_day(): void
    {
        $this->assertCount(7, DateRange::days('2027-03-01', '2027-03-07'));
        $this->assertCount(0, DateRange::days('2027-03-07', '2027-03-01'));
    }

    public function test_work_week_counts(): void
    {
        $this->assertSame(5, WorkWeek::countWorkingDays('mon_fri', '2027-03-01', '2027-03-07'));
        $this->assertSame(0, WorkWeek::countWorkingDays('mon_fri', '2027-03-06', '2027-03-07'));
        $this->assertSame(1, WorkWeek::countWorkingDays('sun_thu', '2027-03-05', '2027-03-07'));
    }

    public function test_work_week_suggestion_from_address(): void
    {
        $this->assertSame('sun_thu', WorkWeek::suggestFromAddress('Kota Bharu, KELANTAN'));
        $this->assertSame('sun_thu', WorkWeek::suggestFromAddress('Alor Setar, Kedah'));
        $this->assertSame('sun_thu', WorkWeek::suggestFromAddress('Kuala Terengganu'));
        $this->assertSame('mon_fri', WorkWeek::suggestFromAddress('Shah Alam, Selangor'));
        $this->assertSame('mon_fri', WorkWeek::suggestFromAddress(null));
    }

    public function test_csv_neutralises_formula_cells(): void
    {
        foreach (['=1+1', '+1', '-1', '@A1', "\tX"] as $bad) {
            $this->assertSame("'".$bad, Csv::neutralise($bad));
        }
        $this->assertSame('Normal text', Csv::neutralise('Normal text'));
        $this->assertSame('2027-03-01', Csv::neutralise('2027-03-01'));
        $this->assertSame('', Csv::neutralise(null));
    }
}
