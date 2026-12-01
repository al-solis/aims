<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class employee_dependent extends Model
{
    protected $table = 'employee_dependents';

    protected $fillable = [
        'employee_id',
        'name',
        'relationship',
        'birthdate',
        'created_by',
        'updated_by',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
