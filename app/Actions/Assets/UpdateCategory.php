<?php

namespace App\Actions\Assets;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UpdateCategory
{
    /**
     * @param  array{
     *     parent_id?: ?int,
     *     name: string,
     *     slug?: ?string,
     *     description?: ?string,
     *     requires_approval?: ?bool,
     *     custom_field_schema?: ?array<int, array<string, mixed>>
     * }  $data
     */
    public function execute(Category $category, array $data): Category
    {
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null) {
            if ($parentId === $category->id || $this->wouldCreateCycle($category->id, $parentId)) {
                throw ValidationException::withMessages([
                    'parent_id' => [__('catalog.circular_parent_category')],
                ]);
            }
        }

        return DB::transaction(function () use ($category, $data, $parentId): Category {
            $slug = $category->slug;
            if (! empty($data['slug'])) {
                $candidate = Str::slug($data['slug']);
                if ($candidate !== '' && $candidate !== $category->slug) {
                    $slug = $this->uniqueSlug($candidate, $category->id);
                }
            }

            $category->update([
                'parent_id' => $parentId,
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'requires_approval' => $data['requires_approval'] ?? null,
                'custom_field_schema' => empty($data['custom_field_schema']) ? null : array_values($data['custom_field_schema']),
            ]);

            return $category->fresh();
        });
    }

    private function wouldCreateCycle(int $categoryId, int $targetParentId): bool
    {
        $visited = [$categoryId];
        $currentId = $targetParentId;

        while ($currentId !== null) {
            if (in_array($currentId, $visited, true)) {
                return true;
            }
            $visited[] = $currentId;
            $currentId = Category::query()->whereKey($currentId)->value('parent_id');
        }

        return false;
    }

    private function uniqueSlug(string $baseSlug, int $ignoreId): string
    {
        $slug = $baseSlug;
        $suffix = 1;

        while (Category::withTrashed()->where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
