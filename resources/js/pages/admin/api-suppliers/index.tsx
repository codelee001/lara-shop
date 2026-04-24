import AdminLayout from "@/layouts/admin/admin-layout"; import { Head } from "@inertiajs/react";
export default function AdminApiSuppliers({ suppliers }: any) {
  return (<AdminLayout><Head title="API供应商" /><div className="p-6"><h1 className="text-xl font-bold mb-4">API 供应商</h1><div className="space-y-3">{suppliers.map((s: any) => (<div key={s.id} className="bg-white rounded-lg p-4 shadow-sm"><div className="flex items-center justify-between"><p className="font-medium">{s.name}</p><span className={s.is_active ? "text-green-600 text-sm" : "text-gray-400 text-sm"}>{s.is_active ? "启用" : "禁用"}</span></div><p className="text-xs text-gray-400 mt-1 font-mono">{s.api_url}</p><p className="text-xs text-gray-400">失败次数：{s.fail_count}/{s.fail_threshold}</p></div>))}</div></div></AdminLayout>);
}
