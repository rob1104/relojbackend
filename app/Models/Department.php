<?php

namespace App\Models;

use App\Traits\AuditableActivity;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use AuditableActivity;

    protected string $activityLogName = 'catalogs';
    protected string $activityModelLabel = 'departamento';
    protected $fillable = [
        'code',
        'biotime_pk',
        'needs_push',
        'name',
        'parent_department',
        'employee_count',
        'resigned_count',
        'is_demo',
    ];

    protected function casts(): array
    {
        return ['needs_push' => 'boolean', 'is_demo' => 'boolean'];
    }
}
