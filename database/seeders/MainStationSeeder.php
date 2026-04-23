<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Station;
use Illuminate\Database\Seeder;

class MainStationSeeder extends Seeder
{
    public function run(): void
    {
        Station::firstOrCreate(
            ['id' => 1],
            [
                'name'              => '归梦商城',
                'domain'            => 'localhost',
                'theme'             => 'default',
                'is_active'         => true,
                'seo_config'        => [
                    'title'       => '归梦商城 - 自助下单平台',
                    'keywords'    => '归梦商城,自助下单,代刷',
                    'description' => '归梦商城，专业自助下单平台',
                ],
                'payment_config'    => [],
                'checkin_reward'    => '0.02',
                'promotion_rate'    => '0.0500',
                'enforce_min_price' => true,
            ]
        );
    }
}
