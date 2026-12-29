<?php

namespace Modules\HomeAssistantConnect\Exceptions;

final class HomeAssistantConfigurationException extends HomeAssistantConnectException
{
    public function __construct(
        string $message = 'Home Assistant REST configuration is incomplete.',
        ?\Throwable $previous = null,
    ) {
        parent::__construct(500, $message, $previous);
    }
}
