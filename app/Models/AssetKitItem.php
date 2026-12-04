<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetKitItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'kit_asset_id',
        'component_asset_id',
        'component_unit_id',
        'quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function kitAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'kit_asset_id');
    }

    public function componentAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'component_asset_id');
    }

    public function componentUnit(): BelongsTo
    {
        return $this->belongsTo(AssetUnit::class, 'component_unit_id');
    }
}
