import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Ref } from 'vue';
import type { EventCard, EventFilters } from '@/types/events';

/**
 * Shared infinite-scroll fetch logic for the events.data endpoint, used by
 * both visual layouts so filtering/pagination behavior stays identical
 * while the presentation differs.
 */
export function useEventsFeed(filters: Ref<EventFilters>) {
    const rows = ref<EventCard[]>([]);
    const cursor = ref<string | null>(null);
    const total = ref<number | null>(null);
    const loading = ref(false);
    const hasLoadedOnce = ref(false);
    const hasMore = ref(true);

    const sentinel = ref<HTMLElement | null>(null);
    let observer: IntersectionObserver | null = null;
    let totalRequestId = 0;

    function filterParams(): URLSearchParams {
        const params = new URLSearchParams();

        if (filters.value.status) {
            params.set('status', filters.value.status);
        }

        if (filters.value.from) {
            params.set('from', filters.value.from);
        }

        if (filters.value.to) {
            params.set('to', filters.value.to);
        }

        if (filters.value.location) {
            params.set('location', filters.value.location);
        }

        return params;
    }

    /**
     * Fetched separately from loadMore() and never awaited by it — the
     * "N events match your filters" total is a COUNT(*) that's slow on the
     * first request for a given filter combination (the rest are cached
     * server-side), and rows should never wait on it to render.
     */
    async function fetchTotal() {
        const requestId = ++totalRequestId;
        const response = await fetch(
            `/events/count?${filterParams().toString()}`,
            {
                headers: { Accept: 'application/json' },
            },
        );
        const payload = await response.json();

        if (requestId === totalRequestId) {
            total.value = payload.total;
        }
    }

    async function loadMore() {
        if (loading.value || (hasLoadedOnce.value && !hasMore.value)) {
            return;
        }

        loading.value = true;

        const params = filterParams();

        if (cursor.value) {
            params.set('cursor', cursor.value);
        }

        try {
            const response = await fetch(`/events/data?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            rows.value.push(...payload.data);
            cursor.value = payload.next_cursor;
            hasMore.value = payload.has_more;
            hasLoadedOnce.value = true;
        } finally {
            loading.value = false;
        }
    }

    function reload() {
        rows.value = [];
        cursor.value = null;
        total.value = null;
        hasLoadedOnce.value = false;
        hasMore.value = true;
        loadMore();
        fetchTotal();
    }

    watch(filters, reload, { deep: true });

    onMounted(() => {
        observer = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) {
                    loadMore();
                }
            },
            { rootMargin: '400px' },
        );

        if (sentinel.value) {
            observer.observe(sentinel.value);
        }

        loadMore();
        fetchTotal();
    });

    onBeforeUnmount(() => observer?.disconnect());

    return { rows, total, loading, hasLoadedOnce, hasMore, sentinel, reload };
}
