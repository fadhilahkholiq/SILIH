<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Assets\ImportAssetsCsv;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportAssetsRequest;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetImportController extends Controller
{
    public function index(): Response
    {
        $this->authorize('import', Asset::class);

        return Inertia::render('Admin/Assets/Import', [
            'headers' => ImportAssetsCsv::headers(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'locations' => Location::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('import', Asset::class);

        $headers = ImportAssetsCsv::headers();
        $sampleCategorySlug = Category::query()->value('slug') ?? 'general';
        $sampleLocationCode = Location::query()->value('code') ?? 'GDG-01';

        return response()->streamDownload(function () use ($headers, $sampleCategorySlug, $sampleLocationCode): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, $headers);
            fputcsv($handle, [
                'BULK-001',
                'Kursi Lipat Komunitas',
                'bulk',
                $sampleCategorySlug,
                $sampleLocationCode,
                '20',
                'true',
                '0',
                'Kursi lipat besi untuk kegiatan warga',
                'Bersihkan dan lipat kembali setelah digunakan',
                '{}',
            ]);
            fclose($handle);
        }, 'silih-assets-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function store(ImportAssetsRequest $request, ImportAssetsCsv $action): RedirectResponse
    {
        $result = $action->execute($request->file('file'));

        return redirect()
            ->route('admin.assets.index')
            ->with('success', __('catalog.import_success', ['count' => $result['imported_count']]));
    }
}
