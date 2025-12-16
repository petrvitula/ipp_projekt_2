<?php

namespace IPP\Student\Instructions;

use IPP\Student\Instruction;
use IPP\Student\Memory;
use IPP\Student\Value;
use IPP\Student\VariableValue;

class AssignInstruction extends Instruction
{
    private string $varName;
    private Value $value;

    public function __construct(int $order, string $varName, Value $value)
    {
        parent::__construct($order);
        $this->varName = $varName;
        $this->value = $value;
    }

    public function execute(Memory $memory): void
    {
        $value = $this->value;
        // Pokud je hodnota proměnná, získáme její hodnotu z paměti
        if ($value instanceof VariableValue) {
            $value = $memory->getVariable($value->getValue());
        }
        $memory->setVariable($this->varName, $value);
    }
}
