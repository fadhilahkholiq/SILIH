import {
    ChangeEvent,
    Children,
    Fragment,
    isValidElement,
    ReactElement,
    ReactNode,
    SelectHTMLAttributes,
    useEffect,
    useId,
    useMemo,
    useRef,
    useState,
} from 'react';
import { Check, ChevronDown } from 'lucide-react';

export interface SelectOption {
    value: string;
    label: string;
    disabled?: boolean;
}

interface SelectProps extends SelectHTMLAttributes<HTMLSelectElement> {
    label?: string;
    error?: string;
    hint?: string;
    options?: SelectOption[];
    children?: ReactNode;
}

interface OptionChildProps {
    value?: string | number;
    disabled?: boolean;
    children?: ReactNode;
}

function extractText(node: ReactNode): string {
    if (typeof node === 'string' || typeof node === 'number') {
        return String(node);
    }
    if (Array.isArray(node)) {
        return node.map(extractText).join('');
    }
    if (isValidElement<{ children?: ReactNode }>(node)) {
        return extractText(node.props.children);
    }
    return '';
}

function extractOptionsFromChildren(children: ReactNode): SelectOption[] {
    const collected: SelectOption[] = [];

    Children.forEach(children, (child) => {
        if (!isValidElement(child)) {
            return;
        }
        if (child.type === Fragment) {
            collected.push(...extractOptionsFromChildren((child.props as { children?: ReactNode }).children));
            return;
        }
        if (child.type === 'option') {
            const optionEl = child as ReactElement<OptionChildProps>;
            const label = extractText(optionEl.props.children);
            const rawVal = optionEl.props.value ?? label;
            collected.push({
                value: String(rawVal),
                label,
                disabled: optionEl.props.disabled,
            });
        }
    });

    return collected;
}

export function Select({
    label,
    error,
    hint,
    options,
    children,
    id,
    value,
    defaultValue,
    onChange,
    disabled = false,
    required = false,
    className = '',
    name,
}: SelectProps) {
    const generatedId = useId();
    const selectId = id ?? generatedId;
    const containerRef = useRef<HTMLDivElement | null>(null);
    const [open, setOpen] = useState(false);

    const resolvedOptions = useMemo<SelectOption[]>(() => {
        if (options) {
            return options;
        }
        return extractOptionsFromChildren(children);
    }, [options, children]);

    const [internalValue, setInternalValue] = useState<string>(() =>
        defaultValue !== undefined ? String(defaultValue) : (resolvedOptions[0]?.value ?? ''),
    );

    const currentValue = value !== undefined ? String(value) : internalValue;
    const selectedOption =
        resolvedOptions.find((opt) => opt.value === currentValue) ?? resolvedOptions[0] ?? null;

    useEffect(() => {
        if (!open) {
            return;
        }

        const handlePointerDown = (event: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', handlePointerDown);
        window.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            window.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    const handleSelect = (opt: SelectOption) => {
        if (opt.disabled || disabled) {
            return;
        }

        if (value === undefined) {
            setInternalValue(opt.value);
        }

        if (onChange) {
            const syntheticEvent = {
                target: { value: opt.value, name: name ?? '' },
                currentTarget: { value: opt.value, name: name ?? '' },
            } as unknown as ChangeEvent<HTMLSelectElement>;
            onChange(syntheticEvent);
        }

        setOpen(false);
    };

    return (
        <div ref={containerRef} className="relative flex flex-col gap-1.5">
            {label && (
                <label htmlFor={selectId} className="text-xs font-medium text-zinc-700">
                    {label}
                </label>
            )}

            {required && (
                <input
                    type="text"
                    required
                    value={currentValue}
                    onChange={() => undefined}
                    tabIndex={-1}
                    aria-hidden="true"
                    className="pointer-events-none absolute bottom-0 left-0 h-px w-px opacity-0"
                />
            )}

            <button
                id={selectId}
                type="button"
                disabled={disabled}
                aria-haspopup="listbox"
                aria-expanded={open}
                onClick={() => !disabled && setOpen((prev) => !prev)}
                className={`flex w-full items-center justify-between gap-2 rounded-sm border bg-white px-3 py-2 text-left text-sm shadow-xs transition focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-zinc-100 disabled:text-zinc-500 ${
                    error
                        ? 'border-red-500 focus:border-red-600 focus:ring-red-500/15'
                        : open
                          ? 'border-zinc-900 ring-2 ring-zinc-900/10'
                          : 'border-zinc-200 hover:border-zinc-300 focus:border-zinc-900 focus:ring-zinc-900/10'
                } ${className}`}
            >
                <span className={`truncate ${selectedOption?.value === '' ? 'text-zinc-500' : 'text-zinc-900'}`}>
                    {selectedOption?.label ?? '—'}
                </span>
                <ChevronDown
                    className={`h-4 w-4 shrink-0 stroke-[1.75] text-zinc-400 transition-transform duration-150 ${
                        open ? 'rotate-180 text-zinc-700' : ''
                    }`}
                />
            </button>

            {open && (
                <div
                    role="listbox"
                    className="absolute top-full left-0 right-0 z-50 mt-1 max-h-60 overflow-y-auto rounded-sm border border-zinc-200 bg-white p-1 shadow-lg"
                >
                    {resolvedOptions.map((opt) => {
                        const isSelected = opt.value === currentValue;
                        return (
                            <button
                                key={`${opt.value}-${opt.label}`}
                                type="button"
                                role="option"
                                aria-selected={isSelected}
                                disabled={opt.disabled}
                                onClick={() => handleSelect(opt)}
                                className={`flex w-full items-center justify-between gap-2 rounded-[6px] px-2.5 py-1.5 text-left text-sm transition-colors ${
                                    opt.disabled
                                        ? 'cursor-not-allowed text-zinc-400'
                                        : isSelected
                                          ? 'bg-zinc-100 font-medium text-zinc-900'
                                          : 'text-zinc-700 hover:bg-zinc-50 hover:text-zinc-900'
                                }`}
                            >
                                <span className="truncate">{opt.label}</span>
                                {isSelected && <Check className="h-3.5 w-3.5 shrink-0 stroke-[2] text-zinc-900" />}
                            </button>
                        );
                    })}
                </div>
            )}

            {hint && !error && <p className="text-xs text-zinc-500">{hint}</p>}
            {error && <p className="text-xs font-medium text-red-600">{error}</p>}
        </div>
    );
}
