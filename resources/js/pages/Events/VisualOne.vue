<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import EventCard from '@/components/EventCard.vue';
import EventFilterBar from '@/components/EventFilterBar.vue';
import { useEventsFeed } from '@/composables/useEventsFeed';
import type { EventFilters, LocationOption } from '@/types/events';

const props = defineProps<{
    filters: EventFilters;
    statuses: string[];
    locations: LocationOption[];
}>();

const filters = ref<EventFilters>({ ...props.filters });

const { rows, total, loading, hasLoadedOnce, sentinel } =
    useEventsFeed(filters);
</script>

<template>
    <Head title="Event Visuals — Grid" />

    <div class="mx-auto flex max-w-7xl flex-col gap-6 p-4 sm:p-6">
        <div>
            <h1 class="text-2xl font-semibold">Browse Events</h1>
            <p class="text-sm text-muted-foreground">
                {{
                    total !== null
                        ? `${total.toLocaleString()} events match your filters`
                        : 'Loading…'
                }}
            </p>
        </div>

        <EventFilterBar
            v-model:filters="filters"
            :locations="props.locations"
            :statuses="props.statuses"
        />

        <div
            class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <div
                v-for="(event, index) in rows"
                :key="event.id"
                class="animate-in duration-500 fill-mode-both fade-in slide-in-from-bottom-4"
                :style="{ animationDelay: `${(index % 12) * 40}ms` }"
            >
                <EventCard :event="event" />
            </div>
        </div>

        <p
            v-if="!loading && hasLoadedOnce && rows.length === 0"
            class="py-16 text-center text-muted-foreground"
        >
            No events match these filters.
        </p>

        <div ref="sentinel"></div>

        <p
            v-if="loading"
            class="py-4 text-center text-sm text-muted-foreground"
        >
            Loading more events…
        </p>
    </div>
</template>
