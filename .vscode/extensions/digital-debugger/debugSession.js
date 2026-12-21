const {
    InitializedEvent,
    LoggingDebugSession,
    OutputEvent,
    Scope,
    Source,
    StackFrame,
    StoppedEvent,
    TerminatedEvent,
    Thread,
    logger
} = require('@vscode/debugadapter');
const os = require('os');
const path = require('path');
const { DigitalClient } = require('./digitalClient');
const { ProbeClient } = require('./probeClient');
const { SourceMapParser } = require('./sourceMapParser');
const EIGHT_BIT_REGS = new Set(['Al', 'Ah', 'Bl', 'Bh', 'SR']);

class DigitalDebugSession extends LoggingDebugSession {
    constructor() {
        super(path.join(os.tmpdir(), 'digital-debugger.log'));

        this.setDebuggerLinesStartAt1(true);
        this.setDebuggerColumnsStartAt1(true);

        this.sourceMap = new SourceMapParser();
        this.digital = null;
        this.probe = null;
        this.currentPc = 0x0000;
        this.breakpointsByFile = new Map();
        this.breakpointLinesByFile = new Map();
        this.memLayout = null;
        this.tempBreakpoint = null;
        this.isRunning = false;
        
        this._resetSessionState();
    }

    initializeRequest(response, _args) {
        logger.setup(logger.LogLevel ? logger.LogLevel.Verbose : 0, path.join(os.tmpdir(), 'digital-debugger.log'), false);

        response.body = response.body || {};
        response.body.supportsConfigurationDoneRequest = true;
        response.body.supportsReadMemoryRequest = true;
        response.body.supportsStepBack = false;
        response.body.supportsEvaluateForHovers = true;

        this.sendResponse(response);
        this.sendEvent(new InitializedEvent());
    }

    async launchRequest(response, args) {
        this._resetSessionState();

        const cwd = args.cwd || (args.program ? path.dirname(args.program) : process.cwd());
        const resolvedHex = path.resolve(cwd, args.hexFile);
        const resolvedListing = path.resolve(cwd, args.listingFile);

        this.sourceMap.parse(resolvedListing, cwd, args.workspaceFolder || null);
        this.sendEvent(new OutputEvent(
            `[SourceMap] Loaded ${this.sourceMap.addrToLocation.size} instructions, ${this.sourceMap.symbols.size} symbols\n`,
            'stdout'
        ));

        // Re-resolve any breakpoints that arrived before sourceMap was parsed
        for (const [filePath, clientLines] of this.breakpointLinesByFile.entries()) {
            this._resolveBreakpointsForFile(filePath, clientLines);
        }

        this.digital = new DigitalClient(args.digitalHost || '127.0.0.1', args.digitalPort || 41114);
        this.probe = new ProbeClient(args.digitalHost || '127.0.0.1', args.probePort || 41115);

        try {
            // Clear BRK output on any active probe and stop Digital cleanly before starting fresh
            await this.probe.send({ cmd: 'reset' }).catch(() => {});
            try { await this.digital.stop(); } catch {}
            await new Promise(r => setTimeout(r, 100));

            await this.digital.debug(resolvedHex);
            this.sendResponse(response);

            // Wait until the new DebugProbe instance in Digital is initialized and responding on port 41115
            for (let attempt = 0; attempt < 15; attempt++) {
                const regs = await this.probe.getRegisters();
                if (regs && typeof regs.PC === 'number') break;
                await new Promise(r => setTimeout(r, 50));
            }

            await this._syncAllBreakpoints();

            if (args.stopOnEntry) {
                await this._refreshPcFromProbe();
                this.sendEvent(new StoppedEvent('entry', 1));
            } else {
                await this._continueExecution('breakpoint');
            }
        } catch (err) {
            this.sendErrorResponse(response, 1, `Failed to connect to Digital: ${err.message}`);
        }
    }

    async disconnectRequest(response, _args) {
        this.isRunning = false;
        this.tempBreakpoint = null;

        if (this.digital) {
            try { await this.digital.stop(); } catch {}
        }

        this._resetSessionState();
        this.sendResponse(response);
    }

    async _refreshPcFromProbe() {
        const regs = await this.probe.getRegisters();
        if (this.isHalted && this.haltedAtPc !== null) {
            this.currentPc = this.haltedAtPc;
            return regs;
        }
        if (regs && typeof regs.PC === 'number') {
            this.currentPc = regs.PC;
        }
        if (regs && regs.HALT === 1) {
            this._handleHaltedState();
        }
        return regs;
    }

    async setBreakPointsRequest(response, args) {
        const filePath = args.source.path;
        const clientLines = (args.breakpoints || []).map(bp => bp.line);
        const actualBreakpoints = this._resolveBreakpointsForFile(filePath, clientLines);
        const addrs = this.breakpointsByFile.get(filePath) || [];
        
        this.breakpointLinesByFile.set(filePath, clientLines);

        this.sendEvent(new OutputEvent(
            `[DAP] setBreakPoints (${path.basename(filePath)}): lines=[${clientLines.join(', ')}] -> addrs=[${addrs.map(a => '0x' + a.toString(16)).join(', ')}]\n`,
            'stdout'
        ));

        await this._syncAllBreakpoints();

        response.body = { breakpoints: actualBreakpoints };
        this.sendResponse(response);
    }

    _handleHaltedState(haltInstructionAddr = null) {
        this.isHalted = true;
        if (haltInstructionAddr !== null) {
            this.haltedAtPc = haltInstructionAddr;
        } else if (this.haltedAtPc === null) {
            let resolved = this.currentPc;
            for (const delta of [2, 4]) {
                const candidateAddr = (this.currentPc - delta) & 0xFFFF;
                const loc = this.sourceMap.getLocationForAddress(candidateAddr);
                if (loc && /\bhalt\b/i.test(loc.instruction)) {
                    resolved = candidateAddr;
                    break;
                }
            }
            this.haltedAtPc = resolved;
        }
        this.currentPc = this.haltedAtPc;
        this.sendEvent(new OutputEvent(`[CPU] Processor halted at 0x${this.currentPc.toString(16).padStart(4, '0')}\n`, 'stdout'));
    }

    _resetSessionState() {
        this.currentPc = 0x0000;
        this.tempBreakpoint = null;
        this.isRunning = false;
        this.isHalted = false;
        this.haltedAtPc = null;
        this.memLayout = null;
    }

    _resolveBreakpointsForFile(filePath, clientLines) {
        const actualBreakpoints = [];
        const addrs = [];

        // Before sourceMap is parsed (pre-launch), mark provisionally verified; launchRequest will re-resolve
        if (this.sourceMap.addrToLocation.size === 0) {
            this.breakpointsByFile.set(filePath, []);
            return clientLines.map(line => ({ verified: true, line }));
        }

        // Ignore breakpoints belonging to other .asm projects not included in the active .lst
        if (!this.sourceMap.hasFile(filePath)) {
            this.breakpointsByFile.set(filePath, []);
            return clientLines.map(line => ({
                verified: false,
                line,
                message: 'File is not part of the active debug program'
            }));
        }

        for (const line of clientLines) {
            const addr = this.sourceMap.getAddressForLine(filePath, line);
            if (addr !== null) {
                addrs.push(addr);
                actualBreakpoints.push({ verified: true, line });
            } else {
                actualBreakpoints.push({ verified: false, line, message: 'No instruction at line' });
            }
        }

        this.breakpointsByFile.set(filePath, addrs);
        return actualBreakpoints;
    }

    async _syncAllBreakpoints() {
        if (!this.probe) return;
        const allAddrs = new Set();

        for (const [filePath, list] of this.breakpointsByFile.entries()) {
            if (this.sourceMap.addrToLocation.size === 0 || this.sourceMap.hasFile(filePath)) {
                for (const addr of list) allAddrs.add(addr);
            }
        }

        if (this.tempBreakpoint !== null) {
            allAddrs.add(this.tempBreakpoint);
        }

        const addrArray = Array.from(allAddrs);
        for (let attempt = 0; attempt < 10; attempt++) {
            const res = await this.probe.setBreakpoints(addrArray);
            if (res && res.ok) return;
            await new Promise(r => setTimeout(r, 50));
        }
    }

    threadsRequest(response) {
        response.body = { threads: [new Thread(1, 'CPU Core 0')] };
        this.sendResponse(response);
    }

    async stackTraceRequest(response, _args) {
        const regs = await this._refreshPcFromProbe();
        const frames = [];

        // Frame 0: Current execution point
        const topLoc = this.sourceMap.getLocationForAddress(this.currentPc);
        const topFunc = this.sourceMap.getFunctionNameForAddress(this.currentPc);
        const topHex = `0x${this.currentPc.toString(16).padStart(4, '0')}`;
        const topLabel = topFunc
            ? `${topFunc} (${topHex})`
            : (topLoc ? `${topLoc.instruction} (${topHex})` : `PC: ${topHex}`);

        frames.push(new StackFrame(
            1,
            topLabel,
            topLoc ? new Source(path.basename(topLoc.file), topLoc.file) : undefined,
            topLoc ? topLoc.line : 1,
            1
        ));

        // Unwind caller frames from stack memory between (SP + 2) and SBP
        if (regs && typeof regs.SP === 'number' && typeof regs.SBP === 'number') {
            const stackStart = (regs.SP + 2) & 0xFFFF;
            const stackBase = regs.SBP & 0xFFFF;

            // Sanity bound: only unwind if SP < SBP and stack depth <= 256 bytes (128 words)
            if (stackStart <= stackBase && (stackBase - stackStart) <= 256) {
                const byteCount = (stackBase - stackStart) + 2;
                const stackBytes = await this.probe.readMemory(stackStart, byteCount);

                if (stackBytes && stackBytes.length >= 2) {
                    let frameId = 2;
                    for (let offset = 0; offset + 1 < stackBytes.length; offset += 2) {
                        const retAddr = stackBytes[offset] | (stackBytes[offset + 1] << 8);
                        const callAddr = this.sourceMap.getCallSiteForReturnAddress(retAddr);

                        // Only include stack words that are valid return addresses following a `jsr`
                        // (automatically skips any intermediate `push`/`pop` register values on the stack)
                        if (callAddr !== null) {
                            const callLoc = this.sourceMap.getLocationForAddress(callAddr);
                            const callerFunc = this.sourceMap.getFunctionNameForAddress(callAddr);
                            const callHex = `0x${callAddr.toString(16).padStart(4, '0')}`;
                            const frameName = callerFunc
                                ? `${callerFunc} [${callLoc ? callLoc.instruction : callHex}] (${callHex})`
                                : `${callLoc ? callLoc.instruction : 'jsr'} (${callHex})`;

                            frames.push(new StackFrame(
                                frameId++,
                                frameName,
                                callLoc ? new Source(path.basename(callLoc.file), callLoc.file) : undefined,
                                callLoc ? callLoc.line : 1,
                                1
                            ));
                        }
                    }
                }
            }
        }

        response.body = {
            stackFrames: frames,
            totalFrames: frames.length
        };
        this.sendResponse(response);
    }

    scopesRequest(response, _args) {
        response.body = {
            scopes: [
                new Scope('CPU Registers', 1001, false),
                new Scope('Memory Map', 1002, false)
            ]
        };
        this.sendResponse(response);
    }

    async variablesRequest(response, args) {
        // Scope 1002: Memory Map regions (anchored at 0x0000 so left gutter shows true CPU addresses)
        if (args.variablesReference === 1002) {
            response.body = {
                variables: [
                    { name: 'ROM (0x0000-0x6FFF)', value: '28 KB', memoryReference: '0x0000', variablesReference: 0 },
                    { name: 'I/O (0x7000-0x7FFF)', value: '4 KB',  memoryReference: '0x0000', variablesReference: 0 },
                    { name: 'RAM (0x8000-0xFFFF)', value: '32 KB', memoryReference: '0x0000', variablesReference: 0 }
                ]
            };
            this.sendResponse(response);
            return;
        }

        // Scope 1001: CPU Registers
        const regs = await this._refreshPcFromProbe();
        const variables = [];

        if (regs && Object.keys(regs).length > 0) {
            for (const [name, val] of Object.entries(regs)) {
                if (name === 'FETCH' || name === 'HALT' || name === 'AUTO_YIELD') continue;

                const isEightBit = EIGHT_BIT_REGS.has(name);
                const padWidth = isEightBit ? 2 : 4;
                const hexStr = typeof val === 'number' ? `0x${val.toString(16).padStart(padWidth, '0')}` : String(val);

                const variable = {
                    name,
                    value: typeof val === 'number' ? `${hexStr} (${val})` : hexStr,
                    variablesReference: 0
                };

                if (name === 'IR') {
                    variable.value = `${hexStr} (${val}) [last opcode]`;
                } else if (!isEightBit && typeof val === 'number') {
                    variable.memoryReference = hexStr;
                }

                variables.push(variable);
            }
        }

        response.body = { variables };
        this.sendResponse(response);
    }

    async _stepSingleInstruction() {
        if (this.isHalted) {
            this.sendEvent(new OutputEvent(`[CPU] Already halted — click Stop or Restart (Ctrl+Shift+F5).\n`, 'stdout'));
            return;
        }

        let prevRegs = await this._refreshPcFromProbe();
        if (prevRegs && prevRegs.HALT === 1) {
            this._handleHaltedState();
            return;
        }

        let prevFetch = prevRegs ? prevRegs.FETCH : 1;
        for (let i = 0; i < 32; i++) {
            await this.digital.step();
            const regs = await this._refreshPcFromProbe();
            if (!regs) continue;

            if (regs.HALT === 1) {
                this._handleHaltedState();
                break;
            }
            if (prevFetch === 0 && regs.FETCH === 1) {
                break;
            }
            prevFetch = regs.FETCH;
        }
    }

    async _checkAndExecuteIfStandingOnHalt(response) {
        if (this.isHalted) {
            this.sendResponse(response);
            this.sendEvent(new StoppedEvent('pause', 1));
            return true;
        }
        const loc = this.sourceMap.getLocationForAddress(this.currentPc);
        if (loc && /\bhalt\b/i.test(loc.instruction)) {
            const haltAddr = this.currentPc;
            try {
                await this.digital.step();
                await this.digital.step();
            } catch {}
            this._handleHaltedState(haltAddr);
            this.sendResponse(response);
            this.sendEvent(new StoppedEvent('pause', 1));
            return true;
        }
        return false;
    }

    // Step Into (F11)
    async stepInRequest(response, _args) {
        if (await this._checkAndExecuteIfStandingOnHalt(response)) return;

        try {
            await this._stepSingleInstruction();
        } catch (err) {
            this.sendEvent(new OutputEvent(`[Digital] Step Into error: ${err.message}\n`, 'stdout'));
        }
        this.sendResponse(response);
        this.sendEvent(new StoppedEvent('step', 1));
    }

    // Step Over (F10)
    async nextRequest(response, _args) {
        if (await this._checkAndExecuteIfStandingOnHalt(response)) return;

        const loc = this.sourceMap.getLocationForAddress(this.currentPc);
        const isCall = loc && /^jsr\b/i.test(loc.instruction);
        const returnAddr = isCall ? this.sourceMap.getNextInstructionAddress(this.currentPc) : null;

        if (isCall && returnAddr !== null) {
            this.sendResponse(response);
            await this._runUntilAddress(returnAddr, 'step');
            return;
        }

        try {
            await this._stepSingleInstruction();
        } catch (err) {
            this.sendEvent(new OutputEvent(`[Digital] Step Over error: ${err.message}\n`, 'stdout'));
        }
        this.sendResponse(response);
        this.sendEvent(new StoppedEvent('step', 1));
    }

    // Step Out (Shift+F11)
    async stepOutRequest(response, _args) {
        if (await this._checkAndExecuteIfStandingOnHalt(response)) return;
        
        const regs = await this._refreshPcFromProbe();
        if (regs && typeof regs.SP === 'number') {
            const retSlotAddr = (regs.SP + 2) & 0xFFFF;
            const bytes = await this.probe.readMemory(retSlotAddr, 2);
            if (bytes && bytes.length === 2) {
                const returnAddr = bytes[0] | (bytes[1] << 8);
                this.sendResponse(response);
                await this._runUntilAddress(returnAddr, 'step');
                return;
            }
        }

        await this._stepSingleInstruction();
        this.sendResponse(response);
        this.sendEvent(new StoppedEvent('step', 1));
    }

    // Pause button in VS Code debug toolbar
    async pauseRequest(response, _args) {
        this.isRunning = false;
        this.sendResponse(response);
    }

    async continueRequest(response, _args) {
        if (this.isHalted) {
            this.sendResponse(response);
            this.sendEvent(new StoppedEvent('pause', 1));
            return;
        }

        // If currently paused right on a `halt` instruction, execute it and lock onto that line
        const loc = this.sourceMap.getLocationForAddress(this.currentPc);
        if (loc && /halt/i.test(loc.instruction)) {
            const haltAddr = this.currentPc;
            try {
                await this.digital.step();
                await this.digital.step();
                await this._refreshPcFromProbe();
            } catch {}
            this._handleHaltedState(haltAddr);
            this.sendResponse(response);
            this.sendEvent(new StoppedEvent('pause', 1));
            return;
        }

        this.sendResponse(response);
        await this._continueExecution('breakpoint');
    }

    async _runUntilAddress(targetAddr, stopReason) {
        this.tempBreakpoint = targetAddr;
        await this._syncAllBreakpoints();
        await this._continueExecution(stopReason);
    }

        async _continueExecution(defaultReason = 'breakpoint') {
        if (this.isHalted) {
            this.sendEvent(new OutputEvent(`[CPU] Already halted — click Stop or Restart (Ctrl+Shift+F5).\n`, 'stdout'));
            this.sendEvent(new StoppedEvent('pause', 1));
            return;
        }

        this.isRunning = true;

        try {
            while (this.isRunning) {
                const pcBeforeSlice = this.currentPc;

                try {
                    await this.probe.send({ cmd: 'skipBreak', addr: this.currentPc }).catch(() => {});
                    await this.digital.run();

                    const regs = await this._refreshPcFromProbe();
                    this.sendEvent(new OutputEvent(`[Probe] AUTO_YIELD=${regs ? regs.AUTO_YIELD : 'missing'}, PC=0x${this.currentPc.toString(16)}\n`, 'stdout'));

                    if (regs && regs.HALT === 1) {
                        this._handleHaltedState();
                        this.sendEvent(new StoppedEvent('pause', 1));
                        return;
                    }

                    if (regs && regs.AUTO_YIELD === 1 && !this.isHalted) {
                        // Clear AUTO_YIELD and propagate one half-clock so BRK drops 1 -> 0 before the next run()
                        await this.probe.send({ cmd: 'skipBreak', addr: -1 }).catch(() => {});
                        await this.digital.step();
                        continue;
                    }

                    break; // Hit a real breakpoint (BRK asserted)
                } catch (err) {
                    const msg = err && err.message ? err.message : '';
                    if (/no break detected|200[.,]?000/i.test(msg)) {
                        await this._refreshPcFromProbe();
                        const loc = this.sourceMap.getLocationForAddress(this.currentPc);
                        const isHalted = (this.currentPc === pcBeforeSlice) && loc && /\bhalt\b/i.test(loc.instruction);
                        if (isHalted) {
                            this._handleHaltedState();
                            this.sendEvent(new StoppedEvent('pause', 1));
                            return;
                        }
                        continue;
                    }
                    throw err;
                }
            }

            // If user clicked Pause while looping, stop cleanly on the next Step 0
            if (!this.isRunning) {
                await this._stepSingleInstruction();
            } else {
                await this._refreshPcFromProbe();
            }

            if (this.tempBreakpoint !== null) {
                this.tempBreakpoint = null;
                await this._syncAllBreakpoints();
            }

            this.sendEvent(new StoppedEvent(this.isRunning ? defaultReason : 'pause', 1));
        } catch (err) {
            this.sendEvent(new OutputEvent(`[Digital] Run error: ${err.message}\n`, 'stdout'));
            this.sendEvent(new TerminatedEvent());
        } finally {
            this.isRunning = false;
        }
    }

    async readMemoryRequest(response, args) {
        const baseAddr = parseInt(args.memoryReference, 16) || 0;
        const startAddr = baseAddr + (args.offset || 0);
        const endAddr = startAddr + args.count;

        if (endAddr <= 0x0000 || startAddr > 0xFFFF) {
            response.body = {
                address: `0x${Math.max(0, startAddr).toString(16)}`,
                unreadableBytes: args.count,
                data: ''
            };
            this.sendResponse(response);
            return;
        }

        const unreadablePrefix = startAddr < 0x0000 ? (0 - startAddr) : 0;
        const clampedStart = Math.max(0x0000, startAddr);
        const clampedEnd = Math.min(0x10000, endAddr);
        const readableCount = Math.max(0, clampedEnd - clampedStart);

        const bytes = readableCount > 0 ? await this.probe.readMemory(clampedStart, readableCount) : [];

        response.body = {
            address: `0x${Math.max(0, startAddr).toString(16)}`,
            unreadableBytes: unreadablePrefix,
            data: bytes ? Buffer.from(bytes).toString('base64') : ''
        };
        this.sendResponse(response);
    }

    async evaluateRequest(response, args) {
        // Strip trailing colon when hovering on label definitions like `init:` or `error::`
        const rawExpr = (args.expression || '').trim().replace(/:+$/, '');
        if (!rawExpr) {
            this.sendErrorResponse(response, 1, 'Empty expression');
            return;
        }

        const regs = await this._refreshPcFromProbe();
        if (!regs) {
            this.sendErrorResponse(response, 1, 'CPU state unavailable');
            return;
        }

        try {
            // 1. Check for memory dereference: [expr] or byte[expr] / b[expr]
            const memMatch = rawExpr.match(/^(?:(byte|b)\s*)?\[(.+)\]$/i);
            if (memMatch) {
                const isByte = Boolean(memMatch[1]);
                const addr = this._evalNumericExpr(memMatch[2], regs) & 0xFFFF;
                const readLen = isByte ? 1 : 2;
                const bytes = await this.probe.readMemory(addr, readLen);

                if (!bytes || bytes.length < readLen) {
                    this.sendErrorResponse(response, 1, `Unreadable memory at 0x${addr.toString(16).padStart(4, '0')}`);
                    return;
                }

                const val = isByte ? bytes[0] : (bytes[0] | (bytes[1] << 8));
                const pad = isByte ? 2 : 4;
                const hexAddr = `0x${addr.toString(16).padStart(4, '0')}`;
                const hexVal = `0x${val.toString(16).padStart(pad, '0')}`;

                response.body = {
                    result: `${hexVal} (${val}) @ ${hexAddr}`,
                    variablesReference: 0,
                    memoryReference: hexAddr
                };
                this.sendResponse(response);
                return;
            }

            // 2. Evaluate register, symbol, or arithmetic/bitwise expression
            const val = this._evalNumericExpr(rawExpr, regs);
            const isEightBitReg = EIGHT_BIT_REGS.has(rawExpr) || /^(al|ah|bl|bh|sr)$/i.test(rawExpr);
            const pad = isEightBitReg ? 2 : 4;
            const masked = isEightBitReg ? (val & 0xFF) : (val & 0xFFFF);
            const hexVal = `0x${masked.toString(16).padStart(pad, '0')}`;

            response.body = {
                result: `${hexVal} (${masked})`,
                variablesReference: 0,
                memoryReference: !isEightBitReg ? hexVal : undefined
            };
            this.sendResponse(response);
        } catch (err) {
            // For hover requests on comments/keywords, fail quietly so VS Code doesn't show error popups
            if (args.context === 'hover') {
                response.body = { result: '', variablesReference: 0 };
                this.sendResponse(response);
            } else {
                this.sendErrorResponse(response, 1, err.message);
            }
        }
    }

    _evalNumericExpr(expr, regs) {
        // Build case-insensitive register lookup map
        const regLookup = new Map();
        for (const [k, v] of Object.entries(regs)) {
            if (typeof v === 'number') {
                regLookup.set(k.toLowerCase(), v);
            }
        }

        // Replace identifiers (registers or .lst symbols) with their numeric values
        const substituted = expr.replace(/\b([A-Za-z_][A-Za-z0-9_]*)\b/g, (match) => {
            const lower = match.toLowerCase();
            if (regLookup.has(lower)) {
                return String(regLookup.get(lower));
            }
            const symVal = this.sourceMap.getSymbolValue(match);
            if (symVal !== null) {
                return String(symVal);
            }
            throw new Error(`Unknown symbol: ${match}`);
        });

        // Allow only numbers, hex literals, whitespace, parentheses, and safe math/bitwise operators
        if (!/^[0-9a-fA-FxX\s+\-*/%&|^~<>()]+$/.test(substituted)) {
            throw new Error(`Invalid expression: ${expr}`);
        }

        const result = Function(`"use strict"; return (${substituted});`)();
        if (typeof result !== 'number' || !Number.isFinite(result)) {
            throw new Error(`Evaluation failed: ${expr}`);
        }
        return Math.trunc(result);
    }
}

module.exports = { DigitalDebugSession };
