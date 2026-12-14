import { useCallback, useEffect, useState } from 'react';

/**
 * Whether an element's text is clipped by `truncate`.
 *
 * The sidebar's sub-menu labels truncate, and a clipped label tells the reader
 * nothing — so the row shows a tooltip, but only when there is something to
 * reveal (ARCHITECTURE.md §8.3). The element is re-measured whenever it
 * resizes, which is what makes the answer follow the sidebar's drag handle.
 */
export function useIsTruncated(): [
    (node: HTMLElement | null) => void,
    boolean,
] {
    const [element, setElement] = useState<HTMLElement | null>(null);
    const [truncated, setTruncated] = useState(false);

    const ref = useCallback((node: HTMLElement | null) => {
        setElement(node);
    }, []);

    useEffect(() => {
        if (!element) {
            return;
        }

        const measure = () => {
            setTruncated(element.scrollWidth > element.clientWidth);
        };

        measure();

        const observer = new ResizeObserver(measure);
        observer.observe(element);

        return () => {
            observer.disconnect();
        };
    }, [element]);

    return [ref, truncated];
}
