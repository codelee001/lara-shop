import AdminLayout from "@/layouts/admin/admin-layout"; import { Head, useForm } from "@inertiajs/react"; import TicketReplyThread from "@/components/front/TicketReplyThread";
export default function AdminTicketShow({ ticket }: any) {
  const { data, setData, post, processing, reset } = useForm({ content: "" });
  return (<AdminLayout><Head title={ticket.subject} /><div className="p-6 max-w-3xl"><h1 className="text-xl font-bold mb-4">{ticket.subject}</h1><TicketReplyThread replies={ticket.replies} />{!ticket.is_closed && (<form onSubmit={(e) => { e.preventDefault(); post(`/admin/tickets/${ticket.id}/replies`, { onSuccess: () => reset() }); }} className="mt-4 space-y-2"><textarea value={data.content} onChange={(e) => setData("content", e.target.value)} rows={3} className="w-full border rounded-md px-3 py-2 text-sm" required /><button type="submit" disabled={processing} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md">回复</button></form>)}</div></AdminLayout>);
}
