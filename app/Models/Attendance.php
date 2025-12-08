<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id',
        'date',
        'check_in',
        'check_out',
        'working_hours_minutes',
        'late_minutes',
        'early_leave_minutes',
        'status',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
    ];

    /**
     * Get the employee for this attendance record
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get working hours in hours format (e.g., 7.5 hours)
     */
    public function getWorkingHoursAttribute(): float
    {
        return round($this->working_hours_minutes / 60, 2);
    }
}
