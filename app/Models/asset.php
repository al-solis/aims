<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\category;
use App\Models\location;
use App\Models\employee;
use App\Models\supplier;

class asset extends Model
{
    protected $table = "assets";

    protected $fillable = ([
        'asset_code',
        'name',
        'description',
        'category_id',
        'subcategory',
        'cost',
        'pms_date',
        'function_test',
        'supplier_id',
        'etr_no',
        'placed_in_service_date',
        'depreciation_start_months',
        'useful_life_months',
        'salvage_value',
        'purchase_date',
        'status',
        'manufacturer',
        'caliber',
        'model',
        'serial',
        'assigned_to',
        'location_id',
        'subloc_id',
        'condition',
        'warranty',
        'remarks',
        'created_by',
        'updated_by',
    ]);

    public function location()
    {
        return $this->belongsTo(location::class, 'location_id');
    }

    public function category()
    {
        return $this->belongsTo(category::class, 'category_id');
    }

    public function assigned_user()
    {
        return $this->belongsTo(employee::class, 'assigned_to');
    }

    public function licenses()
    {
        return $this->hasMany(asset_license::class, 'asset_id');
    }

    public function duty_orders()
    {
        return $this->hasMany(duty_order::class, 'asset_id');
    }

    public function canBeTransferred()
    {
        return in_array($this->status, [1, 2, 3]);
    }

    public function supplier()
    {
        return $this->belongsTo(supplier::class, 'supplier_id');
    }
}
