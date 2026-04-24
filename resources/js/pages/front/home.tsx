import { Head, Link } from '@inertiajs/react';
import { type Category } from '@/types/models';

interface Props {
    categories: Category[];
}

export default function Home({ categories }: Props) {
    return (
        <>
            <Head title="首页" />
            <div className="min-h-screen bg-gray-50">
                {/* 顶部导航 */}
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-5xl px-4 py-4 flex items-center justify-between">
                        <h1 className="text-xl font-bold text-gray-900">归梦商城</h1>
                        <nav className="flex gap-4 text-sm">
                            <Link href="/orders/query" className="text-gray-600 hover:text-gray-900">
                                查询订单
                            </Link>
                            <Link href="/login" className="text-blue-600 hover:text-blue-800">
                                登录
                            </Link>
                        </nav>
                    </div>
                </header>

                <main className="mx-auto max-w-5xl px-4 py-8">
                    {categories.length === 0 ? (
                        <div className="text-center py-16 text-gray-500">
                            <p className="text-lg">暂无商品分类</p>
                            <p className="text-sm mt-2">请联系管理员添加商品</p>
                        </div>
                    ) : (
                        <div className="space-y-8">
                            {categories.map((category) => (
                                <CategorySection key={category.id} category={category} />
                            ))}
                        </div>
                    )}
                </main>
            </div>
        </>
    );
}

function CategorySection({ category }: { category: Category }) {
    return (
        <section>
            <div className="flex items-center gap-3 mb-4">
                <h2 className="text-lg font-semibold text-gray-800">{category.name}</h2>
                {category.active_products_count !== undefined && (
                    <span className="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">
                        {category.active_products_count} 个商品
                    </span>
                )}
            </div>
            <Link
                href={`/?cid=${category.id}`}
                className="inline-flex items-center text-sm text-blue-600 hover:text-blue-800"
            >
                查看全部 →
            </Link>
        </section>
    );
}
