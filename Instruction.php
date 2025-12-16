<?php

namespace IPP\Student;

/**
 * Abstraktní třída pro všechny instrukce
 */
abstract class Instruction
{
    protected int $order;

    public function __construct(int $order)
    {
        $this->order = $order;
    }

    /**
     * Provede instrukci
     * @param Memory $memory Paměť pro práci s proměnnými
     * @throws \RuntimeException Pokud dojde k chybě při provedení instrukce
     */
    abstract public function execute(Memory $memory): void;

    /**
     * Vrátí pořadí instrukce
     */
    public function getOrder(): int
    {
        return $this->order;
    }
}
