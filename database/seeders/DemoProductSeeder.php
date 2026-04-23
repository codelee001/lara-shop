<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DemoProductSeeder extends Seeder
{
    public function run(): void
    {
        // 示例分类
        $categories = [
            ['name' => '抖音服务', 'sort_order' => 10],
            ['name' => '微博服务', 'sort_order' => 20],
            ['name' => '快手服务', 'sort_order' => 30],
        ];

        foreach ($categories as $catData) {
            $category = Category::firstOrCreate(
                ['station_id' => 1, 'name' => $catData['name']],
                ['sort_order' => $catData['sort_order'], 'is_active' => true]
            );

            // 每个分类创建 2 个示例商品
            Product::firstOrCreate(
                ['category_id' => $category->id, 'name' => $catData['name'] . ' 粉丝 100'],
                [
                    'description'  => '真实粉丝，稳定不掉',
                    'base_price'   => '1.0000',
                    'min_quantity' => 1,
                    'max_quantity' => 100,
                    'product_type' => ProductType::SelfOperated,
                    'is_active'    => true,
                    'params_config' => [
                        [
                            'name'        => 'target_url',
                            'label'       => '目标链接',
                            'placeholder' => '请输入您的主页链接',
                            'rules'       => ['url'],
                            'required'    => true,
                        ],
                    ],
                    'sort_order'   => 10,
                ]
            );

            Product::firstOrCreate(
                ['category_id' => $category->id, 'name' => $catData['name'] . ' 点赞 100'],
                [
                    'description'  => '真实点赞，快速到账',
                    'base_price'   => '0.5000',
                    'min_quantity' => 1,
                    'max_quantity' => 500,
                    'product_type' => ProductType::SelfOperated,
                    'is_active'    => true,
                    'params_config' => [
                        [
                            'name'        => 'post_url',
                            'label'       => '作品链接',
                            'placeholder' => '请输入作品链接',
                            'rules'       => ['url'],
                            'required'    => true,
                        ],
                    ],
                    'sort_order'   => 20,
                ]
            );
        }
    }
}
