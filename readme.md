# DASM - Custom CPU Assembler Tool Set

<strong>A PHP-based assembler, built primarily for use with a custom processor architecture developed in hneemann/Digital.  It includes an expression evaluator, microcode generator, and documentation tool, along with
a software-based CPU emulator.</strong>

DASM processes custom assembly source files, resolves labels and addressing modes, generates encoded machine code, and produces the binary, Intel HEX, and listing files that can be used within Digital.

## Features

- Custom assembly language parsing
- Global labels, local labels, imports, sections, and directives
- 16-bit and 32-bit ROM support
- Intel HEX and raw binary output
- Assembly listing and symbol table generation
- Console hex dumps
- Interactive math expression interpreter
- Microcode generation
- Custom CPU Emulator - Test Fixture
- VS Code syntax and hover extensions
- Digital Logic `.dig` project fixtures - github/hneemann/Digital
- ASM Example Files - including a BASIC Interpreter and instruction set validation

## Requirements

- PHP 8.5 or newer
- Composer
- WSL for building a standalone executable on Windows
- Windows, Linux, or macOS for source use

## Installation

Clone and install the PHP dependencies:

```bash
git clone https://github.com/dclindner/Assembler.git
cd Assembler
composer install
```

Verify that the CLI starts:

```bash
php assembler --help
```

## Quick Start

Assemble an example source file:

```bash
php assembler asm tests/Files/asm/Dmon/dmon_main.asm
```

Generate all common output formats:

```bash
php assembler asm tests/Files/asm/Dmon/dmon_main.asm \
  --O \
  --P \
  --H \
  --R \
  --S
```

For a raw hex dump:

```bash
php assembler asm tests/Files/asm/Dmon/dmon_main.asm --H --W
```

## CLI Commands

| Command | Description |
|---|---|
| `asm {filename}` | Assemble a source file |
| `calc` | Start the interactive expression calculator |
| `micro {output} [romsize] [romwidth]` | Generate microcode ROM files |
| `doc` | Build documentation definitions |
| `app:build` | Build the standalone application |

Run a command with `--help` for complete options:

```bash
php assembler asm --help
```

### Assembly Options

| Option | Purpose |
|---|---|
| `--O`, `--output` | Produce binary and Intel HEX output |
| `--P`, `--printout` | Produce an assembly `.lst` file |
| `--H`, `--hexdump` | Print a console hex dump |
| `--W`, `--raw` | Print addresses without values in the hex dump |
| `--D`, `--debug` | Enable debug output |
| `--R`, `--print_results` | Display assembly results |
| `--S`, `--source` | Include source-listing output |

## Assembly Example

```asm
//
// DMON - Basic Monitor
//
.extern irq0Service, outStr
.extern processCommandInput, clearKbdBuffer, getChar, clearComBuffer, clearScreen

.origin 0x0000					// Sets base address for origin of program section.

.rodata auto						// Sets base address for READ ONLY DATA section.

.code 0x0000						// Sets address for this code block. The CPU default PC address.
	jmp init


// Boot Base Registers
.code 0x0020						// Sets address for this code block.
init:
	load SP, stack					// Set-up Stack Pointers
	load SBP, stack
	load Cx, irq0Service			// Set Interrupt Service Routine for IRQ0
	store [irq0], Cx
	jsr clearKbdBuffer
	jsr clearComBuffer
	jsr clearRegisters
	jsr clearScreen
	scr #0x0001						// Enable GIE
	jmp start

// Program Begins Here
.code 0x0200						// Sets address for this code block.
start:
	load Ax, bootMsg
	jsr outStr

outPrompt:
	load Ax, prompt
	jsr outStr

waitForKbdInput:
	jsr getChar
	cmp Ax, #0						// 0 = no character, otherwise character available
	jeq waitForKbdInput

gotKbdData:
	jsr processCommandInput
	cmp Ax, #1						// Command Processed
	jeq outPrompt
	jmp waitForKbdInput

error::
	halt

clearRegisters:
	xor Ax, Ax
	load Bx, Ax
	load Cx, Bx
	load Dx, Cx
	load Ex, Dx
	load Fx, Ex
	load TD, Fx
	load Ix, TD
	rsr

.include ./tests/Files/asm/Dmon/keyboard.asm
.include ./tests/Files/asm/Dmon/tty.asm
.include ./tests/Files/asm/Dmon/command.asm
.include ./tests/Files/asm/Dmon/definitions.asm

.section .rodata					// The following block is placed in .rodata.
	bootMsg		DS	"*----------------", 0x0a, "* DMON v0.0.1", 0x0a, "*----------------", 0x0a, 0x00
	prompt		DS	"> ", 0x00
	kbdOVFMsg	DS	"Kbd Buffer Full...", 0x0a, 0x00
	comProMsg	DS	0x0a, "Executing Command: ", 0x00
.end
```

## Instruction Set
The current instruction set includes the following 53 mnemonics:

| Group | Instructions |
|---|---|
| `Jump` | jmp, jeq, jne, jlt, jge, jgt, jle, jneg, jpos, jovf, jno, jc, jnc, jb, jnb, jz, jnz |
| `Load/store` | load, loadi, store, storei |
| `Data movement` | swap |
| `Arithmetic` | add, sub, mul, div, inc, dec, adc, sbb |
| `Logic and shifts` | and, or, xor, not, rol, ror, shl, shr |
| `Comparison` | cmp |
| `Flags` | clc, stc, ldf, stf |
| `Control registers` | lcr, scr |
| `Stack and calls` | push, pop, jsr, rsr |
| `Interrupts` | int, rti |
| `System` | nop, halt |

This instruction set is also supported by the CPU Emulator, provided as a test fixture.

## Generated Files

Depending on the selected options, assembly may produce:

| File | Description |
|---|---|
| `*.bin` | 16-bit little-endian binary image |
| `*.hex` | Intel HEX representation |
| `*.lst` | Assembly listing and symbol table |
| `*.src` | Assembly Source listing |
| Console output | Parsing, resolving, encoding, and hex information |

Output files are written beside the source file.

## Interactive Calculator

Start the calculator:

```bash
php assembler calc
```

The calculator supports integer, hexadecimal, octal, and binary expression modes. Enter `q` to exit.

```text
calc> B(0x100 + 32) / 16
0b00010010

calc> EX0x0100 | 0x002f
(256 | 47) = 0x012f
```

## Microcode Generation

Generate microcode into an existing output directory in a format that can be easily uploaded into Digital (i.e. ROM memory):

```bash
php assembler micro tests/Files/roms 2048 32
```

Supported ROM widths are `16` and `32` bits. The ROM block size must be a multiple of `256`.

```bash
php assembler micro tests/Files/roms 2048 32 --P --H --D
```
The microcode is built off of an instruction definition file, identifying CPU actions during each processor step of execution.

## Building the Executable

The project uses Laravel Zero and Box.

On Windows, build through WSL:

```bash
wsl php assembler app:build
```

The build workflow and configuration are defined by `build.txt` and `box.json`.

## Testing

Run all configured tests and quality checks:

```bash
composer test
```

Run individual checks:

```bash
composer test:lint
composer test:unit
composer test:types
composer test:type-coverage
composer test:refactor
```

Tests are located in `tests/`.

## Project Structure

```text
app/
  Assembler/       Parsing, resolving, encoding, and output
  Commands/        CLI command implementations
  Interpreter/     Expression lexer, parser, and interpreter
  Microcode/       ROM and control-word generation
  Documentor/      Documentation builder
  Services/        Service helpers
tests/
  Datasets/        Validated Test Data
  Feature/         End-to-end assembler tests
  Files/           Assembly fixtures and Digital Logic projects
  Helpers/         Test Fixtures
  Unit/            Component tests
.vscode/
  extensions/      Local VS Code language extensions
docs/
  outline.json     Documentation metadata
```

## Development Tools

The project includes configuration for:

- Pest
- PHPUnit
- PHPStan
- Laravel Pint
- Rector
- Type coverage
- VS Code assembly syntax support
- VS Code `.aout` syntax support
- Custom assembly hover information
- VS Code debugger support


*NOTE:  Any file ending with .aout from this project will go through a custom extension to enable vscode's syntax highlighting.*


Run the assembler with debug tracing:\
*(This will create a file that contains all debug messages that occur during assembly.)*

```bash
php assembler asm ./tests/Files/asm/Dmon/dmon_main.asm -O -P -D | tee ./tests/Files/asm/Dmon/assembly.aout
```

Output results tracing:\
*(This will create a file that conveys detailed results of each phase of assembly.)*

```bash
php assembler asm ./tests/Files/asm/Dmon/dmon_main.asm -O -P -R | tee ./tests/Files/asm/Dmon/assembly.aout
```


## License

This project is open-source software licensed under the [MIT License](license.md).