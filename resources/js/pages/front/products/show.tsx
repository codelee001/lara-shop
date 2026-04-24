import { Head, Link } from '@inertiajs/react';
import { type Product } from '@/types/models';
import OrderForm from '@/components/front/OrderForm';

interface Props {
    product: Product;
}

export default function ProductShow({ product }: Props) {
    const isOutOfStock =
        product.product_type === 'card_key' &&
        (product.available_card_key_count ?? 0) === 0;

    return (
        <>
            <Head title={product.name} />
            <div className="min-h-screen bg-gray-50">
                {/* 顶部导航 */}
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-3xl px-4 py-4 flex items-center gap-3">
                        <Link href="/" className="text-gray-500 hover:text-gray-700 text-sm">
                            ← 返回首页
                        </Link>
                        {product.category && (
                            <>
                                <span className="text-gray-300">/</span>
                                <span className="text-sm text-gray-500">{product.category.name}</span>
                            </>
                        )}
                    </div>
                </header>

                <main className="mx-auto max-w-3xl px-4 py-8">
                    <div className="bg-white rounded-lg shadow-sm p-6">
                        {/* 商品信息 */}
                        <div className="mb-6">
                            <h1 className="text-2xl font-bold text-gray-900 mb-2">
                                {product.name}
                            </h1>

                            <div className="flex items-center gap-4 mb-4">
                                <span className="text-3xl font-bold text-red-500">
                                    ¥{product.station_price}
                                </span>
                                {product.min_quantity > 1 && (
                                    <span className="text-sm text-gray-400">
                                        起购 {product.min_quantity} 件
                                    </span>
                                )}
                            </div>

                            {/* 库存状态 */}
                            {product.product_type === 'card_key' && (
                                <div className={`inline-flex items-center px-3 py-1 rounded-full text-sm mb-4 ${
                                    isOutOfStock
                                        ? 'bg-red-50 text-red-600'
                                        : 'bg-green-50 text-green-600'
                                }`}>
                                    {isOutOfStock
                                        ? '暂时缺货'
                                        : `库存充足（${product.available_card_key_count} 件）`}
                                </div>
                            )}

                            {/* 商品描述 */}
                            {product.description && (
                                <div className="prose prose-sm max-w-none text-gray-600 border-t pt-4">
                                    <p className="whitespace-pre-wrap">{product.description}</p>
                                </div>
                            )}
                        </div>

                        {/* 下单表单 */}
                        <div className="border-t pt-6">
                            <h2 className="text-lg font-semibold text-gray-800 mb-4">填写下单信息</h2>
                            <OrderForm product={product} />
                        </div>
                    </div>
                </main>
            </div>
        </>
    );
}
