<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * 业务异常基类
 * 所有业务逻辑异常继承此类，全局异常处理器会将其转为 422 响应
 */
abstract class BusinessException extends RuntimeException {}
