<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class memorandum_receipt_item extends Model
{
    protected $table = 'memorandum_receipt_items';

    protected $fillable = [
        'memorandum_receipt_id',
        'asset_id',
        'asset_code',
        'name',
        'category_name',
        'description',
        'serial',
        'cost',
    ];

    public function receipt()
    {
        return $this->belongsTo(memorandum_receipt::class, 'memorandum_receipt_id');
    }

    public function asset()
    {
        return $this->belongsTo(asset::class, 'asset_id');
    }
}
