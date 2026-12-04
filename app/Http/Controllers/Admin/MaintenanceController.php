<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Maintenance\CompleteMaintenance;
use App\Actions\Maintenance\ReportIncident;
use App\Actions\Maintenance\ResolveIncident;
use App\Actions\Maintenance\StartMaintenance;
use App\Enums\AssetStatus;
use App\Enums\IncidentResolution;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompleteMaintenanceRequest;
use App\Http\Requests\Admin\ReportIncidentRequest;
use App\Http\Requests\Admin\ResolveIncidentRequest;
use App\Http\Requests\Admin\StoreMaintenanceRequest;
use App\Models\Asset;
use App\Models\IncidentReport;
use App\Models\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Maintenance::class);

        $maintenances = Maintenance::query()
            ->with(['asset:id,name,sku,asset_type', 'assetUnit:id,unit_code', 'logger:id,name'])
            ->latest('id')
            ->limit(50)
            ->get();

        $incidents = IncidentReport::query()
            ->with(['asset:id,name,sku', 'assetUnit:id,unit_code', 'reporter:id,name'])
            ->latest('id')
            ->limit(50)
            ->get();

        $assets = Asset::query()
            ->where('status', AssetStatus::Active->value)
            ->with('units:id,asset_id,unit_code,status')
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'asset_type']);

        return Inertia::render('Admin/Maintenance/Index', [
            'maintenances' => $maintenances,
            'incidents' => $incidents,
            'assets' => $assets,
            'canManage' => $request->user()?->can('create', Maintenance::class) ?? false,
        ]);
    }

    public function store(StoreMaintenanceRequest $request, StartMaintenance $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', __('maintenance.created_success'));
    }

    public function start(Maintenance $maintenance, StartMaintenance $action): RedirectResponse
    {
        $this->authorize('update', $maintenance);

        $action->beginScheduled($maintenance);

        return back()->with('success', __('maintenance.started_success'));
    }

    public function complete(
        CompleteMaintenanceRequest $request,
        Maintenance $maintenance,
        CompleteMaintenance $action,
    ): RedirectResponse {
        $action->execute($maintenance, $request->validated());

        return back()->with('success', __('maintenance.completed_success'));
    }

    public function storeIncident(ReportIncidentRequest $request, ReportIncident $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', __('maintenance.incident_reported'));
    }

    public function resolveIncident(
        ResolveIncidentRequest $request,
        IncidentReport $incident,
        ResolveIncident $action,
    ): RedirectResponse {
        $action->execute(
            $incident,
            IncidentResolution::from((string) $request->validated('resolution')),
            $request->validated('resolution_notes'),
        );

        return back()->with('success', __('maintenance.incident_resolved'));
    }
}
