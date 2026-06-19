<?php

use App\Mail\AttendeeConfirmed;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('registers an attendee and queues a confirmation email', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create();

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ])->assertRedirect();

    $this->assertDatabaseHas('attendees', [
        'event_id' => $event->id,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    Mail::assertQueued(AttendeeConfirmed::class, fn ($mail) => $mail->attendee->email === 'ada@example.com');
});

it('is idempotent when the same email registers for the same event twice', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create();

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    expect(Attendee::where('event_id', $event->id)->where('email', 'ada@example.com')->count())->toBe(1);

    Mail::assertQueued(AttendeeConfirmed::class, 1);
});

it('rejects registration without a valid name and email', function () {
    $event = Event::factory()->for(User::factory())->create();

    $this->post(route('events.attendees.store', $event), [
        'name' => '',
        'email' => 'not-an-email',
    ])->assertInvalid(['name', 'email']);
});
