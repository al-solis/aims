<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\employee_id as EmployeeId;
use App\Models\EmployeeHistory;
use App\Models\location;
use App\Models\position;
use App\Models\employee_status;
use App\Models\employee_credential;
use App\Models\atd_masterlist;
use App\Models\department;

class employee extends Model
{
    protected $table = 'employees';

    protected $fillable = [
        'employee_code',
        'first_name',
        'middle_name',
        'last_name',
        'hire_date',
        'termination_date',
        'rehirable',
        'gender',
        'marital_status',
        'date_of_birth',
        'email',
        'mobile',
        'position',
        'position_id',
        'location_id',
        'department_id',
        'employment_type',
        'monthly_salary',
        'daily_rate',
        'sss_rate',
        'philhealth_rate',
        'pagibig_rate',
        'policy_name',
        'policy_no',
        'policy_coverage',
        'policy_start',
        'policy_end',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'highest_education',
        'school',
        'course',
        'year_attended',
        'emergency_contact',
        'emergency_phone',
        'status',
        'status_id',
        'photo_path',
        'egovph_id',
        'linked_in',
        'facebook',
        'twitter',
        'instagram',
        'created_by',
        'updated_by',
    ];

    public function location()
    {
        return $this->belongsTo(location::class, 'location_id');
    }

    public function employeeIds()
    {
        return $this->hasMany(EmployeeId::class);
    }

    public function employeeHistories()
    {
        return $this->hasMany(EmployeeHistory::class, 'employee_id');
    }

    public function uploadedFiles()
    {
        return $this->hasMany(uploaded_file::class, 'employee_id');
    }

    public function employeePosition()
    {
        return $this->belongsTo(position::class, 'position_id');
    }

    public function employeeStatus()
    {
        return $this->belongsTo(employee_status::class, 'status_id');
    }

    public function credentials()
    {
        return $this->hasMany(employee_credential::class, 'employee_id');
    }

    public function atdEntries()
    {
        return $this->hasMany(atd_masterlist::class, 'employee_id');
    }

    public function department()
    {
        return $this->belongsTo(department::class, 'department_id');
    }

}
