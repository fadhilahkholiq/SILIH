<?php

namespace App\Http\Controllers\Api;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityCalendarController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    public function show(Request $request, Asset $asset): JsonResponse
    {
        $user = $request->user();
        $isStaff = $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
            UserRole::Auditor->value,
        ]);

        if (! $isStaff && (! $asset->is_public || $asset->status !== AssetStatus::Active)) {
            abort(404);
        }

        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        $monthStart = preg_match('/^\d{4}-\d{2}$/', $monthParam) === 1
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$monthParam}-01")->startOfMonth()
            : CarbonImmutable::now()->startOfMonth();

        $monthEnd = $monthStart->endOfMonth();
        $unitId = $request->query('unit_id') ? (int) $request->query('unit_id') : null;

        if ($unitId !== null && ! $asset->units()->whereKey($unitId)->exists()) {
            abort(404);
        }

        return response()->json(
            $this->availability->getCalendarAvailability($asset, $monthStart, $monthEnd, $unitId),
        );
    }
}
