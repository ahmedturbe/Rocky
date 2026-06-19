<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full event detail, as shown on the Show page — adds the attendee list
 * on top of everything {@see EventCardResource} already exposes.
 *
 * @mixin Event
 */
class EventResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...(new EventCardResource($this->resource))->toArray($request),
            'attendees' => AttendeeResource::collection($this->whenLoaded('attendees')),
        ];
    }
}
