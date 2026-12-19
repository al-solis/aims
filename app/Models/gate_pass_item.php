<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class gate_pass_item extends Model
{
    protected $table = 'gate_pass_items';

    protected $fillable = [
        'gate_pass_id',
        'item_type',
        'asset_id',
        'supply_id',
        'qty',
        'unit',
        'classification',
        'item_code',
        'description',
        'serial',
    ];

    public function gatePass()
    {
        return $this->belongsTo(gate_pass::class, 'gate_pass_id');
    }
}
