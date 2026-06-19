<?php

namespace App\Models;

use App\Support\LocationResolver;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected $appends = [
        'name', 'description', 'starts_at', 'ends_at', 'location', 'cover_images',
    ];

    /** Categories with locally-generated placeholder art in public/images/events. */
    private const PLACEHOLDER_CATEGORIES = [
        'concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition',
    ];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<EventImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(EventImage::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Attendee, $this>
     */
    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class);
    }

    public function getNameAttribute(): string
    {
        return $this->payload['name'] ?? 'Untitled event';
    }

    public function getDescriptionAttribute(): string
    {
        return $this->payload['description'] ?? '';
    }

    public function getStartsAtAttribute(): ?Carbon
    {
        $timestamp = $this->payload['schedule']['starts_at'] ?? null;

        return $timestamp ? Carbon::createFromTimestampUTC($timestamp) : null;
    }

    public function getEndsAtAttribute(): ?Carbon
    {
        $timestamp = $this->payload['schedule']['ends_at'] ?? null;

        return $timestamp ? Carbon::createFromTimestampUTC($timestamp) : null;
    }

    /**
     * @return array{city: string, country: string, timezone: string, label: string}
     */
    public function getLocationAttribute(): array
    {
        return LocationResolver::resolve($this->latitude, $this->longitude);
    }

    /**
     * Locally-hosted images for this event. Uploaded images (event_images
     * table) take priority; events without any fall back to a deterministic
     * pair of category-themed placeholders so every event always renders
     * with two or more images, without needing to backfill millions of rows
     * pointing at the same handful of placeholder files.
     *
     * @return array<int, string>
     */
    public function getCoverImagesAttribute(): array
    {
        if ($this->relationLoaded('images') && $this->images->isNotEmpty()) {
            return $this->images->pluck('url')->all();
        }

        $category = in_array($this->type, self::PLACEHOLDER_CATEGORIES, true) ? $this->type : 'conference';
        $variantOffset = crc32((string) $this->id) % 2;

        $first = $variantOffset === 0 ? 1 : 2;
        $second = $variantOffset === 0 ? 2 : 1;

        return [
            asset("images/events/{$category}-{$first}.svg"),
            asset("images/events/{$category}-{$second}.svg"),
        ];
    }
}
