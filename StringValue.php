<?php

namespace IPP\Student;

use IPP\Core\Exception\InternalErrorException;

/**
 * Třída pro řetězcové hodnoty
 */
class StringValue extends Value
{
    private string $value;

    public function __construct(string $value)
    {
        $this->value = $this->processEscapeSequences($value);
    }

    private function processEscapeSequences(string $value): string
    {
        return str_replace(
            ['\\n', '\\t', '\\r', '\\"', "\\'", '\\\\'],
            ["\n", "\t", "\r", '"', "'", "\\"],
            $value
        );
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function toInt(): int
    {
        throw new InternalErrorException("Cannot convert string to integer");
    }

    public function toBool(): bool
    {
        return $this->value !== "";
    }

    public function equals(Value $other): bool
    {
        if ($other instanceof StringValue) {
            return $this->value === $other->value;
        }
        return false;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getType(): string
    {
        return 'String';
    }

    public function send(string $selector, array $args): Value
    {
        return match ($selector) {
            'print' => $this->print(),
            default => parent::send($selector, $args),
        };
    }

    private function print(): Value
    {
        echo $this->value;
        return $this;
    }
}
