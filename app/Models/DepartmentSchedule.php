<?php

namespace App\Models;

use App\Traits\AuditableActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentSchedule extends Model
{
    use AuditableActivity;

    protected string $activityLogName = 'schedules';
    protected string $activityModelLabel = 'horario de departamento';
    protected $fillable = [
        'department_id',
        'department_code',
        'department_name',
        'shift_id',
        'biotime_shift_pk',
        'shift_name',
        'timetable_name',
        'check_in',
        'check_out',
        'break_rule_id',
        'break_rule_name',
        'break_mode',
        'break_minutes',
        'break_start_time',
        'break_end_time',
        'auto_deduct_break',
        'start_date',
        'end_date',
        'employees_assigned_count',
        'synced_count',
        'notes',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'auto_deduct_break' => 'boolean',
            'is_demo' => 'boolean',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
