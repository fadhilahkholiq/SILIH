<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Loans\CheckinLoanItems;
use App\Actions\Loans\CheckoutLoan;
use App\Actions\Loans\ManageDeposit;
use App\Actions\Loans\RenewLoan;
use App\Enums\AssetStatus;
use App\Enums\DepositStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckinLoanRequest;
use App\Http\Requests\Admin\CheckoutLoanRequest;
use App\Http\Requests\Admin\ManageDepositRequest;
use App\Http\Requests\Admin\RenewLoanRequest;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\Deposit;
use App\Models\Loan;
use App\Models\Reservation;
use App\Services\WhatsAppLinkBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(Request $request, WhatsAppLinkBuilder $waBuilder): Response
    {
        $this->authorize('viewAny', Loan::class);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $loans = Loan::query()
            ->with(['borrower:id,name,phone,member_code', 'operator:id,name'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('loan_code', 'like', "%{$search}%")
                        ->orWhereHas('borrower', fn ($bq) => $bq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Loan $loan) use ($waBuilder): array {
                $isActiveLike = in_array($loan->status, [
                    LoanStatus::Active,
                    LoanStatus::PartiallyReturned,
                    LoanStatus::Overdue,
                ], true);

                return [
                    ...$loan->toArray(),
                    'whatsapp_url' => $isActiveLike ? $waBuilder->forLoan($loan) : null,
                ];
            });

        return Inertia::render('Admin/Loans/Index', [
            'loans' => $loans,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'canProcess' => $request->user()?->can('create', Loan::class) ?? false,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Loan::class);

        $quickAssets = Asset::query()
            ->where('status', AssetStatus::Active->value)
            ->with(['units' => fn ($q) => $q->orderBy('unit_code'), 'kitItems.componentAsset:id,name,sku'])
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'sku', 'asset_type', 'available_quantity', 'total_quantity', 'checklist_template', 'deposit_amount']);

        $borrowers = Borrower::query()
            ->where('is_suspended', false)
            ->orderBy('name')
            ->limit(25)
            ->get(['id', 'member_code', 'name', 'phone', 'organization_unit']);

        $preloadedReservation = null;
        if ($request->query('reservation_id')) {
            $res = Reservation::query()
                ->with(['borrower:id,member_code,name,phone,organization_unit', 'items.asset:id,name,sku,asset_type,checklist_template,available_quantity', 'items.assetUnit:id,unit_code'])
                ->findOrFail((int) $request->query('reservation_id'));
            $this->authorize('convert', $res);
            $preloadedReservation = $res;
        }

        return Inertia::render('Admin/Loans/Checkout', [
            'quickAssets' => $quickAssets,
            'initialBorrowers' => $borrowers,
            'initialScanCode' => (string) $request->query('scan', ''),
            'defaultDueAt' => $preloadedReservation?->end_at?->format('Y-m-d\TH:i') ?? now()->addDays(7)->format('Y-m-d\TH:i'),
            'preloadedReservation' => $preloadedReservation,
        ]);
    }

    public function store(CheckoutLoanRequest $request, CheckoutLoan $action): RedirectResponse
    {
        $photosByIndex = [];
        $uploadedItems = $request->file('items', []);
        if (is_array($uploadedItems)) {
            foreach ($uploadedItems as $idx => $itemFiles) {
                if (isset($itemFiles['photos']) && is_array($itemFiles['photos'])) {
                    $photosByIndex[(int) $idx] = $itemFiles['photos'];
                }
            }
        }

        $loan = $action->execute($request->validated(), $request->user(), $photosByIndex);

        return redirect()
            ->route('admin.loans.show', $loan)
            ->with('success', __('loans.checkout_success', ['code' => $loan->loan_code]));
    }

    public function show(Request $request, Loan $loan, WhatsAppLinkBuilder $waBuilder): Response
    {
        $this->authorize('view', $loan);

        $loan->load([
            'borrower',
            'operator:id,name',
            'items.asset:id,name,sku,asset_type,checklist_template',
            'items.assetUnit:id,unit_code,condition,status',
            'items.parentKitAsset:id,name,sku',
            'items.inspections.inspector:id,name',
            'items.inspections.photos',
            'deposits.receiver:id,name',
            'deposits.releaser:id,name',
        ]);

        return Inertia::render('Admin/Loans/Show', [
            'loan' => $loan,
            'whatsappUrl' => in_array($loan->status, [LoanStatus::Active, LoanStatus::PartiallyReturned, LoanStatus::Overdue], true)
                ? $waBuilder->forLoan($loan)
                : null,
            'canProcess' => $request->user()?->can('checkin', $loan) ?? false,
            'canDownloadBast' => $request->user()?->can('downloadBast', $loan) ?? false,
        ]);
    }

    public function checkin(CheckinLoanRequest $request, Loan $loan, CheckinLoanItems $action): RedirectResponse
    {
        $photosByIndex = [];
        $uploadedItems = $request->file('items', []);
        if (is_array($uploadedItems)) {
            foreach ($uploadedItems as $idx => $itemFiles) {
                if (isset($itemFiles['photos']) && is_array($itemFiles['photos'])) {
                    $photosByIndex[(int) $idx] = $itemFiles['photos'];
                }
            }
        }

        $action->execute($loan, $request->validated('items'), $request->user(), $photosByIndex);

        return back()->with('success', __('loans.checkin_success'));
    }

    public function renew(RenewLoanRequest $request, Loan $loan, RenewLoan $action): RedirectResponse
    {
        $action->execute(
            $loan,
            CarbonImmutable::parse((string) $request->validated('due_at')),
            $request->validated('notes'),
            $request->user(),
            $request->boolean('policy_override'),
        );

        return back()->with('success', __('loans.renew_success'));
    }

    public function updateDeposit(
        ManageDepositRequest $request,
        Loan $loan,
        Deposit $deposit,
        ManageDeposit $action,
    ): RedirectResponse {
        abort_if($deposit->loan_id !== $loan->id, 404);

        $action->execute(
            $deposit,
            DepositStatus::from((string) $request->validated('status')),
            $request->user(),
            $request->validated('notes'),
        );

        return back()->with('success', __('loans.deposit_updated'));
    }
}
