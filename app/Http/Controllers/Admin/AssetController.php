<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Assets\AdjustBulkStock;
use App\Actions\Assets\CreateAsset;
use App\Actions\Assets\CreateUnit;
use App\Actions\Assets\DeleteAsset;
use App\Actions\Assets\DeleteUnit;
use App\Actions\Assets\UpdateAsset;
use App\Actions\Assets\UpdateUnit;
use App\Enums\AssetType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustBulkStockRequest;
use App\Http\Requests\Admin\StoreAssetRequest;
use App\Http\Requests\Admin\StoreUnitRequest;
use App\Http\Requests\Admin\UpdateAssetRequest;
use App\Http\Requests\Admin\UpdateUnitRequest;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Asset::class);

        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $locationId = $request->query('location_id');
        $assetType = $request->query('asset_type');

        $assets = Asset::query()
            ->with(['category:id,name,slug', 'location:id,code,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->when($assetType, fn ($q) => $q->where('asset_type', $assetType))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Assets/Index', [
            'assets' => $assets,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('code')->get(['id', 'code', 'name']),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'location_id' => $locationId ? (string) $locationId : '',
                'asset_type' => $assetType ? (string) $assetType : '',
            ],
            'canManage' => $request->user()?->can('create', Asset::class) ?? false,
            'canImport' => $request->user()?->can('import', Asset::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Asset::class);

        return Inertia::render('Admin/Assets/Form', [
            'asset' => null,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'custom_field_schema']),
            'locations' => Location::query()->orderBy('code')->get(['id', 'code', 'name']),
            'availableComponents' => Asset::query()
                ->where('asset_type', '!=', AssetType::Kit->value)
                ->with('units:id,asset_id,unit_code,status')
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'asset_type']),
        ]);
    }

    public function store(StoreAssetRequest $request, CreateAsset $action): RedirectResponse
    {
        $asset = $action->execute($request->validated(), $request->file('image'));

        return redirect()
            ->route('admin.assets.show', $asset)
            ->with('success', __('catalog.asset_created'));
    }

    public function show(Request $request, Asset $asset): Response
    {
        $this->authorize('view', $asset);

        $asset->load([
            'category:id,name,slug,custom_field_schema',
            'location:id,code,name',
            'units.location:id,code,name',
            'kitItems.componentAsset:id,name,sku,asset_type',
            'kitItems.componentUnit:id,unit_code',
            'locationMovements' => fn ($q) => $q->with([
                'assetUnit:id,unit_code',
                'fromLocation:id,code,name',
                'toLocation:id,code,name',
                'movedBy:id,name',
            ])->latest('moved_at')->limit(20),
        ]);

        return Inertia::render('Admin/Assets/Show', [
            'asset' => $asset,
            'locations' => Location::query()->orderBy('code')->get(['id', 'code', 'name']),
            'canManage' => $request->user()?->can('update', $asset) ?? false,
        ]);
    }

    public function edit(Asset $asset): Response
    {
        $this->authorize('update', $asset);

        $asset->load(['kitItems']);

        return Inertia::render('Admin/Assets/Form', [
            'asset' => $asset,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'custom_field_schema']),
            'locations' => Location::query()->orderBy('code')->get(['id', 'code', 'name']),
            'availableComponents' => Asset::query()
                ->whereKeyNot($asset->id)
                ->with('units:id,asset_id,unit_code,status')
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'asset_type']),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset, UpdateAsset $action): RedirectResponse
    {
        $action->execute(
            $asset,
            $request->validated(),
            $request->file('image'),
            $request->boolean('remove_image'),
        );

        return redirect()
            ->route('admin.assets.show', $asset)
            ->with('success', __('catalog.asset_updated'));
    }

    public function destroy(Asset $asset, DeleteAsset $action): RedirectResponse
    {
        $this->authorize('delete', $asset);

        $action->execute($asset);

        return redirect()
            ->route('admin.assets.index')
            ->with('success', __('catalog.asset_deleted'));
    }

    public function adjustStock(
        AdjustBulkStockRequest $request,
        Asset $asset,
        AdjustBulkStock $action,
    ): RedirectResponse {
        $action->execute(
            $asset,
            (int) $request->validated('delta'),
            $request->validated('reason'),
        );

        return back()->with('success', __('catalog.stock_adjusted'));
    }

    public function storeUnit(
        StoreUnitRequest $request,
        Asset $asset,
        CreateUnit $action,
    ): RedirectResponse {
        $action->execute($asset, $request->validated());

        return back()->with('success', __('catalog.unit_created'));
    }

    public function updateUnit(
        UpdateUnitRequest $request,
        Asset $asset,
        AssetUnit $unit,
        UpdateUnit $action,
    ): RedirectResponse {
        abort_if($unit->asset_id !== $asset->id, 404);

        $action->execute($unit, $request->validated());

        return back()->with('success', __('catalog.unit_updated'));
    }

    public function destroyUnit(Asset $asset, AssetUnit $unit, DeleteUnit $action): RedirectResponse
    {
        $this->authorize('update', $asset);
        abort_if($unit->asset_id !== $asset->id, 404);

        $action->execute($unit);

        return back()->with('success', __('catalog.unit_deleted'));
    }
}
