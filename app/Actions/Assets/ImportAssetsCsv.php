<?php

namespace App\Actions\Assets;

use App\Actions\Assets\Support\AssetStateManager;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Category;
use App\Models\Location;
use App\Services\CustomFieldValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\SimpleExcel\SimpleExcelReader;

class ImportAssetsCsv
{
    public function __construct(
        private readonly CustomFieldValidator $customFieldValidator,
        private readonly AssetStateManager $stateManager,
    ) {}

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return [
            'sku',
            'name',
            'asset_type',
            'category_slug',
            'location_code',
            'total_quantity',
            'is_public',
            'deposit_amount',
            'description',
            'usage_guide',
            'custom_attributes_json',
        ];
    }

    /**
     * @return array{imported_count: int, assets: list<Asset>}
     *
     * @throws ValidationException
     */
    public function execute(UploadedFile $file): array
    {
        $categoriesBySlug = Category::query()->get()->keyBy('slug');
        $locationsByCode = Location::query()->get()->keyBy(fn (Location $loc): string => strtoupper($loc->code));
        $existingSkus = Asset::withTrashed()->pluck('sku')->map(fn (string $s): string => strtoupper($s))->all();

        $seenSkus = [];
        $parsedRows = [];
        $rowErrors = [];

        $reader = SimpleExcelReader::create($file->getRealPath(), 'csv');

        $rowIndex = 1; // Header = row 1, first data row = 2
        $reader->getRows()->each(function (array $rawRow) use (
            &$rowIndex,
            &$parsedRows,
            &$rowErrors,
            &$seenSkus,
            $categoriesBySlug,
            $locationsByCode,
            $existingSkus
        ): void {
            $rowIndex++;
            $sku = strtoupper(trim((string) ($rawRow['sku'] ?? '')));
            $name = trim((string) ($rawRow['name'] ?? ''));
            $assetTypeRaw = strtolower(trim((string) ($rawRow['asset_type'] ?? '')));
            $categorySlug = trim((string) ($rawRow['category_slug'] ?? ''));
            $locationCode = strtoupper(trim((string) ($rawRow['location_code'] ?? '')));
            $qtyRaw = $rawRow['total_quantity'] ?? 1;
            $isPublicRaw = $rawRow['is_public'] ?? 'true';
            $depositRaw = $rawRow['deposit_amount'] ?? '0';
            $customJsonRaw = trim((string) ($rawRow['custom_attributes_json'] ?? ''));

            $currentErrors = [];

            if ($sku === '') {
                $currentErrors[] = ['row' => $rowIndex, 'field' => 'sku', 'message' => __('catalog.import_sku_required')];
            } elseif (in_array($sku, $existingSkus, true) || in_array($sku, $seenSkus, true)) {
                $currentErrors[] = ['row' => $rowIndex, 'field' => 'sku', 'message' => __('catalog.import_sku_duplicate', ['sku' => $sku])];
            }

            if ($name === '') {
                $currentErrors[] = ['row' => $rowIndex, 'field' => 'name', 'message' => __('catalog.import_name_required')];
            }

            $assetType = AssetType::tryFrom($assetTypeRaw);
            if ($assetType === null || $assetType === AssetType::Kit) {
                $currentErrors[] = ['row' => $rowIndex, 'field' => 'asset_type', 'message' => __('catalog.import_invalid_type')];
            }

            $category = $categoriesBySlug->get($categorySlug);
            if ($category === null) {
                $currentErrors[] = ['row' => $rowIndex, 'field' => 'category_slug', 'message' => __('catalog.import_category_not_found', ['slug' => $categorySlug])];
            }

            $location = null;
            if ($locationCode !== '') {
                $location = $locationsByCode->get($locationCode);
                if ($location === null) {
                    $currentErrors[] = ['row' => $rowIndex, 'field' => 'location_code', 'message' => __('catalog.import_location_not_found', ['code' => $locationCode])];
                }
            }

            if (! is_numeric($qtyRaw) || (int) $qtyRaw < 0) {
                $currentErrors[] = ['row' => $rowIndex, 'field' => 'total_quantity', 'message' => __('catalog.import_invalid_quantity')];
            }

            if (! is_numeric($depositRaw) || (float) $depositRaw < 0) {
                $currentErrors[] = ['row' => $rowIndex, 'field' => 'deposit_amount', 'message' => __('catalog.import_invalid_deposit')];
            }

            $decodedAttributes = null;
            if ($customJsonRaw !== '') {
                $decoded = json_decode($customJsonRaw, true);
                if (! is_array($decoded)) {
                    $currentErrors[] = ['row' => $rowIndex, 'field' => 'custom_attributes_json', 'message' => __('catalog.import_invalid_json')];
                } else {
                    $decodedAttributes = $decoded;
                }
            }

            $validatedAttributes = null;
            if ($category !== null && $currentErrors === []) {
                try {
                    $validatedAttributes = $this->customFieldValidator->validate(
                        $category->custom_field_schema,
                        $decodedAttributes,
                        requireMandatory: true,
                    );
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $field => $messages) {
                        $currentErrors[] = ['row' => $rowIndex, 'field' => $field, 'message' => $messages[0]];
                    }
                }
            }

            if ($currentErrors !== []) {
                array_push($rowErrors, ...$currentErrors);

                return;
            }

            $seenSkus[] = $sku;
            $isPublic = filter_var($isPublicRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            $parsedRows[] = [
                'sku' => $sku,
                'name' => $name,
                'asset_type' => $assetType,
                'category_id' => $category->id,
                'location_id' => $location?->id,
                'total_quantity' => (int) $qtyRaw,
                'is_public' => $isPublic ?? true,
                'deposit_amount' => (float) $depositRaw,
                'description' => trim((string) ($rawRow['description'] ?? '')) ?: null,
                'usage_guide' => trim((string) ($rawRow['usage_guide'] ?? '')) ?: null,
                'custom_attributes' => $validatedAttributes,
            ];
        });

        if ($rowErrors !== []) {
            throw ValidationException::withMessages([
                'file' => [__('catalog.import_validation_failed', ['count' => count($rowErrors)])],
                'import_errors' => array_map(
                    fn (array $err): string => __('catalog.import_row_error', $err),
                    $rowErrors,
                ),
            ]);
        }

        if ($parsedRows === []) {
            throw ValidationException::withMessages([
                'file' => [__('catalog.import_empty_file')],
            ]);
        }

        $created = DB::transaction(function () use ($parsedRows): array {
            $assets = [];

            foreach ($parsedRows as $row) {
                /** @var AssetType $type */
                $type = $row['asset_type'];
                $qty = $row['total_quantity'];

                $asset = Asset::query()->create([
                    'category_id' => $row['category_id'],
                    'location_id' => $row['location_id'],
                    'asset_type' => $type->value,
                    'sku' => $row['sku'],
                    'qr_token' => Str::uuid()->toString(),
                    'name' => $row['name'],
                    'slug' => $this->stateManager->generateUniqueSlug($row['name']),
                    'description' => $row['description'],
                    'usage_guide' => $row['usage_guide'],
                    'is_public' => $row['is_public'],
                    'total_quantity' => $type === AssetType::Bulk ? $qty : 0,
                    'available_quantity' => $type === AssetType::Bulk ? $qty : 0,
                    'custom_attributes' => $row['custom_attributes'],
                    'deposit_amount' => $row['deposit_amount'],
                    'status' => AssetStatus::Active->value,
                ]);

                if ($type === AssetType::Serialized && $qty > 0) {
                    for ($i = 0; $i < $qty; $i++) {
                        AssetUnit::query()->create([
                            'asset_id' => $asset->id,
                            'location_id' => $asset->location_id,
                            'unit_code' => $this->stateManager->generateUniqueUnitCode($asset),
                            'qr_token' => Str::uuid()->toString(),
                            'condition' => UnitCondition::Good->value,
                            'status' => UnitStatus::Available->value,
                        ]);
                    }
                    $this->stateManager->syncSerializedQuantities($asset);
                }

                $assets[] = $asset;
            }

            return $assets;
        });

        return [
            'imported_count' => count($created),
            'assets' => $created,
        ];
    }
}
