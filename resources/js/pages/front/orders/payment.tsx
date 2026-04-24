import { Head, useForm } from '@inertiajs/react';
import { type PaymentMethod } from '@/types/models';

interface OrderSummary {
    id: number;
    order_no: string;
    total_amount: string;
    status: string;
}

interface Props {
    order: OrderSummary;
}

const PAYMENT_METHODS: { value: PaymentMethod; label: string; icon: string }[] = [
    { value: 'alipay',      label: '支付宝',      icon: '💙' },
    { value: 'wechat',      label: '微信支付',    icon: '💚' },
    { value: 'qq',          label: 'QQ 支付',     icon: '💛' },
    { value: 'third_party', label: '第三方聚合',  icon: '🔗' },
];

export default function OrderPayment({ order }: Props) {
    const { data, setData, post, processing } = useForm<{ payment_method: PaymentMethod }>({
        payment_method: 'alipay',
    });

    function handlePay(e: React.FormEvent) {
        e.preventDefault();
        post(`/orders/${order.id}/pay`);
    }

    if (order.status !== 'pending') {
        return (
            <div className="min-h-screen bg-gray-50 flex items-center justify-center">
                <div className="bg-white rounded-lg p-8 text-center shadow-sm">
                    <p className="text-gray-600">订单状态已更新，无需重复支付</p>
                    <a href={`/orders/${order.id}`} className="mt-4 inline-block text-blue-600 hover:underline">
                        查看订单详情
                    </a>
                </div>
            </div>
        );
    }

    return (
        <>
            <Head title="确认支付" />
            <div className="min-h-screen bg-gray-50 flex items-center justify-center p-4">
                <div className="bg-white rounded-lg shadow-sm w-full max-w-md p-6">
                    <h1 className="text-xl font-bold text-gray-900 mb-2">确认支付</h1>
                    <p className="text-sm text-gray-500 mb-6">订单号：{order.order_no}</p>

                    {/* 金额展示 */}
                    <div className="bg-gray-50 rounded-lg p-4 mb-6 text-center">
                        <p className="text-sm text-gray-500 mb-1">需支付金额</p>
                        <p className="text-4xl font-bold text-red-500">¥{order.total_amount}</p>
                    </div>

                    {/* 支付方式选择 */}
                    <form onSubmit={handlePay}>
                        <div className="space-y-2 mb-6">
                            {PAYMENT_METHODS.map((method) => (
                                <label
                                    key={method.value}
                                    className={`flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition-colors ${
                                        data.payment_method === method.value
                                            ? 'border-blue-500 bg-blue-50'
                                            : 'border-gray-200 hover:border-gray-300'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value={method.value}
                                        checked={data.payment_method === method.value}
                                        onChange={() => setData('payment_method', method.value)}
                                        className="sr-only"
                                    />
                                    <span className="text-xl">{method.icon}</span>
                                    <span className="font-medium text-gray-700">{method.label}</span>
                                    {data.payment_method === method.value && (
                                        <span className="ml-auto text-blue-500">✓</span>
                                    )}
                                </label>
                            ))}
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full py-3 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 text-white font-medium rounded-lg transition-colors"
                        >
                            {processing ? '跳转中...' : '立即支付'}
                        </button>
                    </form>
                </div>
            </div>
        </>
    );
}
