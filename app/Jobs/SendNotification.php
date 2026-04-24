<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class SendNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private readonly User   $user,
        private readonly string $title,
        private readonly string $content,
        private readonly ?Order $order = null,
    ) {}

    public function handle(): void
    {
        // 站内通知：写入 gm_messages 表（后续任务实现）
        // 邮件通知：若用户有邮箱则发送
        Log::info('发送通知', [
            'user_id' => $this->user->id,
            'title'   => $this->title,
            'order'   => $this->order?->order_no,
        ]);
    }
}
