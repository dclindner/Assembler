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
    }

    initializeRequest(response, _args) {
        logger.setup(logger.LogLevel ? logger.LogLevel.Verbose : 0, path.join(os.tmpdir(), 'digital-debugger.log'), false);

        response.body = response.body || {};
        response.body.supportsConfigurationDoneRequest = true;
        response.body.supportsReadMemoryRequest = true;
        response.body.supportsStepBack = false;

        this.sendResponse(response);
        this.sendEvent(new InitializedEvent());
    }

    async launchRequest(response, args) {
        const cwd = args.cwd || (args.program ? path.dirname(args.program) : process.cwd());
        const resolvedHex = path.resolve(cwd, args.hexFile);
        const resolvedListing = path.resolve(cwd, args.listingFile);

        this.sourceMap.parse(resolvedListing, cwd, args.workspaceFolder || null);

        // Re-resolve any breakpoints that arrived before sourceMap was parsed
        for (const [filePath, clientLines] of this.breakpointLinesByFile.entries()) {
            this._resolveBreakpointsForFile(filePath, clientLines);
        }

        this.digital = new DigitalClient(args.digitalHost || '127.0.0.1', args.digitalPort || 41114);
        this.probe = new ProbeClient(args.digitalHost || '127.0.0.1', args.probePort || 41115);

        try {
            await this.digital.debug(resolvedHex);

            this.sendResponse(response);

            await this._syncAllBreakpoints();

            if (args.stopOnEntry) {
                await this._refreshPcFromProbe();
                this.sendEvent(new StoppedEvent('entry', 1));
            } else {
                await this._continueExecution();
            }
        } catch (err) {
            this.sendErrorResponse(response, 1, `Failed to connect to Digital: ${err.message}`);
        }
    }

    async _refreshPcFromProbe() {
        const regs = await this.probe.getRegisters();

        if (regs && typeof regs.PC === 'number') {
            this.currentPc = regs.PC;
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

    _resolveBreakpointsForFile(filePath, clientLines) {
        const actualBreakpoints = [];
        const addrs = [];

        for (const line of clientLines) {
            const addr = this.sourceMap.getAddressForLine(filePath, line);

            if (addr !== null) {
                addrs.push(addr);
                actualBreakpoints.push({ verified: true, line });
            } else {
                actualBreakpoints.push({ verified: this.sourceMap.addrToLocation.size === 0, line });
            }
        }

        this.breakpointsByFile.set(filePath, addrs);

        return actualBreakpoints;
    }

    async _syncAllBreakpoints() {
        if (!this.probe) return;

        const allAddrs = [];

        for (const list of this.breakpointsByFile.values()) {
            allAddrs.push(...list);
        }

        for (let attempt = 0; attempt < 10; attempt++) {
            const res = await this.probe.setBreakpoints(allAddrs);

            if (res && res.ok) {
                const hexList = allAddrs.map(a => `0x${a.toString(16).padStart(4, '0')}`).join(', ');
                this.sendEvent(new OutputEvent(`[Probe] Synced breakpoints: [${hexList}]\n`, 'stdout'));

                return;
            }

            await new Promise(r => setTimeout(r, 50));
        }

        this.sendEvent(new OutputEvent(`[Probe] Warning: Could not sync breakpoints to port 41115\n`, 'stdout'));
    }

    threadsRequest(response) {
        response.body = { threads: [new Thread(1, 'CPU Core 0')] };
        this.sendResponse(response);
    }

    stackTraceRequest(response, _args) {
        const loc = this.sourceMap.getLocationForAddress(this.currentPc);
        const hexPc = `0x${this.currentPc.toString(16).padStart(4, '0')}`;
        const frameName = loc ? `${loc.instruction} (${hexPc})` : `PC: ${hexPc}`;
        const source = loc ? new Source(path.basename(loc.file), loc.file) : undefined;
        const line = loc ? loc.line : 1;

        response.body = {
            stackFrames: [new StackFrame(1, frameName, source, line, 1)],
            totalFrames: 1
        };
        
        this.sendResponse(response);
    }

    scopesRequest(response, _args) {
        response.body = {
            scopes: [new Scope('CPU Registers', 1001, false)]
        };

        this.sendResponse(response);
    }

    async variablesRequest(response, _args) {
        const regs = await this._refreshPcFromProbe();
        const variables = [];

        if (regs && Object.keys(regs).length > 0) {
            for (const [name, val] of Object.entries(regs)) {
                if (name === 'FETCH') continue;

                const padWidth = EIGHT_BIT_REGS.has(name) ? 2 : 4;
                variables.push({
                    name,
                    value: typeof val === 'number'
                        ? `0x${val.toString(16).padStart(padWidth, '0')} (${val})`
                        : String(val),
                    variablesReference: 0
                });
            }
        } else {
            variables.push({
                name: 'PC',
                value: `0x${this.currentPc.toString(16).padStart(4, '0')}`,
                variablesReference: 0
            });
        }

        response.body = { variables };
        
        this.sendResponse(response);
    }

    async nextRequest(response, _args) {
        const startPc = this.currentPc;

        try {
            let prevRegs = await this._refreshPcFromProbe();
            let prevFetch = prevRegs ? prevRegs.FETCH : 1;

            for (let i = 0; i < 32; i++) {
                await this.digital.step();
                const regs = await this._refreshPcFromProbe();

                if (!regs) continue;

                // Rising edge into Step 0 (FETCH transitions 0 -> 1)
                if (prevFetch === 0 && regs.FETCH === 1) {
                    break;
                }

                prevFetch = regs.FETCH;
            }
        } catch (err) {
            this.sendEvent(new OutputEvent(`[Digital] Step error: ${err.message}\n`, 'stdout'));
        }

        this.sendResponse(response);
        this.sendEvent(new StoppedEvent('step', 1));
    }

    async continueRequest(response, _args) {
        this.sendResponse(response);
        await this._continueExecution();
    }

    async _continueExecution() {
        try {
            await this.probe.send({ cmd: 'skipBreak', addr: this.currentPc }).catch(() => {});
            await this.digital.run();
            await this._refreshPcFromProbe();
            this.sendEvent(new StoppedEvent('breakpoint', 1));
        } catch (err) {
            this.sendEvent(new OutputEvent(`[Digital] Run error: ${err.message}\n`, 'stdout'));
            this.sendEvent(new TerminatedEvent());
        }
    }

    async readMemoryRequest(response, args) {
        const baseAddr = parseInt(args.memoryReference, 16) || 0;
        const offset = baseAddr + (args.offset || 0);
        const bytes = await this.probe.readMemory(offset, args.count);

        response.body = {
            address: `0x${offset.toString(16)}`,
            data: bytes ? Buffer.from(bytes).toString('base64') : ''
        };

        this.sendResponse(response);
    }

    async disconnectRequest(response, _args) {
        if (this.digital) {
            try { await this.digital.stop(); } catch {}
        }

        this.sendResponse(response);
    }
}

module.exports = { DigitalDebugSession };
