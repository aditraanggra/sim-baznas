import * as React from 'react';

/**
 * Mengembalikan nilai yang ditunda pembaruannya selama `delay` ms (untuk pencarian lokal / client-side).
 */
export function useDebouncedValue<T>(value: T, delay = 200): T {
    const [debounced, setDebounced] = React.useState<T>(value);

    React.useEffect(() => {
        const timer = window.setTimeout(() => setDebounced(value), delay);
        return () => window.clearTimeout(timer);
    }, [value, delay]);

    return debounced;
}

export interface UseDebouncedSearchOptions {
    value: string;
    serverValue: string;
    onSearch: (query: string) => void;
    delay?: number;
    enabled?: boolean;
}

/**
 * Menjalankan pencarian server-side setelah jeda ketik `delay` ms tanpa memicu request pada mount awal.
 */
export function useDebouncedSearch({ value, serverValue, onSearch, delay = 350, enabled = true }: UseDebouncedSearchOptions) {
    const onSearchRef = React.useRef(onSearch);
    onSearchRef.current = onSearch;

    const lastTriggeredRef = React.useRef(serverValue);
    const timerRef = React.useRef<number | null>(null);

    const cancel = React.useCallback(() => {
        if (timerRef.current !== null) {
            window.clearTimeout(timerRef.current);
            timerRef.current = null;
        }
    }, []);

    const markSynced = React.useCallback(
        (syncedValue: string) => {
            cancel();
            lastTriggeredRef.current = syncedValue;
        },
        [cancel],
    );

    const triggerImmediate = React.useCallback(
        (overrideValue?: string) => {
            const target = overrideValue ?? value;
            cancel();
            lastTriggeredRef.current = target;
            onSearchRef.current(target);
        },
        [cancel, value],
    );

    React.useEffect(() => {
        if (!enabled) {
            cancel();
            return;
        }

        if (value === lastTriggeredRef.current) {
            return;
        }

        timerRef.current = window.setTimeout(() => {
            lastTriggeredRef.current = value;
            onSearchRef.current(value);
            timerRef.current = null;
        }, delay);

        return cancel;
    }, [value, delay, enabled, cancel]);

    return { triggerImmediate, cancel, markSynced };
}
