<?php

namespace App\Actions\Assets;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCategory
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
    public function execute(array $data): Category
    {
        return DB::transaction(function () use ($data): Category {
            $baseSlug = Str::slug($data['slug'] ?? $data['name']) ?: 'category';
            $slug = $this->uniqueSlug($baseSlug);

            return Category::query()->create([
                'parent_id' => $data['parent_id'] ?? null,
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'requires_approval' => $data['requires_approval'] ?? null,
                'custom_field_schema' => empty($data['custom_field_schema']) ? null : array_values($data['custom_field_schema']),
            ]);
        });
    }

    private function uniqueSlug(string $baseSlug): string
    {
        $slug = $baseSlug;
        $suffix = 1;

        while (Category::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
