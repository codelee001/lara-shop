<?php
namespace Database\Factories;
use App\Enums\PriceMode;
use App\Models\PriceTemplate;
use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;
class PriceTemplateFactory extends Factory {
    public function definition(): array {
        return ["station_id" => Station::factory(), "name" => $this->faker->word(), "mode" => PriceMode::Multiplier, "multiplier" => "1.5000", "is_default" => false];
    }
    public function multiplier(string $multiplier): static {
        return $this->state(["mode" => PriceMode::Multiplier, "multiplier" => $multiplier, "is_default" => true]);
    }
}
