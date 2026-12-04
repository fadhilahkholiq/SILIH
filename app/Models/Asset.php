<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Asset extends Model
{
    use LogsActivity, SoftDeletes;

    protected $appends = ['image_url'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'location_id',
        'asset_type',
        'sku',
        'qr_token',
        'name',
        'slug',
        'description',
        'usage_guide',
        'image_path',
        'is_public',
        'total_quantity',
        'available_quantity',
        'custom_attributes',
        'checklist_template',
        'requires_approval',
        'deposit_amount',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'asset_type' => AssetType::class,
            'status' => AssetStatus::class,
            'is_public' => 'boolean',
            'requires_approval' => 'boolean',
            'total_quantity' => 'integer',
            'available_quantity' => 'integer',
            'custom_attributes' => 'array',
            'checklist_template' => 'array',
            'deposit_amount' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'category_id',
                'location_id',
                'asset_type',
                'sku',
                'name',
                'description',
                'usage_guide',
                'image_path',
                'total_quantity',
                'available_quantity',
                'custom_attributes',
                'checklist_template',
                'requires_approval',
                'deposit_amount',
                'status',
                'is_public',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(AssetUnit::class);
    }

    public function kitItems(): HasMany
    {
        return $this->hasMany(AssetKitItem::class, 'kit_asset_id');
    }

    public function componentOfKits(): HasMany
    {
        return $this->hasMany(AssetKitItem::class, 'component_asset_id');
    }

    public function locationMovements(): HasMany
    {
        return $this->hasMany(AssetLocationMovement::class);
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function waitlists(): HasMany
    {
        return $this->hasMany(Waitlist::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class);
    }
}
