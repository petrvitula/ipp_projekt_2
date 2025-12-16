<?php

namespace IPP\Student;

use IPP\Core\AbstractInterpreter;
use IPP\Core\ReturnCode;
use DOMDocument;
use DOMElement;

class Interpreter extends AbstractInterpreter
{
    private Memory $memory;
    private DOMDocument $dom;

    public function execute(): int
    {
        try {
            $this->memory = new Memory();
            $this->memory->setInterpreter($this);
            // Načtení XML dokumentu
            $this->dom = $this->source->getDOMDocument();

            // Získání kořenového elementu programu
            $program = $this->dom->documentElement;
            if ($program === null) {
                $this->stderr->writeString("Empty XML document");
                return ReturnCode::INVALID_XML_ERROR;
            }

            // Vytvoření instance třídy Main
            $mainClass = null;
            foreach ($program->getElementsByTagName('class') as $class) {
                if ($class->getAttribute('name') === 'Main') {
                    $mainClass = $class;
                    break;
                }
            }

            if ($mainClass === null) {
                $this->stderr->writeString("Class Main not found");
                return ReturnCode::PARSE_MAIN_ERROR;
            }

            // Nastavení self na instanci třídy Main
            $this->memory->setSelf(new ObjectValue($mainClass, $this->memory));

            // Provedení instrukcí
            $this->executeInstructions($program);

            return ReturnCode::OK;
        } catch (\RuntimeException $e) {
            $this->stderr->writeString($e->getMessage());
            return ReturnCode::INTERNAL_ERROR;
        } catch (\Exception $e) {
            $this->stderr->writeString($e->getMessage());
            return ReturnCode::INTERNAL_ERROR;
        }
    }

    /**
     * Provede všechny instrukce v programu
     * @param DOMElement $program Kořenový element programu
     * @throws \RuntimeException Pokud dojde k chybě při provedení instrukce
     */
    private function executeInstructions(DOMElement $program): void
    {
        // Najít třídu Main a její metodu run
        $mainClass = null;
        foreach ($program->getElementsByTagName('class') as $class) {
            if ($class->getAttribute('name') === 'Main') {
                $mainClass = $class;
                break;
            }
        }

        if ($mainClass === null) {
            throw new \RuntimeException("Class Main not found");
        }

        // Najít metodu run
        $runMethod = null;
        foreach ($mainClass->getElementsByTagName('method') as $method) {
            if ($method->getAttribute('selector') === 'run') {
                $runMethod = $method;
                break;
            }
        }

        if ($runMethod === null) {
            throw new \RuntimeException("Method run not found in Main class");
        }

        // Najít blok v metodě run
        $block = $runMethod->getElementsByTagName('block')->item(0);
        if ($block === null) {
            throw new \RuntimeException("Block not found in run method");
        }

        // Zpracovat instrukce v bloku
        $instructions = [];
        foreach ($block->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $instruction = InstructionFactory::createFromXml($node);
                if ($instruction !== null) {
                    $instructions[$instruction->getOrder()] = $instruction;
                }
            }
        }

        // Seřazení instrukcí podle pořadí
        ksort($instructions);

        // Provedení instrukcí
        foreach ($instructions as $instruction) {
            try {
                $instruction->execute($this->memory);
            } catch (\RuntimeException $e) {
                $this->stderr->writeString("Error in instruction {$instruction->getOrder()}: {$e->getMessage()}\n");
                throw $e;
            }
        }
    }
}
