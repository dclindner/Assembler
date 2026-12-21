# Digital Custom CPU Debugger (`digital-debugger`)

A Visual Studio Code Debug Adapter Protocol (DAP) extension for source-level debugging of custom assembly programs running in [hneemann/Digital](https://github.com).

Built to integrate with the **DASM** assembler (`.lst` source maps and `_16.hex` Intel HEX images) and the **Digital Debug Probe** Java plugin (`digital-debug-probe.jar`).

---

## Features

* **Zero-Hardcoding Dynamic Launch:** Automatically resolves the matching `_16.hex` (or `.hex`) and `.lst` files from whichever `.asm` file is currently open in the editor—even when debugging from an `.include` sub-module or without a `launch.json` file.
* **Multi-File Source Mapping:** Parses DASM `.lst` `[fileId:line]` annotations and symbol tables to highlight execution across main assembly files and `.include` modules.
* **Full Execution Controls:**
  * **Continue (`F5`):** Runs simulation at native speed across multi-hundred-thousand-cycle polling loops until a breakpoint or `halt` instruction is reached.
  * **Step Over (`F10`):** Steps single instructions at `Step 0` (`FETCH`) boundaries, automatically stepping over `jsr` subroutine calls.
  * **Step Into (`F11`):** Steps into `jsr` subroutines on `Step 0`.
  * **Step Out (`Shift+F11`):** Reads the caller return address from stack memory (`SP + 2`) and runs until `rsr` returns.
  * **Halt Lock:** Locks execution cleanly on `halt` instructions while keeping registers, watch expressions, and memory views live for post-mortem inspection.
* **Nested Call Stack (`JSR` / `RSR`):** Unwinds live return addresses from stack memory between `SP + 2` and `SBP`, resolving subroutine names and call-site lines in VS Code's **Call Stack** panel.
* **Watch Expressions & Editor Hover Tooltips:** Evaluates registers (`Ax`, `Al`, `SP`, `SR`), `.lst` labels/symbols (`bootMsg`, `irq0`), arithmetic/bitwise expressions (`SBP - SP`, `SR & 0x01`), and memory dereferences (`[0xfff0]`, `[Ix]`, `[SP + 2]`, `b[Ix]`) in both the **Watch** sidebar and editor hover tooltips.
* **Project-Scoped Breakpoints:** Automatically isolates active breakpoints to files belonging to the currently running `.lst` compilation while retaining saved breakpoints across project switches and restarts.
* **Live CPU Registers & Memory Map:**
  * Displays 16-bit (`PC`, `IR`, `Ax`, `Bx`, `Cx`, `Dx`, `Ex`, `Fx`, `TD`, `Ix`, `SP`, `SBP`) and 8-bit (`Al`, `Ah`, `Bl`, `Bh`, `SR`) registers in the **Variables** sidebar.
  * Exposes a **Memory Map** scope (`ROM`, `I/O`, `RAM`) and register-linked pointers for live inspection in VS Code's Hex Editor (`ms-vscode.hexeditor`).

---

## Prerequisites

1. **Digital Simulator** with:
   * `digital-debug-probe.jar` loaded under **Edit → Settings → Advanced → Java library**.
   * **Enable remote TCP control** enabled (default port `41114`).
   * `DebugProbe` wired in your top-level schematic with its `BRK` output connected to an enabled **Break** component.
2. **VS Code Hex Editor Extension** (`ms-vscode.hexeditor`) installed for viewing live ROM/RAM memory.
3. **Extension Installation:** Linked into `%USERPROFILE%\.vscode\extensions\digital-debugger` (or run via Extension Development Host).

---

## `launch.json` Configuration

With the built-in `DebugConfigurationProvider`, you no longer need to hardcode `.asm`, `.hex`, or `.lst` paths in `.vscode/launch.json`:

```json
{
    "version": "0.2.0",
    "configurations": [
        {
            "name": "Debug Active Assembly File (Digital)",
            "type": "digital-cpu",
            "request": "launch",
            "program": "${file}",
            "stopOnEntry": true
        }
    ]
}
```

### Configuration Properties

| Property | Required | Default | Description |
| :--- | :---: | :---: | :--- |
| **`program`** | No | `${file}` | Path to the entry `.asm` source file (defaults to active editor) |
| **`hexFile`** | No | Auto-detected | Path to the `_16.hex` or `.hex` file (auto-resolved beside `.asm` if omitted) |
| **`listingFile`** | No | Auto-detected | Path to the DASM `.lst` file (auto-resolved beside `.asm` if omitted) |
| **`cwd`** | No | Workspace root | Working directory used to resolve relative `.include` paths |
| **`stopOnEntry`** | No | `true` | Pauses at `PC = 0x0000` (`Step 0`) when debugging starts |
| **`digitalHost`** | No | `"127.0.0.1"` | Host address where Digital is running |
| **`digitalPort`** | No | `41114` | Digital's built-in Remote TCP Control port |
| **`probePort`** | No | `41115` | `DebugProbe` JSON TCP server port |

---

## Architecture & File Layout

```text
.vscode/extensions/digital-debugger/
├── package.json         # Extension manifest, debugger/breakpoint contributions, and schema
├── extension.js         # Registers DebugConfigurationProvider, EvaluatableExpressionProvider, and adapter
├── debugSession.js      # DAP session handler (stepping, call stack, watch/hover, breakpoints, memory)
├── digitalClient.js     # Binary-framed TCP client for Digital's RemoteServer (port 41114)
├── probeClient.js       # JSON TCP client for DebugProbe (port 41115)
├── sourceMapParser.js   # Parses DASM .lst files into address <-> line maps, labels, and symbol tables
└── README.md
```

### Dual-Port Communication

* **Port `41114` (`DigitalClient`):** Sends length-prefixed commands (`debug:<hexPath>`, `step`, `run`, `stop`) to control Digital's simulation clock.
* **Port `41115` (`ProbeClient`):** Sends newline-delimited JSON commands (`getRegisters`, `setBreakpoints`, `skipBreak`, `reset`, `getMemoryLayout`, `readMem`) to `DebugProbe` inside Digital.

---

## Usage Tips

* **Watch Expressions & Hover:** Add expressions like `SBP - SP`, `[SP + 2]`, `[irq0]`, `b[Ix]`, or `SR & 0x01` in the **Watch** sidebar, or hover your mouse directly over registers, labels, or `[symbol]` operands in the editor.
* **Call Stack Navigation:** During nested `jsr` calls, click any caller frame in the **Call Stack** sidebar to jump straight to the `jsr` call site in your source code.
* **Viewing Memory at True CPU Addresses:** Expand **Variables → Memory Map** and click the **View Binary Data** icon next to `ROM`, `I/O`, or `RAM`. Use **`Ctrl+G`** inside the Hex Editor to jump to any 16-bit address (e.g., `9100` for the stack or `0200` for code).
* **Jumping Directly to a Register Pointer:** Click the **View Binary Data** icon next to any 16-bit pointer register (such as `SP` or `Ix`) under **Variables → CPU Registers** to open the Hex Editor centered on that register's current address.
* **After a `halt` Instruction:** Execution locks on the `halt` line so you can inspect final register, watch, and RAM values. Click **Restart (`Ctrl+Shift+F5`)** or **Stop (`Shift+F5`)** to reset `PC` back to `0x0000`.
