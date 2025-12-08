<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Employee extends Model
{
    protected $fillable = [
        'name',
        'email',
        'employee_code',
        'hikvision_person_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get all Hikvision logs for this employee
     */
    public function hikLogs(): HasMany
    {
        return $this->hasMany(HikLog::class, 'person_id', 'hikvision_person_id');
    }

    /**
     * Get all attendance records for this employee
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
