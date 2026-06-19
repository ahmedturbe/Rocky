<script setup lang="ts">
import type { EventFilters, LocationOption } from '@/types/events';

const filters = defineModel<EventFilters>('filters', { required: true });

defineProps<{
    locations: LocationOption[];
    statuses: string[];
}>();

function clear() {
    filters.value = { status: null, from: null, to: null, location: null };
}
</script>

<template>
    <form class="flex flex-wrap items-end gap-3" @submit.prevent>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-muted-foreground" for="filter-from"
                >From</label
            >
            <input
                id="filter-from"
                v-model="filters.from"
                type="date"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
            />
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-muted-foreground" for="filter-to"
                >To</label
            >
            <input
                id="filter-to"
                v-model="filters.to"
                type="date"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
            />
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-muted-foreground" for="filter-location"
                >Location</label
            >
            <select
                id="filter-location"
                v-model="filters.location"
                class="h-9 w-48 rounded-md border border-input bg-background px-3 text-sm"
            >
                <option :value="null">Any location</option>
                <option
                    v-for="loc in locations"
                    :key="loc.label"
                    :value="loc.label"
                >
                    {{ loc.label }}
                </option>
            </select>
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-muted-foreground" for="filter-status"
                >Status</label
            >
            <select
                id="filter-status"
                v-model="filters.status"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
            >
                <option :value="null">Any status</option>
                <option v-for="s in statuses" :key="s" :value="s">
                    {{ s }}
                </option>
            </select>
        </div>
        <button
            type="button"
            class="h-9 rounded-md px-3 text-sm text-muted-foreground transition-colors hover:text-foreground"
            @click="clear"
        >
            Clear filters
        </button>
    </form>
</template>
