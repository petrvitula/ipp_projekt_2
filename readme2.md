Implementační dokumentace k 2. úloze do IPP 2024/2025
Jméno a příjmení: Petr Vitula
Login: xvitulp00

## Architektura interpretu

Interpret je implementován jako objektově orientovaný systém s jasnou separací zodpovědností mezi jednotlivými komponentami. Hlavní třídou je `Interpreter`, která koordinuje celý proces interpretace a spravuje běh programu.

### Hlavní komponenty

1. **Interpreter** - Hlavní třída zodpovědná za:
   - Načítání a validaci XML vstupu
   - Správu běhu programu
   - Koordinaci mezi ostatními komponentami
   - Zpracování chyb a jejich reportování

2. **Memory** - Správa proměnných programu:
   - Udržování asociativního pole proměnných
   - Správa speciální proměnné `self` pro přístup k aktuálnímu objektu
   - Správa speciální proměnné `super` pro přístup k nadřazené třídě
   - Poskytuje rozhraní pro práci s proměnnými (get/set)

3. **Value Hierarchy** - Systém pro reprezentaci hodnot:
   - `Value` - abstraktní základní třída
   - `IntegerValue` - celočíselné hodnoty
   - `StringValue` - řetězcové hodnoty
   - `BoolValue` - logické hodnoty
   - `ObjectValue` - objekty
   - `VariableValue` - reference na proměnné

4. **Instruction System**:
   - `Instruction` - abstraktní základní třída pro instrukce
   - `InstructionFactory` - továrna pro vytváření instancí instrukcí
   - Konkrétní implementace instrukcí v adresáři Instructions

### Implementační detaily

#### Zpracování XML

XML dokument je načítán pomocí DOM parseru a validován proti specifikaci. Program musí obsahovat třídu `Main`, která je vstupním bodem programu. Instrukce jsou prováděny přímo z kořenového elementu programu.

#### Správa paměti

Paměť je implementována jako třída `Memory`, která:
- Udržuje asociativní pole pro ukládání proměnných
- Spravuje speciální proměnné `self` a `super` pro práci s objekty
- Poskytuje základní rozhraní pro práci s proměnnými

#### Systém hodnot

Hodnoty jsou implementovány jako hierarchie tříd s polymorfním chováním:
- Každý typ hodnoty implementuje potřebné operace
- Podporovány jsou automatické konverze mezi typy
- Reference na proměnné jsou řešeny pomocí `VariableValue`

#### Instrukce

Instrukce jsou implementovány jako samostatné třídy:
- Každá instrukce dědí z abstraktní třídy `Instruction`
- Instrukce jsou vytvářeny pomocí `InstructionFactory` na základě XML
- Podporované instrukce zahrnují:
  - Základní aritmetické operace
  - Logické operace
  - Práce s proměnnými
  - Řízení toku programu
  - Vstup/výstup operace

### Způsob řešení

1. **Načtení a validace**:
   - XML je načteno a validováno
   - Kontroluje se existence třídy `Main` a `run`

2. **Inicializace**:
   - Vytvoření instance `Memory`
   - Nastavení výchozího stavu
   - Nastavení instance třídy `Main` jako hodnoty proměnné `self`

3. **Interpretace**:
   - Instrukce jsou načítány a vytvářeny pomocí `InstructionFactory`
   - Instrukce jsou prováděny v pořadí podle jejich order atributu
   - Každá instrukce pracuje s pamětí a může měnit stav programu

4. **Chybové stavy**:
   - Implementováno robustní zachytávání a reportování chyb
   - Chyby jsou reportovány na stderr s popisným textem
   - Program ukončuje běh s příslušným návratovým kódem

### UML Diagram

```mermaid
classDiagram
    class Interpreter {
        -Memory memory
        -DOMDocument dom
        +execute() int
        -executeInstructions(DOMElement) void
    }
    
    class Memory {
        -variables: array<string, Value>
        -self: Value
        -interpreter: AbstractInterpreter
        +setVariable(string, Value) void
        +getVariable(string) Value
        +setSelf(Value) void
        +setInterpreter(AbstractInterpreter) void
        +getInterpreter() AbstractInterpreter
    }
    
    class Value {
        <<abstract>>
        +getType() string
        +toString() string
    }
    
    class IntegerValue {
        -value: int
    }
    
    class StringValue {
        -value: string
    }
    
    class BoolValue {
        -value: bool
    }
    
    class ObjectValue {
        -class: DOMElement
    }
    
    class VariableValue {
        -name: string
    }
    
    class Instruction {
        <<abstract>>
        +execute(Memory) void
    }
    
    class InstructionFactory {
        +createFromXml(DOMElement, Memory) Instruction
    }
    
    Interpreter --> Memory
    Memory --> Value
    Value <|-- IntegerValue
    Value <|-- StringValue
    Value <|-- BoolValue
    Value <|-- ObjectValue
    Value <|-- VariableValue
    Instruction <|-- BlockInstruction
    Instruction <|-- SendInstruction
    Instruction <|-- ReadInstruction
    Instruction <|-- AssignInstruction
    InstructionFactory --> Instruction
```

### Poznámky k implementaci

- Systém je navržen s důrazem na rozšiřitelnost
- Nové typy hodnot a instrukce lze přidat s minimálními změnami existujícího kódu
- Robustní ošetření chybových stavů
- Čistá objektová architektura s jasnou separací zodpovědností 