import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import * as React from 'react';

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

interface BkuPaginationProps {
    meta: PaginationMeta;
    perPageOptions?: number[];
    onPageChange: (page: number) => void;
    onPerPageChange: (perPage: number) => void;
}

export function BkuPagination({ meta, perPageOptions = [10, 20, 50, 100], onPageChange, onPerPageChange }: BkuPaginationProps) {
    const pages = React.useMemo(() => {
        const out: (number | 'dots')[] = [];
        const { current_page: cur, last_page: max } = meta;
        if (max <= 7) {
            for (let p = 1; p <= max; p++) out.push(p);
            return out;
        }
        out.push(1);
        if (cur > 3) out.push('dots');
        for (let p = Math.max(2, cur - 1); p <= Math.min(max - 1, cur + 1); p++) {
            out.push(p);
        }
        if (cur < max - 2) out.push('dots');
        out.push(max);
        return out;
    }, [meta]);

    return (
        <div className="border-border flex flex-col items-start justify-between gap-3 border-t px-4 py-3 text-xs sm:flex-row sm:items-center">
            <p className="text-muted-foreground tabular-nums">
                Menampilkan <span className="text-foreground font-semibold">{meta.from}</span> sampai{' '}
                <span className="text-foreground font-semibold">{meta.to}</span> dari{' '}
                <span className="text-foreground font-semibold">{new Intl.NumberFormat('id-ID').format(meta.total)}</span> data
            </p>

            <div className="flex flex-wrap items-center gap-2">
                <div className="flex items-center gap-1">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="h-9 min-w-9 px-2.5 sm:h-8"
                        disabled={meta.current_page <= 1}
                        onClick={() => onPageChange(meta.current_page - 1)}
                        aria-label="Halaman sebelumnya"
                    >
                        <ChevronLeft className="h-4 w-4" aria-hidden="true" />
                        <span className="hidden sm:inline">Sebelumnya</span>
                    </Button>

                    {pages.map((p, idx) =>
                        p === 'dots' ? (
                            <span key={`dots-${idx}`} className="text-muted-foreground px-1.5">
                                ...
                            </span>
                        ) : (
                            <Button
                                key={p}
                                type="button"
                                variant={p === meta.current_page ? 'default' : 'outline'}
                                size="sm"
                                className="h-9 min-w-9 px-2.5 tabular-nums sm:h-8"
                                onClick={() => onPageChange(p)}
                                aria-current={p === meta.current_page ? 'page' : undefined}
                            >
                                {p}
                            </Button>
                        ),
                    )}

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="h-9 min-w-9 px-2.5 sm:h-8"
                        disabled={meta.current_page >= meta.last_page}
                        onClick={() => onPageChange(meta.current_page + 1)}
                        aria-label="Halaman berikutnya"
                    >
                        <span className="hidden sm:inline">Berikutnya</span>
                        <ChevronRight className="h-4 w-4" aria-hidden="true" />
                    </Button>
                </div>

                <div className="flex items-center gap-1.5">
                    <span className="text-muted-foreground">Baris/hal:</span>
                    <Select value={String(meta.per_page)} onValueChange={(v) => onPerPageChange(Number(v))}>
                        <SelectTrigger className="h-9 w-[74px] text-xs sm:h-8" aria-label="Jumlah baris per halaman">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {perPageOptions.map((n) => (
                                <SelectItem key={n} value={String(n)}>
                                    {n}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            </div>
        </div>
    );
}
