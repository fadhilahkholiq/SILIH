<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Assets\CreateLocation;
use App\Actions\Assets\DeleteLocation;
use App\Actions\Assets\MoveLocation;
use App\Actions\Assets\UpdateLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoveLocationRequest;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Requests\Admin\UpdateLocationRequest;
use App\Models\Asset;
use App\Models\AssetLocationMovement;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Location::class);

        $locations = Location::query()
            ->with('parent:id,name,code')
            ->withCount(['assets', 'assetUnits'])
            ->orderBy('code')
            ->get();

        $assets = Asset::query()
            ->with(['location:id,code,name', 'units:id,asset_id,unit_code,location_id'])
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'asset_type', 'location_id']);

        $movements = AssetLocationMovement::query()
            ->with([
                'asset:id,name,sku',
                'assetUnit:id,unit_code',
                'fromLocation:id,code,name',
                'toLocation:id,code,name',
                'movedBy:id,name',
            ])
            ->latest('moved_at')
            ->limit(25)
            ->get();

        return Inertia::render('Admin/Locations/Index', [
            'locations' => $locations,
            'assets' => $assets,
            'movements' => $movements,
            'canManage' => $request->user()?->can('create', Location::class) ?? false,
        ]);
    }

    public function store(StoreLocationRequest $request, CreateLocation $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', __('catalog.location_created'));
    }

    public function update(
        UpdateLocationRequest $request,
        Location $location,
        UpdateLocation $action,
    ): RedirectResponse {
        $action->execute($location, $request->validated());

        return back()->with('success', __('catalog.location_updated'));
    }

    public function destroy(Location $location, DeleteLocation $action): RedirectResponse
    {
        $this->authorize('delete', $location);

        $action->execute($location);

        return back()->with('success', __('catalog.location_deleted'));
    }

    public function move(MoveLocationRequest $request, MoveLocation $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', __('catalog.location_moved'));
    }
}
