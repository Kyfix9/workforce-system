<?php

namespace App\Models;

use App\Support\DateRange;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleAssignment extends Model
{
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';   // the active version
    public const STATUS_SUPERSEDED = 'superseded'; // replaced by a reschedule, kept as history

    protected $fillable = [
        'technician_employee_id', 'site_id', 'assigned_by_user_id',
        'start_date', 'end_date', 'status', 'needs_review', 'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'needs_review' => 'boolean',
    ];

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'technician_employee_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeOverlapping($query, $start, $end)
    {
        return $query->whereDate('start_date', '<=', DateRange::day($end))
            ->whereDate('end_date', '>=', DateRange::day($start));
    }

    /** Working days, using the site's work week, optionally clipped to a window. */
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

        return $this->site->countWorkingDays($start, $end);
    }

    public function dateLabel(): string
    {
        return $this->start_date->format('d M Y').' – '.$this->end_date->format('d M Y');
    }
}
