import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { type SharedData } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';

export function NotifikasiPopover() {
    const { notifikasi } = usePage<SharedData>().props;
    const daftarNotifikasi = notifikasi?.daftar ?? [];
    const belumDibaca = notifikasi?.belum_dibaca ?? 0;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label="Notifikasi"
                    className="border-border-strong relative h-11 w-11 sm:h-9 sm:w-9"
                >
                    <Bell className="h-4 w-4" aria-hidden="true" />
                    {belumDibaca > 0 && (
                        <span className="bg-brand absolute -top-1 -right-1 inline-flex min-w-[18px] items-center justify-center rounded-full px-1 text-[10px] leading-[18px] font-semibold text-white tabular-nums">
                            {belumDibaca > 99 ? '99+' : belumDibaca}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <div className="flex items-center justify-between px-2 py-1.5">
                    <DropdownMenuLabel className="p-0">Notifikasi</DropdownMenuLabel>
                    {belumDibaca > 0 && (
                        <button
                            type="button"
                            onClick={() => router.post(route('notifikasi.baca-semua'), {}, { preserveScroll: true })}
                            className="text-primary inline-flex items-center gap-1 text-xs font-medium hover:underline"
                        >
                            <CheckCheck className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Tandai semua dibaca</span>
                        </button>
                    )}
                </div>
                <DropdownMenuSeparator />

                {daftarNotifikasi.length === 0 ? (
                    <div className="text-muted-foreground px-3 py-5 text-center text-xs">Belum ada notifikasi baru.</div>
                ) : (
                    <div className="max-h-80 divide-y overflow-y-auto">
                        {daftarNotifikasi.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => router.post(route('notifikasi.baca', item.id), {}, { preserveScroll: true })}
                                className="hover:bg-surface-subtle flex w-full items-start gap-2.5 px-3 py-2.5 text-left transition-colors"
                            >
                                <span
                                    aria-hidden="true"
                                    className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${item.dibaca ? 'bg-border-strong' : 'bg-brand'}`}
                                />
                                <div className="min-w-0 flex-1 space-y-0.5">
                                    <p className={`text-xs ${item.dibaca ? 'text-muted-foreground font-normal' : 'text-foreground font-semibold'}`}>
                                        {item.judul}
                                    </p>
                                    <p className="text-muted-foreground line-clamp-2 text-xs">{item.pesan}</p>
                                    {item.waktu && <p className="text-muted-foreground text-[11px]">{item.waktu}</p>}
                                </div>
                            </button>
                        ))}
                    </div>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
