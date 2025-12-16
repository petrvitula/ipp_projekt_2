<?php

namespace IPP\Student\Instructions;

use IPP\Student\Instruction;
use IPP\Student\Memory;
use IPP\Student\Value;
use IPP\Student\VariableValue;
use IPP\Student\Instructions\BlockInstruction;
use IPP\Core\Exception\InternalErrorException;

class SendInstruction extends Instruction
{
    private string $selector;
    private string $receiverVar;
    /** @var array<int, Value|BlockInstruction> */
    private array $args;
    private string $targetVar;
    private ?Value $value;

    /**
     * @param int $order Pořadí instrukce
     * @param string $selector Selektor zprávy
     * @param string $receiverVar Proměnná příjemce
     * @param array<int, Value|BlockInstruction> $args Argumenty zprávy
     * @param string $targetVar Cílová proměnná
     * @param Value|null $value Hodnota pro dočasnou proměnnou
     */
    public function __construct(
        int $order,
        string $selector,
        string $receiverVar,
        array $args,
        string $targetVar,
        ?Value $value = null
    ) {
        parent::__construct($order);
        $this->selector = $selector;
        $this->receiverVar = $receiverVar;
        $this->args = $args;
        $this->targetVar = $targetVar;
        $this->value = $value;
    }

    public function execute(Memory $memory): void
    {
        // Získání receiveru
        $receiver = null;
        if (str_starts_with($this->receiverVar, '_tmp') && $this->value !== null) {
            $receiver = $this->value;
        } else {
            $receiver = $memory->getVariable($this->receiverVar);
        }

        // Získání argumentů
        $args = [];
        foreach ($this->args as $arg) {
            if ($arg instanceof VariableValue) {
                $args[] = $memory->getVariable($arg->getValue());
            } elseif ($arg instanceof BlockInstruction) {
                // If argument is a block, execute it and get the result
                $arg->execute($memory);
                try {
                    $args[] = $memory->getVariable('result');
                } catch (InternalErrorException $e) {
                    $args[] = $memory->getVariable('_');
                }
            } else {
                $args[] = $arg;
            }
        }

        // Provedení send operace
        $result = $receiver->send($this->selector, $args);

        // Uložení výsledku
        $memory->setVariable($this->targetVar, $result);

        // Set the result for block execution
        $memory->setVariable('result', $result);
    }

    public function setTargetVar(string $targetVar): void
    {
        $this->targetVar = $targetVar;
    }
}
