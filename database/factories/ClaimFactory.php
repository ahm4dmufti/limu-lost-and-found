<?php

namespace Database\Factories;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    /**
     * Default: a pending claim on a found item in custody.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'report_id' => Report::factory()->inCustody(),
            'user_id' => User::factory(),
            'description' => fake()->paragraph(),
            'lost_location' => fake()->words(3, true),
            'lost_date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'status' => ClaimStatus::Pending,
        ];
    }

    /**
     * An approved claim, waiting for pickup.
     */
    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => ClaimStatus::Approved,
            'reviewed_by' => User::factory()->officer(),
            'reviewed_at' => now(),
        ]);
    }
}
