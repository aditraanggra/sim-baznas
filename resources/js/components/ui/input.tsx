import * as React from 'react';

import { cn } from '@/lib/utils';

const DATE_LIKE_TYPES = new Set(['date', 'time', 'datetime-local', 'month', 'week']);

const Input = React.forwardRef<HTMLInputElement, React.ComponentProps<'input'>>(({ className, type, ...props }, ref) => {
    const isDateLike = type !== undefined && DATE_LIKE_TYPES.has(type);

    return (
        <input
            type={type}
            className={cn(
                isDateLike ? 'block' : 'flex',
                'h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
                isDateLike && '[&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-60 hover:[&::-webkit-calendar-picker-indicator]:opacity-100',
                className,
            )}
            ref={ref}
            {...props}
        />
    );
});

Input.displayName = 'Input';

export { Input };
