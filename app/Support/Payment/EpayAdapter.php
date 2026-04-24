<?php

declare(strict_types=1);

namespace App\Support\Payment;

use Illuminate\Support\Facades\Log;

/**
 * 易支付适配器（兼容大多数第三方聚合支付平台）
 */
final class EpayAdapter implements PaymentAdapterInterface
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly string $pid,
        private readonly string $key,
    ) {}

    public function getChannel(): string
    {
        return 'epay';
    }

    /**
     * 生成支付跳转链接
     *
     * @param  string  $payType  alipay | wxpay | qqpay
     */
    public function buildPaymentUrl(
        string $orderNo,
        string $amount,
        string $subject,
        string $notifyUrl,
        string $returnUrl,
        string $payType = 'alipay',
    ): string {
        $params = [
            'pid'          => $this->pid,
            'type'         => $payType,
            'out_trade_no' => $orderNo,
            'notify_url'   => $notifyUrl,
            'return_url'   => $returnUrl,
            'name'         => $subject,
            'money'        => $amount,
        ];

        ksort($params);
        $signStr         = http_build_query($params) . $this->key;
        $params['sign']      = md5($signStr);
        $params['sign_type'] = 'MD5';

        return rtrim($this->apiUrl, '/') . '/submit.php?' . http_build_query($params);
    }

    /**
     * 验证异步回调签名
     * 使用 hash_equals 防止时序攻击
     */
    public function verifyCallback(array $params): bool
    {
        $receivedSign = $params['sign'] ?? '';

        // 移除签名字段
        unset($params['sign'], $params['sign_type']);

        // 过滤空值
        $params = array_filter($params, fn ($v) => $v !== '' && $v !== null);

        ksort($params);
        $signStr      = http_build_query($params) . $this->key;
        $expectedSign = md5($signStr);

        $isValid = hash_equals($expectedSign, $receivedSign);

        if (! $isValid) {
            try {
                \Illuminate\Support\Facades\Log::channel('security')->warning('易支付回调签名验证失败', [
                    'expected' => $expectedSign,
                    'received' => $receivedSign,
                ]);
            } catch (\Throwable) {
                // Unit 测试环境无 Facade，忽略日志错误
            }
        }

        return $isValid;
    }

    /**
     * 解析回调数据
     */
    public function parseCallback(array $params): CallbackResult
    {
        return new CallbackResult(
            orderNo: $params['out_trade_no'] ?? '',
            tradeNo: $params['trade_no'] ?? '',
            amount:  $params['money'] ?? '0',
            status:  ($params['trade_status'] ?? '') === 'TRADE_SUCCESS' ? 'success' : 'failed',
        );
    }
}
