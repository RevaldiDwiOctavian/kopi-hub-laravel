import { router, usePage } from '@inertiajs/vue3';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { authorize } from '@/routes/screens';

export type LiveMode = 'live' | 'polling' | 'offline';
type PublicConnection = {
    key: string;
    host: string;
    port: number;
    secure: boolean;
};
export type ScreenChannel = { name: string; private?: boolean };

export function useLiveScreen(channels: () => ScreenChannel[], only: string[]) {
    const page = usePage<{ liveConnection: PublicConnection | null }>();
    const mode = ref<LiveMode>('polling');
    const lastSync = ref<number | null>(null);
    const active = computed(() => channels().length > 0);
    let echo: Echo<'reverb'> | undefined;
    let unsubscribe: (() => void) | undefined;
    let pollTimer: number | undefined;
    let refreshTimer: number | undefined;
    let cancelReload: (() => void) | undefined;
    let mounted = false;
    let loading = false;
    let pendingRefresh = false;
    let pendingFull = false;
    let socketLive = false;
    let previousOffline = false;
    let generation = 0;

    function refresh(full = false) {
        if (!mounted || !active.value || !navigator.onLine) return;
        pendingFull ||= full;
        pendingRefresh = true;

        if (loading || refreshTimer !== undefined) return;
        refreshTimer = window.setTimeout(() => {
            refreshTimer = undefined;
            if (!mounted || !active.value || !navigator.onLine) return;
            const fullSync = pendingFull;
            pendingRefresh = false;
            pendingFull = false;
            loading = true;
            router.reload({
                ...(fullSync ? {} : { only }),
                headers: { 'X-KopiHub-Refresh': '1' },
                onCancelToken: (token) => {
                    cancelReload = () => token.cancel();
                },
                onSuccess: () => {
                    lastSync.value = Date.now();
                },
                onFinish: () => {
                    cancelReload = undefined;
                    loading = false;
                    if (pendingRefresh) refresh();
                },
            });
        }, 50);
    }

    function updateMode() {
        if (!navigator.onLine) {
            previousOffline = true;
            mode.value = 'offline';
            return;
        }

        const restored =
            previousOffline || (mode.value !== 'live' && socketLive);
        previousOffline = false;
        mode.value = socketLive ? 'live' : 'polling';
        if (restored) refresh(true);
    }

    function disposeEcho() {
        generation++;
        unsubscribe?.();
        unsubscribe = undefined;
        echo?.disconnect();
        echo = undefined;
        socketLive = false;
    }

    function connect() {
        if (!mounted) return;
        disposeEcho();
        mode.value = navigator.onLine ? 'polling' : 'offline';
        const config = page.props.liveConnection;
        const targets = channels();
        if (!config || targets.length === 0) return;
        const currentGeneration = generation;
        const subscribed = new Set<string>();
        try {
            const instance = new Echo({
                broadcaster: 'reverb',
                Pusher,
                cluster: 'mt1',
                key: config.key,
                wsHost: config.host,
                wsPort: config.port,
                wssPort: config.port,
                forceTLS: config.secure,
                enabledTransports: ['ws', 'wss'],
                channelAuthorization: {
                    endpoint: authorize.url(),
                    transport: 'ajax',
                    headersProvider: () => {
                        const cookie = document.cookie
                            .split('; ')
                            .find((field) => field.startsWith('XSRF-TOKEN='));
                        return {
                            Accept: 'application/json',
                            'X-XSRF-TOKEN': cookie
                                ? decodeURIComponent(cookie.slice(11))
                                : '',
                        };
                    },
                },
            });
            echo = instance;
            unsubscribe = instance.connector.onConnectionChange((status) => {
                if (generation !== currentGeneration) return;
                if (status !== 'connected') {
                    subscribed.clear();
                    socketLive = false;
                    updateMode();
                }
            });
            for (const target of targets) {
                const channel = target.private
                    ? instance.private(target.name)
                    : instance.channel(target.name);
                channel.listen('.screen.changed', () => {
                    if (generation === currentGeneration) refresh();
                });
                channel.subscribed(() => {
                    if (generation !== currentGeneration) return;
                    subscribed.add(target.name);
                    socketLive = subscribed.size === targets.length;
                    updateMode();
                });
                channel.error(() => {
                    if (generation !== currentGeneration) return;
                    subscribed.delete(target.name);
                    socketLive = false;
                    updateMode();
                });
            }
        } catch {
            disposeEcho();
            updateMode();
        }
    }

    onMounted(() => {
        mounted = true;
        lastSync.value = Date.now();
        connect();
        updateMode();
        window.addEventListener('online', updateMode);
        window.addEventListener('offline', updateMode);
        pollTimer = window.setInterval(() => {
            if (!active.value || mode.value === 'offline' || document.hidden)
                return;
            if (
                mode.value === 'polling' ||
                Date.now() - (lastSync.value ?? 0) >= 20_000
            )
                refresh();
        }, 2_500);
    });

    watch(
        () => JSON.stringify([channels(), page.props.liveConnection]),
        connect,
    );

    onUnmounted(() => {
        mounted = false;
        disposeEcho();
        window.clearInterval(pollTimer);
        window.clearTimeout(refreshTimer);
        window.removeEventListener('online', updateMode);
        window.removeEventListener('offline', updateMode);
        cancelReload?.();
    });

    return { mode, lastSync, active };
}
