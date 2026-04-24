<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\ApiSupplier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class SendSupplierAlertNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly ApiSupplier $supplier,
    ) {}

    public function handle(): void
    {
        Log::warning('API 供应商连续失败告警', [
            'supplier_id'   => $this->supplier->id,
            'supplier_name' => $this->supplier->name,
            'fail_count'    => $this->supplier->fail_count,
            'fail_threshold'=> $this->supplier->fail_threshold,
        ]);

        // TODO: 发送邮件/短信通知超级管理员
        // Mail::to(config('mail.admin'))->send(new SupplierAlertMail($this->supplier));
    }
}
