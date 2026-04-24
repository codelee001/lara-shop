<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InsufficientBalanceException extends BusinessException
{
    public function __construct(string $message = '余额不足，请先充值')
    {
        parent::__construct($message);
    }
}
