<?php
namespace Database\Factories;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
class ProductFactory extends Factory {
    public function definition(): array {
        return ["category_id" => Category::factory(), "name" => $this->faker->words(3, true), "description" => null, "base_price" => $this->faker->randomFloat(4, 0.01, 100), "min_quantity" => 1, "max_quantity" => 0, "product_type" => ProductType::SelfOperated, "is_active" => true, "params_config" => [], "sort_order" => 10];
    }
}
