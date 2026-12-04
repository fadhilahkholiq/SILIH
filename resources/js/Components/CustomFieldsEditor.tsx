import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { useTranslation } from '@/hooks/useTranslation';
import { CustomFieldDefinition } from '@/types';

interface CustomFieldsEditorProps {
    schema: CustomFieldDefinition[] | null | undefined;
    values: Record<string, string | number | boolean | null>;
    onChange: (next: Record<string, string | number | boolean | null>) => void;
    errors?: Record<string, string>;
    requireMandatory?: boolean;
}

export function CustomFieldsEditor({
    schema,
    values,
    onChange,
    errors = {},
    requireMandatory = true,
}: CustomFieldsEditorProps) {
    const { t } = useTranslation();

    if (!schema || schema.length === 0) {
        return null;
    }

    const updateValue = (key: string, value: string | number | boolean | null) => {
        onChange({
            ...values,
            [key]: value,
        });
    };

    return (
        <div className="flex flex-col gap-4 rounded-xl border border-canvas-soft bg-canvas-soft/50 p-4">
            <h3 className="text-body-sm font-semibold uppercase tracking-wider text-body">
                {t('catalog.custom_attributes_title')}
            </h3>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {schema.map((field) => {
                    const currentVal = values[field.key];
                    const errorMsg = errors[`custom_attributes.${field.key}`];
                    const required = requireMandatory && field.required;

                    if (field.type === 'select') {
                        return (
                            <Select
                                key={field.key}
                                label={`${field.label}${required ? ' *' : ''}`}
                                value={currentVal !== null && currentVal !== undefined ? String(currentVal) : ''}
                                onChange={(e) => updateValue(field.key, e.target.value || null)}
                                error={errorMsg}
                                required={required}
                            >
                                <option value="">{t('catalog.select_option')}</option>
                                {(field.options ?? []).map((opt) => (
                                    <option key={opt} value={opt}>
                                        {opt}
                                    </option>
                                ))}
                            </Select>
                        );
                    }

                    if (field.type === 'boolean') {
                        return (
                            <div key={field.key} className="flex flex-col justify-center gap-1.5">
                                <label className="inline-flex items-center gap-2 text-body-sm font-semibold text-ink">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(currentVal)}
                                        onChange={(e) => updateValue(field.key, e.target.checked)}
                                        className="h-4 w-4 rounded border-ink accent-ink"
                                    />
                                    <span>{field.label}</span>
                                </label>
                                {errorMsg && <p className="text-caption font-semibold text-negative">{errorMsg}</p>}
                            </div>
                        );
                    }

                    return (
                        <Input
                            key={field.key}
                            label={`${field.label}${required ? ' *' : ''}`}
                            type={field.type === 'number' ? 'number' : field.type === 'date' ? 'date' : 'text'}
                            value={currentVal !== null && currentVal !== undefined ? String(currentVal) : ''}
                            onChange={(e) => updateValue(field.key, e.target.value || null)}
                            error={errorMsg}
                            required={required}
                        />
                    );
                })}
            </div>
        </div>
    );
}
