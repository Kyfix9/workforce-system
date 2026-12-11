<?php

namespace App\Models;

use App\Support\DateRange;
use App\Support\WorkWeek;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const TYPES = ['annual' => 'Annual leave', 'emergency' => 'Emergency leave'];

    /** Leave is counted on a Monday to Friday week (see Known limitations). */
    public const WORK_WEEK = WorkWeek::MON_FRI;

    protected $fillable = [
        'employee_id', 'leave_type', 'start_date', 'end_date', 'reason',
        'status', 'reviewed_by', 'reviewed_at', 'remarks',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->leave_type] ?? ucfirst($this->leave_type);
    }

    /** Working days (Monday to Friday), optionally clipped to a window. */
    public function workingDays($from = null, $to = null): int
    {
        $start = DateRange::day($this->start_date);
        $end = DateRange::day($this->end_date);
        if ($from && DateRange::day($from) > $start) {
            $start = DateRange::day($from);
        }
        if ($to && DateRange::day($to) < $end) {
            $end = DateRange::day($to);
        }
        if ($start > $end) {
            return 0;
        }

        return WorkWeek::countWorkingDays(self::WORK_WEEK, $start, $end);
    }

    public function dateLabel(): string
    {
        return $this->start_date->format('d M Y').' – '.$this->end_date->format('d M Y');
    }

    public function scopeOverlapping($query, $start, $end)
    {
        return $query->whereDate('start_date', '<=', DateRange::day($end))
            ->whereDate('end_date', '>=', DateRange::day($start));
    }
}
