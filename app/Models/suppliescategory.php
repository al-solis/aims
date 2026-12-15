<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\supplies;

class SuppliesCategory extends Model
{
    protected $table = 'supplies_categories';

    protected $fillable = [
        'name',
        'description',
        'supplies_code',
        'is_active',
        'created_by',
        'updated_by',
    ];

    public function supplies()
    {
        return $this->hasMany(supplies::class, 'category_id');
    }
}
