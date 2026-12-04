<?php

namespace App\Actions\Assets;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteCategory
{
    public function execute(Category $category): void
    {
        if ($category->assets()->exists()) {
            throw ValidationException::withMessages([
                'category' => [__('catalog.category_has_assets')],
            ]);
        }

        DB::transaction(function () use ($category): void {
            $category->children()->update(['parent_id' => $category->parent_id]);
            $category->delete();
        });
    }
}
