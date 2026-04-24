import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";

interface Category { id: number; name: string; sort_order: number; is_active: boolean; products_count: number; }

function Modal({ title, onClose, children }: { title: string; onClose: () => void; children: React.ReactNode }) {
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-md">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold text-gray-900">{title}</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
                </div>
                <div className="p-4">{children}</div>
            </div>
        </div>
    );
}

function CategoryForm({ category, onClose }: { category?: Category; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: category?.name ?? "",
        sort_order: category?.sort_order ?? 10,
        is_active: category?.is_active ?? true,
    });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        if (category) {
            put(`/admin/categories/${category.id}`, { onSuccess: onClose });
        } else {
            post("/admin/categories", { onSuccess: onClose });
        }
    }
    return (
        <form onSubmit={submit} className="space-y-4">
            <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">分类名称 <span className="text-red-500">*</span></label>
                <input type="text" value={data.name} onChange={e => setData("name", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent" required />
                {errors.name && <p className="text-red-500 text-xs mt-1">{errors.name}</p>}
            </div>
            <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">排序权重（越小越靠前）</label>
                <input type="number" value={data.sort_order} onChange={e => setData("sort_order", parseInt(e.target.value))} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" min={0} />
            </div>
            <div className="flex items-center gap-2">
                <input type="checkbox" id="is_active" checked={data.is_active} onChange={e => setData("is_active", e.target.checked)} className="rounded" />
                <label htmlFor="is_active" className="text-sm text-gray-700">启用</label>
            </div>
            <div className="flex gap-2 pt-2">
                <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "保存"}</button>
                <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md hover:bg-gray-50">取消</button>
            </div>
        </form>
    );
}

export default function AdminCategories({ categories }: { categories: Category[] }) {
    const [modal, setModal] = useState<"create" | Category | null>(null);
    function deleteCategory(id: number) {
        if (confirm("确定删除此分类？")) router.delete(`/admin/categories/${id}`);
    }
    return (
        <AdminLayout>
            <Head title="分类管理" />
            <div className="p-6">
                <div className="flex items-center justify-between mb-4">
                    <h1 className="text-xl font-bold text-gray-900">分类管理</h1>
                    <button onClick={() => setModal("create")} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">+ 新建分类</button>
                </div>
                <div className="bg-white rounded-lg shadow-sm overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-gray-600"><tr><th className="px-4 py-3 text-left">名称</th><th className="px-4 py-3 text-left">商品数</th><th className="px-4 py-3 text-left">排序</th><th className="px-4 py-3 text-left">状态</th><th className="px-4 py-3 text-left">操作</th></tr></thead>
                        <tbody className="divide-y divide-gray-100">
                            {categories.map(c => (
                                <tr key={c.id} className="hover:bg-gray-50">
                                    <td className="px-4 py-3 font-medium">{c.name}</td>
                                    <td className="px-4 py-3 text-gray-500">{c.products_count}</td>
                                    <td className="px-4 py-3 text-gray-500">{c.sort_order}</td>
                                    <td className="px-4 py-3"><span className={c.is_active ? "text-green-600" : "text-gray-400"}>{c.is_active ? "启用" : "禁用"}</span></td>
                                    <td className="px-4 py-3 flex gap-2">
                                        <button onClick={() => setModal(c)} className="text-blue-600 hover:underline text-xs">编辑</button>
                                        <button onClick={() => deleteCategory(c.id)} className="text-red-500 hover:underline text-xs">删除</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {categories.length === 0 && <div className="p-8 text-center text-gray-500">暂无分类，点击右上角新建</div>}
                </div>
            </div>
            {modal && (
                <Modal title={modal === "create" ? "新建分类" : "编辑分类"} onClose={() => setModal(null)}>
                    <CategoryForm category={modal === "create" ? undefined : modal as Category} onClose={() => setModal(null)} />
                </Modal>
            )}
        </AdminLayout>
    );
}
