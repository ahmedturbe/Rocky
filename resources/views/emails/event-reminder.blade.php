<x-mail::message>
# {{ $event->name }} is coming up in {{ $window }}!

Hi {{ $attendee->name }}, just a reminder that you're on the list for this event.

- **When:** {{ $event->starts_at?->setTimezone($event->location['timezone'])->format('l, F j, Y \a\t g:i A') }} ({{ $event->location['timezone'] }})
- **Where:** {{ $event->location['label'] }}

<x-mail::button :url="route('events.show', $event)">
View Event
</x-mail::button>

See you there!<br>
{{ config('app.name') }}
</x-mail::message>
