<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One charged item inside an ATD: a lost asset, a damaged asset,
 * or another chargeable (paraphernalia, supplies, uniform...).
 */
class atd_item extends Model
{
    protected $table = 'atd_items';

    public const TYPE_LOST = 'lost_asset';
    public const TYPE_DAMAGED = 'damaged_asset';
    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'atd_masterlist_id',
        'item_type',
        'asset_id',
        'charge_category',
        'description',
        'incident_date',
        'quantity',
        'unit_cost',
        'acquisition_cost',
        'amount',
        'adjustment_reason',
        'reference_document_path',
        'reference_document_name',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'incident_date' => 'date:Y-m-d',
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'acquisition_cost' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function atd()
    {
        return $this->belongsTo(atd_masterlist::class, 'atd_masterlist_id');
    }

    public function getLabelAttribute(): string
    {
        return match ($this->item_type) {
            self::TYPE_LOST => 'Lost asset',
            self::TYPE_DAMAGED => 'Damaged asset',
            default => ucfirst($this->charge_category ?: 'Other charge'),
        };
    }

    /** Lost / damaged asset items default to the asset's acquisition cost. */
    public function isAssetLinked(): bool
    {
        return $this->asset_id !== null
            && in_array($this->item_type, [self::TYPE_LOST, self::TYPE_DAMAGED], true);
    }

    public function isAdjusted(): bool
    {
        return $this->acquisition_cost !== null
            && round((float) $this->amount, 2) !== round((float) $this->acquisition_cost, 2);
    }
}
