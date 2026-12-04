import { ChangeEvent, FormEvent, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { CustomFieldsEditor } from '@/Components/CustomFieldsEditor';
import { FileUpload } from '@/Components/FileUpload';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { compressImage } from '@/Features/ImageCompress/compressImage';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { AssetDto, AssetType, CategoryDto, LocationDto, SharedPageProps } from '@/types';

interface ComponentAssetOption {
    id: number;
    name: string;
    sku: string;
    asset_type: AssetType;
    units: Array<{ id: number; unit_code: string; status: string }>;
}

interface AssetFormProps {
    asset: AssetDto | null;
    categories: Pick<CategoryDto, 'id' | 'name' | 'custom_field_schema'>[];
    locations: Pick<LocationDto, 'id' | 'code' | 'name'>[];
    availableComponents: ComponentAssetOption[];
}

interface KitRow {
    component_asset_id: string;
    component_unit_id: string;
    quantity: string;
}

export default function AssetForm({
    asset,
    categories,
    locations,
    availableComponents,
}: AssetFormProps) {
    const { t } = useTranslation();
    const { errors } = usePage<SharedPageProps & { errors: Record<string, string> }>().props;
    const isEdit = asset !== null;

    const [name, setName] = useState(asset?.name ?? '');
    const [sku, setSku] = useState(asset?.sku ?? '');
    const [assetType, setAssetType] = useState<AssetType>(asset?.asset_type ?? 'serialized');
    const [categoryId, setCategoryId] = useState(
        asset?.category_id ? String(asset.category_id) : categories[0]?.id ? String(categories[0].id) : '',
    );
    const [locationId, setLocationId] = useState(asset?.location_id ? String(asset.location_id) : '');
    const [totalQuantity, setTotalQuantity] = useState(String(asset?.total_quantity ?? 1));
    const [initialUnitsCount, setInitialUnitsCount] = useState('1');
    const [depositAmount, setDepositAmount] = useState(String(asset?.deposit_amount ?? '0'));
    const [isPublic, setIsPublic] = useState(asset?.is_public ?? true);
    const [requiresApproval, setRequiresApproval] = useState(
        asset?.requires_approval === null || asset?.requires_approval === undefined
            ? ''
            : asset.requires_approval
              ? '1'
              : '0',
    );
    const [status, setStatus] = useState(asset?.status ?? 'active');
    const [description, setDescription] = useState(asset?.description ?? '');
    const [usageGuide, setUsageGuide] = useState(asset?.usage_guide ?? '');
    const [customAttributes, setCustomAttributes] = useState<
        Record<string, string | number | boolean | null>
    >(asset?.custom_attributes ?? {});
    const [checklist, setChecklist] = useState<string[]>(asset?.checklist_template ?? []);
    const [newChecklistItem, setNewChecklistItem] = useState('');
    const [kitItems, setKitItems] = useState<KitRow[]>(
        (asset?.kit_items ?? []).map((k) => ({
            component_asset_id: String(k.component_asset_id),
            component_unit_id: k.component_unit_id ? String(k.component_unit_id) : '',
            quantity: String(k.quantity),
        })),
    );
    const [imageFile, setImageFile] = useState<File | null>(null);
    const [imagePreview, setImagePreview] = useState<string | null>(asset?.image_url ?? null);
    const [removeImage, setRemoveImage] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const selectedCategory = categories.find((c) => String(c.id) === categoryId);

    const handleImageChange = async (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];
        if (!file) {
            return;
        }

        const compressed = await compressImage(file);
        setImageFile(compressed);
        setRemoveImage(false);
        setImagePreview(URL.createObjectURL(compressed));
    };

    const addChecklistItem = () => {
        const trimmed = newChecklistItem.trim();
        if (!trimmed) {
            return;
        }
        setChecklist([...checklist, trimmed]);
        setNewChecklistItem('');
    };

    const addKitRow = () => {
        setKitItems([
            ...kitItems,
            { component_asset_id: '', component_unit_id: '', quantity: '1' },
        ]);
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        setSubmitting(true);

        const payload: Record<string, unknown> = {
            category_id: Number(categoryId),
            location_id: locationId ? Number(locationId) : null,
            sku,
            name,
            description: description || null,
            usage_guide: usageGuide || null,
            is_public: isPublic ? 1 : 0,
            deposit_amount: Number(depositAmount) || 0,
            requires_approval: requiresApproval === '' ? null : requiresApproval === '1' ? 1 : 0,
            status,
            custom_attributes: customAttributes,
            checklist_template: checklist,
        };

        if (!isEdit) {
            payload.asset_type = assetType;
            if (assetType === 'bulk') {
                payload.total_quantity = Number(totalQuantity) || 0;
            } else if (assetType === 'serialized') {
                payload.initial_units_count = Number(initialUnitsCount) || 0;
            }
        }

        if (assetType === 'kit') {
            payload.kit_items = kitItems
                .filter((row) => row.component_asset_id !== '')
                .map((row) => ({
                    component_asset_id: Number(row.component_asset_id),
                    component_unit_id: row.component_unit_id ? Number(row.component_unit_id) : null,
                    quantity: Number(row.quantity) || 1,
                }));
        }

        if (imageFile) {
            payload.image = imageFile;
        }

        if (isEdit && removeImage) {
            payload.remove_image = 1;
        }

        if (isEdit && asset) {
            router.post(
                `/admin/assets/${asset.id}`,
                { _method: 'PATCH', ...payload },
                {
                    forceFormData: true,
                    onFinish: () => setSubmitting(false),
                },
            );
        } else {
            router.post('/admin/assets', payload as never, {
                forceFormData: true,
                onFinish: () => setSubmitting(false),
            });
        }
    };

    return (
        <AppLayout title={isEdit ? t('catalog.edit_asset') : t('catalog.add_asset')}>
            <Head title={isEdit ? t('catalog.edit_asset') : t('catalog.add_asset')} />

            <form onSubmit={handleSubmit} className="flex flex-col gap-6">
                <Card tone="content">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('catalog.asset_name')}
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            error={errors.name}
                            required
                        />
                        <Input
                            label={t('catalog.sku')}
                            value={sku}
                            onChange={(e) => setSku(e.target.value)}
                            error={errors.sku}
                            required
                        />
                        <Select
                            label={t('catalog.category_name')}
                            value={categoryId}
                            onChange={(e) => setCategoryId(e.target.value)}
                            error={errors.category_id}
                            required
                        >
                            {categories.map((cat) => (
                                <option key={cat.id} value={cat.id}>
                                    {cat.name}
                                </option>
                            ))}
                        </Select>
                        <Select
                            label={t('catalog.location_name')}
                            value={locationId}
                            onChange={(e) => setLocationId(e.target.value)}
                            error={errors.location_id}
                        >
                            <option value="">{t('catalog.no_location')}</option>
                            {locations.map((loc) => (
                                <option key={loc.id} value={loc.id}>
                                    {loc.code} — {loc.name}
                                </option>
                            ))}
                        </Select>
                        <Select
                            label={t('catalog.asset_type')}
                            value={assetType}
                            disabled={isEdit}
                            onChange={(e) => setAssetType(e.target.value as AssetType)}
                            options={[
                                { value: 'serialized', label: t('enums.asset_type.serialized') },
                                { value: 'bulk', label: t('enums.asset_type.bulk') },
                                { value: 'kit', label: t('enums.asset_type.kit') },
                            ]}
                        />
                        {!isEdit && assetType === 'bulk' && (
                            <Input
                                label={t('catalog.initial_stock')}
                                type="number"
                                min={0}
                                value={totalQuantity}
                                onChange={(e) => setTotalQuantity(e.target.value)}
                                error={errors.total_quantity}
                            />
                        )}
                        {!isEdit && assetType === 'serialized' && (
                            <Input
                                label={t('catalog.initial_units_count')}
                                type="number"
                                min={0}
                                max={200}
                                value={initialUnitsCount}
                                onChange={(e) => setInitialUnitsCount(e.target.value)}
                            />
                        )}
                        <Input
                            label={t('catalog.deposit_amount')}
                            type="number"
                            min={0}
                            step="0.01"
                            value={depositAmount}
                            onChange={(e) => setDepositAmount(e.target.value)}
                            error={errors.deposit_amount}
                        />
                        <Select
                            label={t('catalog.requires_approval')}
                            value={requiresApproval}
                            onChange={(e) => setRequiresApproval(e.target.value)}
                            options={[
                                { value: '', label: t('catalog.approval_inherit') },
                                { value: '1', label: t('common.yes') },
                                { value: '0', label: t('common.no') },
                            ]}
                        />
                        <Select
                            label={t('catalog.status')}
                            value={status}
                            onChange={(e) => setStatus(e.target.value as 'active' | 'archived')}
                            options={[
                                { value: 'active', label: t('enums.asset_status.active') },
                                { value: 'archived', label: t('enums.asset_status.archived') },
                            ]}
                        />
                    </div>

                    <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <label className="text-xs font-medium text-zinc-700">
                                {t('catalog.description')}
                            </label>
                            <textarea
                                rows={3}
                                value={description}
                                onChange={(e) => setDescription(e.target.value)}
                                className="w-full rounded-sm border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs transition focus:border-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/10"
                            />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <label className="text-xs font-medium text-zinc-700">
                                {t('catalog.usage_guide')}
                            </label>
                            <textarea
                                rows={3}
                                value={usageGuide}
                                onChange={(e) => setUsageGuide(e.target.value)}
                                className="w-full rounded-sm border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs transition focus:border-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/10"
                            />
                        </div>
                    </div>

                    <div className="mt-4 flex flex-wrap items-center gap-6">
                        <label className="inline-flex items-center gap-2 text-body-sm font-semibold text-ink">
                            <input
                                type="checkbox"
                                checked={isPublic}
                                onChange={(e) => setIsPublic(e.target.checked)}
                                className="h-4 w-4 accent-ink"
                            />
                            <span>{t('catalog.is_public')}</span>
                        </label>
                    </div>

                    <div className="mt-4 flex flex-col gap-2">
                        <FileUpload
                            label={t('catalog.thumbnail_image')}
                            accept="image/*"
                            onChange={handleImageChange}
                            selectedText={imageFile?.name}
                            error={errors.image}
                        />
                        {imagePreview && (
                            <div className="mt-2 flex items-center gap-4">
                                <img
                                    src={imagePreview}
                                    alt={name}
                                    className="h-20 w-20 rounded-sm border border-zinc-200 object-cover"
                                />
                                <Button
                                    variant="tertiary"
                                    size="sm"
                                    onClick={() => {
                                        setImageFile(null);
                                        setImagePreview(null);
                                        setRemoveImage(true);
                                    }}
                                >
                                    {t('catalog.remove')}
                                </Button>
                            </div>
                        )}
                    </div>
                </Card>

                <CustomFieldsEditor
                    schema={selectedCategory?.custom_field_schema}
                    values={customAttributes}
                    onChange={setCustomAttributes}
                    errors={errors}
                />

                {assetType === 'kit' && (
                    <Card tone="content">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="text-display-xs font-semibold text-ink">
                                {t('catalog.kit_components')}
                            </h2>
                            <Button variant="tertiary" className="px-3 py-1.5 text-body-sm" onClick={addKitRow}>
                                {t('catalog.add_component')}
                            </Button>
                        </div>
                        {errors.kit_items && (
                            <p className="mb-3 text-body-sm font-semibold text-negative">{errors.kit_items}</p>
                        )}
                        <div className="flex flex-col gap-3">
                            {kitItems.map((row, idx) => {
                                const comp = availableComponents.find(
                                    (c) => String(c.id) === row.component_asset_id,
                                );
                                return (
                                    <div
                                        key={idx}
                                        className="grid grid-cols-1 gap-3 rounded-md border border-canvas-soft p-3 sm:grid-cols-4"
                                    >
                                        <Select
                                            label={t('catalog.asset_name')}
                                            value={row.component_asset_id}
                                            onChange={(e) =>
                                                setKitItems(
                                                    kitItems.map((item, i) =>
                                                        i === idx
                                                            ? {
                                                                  ...item,
                                                                  component_asset_id: e.target.value,
                                                                  component_unit_id: '',
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                        >
                                            <option value="">{t('catalog.select_option')}</option>
                                            {availableComponents.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    {c.sku} — {c.name}
                                                </option>
                                            ))}
                                        </Select>

                                        <Select
                                            label={t('catalog.unit_optional')}
                                            value={row.component_unit_id}
                                            disabled={!comp || comp.units.length === 0}
                                            onChange={(e) =>
                                                setKitItems(
                                                    kitItems.map((item, i) =>
                                                        i === idx
                                                            ? { ...item, component_unit_id: e.target.value }
                                                            : item,
                                                    ),
                                                )
                                            }
                                        >
                                            <option value="">{t('catalog.any_unit')}</option>
                                            {(comp?.units ?? []).map((u) => (
                                                <option key={u.id} value={u.id}>
                                                    {u.unit_code}
                                                </option>
                                            ))}
                                        </Select>

                                        <Input
                                            label={t('catalog.quantity')}
                                            type="number"
                                            min={1}
                                            value={row.quantity}
                                            onChange={(e) =>
                                                setKitItems(
                                                    kitItems.map((item, i) =>
                                                        i === idx ? { ...item, quantity: e.target.value } : item,
                                                    ),
                                                )
                                            }
                                        />

                                        <div className="flex items-end">
                                            <Button
                                                variant="tertiary"
                                                className="w-full py-3 text-body-sm"
                                                onClick={() =>
                                                    setKitItems(kitItems.filter((_, i) => i !== idx))
                                                }
                                            >
                                                {t('catalog.remove')}
                                            </Button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </Card>
                )}

                <Card tone="content">
                    <h2 className="mb-3 text-display-xs font-semibold text-ink">
                        {t('catalog.checklist_template')}
                    </h2>
                    <div className="flex gap-3">
                        <div className="flex-1">
                            <Input
                                value={newChecklistItem}
                                onChange={(e) => setNewChecklistItem(e.target.value)}
                                placeholder={t('catalog.checklist_placeholder')}
                            />
                        </div>
                        <Button variant="secondary" onClick={addChecklistItem}>
                            {t('catalog.add_checklist_item')}
                        </Button>
                    </div>
                    {checklist.length > 0 && (
                        <ul className="mt-4 flex flex-wrap gap-2">
                            {checklist.map((item, idx) => (
                                <li
                                    key={idx}
                                    className="inline-flex items-center gap-2 rounded-pill bg-canvas-soft px-3 py-1.5 text-body-sm text-ink"
                                >
                                    <span>{item}</span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setChecklist(checklist.filter((_, i) => i !== idx))
                                        }
                                        className="font-bold text-mute hover:text-ink"
                                    >
                                        ×
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>

                <div className="flex justify-end gap-3">
                    <Link
                        href="/admin/assets"
                        className="rounded-xl bg-canvas-soft px-6 py-3 text-button-md font-semibold text-ink hover:bg-primary-pale"
                    >
                        {t('common.cancel')}
                    </Link>
                    <Button type="submit" variant="primary" loading={submitting}>
                        {submitting ? t('common.loading') : t('common.save')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
