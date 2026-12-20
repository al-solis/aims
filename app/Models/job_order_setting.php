<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class job_order_setting extends Model
{
    protected $table = 'job_order_settings';

    protected $fillable = [
        'checked_by_name',
        'checked_by_title',
        'noted_by_name',
        'noted_by_title',
        'updated_by',
    ];

    public static function current(): self
    {
        return static::first() ?? new static([
            'checked_by_title' => 'I.T. Associate',
            'noted_by_title' => 'Admin Manager',
        ]);
    }
}
