<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\Events\ListEventsRequest;
use App\Http\Resources\EventCardResource;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\EventListingService;
use App\Support\LocationResolver;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(private readonly EventListingService $listing) {}

    public function index(ListEventsRequest $request): Response
    {
        $filters = $request->filters();

        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $filters['status'],
                'from' => $filters['from'] ?? '2023-01-01',
            ],
            'statuses' => EventStatus::values(),
        ]);
    }

    public function visualOne(ListEventsRequest $request): Response
    {
        return Inertia::render('Events/VisualOne', $this->sharedFilterProps($request));
    }

    public function visualTwo(ListEventsRequest $request): Response
    {
        return Inertia::render('Events/VisualTwo', $this->sharedFilterProps($request));
    }

    public function data(ListEventsRequest $request): JsonResponse
    {
        $start = microtime(true);

        $events = $this->listing->paginate($request);
        $data = EventCardResource::collection($events->items());

        return response()->json([
            'data' => $data,
            'next_cursor' => $events->nextCursor()?->encode(),
            'has_more' => $events->hasMorePages(),
            'stats' => [
                'ms' => (int) round((microtime(true) - $start) * 1000),
                'bytes' => strlen((string) json_encode($data)),
            ],
        ]);
    }

    /**
     * The "N events match your filters" count, split out from data() so a
     * cold cache for one filter combination (a COUNT(*) over a large,
     * low-selectivity slice of 1.25M rows) never blocks the rows themselves
     * from rendering — the frontend fetches this in parallel, not before.
     */
    public function count(ListEventsRequest $request): JsonResponse
    {
        return response()->json(['total' => $this->listing->count($request)]);
    }

    public function show(Event $event): Response
    {
        $event->load(['user', 'attendees']);

        return Inertia::render('Events/Show', [
            'event' => new EventResource($event),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sharedFilterProps(ListEventsRequest $request): array
    {
        return [
            'filters' => $request->filters(),
            'statuses' => EventStatus::values(),
            'locations' => LocationResolver::cities(),
        ];
    }
}
