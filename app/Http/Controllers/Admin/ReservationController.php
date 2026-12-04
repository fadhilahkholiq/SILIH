<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\ApproveReservation;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\ConvertToLoan;
use App\Actions\Reservations\RejectReservation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckoutLoanRequest;
use App\Http\Requests\Admin\RejectReservationRequest;
use App\Models\RenewalRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Reservation::class);

        $status = (string) $request->query('status', '');

        $reservations = Reservation::query()
            ->with([
                'borrower:id,name,phone,member_code',
                'reviewer:id,name',
                'items.asset:id,name,sku,asset_type',
                'items.assetUnit:id,unit_code',
                'loan:id,loan_code,reservation_id',
            ])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $renewalRequests = RenewalRequest::query()
            ->with(['loan.borrower:id,name', 'requester:id,name', 'reviewer:id,name'])
            ->latest('id')
            ->limit(25)
            ->get();

        return Inertia::render('Admin/Reservations/Index', [
            'reservations' => $reservations,
            'renewalRequests' => $renewalRequests,
            'filters' => ['status' => $status],
            'canApprove' => $request->user()?->can('reservations.approve') ?? false,
            'canProcessLoans' => $request->user()?->can('loans.process') ?? false,
        ]);
    }

    public function approve(
        Request $request,
        Reservation $reservation,
        ApproveReservation $action,
    ): RedirectResponse {
        $this->authorize('approve', $reservation);

        $action->execute($reservation, $request->user());

        return back()->with('success', __('reservations.approved_success'));
    }

    public function reject(
        RejectReservationRequest $request,
        Reservation $reservation,
        RejectReservation $action,
    ): RedirectResponse {
        $action->execute(
            $reservation,
            $request->user(),
            (string) $request->validated('rejection_reason'),
        );

        return back()->with('success', __('reservations.rejected_success'));
    }

    public function cancel(Reservation $reservation, CancelReservation $action): RedirectResponse
    {
        $this->authorize('cancel', $reservation);

        $action->execute($reservation);

        return back()->with('success', __('reservations.cancelled_success'));
    }

    public function convert(
        CheckoutLoanRequest $request,
        Reservation $reservation,
        ConvertToLoan $action,
    ): RedirectResponse {
        $this->authorize('convert', $reservation);

        $photosByIndex = [];
        $uploadedItems = $request->file('items', []);
        if (is_array($uploadedItems)) {
            foreach ($uploadedItems as $idx => $itemFiles) {
                if (isset($itemFiles['photos']) && is_array($itemFiles['photos'])) {
                    $photosByIndex[(int) $idx] = $itemFiles['photos'];
                }
            }
        }

        $loan = $action->execute($reservation, $request->validated(), $request->user(), $photosByIndex);

        return redirect()
            ->route('admin.loans.show', $loan)
            ->with('success', __('reservations.converted_success', ['code' => $loan->loan_code]));
    }
}
