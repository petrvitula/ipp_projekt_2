<?php

namespace IPP\Student;

use DOMElement;
use IPP\Core\Exception\InternalErrorException;
use IPP\Student\Instructions\BlockInstruction;
use IPP\Student\InstructionFactory;

class ObjectValue extends Value
{
    private DOMElement $class;
    private Memory $memory;
    /** @var array<string, Value> */
    private array $attributes = [];

    /**
     * @param DOMElement $class Třída objektu
     * @param Memory $memory Paměť
     */
    public function __construct(DOMElement $class, Memory $memory)
    {
        $this->class = $class;
        $this->memory = $memory;
    }

    public function toString(): string
    {
        return "Object";
    }

    public function toInt(): int
    {
        // Pokud je objekt celé číslo, vrátit jeho hodnotu
        if ($this->class->getAttribute('name') === 'Integer') {
            return (int)$this->class->getAttribute('value');
        }
        throw new InternalErrorException("Cannot convert object to integer");
    }

    public function toBool(): bool
    {
        return true;
    }

    public function equals(Value $other): bool
    {
        return $other === $this;
    }

    public function getValue(): DOMElement
    {
        return $this->class;
    }

    public function getType(): string
    {
        return 'Object';
    }

    public function getSuper(): Value
    {
        $parentName = $this->class->getAttribute('parent');
        if ($parentName === '') {
            throw new InternalErrorException("Class has no parent");
        }

        // Find parent class in the program
        $document = $this->class->ownerDocument;
        if ($document === null) {
            throw new InternalErrorException("Invalid document structure");
        }
        $program = $document->documentElement;
        if ($program === null) {
            throw new InternalErrorException("Invalid program structure");
        }

        foreach ($program->getElementsByTagName('class') as $class) {
            if ($class->getAttribute('name') === $parentName) {
                return new ObjectValue($class, $this->memory);
            }
        }

        throw new InternalErrorException("Parent class $parentName not found");
    }

    public function asString(): Value
    {
        return new StringValue($this->toString());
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
            if ($this->toBool()) {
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
            if ($this->toBool()) {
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
            if (!$this->toBool()) {
                $block->execute($this->memory);
            }
            return $this;
        }
        if ($selector === 'attr:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method attr: expects 1 argument");
            }
            $value = $args[0];
            if (!($value instanceof Value)) {
                throw new InternalErrorException("Method attr: expects Value argument");
            }
            $this->attributes['attr'] = $value;
            return $this;
        }
        if ($selector === 'attr') {
            if (count($args) !== 0) {
                throw new InternalErrorException("Method attr expects no arguments");
            }
            if (!isset($this->attributes['attr'])) {
                throw new InternalErrorException("Attribute not set");
            }
            return $this->attributes['attr'];
        }
        if ($selector === 'plus:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method plus: expects 1 argument");
            }
            $arg = $args[0];
            if (!($arg instanceof IntegerValue)) {
                throw new InternalErrorException("Method plus: expects integer argument");
            }
            if (isset($this->attributes['attr'])) {
                $attrValue = $this->attributes['attr'];
                if (!($attrValue instanceof IntegerValue)) {
                    throw new InternalErrorException("Cannot add to non-integer attribute");
                }
                return new IntegerValue($attrValue->toInt() + $arg->toInt(), $this->memory);
            }
            throw new InternalErrorException("Cannot perform plus: operation on object without attr");
        }
        if ($selector === 'value:') {
            if (count($args) !== 1) {
                throw new InternalErrorException("Method value: expects 1 argument");
            }
            $block = $args[0];
            if (!$block instanceof BlockInstruction) {
                throw new InternalErrorException("Method value: expects block argument");
            }
            $block->execute($this->memory);
            try {
                return $this->memory->getVariable('result');
            } catch (InternalErrorException $e) {
                return $this->memory->getVariable('_');
            }
        }

        // Check if this is a super call
        $currentSelf = $this->memory->getVariable('self');
        if ($currentSelf === $this) {
            // This is a normal method call
            foreach ($this->class->getElementsByTagName('method') as $method) {
                if ($method->getAttribute('selector') === $selector) {
                    // Získat blok metody
                    $block = $method->getElementsByTagName('block')->item(0);
                    if ($block === null) {
                        throw new InternalErrorException("Method $selector has no block");
                    }

                    // Získat parametry metody
                    $parameters = [];
                    foreach ($block->getElementsByTagName('parameter') as $param) {
                        $order = (int)$param->getAttribute('order');
                        $name = $param->getAttribute('name');
                        $parameters[$order] = $name;
                    }

                    // Kontrola počtu argumentů
                    if (count($args) !== count($parameters)) {
                        throw new InternalErrorException(
                            "Method $selector expects " . count($parameters) .
                            " arguments, got " . count($args)
                        );
                    }

                    // Seřadit argumenty podle pořadí
                    $sortedArgs = [];
                    foreach ($args as $arg) {
                        if (!($arg instanceof Value)) {
                            throw new InternalErrorException("Method $selector expects Value arguments");
                        }
                        $sortedArgs[] = $arg;
                    }

                    // Nastavit parametry v paměti podle pořadí
                    ksort($parameters); // Seřadit parametry podle pořadí
                    $i = 0;
                    foreach ($parameters as $order => $name) {
                        $this->memory->setVariable($name, $sortedArgs[$i++]);
                    }

                    // Vytvořit instrukce z bloku
                    $instructions = [];
                    foreach ($block->childNodes as $node) {
                        if ($node instanceof DOMElement && $node->nodeName !== 'parameter') {
                            $instruction = InstructionFactory::createFromXml($node);
                            if ($instruction !== null) {
                                $instructions[] = $instruction;
                            }
                        }
                    }

                    // Vytvořit BlockInstruction a provést ji
                    $blockInstruction = new BlockInstruction(0, count($parameters), $instructions);
                    $blockInstruction->execute($this->memory);

                    // Vrátit výsledek
                    try {
                        return $this->memory->getVariable('result');
                    } catch (InternalErrorException $e) {
                        return $this->memory->getVariable('_');
                    }
                }
            }
        } else {
            // This is a super call - call the parent's method
            $parent = $this->getSuper();
            if (!($parent instanceof ObjectValue)) {
                throw new InternalErrorException("Parent is not an object");
            }
            // Save the current self
            $oldSelf = $this->memory->getVariable('self');
            // Set self to the parent for the super call
            $this->memory->setSelf($parent);
            try {
                $result = $parent->send($selector, $args);
                // Restore the original self
                $this->memory->setSelf($oldSelf);
                return $result;
            } catch (\Exception $e) {
                // Restore the original self even if there's an error
                $this->memory->setSelf($oldSelf);
                throw $e;
            }
        }

        throw new InternalErrorException("Unsupported selector: $selector");
    }
}
