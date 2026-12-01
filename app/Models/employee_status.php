<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class employee_status extends Model
{
    protected $table = 'employee_statuses';

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'created_by',
        'updated_by',
    ];
}
