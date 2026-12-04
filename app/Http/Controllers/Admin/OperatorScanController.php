<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperatorScanController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    public function scan(Request $request, string $code): JsonResponse
    {
        abort_unless($request->user()?->can('loans.process'), 403);

        $trimmed = trim($code);
        $upper = strtoupper($trimmed);

        $unit = AssetUnit::query()
            ->with(['asset.category:id,name', 'location:id,code,name'])
            ->where('qr_token', $trimmed)
            ->orWhere('unit_code', $upper)
            ->first();

        if ($unit !== null) {
            $asset = $unit->asset;
            if ($asset === null || $asset->status !== AssetStatus::Active) {
                return response()->json(['message' => __('loans.scan_not_found')], 404);
            }

            $available = $this->availability->isUnitAvailable($unit, now(), now()->addDay());

            return response()->json([
                'kind' => 'unit',
                'asset' => [
                    'id' => $asset->id,
                    'name' => $asset->name,
                    'sku' => $asset->sku,
                    'asset_type' => $asset->asset_type->value,
                    'checklist_template' => $asset->checklist_template ?? [],
                    'deposit_amount' => (float) $asset->deposit_amount,
                    'available_quantity' => $available ? 1 : 0,
                    'total_quantity' => 1,
                ],
                'unit' => [
                    'id' => $unit->id,
                    'unit_code' => $unit->unit_code,
                    'condition' => $unit->condition->value,
                    'status' => $unit->status->value,
                ],
                'available' => $available,
                'kit_components' => [],
            ]);
        }

        $asset = Asset::query()
            ->with([
                'category:id,name',
                'kitItems.componentAsset:id,name,sku,asset_type,status,total_quantity',
                'kitItems.componentUnit:id,asset_id,unit_code,status,condition',
            ])
            ->where('qr_token', $trimmed)
            ->orWhere('sku', $upper)
            ->first();

        if ($asset === null || $asset->status !== AssetStatus::Active) {
            return response()->json(['message' => __('loans.scan_not_found')], 404);
        }

        if ($asset->asset_type === AssetType::Serialized) {
            $firstAvailableUnit = $asset->units()
                ->orderBy('id')
                ->get()
                ->first(fn (AssetUnit $u): bool => $this->availability->isUnitAvailable($u, now(), now()->addDay()));

            if ($firstAvailableUnit === null) {
                return response()->json([
                    'kind' => 'asset',
                    'asset' => [
                        'id' => $asset->id,
                        'name' => $asset->name,
                        'sku' => $asset->sku,
                        'asset_type' => $asset->asset_type->value,
                        'checklist_template' => $asset->checklist_template ?? [],
                        'deposit_amount' => (float) $asset->deposit_amount,
                        'available_quantity' => 0,
                        'total_quantity' => $asset->total_quantity,
                    ],
                    'unit' => null,
                    'available' => false,
                    'kit_components' => [],
                ]);
            }

            return response()->json([
                'kind' => 'unit',
                'asset' => [
                    'id' => $asset->id,
                    'name' => $asset->name,
                    'sku' => $asset->sku,
                    'asset_type' => $asset->asset_type->value,
                    'checklist_template' => $asset->checklist_template ?? [],
                    'deposit_amount' => (float) $asset->deposit_amount,
                    'available_quantity' => $asset->available_quantity,
                    'total_quantity' => $asset->total_quantity,
                ],
                'unit' => [
                    'id' => $firstAvailableUnit->id,
                    'unit_code' => $firstAvailableUnit->unit_code,
                    'condition' => $firstAvailableUnit->condition->value,
                    'status' => $firstAvailableUnit->status->value,
                ],
                'available' => true,
                'kit_components' => [],
            ]);
        }

        $availableQty = $asset->asset_type === AssetType::Kit
            ? ($this->availability->isKitAvailableNow($asset) ? 1 : 0)
            : $this->availability->availableBulkQuantity($asset, now(), now()->addDay());

        $kitComponents = $asset->asset_type === AssetType::Kit
            ? $asset->kitItems->map(fn ($ki) => [
                'name' => $ki->componentAsset?->name ?? '',
                'sku' => $ki->componentAsset?->sku ?? '',
                'unit_code' => $ki->componentUnit?->unit_code,
                'quantity' => $ki->quantity,
            ])->values()->all()
            : [];

        return response()->json([
            'kind' => 'asset',
            'asset' => [
                'id' => $asset->id,
                'name' => $asset->name,
                'sku' => $asset->sku,
                'asset_type' => $asset->asset_type->value,
                'checklist_template' => $asset->checklist_template ?? [],
                'deposit_amount' => (float) $asset->deposit_amount,
                'available_quantity' => $availableQty,
                'total_quantity' => $asset->total_quantity,
            ],
            'unit' => null,
            'available' => $availableQty > 0,
            'kit_components' => $kitComponents,
        ]);
    }
}
