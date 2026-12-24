<?php

namespace Database\Factories;

use App\Models\Iman\Booking;
use App\Models\Iman\Service;
use App\Models\Iman\Slot;
use App\Models\User;
use App\Services\Iman\BookingFlow;
use Illuminate\Database\Eloquent\Factories\Factory;

class ImanBookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $locations = [
            'Pakuwon City, Surabaya',
            'Tunjungan Plaza, Surabaya',
            'Kenjeran Park, Surabaya',
            'Bukit Jaddih, Bangkalan',
            'Trawas, Mojokerto',
            'Gunung Penanggungan, Pasuruan',
            'Pantai Papuma, Jember',
        ];
        $service = Service::inRandomOrder()->first();
        $slot = Slot::free()->inRandomOrder()->first();

        return [
            'user_id' => User::factory(),
            'service_id' => $service?->id ?? 1,
            'slot_id' => $slot?->id ?? 1,
            'active_slot_id' => null,
            'name' => $service?->name ?? 'Automotive Photography',
            'price' => $service?->price ?? 350000,
            'location' => fake()->randomElement($locations),
            'drive_email' => fake()->unique()->safeEmail(),
            'customer_phone' => '628'.fake()->numerify('##########'),
            'notes' => fake()->optional(0.7)->sentence(8),
            'state' => BookingFlow::DONE,
            'reschedules' => 0,
        ];
    }
}
