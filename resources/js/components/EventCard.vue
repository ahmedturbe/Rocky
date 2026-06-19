<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MapPin, CalendarClock } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { formatEventDateTime } from '@/lib/datetime';
import type { EventCard } from '@/types/events';

const props = defineProps<{ event: EventCard }>();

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
    <Link
        :href="`/events/${props.event.id}`"
        class="group flex flex-col overflow-hidden rounded-xl border bg-card shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
    >
        <div class="relative aspect-[16/10] overflow-hidden bg-muted">
            <img
                :src="props.event.cover_images[0]"
                :alt="props.event.name"
                loading="lazy"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
            <div class="absolute top-2 left-2 flex gap-1.5">
                <Badge
                    :variant="statusVariant(props.event.status)"
                    class="capitalize shadow"
                    >{{ props.event.status.replace('_', ' ') }}</Badge
                >
            </div>
            <div class="absolute top-2 right-2">
                <Badge variant="secondary" class="capitalize shadow">{{
                    props.event.type
                }}</Badge>
            </div>
        </div>

        <div class="flex flex-1 flex-col gap-2 p-4">
            <h3
                class="line-clamp-2 font-semibold transition-colors group-hover:text-primary"
            >
                {{ props.event.name }}
            </h3>
            <p class="line-clamp-2 text-sm text-muted-foreground">
                {{ props.event.description }}
            </p>

            <div
                class="mt-auto flex flex-col gap-1 pt-2 text-xs text-muted-foreground"
            >
                <span class="flex items-center gap-1.5">
                    <MapPin class="size-3.5 shrink-0" />
                    {{ props.event.location.label }}
                </span>
                <span class="flex items-center gap-1.5">
                    <CalendarClock class="size-3.5 shrink-0" />
                    {{
                        formatEventDateTime(
                            props.event.starts_at,
                            props.event.location.timezone,
                        )
                    }}
                </span>
            </div>
        </div>
    </Link>
</template>
