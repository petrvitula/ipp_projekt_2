<?php

namespace IPP\Student\Instructions;

use IPP\Student\Instruction;
use IPP\Student\Memory;
use IPP\Student\Value;
use IPP\Student\IntegerValue;
use IPP\Core\Exception\InternalErrorException;

class BlockInstruction extends Instruction
{
    private int $arity;
    /** @var array<int, Instruction> */
    private array $instructions;
    /** @var array<string, Value|null> */
    private array $parameters;

    /**
     * @param int $order Pořadí instrukce
     * @param int $arity Arita bloku
     * @param array<int, Instruction> $instructions Instrukce v bloku
     * @param array<string, Value|null> $parameters Parametry bloku
     */
    public function __construct(int $order, int $arity, array $instructions, array $parameters = [])
    {
        parent::__construct($order);
        $this->arity = $arity;
        $this->instructions = $instructions;
        $this->parameters = $parameters;
    }

    public function execute(Memory $memory): void
    {
        // Nastavit parametry do paměti
        foreach ($this->parameters as $name => $value) {
            if ($value !== null) {
                $memory->setVariable($name, $value);
            }
        }

        // Provedení instrukcí v bloku
        $lastResult = null;
        foreach ($this->instructions as $instruction) {
            $instruction->execute($memory);
            // Store the result in _ variable
            try {
                $result = $memory->getVariable('result');
                $memory->setVariable('_', $result);
                $lastResult = $result;
            } catch (InternalErrorException $e) {
                // If no result, try to get the last value from the instruction
                try {
                    $lastValue = $memory->getVariable('_');
                    $memory->setVariable('_', $lastValue);
                    $lastResult = $lastValue;
                } catch (InternalErrorException $e) {
                    // If _ is not set, ignore
                }
            }
        }

        // Set the final result
        if ($lastResult !== null) {
            $memory->setVariable('result', $lastResult);
        } else {
            // If no result was set, set it to 0
            $memory->setVariable('result', new IntegerValue(0, $memory));
        }
    }

    public function getArity(): int
    {
        return $this->arity;
    }

    /**
     * @return array<string, Value|null>
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }
}
