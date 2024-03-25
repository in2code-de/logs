<?php

declare(strict_types=1);

namespace CoStack\Logs\Domain\Collection;

use ArrayIterator;
use CoStack\Logs\Domain\Model\Writer;
use IteratorAggregate;

class Writers implements IteratorAggregate
{
    /** @var array<Writer> */
    protected array $writers = [];

    public function add(Writer $writerConfiguration): void
    {
        $this->writers[$writerConfiguration->uniqueIdentifier] = $writerConfiguration;
    }

    /** @return array<Writer> */
    public function getWriters(): array
    {
        return $this->writers;
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->writers);
    }

    public function get(string $writer): ?Writer
    {
        return $this->writers[$writer] ?? null;
    }
}
