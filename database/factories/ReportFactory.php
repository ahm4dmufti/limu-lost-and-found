<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Default: an open lost report.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'type' => ReportType::Lost,
            'description' => fake()->sentence(),
            'location' => fake()->words(3, true),
            'event_date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'photo_path' => null,
            'hidden_details' => null,
            'status' => ReportStatus::Open,
        ];
    }

    /**
     * A found report waiting for the finder to hand it over.
     */
    public function found(): static
    {
        return $this->state(fn () => [
            'type' => ReportType::Found,
            'status' => ReportStatus::AwaitingDropoff,
            'hidden_details' => fake()->sentence(),
        ]);
    }

    /**
     * A found report an officer already holds.
     */
    public function inCustody(): static
    {
        return $this->found()->state(fn () => [
            'status' => ReportStatus::InCustody,
            'received_by' => User::factory()->officer(),
            'custody_at' => now(),
        ]);
    }
}
