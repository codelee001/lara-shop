import { Link } from '@inertiajs/react';
import { type Product } from '@/types/models';

interface Props {
    product: Product;
}

export default function ProductCard({ product }: Props) {
    const isOutOfStock =
        product.product_type === 'card_key' &&
        (product.available_card_key_count ?? 0) === 0;

    return (
        <div className="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition-shadow">
            <div className="flex items-start justify-between gap-3">
                <div className="flex-1 min-w-0">
                    <h3 className="font-medium text-gray-900 truncate">{product.name}</h3>
                    {product.description && (
                        <p className="text-sm text-gray-500 mt-1 line-clamp-2">
                            {product.description}
                        </p>
                    )}
                    <div className="flex items-center gap-3 mt-2">
                        <span className="text-lg font-bold text-red-500">
                            ¥{product.station_price}
                        </span>
                        {product.min_quantity > 1 && (
                            <span className="text-xs text-gray-400">
                                最少 {product.min_quantity} 个
                            </span>
                        )}
                        {product.max_quantity > 0 && (
                            <span className="text-xs text-gray-400">
                                最多 {product.max_quantity} 个
                            </span>
                        )}
                    </div>
                </div>

                <div className="flex-shrink-0">
                    {isOutOfStock ? (
                        <span className="inline-flex items-center px-3 py-1.5 text-sm text-gray-400 bg-gray-100 rounded-md cursor-not-allowed">
                            暂时缺货
                        </span>
                    ) : (
                        <Link
                            href={`/products/${product.id}`}
                            className="inline-flex items-center px-3 py-1.5 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-md transition-colors"
                        >
                            立即购买
                        </Link>
                    )}
                </div>
            </div>

            {/* 卡密库存提示 */}
            {product.product_type === 'card_key' && !isOutOfStock && (
                <p className="text-xs text-green-600 mt-2">
                    库存：{product.available_card_key_count} 件
                </p>
            )}
        </div>
    );
}
