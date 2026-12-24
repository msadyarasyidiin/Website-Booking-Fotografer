<?php

namespace Database\Factories;

use App\Models\Iman\Slot;
use Illuminate\Database\Eloquent\Factories\Factory;

class ImanSlotFactory extends Factory
{
    protected $model = Slot::class;

    public function definition(): array
    {
        $day = fake()->numberBetween(3, 30);
        $hour = fake()->randomElement([8, 10, 13, 15]);

        return ['starts_at' => now(config('iman.timezone'))->addDays($day)->setTime($hour, 0)->toDateTimeString()];
    }
}
