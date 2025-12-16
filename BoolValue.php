<?php

namespace IPP\Student;

use IPP\Core\Exception\InternalErrorException;
use IPP\Student\Instructions\BlockInstruction;

/**
 * Třída pro logické hodnoty
 */
class BoolValue extends Value
{
    private bool $value;
    private Memory $memory;

    public function __construct(bool $value, Memory $memory)
    {
        $this->value = $value;
        $this->memory = $memory;
    }

    public function toString(): string
    {
        return $this->value ? "true" : "false";
    }

    public function toInt(): int
    {
        return $this->value ? 1 : 0;
    }

    public function toBool(): bool
    {
        return $this->value;
    }

    public function equals(Value $other): bool
    {
        if ($other instanceof BoolValue) {
            return $this->value === $other->value;
        }
        return false;
    }

    public function getValue(): bool
    {
        return $this->value;
    }

    public function getType(): string
    {
        return 'Bool';
    }

    /**
     * @param string $selector
     * @param array<int, Value|BlockInstruction> $args
     * @return Value
     * @throws InternalErrorException
     */
    public function send(string $selector, array $args): Value
    {
        if ($selector === 'asString') {
            if (count($args) !== 0) {
                throw new InternalErrorException("Method asString expects no arguments");
            }
            return new StringValue($this->toString());
        }
        if ($selector === 'ifTrue:ifFalse:') {
            if (count($args) !== 2) {
                throw new InternalErrorException("Method ifTrue:ifFalse: expects 2 arguments");
            }
            $trueBlock = $args[0];
            $falseBlock = $args[1];
            if (!($trueBlock instanceof BlockInstruction) || !($falseBlock instanceof BlockInstruction)) {
                throw new InternalErrorException("Method ifTrue:ifFalse: expects block arguments");
            }
            if ($this->value) {
                $trueBlock->execute($this->memory);
            } else {
                $falseBlock->execute($this->memory);
            }
            return $this;
        }
        if ($selector === 'ifTrue:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method ifTrue: expects 1 argument");
            }
            $block = $args[0];
            if (!($block instanceof BlockInstruction)) {
                throw new InternalErrorException("Method ifTrue: expects block argument");
            }
            if ($this->value) {
                $block->execute($this->memory);
            }
            return $this;
        }
        if ($selector === 'ifFalse:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method ifFalse: expects 1 argument");
            }
            $block = $args[0];
            if (!($block instanceof BlockInstruction)) {
                throw new InternalErrorException("Method ifFalse: expects block argument");
            }
            if (!$this->value) {
                $block->execute($this->memory);
            }
            return $this;
        }
        throw new InternalErrorException("Unsupported selector: $selector");
    }
}
