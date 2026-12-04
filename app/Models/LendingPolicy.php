<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LendingPolicy extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'max_active_items',
        'max_loan_days',
        'max_renewals',
        'grace_period_days',
        'auto_suspend_overdue_days',
        'require_bast',
        'require_deposit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_active_items' => 'integer',
            'max_loan_days' => 'integer',
            'max_renewals' => 'integer',
            'grace_period_days' => 'integer',
            'auto_suspend_overdue_days' => 'integer',
            'require_bast' => 'boolean',
            'require_deposit' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['category_id', 'max_active_items', 'max_loan_days', 'max_renewals', 'grace_period_days', 'auto_suspend_overdue_days', 'require_bast', 'require_deposit'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
