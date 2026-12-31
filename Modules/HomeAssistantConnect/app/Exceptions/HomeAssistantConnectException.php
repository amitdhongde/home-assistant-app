<?php

namespace Modules\HomeAssistantConnect\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class HomeAssistantConnectException extends HttpException
{
    public function __construct(
        int $statusCode,
        string $message = '',
        ?Throwable $previous = null,
        array $headers = [],
        int $code = 0,
    ) {
        parent::__construct($statusCode, $message, $previous, $headers, $code);
    }
}
