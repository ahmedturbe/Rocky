export interface EventLocation {
    city: string;
    country: string;
    timezone: string;
    label: string;
}

export interface EventUser {
    id: number;
    name: string;
}

export interface Attendee {
    id: number;
    name: string;
}

/** Mirrors the backend's EventCardResource — the shape shown in feeds/grids/timelines. */
export interface EventCard {
    id: string;
    type: string;
    status: string;
    name: string;
    description: string;
    starts_at: string | null;
    ends_at: string | null;
    location: EventLocation;
    cover_images: string[];
    user: EventUser | null;
}

/** Mirrors the backend's EventResource — everything EventCard has, plus attendees. */
export interface EventDetail extends EventCard {
    attendees: Attendee[];
}

export interface EventFilters {
    status: string | null;
    from: string | null;
    to: string | null;
    location: string | null;
}

export interface LocationOption {
    label: string;
    city: string;
    country: string;
}
