import { FormEvent, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { CategoryDto, CustomFieldDefinition, CustomFieldType } from '@/types';

interface CategoriesIndexProps {
    categories: CategoryDto[];
    canManage: boolean;
}

interface EditableField {
    key: string;
    label: string;
    type: CustomFieldType;
    required: boolean;
    optionsText: string;
}

export default function CategoriesIndex({ categories, canManage }: CategoriesIndexProps) {
    const { t } = useTranslation();
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<CategoryDto | null>(null);
    const [fields, setFields] = useState<EditableField[]>([]);

    const form = useForm({
        parent_id: '',
        name: '',
        slug: '',
        description: '',
        requires_approval: '',
        custom_field_schema: [] as CustomFieldDefinition[],
    });

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setFields([]);
        setModalOpen(true);
    };

    const openEdit = (category: CategoryDto) => {
        setEditing(category);
        form.setData({
            parent_id: category.parent_id ? String(category.parent_id) : '',
            name: category.name,
            slug: category.slug,
            description: category.description ?? '',
            requires_approval:
                category.requires_approval === null
                    ? ''
                    : category.requires_approval
                      ? '1'
                      : '0',
            custom_field_schema: category.custom_field_schema ?? [],
        });
        setFields(
            (category.custom_field_schema ?? []).map((item) => ({
                key: item.key,
                label: item.label,
                type: item.type,
                required: Boolean(item.required),
                optionsText: (item.options ?? []).join(', '),
            })),
        );
        setModalOpen(true);
    };

    const addFieldRow = () => {
        setFields([
            ...fields,
            { key: '', label: '', type: 'text', required: false, optionsText: '' },
        ]);
    };

    const removeFieldRow = (index: number) => {
        setFields(fields.filter((_, i) => i !== index));
    };

    const updateFieldRow = (index: number, patch: Partial<EditableField>) => {
        setFields(fields.map((row, i) => (i === index ? { ...row, ...patch } : row)));
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        const schema: CustomFieldDefinition[] = fields
            .filter((f) => f.key.trim() !== '' || f.label.trim() !== '')
            .map((f) => ({
                key: f.key.trim().toLowerCase().replace(/[^a-z0-9_]/g, '_'),
                label: f.label.trim(),
                type: f.type,
                required: f.required,
                options:
                    f.type === 'select'
                        ? f.optionsText
                              .split(',')
                              .map((s) => s.trim())
                              .filter(Boolean)
                        : undefined,
            }));

        const payload = {
            parent_id: form.data.parent_id ? Number(form.data.parent_id) : null,
            name: form.data.name,
            slug: form.data.slug || null,
            description: form.data.description || null,
            requires_approval:
                form.data.requires_approval === ''
                    ? null
                    : form.data.requires_approval === '1',
            custom_field_schema: schema,
        };

        if (editing) {
            router.patch(`/admin/categories/${editing.id}`, payload, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            router.post('/admin/categories', payload, {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = (category: CategoryDto) => {
        if (!window.confirm(t('catalog.confirm_delete_category', { name: category.name }))) {
            return;
        }
        router.delete(`/admin/categories/${category.id}`);
    };

    const columns: TableColumn<CategoryDto>[] = [
        {
            key: 'name',
            header: t('catalog.category_name'),
            render: (row) => (
                <div>
                    <p className="font-semibold text-ink">{row.name}</p>
                    <p className="text-caption text-mute">{row.slug}</p>
                </div>
            ),
        },
        {
            key: 'parent',
            header: t('catalog.parent_category'),
            render: (row) => row.parent?.name ?? '—',
        },
        {
            key: 'schema',
            header: t('catalog.custom_fields_count'),
            render: (row) => (
                <Badge variant={row.custom_field_schema?.length ? 'positive' : 'neutral'}>
                    {row.custom_field_schema?.length ?? 0}
                </Badge>
            ),
        },
        {
            key: 'assets',
            header: t('catalog.assets_count'),
            align: 'right',
            render: (row) => row.assets_count ?? 0,
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) =>
                canManage ? (
                    <div className="flex justify-end gap-1.5">
                        <Button variant="secondary" size="sm" onClick={() => openEdit(row)}>
                            {t('catalog.edit')}
                        </Button>
                        <Button variant="tertiary" size="sm" onClick={() => handleDelete(row)}>
                            {t('catalog.delete')}
                        </Button>
                    </div>
                ) : (
                    <Badge variant="neutral">{t('common.read_only')}</Badge>
                ),
        },
    ];

    return (
        <AppLayout title={t('catalog.categories_title')}>
            <Head title={t('catalog.categories_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('catalog.categories_subtitle')}</p>
                {canManage && (
                    <Button variant="primary" onClick={openCreate}>
                        {t('catalog.add_category')}
                    </Button>
                )}
            </div>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={categories}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('catalog.categories_empty')}
                        />
                    }
                />
            </Card>

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? t('catalog.edit_category') : t('catalog.add_category')}
                maxWidthClass="max-w-2xl"
            >
                <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('catalog.category_name')}
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            required
                        />
                        <Select
                            label={t('catalog.parent_category')}
                            value={form.data.parent_id}
                            onChange={(e) => form.setData('parent_id', e.target.value)}
                        >
                            <option value="">{t('catalog.no_parent')}</option>
                            {categories
                                .filter((c) => c.id !== editing?.id)
                                .map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                        </Select>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('catalog.slug')}
                            value={form.data.slug}
                            onChange={(e) => form.setData('slug', e.target.value)}
                        />
                        <Select
                            label={t('catalog.requires_approval')}
                            value={form.data.requires_approval}
                            onChange={(e) => form.setData('requires_approval', e.target.value)}
                            options={[
                                { value: '', label: t('catalog.approval_inherit') },
                                { value: '1', label: t('common.yes') },
                                { value: '0', label: t('common.no') },
                            ]}
                        />
                    </div>

                    <Input
                        label={t('catalog.description')}
                        value={form.data.description}
                        onChange={(e) => form.setData('description', e.target.value)}
                    />

                    <div className="rounded-xl border border-canvas-soft bg-canvas-soft/50 p-4">
                        <div className="mb-3 flex items-center justify-between">
                            <span className="text-body-sm font-semibold text-ink">
                                {t('catalog.schema_builder_title')}
                            </span>
                            <Button variant="tertiary" className="px-3 py-1.5 text-body-sm" onClick={addFieldRow}>
                                {t('catalog.add_field')}
                            </Button>
                        </div>

                        <div className="flex flex-col gap-3">
                            {fields.map((field, index) => (
                                <div key={index} className="rounded-md bg-canvas p-3 border border-canvas-soft">
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <Input
                                            label={t('catalog.field_key')}
                                            value={field.key}
                                            onChange={(e) => updateFieldRow(index, { key: e.target.value })}
                                            placeholder={t('catalog.field_key_placeholder')}
                                            required
                                        />
                                        <Input
                                            label={t('catalog.field_label')}
                                            value={field.label}
                                            onChange={(e) => updateFieldRow(index, { label: e.target.value })}
                                            required
                                        />
                                        <Select
                                            label={t('catalog.field_type')}
                                            value={field.type}
                                            onChange={(e) =>
                                                updateFieldRow(index, { type: e.target.value as CustomFieldType })
                                            }
                                            options={[
                                                { value: 'text', label: t('enums.custom_field_type.text') },
                                                { value: 'number', label: t('enums.custom_field_type.number') },
                                                { value: 'date', label: t('enums.custom_field_type.date') },
                                                { value: 'boolean', label: t('enums.custom_field_type.boolean') },
                                                { value: 'select', label: t('enums.custom_field_type.select') },
                                            ]}
                                        />
                                    </div>

                                    {field.type === 'select' && (
                                        <div className="mt-3">
                                            <Input
                                                label={t('catalog.field_options')}
                                                value={field.optionsText}
                                                onChange={(e) => updateFieldRow(index, { optionsText: e.target.value })}
                                            />
                                        </div>
                                    )}

                                    <div className="mt-3 flex items-center justify-between">
                                        <label className="inline-flex items-center gap-2 text-body-sm text-ink">
                                            <input
                                                type="checkbox"
                                                checked={field.required}
                                                onChange={(e) => updateFieldRow(index, { required: e.target.checked })}
                                                className="h-4 w-4 accent-ink"
                                            />
                                            <span>{t('catalog.field_required')}</span>
                                        </label>
                                        <Button
                                            variant="tertiary"
                                            className="px-3 py-1 text-caption"
                                            onClick={() => removeFieldRow(index)}
                                        >
                                            {t('catalog.remove')}
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="mt-2 flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
