<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Assets\CreateCategory;
use App\Actions\Assets\DeleteCategory;
use App\Actions\Assets\UpdateCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::query()
            ->with('parent:id,name')
            ->withCount('assets')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $categories,
            'canManage' => $request->user()?->can('create', Category::class) ?? false,
        ]);
    }

    public function store(StoreCategoryRequest $request, CreateCategory $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', __('catalog.category_created'));
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category,
        UpdateCategory $action,
    ): RedirectResponse {
        $action->execute($category, $request->validated());

        return back()->with('success', __('catalog.category_updated'));
    }

    public function destroy(Category $category, DeleteCategory $action): RedirectResponse
    {
        $this->authorize('delete', $category);

        $action->execute($category);

        return back()->with('success', __('catalog.category_deleted'));
    }
}
