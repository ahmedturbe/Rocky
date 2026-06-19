<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shape shown in feeds/grids/timelines — deliberately lighter than
 * {@see EventResource}, and never exposes the raw payload or attendee/user emails.
 *
 * @mixin Event
 */
class EventCardResource extends JsonResource
{
    /**
     * Inertia pages expect a flat shape, not Laravel's default {"data": ...} envelope.
     */
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        return [
            'id' => $event->id,
            'type' => $event->type,
            'status' => $event->status,
            'name' => $event->name,
            'description' => $event->description,
            'starts_at' => $event->starts_at?->toIso8601String(),
            'ends_at' => $event->ends_at?->toIso8601String(),
            'location' => $event->location,
            'cover_images' => $event->cover_images,
            'user' => $this->when($event->relationLoaded('user') && $event->user, fn () => [
                'id' => $event->user->id,
                'name' => $event->user->name,
            ]),
        ];
    }
}
