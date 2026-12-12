# DASM Custom CPU Tool Set

<p align="center">
  <strong>A PHP-based assembler, expression calculator, microcode generator, and documentation tool for custom CPU architectures.</strong>
</p>

DASM processes custom assembly source files, resolves labels and addressing modes, generates encoded machine code, and produces binary, Intel HEX, and listing files.

## Features

- Custom assembly language parsing
- Labels, local labels, imports, sections, and directives
- 16-bit and 32-bit ROM support
- Intel HEX and raw binary output
- Assembly listing and symbol table generation
- Console hex dumps
- Interactive math expression interpreter
- Microcode generation
- VS Code syntax and hover extensions
- Digital Logic `.dig` project fixtures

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
.origin 0x0000
.rodata auto
.code 0x0000

start:
    load Ax, message
    jsr printMessage
    halt

printMessage:
    load Ex, Ax
    rsr

.section .rodata
    message DS "Hello, world!", 0x0a, 0x00
.end
```

## Generated Files

Depending on the selected options, assembly may produce:

| File | Description |
|---|---|
| `*.bin` | 16-bit little-endian binary image |
| `*.hex` | Intel HEX representation |
| `*.lst` | Assembly listing and symbol table |
| Console output | Parsing, resolving, encoding, and hex information |

Output files are written beside the source file.

## Interactive Calculator

Start the calculator:

```bash
php assembler calc
```

The calculator supports integer, hexadecimal, octal, and binary expression modes. Enter `q` to exit.

```text
calc> 0x100 + 32
0x0120
```

## Microcode Generation

Generate microcode into an existing output directory:

```bash
php assembler micro tests/Files/roms 256 32
```

Supported ROM widths are `16` and `32` bits. The ROM block size must be a multiple of `256`.

```bash
php assembler micro tests/Files/roms 256 32 --P --H --D
```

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
composer test:unit
composer test:lint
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
  Services/        Intel HEX and label helpers
tests/
  Files/           Assembly fixtures and Digital Logic projects
  Feature/         End-to-end assembler tests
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

## License

No license is currently specified in `composer.json`. Add a license when publishing or distributing the project.