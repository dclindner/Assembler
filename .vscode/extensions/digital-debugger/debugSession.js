const {
    LoggingDebugSession,
    InitializedEvent,
    StoppedEvent,
    TerminatedEvent,
    OutputEvent,
    Thread,
    StackFrame,
    Scope,
    Source
} = require('@vscode/debugadapter');
const path = require('path');
const { DigitalClient } = require('./digitalClient');
const { ProbeClient } = require('./probeClient');
const { SourceMapParser } = require('./sourceMapParser');

class DigitalDebugSession extends LoggingDebugSession {
    constructor() {
        super('digital-debugger.log');
        this.setDebuggerLinesStartAt1(true);
        this.setDebuggerColumnsStartAt1(true);

        this.sourceMap = new SourceMapParser();
        this.digital = null;
        this.probe = null;
        this.currentPc = 0x0000;
        this.breakpointsByFile = new Map();
    }

    initializeRequest(response, _args) {
        response.body = response.body || {};
        response.body.supportsConfigurationDoneRequest = true;
        response.body.supportsReadMemoryRequest = true;
        response.body.supportsStepBack = false;
        this.sendResponse(response);
        this.sendEvent(new InitializedEvent());
    }

    async launchRequest(response, args) {
        const cwd = args.cwd || (args.program ? path.dirname(args.program) : process.cwd());
        this.sourceMap.parse(args.listingFile, cwd, args.workspaceFolder || null);

        this.digital = new DigitalClient(args.digitalHost || '127.0.0.1', args.digitalPort || 41114);
        this.probe = new ProbeClient(args.digitalHost || '127.0.0.1', args.probePort || 41115);

        try {
            await this.digital.debug(args.hexFile);
            await this._syncAllBreakpoints();

            if (args.stopOnEntry) {
                const res = await this.digital.step();
                if (res.pc !== null) this.currentPc = res.pc;
                this.sendResponse(response);
                this.sendEvent(new StoppedEvent('entry', 1));
            } else {
                this.sendResponse(response);
                await this._continueExecution();
            }
        } catch (err) {
            this.sendErrorResponse(response, 1, `Failed to connect to Digital: ${err.message}`);
        }
    }

    async setBreakPointsRequest(response, args) {
        const filePath = args.source.path;
        const clientLines = (args.breakpoints || []).map(bp => bp.line);
        const actualBreakpoints = [];
        const addrs = [];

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
        await this._syncAllBreakpoints();

        response.body = { breakpoints: actualBreakpoints };
        this.sendResponse(response);
    }

    async _syncAllBreakpoints() {
        if (!this.probe) return;
        const allAddrs = [];
        for (const list of this.breakpointsByFile.values()) {
            allAddrs.push(...list);
        }
        await this.probe.setBreakpoints(allAddrs);
    }

    threadsRequest(response) {
        response.body = { threads: [new Thread(1, 'CPU Core 0')] };
        this.sendResponse(response);
    }

    stackTraceRequest(response, _args) {
        const loc = this.sourceMap.getLocationForAddress(this.currentPc);
        const frameName = loc ? `${loc.instruction} (0x${this.currentPc.toString(16).padStart(4, '0')})` : `PC: 0x${this.currentPc.toString(16).padStart(4, '0')}`;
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
        const regs = await this.probe.getRegisters();
        const variables = [
            {
                name: 'PC',
                value: `0x${this.currentPc.toString(16).padStart(4, '0')}`,
                variablesReference: 0
            }
        ];

        for (const [name, val] of Object.entries(regs)) {
            variables.push({
                name,
                value: typeof val === 'number' ? `0x${val.toString(16).padStart(4, '0')} (${val})` : String(val),
                variablesReference: 0
            });
        }

        response.body = { variables };
        this.sendResponse(response);
    }

    async nextRequest(response, _args) {
        this.sendResponse(response);
        const startPc = this.currentPc;

        try {
            // Each Digital 'step' is one half-clock (edge). Step until PC advances to the next instruction.
            for (let i = 0; i < 32; i++) {
                const res = await this.digital.step();
                this.sendEvent(new OutputEvent(`[Digital] step -> "${res.raw}" (parsed pc: ${res.pc})\n`, 'console'));
                
                if (res.pc !== null && res.pc !== startPc) {
                    this.currentPc = res.pc;
                    break;
                }
            }
        } catch (err) {
            this.sendEvent(new OutputEvent(`[Digital] Step error: ${err.message}\n`, 'console'));
        }

        this.sendEvent(new StoppedEvent('step', 1));
    }

    async continueRequest(response, _args) {
        this.sendResponse(response);
        await this._continueExecution();
    }

    async _continueExecution() {
        try {
            // Step once first in case we are currently parked on a breakpoint
            await this.digital.step();
            const res = await this.digital.run();
            if (res.pc !== null) this.currentPc = res.pc;
            this.sendEvent(new StoppedEvent('breakpoint', 1));
        } catch (err) {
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
