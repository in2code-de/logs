<?php

declare(strict_types=1);

namespace CoStack\Logs\Domain\Model;

class LogSettings
{
    /**
     * @param array<LogSetting> $entries
     */
    public function __construct(
        public readonly array $entries,
    ) {}
}
