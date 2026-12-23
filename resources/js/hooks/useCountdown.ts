import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

/**
 * Seconds left until the server says the timer is over. The count starts from `secondsRemaining`
 * (server clock at page load) and ticks with the browser clock. At zero it asks Laravel again every
 * few seconds until the server reports the timer as finished; the browser never decides that itself.
 */
export function useCountdown(secondsRemaining: number, finished: boolean, only: string[]): number {
    const [remaining, setRemaining] = useState(secondsRemaining);
    const lastReload = useRef(0);

    useEffect(() => {
        if (finished) {
            setRemaining(0);
            return;
        }
        const target = Date.now() + secondsRemaining * 1000;
        const tick = () => {
            const left = Math.max(0, Math.ceil((target - Date.now()) / 1000));
            setRemaining(left);
            if (left === 0 && Date.now() - lastReload.current > 3000) {
                lastReload.current = Date.now();
                router.reload({ only });
            }
        };
        tick();
        const timer = window.setInterval(tick, 1000);
        return () => window.clearInterval(timer);
        // `only` is a constant list in practice.
    }, [secondsRemaining, finished]);

    return remaining;
}

/** 603 -> "10:03". */
export function formatCountdown(totalSeconds: number): string {
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;
    return `${minutes}:${String(seconds).padStart(2, '0')}`;
}
