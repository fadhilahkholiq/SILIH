import { useEffect, useRef } from 'react';
import SignaturePad from 'signature_pad';
import { Button } from '@/Components/Button';
import { useTranslation } from '@/hooks/useTranslation';

interface SignatureCanvasProps {
    label: string;
    onChange: (dataUrl: string | null) => void;
}

export function SignatureCanvas({ label, onChange }: SignatureCanvasProps) {
    const { t } = useTranslation();
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const padRef = useRef<SignaturePad | null>(null);

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) {
            return;
        }

        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        const rect = canvas.getBoundingClientRect();
        canvas.width = Math.max(1, rect.width * ratio);
        canvas.height = Math.max(1, rect.height * ratio);
        const ctx = canvas.getContext('2d');
        if (ctx) {
            ctx.scale(ratio, ratio);
        }

        const pad = new SignaturePad(canvas, {
            penColor: '#0e0f0c',
            backgroundColor: '#ffffff',
        });

        pad.addEventListener('endStroke', () => {
            onChange(pad.isEmpty() ? null : pad.toDataURL('image/png'));
        });

        padRef.current = pad;

        return () => {
            pad.off();
            padRef.current = null;
        };
    }, []);

    const handleClear = () => {
        padRef.current?.clear();
        onChange(null);
    };

    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center justify-between">
                <span className="text-body-sm font-semibold text-ink">{label}</span>
                <Button variant="tertiary" className="px-3 py-1 text-caption" onClick={handleClear}>
                    {t('loans.clear_signature')}
                </Button>
            </div>
            <canvas
                ref={canvasRef}
                className="h-36 w-full touch-none rounded-md border border-ink bg-canvas"
            />
        </div>
    );
}
