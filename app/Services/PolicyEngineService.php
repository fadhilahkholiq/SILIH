<?php

namespace App\Services;

use App\Enums\LoanItemStatus;
use App\Enums\LoanStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\LendingPolicy;
use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PolicyEngineService
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
    ) {}

    public function resolvePolicy(?int $categoryId = null): LendingPolicy
    {
        if ($categoryId !== null) {
            $categoryPolicy = LendingPolicy::query()->where('category_id', $categoryId)->first();
            if ($categoryPolicy !== null) {
                return $categoryPolicy;
            }
        }

        return LendingPolicy::query()->whereNull('category_id')->first()
            ?? new LendingPolicy([
                'max_active_items' => 5,
                'max_loan_days' => 7,
                'max_renewals' => 1,
                'grace_period_days' => 1,
                'auto_suspend_overdue_days' => null,
                'require_bast' => false,
                'require_deposit' => false,
            ]);
    }

    /**
     * Validate checkout against active lending policies.
     *
     * @param  array<int, array{asset_id: int, quantity?: int}>  $items
     *
     * @throws ValidationException
     */
    public function validateCheckout(
        Borrower $borrower,
        array $items,
        CarbonInterface $loanedAt,
        CarbonInterface $dueAt,
        bool $hasSignatures = false,
        bool $hasDeposit = false,
        ?User $actor = null,
        bool $override = false,
    ): void {
        if (! $this->featureToggles->isEnabled('policies')) {
            return;
        }

        $canOverride = $override && $actor !== null && $actor->hasRole(UserRole::SuperAdmin->value);
        $assets = Asset::query()->whereIn('id', collect($items)->pluck('asset_id')->unique())->get()->keyBy('id');

        $currentActiveQty = $this->activeLoanedItemsCount($borrower->id);
        $requestedTotalQty = collect($items)->sum(fn ($item) => max(1, (int) ($item['quantity'] ?? 1)));
        $durationDays = (int) ceil($loanedAt->diffInHours($dueAt, true) / 24);

        $overriddenRules = [];

        foreach ($items as $item) {
            $asset = $assets->get((int) $item['asset_id']);
            $policy = $this->resolvePolicy($asset?->category_id);

            if (($currentActiveQty + $requestedTotalQty) > $policy->max_active_items) {
                if (! $canOverride) {
                    throw ValidationException::withMessages([
                        'items' => [__('policies.quota_exceeded', ['max' => $policy->max_active_items])],
                    ]);
                }
                $overriddenRules[] = 'max_active_items';
            }

            if ($durationDays > $policy->max_loan_days) {
                if (! $canOverride) {
                    throw ValidationException::withMessages([
                        'due_at' => [__('policies.max_days_exceeded', ['max' => $policy->max_loan_days])],
                    ]);
                }
                $overriddenRules[] = 'max_loan_days';
            }

            if ($policy->require_bast && $this->featureToggles->isEnabled('bast_pdf') && ! $hasSignatures) {
                if (! $canOverride) {
                    throw ValidationException::withMessages([
                        'borrower_signature' => [__('policies.bast_required')],
                    ]);
                }
                $overriddenRules[] = 'require_bast';
            }

            if ($policy->require_deposit && $this->featureToggles->isEnabled('deposits') && ! $hasDeposit) {
                if (! $canOverride) {
                    throw ValidationException::withMessages([
                        'deposit' => [__('policies.deposit_required')],
                    ]);
                }
                $overriddenRules[] = 'require_deposit';
            }
        }

        if ($overriddenRules !== [] && $actor !== null) {
            activity()
                ->causedBy($actor)
                ->performedOn($borrower)
                ->withProperties(['overridden_rules' => array_values(array_unique($overriddenRules))])
                ->log('policy_overridden');
        }
    }

    /**
     * Validate reservation request against lending policies.
     *
     * @param  array<int, array{asset_id: int, quantity?: int}>  $items
     *
     * @throws ValidationException
     */
    public function validateReservation(
        Borrower $borrower,
        array $items,
        CarbonInterface $startAt,
        CarbonInterface $endAt,
    ): void {
        if (! $this->featureToggles->isEnabled('policies')) {
            return;
        }

        $assets = Asset::query()->whereIn('id', collect($items)->pluck('asset_id')->unique())->get()->keyBy('id');
        $activeQty = $this->activeLoanedItemsCount($borrower->id) + $this->activeReservedItemsCount($borrower->id);
        $requestedTotalQty = collect($items)->sum(fn ($item) => max(1, (int) ($item['quantity'] ?? 1)));
        $durationDays = (int) ceil($startAt->diffInHours($endAt, true) / 24);

        foreach ($items as $item) {
            $asset = $assets->get((int) $item['asset_id']);
            $policy = $this->resolvePolicy($asset?->category_id);

            if (($activeQty + $requestedTotalQty) > $policy->max_active_items) {
                throw ValidationException::withMessages([
                    'items' => [__('policies.quota_exceeded', ['max' => $policy->max_active_items])],
                ]);
            }

            if ($durationDays > $policy->max_loan_days) {
                throw ValidationException::withMessages([
                    'end_at' => [__('policies.max_days_exceeded', ['max' => $policy->max_loan_days])],
                ]);
            }
        }
    }

    /**
     * Validate renewal against category/global max_renewals and max_loan_days.
     *
     * @throws ValidationException
     */
    public function validateRenewal(
        Loan $loan,
        CarbonInterface $newDueAt,
        ?User $actor = null,
        bool $override = false,
    ): void {
        if (! $this->featureToggles->isEnabled('policies')) {
            return;
        }

        $loan->loadMissing('items.asset');
        $canOverride = $override && $actor !== null && $actor->hasRole(UserRole::SuperAdmin->value);

        $extensionDays = (int) ceil($loan->due_at->diffInHours($newDueAt, true) / 24);
        $overriddenRules = [];

        $items = $loan->items;
        if ($items->isEmpty()) {
            $policies = [$this->resolvePolicy(null)];
        } else {
            $policies = $items->map(fn ($item) => $this->resolvePolicy($item->asset?->category_id))->all();
        }

        foreach ($policies as $policy) {
            if ($loan->renewal_count >= $policy->max_renewals) {
                if (! $canOverride) {
                    throw ValidationException::withMessages([
                        'loan' => [__('policies.max_renewals_exceeded', ['max' => $policy->max_renewals])],
                    ]);
                }
                $overriddenRules[] = 'max_renewals';
            }

            if ($extensionDays > $policy->max_loan_days) {
                if (! $canOverride) {
                    throw ValidationException::withMessages([
                        'due_at' => [__('policies.max_days_exceeded', ['max' => $policy->max_loan_days])],
                    ]);
                }
                $overriddenRules[] = 'max_loan_days';
            }
        }

        if ($overriddenRules !== [] && $actor !== null) {
            activity()
                ->causedBy($actor)
                ->performedOn($loan)
                ->withProperties(['overridden_rules' => array_values(array_unique($overriddenRules))])
                ->log('policy_overridden');
        }
    }

    private function activeLoanedItemsCount(int $borrowerId): int
    {
        return (int) DB::table('loan_items as li')
            ->join('loans as l', 'l.id', '=', 'li.loan_id')
            ->where('l.borrower_id', $borrowerId)
            ->whereIn('l.status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value, LoanStatus::Overdue->value])
            ->whereIn('li.status', [LoanItemStatus::Loaned->value, LoanItemStatus::PartiallyReturned->value])
            ->selectRaw('COALESCE(SUM(li.quantity_loaned - li.quantity_returned), 0) AS agg')
            ->value('agg');
    }

    private function activeReservedItemsCount(int $borrowerId): int
    {
        return (int) DB::table('reservation_items as ri')
            ->join('reservations as r', 'r.id', '=', 'ri.reservation_id')
            ->where('r.borrower_id', $borrowerId)
            ->whereIn('r.status', [ReservationStatus::Pending->value, ReservationStatus::Approved->value])
            ->selectRaw('COALESCE(SUM(ri.quantity), 0) AS agg')
            ->value('agg');
    }
}
