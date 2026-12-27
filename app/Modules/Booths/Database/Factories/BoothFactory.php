<?php

namespace App\Modules\Booths\Database\Factories;

use App\Modules\Booths\Enums\BoothType;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booth>
 */
class BoothFactory extends Factory
{
    protected $model = Booth::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory()->bazaar(),
            'type' => BoothType::Food,
            'name' => 'Food Stall',
        ];
    }

    public function game(): static
    {
        return $this->state(['type' => BoothType::Game, 'name' => 'Ring Toss']);
    }
}
