import { useForm } from '@inertiajs/react';
import { type Product, type ProductParam } from '@/types/models';

interface Props {
    product: Product;
    onSubmit?: (data: Record<string, unknown>) => void;
}

export default function OrderForm({ product }: Props) {
    const { data, setData, post, processing, errors } = useForm<{
        product_id: number;
        quantity: number;
        payment_method: string;
        params: Record<string, string>;
        contact?: string;
    }>({
        product_id:     product.id,
        quantity:       product.min_quantity || 1,
        payment_method: 'alipay',
        params:         {},
    });

    const isOutOfStock =
        product.product_type === 'card_key' &&
        (product.available_card_key_count ?? 0) === 0;

    function handleSubmit(e: React.FormEvent) {
        e.preventDefault();
        post('/orders');
    }

    return (
        <form onSubmit={handleSubmit} className="space-y-4">
            {/* 动态参数字段 */}
            {(product.params_config ?? []).map((param: ProductParam) => (
                <div key={param.name}>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                        {param.label}
                        {param.required && <span className="text-red-500 ml-1">*</span>}
                    </label>
                    <input
                        type="text"
                        placeholder={param.placeholder}
                        value={data.params[param.name] ?? ''}
                        onChange={(e) =>
                            setData('params', { ...data.params, [param.name]: e.target.value })
                        }
                        required={param.required}
                        className="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                    {errors[`params.${param.name}` as keyof typeof errors] && (
                        <p className="text-red-500 text-xs mt-1">
                            {errors[`params.${param.name}` as keyof typeof errors]}
                        </p>
                    )}
                </div>
            ))}

            {/* 数量选择（支持多件） */}
            {product.max_quantity !== 1 && (
                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                        购买数量
                    </label>
                    <input
                        type="number"
                        min={product.min_quantity || 1}
                        max={product.max_quantity || undefined}
                        value={data.quantity}
                        onChange={(e) => setData('quantity', parseInt(e.target.value, 10))}
                        className="w-32 rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                    {product.min_quantity > 1 && (
                        <p className="text-xs text-gray-400 mt-1">最少 {product.min_quantity} 件</p>
                    )}
                </div>
            )}

            {/* 支付方式 */}
            <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">支付方式</label>
                <div className="flex flex-wrap gap-2">
                    {(['alipay', 'wechat', 'qq', 'balance'] as const).map((method) => (
                        <button
                            key={method}
                            type="button"
                            onClick={() => setData('payment_method', method)}
                            className={`px-4 py-2 text-sm rounded-md border transition-colors ${
                                data.payment_method === method
                                    ? 'border-blue-500 bg-blue-50 text-blue-700'
                                    : 'border-gray-300 text-gray-600 hover:border-gray-400'
                            }`}
                        >
                            {method === 'alipay' && '支付宝'}
                            {method === 'wechat' && '微信支付'}
                            {method === 'qq' && 'QQ 支付'}
                            {method === 'balance' && '余额支付'}
                        </button>
                    ))}
                </div>
            </div>

            {/* 总价展示 */}
            <div className="bg-gray-50 rounded-md p-3 flex items-center justify-between">
                <span className="text-sm text-gray-600">订单总价</span>
                <span className="text-xl font-bold text-red-500">
                    ¥{(parseFloat(product.station_price) * data.quantity).toFixed(2)}
                </span>
            </div>

            {/* 提交按钮 */}
            <button
                type="submit"
                disabled={processing || isOutOfStock}
                className="w-full py-3 text-white bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed rounded-md font-medium transition-colors"
            >
                {isOutOfStock ? '暂时缺货' : processing ? '提交中...' : '立即下单'}
            </button>
        </form>
    );
}
