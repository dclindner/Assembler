const fs = require('fs');
const path = require('path');

class SourceMapParser {
    constructor() {
        this.addrToLocation = new Map(); // addr (number) -> { file, line, instruction }
        this.fileLineToAddr = new Map(); // "normalizedPath:line" -> addr (number)
        this.symbols = new Map();        // name -> { value, type, localId }
        this.importFiles = new Map();    // localId -> resolvedFilePath
    }

    parse(listingPath, workspaceRoot) {
        this.addrToLocation.clear();
        this.fileLineToAddr.clear();
        this.symbols.clear();
        this.importFiles.clear();

        const content = fs.readFileSync(listingPath, 'utf8');
        const lines = content.split(/\r?\n/);

        let section = 'code';
        const instructions = []; // { addr, mnemonic, rawOperands, nearestLabel }
        let currentLabel = null;

        for (const line of lines) {
            if (line.includes('; .section .rodata')) { section = 'rodata'; continue; }
            if (line.includes('; Import Files'))     { section = 'imports'; continue; }
            if (line.includes('; Symbol Table'))     { section = 'symbols'; continue; }
            if (line.startsWith(';')) continue;

            if (section === 'code') {
                // Match label line: 0x0208:    outPrompt:  or  0x022c:    error::  (Global Label)
                const labelMatch = line.match(/^0x([0-9a-fA-F]+):\s+([A-Za-z_.$][A-Za-z0-9_.$-]*):/);
                if (labelMatch) {
                    currentLabel = labelMatch[2];
                    continue;
                }

                // Match instruction line: 0x0020:      0x480e 0x9100    load SP, #0x9100 (stack)
                const instMatch = line.match(/^0x([0-9a-fA-F]+):\s+(?:0x[0-9a-fA-F]{4}\s+)+([a-zA-Z]+)(.*)$/);
                if (instMatch) {
                    const addr = parseInt(instMatch[1], 16);
                    const mnemonic = instMatch[2].toLowerCase();
                    const operands = instMatch[3].trim();
                    instructions.push({ addr, mnemonic, operands, nearestLabel: currentLabel });
                }
            } else if (section === 'imports') {
                // Match: ./tests/Files/asm/Dmon/dmon_main.asm (Local Id: 1)
                const impMatch = line.match(/^\s*(.+?)\s+\(Local Id:\s*(\d+)\)/);
                if (impMatch && !impMatch[1].startsWith('<Reserved>')) {
                    const localId = parseInt(impMatch[2], 10);
                    const resolved = path.resolve(workspaceRoot, impMatch[1].trim());
                    this.importFiles.set(localId, resolved);
                }
            } else if (section === 'symbols') {
                // Match: ASCPRE                          Global      0x007f      2
                const symMatch = line.match(/^\s*([A-Za-z_.$][A-Za-z0-9_.$-]*)\s+(Local|Global)\s+0x([0-9a-fA-F]+)\s+(\d+)/);
                if (symMatch) {
                    this.symbols.set(symMatch[1], {
                        type: symMatch[2],
                        value: parseInt(symMatch[3], 16),
                        localId: parseInt(symMatch[4], 10)
                    });
                }
            }
        }

        this._correlateSourceFiles(instructions);
    }

    _correlateSourceFiles(instructions) {
        // Index all labels and instruction lines across imported .asm files
        const fileLinesCache = new Map();
        for (const [, filePath] of this.importFiles) {
            if (fs.existsSync(filePath)) {
                fileLinesCache.set(filePath, fs.readFileSync(filePath, 'utf8').split(/\r?\n/));
            }
        }

        // Locate label definitions in source files
        const labelLocations = new Map(); // labelName -> { file, line }
        for (const [filePath, srcLines] of fileLinesCache) {
            srcLines.forEach((srcLine, idx) => {
                const cleaned = srcLine.split(';')[0].trim();
                const lbl = cleaned.match(/^([A-Za-z_.$][A-Za-z0-9_.$-]*):/);
                if (lbl) {
                    labelLocations.set(lbl[1], { file: filePath, line: idx + 1 });
                }
            });
        }

        // Walk instructions and match them sequentially after their nearest label
        let searchFile = null;
        let searchLineIdx = 0;
        let lastLabel = null;

        for (const inst of instructions) {
            if (inst.nearestLabel && inst.nearestLabel !== lastLabel) {
                lastLabel = inst.nearestLabel;
                const loc = labelLocations.get(lastLabel);
                if (loc) {
                    searchFile = loc.file;
                    searchLineIdx = loc.line; // start scanning right after the label line (1-based -> next index)
                }
            }

            if (searchFile && fileLinesCache.has(searchFile)) {
                const srcLines = fileLinesCache.get(searchFile);
                for (let i = searchLineIdx; i < srcLines.length; i++) {
                    const codePart = srcLines[i].split(';')[0].trim();
                    if (!codePart || codePart.endsWith(':') || codePart.startsWith('.')) continue;

                    const srcMnemonic = codePart.split(/\s+/)[0].toLowerCase();
                    if (srcMnemonic === inst.mnemonic) {
                        const lineNum = i + 1;
                        this.addrToLocation.set(inst.addr, {
                            file: searchFile,
                            line: lineNum,
                            instruction: codePart
                        });
                        this.fileLineToAddr.set(`${this._norm(searchFile)}:${lineNum}`, inst.addr);
                        searchLineIdx = i + 1;
                        break;
                    }
                }
            }
        }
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
