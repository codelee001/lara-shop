<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InsufficientCardKeyStockException extends BusinessException
{
    public function __construct(string $message = '卡密库存不足，请联系站长补货')
    {
        parent::__construct($message);
    }
}
