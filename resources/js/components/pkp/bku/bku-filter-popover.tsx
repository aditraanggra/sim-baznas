import { Button } from '@/components/ui/button';
import { Filter, RotateCcw, X } from 'lucide-react';
import * as React from 'react';

interface BkuFilterPopoverProps {
    activeCount: number;
    onApply: () => void;
    onReset: () => void;
    title?: string;
    children: React.ReactNode;
}

export function BkuFilterPopover({ activeCount, onApply, onReset, title = 'Filter Data', children }: BkuFilterPopoverProps) {
    const [open, setOpen] = React.useState(false);
    const panelId = React.useId();
    const wrapRef = React.useRef<HTMLDivElement>(null);

    React.useEffect(() => {
        if (!open) return;
        const handleOutside = (e: MouseEvent) => {
            const target = e.target as HTMLElement | null;
            if (!target) return;
            // Jangan tutup bila mengklik portal Select Radix
            if (target.closest('[data-radix-popper-content-wrapper]') || target.closest('[role="listbox"]')) {
                return;
            }
            if (wrapRef.current && !wrapRef.current.contains(target)) {
                setOpen(false);
            }
        };
        const handleEsc = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setOpen(false);
        };
        document.addEventListener('mousedown', handleOutside);
        document.addEventListener('keydown', handleEsc);
        return () => {
            document.removeEventListener('mousedown', handleOutside);
            document.removeEventListener('keydown', handleEsc);
        };
    }, [open]);

    return (
        <div ref={wrapRef} className="relative">
            <Button
                type="button"
                variant={activeCount > 0 ? 'secondary' : 'outline'}
                className="h-10 gap-1.5 sm:h-9"
                aria-expanded={open}
                aria-controls={panelId}
                onClick={() => setOpen((v) => !v)}
            >
                <Filter className="h-4 w-4" aria-hidden="true" />
                <span>Filter</span>
                {activeCount > 0 && (
                    <span className="bg-primary text-primary-foreground inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold tabular-nums">
                        {activeCount}
                    </span>
                )}
            </Button>

            {open && (
                <div
                    id={panelId}
                    role="dialog"
                    aria-label={title}
                    className="bg-popover border-border absolute right-0 z-30 mt-2 w-[min(92vw,340px)] rounded-2xl border p-4 shadow-lg"
                >
                    <div className="mb-3 flex items-center justify-between">
                        <h3 className="text-foreground text-sm font-semibold">{title}</h3>
                        <button
                            type="button"
                            aria-label="Tutup panel filter"
                            onClick={() => setOpen(false)}
                            className="text-muted-foreground hover:bg-surface-subtle hover:text-foreground inline-flex h-7 w-7 items-center justify-center rounded-md"
                        >
                            <X className="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>

                    <div className="space-y-3">{children}</div>

                    <div className="border-border mt-4 flex items-center justify-between gap-2 border-t pt-3">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="h-9 gap-1.5 sm:h-8"
                            onClick={() => {
                                onReset();
                                setOpen(false);
                            }}
                        >
                            <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Reset</span>
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            className="h-9 sm:h-8"
                            onClick={() => {
                                onApply();
                                setOpen(false);
                            }}
                        >
                            Terapkan
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
