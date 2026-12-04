import { useEffect, useState } from 'react';
import axios from 'axios';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { useTranslation } from '@/hooks/useTranslation';
import { AssetType } from '@/types';

interface CalendarDay {
    date: string;
    available: boolean;
    remaining_quantity: number;
}

interface CalendarPayload {
    asset_id: number;
    asset_type: AssetType;
    total_quantity: number;
    days: CalendarDay[];
}

interface AvailabilityCalendarProps {
    assetId: number | null;
    unitId?: number | null;
}

export function AvailabilityCalendar({ assetId, unitId = null }: AvailabilityCalendarProps) {
    const { t } = useTranslation();
    const [monthDate, setMonthDate] = useState(() => {
        const now = new Date();
        return new Date(now.getFullYear(), now.getMonth(), 1);
    });
    const [data, setData] = useState<CalendarPayload | null>(null);
    const [loading, setLoading] = useState(false);

    const monthKey = `${monthDate.getFullYear()}-${String(monthDate.getMonth() + 1).padStart(2, '0')}`;

    useEffect(() => {
        if (!assetId) {
            setData(null);
            return;
        }

        let active = true;
        setLoading(true);

        axios
            .get<CalendarPayload>(`/api/catalog/${assetId}/availability`, {
                params: {
                    month: monthKey,
                    unit_id: unitId ?? undefined,
                },
            })
            .then((res) => {
                if (active) {
                    setData(res.data);
                }
            })
            .catch(() => {
                if (active) {
                    setData(null);
                }
            })
            .finally(() => {
                if (active) {
                    setLoading(false);
                }
            });

        return () => {
            active = false;
        };
    }, [assetId, unitId, monthKey]);

    if (!assetId) {
        return null;
    }

    const firstWeekday = monthDate.getDay(); // 0 = Sun
    const leadingBlanks = Array.from({ length: firstWeekday });

    return (
        <div className="rounded-xl border border-canvas-soft bg-canvas p-4">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 className="text-body-md font-bold text-ink">{t('reservations.availability_calendar')}</h3>
                    <p className="text-caption text-mute">{monthKey}</p>
                </div>

                <div className="flex items-center gap-2">
                    <Button
                        variant="tertiary"
                        className="px-3 py-1.5 text-caption"
                        onClick={() =>
                            setMonthDate(new Date(monthDate.getFullYear(), monthDate.getMonth() - 1, 1))
                        }
                    >
                        ←
                    </Button>
                    <Button
                        variant="tertiary"
                        className="px-3 py-1.5 text-caption"
                        onClick={() =>
                            setMonthDate(new Date(monthDate.getFullYear(), monthDate.getMonth() + 1, 1))
                        }
                    >
                        →
                    </Button>
                </div>
            </div>

            {loading ? (
                <p className="py-6 text-center text-body-sm text-mute">{t('common.loading')}</p>
            ) : (
                <>
                    <div className="grid grid-cols-7 gap-1.5">
                        {leadingBlanks.map((_, idx) => (
                            <div key={`blank-${idx}`} className="h-12" />
                        ))}

                        {(data?.days ?? []).map((day) => {
                            const dayNum = Number(day.date.slice(-2));
                            return (
                                <div
                                    key={day.date}
                                    className={`flex h-12 flex-col items-center justify-center rounded-sm px-1 text-caption font-semibold ${
                                        day.available
                                            ? 'bg-primary-pale text-positive-deep'
                                            : 'bg-negative-bg text-canvas'
                                    }`}
                                >
                                    <span>{dayNum}</span>
                                    {data?.asset_type === 'bulk' && (
                                        <span className="text-[10px] opacity-85">{day.remaining_quantity}</span>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    <div className="mt-4 flex flex-wrap items-center gap-3 text-caption">
                        <Badge variant="positive">{t('reservations.calendar_available')}</Badge>
                        <Badge variant="negative">{t('reservations.calendar_blocked')}</Badge>
                    </div>
                </>
            )}
        </div>
    );
}
