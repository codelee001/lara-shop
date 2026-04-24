import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";

interface Template { id: number; name: string; mode: string; mode_label: string; multiplier: string; is_default: boolean; items_count: number; }

function Modal({ title, onClose, children }: any) {
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-md">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold">{title}</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">{children}</div>
            </div>
        </div>
    );
}

function TemplateForm({ template, onClose }: { template?: Template; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: template?.name ?? "",
        mode: template?.mode ?? "multiplier",
        multiplier: template?.multiplier ?? "1.5000",
        is_default: template?.is_default ?? false,
    });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        if (template) put(`/admin/price-templates/${template.id}`, { onSuccess: onClose });
        else post("/admin/price-templates", { onSuccess: onClose });
    }
    return (
        <form onSubmit={submit} className="space-y-3">
            <div><label className="block text-sm font-medium text-gray-700 mb-1">模板名称 *</label><input type="text" value={data.name} onChange={e => setData("name", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required /></div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">定价模式</label>
                <select value={data.mode} onChange={e => setData("mode", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                    <option value="multiplier">倍数模式（基础价格 × 倍数）</option>
                    <option value="fixed">固定价格（为每个商品单独设置）</option>
                </select>
            </div>
            {data.mode === "multiplier" && (
                <div><label className="block text-sm font-medium text-gray-700 mb-1">倍数系数</label><input type="number" step="0.0001" min="0.01" value={data.multiplier} onChange={e => setData("multiplier", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /><p className="text-xs text-gray-400 mt-1">例：1.5 表示售价 = 基础价格 × 1.5</p></div>
            )}
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={data.is_default} onChange={e => setData("is_default", e.target.checked)} className="rounded" />设为默认倍数模板</label>
            <div className="flex gap-2 pt-2">
                <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "保存"}</button>
                <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
            </div>
        </form>
    );
}

export default function AdminPriceTemplates({ templates }: { templates: Template[] }) {
    const [modal, setModal] = useState<"create" | Template | null>(null);
    function deleteTemplate(id: number) {
        if (confirm("确定删除此价格模板？")) router.delete(`/admin/price-templates/${id}`);
    }
    return (
        <AdminLayout>
            <Head title="价格模板" />
            <div className="p-6">
                <div className="flex items-center justify-between mb-4">
                    <h1 className="text-xl font-bold">价格模板</h1>
                    <button onClick={() => setModal("create")} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">+ 新建模板</button>
                </div>
                <div className="space-y-3">
                    {templates.map(t => (
                        <div key={t.id} className="bg-white rounded-lg p-4 shadow-sm">
                            <div className="flex items-start justify-between">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <p className="font-medium text-gray-900">{t.name}</p>
                                        <span className="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded">{t.mode_label}</span>
                                        {t.is_default && <span className="text-xs text-blue-700 bg-blue-100 px-2 py-0.5 rounded">默认</span>}
                                    </div>
                                    {t.mode === "multiplier" && <p className="text-sm text-gray-500 mt-1">倍数：{t.multiplier}x</p>}
                                    <p className="text-xs text-gray-400 mt-0.5">{t.items_count} 个固定价格项</p>
                                </div>
                                <div className="flex gap-2">
                                    <button onClick={() => setModal(t)} className="px-2 py-1 text-xs text-blue-600 border border-blue-300 rounded hover:bg-blue-50">编辑</button>
                                    <button onClick={() => deleteTemplate(t.id)} className="px-2 py-1 text-xs text-red-500 border border-red-300 rounded hover:bg-red-50">删除</button>
                                </div>
                            </div>
                        </div>
                    ))}
                    {templates.length === 0 && <div className="bg-white rounded-lg p-8 text-center text-gray-500">暂无价格模板，点击右上角新建</div>}
                </div>
            </div>
            {modal && <Modal title={modal === "create" ? "新建价格模板" : "编辑价格模板"} onClose={() => setModal(null)}><TemplateForm template={modal === "create" ? undefined : modal as Template} onClose={() => setModal(null)} /></Modal>}
        </AdminLayout>
    );
}
