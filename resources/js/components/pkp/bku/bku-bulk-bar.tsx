import { formatRpBulat } from '@/components/pkp/bku/bku-helpers';
import { Button } from '@/components/ui/button';
import { X } from 'lucide-react';
import * as React from 'react';

interface BkuBulkBarProps {
    count: number;
    totalNominal?: number;
    totalLabel?: string;
    onCancel: () => void;
    cancelLabel?: string;
    children: React.ReactNode;
}

export function BkuBulkBar({ count, totalNominal, totalLabel, onCancel, cancelLabel = 'Batal', children }: BkuBulkBarProps) {
    if (count <= 0) return null;

    return (
        <div
            role="region"
            aria-label="Aksi massal data terpilih"
            className="bg-primary text-primary-foreground flex flex-wrap items-center justify-between gap-3 border-b px-4 py-2.5 text-sm"
        >
            <div className="flex flex-wrap items-center gap-3">
                <span className="font-semibold tabular-nums">{count} dipilih</span>
                {typeof totalNominal === 'number' && (
                    <span className="rounded-md bg-white/15 px-2.5 py-0.5 text-xs font-medium tabular-nums">
                        {totalLabel ?? `Total ${formatRpBulat(totalNominal)}`}
                    </span>
                )}
            </div>

            <div className="flex flex-wrap items-center gap-1.5">
                {children}
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    className="h-9 gap-1 text-white hover:bg-white/15 hover:text-white sm:h-8"
                    onClick={onCancel}
                >
                    <X className="h-3.5 w-3.5" aria-hidden="true" />
                    <span>{cancelLabel}</span>
                </Button>
            </div>
        </div>
    );
}
