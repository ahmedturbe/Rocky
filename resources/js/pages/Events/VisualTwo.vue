<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarClock, MapPin } from '@lucide/vue';
import { computed, ref } from 'vue';
import EventFilterBar from '@/components/EventFilterBar.vue';
import { Badge } from '@/components/ui/badge';
import { useEventsFeed } from '@/composables/useEventsFeed';
import { formatEventTime } from '@/lib/datetime';
import type { EventCard, EventFilters, LocationOption } from '@/types/events';

const props = defineProps<{
    filters: EventFilters;
    statuses: string[];
    locations: LocationOption[];
}>();

const filters = ref<EventFilters>({ ...props.filters });

const { rows, total, loading, hasLoadedOnce, sentinel } =
    useEventsFeed(filters);

interface DateGroup {
    dateLabel: string;
    events: EventCard[];
}

const groups = computed<DateGroup[]>(() => {
    const buckets: DateGroup[] = [];

    for (const event of rows.value) {
        const dateLabel = event.starts_at
            ? new Intl.DateTimeFormat('en-US', {
                  timeZone: event.location.timezone,
                  weekday: 'long',
                  month: 'long',
                  day: 'numeric',
                  year: 'numeric',
              }).format(new Date(event.starts_at))
            : 'Date TBA';

        const last = buckets[buckets.length - 1];

        if (last && last.dateLabel === dateLabel) {
            last.events.push(event);
        } else {
            buckets.push({ dateLabel, events: [event] });
        }
    }

    return buckets;
});

const statusVariant = (status: string) => {
    switch (status) {
        case 'published':
            return 'default';
        case 'cancelled':
            return 'destructive';
        case 'sold_out':
            return 'secondary';
        default:
            return 'outline';
    }
};
</script>

<template>
    <Head title="Event Visuals — Timeline" />

    <div class="mx-auto flex max-w-4xl flex-col gap-6 p-4 sm:p-6">
        <div>
            <h1 class="text-2xl font-semibold">Events Timeline</h1>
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

        <div class="relative border-l-2 border-border pl-8">
            <div v-for="group in groups" :key="group.dateLabel" class="mb-10">
                <div class="relative mb-4 -ml-[41px] flex items-center gap-3">
                    <span
                        class="size-4 shrink-0 rounded-full border-2 border-primary bg-background"
                    ></span>
                    <h2
                        class="text-sm font-semibold tracking-wide text-foreground uppercase"
                    >
                        {{ group.dateLabel }}
                    </h2>
                </div>

                <div class="flex flex-col gap-4">
                    <Link
                        v-for="(event, index) in group.events"
                        :key="event.id"
                        :href="`/events/${event.id}`"
                        class="flex animate-in gap-4 rounded-lg border bg-card p-3 shadow-sm transition-all duration-500 fill-mode-both fade-in slide-in-from-left-4 hover:-translate-y-0.5 hover:shadow-md"
                        :style="{ animationDelay: `${(index % 8) * 50}ms` }"
                    >
                        <img
                            :src="event.cover_images[0]"
                            :alt="event.name"
                            loading="lazy"
                            class="h-24 w-32 shrink-0 rounded-md object-cover"
                        />
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex items-center gap-2">
                                <span
                                    class="font-mono text-sm font-medium text-primary"
                                    >{{
                                        formatEventTime(
                                            event.starts_at,
                                            event.location.timezone,
                                        )
                                    }}</span
                                >
                                <Badge
                                    :variant="statusVariant(event.status)"
                                    class="capitalize"
                                    >{{ event.status.replace('_', ' ') }}</Badge
                                >
                                <Badge variant="secondary" class="capitalize">{{
                                    event.type
                                }}</Badge>
                            </div>
                            <h3 class="truncate font-semibold">
                                {{ event.name }}
                            </h3>
                            <p
                                class="line-clamp-1 text-sm text-muted-foreground"
                            >
                                {{ event.description }}
                            </p>
                            <span
                                class="mt-auto flex items-center gap-1.5 text-xs text-muted-foreground"
                            >
                                <MapPin class="size-3.5 shrink-0" />
                                {{ event.location.label }}
                            </span>
                        </div>
                    </Link>
                </div>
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
            class="flex items-center justify-center gap-2 py-4 text-center text-sm text-muted-foreground"
        >
            <CalendarClock class="size-4 animate-spin" />
            Loading more events…
        </p>
    </div>
</template>
