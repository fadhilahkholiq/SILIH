import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { QrCodeSvg } from '@/Features/PrintLabels/QrCodeSvg';
import { useTranslation } from '@/hooks/useTranslation';
import { PrintLayout } from '@/Layouts/PrintLayout';
import { AssetType, QrLabelItem } from '@/types';

interface SelectableAsset {
    id: number;
    name: string;
    sku: string;
    asset_type: AssetType;
    units: Array<{ id: number; unit_code: string }>;
}

interface PrintLabelsProps {
    labels: QrLabelItem[];
    selectableAssets: SelectableAsset[];
    selectedAssetIds: number[];
}

export default function PrintLabels({
    labels,
    selectableAssets,
    selectedAssetIds,
}: PrintLabelsProps) {
    const { t } = useTranslation();
    const [sheetMode, setSheetMode] = useState<'a4' | 'thermal'>('a4');
    const [chosenAssetIds, setChosenAssetIds] = useState<number[]>(selectedAssetIds);

    const toggleAsset = (id: number) => {
        setChosenAssetIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
        );
    };

    const applySelection = () => {
        router.get('/admin/assets/print-qr', {
            asset_ids: chosenAssetIds.join(','),
        });
    };

    return (
        <PrintLayout title={t('catalog.print_qr_labels')}>
            <Head title={t('catalog.print_qr_labels')} />

            <div className="no-print mb-6 flex flex-col gap-4">
                <Card tone="sage">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div className="flex items-center gap-2">
                            <Button
                                variant={sheetMode === 'a4' ? 'primary' : 'tertiary'}
                                className="px-4 py-2 text-body-sm"
                                onClick={() => setSheetMode('a4')}
                            >
                                {t('catalog.sheet_a4')}
                            </Button>
                            <Button
                                variant={sheetMode === 'thermal' ? 'primary' : 'tertiary'}
                                className="px-4 py-2 text-body-sm"
                                onClick={() => setSheetMode('thermal')}
                            >
                                {t('catalog.sheet_thermal')}
                            </Button>
                        </div>
                        <Button variant="primary" className="px-4 py-2 text-body-sm" onClick={applySelection}>
                            {t('catalog.render_qr_sheet')}
                        </Button>
                    </div>

                    <div className="mt-4 flex flex-wrap gap-2">
                        {selectableAssets.map((asset) => {
                            const checked = chosenAssetIds.includes(asset.id);
                            return (
                                <label
                                    key={asset.id}
                                    className={`inline-flex cursor-pointer items-center gap-2 rounded-pill border px-3 py-1.5 text-caption font-semibold ${
                                        checked
                                            ? 'border-ink bg-primary text-on-primary'
                                            : 'border-canvas-soft bg-canvas text-ink'
                                    }`}
                                >
                                    <input
                                        type="checkbox"
                                        checked={checked}
                                        onChange={() => toggleAsset(asset.id)}
                                        className="h-3.5 w-3.5 accent-ink"
                                    />
                                    <span>
                                        {asset.sku} — {asset.name}
                                    </span>
                                </label>
                            );
                        })}
                    </div>
                </Card>
            </div>

            {labels.length === 0 ? (
                <EmptyState
                    title={t('catalog.print_empty_title')}
                    description={t('catalog.print_empty_desc')}
                />
            ) : sheetMode === 'a4' ? (
                <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    {labels.map((label) => (
                        <div
                            key={label.id}
                            className="qr-label-card flex items-center gap-3 rounded-md border border-ink bg-canvas p-3"
                        >
                            <QrCodeSvg value={label.url} size={88} />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-body-sm font-bold text-ink">{label.title}</p>
                                <code className="mt-1 block text-caption font-semibold text-ink">
                                    {label.code}
                                </code>
                                {label.subtitle && (
                                    <p className="mt-0.5 truncate text-caption text-mute">{label.subtitle}</p>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="qr-sheet-thermal flex flex-col gap-3">
                    {labels.map((label) => (
                        <div
                            key={label.id}
                            className="qr-label-card flex flex-col items-center rounded-sm border border-ink bg-canvas p-3 text-center"
                        >
                            <QrCodeSvg value={label.url} size={108} />
                            <p className="mt-2 text-caption font-bold text-ink">{label.title}</p>
                            <code className="text-caption font-semibold text-ink">{label.code}</code>
                        </div>
                    ))}
                </div>
            )}
        </PrintLayout>
    );
}
