<?php

declare(strict_types=1);

namespace App\Report;

/**
 * One method call and what it returned.
 */
final class Row
{
    /**
     * @param string $object The variable the method was called on, e.g. '$phoneUtil'
     * @param string $arguments The arguments as PHP source, e.g. "$number, 'GB'"
     * @param mixed $value Anything App\View\value_kind() knows
     * @param string $note Plain text shown next to the value, for results that need decoding
     */
    public function __construct(
        public readonly string $object,
        public readonly string $method,
        public readonly string $arguments,
        public readonly mixed $value,
        public readonly ?string $docsUrl = null,
        public readonly string $note = '',
    ) {}

    /**
     * The call as it would be written in PHP.
     */
    public function call(): string
    {
        return $this->object . '->' . $this->method . '(' . $this->arguments . ')';
    }
}
