<?php

declare(strict_types=1);

namespace App\Exceptions;

final class PluginExecutionException extends BusinessException
{
    public function __construct(string $message = '插件执行异常')
    {
        parent::__construct($message);
    }
}
