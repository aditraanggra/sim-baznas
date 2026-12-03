import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { Search, X } from 'lucide-react';
import * as React from 'react';

export interface InputCariProps extends Omit<React.ComponentProps<typeof Input>, 'value' | 'onChange'> {
    value: string;
    onChange: (value: string) => void;
    onClear?: () => void;
    containerClassName?: string;
}

export function InputCari({ value, onChange, onClear, className, containerClassName, ...props }: InputCariProps) {
    return (
        <div className={cn('relative', containerClassName)}>
            <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2" aria-hidden="true" />
            <Input
                value={value}
                onChange={(e) => onChange(e.target.value)}
                className={cn('h-9 pl-9', value.length > 0 && 'pr-8', className)}
                {...props}
            />
            {value.length > 0 && (
                <button
                    type="button"
                    aria-label="Hapus pencarian"
                    onClick={() => {
                        onChange('');
                        onClear?.();
                    }}
                    className="text-muted-foreground hover:text-foreground focus-visible:ring-ring absolute top-1/2 right-2 inline-flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-sm transition-colors focus-visible:ring-2 focus-visible:outline-hidden"
                >
                    <X className="h-3.5 w-3.5" aria-hidden="true" />
                </button>
            )}
        </div>
    );
}
