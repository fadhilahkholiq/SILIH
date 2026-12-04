import { InputHTMLAttributes, useId } from 'react';

interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
    label?: string;
    error?: string;
    hint?: string;
}

export function Input({ label, error, hint, id, className = '', ...props }: InputProps) {
    const generatedId = useId();
    const inputId = id ?? generatedId;

    return (
        <div className="flex flex-col gap-1.5">
            {label && (
                <label htmlFor={inputId} className="text-xs font-medium text-zinc-700">
                    {label}
                </label>
            )}
            <input
                id={inputId}
                className={`w-full rounded-sm border bg-white px-3 py-2 text-sm text-zinc-900 placeholder:text-zinc-400 shadow-xs transition focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-zinc-100 disabled:text-zinc-500 ${
                    error
                        ? 'border-red-500 focus:border-red-600 focus:ring-red-500/15'
                        : 'border-zinc-200 focus:border-zinc-900 focus:ring-zinc-900/10'
                } ${className}`}
                {...props}
            />
            {hint && !error && <p className="text-xs text-zinc-500">{hint}</p>}
            {error && <p className="text-xs font-medium text-red-600">{error}</p>}
        </div>
    );
}
