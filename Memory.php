<?php

namespace IPP\Student;

use IPP\Core\Exception\InternalErrorException;
use IPP\Core\AbstractInterpreter;

/**
 * Třída pro správu proměnných
 */
class Memory
{
    /** @var array<string, Value> */
    private array $variables = [];
    private ?Value $self = null;
    private ?AbstractInterpreter $interpreter = null;

    /**
     * Nastaví hodnotu proměnné
     * @param string $name Název proměnné
     * @param Value $value Hodnota
     */
    public function setVariable(string $name, Value $value): void
    {
        $this->variables[$name] = $value;
    }

    /**
     * Získá hodnotu proměnné
     * @param string $name Název proměnné
     * @return Value Hodnota proměnné
     * @throws InternalErrorException Pokud proměnná není definována
     */
    public function getVariable(string $name): Value
    {
        if ($name === 'self') {
            if ($this->self === null) {
                throw new InternalErrorException("Variable self is not defined");
            }
            return $this->self;
        }
        if ($name === 'super') {
            if ($this->self === null) {
                throw new InternalErrorException("Variable self is not defined");
            }
            if (!($this->self instanceof ObjectValue)) {
                throw new InternalErrorException("Cannot use super with non-object value");
            }
            return $this->self->getSuper();
        }
        if (!isset($this->variables[$name])) {
            throw new InternalErrorException("Variable $name is not defined");
        }
        return $this->variables[$name];
    }

    /**
     * Nastaví hodnotu proměnné self
     * @param Value $value Hodnota
     */
    public function setSelf(Value $value): void
    {
        $this->self = $value;
    }

    /**
     * Nastaví interpreter
     * @param AbstractInterpreter $interpreter Interpreter
     */
    public function setInterpreter(AbstractInterpreter $interpreter): void
    {
        $this->interpreter = $interpreter;
    }

    /**
     * Získá interpreter
     * @return AbstractInterpreter Interpreter
     * @throws InternalErrorException Pokud interpreter není nastaven
     */
    public function getInterpreter(): AbstractInterpreter
    {
        if ($this->interpreter === null) {
            throw new InternalErrorException("Interpreter is not set");
        }
        return $this->interpreter;
    }
}
