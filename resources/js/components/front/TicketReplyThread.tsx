interface Reply { id: number; content: string; is_admin: boolean; created_at: string; user: { id: number; name: string } | null; }
export default function TicketReplyThread({ replies }: { replies: Reply[] }) {
    return (
        <div className="space-y-3">
            {replies.map((r) => (
                <div key={r.id} className={`rounded-lg p-4 ${r.is_admin ? "bg-blue-50 border border-blue-200" : "bg-white border border-gray-200"}`}>
                    <div className="flex items-center gap-2 mb-2">
                        <span className={`text-xs font-semibold ${r.is_admin ? "text-blue-700" : "text-gray-700"}`}>{r.is_admin ? "客服" : (r.user?.name ?? "用户")}</span>
                        <span className="text-xs text-gray-400">{new Date(r.created_at).toLocaleString("zh-CN")}</span>
                    </div>
                    <p className="text-sm text-gray-800 whitespace-pre-wrap">{r.content}</p>
                </div>
            ))}
        </div>
    );
}
