const vscode = require('vscode');
const fs = require('fs');
const path = require('path');
const { DigitalDebugSession } = require('./debugSession');

/**
 * Finds a matching sibling file (e.g., .hex or .lst) case-insensitively
 * so `dmon_main.asm` seamlessly resolves `Dmon_main.hex` / `dmon_main.hex`.
 */
function findSiblingFile(dir, baseName, ext) {
    const exactPath = path.join(dir, `${baseName}${ext}`);
    if (fs.existsSync(exactPath)) {
        return exactPath;
    }

    try {
        const targetLower = `${baseName}${ext}`.toLowerCase();
        const entries = fs.readdirSync(dir);
        const match = entries.find(entry => entry.toLowerCase() === targetLower);
        if (match) {
            return path.join(dir, match);
        }
    } catch {
        // Ignore directory read errors and fall back to exactPath
    }

    return exactPath;
}

class DigitalDebugConfigurationProvider {
    /**
     * Provides a default configuration when F5 is pressed without a launch.json
     */
    provideDebugConfigurations(folder) {
        return [
            {
                name: 'Debug Active Assembly File (Digital)',
                type: 'digital-cpu',
                request: 'launch',
                program: '${file}',
                stopOnEntry: true
            }
        ];
    }

    /**
     * Resolves missing program, hexFile, listingFile, and cwd dynamically from the active editor
     */
        resolveDebugConfiguration(folder, config) {
        if (!config.type && !config.request && !config.name) {
            const editor = vscode.window.activeTextEditor;
            if (editor && editor.document.languageId === 'asm') {
                config.type = 'digital-cpu';
                config.name = 'Debug Active Assembly File (Digital)';
                config.request = 'launch';
                config.program = editor.document.uri.fsPath;
                config.stopOnEntry = true;
            }
        }

        if (!config.program || config.program.includes('${file}')) {
            const editor = vscode.window.activeTextEditor;
            if (editor) {
                config.program = editor.document.uri.fsPath;
            }
        }

        if (!config.program) {
            return vscode.window.showErrorMessage('Open an .asm file to start debugging.').then(() => undefined);
        }

        const workspaceRoot = folder ? folder.uri.fsPath : path.dirname(config.program);
        const resolvedProgram = path.resolve(workspaceRoot, config.program);
        const programDir = path.dirname(resolvedProgram);
        const baseName = path.basename(resolvedProgram, path.extname(resolvedProgram));

        if (!config.cwd) {
            config.cwd = workspaceRoot;
        }
        if (!config.workspaceFolder) {
            config.workspaceFolder = workspaceRoot;
        }

        // Resolve .hex file (_16.hex first, then .hex, then any *_16.hex in the same folder)
        if (!config.hexFile) {
            const hex16 = findSiblingFile(programDir, baseName, '_16.hex');
            const hexPlain = findSiblingFile(programDir, baseName, '.hex');
            if (fs.existsSync(hex16)) {
                config.hexFile = hex16;
            } else if (fs.existsSync(hexPlain)) {
                config.hexFile = hexPlain;
            } else {
                const entries = fs.existsSync(programDir) ? fs.readdirSync(programDir) : [];
                const fallbackHex = entries.find(f => f.toLowerCase().endsWith('_16.hex'))
                    || entries.find(f => f.toLowerCase().endsWith('.hex'));
                config.hexFile = fallbackHex ? path.join(programDir, fallbackHex) : hex16;
            }
        }

        // Resolve .lst file
        if (!config.listingFile) {
            const lstExact = findSiblingFile(programDir, baseName, '.lst');
            if (fs.existsSync(lstExact)) {
                config.listingFile = lstExact;
            } else {
                const entries = fs.existsSync(programDir) ? fs.readdirSync(programDir) : [];
                const fallbackLst = entries.find(f => f.toLowerCase().endsWith('.lst'));
                config.listingFile = fallbackLst ? path.join(programDir, fallbackLst) : lstExact;
            }
        }

        const resolvedHex = path.resolve(config.cwd, config.hexFile);
        const resolvedLst = path.resolve(config.cwd, config.listingFile);

        if (!fs.existsSync(resolvedHex)) {
            return vscode.window
                .showErrorMessage(`Missing Intel HEX file (looked for: ${resolvedHex}). Assemble ${path.basename(resolvedProgram)} first.`)
                .then(() => undefined);
        }
        if (!fs.existsSync(resolvedLst)) {
            return vscode.window
                .showErrorMessage(`Missing listing file (looked for: ${resolvedLst}). Assemble with --P (--printout) first.`)
                .then(() => undefined);
        }

        return config;
    }
}

function activate(context) {
    const provider = new DigitalDebugConfigurationProvider();
    context.subscriptions.push(
        vscode.debug.registerDebugConfigurationProvider('digital-cpu', provider)
    );

    const factory = {
        createDebugAdapterDescriptor(_session) {
            return new vscode.DebugAdapterInlineImplementation(new DigitalDebugSession());
        }
    };
    context.subscriptions.push(
        vscode.debug.registerDebugAdapterDescriptorFactory('digital-cpu', factory)
    );
}

function deactivate() {}

module.exports = { activate, deactivate };
