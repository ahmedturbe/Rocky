<?php

namespace App\Console\Commands;

use App\Mail\EventReminder;
use App\Models\Attendee;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Event start times live inside the events.payload JSON blob, with no
 * indexed date column to filter on at the database level. Scanning the
 * (much smaller) attendees table and computing each event's start time in
 * PHP avoids needing a full-table JSON scan over the 1M+ row events table.
 */
#[Signature('app:send-event-reminders')]
#[Description('Send 3-day and 24-hour reminder emails to registered attendees')]
class SendEventReminders extends Command
{
    public function handle(): void
    {
        $now = Carbon::now();
        $sent3d = 0;
        $sent24h = 0;

        Attendee::query()
            ->where(fn ($q) => $q->whereNull('reminder_3d_sent_at')->orWhereNull('reminder_24h_sent_at'))
            ->with('event')
            ->chunkById(500, function ($attendees) use ($now, &$sent3d, &$sent24h) {
                foreach ($attendees as $attendee) {
                    $startsAt = $attendee->event?->starts_at;

                    if ($startsAt === null || $startsAt->isPast()) {
                        continue;
                    }

                    $hoursUntilStart = $now->diffInHours($startsAt, false);

                    if (! $attendee->reminder_3d_sent_at && $hoursUntilStart <= 72) {
                        Mail::to($attendee->email)->queue(new EventReminder($attendee, '3 days'));
                        $attendee->update(['reminder_3d_sent_at' => $now]);
                        $sent3d++;
                    }

                    if (! $attendee->reminder_24h_sent_at && $hoursUntilStart <= 24) {
                        Mail::to($attendee->email)->queue(new EventReminder($attendee, '24 hours'));
                        $attendee->update(['reminder_24h_sent_at' => $now]);
                        $sent24h++;
                    }
                }
            });

        $this->info("Sent {$sent3d} 3-day reminders and {$sent24h} 24-hour reminders.");
    }
}
