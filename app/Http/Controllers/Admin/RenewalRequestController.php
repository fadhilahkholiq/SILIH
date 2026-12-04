<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Loans\ReviewRenewalRequest as ReviewRenewalAction;
use App\Enums\RenewalRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewRenewalRequest as ReviewRenewalFormRequest;
use App\Models\RenewalRequest;
use Illuminate\Http\RedirectResponse;

class RenewalRequestController extends Controller
{
    public function review(
        ReviewRenewalFormRequest $request,
        RenewalRequest $renewalRequest,
        ReviewRenewalAction $action,
    ): RedirectResponse {
        $action->execute(
            $renewalRequest,
            RenewalRequestStatus::from((string) $request->validated('decision')),
            $request->user(),
            $request->validated('review_notes'),
        );

        return back()->with('success', __('reservations.renewal_reviewed'));
    }
}
