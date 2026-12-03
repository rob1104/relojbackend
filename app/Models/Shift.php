<?php

namespace App\Models;

use App\Traits\AuditableActivity;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use AuditableActivity;

    protected string $activityLogName = 'schedules';
    protected string $activityModelLabel = 'turno';
    protected $fillable = [
        'name',
        'biotime_pk',
        'needs_push',
        'timetable',
        'unit',
        'cycle',
        'auto_shift',
        'work_weekend',
        'weekly_schedule',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'needs_push' => 'boolean',
            'is_demo' => 'boolean',
            'work_weekend' => 'boolean',
            'weekly_schedule' => 'array',
        ];
    }
}
