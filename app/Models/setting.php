<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class setting extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
        'created_by',
        'updated_by',
    ];

    public static function maintenance(): bool
    {
        return static::where('key', 'maintenance')->value('value') === '1';
    }
}
