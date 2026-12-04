import { useEffect, useState } from 'react';
import QRCode from 'qrcode';

interface QrCodeSvgProps {
    value: string;
    size?: number;
    className?: string;
}

export function QrCodeSvg({ value, size = 128, className = '' }: QrCodeSvgProps) {
    const [svgMarkup, setSvgMarkup] = useState<string>('');

    useEffect(() => {
        let active = true;

        QRCode.toString(
            value,
            {
                type: 'svg',
                width: size,
                margin: 1,
                color: {
                    dark: '#0e0f0c',
                    light: '#ffffff',
                },
            },
            (err, svg) => {
                if (active && !err && svg) {
                    setSvgMarkup(svg);
                }
            },
        );

        return () => {
            active = false;
        };
    }, [value, size]);

    return (
        <div
            className={`inline-block shrink-0 ${className}`}
            style={{ width: size, height: size }}
            dangerouslySetInnerHTML={{ __html: svgMarkup }}
        />
    );
}
