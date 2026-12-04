import { FormEvent, useEffect, useId, useRef, useState } from 'react';
import { Html5Qrcode } from 'html5-qrcode';
import { Button } from '@/Components/Button';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Toast } from '@/Components/Toast';
import { useTranslation } from '@/hooks/useTranslation';

interface QrScannerModalProps {
    open: boolean;
    onClose: () => void;
    onDetected: (code: string) => void;
}

function extractScanCode(raw: string): string {
    const trimmed = raw.trim();
    const match = trimmed.match(/\/item\/([A-Za-z0-9\-]+)/);
    return match ? match[1] : trimmed;
}

export function QrScannerModal({ open, onClose, onDetected }: QrScannerModalProps) {
    const { t } = useTranslation();
    const regionId = useId().replace(/:/g, '_');
    const containerRef = useRef<HTMLDivElement | null>(null);
    const [manualCode, setManualCode] = useState('');
    const [cameraError, setCameraError] = useState<string | null>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        let isMounted = true;
        setCameraError(null);
        const scanner = new Html5Qrcode(regionId);
        let running = false;

        const stopMediaTracks = () => {
            const videos = containerRef.current?.querySelectorAll('video') ?? [];
            videos.forEach((video) => {
                const stream = video.srcObject as MediaStream | null;
                if (stream) {
                    stream.getTracks().forEach((track) => track.stop());
                    video.srcObject = null;
                }
            });
        };

        scanner
            .start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (decodedText) => {
                    if (!isMounted) {
                        return;
                    }
                    onDetected(extractScanCode(decodedText));
                },
                () => {
                    // Ignore per-frame decode misses
                },
            )
            .then(() => {
                running = true;
            })
            .catch(() => {
                if (isMounted) {
                    setCameraError(t('loans.camera_unavailable'));
                }
            });

        return () => {
            isMounted = false;
            const cleanup = running ? scanner.stop().catch(() => undefined) : Promise.resolve();
            cleanup.finally(() => {
                try {
                    scanner.clear();
                } catch {
                    // Ignore clear errors if DOM already unmounted
                }
                stopMediaTracks();
            });
        };
    }, [open, regionId]);

    const handleManualSubmit = (event: FormEvent) => {
        event.preventDefault();
        const code = extractScanCode(manualCode);
        if (!code) {
            return;
        }
        onDetected(code);
        setManualCode('');
    };

    return (
        <Modal open={open} onClose={onClose} title={t('loans.scan_qr_title')}>
            <div className="flex flex-col gap-4">
                <div ref={containerRef} className="overflow-hidden rounded-md border border-canvas-soft bg-canvas-soft">
                    <div id={regionId} className="min-h-[240px] w-full" />
                </div>

                {cameraError && <Toast message={cameraError} tone="warning" />}

                <form onSubmit={handleManualSubmit} className="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div className="flex-1">
                        <Input
                            label={t('loans.manual_code_label')}
                            value={manualCode}
                            onChange={(e) => setManualCode(e.target.value)}
                            placeholder={t('loans.manual_code_placeholder')}
                        />
                    </div>
                    <Button type="submit" variant="primary" className="w-full sm:w-auto">
                        {t('loans.add_to_cart')}
                    </Button>
                </form>
            </div>
        </Modal>
    );
}
