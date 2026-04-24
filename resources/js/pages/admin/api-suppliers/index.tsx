import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";

interface Supplier { id: number; name: string; api_url: string; timeout_seconds: number; max_retries: number; fail_count: number; fail_threshold: number; is_active: boolean; }

function Modal({ title, onClose, children }: any) {
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-lg">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold">{title}</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">{children}</div>
            </div>
        </div>
    );
}

function SupplierForm({ supplier, onClose }: { supplier?: Supplier; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: supplier?.name ?? "",
        api_url: supplier?.api_url ?? "",
        api_key: "",
        timeout_seconds: supplier?.timeout_seconds ?? 30,
        max_retries: supplier?.max_retries ?? 3,
        fail_threshold: supplier?.fail_threshold ?? 10,
        is_active: supplier?.is_active ?? true,
    });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        if (supplier) put(`/admin/api-suppliers/${supplier.id}`, { onSuccess: onClose });
        else post("/admin/api-suppliers", { onSuccess: onClose });
    }
    return (
        <form onSubmit={submit} className="space-y-3">
            <div><label className="block text-sm font-medium text-gray-700 mb-1">供应商名称 *</label><input type="text" value={data.name} onChange={e => setData("name", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.name && <p className="text-red-500 text-xs mt-1">{errors.name}</p>}</div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">API 地址 *</label><input type="url" value={data.api_url} onChange={e => setData("api_url", e.target.value)} placeholder="https://api.example.com" className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.api_url && <p className="text-red-500 text-xs mt-1">{errors.api_url}</p>}</div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">API 密钥{supplier ? "（留空不修改）" : " *"}</label><input type="password" value={data.api_key} onChange={e => setData("api_key", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required={!supplier} />{errors.api_key && <p className="text-red-500 text-xs mt-1">{errors.api_key}</p>}</div>
            <div className="grid grid-cols-3 gap-3">
                <div><label className="block text-sm font-medium text-gray-700 mb-1">超时(秒)</label><input type="number" value={data.timeout_seconds} onChange={e => setData("timeout_seconds", parseInt(e.target.value))} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" min={5} max={120} /></div>
                <div><label className="block text-sm font-medium text-gray-700 mb-1">重试次数</label><input type="number" value={data.max_retries} onChange={e => setData("max_retries", parseInt(e.target.value))} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" min={0} max={10} /></div>
                <div><label className="block text-sm font-medium text-gray-700 mb-1">告警阈值</label><input type="number" value={data.fail_threshold} onChange={e => setData("fail_threshold", parseInt(e.target.value))} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" min={1} /></div>
            </div>
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={data.is_active} onChange={e => setData("is_active", e.target.checked)} className="rounded" />启用</label>
            <div className="flex gap-2 pt-2">
                <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "保存"}</button>
                <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
            </div>
        </form>
    );
}

export default function AdminApiSuppliers({ suppliers }: { suppliers: Supplier[] }) {
    const [modal, setModal] = useState<"create" | Supplier | null>(null);
    const [testing, setTesting] = useState<number | null>(null);
    const [testResult, setTestResult] = useState<any>(null);

    async function testConnection(supplier: Supplier) {
        setTesting(supplier.id);
        setTestResult(null);
        try {
            const res = await fetch(`/admin/api-suppliers/${supplier.id}/test`, { method: "POST", headers: { "X-CSRF-TOKEN": (document.querySelector('meta[name=csrf-token]') as any)?.content ?? "" } });
            setTestResult(await res.json());
        } catch { setTestResult({ success: false, error: "请求失败" }); }
        setTesting(null);
    }

    return (
        <AdminLayout>
            <Head title="API供应商" />
            <div className="p-6">
                <div className="flex items-center justify-between mb-4">
                    <h1 className="text-xl font-bold">API 供应商</h1>
                    <button onClick={() => setModal("create")} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">+ 添加供应商</button>
                </div>
                {testResult && <div className={`mb-4 p-3 rounded-lg text-sm ${testResult.success ? "bg-green-50 text-green-700" : "bg-red-50 text-red-700"}`}>{testResult.success ? "✓ 连接成功" : `✗ 连接失败: ${testResult.error ?? JSON.stringify(testResult.response)}`}</div>}
                <div className="space-y-3">
                    {suppliers.map(s => (
                        <div key={s.id} className="bg-white rounded-lg p-4 shadow-sm">
                            <div className="flex items-start justify-between">
                                <div>
                                    <p className="font-medium text-gray-900">{s.name}</p>
                                    <p className="text-xs text-gray-400 mt-0.5 font-mono">{s.api_url}</p>
                                    <p className="text-xs text-gray-400 mt-0.5">超时 {s.timeout_seconds}s · 重试 {s.max_retries}次 · 失败 {s.fail_count}/{s.fail_threshold}</p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className={s.is_active ? "text-green-600 text-sm" : "text-gray-400 text-sm"}>{s.is_active ? "启用" : "禁用"}</span>
                                    <button onClick={() => testConnection(s)} disabled={testing === s.id} className="px-2 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50">{testing === s.id ? "测试中..." : "测试连接"}</button>
                                    <button onClick={() => setModal(s)} className="px-2 py-1 text-xs text-blue-600 border border-blue-300 rounded hover:bg-blue-50">编辑</button>
                                </div>
                            </div>
                        </div>
                    ))}
                    {suppliers.length === 0 && <div className="bg-white rounded-lg p-8 text-center text-gray-500">暂无供应商</div>}
                </div>
            </div>
            {modal && <Modal title={modal === "create" ? "添加供应商" : "编辑供应商"} onClose={() => setModal(null)}><SupplierForm supplier={modal === "create" ? undefined : modal as Supplier} onClose={() => setModal(null)} /></Modal>}
        </AdminLayout>
    );
}
