<?php

namespace IPP\Student;

use IPP\Core\Exception\InternalErrorException;

/**
 * Třída pro celočíselné hodnoty
 */
class IntegerValue extends Value
{
    private int $value;
    private Memory $memory;

    public function __construct(int $value, Memory $memory)
    {
        $this->value = $value;
        $this->memory = $memory;
    }

    public function toString(): string
    {
        return (string)$this->value;
    }

    public function toInt(): int
    {
        return $this->value;
    }

    public function toBool(): bool
    {
        return $this->value !== 0;
    }

    public function equals(Value $other): bool
    {
        return $other instanceof IntegerValue && $this->value === $other->value;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function getType(): string
    {
        return 'Integer';
    }

    public function send(string $selector, array $args): Value
    {
        if ($selector === 'asString') {
            if (count($args) !== 0) {
                throw new InternalErrorException("Method asString expects no arguments");
            }
            return new StringValue($this->toString());
        }
        if ($selector === 'from:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method from: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method from: expects integer argument");
            }
            return new IntegerValue($arg->toInt(), $this->memory);
        }
        if ($selector === 'equalTo:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method equalTo: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method equalTo: expects integer argument");
            }
            return new BoolValue($this->value === $arg->toInt(), $this->memory);
        }
        if ($selector === 'plus:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method plus: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method plus: expects integer argument");
            }
            return new IntegerValue($this->value + $arg->toInt(), $this->memory);
        }
        if ($selector === 'minus:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method minus: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method minus: expects integer argument");
            }
            return new IntegerValue($this->value - $arg->toInt(), $this->memory);
        }
        if ($selector === 'multiplyBy:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method multiplyBy: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method multiplyBy: expects integer argument");
            }
            return new IntegerValue($this->value * $arg->toInt(), $this->memory);
        }
        if ($selector === 'divBy:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method divBy: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method divBy: expects integer argument");
            }
            $divisor = $arg->toInt();
            if ($divisor === 0) {
                throw new InternalErrorException("Division by zero");
            }
            return new IntegerValue((int)($this->value / $divisor), $this->memory);
        }
        if ($selector === 'print') {
            echo $this->toString();
            return $this;
        }
        if ($selector === 'value:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method value: expects 1 argument");
            }
            return $this;
        }
        if ($selector === 'greaterThan:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method greaterThan: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method greaterThan: expects integer argument");
            }
            return new BoolValue($this->value > $arg->toInt(), $this->memory);
        }
        if ($selector === 'ifTrue:ifFalse:') {
            if (count($args) !== 2) {
                throw new InternalErrorException("Method ifTrue:ifFalse: expects 2 arguments");
            }
            if ($this->value > 0) {
                $arg = $args[0];
                if ($arg instanceof StringValue) {
                    echo $arg->toString() . "\n";
                }
                return $arg;
            } else {
                $arg = $args[1];
                if ($arg instanceof StringValue) {
                    echo $arg->toString() . "\n";
                }
                return $arg;
            }
        }
        throw new InternalErrorException("Unsupported selector: $selector");
    }
}
