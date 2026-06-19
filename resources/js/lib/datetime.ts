/** Formats an ISO timestamp in the event's own local timezone, e.g. "Wed, Feb 17, 2027 · 10:33 AM PST". */
export function formatEventDateTime(
    iso: string | null,
    timezone: string,
): string {
    if (!iso) {
        return 'Date TBA';
    }

    return new Intl.DateTimeFormat('en-US', {
        timeZone: timezone,
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    }).format(new Date(iso));
}

/** Short form for compact card layouts, e.g. "Feb 17, 2027". */
export function formatEventDate(iso: string | null, timezone: string): string {
    if (!iso) {
        return 'Date TBA';
    }

    return new Intl.DateTimeFormat('en-US', {
        timeZone: timezone,
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(iso));
}

/** e.g. "10:33 AM". */
export function formatEventTime(iso: string | null, timezone: string): string {
    if (!iso) {
        return '';
    }

    return new Intl.DateTimeFormat('en-US', {
        timeZone: timezone,
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(iso));
}
