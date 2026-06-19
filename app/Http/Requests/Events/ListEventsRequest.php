<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(EventStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'location' => ['nullable', 'string'],
        ];
    }

    /**
     * The filter values as sent by the client, for echoing back to the page as props.
     *
     * @return array{status: ?string, from: ?string, to: ?string, location: ?string}
     */
    public function filters(): array
    {
        return [
            'status' => $this->validated('status'),
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
            'location' => $this->validated('location'),
        ];
    }
}
