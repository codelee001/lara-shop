<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidPaymentSignatureException extends BusinessException
{
    public function __construct(string $message = '支付签名验证失败')
    {
        parent::__construct($message);
    }
}
