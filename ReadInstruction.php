<?php

namespace IPP\Student\Instructions;

use IPP\Student\Instruction;
use IPP\Student\Memory;
use IPP\Student\Value;
use IPP\Student\StringValue;
use IPP\Student\VariableValue;
use IPP\Core\AbstractInterpreter;
use IPP\Core\Interface\InputReader;

class ReadInstruction extends Instruction
{
    private string $varName;

    public function __construct(int $order, string $varName)
    {
        parent::__construct($order);
        $this->varName = $varName;
    }

    public function execute(Memory $memory): void
    {
        // Get the interpreter from memory
        $interpreter = $memory->getInterpreter();

        // Use reflection to access protected input property
        $reflection = new \ReflectionClass($interpreter);
        $inputProperty = $reflection->getProperty('input');
        $inputProperty->setAccessible(true);
        $input = $inputProperty->getValue($interpreter);

        if (!$input instanceof InputReader) {
            throw new \RuntimeException("Input must be an instance of InputReader");
        }

        // Read a line from input
        $inputString = $input->readString();
        if ($inputString === null) {
            throw new \RuntimeException("Failed to read input");
        }

        // Create a new StringValue with the read input
        $value = new StringValue($inputString);

        // Store the value in the variable
        $memory->setVariable($this->varName, $value);
    }
}
