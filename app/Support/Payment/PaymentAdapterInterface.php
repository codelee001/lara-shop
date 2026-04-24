<?php

declare(strict_types=1);

namespace App\Support\Payment;

interface PaymentAdapterInterface
{
    /**
     * 生成支付跳转链接
     */
    public function buildPaymentUrl(
        string $orderNo,
        string $amount,
        string $subject,
        string $notifyUrl,
        string $returnUrl,
        string $payType = 'alipay',
    ): string;

    /**
     * 验证异步回调签名（时间安全比较）
     */
    public function verifyCallback(array $params): bool;

    /**
     * 解析回调数据，返回标准化结果
     */
    public function parseCallback(array $params): CallbackResult;

    /**
     * 获取渠道标识（用于路由匹配）
     */
    public function getChannel(): string;
}
