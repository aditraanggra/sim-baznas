import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { CalendarDays, ChevronLeft, ChevronRight, X } from 'lucide-react';
import * as React from 'react';
import { createPortal } from 'react-dom';

const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const NAMA_BULAN_SINGKAT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const NAMA_HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const LEBAR_POPOVER = 288;
const TINGGI_POPOVER_BAWAAN = 344;
const MARGIN_LAYAR = 8;

function startOfDay(tanggal: Date): Date {
    return new Date(tanggal.getFullYear(), tanggal.getMonth(), tanggal.getDate());
}

function samaTanggal(a?: Date | null, b?: Date | null): boolean {
    if (!a || !b || Number.isNaN(a.getTime()) || Number.isNaN(b.getTime())) {
        return false;
    }
    return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
}

export function parseIsoDate(iso?: string | null): Date | null {
    if (!iso) {
        return null;
    }
    const cocok = iso.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!cocok) {
        return null;
    }
    const tahun = Number(cocok[1]);
    const bulan = Number(cocok[2]);
    const hari = Number(cocok[3]);
    if (bulan < 1 || bulan > 12 || hari < 1 || hari > 31) {
        return null;
    }
    const hasil = new Date(tahun, bulan - 1, hari);
    if (hasil.getFullYear() !== tahun || hasil.getMonth() !== bulan - 1 || hasil.getDate() !== hari) {
        return null;
    }
    return hasil;
}

export function formatIsoDate(date: Date | null | undefined): string {
    if (!date || Number.isNaN(date.getTime())) {
        return '';
    }
    const yyyy = date.getFullYear();
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

function isDateInRange(tgl: Date, minDate?: Date | null, maxDate?: Date | null): boolean {
    const waktu = startOfDay(tgl).getTime();
    if (minDate && !Number.isNaN(minDate.getTime()) && waktu < startOfDay(minDate).getTime()) {
        return false;
    }
    if (maxDate && !Number.isNaN(maxDate.getTime()) && waktu > startOfDay(maxDate).getTime()) {
        return false;
    }
    return true;
}

function isMonthInRange(tahun: number, bulan: number, minDate?: Date | null, maxDate?: Date | null): boolean {
    const awalBulan = new Date(tahun, bulan, 1).getTime();
    const akhirBulan = new Date(tahun, bulan + 1, 0).getTime();
    if (minDate && !Number.isNaN(minDate.getTime()) && akhirBulan < startOfDay(minDate).getTime()) {
        return false;
    }
    if (maxDate && !Number.isNaN(maxDate.getTime()) && awalBulan > startOfDay(maxDate).getTime()) {
        return false;
    }
    return true;
}

function isYearInRange(tahun: number, minDate?: Date | null, maxDate?: Date | null): boolean {
    const awalTahun = new Date(tahun, 0, 1).getTime();
    const akhirTahun = new Date(tahun, 11, 31).getTime();
    if (minDate && !Number.isNaN(minDate.getTime()) && akhirTahun < startOfDay(minDate).getTime()) {
        return false;
    }
    if (maxDate && !Number.isNaN(maxDate.getTime()) && awalTahun > startOfDay(maxDate).getTime()) {
        return false;
    }
    return true;
}

function formatTanggalId(tanggal: Date | null): string {
    if (!tanggal || Number.isNaN(tanggal.getTime())) {
        return '';
    }
    const dd = String(tanggal.getDate()).padStart(2, '0');
    const mm = String(tanggal.getMonth() + 1).padStart(2, '0');
    const yyyy = tanggal.getFullYear();
    return `${dd}/${mm}/${yyyy}`;
}

function parseTanggalId(teks: string): Date | null {
    const cocok = teks.trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if (!cocok) {
        return null;
    }
    const hari = Number(cocok[1]);
    const bulan = Number(cocok[2]);
    const tahun = Number(cocok[3]);
    if (bulan < 1 || bulan > 12 || hari < 1 || hari > 31) {
        return null;
    }
    const hasil = new Date(tahun, bulan - 1, hari);
    if (hasil.getFullYear() !== tahun || hasil.getMonth() !== bulan - 1 || hasil.getDate() !== hari) {
        return null;
    }
    return hasil;
}

function formatKetikanTanggal(raw: string, prev: string): string {
    const cocokIso = raw.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (cocokIso) {
        return `${cocokIso[3]}/${cocokIso[2]}/${cocokIso[1]}`;
    }

    const digits = raw.replace(/\D/g, '').slice(0, 8);
    const sedangHapus = raw.length < prev.length;

    if (sedangHapus) {
        if (digits.length <= 2) {
            return digits;
        }
        if (digits.length <= 4) {
            return `${digits.slice(0, 2)}/${digits.slice(2)}`;
        }
        return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
    }

    if (digits.length < 2) {
        return digits;
    }
    if (digits.length === 2) {
        return `${digits}/`;
    }
    if (digits.length < 4) {
        return `${digits.slice(0, 2)}/${digits.slice(2)}`;
    }
    if (digits.length === 4) {
        return `${digits.slice(0, 2)}/${digits.slice(2)}/`;
    }
    return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
}

export interface CalendarProps {
    selected?: Date | null;
    onSelect?: (date: Date) => void;
    minDate?: Date | null;
    maxDate?: Date | null;
    className?: string;
}

export function Calendar({ selected, onSelect, minDate, maxDate, className }: CalendarProps) {
    const hariIni = startOfDay(new Date());
    const selectedValid = selected && !Number.isNaN(selected.getTime()) ? startOfDay(selected) : null;
    const selectedTime = selectedValid ? selectedValid.getTime() : null;

    const [bulanAktif, setBulanAktif] = React.useState(() => {
        const acuan = selectedValid ?? hariIni;
        return new Date(acuan.getFullYear(), acuan.getMonth(), 1);
    });
    const [mode, setMode] = React.useState<'hari' | 'bulan' | 'tahun'>('hari');
    const [tahunAwalGrid, setTahunAwalGrid] = React.useState(() => Math.floor(bulanAktif.getFullYear() / 12) * 12);

    React.useEffect(() => {
        if (selectedTime !== null) {
            const tgl = new Date(selectedTime);
            setBulanAktif(new Date(tgl.getFullYear(), tgl.getMonth(), 1));
        }
    }, [selectedTime]);

    const tahun = bulanAktif.getFullYear();
    const bulan = bulanAktif.getMonth();
    const hariPertama = (new Date(tahun, bulan, 1).getDay() + 6) % 7;
    const jumlahHari = new Date(tahun, bulan + 1, 0).getDate();

    const selTanggal: (Date | null)[] = [
        ...Array.from({ length: hariPertama }, () => null),
        ...Array.from({ length: jumlahHari }, (_, idx) => new Date(tahun, bulan, idx + 1)),
    ];

    const navigasiMundur = () => {
        if (mode === 'hari') {
            setBulanAktif(new Date(tahun, bulan - 1, 1));
        } else if (mode === 'bulan') {
            setBulanAktif(new Date(tahun - 1, bulan, 1));
        } else {
            setTahunAwalGrid((prev) => prev - 12);
        }
    };

    const navigasiMaju = () => {
        if (mode === 'hari') {
            setBulanAktif(new Date(tahun, bulan + 1, 1));
        } else if (mode === 'bulan') {
            setBulanAktif(new Date(tahun + 1, bulan, 1));
        } else {
            setTahunAwalGrid((prev) => prev + 12);
        }
    };

    const klikJudul = () => {
        if (mode === 'hari') {
            setMode('bulan');
        } else if (mode === 'bulan') {
            setTahunAwalGrid(Math.floor(tahun / 12) * 12);
            setMode('tahun');
        } else {
            setMode('hari');
        }
    };

    const labelMundur = mode === 'hari' ? 'Bulan sebelumnya' : mode === 'bulan' ? 'Tahun sebelumnya' : 'Rentang tahun sebelumnya';
    const labelMaju = mode === 'hari' ? 'Bulan berikutnya' : mode === 'bulan' ? 'Tahun berikutnya' : 'Rentang tahun berikutnya';
    const labelJudul = mode === 'hari' ? `${NAMA_BULAN[bulan]} ${tahun}` : mode === 'bulan' ? String(tahun) : `${tahunAwalGrid} – ${tahunAwalGrid + 11}`;
    const hariIniTersedia = isDateInRange(hariIni, minDate, maxDate);

    return (
        <div className={cn('bg-card border-border w-72 rounded-xl border p-3 shadow-lg', className)}>
            <div className="mb-2 flex items-center justify-between">
                <button
                    type="button"
                    aria-label={labelMundur}
                    onClick={navigasiMundur}
                    className="text-foreground hover:bg-primary-soft hover:text-primary-hover focus-visible:ring-ring inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors focus-visible:ring-2 focus-visible:outline-hidden"
                >
                    <ChevronLeft className="h-4 w-4" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    onClick={klikJudul}
                    className="text-foreground hover:bg-primary-soft hover:text-primary-hover focus-visible:ring-ring rounded-md px-2 py-1 text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:outline-hidden"
                >
                    {labelJudul}
                </button>
                <button
                    type="button"
                    aria-label={labelMaju}
                    onClick={navigasiMaju}
                    className="text-foreground hover:bg-primary-soft hover:text-primary-hover focus-visible:ring-ring inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors focus-visible:ring-2 focus-visible:outline-hidden"
                >
                    <ChevronRight className="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            {mode === 'hari' && (
                <div className="grid grid-cols-7 gap-1 text-center">
                    {NAMA_HARI.map((h) => (
                        <div key={h} className="text-muted-foreground py-1 text-[11px] font-semibold">
                            {h}
                        </div>
                    ))}
                    {selTanggal.map((tgl, idx) => {
                        if (!tgl) {
                            return <div key={`kosong-${idx}`} />;
                        }
                        const terlarang = !isDateInRange(tgl, minDate, maxDate);
                        const terpilih = samaTanggal(tgl, selectedValid);
                        const adalahHariIni = samaTanggal(tgl, hariIni);

                        return (
                            <button
                                key={formatIsoDate(tgl)}
                                type="button"
                                disabled={terlarang}
                                aria-pressed={terpilih}
                                onClick={() => onSelect?.(tgl)}
                                className={cn(
                                    'focus-visible:ring-ring flex h-8 w-8 items-center justify-center rounded-md text-xs font-medium tabular-nums transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                    terlarang
                                        ? 'text-muted-foreground/40 cursor-not-allowed'
                                        : terpilih
                                          ? 'bg-primary text-primary-foreground hover:bg-primary'
                                          : adalahHariIni
                                            ? 'ring-primary/40 text-primary hover:bg-primary-soft hover:text-primary-hover font-semibold ring-1 ring-inset'
                                            : 'text-foreground hover:bg-primary-soft hover:text-primary-hover',
                                )}
                            >
                                {tgl.getDate()}
                            </button>
                        );
                    })}
                </div>
            )}

            {mode === 'bulan' && (
                <div className="grid grid-cols-3 gap-1.5 py-1">
                    {NAMA_BULAN_SINGKAT.map((nama, idx) => {
                        const terlarang = !isMonthInRange(tahun, idx, minDate, maxDate);
                        const terpilih = Boolean(selectedValid && selectedValid.getFullYear() === tahun && selectedValid.getMonth() === idx);
                        const bulanIni = hariIni.getFullYear() === tahun && hariIni.getMonth() === idx;

                        return (
                            <button
                                key={nama}
                                type="button"
                                disabled={terlarang}
                                onClick={() => {
                                    setBulanAktif(new Date(tahun, idx, 1));
                                    setMode('hari');
                                }}
                                className={cn(
                                    'focus-visible:ring-ring flex h-9 items-center justify-center rounded-md text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                    terlarang
                                        ? 'text-muted-foreground/40 cursor-not-allowed'
                                        : terpilih
                                          ? 'bg-primary text-primary-foreground hover:bg-primary'
                                          : bulanIni
                                            ? 'ring-primary/40 text-primary hover:bg-primary-soft hover:text-primary-hover font-semibold ring-1 ring-inset'
                                            : 'text-foreground hover:bg-primary-soft hover:text-primary-hover',
                                )}
                            >
                                {nama}
                            </button>
                        );
                    })}
                </div>
            )}

            {mode === 'tahun' && (
                <div className="grid grid-cols-3 gap-1.5 py-1">
                    {Array.from({ length: 12 }, (_, idx) => tahunAwalGrid + idx).map((th) => {
                        const terlarang = !isYearInRange(th, minDate, maxDate);
                        const terpilih = Boolean(selectedValid && selectedValid.getFullYear() === th);
                        const tahunIni = hariIni.getFullYear() === th;

                        return (
                            <button
                                key={th}
                                type="button"
                                disabled={terlarang}
                                onClick={() => {
                                    setBulanAktif(new Date(th, bulan, 1));
                                    setMode('bulan');
                                }}
                                className={cn(
                                    'focus-visible:ring-ring flex h-9 items-center justify-center rounded-md text-xs font-medium tabular-nums transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                    terlarang
                                        ? 'text-muted-foreground/40 cursor-not-allowed'
                                        : terpilih
                                          ? 'bg-primary text-primary-foreground hover:bg-primary'
                                          : tahunIni
                                            ? 'ring-primary/40 text-primary hover:bg-primary-soft hover:text-primary-hover font-semibold ring-1 ring-inset'
                                            : 'text-foreground hover:bg-primary-soft hover:text-primary-hover',
                                )}
                            >
                                {th}
                            </button>
                        );
                    })}
                </div>
            )}

            <div className="border-border mt-2.5 flex items-center justify-center border-t pt-2">
                <button
                    type="button"
                    disabled={!hariIniTersedia}
                    onClick={() => {
                        setBulanAktif(new Date(hariIni.getFullYear(), hariIni.getMonth(), 1));
                        setMode('hari');
                        onSelect?.(hariIni);
                    }}
                    className="text-primary hover:bg-primary-soft hover:text-primary-hover focus-visible:ring-ring disabled:text-muted-foreground/40 rounded-md px-3 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:hover:bg-transparent"
                >
                    Hari ini
                </button>
            </div>
        </div>
    );
}

export interface DatePickerIdProps {
    value?: Date | null;
    onChange: (date: Date | null) => void;
    minDate?: Date | null;
    maxDate?: Date | null;
    placeholder?: string;
    disabled?: boolean;
    required?: boolean;
    clearable?: boolean;
    id?: string;
    name?: string;
    'aria-label'?: string;
    'aria-invalid'?: boolean;
    className?: string;
    inputClassName?: string;
}

export function DatePickerId({
    value = null,
    onChange,
    minDate = null,
    maxDate = null,
    placeholder = 'dd/mm/yyyy',
    disabled = false,
    required = false,
    clearable,
    id,
    name,
    'aria-label': ariaLabel,
    'aria-invalid': ariaInvalid,
    className,
    inputClassName,
}: DatePickerIdProps) {
    const [teks, setTeks] = React.useState(formatTanggalId(value));
    const [terbuka, setTerbuka] = React.useState(false);
    const [posisi, setPosisi] = React.useState<{ top: number; left: number; host: HTMLElement | null } | null>(null);
    const wadahRef = React.useRef<HTMLDivElement>(null);
    const popoverRef = React.useRef<HTMLDivElement>(null);

    const bolehHapus = clearable ?? !required;
    const tampilHapus = !disabled && bolehHapus && Boolean(value || teks.trim());

    React.useEffect(() => {
        setTeks(formatTanggalId(value));
    }, [value]);

    React.useLayoutEffect(() => {
        if (!terbuka) {
            setPosisi(null);
            return;
        }

        const updatePosisi = () => {
            const wadah = wadahRef.current;
            if (!wadah) {
                return;
            }
            const rect = wadah.getBoundingClientRect();
            const dialogHost = wadah.closest('[role="dialog"]') as HTMLElement | null;
            const tinggi = popoverRef.current?.offsetHeight || TINGGI_POPOVER_BAWAAN;

            let top = rect.bottom + 6;
            if (top + tinggi > window.innerHeight - MARGIN_LAYAR && rect.top - 6 - tinggi >= MARGIN_LAYAR) {
                top = rect.top - 6 - tinggi;
            } else if (top + tinggi > window.innerHeight - MARGIN_LAYAR) {
                top = Math.max(MARGIN_LAYAR, window.innerHeight - tinggi - MARGIN_LAYAR);
            }

            let left = rect.left;
            if (left + LEBAR_POPOVER > window.innerWidth - MARGIN_LAYAR) {
                left = rect.right - LEBAR_POPOVER;
            }
            left = Math.max(MARGIN_LAYAR, Math.min(left, Math.max(MARGIN_LAYAR, window.innerWidth - LEBAR_POPOVER - MARGIN_LAYAR)));

            if (dialogHost) {
                const cs = window.getComputedStyle(dialogHost);
                const punyaContainingBlock =
                    cs.transform !== 'none' ||
                    cs.filter !== 'none' ||
                    cs.backdropFilter !== 'none' ||
                    cs.perspective !== 'none' ||
                    cs.contain.includes('layout') ||
                    cs.contain.includes('paint');
                if (punyaContainingBlock) {
                    const dialogRect = dialogHost.getBoundingClientRect();
                    left -= dialogRect.left + (parseFloat(cs.borderLeftWidth) || 0);
                    top -= dialogRect.top + (parseFloat(cs.borderTopWidth) || 0);
                }
            }

            setPosisi({ top, left, host: dialogHost });
        };

        updatePosisi();
        window.addEventListener('resize', updatePosisi);
        window.addEventListener('scroll', updatePosisi, true);

        const dialogHost = wadahRef.current?.closest('[role="dialog"]') as HTMLElement | null;
        dialogHost?.addEventListener('animationend', updatePosisi);

        const observer = typeof ResizeObserver !== 'undefined' && popoverRef.current ? new ResizeObserver(updatePosisi) : null;
        if (observer && popoverRef.current) {
            observer.observe(popoverRef.current);
        }

        return () => {
            window.removeEventListener('resize', updatePosisi);
            window.removeEventListener('scroll', updatePosisi, true);
            dialogHost?.removeEventListener('animationend', updatePosisi);
            observer?.disconnect();
        };
    }, [terbuka]);

    React.useEffect(() => {
        if (!terbuka) {
            return;
        }
        const klikDiLuar = (e: MouseEvent) => {
            const target = e.target as Node;
            if (!wadahRef.current?.contains(target) && !popoverRef.current?.contains(target)) {
                setTerbuka(false);
            }
        };
        const tekanEscape = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                setTerbuka(false);
            }
        };
        document.addEventListener('mousedown', klikDiLuar);
        document.addEventListener('keydown', tekanEscape);
        return () => {
            document.removeEventListener('mousedown', klikDiLuar);
            document.removeEventListener('keydown', tekanEscape);
        };
    }, [terbuka]);

    const tanganiKetik = (e: React.ChangeEvent<HTMLInputElement>) => {
        const nilai = formatKetikanTanggal(e.target.value, teks);
        setTeks(nilai);
        if (nilai.trim() === '') {
            if (bolehHapus) {
                onChange(null);
            }
            return;
        }
        const parsed = parseTanggalId(nilai);
        if (parsed && isDateInRange(parsed, minDate, maxDate)) {
            onChange(parsed);
        }
    };

    const tanganiBlur = (e: React.FocusEvent<HTMLInputElement>) => {
        const tujuan = e.relatedTarget as Node | null;
        if (tujuan && popoverRef.current?.contains(tujuan)) {
            return;
        }

        if (tujuan && !wadahRef.current?.contains(tujuan)) {
            setTerbuka(false);
        } else if (!tujuan) {
            // Jangan tutup di sini bila mousedown ada di popover (sudah dicegah via preventDefault); klik luar ditangani listener mousedown
        }

        if (teks.trim() === '') {
            if (!bolehHapus && value) {
                setTeks(formatTanggalId(value));
            }
            return;
        }

        const parsed = parseTanggalId(teks);
        if (parsed && isDateInRange(parsed, minDate, maxDate)) {
            setTeks(formatTanggalId(parsed));
            if (!samaTanggal(parsed, value)) {
                onChange(parsed);
            }
        } else {
            setTeks(formatTanggalId(value));
        }
    };

    const portalTarget = typeof document !== 'undefined' ? (posisi?.host ?? (wadahRef.current?.closest('[role="dialog"]') as HTMLElement | null) ?? document.body) : null;

    return (
        <div ref={wadahRef} className={cn('relative w-full', className)}>
            <div className="relative flex items-center">
                <Input
                    id={id}
                    name={name}
                    type="text"
                    inputMode="numeric"
                    value={teks}
                    onChange={tanganiKetik}
                    onFocus={() => {
                        if (!disabled) {
                            setTerbuka(true);
                        }
                    }}
                    onClick={() => {
                        if (!disabled) {
                            setTerbuka(true);
                        }
                    }}
                    onBlur={tanganiBlur}
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') {
                            setTerbuka(false);
                        }
                    }}
                    placeholder={placeholder}
                    disabled={disabled}
                    required={required}
                    aria-label={ariaLabel}
                    aria-invalid={ariaInvalid}
                    className={cn('h-9 tabular-nums', tampilHapus ? 'pr-14' : 'pr-9', inputClassName)}
                />
                {tampilHapus && (
                    <button
                        type="button"
                        aria-label="Hapus tanggal"
                        onMouseDown={(e) => e.preventDefault()}
                        onClick={() => {
                            setTeks('');
                            onChange(null);
                        }}
                        className="text-muted-foreground hover:text-foreground focus-visible:ring-ring absolute right-8 rounded-md p-1 focus-visible:ring-2 focus-visible:outline-hidden"
                    >
                        <X className="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                )}
                <button
                    type="button"
                    disabled={disabled}
                    aria-label="Pilih tanggal dari kalender"
                    aria-expanded={terbuka}
                    onMouseDown={(e) => e.preventDefault()}
                    onClick={() => setTerbuka((prev) => !prev)}
                    className="text-muted-foreground hover:text-foreground focus-visible:ring-ring absolute right-2 rounded-md p-1 focus-visible:ring-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <CalendarDays className="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            {terbuka &&
                portalTarget &&
                createPortal(
                    <div
                        ref={popoverRef}
                        onMouseDown={(e) => e.preventDefault()}
                        style={{
                            top: posisi?.top ?? -9999,
                            left: posisi?.left ?? -9999,
                            visibility: posisi ? 'visible' : 'hidden',
                        }}
                        className="pointer-events-auto fixed z-[60]"
                    >
                        <Calendar
                            selected={value}
                            minDate={minDate}
                            maxDate={maxDate}
                            onSelect={(tgl) => {
                                onChange(tgl);
                                setTeks(formatTanggalId(tgl));
                                setTerbuka(false);
                            }}
                        />
                    </div>,
                    portalTarget,
                )}
        </div>
    );
}

export interface DatePickerProps {
    value: string;
    onChange: (iso: string) => void;
    min?: string;
    max?: string;
    placeholder?: string;
    disabled?: boolean;
    required?: boolean;
    clearable?: boolean;
    id?: string;
    name?: string;
    'aria-label'?: string;
    'aria-invalid'?: boolean;
    className?: string;
    inputClassName?: string;
}

export function DatePicker({ value, onChange, min, max, ...props }: DatePickerProps) {
    const tanggalTerpilih = React.useMemo(() => parseIsoDate(value), [value]);
    const batasMin = React.useMemo(() => parseIsoDate(min), [min]);
    const batasMax = React.useMemo(() => parseIsoDate(max), [max]);

    return (
        <DatePickerId
            value={tanggalTerpilih}
            minDate={batasMin}
            maxDate={batasMax}
            onChange={(tgl) => onChange(formatIsoDate(tgl))}
            {...props}
        />
    );
}
