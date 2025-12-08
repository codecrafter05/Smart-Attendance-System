<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HikLog extends Model
{
    protected $table = 'hik_logs';

    protected $fillable = [
        'person_id',
        'authentication_datetime',
        'authentication_date',
        'authentication_time',
        'direction',
        'device_name',
        'device_serial_no',
    ];

    protected $casts = [
        'authentication_datetime' => 'datetime',
        'authentication_date' => 'date',
        'authentication_time' => 'datetime',
    ];

    /**
     * Get the employee associated with this log via hikvision_person_id
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'person_id', 'hikvision_person_id');
    }
}
