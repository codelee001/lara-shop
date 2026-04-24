interface Props { columns: string[]; rows: any[][]; }
export default function OrderTable({ columns, rows }: Props) {
    return (
        <div className="overflow-x-auto"><table className="w-full text-sm"><thead className="bg-gray-50 text-gray-600"><tr>{columns.map((col, i) => <th key={i} className="px-4 py-3 text-left">{col}</th>)}</tr></thead><tbody className="divide-y divide-gray-100">{rows.map((row, i) => (<tr key={i} className="hover:bg-gray-50">{row.map((cell, j) => <td key={j} className="px-4 py-3">{cell}</td>)}</tr>))}</tbody></table></div>
    );
}
