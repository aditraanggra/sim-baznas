import { formatAngka, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';

export type NominalRupiahVarian = 'kpi' | 'subkartu' | 'inline';

export interface NominalRupiahProps {
    nilai: number | null | undefined;
    varian?: NominalRupiahVarian;
    className?: string;
}

function kelasSkalaUntuk(varian: NominalRupiahVarian, panjangAngka: number): { angka: string; prefix: string } {
    if (varian === 'inline') {
        return { angka: '', prefix: 'text-[0.85em]' };
    }

    if (varian === 'subkartu') {
        if (panjangAngka <= 11) {
            return { angka: 'text-base leading-6', prefix: 'text-xs' };
        }
        if (panjangAngka <= 14) {
            return { angka: 'text-[15px] leading-6', prefix: 'text-[11px]' };
        }
        return { angka: 'text-sm leading-5', prefix: 'text-[11px]' };
    }

    if (panjangAngka <= 10) {
        return { angka: 'text-2xl leading-8', prefix: 'text-sm' };
    }
    if (panjangAngka <= 13) {
        return { angka: 'text-xl leading-7', prefix: 'text-xs' };
    }
    if (panjangAngka <= 15) {
        return { angka: 'text-[18px] leading-7', prefix: 'text-xs' };
    }
    return { angka: 'text-base leading-6', prefix: 'text-xs' };
}

export function NominalRupiah({ nilai, varian = 'kpi', className }: NominalRupiahProps) {
    if (nilai === null || nilai === undefined) {
        return <span className={cn('font-semibold tabular-nums', className)}>-</span>;
    }

    const negatif = nilai < 0;
    const angka = formatAngka(Math.abs(nilai));
    const { angka: ukuranAngka, prefix: ukuranPrefix } = kelasSkalaUntuk(varian, angka.length);

    return (
        <span
            className={cn(
                'inline-flex max-w-full items-baseline gap-1 font-semibold tracking-[-0.01em] whitespace-nowrap tabular-nums',
                ukuranAngka,
                className,
            )}
            title={formatRupiah(nilai)}
        >
            <span className={cn('font-medium opacity-70 select-none', ukuranPrefix)}>{negatif ? '-Rp' : 'Rp'}</span>
            <span>{angka}</span>
        </span>
    );
}
