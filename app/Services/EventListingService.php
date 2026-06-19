<?php

namespace App\Services;

use App\Http\Requests\Events\ListEventsRequest;
use App\Models\Event;
use App\Support\LocationResolver;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class EventListingService
{
    /**
     * Cursor-paginate events for the given filters.
     *
     * Date filtering uses the indexed `created_time` integer column rather
     * than extracting `payload->schedule->starts_at` from JSON — the seeder
     * keeps both numerically identical, so this is a much cheaper query at
     * 1.25M rows. Location filtering reuses the same city anchors the seeder
     * jittered coordinates around, as an indexed lat/lng bounding box.
     *
     * Cursor pagination (rather than offset-based `paginate()`) avoids two
     * costs that compound at this scale: an `OFFSET` that gets slower the
     * deeper an infinite-scroll feed goes, and a `COUNT(*)` query that
     * `paginate()` would otherwise run on every single request just to know
     * `last_page` — expensive here because `status` is low-cardinality
     * (~25% of rows match any given value), so MySQL has to walk a large
     * chunk of the index to count matches. `created_time` isn't unique, so
     * `id` (the primary key) is added as a tiebreaker to keep the cursor
     * stable across rows that share a timestamp.
     *
     * @return CursorPaginator<int, Event>
     */
    public function paginate(ListEventsRequest $request): CursorPaginator
    {
        return $this->filtered($request->filters())
            ->orderByDesc('created_time')
            ->orderByDesc('id')
            ->cursorPaginate(50)
            ->withQueryString();
    }

    /**
     * Total events matching the given filters. This is the one query in this
     * class that can't avoid a `COUNT(*)`, so it's cached per filter
     * combination — the dataset is static seed data, not live user content,
     * so a short cache window costs nothing in correctness and turns repeat
     * filter selections (the common case: toggling between a handful of
     * status values) from a few hundred milliseconds into a cache hit.
     */
    public function count(ListEventsRequest $request): int
    {
        $filters = $request->filters();
        $key = 'events.count.'.md5(serialize($filters));

        return Cache::remember($key, now()->addMinutes(10), fn () => $this->filtered($filters)->count());
    }

    /**
     * @param  array{status: ?string, from: ?string, to: ?string, location: ?string}  $filters
     * @return Builder<Event>
     */
    private function filtered(array $filters): Builder
    {
        return Event::query()
            ->with('user')
            ->when($filters['status'], fn ($q, $status) => $q->where('status', $status))
            ->when($filters['from'], fn ($q, $from) => $q->where('created_time', '>=', Carbon::parse($from)->startOfDay()->timestamp))
            ->when($filters['to'], fn ($q, $to) => $q->where('created_time', '<=', Carbon::parse($to)->endOfDay()->timestamp))
            ->when($filters['location'], function ($q, $location) {
                $box = LocationResolver::boundingBoxFor($location);

                if ($box) {
                    $q->whereBetween('latitude', [$box['latMin'], $box['latMax']])
                        ->whereBetween('longitude', [$box['lngMin'], $box['lngMax']]);
                }
            });
    }
}
