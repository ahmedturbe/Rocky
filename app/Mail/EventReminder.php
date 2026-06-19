<?php

namespace App\Mail;

use App\Models\Attendee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param '3 days'|'24 hours' $window */
    public function __construct(public Attendee $attendee, public string $window) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Reminder: {$this->attendee->event->name} is in {$this->window}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.event-reminder',
            with: [
                'attendee' => $this->attendee,
                'event' => $this->attendee->event,
                'window' => $this->window,
            ],
        );
    }
}
