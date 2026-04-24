<?php

declare(strict_types=1);

namespace App\Exceptions;

final class OrderAlreadyPaidException extends BusinessException
{
    public function __construct(string $message = '订单已支付，请勿重复操作')
    {
        parent::__construct($message);
    }
}
