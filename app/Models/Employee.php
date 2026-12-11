<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = ['user_id', 'employee_code', 'department', 'phone', 'is_technician', 'employment_status'];

    protected $casts = ['is_technician' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ScheduleAssignment::class, 'technician_employee_id');
    }

    /** Only active technicians can be sent to a site. */
    public function isAssignable(): bool
    {
        return $this->is_technician && $this->employment_status === self::STATUS_ACTIVE;
    }

    public function scopeAssignable($query)
    {
        return $query->where('is_technician', true)->where('employment_status', self::STATUS_ACTIVE);
    }

    public function getNameAttribute(): string
    {
        return $this->user?->name ?? $this->employee_code;
    }

    /** Next free code such as EMP023. */
    public static function nextCode(): string
    {
        $max = static::query()->pluck('employee_code')
            ->map(fn ($code) => (int) preg_replace('/\D/', '', $code))
            ->max() ?? 0;

        return sprintf('EMP%03d', $max + 1);
    }
}
