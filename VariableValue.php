<?php

namespace IPP\Student;

use IPP\Core\Exception\InternalErrorException;

class VariableValue extends Value
{
    private string $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function toString(): string
    {
        return $this->name;
    }

    public function toInt(): int
    {
        throw new InternalErrorException("Cannot convert variable reference to integer");
    }

    public function toBool(): bool
    {
        return true;
    }

    public function equals(Value $other): bool
    {
        return $other instanceof VariableValue && $this->name === $other->name;
    }

    public function getValue(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return 'Variable';
    }

    public function send(string $selector, array $args): Value
    {
        throw new InternalErrorException("Cannot send messages to variable references");
    }
}
