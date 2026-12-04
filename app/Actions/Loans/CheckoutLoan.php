<?php

namespace App\Actions\Loans;

use App\Enums\DepositStatus;
use App\Enums\InspectionPhase;
use App\Enums\LoanItemStatus;
use App\Enums\LoanStatus;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\AssetUnit;
use App\Models\Borrower;
use App\Models\Deposit;
use App\Models\InspectionPhoto;
use App\Models\Loan;
use App\Models\LoanInspection;
use App\Models\LoanItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\FeatureToggleService;
use App\Services\PolicyEngineService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CheckoutLoan
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly FeatureToggleService $featureToggles,
        private readonly GenerateBastPdf $generateBastPdf,
        private readonly PolicyEngineService $policyEngine,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<int, UploadedFile>>  $itemPhotos
     */
    public function execute(array $data, User $operator, array $itemPhotos = []): Loan
    {
        $bastEnabled = $this->featureToggles->isEnabled('bast_pdf');
        $depositsEnabled = $this->featureToggles->isEnabled('deposits');

        return DB::transaction(function () use ($data, $operator, $itemPhotos, $bastEnabled, $depositsEnabled): Loan {
            $borrower = Borrower::query()->whereKey($data['borrower_id'])->lockForUpdate()->firstOrFail();

            if ($borrower->is_suspended && ($borrower->suspended_until === null || $borrower->suspended_until->isFuture())) {
                throw ValidationException::withMessages([
                    'borrower_id' => [__('loans.borrower_suspended')],
                ]);
            }

            $loanedAt = CarbonImmutable::now();
            $dueAt = CarbonImmutable::parse((string) $data['due_at']);

            if ($dueAt->lessThanOrEqualTo($loanedAt)) {
                throw ValidationException::withMessages([
                    'due_at' => [__('loans.due_at_must_be_future')],
                ]);
            }

            $rawItems = $data['items'] ?? [];
            $hasSignatures = ! empty($data['borrower_signature']) && ! empty($data['operator_signature']);
            $hasDeposit = ! empty($data['deposit']['type']);

            $this->policyEngine->validateCheckout(
                $borrower,
                $rawItems,
                $loanedAt,
                $dueAt,
                $hasSignatures,
                $hasDeposit,
                $operator,
                (bool) ($data['policy_override'] ?? false),
            );

            $expandedLines = $this->availability->lockAndVerifyCheckout(
                $rawItems,
                $loanedAt,
                $dueAt,
                $data['reservation_id'] ?? null,
            );

            $loanCode = $this->generateLoanCode();

            $borrowerSigPath = $bastEnabled
                ? $this->storeSignatureDataUrl($data['borrower_signature'] ?? null, "signatures/{$loanCode}-borrower.png")
                : null;
            $operatorSigPath = $bastEnabled
                ? $this->storeSignatureDataUrl($data['operator_signature'] ?? null, "signatures/{$loanCode}-operator.png")
                : null;

            $loan = Loan::query()->create([
                'loan_code' => $loanCode,
                'borrower_id' => $borrower->id,
                'reservation_id' => $data['reservation_id'] ?? null,
                'operator_id' => $operator->id,
                'status' => LoanStatus::Active->value,
                'loaned_at' => $loanedAt,
                'due_at' => $dueAt,
                'purpose' => $data['purpose'] ?? null,
                'borrower_signature_path' => $borrowerSigPath,
                'operator_signature_path' => $operatorSigPath,
                'notes' => $data['notes'] ?? null,
            ]);

            // Build lookup from requested root asset_id / asset_unit_id to inspection metadata & photos
            $metaByTarget = [];
            foreach ($rawItems as $idx => $rawItem) {
                $metaKey = $rawItem['asset_id'].':'.($rawItem['asset_unit_id'] ?? '');
                $metaByTarget[$metaKey] = [
                    'condition_out' => $rawItem['condition_out'] ?? UnitCondition::Good->value,
                    'checklist_results' => $rawItem['checklist_results'] ?? null,
                    'notes' => $rawItem['notes'] ?? null,
                    'photos' => $itemPhotos[$idx] ?? [],
                ];
            }

            $affectedAssetIds = [];

            foreach ($expandedLines as $line) {
                $affectedAssetIds[] = $line['asset_id'];
                if ($line['parent_kit_asset_id'] !== null) {
                    $affectedAssetIds[] = $line['parent_kit_asset_id'];
                }

                $lookupKey = $line['parent_kit_asset_id'] !== null
                    ? $line['parent_kit_asset_id'].':'
                    : $line['asset_id'].':'.($line['asset_unit_id'] ?? '');

                $meta = $metaByTarget[$lookupKey]
                    ?? $metaByTarget[$line['asset_id'].':']
                    ?? [
                        'condition_out' => UnitCondition::Good->value,
                        'checklist_results' => null,
                        'notes' => null,
                        'photos' => [],
                    ];

                $loanItem = LoanItem::query()->create([
                    'loan_id' => $loan->id,
                    'asset_id' => $line['asset_id'],
                    'asset_unit_id' => $line['asset_unit_id'],
                    'parent_kit_asset_id' => $line['parent_kit_asset_id'],
                    'quantity_loaned' => $line['quantity'],
                    'quantity_returned' => 0,
                    'status' => LoanItemStatus::Loaned->value,
                    'due_at' => $dueAt,
                    'condition_out' => $meta['condition_out'],
                    'notes' => $meta['notes'],
                ]);

                if ($line['asset_unit_id'] !== null) {
                    AssetUnit::query()
                        ->whereKey($line['asset_unit_id'])
                        ->update(['status' => UnitStatus::Loaned->value]);
                }

                $inspection = LoanInspection::query()->create([
                    'loan_item_id' => $loanItem->id,
                    'phase' => InspectionPhase::Checkout->value,
                    'inspector_id' => $operator->id,
                    'checklist_results' => $meta['checklist_results'],
                    'condition' => $meta['condition_out'],
                    'notes' => $meta['notes'],
                    'inspected_at' => $loanedAt,
                ]);

                foreach ($meta['photos'] as $photo) {
                    if ($photo instanceof UploadedFile) {
                        $path = $photo->store("inspections/{$loanCode}", 'local');
                        InspectionPhoto::query()->create([
                            'loan_inspection_id' => $inspection->id,
                            'file_path' => $path,
                            'created_at' => $loanedAt,
                        ]);
                    }
                }
            }

            $this->availability->syncAssetsAndParentKits($affectedAssetIds);

            if ($depositsEnabled && ! empty($data['deposit']['type'])) {
                Deposit::query()->create([
                    'loan_id' => $loan->id,
                    'type' => $data['deposit']['type'],
                    'amount' => $data['deposit']['amount'] ?? null,
                    'description' => $data['deposit']['description'] ?? null,
                    'status' => DepositStatus::Held->value,
                    'received_by' => $operator->id,
                    'notes' => $data['deposit']['notes'] ?? null,
                ]);
            }

            if ($bastEnabled) {
                $this->generateBastPdf->execute($loan);
            }

            return $loan->fresh(['borrower', 'operator', 'items.asset', 'items.assetUnit', 'deposits']);
        });
    }

    private function generateLoanCode(): string
    {
        $prefix = (string) (Setting::query()->where('key', 'numbering.loan_prefix')->value('value') ?? 'LN');
        $ym = now()->format('Ym');
        $base = strtoupper($prefix).'-'.$ym;
        $seq = Loan::query()->where('loan_code', 'like', "{$base}-%")->count() + 1;

        do {
            $code = sprintf('%s-%04d', $base, $seq);
            $seq++;
        } while (Loan::query()->where('loan_code', $code)->exists());

        return $code;
    }

    private function storeSignatureDataUrl(?string $dataUrl, string $path): ?string
    {
        if (! is_string($dataUrl) || trim($dataUrl) === '') {
            return null;
        }

        if (! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            throw ValidationException::withMessages([
                'signature' => [__('loans.invalid_signature_format')],
            ]);
        }

        $encoded = substr($dataUrl, strlen('data:image/png;base64,'));
        $decoded = base64_decode($encoded, true);

        if ($decoded === false || $decoded === '') {
            throw ValidationException::withMessages([
                'signature' => [__('loans.invalid_signature_format')],
            ]);
        }

        Storage::disk('local')->put($path, $decoded);

        return $path;
    }
}
