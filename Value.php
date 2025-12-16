<?php

namespace IPP\Student;

use IPP\Core\Exception\InternalErrorException;

/**
 * Abstraktní třída pro všechny hodnoty v jazyce SOL25
 */
abstract class Value
{
    /**
     * Vrátí hodnotu jako řetězec pro výstup
     */
    abstract public function toString(): string;

    /**
     * Vrátí hodnotu jako integer
     * @throws InternalErrorException Pokud není možné převést na integer
     */
    abstract public function toInt(): int;

    /**
     * Vrátí hodnotu jako boolean
     * @throws InternalErrorException Pokud není možné převést na boolean
     */
    abstract public function toBool(): bool;

    /**
     * Porovná hodnotu s jinou hodnotou
     * @throws InternalErrorException Pokud není možné porovnat
     */
    abstract public function equals(Value $other): bool;

    abstract public function getType(): string;
    abstract public function getValue(): mixed;

    public function asString(): Value
    {
        return new StringValue($this->toString());
    }

    /**
     * Pošle zprávu objektu
     * @param string $selector Selektor zprávy
     * @param array<int, Value> $args Argumenty zprávy
     * @return Value Výsledek zprávy
     */
    public function send(string $selector, array $args): Value
    {
        throw new \RuntimeException("Cannot send message to primitive value");
    }
}
