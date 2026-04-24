<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Enums\CardKeyStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Station;
use App\Services\PriceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProductController extends Controller
{
    public function __construct(
        private readonly PriceService $priceService,
    ) {}

    public function show(Request $request, Product $product): Response
    {
        $station = app(Station::class);

        // 商品必须属于当前分站的分类
        if ($product->category->station_id !== $station->id) {
            abort(404);
        }

        if (! $product->is_active) {
            abort(404);
        }

        $stationPrice = $this->priceService->getStationPrice($station, $product);

        // 卡密库存数量
        $availableCardKeyCount = null;
        if ($product->product_type->requiresCardKeyStock()) {
            $availableCardKeyCount = $product->cardKeys()
                ->where('status', CardKeyStatus::Unused)
                ->count();
        }

        return Inertia::render('front/products/show', [
            'product' => [
                'id'                      => $product->id,
                'name'                    => $product->name,
                'description'             => $product->description,
                'base_price'              => $product->base_price,
                'station_price'           => $stationPrice,
                'min_quantity'            => $product->min_quantity,
                'max_quantity'            => $product->max_quantity,
                'product_type'            => $product->product_type->value,
                'params_config'           => $product->params_config ?? [],
                'available_card_key_count' => $availableCardKeyCount,
                'category'                => [
                    'id'   => $product->category->id,
                    'name' => $product->category->name,
                ],
            ],
        ]);
    }
}
