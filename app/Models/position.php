<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class position extends Model
{
    protected $table = 'positions';

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'is_active',
        'created_by',
        'updated_by',
    ];

}
