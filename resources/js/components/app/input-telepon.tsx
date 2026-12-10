import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import * as React from 'react';

export interface InputTeleponProps {
    id?: string;
    label?: string;
    value: string;
    onChange: (telepon: string) => void;
    onBlur?: () => void;
    required?: boolean;
    disabled?: boolean;
    placeholder?: string;
    error?: string;
    helperText?: string;
    className?: string;
}

export function InputTelepon({
    id,
    label,
    value,
    onChange,
    onBlur,
    required = false,
    disabled = false,
    placeholder = '08...',
    error,
    helperText,
    className,
}: InputTeleponProps) {
    const generatedId = React.useId();
    const inputId = id ?? generatedId;
    const digitSaatIni = value.replace(/\D+/g, '');

    const tanganiKetik = (e: React.ChangeEvent<HTMLInputElement>) => {
        const bersih = e.target.value.replace(/\D+/g, '');
        onChange(bersih);
    };

    return (
        <div className={cn('space-y-1.5', className)}>
            {label && (
                <Label htmlFor={inputId} className="text-foreground text-sm font-medium">
                    {label}
                    {required && <span className="text-muted-foreground ml-1 font-normal">(wajib)</span>}
                </Label>
            )}

            <Input
                id={inputId}
                type="text"
                inputMode="numeric"
                pattern="[0-9]*"
                maxLength={20}
                value={digitSaatIni}
                onChange={tanganiKetik}
                onBlur={onBlur}
                placeholder={placeholder}
                required={required}
                disabled={disabled}
                aria-invalid={Boolean(error)}
                className={cn('h-9 tabular-nums', error && 'border-destructive focus-visible:ring-destructive/30')}
            />

            {error ? (
                <p role="alert" className="text-destructive text-xs font-medium">
                    {error}
                </p>
            ) : (
                helperText && <p className="text-muted-foreground text-xs">{helperText}</p>
            )}
        </div>
    );
}
