<x-mail::message>
# You're on the list, {{ $attendee->name }}!

You've successfully registered for **{{ $event->name }}**.

- **When:** {{ $event->starts_at?->setTimezone($event->location['timezone'])->format('l, F j, Y \a\t g:i A') }} ({{ $event->location['timezone'] }})
- **Where:** {{ $event->location['label'] }}

We'll send you reminders as the event gets closer.

<x-mail::button :url="route('events.show', $event)">
View Event
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
