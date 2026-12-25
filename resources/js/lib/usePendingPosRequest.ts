import { onMounted, shallowRef, watch } from 'vue';

export function usePendingPosRequest<
    T extends { key: string; payload: object },
>(storageKey: string) {
    const pending = shallowRef<T>();

    onMounted(() => {
        try {
            const stored: unknown = JSON.parse(
                sessionStorage.getItem(storageKey) ?? 'null',
            );
            if (
                stored &&
                typeof stored === 'object' &&
                'key' in stored &&
                typeof stored.key === 'string' &&
                'payload' in stored &&
                stored.payload !== null &&
                typeof stored.payload === 'object'
            ) {
                pending.value = stored as T;
            }
        } catch {
            // The request can still be retried while this page stays open.
        }
    });

    watch(
        pending,
        (request) => {
            try {
                if (request) {
                    sessionStorage.setItem(storageKey, JSON.stringify(request));
                } else {
                    sessionStorage.removeItem(storageKey);
                }
            } catch {
                // The current request remains available in memory.
            }
        },
        { flush: 'sync' },
    );

    return pending;
}
