<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 游客和登录用户均可下单
    }

    public function rules(): array
    {
        $product = $this->route('product');

        if (! $product instanceof Product) {
            $product = Product::find($this->input('product_id'));
        }

        $baseRules = [
            'quantity'       => [
                'required',
                'integer',
                'min:' . ($product?->min_quantity ?? 1),
            ],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'params'         => ['required', 'array'],
            'contact'        => ['nullable', 'string', 'max:100'],
        ];

        // 最大数量限制（0=不限）
        if ($product && $product->max_quantity > 0) {
            $baseRules['quantity'][] = 'max:' . $product->max_quantity;
        }

        // 动态验证商品参数
        if ($product && ! empty($product->params_config)) {
            foreach ($product->params_config as $param) {
                $fieldRules = $param['required'] ? ['required'] : ['nullable'];

                // 合并商品配置的验证规则
                if (! empty($param['rules'])) {
                    $fieldRules = array_merge($fieldRules, (array) $param['rules']);
                }

                $baseRules["params.{$param['name']}"] = $fieldRules;
            }
        }

        return $baseRules;
    }

    public function messages(): array
    {
        return [
            'quantity.required'       => '请填写购买数量',
            'quantity.min'            => '购买数量不能少于 :min',
            'quantity.max'            => '购买数量不能超过 :max',
            'payment_method.required' => '请选择支付方式',
            'payment_method.enum'     => '支付方式不合法',
            'params.required'         => '请填写下单参数',
        ];
    }
}
