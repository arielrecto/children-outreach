<?php

namespace App\Modules\Events\Http\Requests;

use App\Modules\Events\Enums\EventType;
use App\Modules\Events\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(EventType::class)],
            'name' => ['required', 'string', 'max:255'],
            'event_date' => ['required', 'date_format:Y-m-d'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_open' => ['required', 'boolean'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $event = $this->route('event');

                if ($event instanceof Event
                    && $event->type->value !== $this->input('type')
                    && ($event->attendances()->exists() || $event->pointTransactions()->exists())) {
                    $validator->errors()->add('type', 'The type cannot change after students have been scanned.');
                }

                if ($event instanceof Event && $this->input('type') !== EventType::Bazaar->value && $event->booths()->exists()) {
                    $validator->errors()->add('type', 'Only a bazaar can have booths. Delete the booths first.');
                }
            },
        ];
    }
}
