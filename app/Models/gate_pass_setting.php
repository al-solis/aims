<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class gate_pass_setting extends Model
{
    protected $table = 'gate_pass_settings';

    protected $fillable = [
        'endorsed_by_name',
        'endorsed_by_title',
        'noted_by_name',
        'noted_by_title',
        'approved_by_name',
        'approved_by_title',
        'created_at',
        'updated_at',
    ];

    public static function current(): self
    {
        return static::first() ?? new static([
            'endorsed_by_title' => 'Admin Manageer',
            'noted_by_title' => 'Department Manager',
            'approved_by_title' => 'VP / Comptrollership'
        ]);
    }
}
