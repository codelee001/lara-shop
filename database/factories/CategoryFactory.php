<?php
namespace Database\Factories;
use App\Models\Category;
use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;
class CategoryFactory extends Factory {
    public function definition(): array {
        return ["station_id" => Station::factory(), "name" => $this->faker->word(), "sort_order" => $this->faker->numberBetween(1, 100), "is_active" => true];
    }
}
