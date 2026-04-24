import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";

interface Product { id: number; name: string; base_price: string; product_type: string; type_label: string; is_active: boolean; sort_order: number; category: { id: number; name: string } | null; }
interface Category { id: number; name: string; }
interface Supplier { id: number; name: string; }

function Modal({ title, onClose, children }: any) {
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 overflow-y-auto">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-2xl my-4">
                <div className="flex items-center justify-between p-4 border-b sticky top-0 bg-white">
                    <h2 className="font-semibold">{title}</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">{children}</div>
            </div>
        </div>
    );
}

function ProductForm({ product, categories, suppliers, onClose }: { product?: Product; categories: Category[]; suppliers: Supplier[]; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        category_id: product?.category?.id ?? (categories[0]?.id ?? ""),
        name: product?.name ?? "",
        description: "",
        base_price: product?.base_price ?? "0.00",
        min_quantity: 1,
        max_quantity: 0,
        product_type: product?.product_type ?? "self_operated",
        api_supplier_id: "",
        supplier_product_id: "",
        params_config: "[]",
        sort_order: product?.sort_order ?? 10,
        is_active: product?.is_active ?? true,
    });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        const payload = { ...data, params_config: JSON.parse(data.params_config || "[]") };
        if (product) put(`/admin/products/${product.id}`, { data: payload, onSuccess: onClose } as any);
        else post("/admin/products", { data: payload, onSuccess: onClose } as any);
    }
    return (
        <form onSubmit={submit} className="space-y-3">
            <div className="grid grid-cols-2 gap-3">
                <div><label className="block text-sm font-medium text-gray-700 mb-1">所属分类 *</label>
                    <select value={data.category_id} onChange={e => setData("category_id", parseInt(e.target.value))} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required>
                        {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                    </select>
                </div>
                <div><label className="block text-sm font-medium text-gray-700 mb-1">商品类型 *</label>
                    <select value={data.product_type} onChange={e => setData("product_type", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                        <option value="self_operated">自营</option>
                        <option value="api_connected">API对接</option>
                        <option value="card_key">卡密发卡</option>
                    </select>
                </div>
            </div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">商品名称 *</label><input type="text" value={data.name} onChange={e => setData("name", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.name && <p className="text-red-500 text-xs mt-1">{errors.name}</p>}</div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">商品描述</label><textarea value={data.description} onChange={e => setData("description", e.target.value)} rows={2} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
            <div className="grid grid-cols-3 gap-3">
                <div><label className="block text-sm font-medium text-gray-700 mb-1">基础价格(¥) *</label><input type="number" step="0.0001" min="0" value={data.base_price} onChange={e => setData("base_price", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required /></div>
                <div><label className="block text-sm font-medium text-gray-700 mb-1">最小数量</label><input type="number" min="1" value={data.min_quantity} onChange={e => setData("min_quantity", parseInt(e.target.value))} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
                <div><label className="block text-sm font-medium text-gray-700 mb-1">最大数量(0=不限)</label><input type="number" min="0" value={data.max_quantity} onChange={e => setData("max_quantity", parseInt(e.target.value))} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
            </div>
            {data.product_type === "api_connected" && (
                <div className="grid grid-cols-2 gap-3">
                    <div><label className="block text-sm font-medium text-gray-700 mb-1">API供应商</label>
                        <select value={data.api_supplier_id} onChange={e => setData("api_supplier_id", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                            <option value="">请选择</option>
                            {suppliers.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                        </select>
                    </div>
                    <div><label className="block text-sm font-medium text-gray-700 mb-1">供应商商品ID</label><input type="text" value={data.supplier_product_id} onChange={e => setData("supplier_product_id", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
                </div>
            )}
            <div><label className="block text-sm font-medium text-gray-700 mb-1">下单参数配置 (JSON数组)</label><textarea value={data.params_config} onChange={e => setData("params_config", e.target.value)} rows={3} placeholder='[{"name":"target_url","label":"目标链接","placeholder":"请输入链接","rules":["url"],"required":true}]' className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm font-mono text-xs" /></div>
            <div className="flex items-center gap-4">
                <div><label className="block text-sm font-medium text-gray-700 mb-1">排序</label><input type="number" min="0" value={data.sort_order} onChange={e => setData("sort_order", parseInt(e.target.value))} className="w-24 border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
                <label className="flex items-center gap-2 text-sm mt-4"><input type="checkbox" checked={data.is_active} onChange={e => setData("is_active", e.target.checked)} className="rounded" />上架</label>
            </div>
            <div className="flex gap-2 pt-2">
                <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "保存"}</button>
                <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
            </div>
        </form>
    );
}

export default function AdminProducts({ products, categories = [], suppliers = [] }: { products: { data: Product[] }; categories?: Category[]; suppliers?: Supplier[] }) {
    const [modal, setModal] = useState<"create" | Product | null>(null);
    function deleteProduct(id: number) {
        if (confirm("确定删除此商品？")) router.delete(`/admin/products/${id}`);
    }
    return (
        <AdminLayout>
            <Head title="商品管理" />
            <div className="p-6">
                <div className="flex items-center justify-between mb-4">
                    <h1 className="text-xl font-bold">商品管理</h1>
                    <button onClick={() => setModal("create")} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">+ 新建商品</button>
                </div>
                <div className="bg-white rounded-lg shadow-sm overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-gray-600"><tr><th className="px-4 py-3 text-left">名称</th><th className="px-4 py-3 text-left">分类</th><th className="px-4 py-3 text-left">基础价格</th><th className="px-4 py-3 text-left">类型</th><th className="px-4 py-3 text-left">状态</th><th className="px-4 py-3 text-left">操作</th></tr></thead>
                        <tbody className="divide-y divide-gray-100">
                            {products.data.map(p => (
                                <tr key={p.id} className="hover:bg-gray-50">
                                    <td className="px-4 py-3 font-medium">{p.name}</td>
                                    <td className="px-4 py-3 text-gray-500">{p.category?.name ?? "-"}</td>
                                    <td className="px-4 py-3">¥{p.base_price}</td>
                                    <td className="px-4 py-3 text-gray-500">{p.type_label}</td>
                                    <td className="px-4 py-3"><span className={p.is_active ? "text-green-600" : "text-gray-400"}>{p.is_active ? "上架" : "下架"}</span></td>
                                    <td className="px-4 py-3 flex gap-2">
                                        <button onClick={() => setModal(p)} className="text-blue-600 hover:underline text-xs">编辑</button>
                                        <button onClick={() => deleteProduct(p.id)} className="text-red-500 hover:underline text-xs">删除</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {products.data.length === 0 && <div className="p-8 text-center text-gray-500">暂无商品</div>}
                </div>
            </div>
            {modal && <Modal title={modal === "create" ? "新建商品" : "编辑商品"} onClose={() => setModal(null)}><ProductForm product={modal === "create" ? undefined : modal as Product} categories={categories} suppliers={suppliers} onClose={() => setModal(null)} /></Modal>}
        </AdminLayout>
    );
}
