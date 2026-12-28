<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\issuance_header;
use App\Models\supplies;
use App\Models\uom;
use App\Models\asset;

class issuance_detail extends Model
{
    protected $table = 'issuance_details';

    protected $fillable = [
        'issuance_header_id',
        'supply_id',
        'quantity',
        'uom_id',
        'unit_cost',
        'total_cost',
        'asset_id',
        'unused_qty',
        'return_qty',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unused_qty' => 'float',
        'return_qty' => 'float',
    ];

    public function issuanceHeader()
    {
        return $this->belongsTo(issuance_header::class, 'issuance_header_id');
    }

    public function supply()
    {
        return $this->belongsTo(supplies::class, 'supply_id');
    }

    public function asset()
    {
        return $this->belongsTo(asset::class, 'asset_id');
    }

    public function uom()
    {
        return $this->belongsTo(uom::class, 'uom_id');
    }
}
