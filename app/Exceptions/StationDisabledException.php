<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StationDisabledException extends BusinessException
{
    public function __construct(string $message = '当前站点已停用')
    {
        parent::__construct($message);
    }
}
