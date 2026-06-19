<?php

namespace App\Http\Controllers;

use App\Http\Requests\Events\StoreAttendeeRequest;
use App\Models\Event;
use App\Services\AttendeeRegistrationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AttendeeController extends Controller
{
    public function __construct(private readonly AttendeeRegistrationService $registrations) {}

    public function store(StoreAttendeeRequest $request, Event $event): RedirectResponse
    {
        $attendee = $this->registrations->register($event, $request->attendee());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $attendee->wasRecentlyCreated
                ? "You're on the list! Check your email for confirmation."
                : "You're already registered for this event.",
        ]);

        return back();
    }
}
