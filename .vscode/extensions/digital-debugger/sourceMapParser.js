const fs = require('fs');
const path = require('path');

class SourceMapParser {
    constructor() {
        this.addrToLocation = new Map(); // addr (number) -> { file, line, instruction }
        this.breakpointLinesByFile = new Map(); // filePath -> number[]
        this.fileLineToAddr = new Map(); // "normalizedPath:line" -> addr (number)
        this.importFiles = new Map();    // localId -> resolvedFilePath
        this.sortedAddresses = [];
        this.sortedLabels = [];          // [{ addr, name }]
        this.symbols = new Map();        // name -> { value, type, localId }
    }

    parse(listingPath, cwd, workspaceRoot = null) {
        this.addrToLocation.clear();
        this.fileLineToAddr.clear();
        this.importFiles.clear();
        this.sortedLabels = [];
        this.symbols.clear();

        const content = fs.readFileSync(listingPath, 'utf8');
        const lines = content.split(/\r?\n/);

        let section = 'code';
        const taggedInstructions = []; // { addr, instruction, fileId, line }

        for (const line of lines) {
            if (line.includes('; .section .rodata')) { section = 'rodata'; continue; }
            if (line.includes('; Import Files'))     { section = 'imports'; continue; }
            if (line.includes('; Symbol Table'))     { section = 'symbols'; continue; }
            if (line.startsWith(';')) continue;

            if (section === 'code') {
                // Match: 0x0020:      0x480e 0x9100    load SP, #0x9100 (stack)    [1:18]
                const instMatch = line.match(
                    /^0x([0-9a-fA-F]+):\s+(?:0x[0-9a-fA-F]{4}\s+)+(.+?)\s+\[(\d+):(\d+)\]\s*$/
                );
                if (instMatch) {
                    taggedInstructions.push({
                        addr: parseInt(instMatch[1], 16),
                        instruction: instMatch[2].trim(),
                        fileId: parseInt(instMatch[3], 10),
                        line: parseInt(instMatch[4], 10)
                    });
                }
                
                // Strip // comments before scanning for labels/symbols
                const codePart = line.split('//')[0];

                // 1. Match `0xXXXX:   labelName:` or `0xXXXX:   labelName   DS/DB/DW`
                const addrLabelMatch = codePart.match(/^0x([0-9a-fA-F]+):\s+([A-Za-z_][A-Za-z0-9_]*)(?::{1,2}|\s+(?:DS|DB|DW)\b)/i);
                if (addrLabelMatch) {
                    const addr = parseInt(addrLabelMatch[1], 16);
                    const name = addrLabelMatch[2];
                    this.sortedLabels.push({ addr, name });
                    this.symbols.set(name, addr);
                }

                // 2. Match symbol table lines at bottom of .lst (e.g., "bootMsg: 0x05d2" or "irq0 = 0xfff0")
                if (!codePart.trim().startsWith('0x')) {
                    const symRowMatch = codePart.match(/\b([A-Za-z_][A-Za-z0-9_]*)\b\s*(?:=|:|\|)\s*(?:0x)?([0-9a-fA-F]{1,4})\b/);
                    if (symRowMatch) {
                        const name = symRowMatch[1];
                        if (!/^(symbol|label|name|address|addr|section|type|value)$/i.test(name)) {
                            this.symbols.set(name, parseInt(symRowMatch[2], 16));
                        }
                    }
                }
            } else if (section === 'imports') {
                // Match: ./tests/Files/asm/Dmon/dmon_main.asm (Local Id: 1)
                const impMatch = line.match(/^\s*(.+?)\s+\(Local Id:\s*(\d+)\)/);
                if (impMatch && !impMatch[1].startsWith('<Reserved>')) {
                    const localId = parseInt(impMatch[2], 10);
                    const resolved = this._resolveImportPath(impMatch[1], cwd, workspaceRoot);
                    this.importFiles.set(localId, resolved);
                }
            } else if (section === 'symbols') {
                // Match: ASCPRE                          Global      0x007f      2
                const symMatch = line.match(
                    /^\s*([A-Za-z_.$][A-Za-z0-9_.$-]*)\s+(Local|Global)\s+0x([0-9a-fA-F]+)\s+(\d+)/
                );
                if (symMatch) {
                    this.symbols.set(symMatch[1], {
                        type: symMatch[2],
                        value: parseInt(symMatch[3], 16),
                        localId: parseInt(symMatch[4], 10)
                    });
                }
            }
        }

        // Link tagged instructions to resolved file paths (Imports appear after code in .lst)
        for (const item of taggedInstructions) {
            const filePath = this.importFiles.get(item.fileId);
            if (!filePath) continue;

            this.addrToLocation.set(item.addr, {
                file: filePath,
                line: item.line,
                instruction: item.instruction
            });
            this.fileLineToAddr.set(`${this._norm(filePath)}:${item.line}`, item.addr);
        }

        this.sortedAddresses = Array.from(this.addrToLocation.keys()).sort((a, b) => a - b);
        this.sortedLabels.sort((a, b) => a.addr - b.addr);
    }

    getNextInstructionAddress(addr) {
        const idx = this.sortedAddresses.indexOf(addr);

        if (idx !== -1 && idx + 1 < this.sortedAddresses.length) {
            return this.sortedAddresses[idx + 1];
        }
        
        return null;
    }

    _resolveImportPath(rawImportPath, cwd, workspaceRoot) {
        const trimmed = rawImportPath.trim();
        const candidates = [
            path.resolve(cwd, trimmed),
            workspaceRoot ? path.resolve(workspaceRoot, trimmed) : null,
            path.resolve(cwd, path.basename(trimmed))
        ].filter(Boolean);

        for (const candidate of candidates) {
            if (fs.existsSync(candidate)) {
                return candidate;
            }
        }
        return candidates[0];
    }

    _norm(p) {
        return path.normalize(p).toLowerCase();
    }

    getLocationForAddress(addr) {
        return this.addrToLocation.get(addr) || null;
    }

    getAddressForLine(filePath, line) {
        return this.fileLineToAddr.get(`${this._norm(filePath)}:${line}`) ?? null;
    }

    /**
     * Finds the nearest preceding label name for a given code address (e.g., "clearKbdBuffer").
     */
    getFunctionNameForAddress(addr) {
        let best = null;
        for (const entry of this.sortedLabels) {
            if (entry.addr <= addr) {
                best = entry.name;
            } else {
                break;
            }
        }
        return best;
    }

    /**
     * Given a return address popped by RSR, finds the JSR instruction address immediately before it.
     */
    getCallSiteForReturnAddress(returnAddr) {
        const idx = this.sortedAddresses.indexOf(returnAddr);
        if (idx > 0) {
            const prevAddr = this.sortedAddresses[idx - 1];
            const prevLoc = this.addrToLocation.get(prevAddr);
            if (prevLoc && /^jsr\b/i.test(prevLoc.instruction)) {
                return prevAddr;
            }
        }
        return null;
    }
    
    hasFile(filePath) {
        if (!filePath || this.addrToLocation.size === 0) return false;
        const normalizedTarget = path.normalize(filePath).toLowerCase();
        for (const loc of this.addrToLocation.values()) {
            if (loc.file && path.normalize(loc.file).toLowerCase() === normalizedTarget) {
                return true;
            }
        }
        return false;
    }

    getSymbolValue(name) {
        let entry = null;
        if (this.symbols.has(name)) {
            entry = this.symbols.get(name);
        } else {
            const lower = name.toLowerCase();
            for (const [k, v] of this.symbols.entries()) {
                if (k.toLowerCase() === lower) {
                    entry = v;
                    break;
                }
            }
        }

        if (entry === null || entry === undefined) return null;
        if (typeof entry === 'number' && Number.isFinite(entry)) return entry;
        if (typeof entry === 'string') {
            const parsed = entry.startsWith('0x') || entry.startsWith('0X')
                ? parseInt(entry, 16)
                : parseInt(entry, 10);
            return Number.isFinite(parsed) ? parsed : null;
        }
        if (typeof entry === 'object') {
            const raw = entry.address ?? entry.addr ?? entry.value ?? null;
            if (typeof raw === 'number' && Number.isFinite(raw)) return raw;
            if (typeof raw === 'string') {
                const parsed = raw.startsWith('0x') || raw.startsWith('0X')
                    ? parseInt(raw, 16)
                    : parseInt(raw, 10);
                return Number.isFinite(parsed) ? parsed : null;
            }
        }
        return null;
    }

}

module.exports = { SourceMapParser };
