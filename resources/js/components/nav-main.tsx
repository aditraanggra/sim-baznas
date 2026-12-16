import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { cn } from '@/lib/utils';
import { type NavGroup } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import * as React from 'react';

const ROOT_BIDANG_URLS = new Set([
    '/dashboard',
    '/launcher',
    '/pengumpulan',
    '/distribusi',
    '/umum',
    '/pkp',
    '/pengaturan',
]);

const STORAGE_KEY_GRUP = 'sisfozis_sidebar_groups_v1';

function normalisasiPath(url: string): string {
    const tanpaQuery = url.split('?')[0].split('#')[0];
    if (tanpaQuery.length > 1 && tanpaQuery.endsWith('/')) {
        return tanpaQuery.slice(0, -1);
    }

    return tanpaQuery || '/';
}

function cocokkanMenu(currentPath: string, itemPath: string): boolean {
    if (ROOT_BIDANG_URLS.has(itemPath)) {
        return currentPath === itemPath;
    }

    return currentPath === itemPath || currentPath.startsWith(`${itemPath}/`);
}

function bacaStateGrup(): Record<string, boolean> {
    try {
        const mentah = window.localStorage.getItem(STORAGE_KEY_GRUP);
        if (!mentah) return {};
        const parsed = JSON.parse(mentah);
        return typeof parsed === 'object' && parsed !== null ? parsed : {};
    } catch {
        return {};
    }
}

export function NavMain({
    groups = [],
    showPengaturan = false,
    pengaturan,
    accentColor = 'var(--primary)',
    bidangKode = 'umum',
}: {
    groups?: NavGroup[];
    showPengaturan?: boolean;
    pengaturan?: NavGroup;
    accentColor?: string;
    bidangKode?: string;
}) {
    const page = usePage();
    const { state } = useSidebar();
    const currentPath = normalisasiPath(page.url);
    const all = showPengaturan && pengaturan ? [...groups, pengaturan] : groups;

    const [stateGrup, setStateGrup] = React.useState<Record<string, boolean>>(() => bacaStateGrup());

    const urlAktifTerpanjang =
        all
            .flatMap((g) => g.items.flatMap((item) => (item.children ? [item, ...item.children] : [item])))
            .map((item) => normalisasiPath(item.url))
            .filter((itemPath) => cocokkanMenu(currentPath, itemPath))
            .sort((a, b) => b.length - a.length)[0] ?? null;

    const ubahStatusGrup = (kunci: string, terbuka: boolean) => {
        setStateGrup((prev) => {
            const berikutnya = { ...prev, [kunci]: terbuka };
            try {
                window.localStorage.setItem(STORAGE_KEY_GRUP, JSON.stringify(berikutnya));
            } catch {
                // Abaikan bila localStorage tidak tersedia
            }
            return berikutnya;
        });
    };

    const modeIkonTerlipat = state === 'collapsed';

    return (
        <>
            {all.map((group) => {
                const kunciGrup = `${bidangKode}:${group.title}`;
                const grupMemuatItemAktif = group.items.some(
                    (item) =>
                        normalisasiPath(item.url) === urlAktifTerpanjang ||
                        (item.children?.some((sub) => normalisasiPath(sub.url) === urlAktifTerpanjang) ?? false),
                );
                const terbuka = modeIkonTerlipat || grupMemuatItemAktif || (stateGrup[kunciGrup] ?? true);

                return (
                    <Collapsible key={kunciGrup} open={terbuka} onOpenChange={(next) => ubahStatusGrup(kunciGrup, next)} asChild>
                        <SidebarGroup className="px-2 py-1">
                            <SidebarGroupLabel asChild className="text-muted-foreground text-[11px] font-semibold tracking-wider uppercase">
                                <CollapsibleTrigger
                                    type="button"
                                    className="hover:text-foreground flex w-full cursor-pointer items-center justify-between transition-colors"
                                >
                                    <span className="truncate">{group.title}</span>
                                    <ChevronDown
                                        className={cn('h-3.5 w-3.5 shrink-0 transition-transform duration-150', !terbuka && '-rotate-90')}
                                        aria-hidden="true"
                                    />
                                </CollapsibleTrigger>
                            </SidebarGroupLabel>

                            <CollapsibleContent>
                                <SidebarMenu>
                                    {group.items.map((item) => {
                                        const subItems = item.children ?? [];
                                        const punyaSub = subItems.length > 0;
                                        const childAktif = subItems.some((sub) => normalisasiPath(sub.url) === urlAktifTerpanjang);
                                        const aktif = normalisasiPath(item.url) === urlAktifTerpanjang;

                                        if (punyaSub) {
                                            if (modeIkonTerlipat) {
                                                const ikonAktif = aktif || childAktif;
                                                return (
                                                    <SidebarMenuItem key={item.url} className="relative">
                                                        {ikonAktif && (
                                                            <span
                                                                aria-hidden="true"
                                                                className="absolute top-1.5 bottom-1.5 left-0 z-10 w-[3px] rounded-r-full"
                                                                style={{ backgroundColor: accentColor }}
                                                            />
                                                        )}
                                                        <SidebarMenuButton
                                                            asChild
                                                            isActive={ikonAktif}
                                                            tooltip={item.title}
                                                            className={cn(
                                                                'h-10 rounded-md pl-3 text-sm font-medium',
                                                                ikonAktif
                                                                    ? 'bg-primary-soft text-primary-hover hover:bg-primary-soft hover:text-primary-hover font-semibold'
                                                                    : 'text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                                                            )}
                                                        >
                                                            <Link href={subItems[0].url} prefetch>
                                                                {item.icon && <item.icon />}
                                                                <span className="flex-1 truncate">{item.title}</span>
                                                            </Link>
                                                        </SidebarMenuButton>
                                                    </SidebarMenuItem>
                                                );
                                            }

                                            const kunciItem = `${bidangKode}:item:${item.url}`;
                                            const itemTerbuka = childAktif || aktif || (stateGrup[kunciItem] ?? false);

                                            return (
                                                <Collapsible
                                                    key={item.url}
                                                    open={itemTerbuka}
                                                    onOpenChange={(next) => ubahStatusGrup(kunciItem, next)}
                                                    asChild
                                                >
                                                    <SidebarMenuItem className="relative">
                                                        {childAktif && !itemTerbuka && (
                                                            <span
                                                                aria-hidden="true"
                                                                className="absolute top-1.5 bottom-1.5 left-0 z-10 w-[3px] rounded-r-full"
                                                                style={{ backgroundColor: accentColor }}
                                                            />
                                                        )}
                                                        <CollapsibleTrigger asChild>
                                                            <SidebarMenuButton
                                                                type="button"
                                                                tooltip={item.title}
                                                                aria-expanded={itemTerbuka}
                                                                className={cn(
                                                                    'h-10 cursor-pointer rounded-md pl-3 text-sm font-medium',
                                                                    childAktif
                                                                        ? 'text-primary-hover hover:bg-sidebar-accent font-semibold'
                                                                        : 'text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                                                                )}
                                                            >
                                                                {item.icon && <item.icon />}
                                                                <span className="flex-1 truncate">{item.title}</span>
                                                                <ChevronDown
                                                                    className={cn(
                                                                        'h-3.5 w-3.5 shrink-0 transition-transform duration-150',
                                                                        !itemTerbuka && '-rotate-90',
                                                                    )}
                                                                    aria-hidden="true"
                                                                />
                                                            </SidebarMenuButton>
                                                        </CollapsibleTrigger>

                                                        <CollapsibleContent>
                                                            <SidebarMenuSub>
                                                                {subItems.map((sub) => {
                                                                    const subAktif = normalisasiPath(sub.url) === urlAktifTerpanjang;
                                                                    return (
                                                                        <SidebarMenuSubItem key={sub.url} className="relative">
                                                                            {subAktif && (
                                                                                <span
                                                                                    aria-hidden="true"
                                                                                    className="absolute top-1.5 bottom-1.5 -left-2.5 z-10 w-[3px] rounded-r-full"
                                                                                    style={{ backgroundColor: accentColor }}
                                                                                />
                                                                            )}
                                                                            <SidebarMenuSubButton
                                                                                asChild
                                                                                isActive={subAktif}
                                                                                className="h-9 text-sm"
                                                                            >
                                                                                <Link href={sub.url} prefetch>
                                                                                    <span>{sub.title}</span>
                                                                                </Link>
                                                                            </SidebarMenuSubButton>
                                                                        </SidebarMenuSubItem>
                                                                    );
                                                                })}
                                                            </SidebarMenuSub>
                                                        </CollapsibleContent>
                                                    </SidebarMenuItem>
                                                </Collapsible>
                                            );
                                        }

                                        return (
                                            <SidebarMenuItem key={item.url} className="relative">
                                                {aktif && (
                                                    <span
                                                        aria-hidden="true"
                                                        className="absolute top-1.5 bottom-1.5 left-0 z-10 w-[3px] rounded-r-full"
                                                        style={{ backgroundColor: accentColor }}
                                                    />
                                                )}
                                                <SidebarMenuButton
                                                    asChild
                                                    isActive={aktif}
                                                    tooltip={item.title}
                                                    className={cn(
                                                        'h-10 rounded-md pl-3 text-sm font-medium',
                                                        aktif
                                                            ? 'bg-primary-soft text-primary-hover hover:bg-primary-soft hover:text-primary-hover font-semibold'
                                                            : 'text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                                                    )}
                                                >
                                                    <Link href={item.url} prefetch>
                                                        {item.icon && <item.icon />}
                                                        <span className="flex-1 truncate">{item.title}</span>
                                                        {item.badge !== undefined && item.badge !== 0 && item.badge !== '' && (
                                                            <span
                                                                className={cn(
                                                                    'rounded-full px-2 py-0.5 text-[11px] tabular-nums',
                                                                    item.badgeVariant === 'attention'
                                                                        ? 'bg-destructive text-destructive-foreground leading-none font-semibold'
                                                                        : 'bg-success-soft text-success font-medium',
                                                                )}
                                                            >
                                                                {item.badge}
                                                            </span>
                                                        )}
                                                    </Link>
                                                </SidebarMenuButton>
                                            </SidebarMenuItem>
                                        );
                                    })}
                                </SidebarMenu>
                            </CollapsibleContent>
                        </SidebarGroup>
                    </Collapsible>
                );
            })}
        </>
    );
}
