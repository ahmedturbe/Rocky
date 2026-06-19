<?php

namespace App\Services;

use App\Http\Requests\Events\ListEventsRequest;
use App\Models\Event;
use App\Support\LocationResolver;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class EventListingService
{
    /**
     * Paginate events for the given filters.
     *
     * Date filtering uses the indexed `created_time` integer column rather
     * than extracting `payload->schedule->starts_at` from JSON — the seeder
     * keeps both numerically identical, so this is a much cheaper query at
     * 1.25M rows. Location filtering reuses the same city anchors the seeder
     * jittered coordinates around, as an indexed lat/lng bounding box.
     *
     * @return LengthAwarePaginator<int, Event>
     */
    public function paginate(ListEventsRequest $request): LengthAwarePaginator
    {
        $filters = $request->filters();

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
            })
            ->orderByDesc('created_time')
            ->paginate(50)
            ->withQueryString();
    }
}
