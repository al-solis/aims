<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class maintenance_item extends Model
{
    protected $table = 'maintenance_items';

    protected $fillable = ['maintenance_id', 'asset_id', 'problem', 'previous_status'];

    public function maintenance()
    {
        return $this->belongsTo(Maintenance::class, 'maintenance_id');
    }

    public function asset()
    {
        return $this->belongsTo(asset::class, 'asset_id');
    }
}
