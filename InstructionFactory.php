<?php

namespace IPP\Student;

use DOMElement;
use IPP\Student\Instructions\AssignInstruction;
use IPP\Student\Instructions\SendInstruction;
use IPP\Student\Instructions\BlockInstruction;
use IPP\Student\Instructions\ReadInstruction;

/**
 * Továrna pro vytváření instrukcí z XML
 */
class InstructionFactory
{
    /**
     * Vytvoří instrukci z XML elementu
     * @param DOMElement $element XML element
     * @return Instruction|null Vytvořená instrukce nebo null pro nepodporované elementy
     * @throws \RuntimeException Pokud instrukce není podporována nebo je neplatná
     */
    public static function createFromXml(DOMElement $element): ?Instruction
    {
        // Ignorovat elementy parameter
        if ($element->nodeName === 'parameter') {
            return null;
        }

        $order = (int)$element->getAttribute('order');

        // Vytvoření instrukce podle typu elementu
        return match ($element->nodeName) {
            'assign' => self::createAssignInstruction($order, $element),
            'send' => self::createSendInstruction($order, $element),
            'block' => self::createBlockInstruction($order, $element),
            default => throw new \RuntimeException("Unsupported instruction type: {$element->nodeName}"),
        };
    }

    /**
     * Vytvoří instrukci ASSIGN
     * @param int $order Pořadí instrukce
     * @param DOMElement $element XML element instrukce
     * @return Instruction Vytvořená instrukce
     */
    private static function createAssignInstruction(int $order, DOMElement $element): Instruction
    {
        $varElements = $element->getElementsByTagName('var');
        if ($varElements->length === 0) {
            throw new \RuntimeException("Missing var element in assign instruction");
        }
        $var = $varElements->item(0);
        if ($var === null) {
            throw new \RuntimeException("Invalid var element in assign instruction");
        }
        $varName = $var->getAttribute('name');

        $exprElements = $element->getElementsByTagName('expr');
        if ($exprElements->length === 0) {
            throw new \RuntimeException("Missing expr element in assign instruction");
        }
        $expr = $exprElements->item(0);
        if ($expr === null) {
            throw new \RuntimeException("Invalid expr element in assign instruction");
        }

        // Pokud je výraz send, vytvoříme SendInstruction
        $sendElements = $expr->getElementsByTagName('send');
        if ($sendElements->length > 0) {
            $send = $sendElements->item(0);
            if ($send === null) {
                throw new \RuntimeException("Invalid send element in assign instruction");
            }
            $selector = $send->getAttribute('selector');
            if ($selector === 'read') {
                // Speciální případ pro read
                return new ReadInstruction($order, $varName);
            }
            return self::createSendInstruction($order, $send);
        }

        // Jinak vytvoříme hodnotu
        $value = self::createValueFromExpr($expr);
        return new AssignInstruction($order, $varName, $value);
    }

    /**
     * Vytvoří instrukci SEND
     * @param int $order Pořadí instrukce
     * @param DOMElement $element XML element instrukce
     * @return SendInstruction Vytvořená instrukce
     */
    private static function createSendInstruction(int $order, DOMElement $element): SendInstruction
    {
        $selector = $element->getAttribute('selector');

        // Receiver je poslední expr element
        $receiver = "_tmp" . $order; // Defaultní hodnota pro receiver
        $value = null;
        $exprs = $element->getElementsByTagName('expr');
        if ($exprs->length > 0) {
            $receiverExpr = $exprs->item($exprs->length - 1);
            if ($receiverExpr === null) {
                throw new \RuntimeException("Invalid receiver expression");
            }

            $sendElements = $receiverExpr->getElementsByTagName('send');
            if ($sendElements->length > 0) {
                $send = $sendElements->item(0);
                if ($send === null) {
                    throw new \RuntimeException("Invalid send element in receiver");
                }
                // Vytvoříme instrukci pro vnořený send
                $tmpVar = "_tmp" . $order;
                $innerSend = self::createSendInstruction($order, $send);
                // Upravíme cílovou proměnnou vnitřního sendu
                $innerSend->setTargetVar($tmpVar);
                // Provedeme vnitřní send
                $memory = new Memory();
                $innerSend->execute($memory);
                // Získáme výsledek vnitřního sendu
                $value = $memory->getVariable($tmpVar);
                $receiver = $tmpVar;
            } else {
                $varElements = $receiverExpr->getElementsByTagName('var');
                if ($varElements->length > 0) {
                    $var = $varElements->item(0);
                    if ($var === null) {
                        throw new \RuntimeException("Invalid var element in receiver");
                    }
                    $receiver = $var->getAttribute('name');
                } else {
                    $value = self::createValueFromExpr($receiverExpr);
                }
            }
        }

        // Získání cílové proměnné z rodičovského assign elementu
        $parent = $element->parentNode;
        if (!$parent instanceof DOMElement) {
            throw new \RuntimeException("Send instruction must be inside an element");
        }
        if ($parent->nodeName === 'expr') {
            $parent = $parent->parentNode;
            if (!$parent instanceof DOMElement) {
                throw new \RuntimeException("Send instruction must be inside an element");
            }
        }
        if ($parent->nodeName !== 'assign') {
            throw new \RuntimeException("Send instruction must be inside an assign element");
        }

        $varElements = $parent->getElementsByTagName('var');
        if ($varElements->length === 0) {
            throw new \RuntimeException("Missing var element in assign");
        }
        $var = $varElements->item(0);
        if ($var === null) {
            throw new \RuntimeException("Invalid var element in assign");
        }
        $targetVar = $var->getAttribute('name');

        // Zpracování argumentů
        $args = [];
        $argElements = $element->getElementsByTagName('arg');
        $argArray = [];
        foreach ($argElements as $arg) {
            $argOrder = (int)$arg->getAttribute('order');
            $exprElements = $arg->getElementsByTagName('expr');
            if ($exprElements->length === 0) {
                throw new \RuntimeException("Missing expr element in arg");
            }
            $expr = $exprElements->item(0);
            if ($expr === null) {
                throw new \RuntimeException("Invalid expr element in arg");
            }

            $blockElements = $expr->getElementsByTagName('block');
            if ($blockElements->length > 0) {
                $block = $blockElements->item(0);
                if ($block === null) {
                    throw new \RuntimeException("Invalid block element in arg");
                }
                $argArray[$argOrder] = self::createBlockInstruction($order, $block);
            } else {
                $argArray[$argOrder] = self::createValueFromExpr($expr);
            }
        }
        // Seřadit argumenty podle pořadí
        ksort($argArray);
        $args = array_values($argArray);

        return new SendInstruction($order, $selector, $receiver, $args, $targetVar, $value);
    }

    /**
     * Vytvoří instrukci BLOCK
     * @param int $order Pořadí instrukce
     * @param DOMElement $element XML element instrukce
     * @return BlockInstruction Vytvořená instrukce
     */
    private static function createBlockInstruction(int $order, DOMElement $element): BlockInstruction
    {
        $arity = (int)$element->getAttribute('arity');

        // Zpracování parametrů
        $parameters = [];
        foreach ($element->getElementsByTagName('parameter') as $param) {
            $name = $param->getAttribute('name');
            $parameters[$name] = null; // Inicializace parametru jako null
        }

        $instructions = [];
        foreach ($element->childNodes as $node) {
            if ($node instanceof DOMElement && $node->nodeName !== 'parameter') {
                $instruction = self::createFromXml($node);
                // Přidat pouze ne-null instrukce
                if ($instruction !== null) {
                    $instructions[] = $instruction;
                }
            }
        }

        return new BlockInstruction($order, $arity, $instructions, $parameters);
    }

    /**
     * Vytvoří hodnotu z výrazu
     * @param DOMElement $expr XML element výrazu
     * @return Value Vytvořená hodnota
     * @throws \RuntimeException Pokud výraz není podporován
     */
    private static function createValueFromExpr(DOMElement $expr): Value
    {
        $literal = $expr->getElementsByTagName('literal')->item(0);
        if ($literal instanceof DOMElement) {
            $class = $literal->getAttribute('class');
            $value = $literal->getAttribute('value');

            return match ($class) {
                'Integer' => new IntegerValue((int)$value, new Memory()),
                'String' => new StringValue($value),
                'True' => new BoolValue(true, new Memory()),
                'False' => new BoolValue(false, new Memory()),
                'class' => new ObjectValue($literal, new Memory()),
                default => throw new \RuntimeException("Unsupported literal class: $class"),
            };
        }

        // Přidáme podporu pro proměnné ve výrazech
        $var = $expr->getElementsByTagName('var')->item(0);
        if ($var instanceof DOMElement) {
            $varName = $var->getAttribute('name');
            return new VariableValue($varName);
        }

        throw new \RuntimeException("Unsupported expression type");
    }
}
