<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { CalendarClock, MapPin, Users } from '@lucide/vue';
import { ref } from 'vue';
import AttendeeController from '@/actions/App/Http/Controllers/AttendeeController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatEventDateTime } from '@/lib/datetime';
import type { EventDetail } from '@/types/events';

defineProps<{ event: EventDetail }>();

const activeImage = ref(0);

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
    <Head :title="event.name" />

    <div class="mx-auto flex max-w-4xl flex-col gap-6 p-4 sm:p-6">
        <Link href="/events" class="text-sm text-primary hover:underline"
            >← Back to events</Link
        >

        <div
            class="animate-in overflow-hidden rounded-xl border bg-card shadow-sm duration-500 fade-in slide-in-from-bottom-2"
        >
            <div class="relative aspect-[16/7] overflow-hidden bg-muted">
                <img
                    :src="event.cover_images[activeImage]"
                    :alt="event.name"
                    class="h-full w-full object-cover transition-opacity duration-300"
                />
                <div
                    v-if="event.cover_images.length > 1"
                    class="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-1.5"
                >
                    <button
                        v-for="(image, index) in event.cover_images"
                        :key="image"
                        type="button"
                        class="size-2.5 rounded-full transition-all"
                        :class="
                            index === activeImage
                                ? 'bg-white'
                                : 'bg-white/50 hover:bg-white/80'
                        "
                        @click="activeImage = index"
                    />
                </div>
            </div>

            <div class="flex flex-col gap-4 p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <Badge
                        :variant="statusVariant(event.status)"
                        class="capitalize"
                        >{{ event.status.replace('_', ' ') }}</Badge
                    >
                    <Badge variant="secondary" class="capitalize">{{
                        event.type
                    }}</Badge>
                </div>

                <h1 class="text-2xl font-bold">{{ event.name }}</h1>

                <div
                    class="flex flex-col gap-1.5 text-sm text-muted-foreground sm:flex-row sm:items-center sm:gap-5"
                >
                    <span class="flex items-center gap-1.5">
                        <CalendarClock class="size-4 shrink-0" />
                        {{
                            formatEventDateTime(
                                event.starts_at,
                                event.location.timezone,
                            )
                        }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <MapPin class="size-4 shrink-0" />
                        {{ event.location.label }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <Users class="size-4 shrink-0" />
                        {{ event.attendees.length }} attending
                    </span>
                </div>

                <p class="leading-relaxed whitespace-pre-line text-foreground">
                    {{ event.description }}
                </p>

                <p v-if="event.user" class="text-sm text-muted-foreground">
                    Hosted by {{ event.user.name }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div
                class="animate-in rounded-xl border bg-card p-6 shadow-sm duration-500 fade-in slide-in-from-bottom-2"
            >
                <h2 class="mb-4 font-semibold">Register your attendance</h2>

                <Form
                    v-bind="AttendeeController.store.form(event.id)"
                    reset-on-success
                    class="flex flex-col gap-4"
                    v-slot="{ errors, processing, recentlySuccessful }"
                >
                    <div class="flex flex-col gap-2">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            placeholder="Your full name"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            placeholder="you@example.com"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <Button type="submit" :disabled="processing"
                        >I'm going</Button
                    >

                    <p
                        v-if="recentlySuccessful"
                        class="animate-in text-sm text-green-600 fade-in dark:text-green-400"
                    >
                        You're registered — check your email for confirmation.
                    </p>
                </Form>
            </div>

            <div class="rounded-xl border bg-card p-6 shadow-sm">
                <h2 class="mb-4 font-semibold">Who's going</h2>

                <ul v-if="event.attendees.length" class="flex flex-col gap-2">
                    <li
                        v-for="attendee in event.attendees"
                        :key="attendee.id"
                        class="flex items-center gap-2 text-sm text-foreground"
                    >
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-medium text-primary"
                        >
                            {{ attendee.name.charAt(0).toUpperCase() }}
                        </span>
                        {{ attendee.name }}
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    No one has registered yet — be the first!
                </p>
            </div>
        </div>
    </div>
</template>
