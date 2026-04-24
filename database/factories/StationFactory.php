<?php
namespace Database\Factories;
use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;
class StationFactory extends Factory {
    public function definition(): array {
        return ["name" => $this->faker->company(), "domain" => $this->faker->unique()->domainName(), "theme" => "default", "is_active" => true, "seo_config" => null, "payment_config" => [], "checkin_reward" => "0.02", "promotion_rate" => "0.0500", "enforce_min_price" => true];
    }
}
