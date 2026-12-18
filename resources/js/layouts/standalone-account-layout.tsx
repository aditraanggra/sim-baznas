import { NotifikasiPopover } from '@/components/notifikasi-popover';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Toaster, toast } from '@/components/ui/sonner';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, ChevronDown, LayoutGrid, Settings } from 'lucide-react';
import * as React from 'react';

interface FlashProps {
    sukses?: string | null;
    peringatan?: string | null;
    error?: string | null;
}

interface StandaloneAccountLayoutProps {
    children: React.ReactNode;
    judulBagian?: string;
    tampilkanPengaturan?: boolean;
}

export default function StandaloneAccountLayout({
    children,
    judulBagian = 'Profil Saya',
    tampilkanPengaturan = true,
}: StandaloneAccountLayoutProps) {
    const { auth, flash } = usePage<SharedData & { flash?: FlashProps }>().props;
    const user = auth.user;
    const getInitials = useInitials();
    const terakhirRef = React.useRef<{ sukses?: string | null; peringatan?: string | null; error?: string | null }>({});

    React.useEffect(() => {
        if (flash?.sukses && flash.sukses !== terakhirRef.current.sukses) {
            toast.success(flash.sukses);
            terakhirRef.current.sukses = flash.sukses;
        } else if (!flash?.sukses) {
            terakhirRef.current.sukses = null;
        }

        if (flash?.peringatan && flash.peringatan !== terakhirRef.current.peringatan) {
            toast.warning(flash.peringatan);
            terakhirRef.current.peringatan = flash.peringatan;
        } else if (!flash?.peringatan) {
            terakhirRef.current.peringatan = null;
        }

        if (flash?.error && flash.error !== terakhirRef.current.error) {
            toast.error(flash.error);
            terakhirRef.current.error = flash.error;
        } else if (!flash?.error) {
            terakhirRef.current.error = null;
        }
    }, [flash?.sukses, flash?.peringatan, flash?.error]);

    return (
        <div className="bg-background text-foreground flex min-h-svh flex-col">
            <header className="bg-card border-border sticky top-0 z-30 border-b">
                <div className="mx-auto flex h-14 w-full max-w-6xl items-center justify-between gap-2 px-4 sm:px-6">
                    <div className="flex min-w-0 items-center gap-2 sm:gap-3">
                        <Link
                            href="/dashboard"
                            aria-label="Kembali ke Beranda Modul"
                            title="Kembali ke Beranda Modul"
                            className="border-border bg-surface-subtle text-muted-foreground hover:text-foreground focus-visible:ring-ring inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md border transition-colors focus-visible:ring-2 focus-visible:outline-hidden sm:h-9 sm:w-auto sm:gap-1.5 sm:px-2.5"
                        >
                            <ArrowLeft className="h-4 w-4 sm:hidden" aria-hidden="true" />
                            <LayoutGrid className="hidden h-4 w-4 sm:block" aria-hidden="true" />
                            <span className="hidden text-xs font-medium sm:inline">Beranda Modul</span>
                        </Link>

                        <Link href="/dashboard" className="hidden min-w-0 items-center gap-2 md:flex">
                            <img
                                src="/images/logo-baznas.png"
                                alt="Logo BAZNAS"
                                width={28}
                                height={28}
                                className="h-7 w-7 shrink-0 object-contain"
                            />
                            <span className="font-display text-foreground text-sm font-semibold">SISFOZIS</span>
                        </Link>

                        <div className="bg-surface-subtle border-border inline-flex min-w-0 items-center rounded-md border px-2.5 py-1 text-xs font-medium">
                            <span className="text-foreground truncate">{judulBagian}</span>
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-2">
                        {tampilkanPengaturan && (
                            <Button asChild variant="outline" size="sm" className="border-border-strong hidden h-9 gap-1.5 sm:inline-flex">
                                <Link href="/settings/password">
                                    <Settings className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Pengaturan Akun</span>
                                </Link>
                            </Button>
                        )}

                        <NotifikasiPopover />

                        {user && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="border-border-strong h-11 gap-2 rounded-lg px-2.5 text-left sm:h-9"
                                    >
                                        <Avatar className="h-6 w-6 shrink-0 overflow-hidden rounded-full">
                                            <AvatarImage src={user.avatar ?? undefined} alt={user.name} className="object-cover" />
                                            <AvatarFallback className="bg-primary-soft text-primary-hover rounded-full text-[11px] font-semibold">
                                                {getInitials(user.name)}
                                            </AvatarFallback>
                                        </Avatar>
                                        <span className="text-foreground hidden max-w-[140px] truncate text-xs font-medium sm:inline">
                                            {user.name}
                                        </span>
                                        <ChevronDown className="text-muted-foreground h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" className="w-60">
                                    <UserMenuContent user={user} />
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </div>
                </div>
            </header>

            <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">{children}</main>

            <Toaster />
        </div>
    );
}
