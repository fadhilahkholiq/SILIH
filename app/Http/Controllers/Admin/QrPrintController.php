<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetUnit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QrPrintController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Asset::class);

        $assetIds = $this->parseIds($request->query('asset_ids'));
        $unitIds = $this->parseIds($request->query('unit_ids'));

        $labels = [];

        if ($unitIds !== []) {
            $units = AssetUnit::query()
                ->with(['asset:id,name,sku', 'location:id,code'])
                ->whereIn('id', $unitIds)
                ->orderBy('unit_code')
                ->get();

            foreach ($units as $unit) {
                $labels[] = [
                    'id' => "unit-{$unit->id}",
                    'title' => $unit->asset?->name ?? $unit->unit_code,
                    'code' => $unit->unit_code,
                    'subtitle' => $unit->location?->code ?? $unit->asset?->sku ?? '',
                    'url' => url("/item/{$unit->qr_token}"),
                ];
            }
        }

        if ($assetIds !== []) {
            $assets = Asset::query()
                ->with(['location:id,code', 'units.location:id,code'])
                ->whereIn('id', $assetIds)
                ->orderBy('sku')
                ->get();

            foreach ($assets as $asset) {
                if ($asset->units->isNotEmpty()) {
                    foreach ($asset->units as $unit) {
                        $labels[] = [
                            'id' => "unit-{$unit->id}",
                            'title' => $asset->name,
                            'code' => $unit->unit_code,
                            'subtitle' => $unit->location?->code ?? $asset->location?->code ?? $asset->sku,
                            'url' => url("/item/{$unit->qr_token}"),
                        ];
                    }
                } else {
                    $labels[] = [
                        'id' => "asset-{$asset->id}",
                        'title' => $asset->name,
                        'code' => $asset->sku,
                        'subtitle' => $asset->location?->code ?? $asset->asset_type->value,
                        'url' => url("/item/{$asset->qr_token}"),
                    ];
                }
            }
        }

        $selectableAssets = Asset::query()
            ->with(['units:id,asset_id,unit_code'])
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'asset_type']);

        return Inertia::render('Admin/Assets/PrintLabels', [
            'labels' => $labels,
            'selectableAssets' => $selectableAssets,
            'selectedAssetIds' => $assetIds,
            'selectedUnitIds' => $unitIds,
        ]);
    }

    /**
     * @return list<int>
     */
    private function parseIds(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_unique(array_filter(array_map('intval', $raw))));
        }

        if (is_string($raw) && $raw !== '') {
            return array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)))));
        }

        return [];
    }
}
