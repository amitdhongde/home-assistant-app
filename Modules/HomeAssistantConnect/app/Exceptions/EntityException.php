<?php

namespace Modules\HomeAssistantConnect\Exceptions;

final class EntityException extends HomeAssistantConnectException
{
    public function __construct(
        string $message = 'Home Assistant rejected the entity request.',
        ?\Throwable $previous = null,
    ) {
        parent::__construct(400, $message, $previous);
    }
}
