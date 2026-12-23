<?php

declare(strict_types=1);

namespace App\Report;

use App\Library;

/**
 * A group of calls made on one of the library's classes.
 */
final class Section
{
    /** @var list<Row> */
    private array $rows = [];

    /**
     * @param string $className The library class being shown, without its namespace
     * @param string $object The variable that holds the instance, e.g. '$phoneUtil'
     * @param string $setup PHP source that creates that variable, or an empty string
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $className,
        public readonly string $object,
        public readonly string $setup = '',
    ) {}

    /**
     * Records a call on this section's object.
     *
     * @param string $arguments The arguments as PHP source
     */
    public function add(string $method, string $arguments, mixed $value, string $note = ''): self
    {
        return $this->addCallOn($this->object, $this->className, $method, $arguments, $value, $note);
    }

    /**
     * Records a call on some other object, for sections that draw on more than one class.
     */
    public function addCallOn(
        string $object,
        string $className,
        string $method,
        string $arguments,
        mixed $value,
        string $note = '',
    ): self {
        $this->rows[] = new Row(
            $object,
            $method,
            $arguments,
            $value,
            Library::methodDocsUrl($className, $method),
            $note,
        );

        return $this;
    }

    /**
     * @return list<Row>
     */
    public function rows(): array
    {
        return $this->rows;
    }

    public function docsUrl(): ?string
    {
        return Library::docsUrl($this->className);
    }
}
