<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Borrowers\CreateBorrower;
use App\Actions\Borrowers\DeleteBorrower;
use App\Actions\Borrowers\UpdateBorrower;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBorrowerRequest;
use App\Http\Requests\Admin\UpdateBorrowerRequest;
use App\Models\Borrower;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Borrower::class);

        $search = trim((string) $request->query('search', ''));

        $borrowers = Borrower::query()
            ->with('user:id,name,email')
            ->withCount('loans')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Borrowers/Index', [
            'borrowers' => $borrowers,
            'filters' => ['search' => $search],
            'canManage' => $request->user()?->can('create', Borrower::class) ?? false,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Borrower::class);

        $q = trim((string) $request->query('q', ''));

        $results = Borrower::query()
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('member_code', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'member_code', 'name', 'phone', 'email', 'organization_unit', 'is_suspended']);

        return response()->json(['borrowers' => $results]);
    }

    public function store(StoreBorrowerRequest $request, CreateBorrower $action): RedirectResponse|JsonResponse
    {
        $borrower = $action->execute($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'borrower' => $borrower,
                'message' => __('loans.borrower_created'),
            ], 201);
        }

        return back()->with('success', __('loans.borrower_created'));
    }

    public function update(
        UpdateBorrowerRequest $request,
        Borrower $borrower,
        UpdateBorrower $action,
    ): RedirectResponse {
        $action->execute($borrower, $request->validated());

        return back()->with('success', __('loans.borrower_updated'));
    }

    public function destroy(Borrower $borrower, DeleteBorrower $action): RedirectResponse
    {
        $this->authorize('delete', $borrower);

        $action->execute($borrower);

        return back()->with('success', __('loans.borrower_deleted'));
    }
}
