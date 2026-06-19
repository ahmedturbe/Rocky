import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Ref } from 'vue';
import type { EventCard, EventFilters } from '@/types/events';

/**
 * Shared infinite-scroll fetch logic for the events.data endpoint, used by
 * both visual layouts so filtering/pagination behavior stays identical
 * while the presentation differs.
 */
export function useEventsFeed(filters: Ref<EventFilters>) {
    const rows = ref<EventCard[]>([]);
    const page = ref(0);
    const lastPage = ref<number | null>(null);
    const total = ref<number | null>(null);
    const loading = ref(false);
    const hasLoadedOnce = ref(false);

    const sentinel = ref<HTMLElement | null>(null);
    let observer: IntersectionObserver | null = null;

    const hasMore = computed(
        () => lastPage.value === null || page.value < lastPage.value,
    );

    async function loadMore() {
        if (loading.value || !hasMore.value) {
            return;
        }

        loading.value = true;

        const params = new URLSearchParams({ page: String(page.value + 1) });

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

        try {
            const response = await fetch(`/events/data?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            rows.value.push(...payload.data);
            page.value = payload.current_page;
            lastPage.value = payload.last_page;
            total.value = payload.total;
            hasLoadedOnce.value = true;
        } finally {
            loading.value = false;
        }
    }

    function reload() {
        rows.value = [];
        page.value = 0;
        lastPage.value = null;
        total.value = null;
        hasLoadedOnce.value = false;
        loadMore();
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
    });

    onBeforeUnmount(() => observer?.disconnect());

    return { rows, total, loading, hasLoadedOnce, hasMore, sentinel, reload };
}
