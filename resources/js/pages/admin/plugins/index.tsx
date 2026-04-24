import AdminLayout from "@/layouts/admin/admin-layout"; import { Head } from "@inertiajs/react";
export default function AdminPlugins({ plugins }: any) {
  return (<AdminLayout><Head title="插件管理" /><div className="p-6"><h1 className="text-xl font-bold mb-4">插件管理</h1>{(!plugins || plugins.length === 0) ? (<div className="bg-white rounded-lg p-8 text-center text-gray-500">暂无已安装插件</div>) : (<div className="space-y-2">{plugins.map((p: any) => (<div key={p.id} className="bg-white rounded-lg p-4 shadow-sm flex items-center justify-between"><div><p className="font-medium">{p.name}</p><p className="text-xs text-gray-400 font-mono">{p.class_name}</p></div><span className={p.is_active ? "text-green-600" : "text-gray-400"}>{p.is_active ? "已启用" : "已禁用"}</span></div>))}</div>)}</div></AdminLayout>);
}
