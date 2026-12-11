<?php

namespace App\Models;

use App\Support\WorkWeek;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasFactory;

    protected $fillable = ['site_name', 'address', 'contact_name', 'contact_phone', 'work_week'];

    protected $attributes = ['work_week' => WorkWeek::MON_FRI];

    public function assignments(): HasMany
    {
        return $this->hasMany(ScheduleAssignment::class);
    }

    public function isWorkingDay($date): bool
    {
        return WorkWeek::isWorkingDay($this->work_week, $date);
    }

    public function countWorkingDays($start, $end): int
    {
        return WorkWeek::countWorkingDays($this->work_week, $start, $end);
    }

    public function workWeekLabel(): string
    {
        return WorkWeek::label($this->work_week);
    }

    public function isSunToThu(): bool
    {
        return $this->work_week === WorkWeek::SUN_THU;
    }

    /** Short word for very narrow boxes, e.g. "Jabatan Imigresen Negeri Selangor" => "JINS". */
    public function shortName(): string
    {
        $letters = collect(preg_split('/\s+/', trim($this->site_name)))
            ->filter()
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return mb_substr($letters, 0, 5) ?: 'Site';
    }

    /** A stable colour per site for the schedule board. */
    public function colour(): string
    {
        $hue = ($this->id * 47) % 360;

        return "hsl({$hue} 65% 42%)";
    }
}
