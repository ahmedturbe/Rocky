<?php

namespace App\Services;

use App\Mail\AttendeeConfirmed;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Support\Facades\Mail;

class AttendeeRegistrationService
{
    /**
     * Register an attendee for an event, queuing a confirmation email the
     * first time. Re-registering the same email is idempotent — the unique
     * (event_id, email) constraint means this just returns the existing row.
     *
     * @param  array{name: string, email: string}  $data
     */
    public function register(Event $event, array $data): Attendee
    {
        $attendee = Attendee::firstOrCreate(
            ['event_id' => $event->id, 'email' => $data['email']],
            ['name' => $data['name']],
        );

        if ($attendee->wasRecentlyCreated) {
            Mail::to($attendee->email)->queue(new AttendeeConfirmed($attendee->setRelation('event', $event)));
        }

        return $attendee;
    }
}
