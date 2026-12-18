const fs = require('fs');
const path = require('path');

class SourceMapParser {
    constructor() {
        this.addrToLocation = new Map(); // addr (number) -> { file, line, instruction }
        this.fileLineToAddr = new Map(); // "normalizedPath:line" -> addr (number)
        this.symbols = new Map();        // name -> { value, type, localId }
        this.importFiles = new Map();    // localId -> resolvedFilePath
        this.breakpointLinesByFile = new Map(); // filePath -> number[]
        this.sortedAddresses = [];
    }

    parse(listingPath, cwd, workspaceRoot = null) {
        this.addrToLocation.clear();
        this.fileLineToAddr.clear();
        this.symbols.clear();
        this.importFiles.clear();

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
}

module.exports = { SourceMapParser };
