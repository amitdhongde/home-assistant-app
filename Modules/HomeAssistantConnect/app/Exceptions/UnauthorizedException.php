<?php

namespace Modules\HomeAssistantConnect\Exceptions;

final class UnauthorizedException extends HomeAssistantConnectException
{
    public function __construct(
        string $message = 'Home Assistant REST access is unauthorized.',
        ?\Throwable $previous = null,
    ) {
        parent::__construct(401, $message, $previous);
    }
}
