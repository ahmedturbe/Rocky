<?php

use App\Mail\EventReminder;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function attendeeForEventStartingIn(CarbonInterface $when): Attendee
{
    $event = Event::factory()->for(User::factory())->create();

    $payload = $event->payload;
    $payload['schedule']['starts_at'] = $when->timestamp;
    $event->update(['payload' => $payload]);

    return Attendee::create([
        'event_id' => $event->id,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);
}

it('sends a 3-day reminder for an event starting within 72 hours', function () {
    Mail::fake();

    $attendee = attendeeForEventStartingIn(now()->addHours(48));

    $this->artisan('app:send-event-reminders');

    Mail::assertQueued(EventReminder::class, fn ($mail) => $mail->attendee->is($attendee) && $mail->window === '3 days');
    expect($attendee->refresh()->reminder_3d_sent_at)->not->toBeNull();
    expect($attendee->refresh()->reminder_24h_sent_at)->toBeNull();
});

it('sends a 24-hour reminder for an event starting within 24 hours', function () {
    Mail::fake();

    $attendee = attendeeForEventStartingIn(now()->addHours(10));

    $this->artisan('app:send-event-reminders');

    Mail::assertQueued(EventReminder::class, fn ($mail) => $mail->attendee->is($attendee) && $mail->window === '24 hours');
    expect($attendee->refresh()->reminder_24h_sent_at)->not->toBeNull();
});

it('does not send a reminder twice', function () {
    Mail::fake();

    $attendee = attendeeForEventStartingIn(now()->addHours(10));

    $this->artisan('app:send-event-reminders');
    $this->artisan('app:send-event-reminders');

    Mail::assertQueued(EventReminder::class, 2);
});

it('does not send reminders for events more than 3 days away', function () {
    Mail::fake();

    attendeeForEventStartingIn(now()->addDays(10));

    $this->artisan('app:send-event-reminders');

    Mail::assertNotQueued(EventReminder::class);
});

it('does not send reminders for events that already started', function () {
    Mail::fake();

    attendeeForEventStartingIn(now()->subHours(2));

    $this->artisan('app:send-event-reminders');

    Mail::assertNotQueued(EventReminder::class);
});
