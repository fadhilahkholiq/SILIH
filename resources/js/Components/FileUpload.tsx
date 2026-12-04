import { ChangeEvent, useId, useRef, useState } from 'react';
import { Upload } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';

interface FileUploadProps {
    label?: string;
    accept?: string;
    multiple?: boolean;
    required?: boolean;
    disabled?: boolean;
    error?: string;
    hint?: string;
    selectedText?: string;
    onChange: (event: ChangeEvent<HTMLInputElement>) => void;
    className?: string;
}

export function FileUpload({
    label,
    accept,
    multiple = false,
    required = false,
    disabled = false,
    error,
    hint,
    selectedText,
    onChange,
    className = '',
}: FileUploadProps) {
    const { t } = useTranslation();
    const inputId = useId();
    const inputRef = useRef<HTMLInputElement | null>(null);
    const [internalLabel, setInternalLabel] = useState<string>('');

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>) => {
        const files = event.target.files;
        if (!files || files.length === 0) {
            setInternalLabel('');
        } else if (files.length === 1) {
            setInternalLabel(files[0].name);
        } else {
            setInternalLabel(t('common.files_selected', { count: files.length }));
        }
        onChange(event);
    };

    const displayText = selectedText || internalLabel || t('common.no_file_chosen');

    return (
        <div className={`flex flex-col gap-1.5 ${className}`}>
            {label && (
                <label htmlFor={inputId} className="text-xs font-medium text-zinc-700">
                    {label}
                </label>
            )}

            <div
                onClick={() => !disabled && inputRef.current?.click()}
                className={`flex cursor-pointer items-center justify-between gap-3 rounded-sm border border-dashed bg-zinc-50/70 px-3 py-2 text-sm transition ${
                    disabled
                        ? 'cursor-not-allowed border-zinc-200 bg-zinc-100 text-zinc-400'
                        : error
                          ? 'border-red-400 bg-red-50/30 hover:border-red-500'
                          : 'border-zinc-300 hover:border-zinc-400 hover:bg-zinc-100/70'
                }`}
            >
                <div className="flex min-w-0 items-center gap-2.5">
                    <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-sm border border-zinc-200 bg-white text-zinc-600 shadow-xs">
                        <Upload className="h-3.5 w-3.5 stroke-[1.75]" />
                    </span>
                    <span className={`truncate text-xs ${internalLabel || selectedText ? 'font-medium text-zinc-900' : 'text-zinc-500'}`}>
                        {displayText}
                    </span>
                </div>

                <span className="shrink-0 rounded-sm border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 shadow-xs">
                    {t('common.choose_file')}
                </span>

                <input
                    id={inputId}
                    ref={inputRef}
                    type="file"
                    accept={accept}
                    multiple={multiple}
                    required={required}
                    disabled={disabled}
                    onChange={handleFileChange}
                    className="sr-only"
                />
            </div>

            {hint && !error && <p className="text-xs text-zinc-500">{hint}</p>}
            {error && <p className="text-xs font-medium text-red-600">{error}</p>}
        </div>
    );
}
