<?php

namespace App\Http\Controllers\Member;

use App\Actions\Borrowers\ResolveBorrowerForUser;
use App\Actions\Loans\SubmitRenewalRequest;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CancelWaitlist;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\JoinWaitlist;
use App\Enums\AssetStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\JoinWaitlistRequest;
use App\Http\Requests\Member\StoreReservationRequest;
use App\Http\Requests\Member\SubmitRenewalRequest as SubmitRenewalFormRequest;
use App\Models\Asset;
use App\Models\Loan;
use App\Models\RenewalRequest;
use App\Models\Reservation;
use App\Models\Waitlist;
use App\Services\FeatureToggleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function __construct(
        private readonly ResolveBorrowerForUser $resolveBorrower,
        private readonly FeatureToggleService $featureToggles,
    ) {}

    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        $borrower = $this->resolveBorrower->execute($user);

        $loans = Loan::query()
            ->where('borrower_id', $borrower->id)
            ->with(['items.asset:id,name,sku', 'items.assetUnit:id,unit_code', 'renewalRequests'])
            ->latest('loaned_at')
            ->limit(20)
            ->get();

        $reservations = $this->featureToggles->isEnabled('reservations')
            ? Reservation::query()
                ->where('borrower_id', $borrower->id)
                ->with(['items.asset:id,name,sku', 'items.assetUnit:id,unit_code'])
                ->latest('id')
                ->limit(15)
                ->get()
            : collect();

        $waitlists = $this->featureToggles->isEnabled('waitlist')
            ? Waitlist::query()
                ->where('borrower_id', $borrower->id)
                ->with('asset:id,name,sku,available_quantity')
                ->latest('id')
                ->limit(15)
                ->get()
            : collect();

        return Inertia::render('Member/Dashboard', [
            'borrower' => $borrower,
            'loans' => $loans,
            'reservations' => $reservations,
            'waitlists' => $waitlists,
        ]);
    }

    public function reservations(Request $request): Response
    {
        $this->authorize('viewAny', Reservation::class);

        $borrower = $this->resolveBorrower->execute($request->user());

        $reservations = Reservation::query()
            ->where('borrower_id', $borrower->id)
            ->with(['items.asset:id,name,sku,asset_type', 'items.assetUnit:id,unit_code', 'loan:id,loan_code,reservation_id'])
            ->latest('id')
            ->paginate(15);

        return Inertia::render('Member/Reservations/Index', [
            'reservations' => $reservations,
        ]);
    }

    public function createReservation(Request $request): Response
    {
        $this->authorize('create', Reservation::class);

        $assets = Asset::query()
            ->where('status', AssetStatus::Active->value)
            ->where('is_public', true)
            ->with(['category:id,name', 'units:id,asset_id,unit_code,status'])
            ->orderBy('name')
            ->get(['id', 'category_id', 'name', 'sku', 'asset_type', 'total_quantity', 'available_quantity']);

        return Inertia::render('Member/Reservations/Create', [
            'assets' => $assets,
            'initialAssetId' => $request->query('asset_id') ? (int) $request->query('asset_id') : ($assets->first()?->id ?? null),
        ]);
    }

    public function storeReservation(
        StoreReservationRequest $request,
        CreateReservation $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $this->ensurePublicActiveAssets(
            collect($validated['items'] ?? [])->pluck('asset_id')->map(fn ($id) => (int) $id)->unique()->all(),
        );

        $borrower = $this->resolveBorrower->execute($request->user());

        $reservation = $action->execute([
            ...$validated,
            'borrower_id' => $borrower->id,
        ]);

        return redirect()
            ->route('member.reservations.index')
            ->with('success', __('reservations.created_success', ['code' => $reservation->reservation_code]));
    }

    public function cancelReservation(
        Request $request,
        Reservation $reservation,
        CancelReservation $action,
    ): RedirectResponse {
        $reservation->loadMissing('borrower');
        $this->authorize('cancel', $reservation);

        $action->execute($reservation);

        return back()->with('success', __('reservations.cancelled_success'));
    }

    public function waitlists(Request $request): Response
    {
        $this->authorize('viewAny', Waitlist::class);

        $borrower = $this->resolveBorrower->execute($request->user());

        $waitlists = Waitlist::query()
            ->where('borrower_id', $borrower->id)
            ->with('asset:id,name,sku,available_quantity')
            ->latest('id')
            ->get();

        $assets = Asset::query()
            ->where('status', AssetStatus::Active->value)
            ->where('is_public', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'available_quantity']);

        return Inertia::render('Member/Waitlists/Index', [
            'waitlists' => $waitlists,
            'assets' => $assets,
        ]);
    }

    public function storeWaitlist(JoinWaitlistRequest $request, JoinWaitlist $action): RedirectResponse
    {
        $validated = $request->validated();
        $this->ensurePublicActiveAssets([(int) $validated['asset_id']]);

        $borrower = $this->resolveBorrower->execute($request->user());

        $action->execute([
            ...$validated,
            'borrower_id' => $borrower->id,
        ]);

        return back()->with('success', __('reservations.waitlist_joined'));
    }

    /**
     * @param  list<int>  $assetIds
     */
    private function ensurePublicActiveAssets(array $assetIds): void
    {
        $assets = Asset::query()->whereIn('id', $assetIds)->get()->keyBy('id');

        foreach ($assetIds as $id) {
            $asset = $assets->get($id);
            if ($asset === null || ! $asset->is_public || $asset->status !== AssetStatus::Active) {
                throw ValidationException::withMessages([
                    'items' => [__('loans.asset_not_available', ['name' => $asset?->name ?? "#{$id}"])],
                ]);
            }
        }
    }

    public function cancelWaitlist(Waitlist $waitlist, CancelWaitlist $action): RedirectResponse
    {
        $waitlist->loadMissing('borrower');
        $this->authorize('cancel', $waitlist);

        $action->execute($waitlist);

        return back()->with('success', __('reservations.waitlist_cancelled'));
    }

    public function storeRenewal(
        SubmitRenewalFormRequest $request,
        Loan $loan,
        SubmitRenewalRequest $action,
    ): RedirectResponse {
        $this->authorize('createForLoan', [RenewalRequest::class, $loan]);

        $action->execute($loan, $request->validated(), $request->user());

        return back()->with('success', __('reservations.renewal_submitted'));
    }
}
