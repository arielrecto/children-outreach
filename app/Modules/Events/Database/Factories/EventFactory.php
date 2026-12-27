<?php

namespace App\Modules\Events\Database\Factories;

use App\Modules\Events\Enums\EventType;
use App\Modules\Events\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => EventType::Outreach,
            'name' => 'Saturday Outreach',
            'event_date' => today()->toDateString(),
            'location' => fake()->city(),
        ];
    }

    public function bazaar(): static
    {
        return $this->state(['type' => EventType::Bazaar, 'name' => 'Year-end Bazaar']);
    }
}
