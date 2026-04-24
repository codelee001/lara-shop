interface Props { order_id: number; user: { id: number; name: string }; }
export default function UserBalanceAdjustModal({ onClose, userId }: { onClose: () => void; userId: number }) {
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div className="bg-white rounded-lg p-6 w-full max-w-sm shadow-xl">
                <h2 className="font-semibold text-gray-900 mb-4">调整余额</h2>
                <p className="text-sm text-gray-500 mb-4">用户 ID: {userId}</p>
                <button onClick={onClose} className="w-full py-2 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">关闭</button>
            </div>
        </div>
    );
}
