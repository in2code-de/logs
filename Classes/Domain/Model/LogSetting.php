<?php

declare(strict_types=1);

namespace CoStack\Logs\Domain\Model;

class LogSetting
{
    public function __construct(
        public readonly string $name,
        public readonly string $value,
    ) {}
}
