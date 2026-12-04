<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePolicyRequest;
use App\Models\Category;
use App\Models\LendingPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PolicyController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LendingPolicy::class);

        $policies = LendingPolicy::query()
            ->with('category:id,name')
            ->orderByRaw('category_id IS NOT NULL, id ASC')
            ->get();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Admin/Policies/Index', [
            'policies' => $policies,
            'categories' => $categories,
            'canManage' => $request->user()?->can('manage', LendingPolicy::class) ?? false,
        ]);
    }

    public function store(SavePolicyRequest $request): RedirectResponse
    {
        LendingPolicy::query()->create($request->validated());

        return back()->with('success', __('policies.saved_success'));
    }

    public function update(SavePolicyRequest $request, LendingPolicy $policy): RedirectResponse
    {
        $policy->update($request->validated());

        return back()->with('success', __('policies.saved_success'));
    }

    public function destroy(LendingPolicy $policy): RedirectResponse
    {
        $this->authorize('manage', $policy);
        abort_if($policy->category_id === null, 422, __('policies.cannot_delete_global'));

        $policy->delete();

        return back()->with('success', __('policies.deleted_success'));
    }
}
