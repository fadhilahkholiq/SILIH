<?php

namespace App\Models;

use App\Enums\LoanItemStatus;
use App\Enums\UnitCondition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_id',
        'asset_id',
        'asset_unit_id',
        'parent_kit_asset_id',
        'quantity_loaned',
        'quantity_returned',
        'status',
        'due_at',
        'returned_at',
        'condition_out',
        'condition_in',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LoanItemStatus::class,
            'condition_out' => UnitCondition::class,
            'condition_in' => UnitCondition::class,
            'quantity_loaned' => 'integer',
            'quantity_returned' => 'integer',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function assetUnit(): BelongsTo
    {
        return $this->belongsTo(AssetUnit::class);
    }

    public function parentKitAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'parent_kit_asset_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(LoanInspection::class);
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class);
    }
}
