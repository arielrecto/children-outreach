<?php

namespace App\Modules\Events\Http\Requests;

use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Events\Enums\EventType;
use App\Modules\Events\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return ! $event instanceof Event || $event->canBeChangedBy($this->user());
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(EventType::class)],
            'name' => ['required', 'string', 'max:255'],
            'event_date' => self::dateRules($this->user()),
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_open' => ['required', 'boolean'],
        ];
    }

    /** @return list<string> */
    public static function dateRules(User $user): array
    {
        return [
            'required',
            'date_format:Y-m-d',
            // Planners plan ahead; only managers record past events.
            ...($user->can(PermissionName::ManageEvents->value) ? [] : ['after_or_equal:today']),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['event_date.after_or_equal' => 'Choose today or a later date.'];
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
