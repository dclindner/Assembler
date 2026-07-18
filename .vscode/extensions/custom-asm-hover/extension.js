const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

function activate(context) {
    console.log("=== CUSTOM ASM HOVER & JUMP EXTENSION ACTIVE ===");

    const selector = [
        { scheme: 'file', language: 'asm' }
    ];

    // --- 1. HOVER PROVIDER ---
    const hoverProvider = vscode.languages.registerHoverProvider(selector, {
        provideHover(document, position, token) {
            const range = document.getWordRangeAtPosition(position);
            if (!range) return null;
            
            const hoveredWord = document.getText(range);
            const fileText = document.getText();

            // Check for .extern declaration first
            const externRegex = new RegExp(`\\.extern\\s+([^\\n\\r]*\\b${hoveredWord}\\b[^\\n\\r]*)`, 'i');
            if (externRegex.test(fileText)) {
                const markdown = new vscode.MarkdownString();
                markdown.appendMarkdown(`**External Definition**\n\n`);
                markdown.appendMarkdown(`This label is declared externally via a \`.extern\` directive.`);
                return new vscode.Hover(markdown);
            }

            // Search the current active file for local directives/labels
            let result = findDefinitionInText(fileText, hoveredWord);
            if (result) return createHoverWindow(hoveredWord, result);

            // If not found, look for .include directives
            const includeRegex = /\.include\s+(\S+)/gi;
            let match;
            const searchedFiles = new Set([document.fileName]);

            while ((match = includeRegex.exec(fileText)) !== null) {
                let relativePath = match[1].replace(/['"]/g, '');
                const currentDir = path.dirname(document.fileName);
                const absolutePath = path.resolve(currentDir, relativePath);

                const foundData = searchExternalFile(absolutePath, hoveredWord, searchedFiles);
                if (foundData) {
                    return createHoverWindow(hoveredWord, foundData, path.basename(absolutePath));
                }
            }

            return null;
        }
    });

    // --- 2. JUMP TO DEFINITION PROVIDER ---
    const definitionProvider = vscode.languages.registerDefinitionProvider(selector, {
        provideDefinition(document, position, token) {
            const range = document.getWordRangeAtPosition(position);
            if (!range) return null;

            const targetWord = document.getText(range);
            const lines = document.getText().split(/\r?\n/);

            // Scan lines to look for the definition location in the current file
            for (let i = 0; i < lines.length; i++) {
                const lineText = lines[i];

                // Check for directives (.define, DS, DB, DW)
                const defineMatch = lineText.match(new RegExp(`\\.define\\s+${targetWord}\\s*=`, 'i'));
                const dataMatch = lineText.match(new RegExp(`(?:^|\\b)${targetWord}\\s+(?:DS|DB|DW)\\b`, 'i'));
                
                // Check for code labels (start: or main::)
                const labelMatch = lineText.match(new RegExp(`^\\s*${targetWord}\\s*(::|:)`));

                if (defineMatch || dataMatch || labelMatch) {
                    // Return the exact file location. VS Code handles the jump logic automatically.
                    return new vscode.Location(document.uri, new vscode.Position(i, 0));
                }
            }

            // Note: Expanding this to scan inside .include files requires returning 
            // vscode.Uri.file(absolutePath) instead of document.uri if you want cross-file jumping.
            return null;
        }
    });

    context.subscriptions.push(hoverProvider, definitionProvider);
}

// Helper to look for definitions inside a raw string block
function findDefinitionInText(text, word) {
    // Check for code labels (e.g., start: or main::)
    // Matches start of line or space, followed by the word, followed by 1 or 2 colons
    const labelRegex = new RegExp(`(?:^|\\s)${word}\\s*(::|:)`);
    const labelMatch = text.match(labelRegex);
    if (labelMatch) {
        const scope = labelMatch[1] === '::' ? 'Global Scope' : 'Local Scope';
        return { type: 'label', scope: scope, fullLine: labelMatch[0].trim() };
    }

    // Check .define structure
    const defineRegex = new RegExp(`\\.define\\s+${word}\\s*=\\s*(\\S+)`, 'i');
    const defineMatch = text.match(defineRegex);
    if (defineMatch) {
        return { type: 'define', value: defineMatch[1] };
    }

    // Check Data Directives (DS, DB, DW) structure
    const dsRegex = new RegExp(`(?:^|\\b)${word}\\s+(DS|DB|DW)\\s+(.+)`, 'i');
    const dsMatch = text.match(dsRegex);
    if (dsMatch) {
        return { 
            type: 'data', 
            directive: dsMatch[1].toUpperCase(), 
            value: dsMatch[2].trim() 
        };
    }

    return null;
}

// Recursive helper to safely traverse and scan imported include paths
function searchExternalFile(filePath, word, searchedFiles) {
    if (searchedFiles.has(filePath)) return null;
    searchedFiles.add(filePath);
    if (!fs.existsSync(filePath)) return null;

    try {
        const fileContent = fs.readFileSync(filePath, 'utf8');
        const result = findDefinitionInText(fileContent, word);
        if (result) return result;

        const includeRegex = /\.include\s+(\S+)/gi;
        let match;
        while ((match = includeRegex.exec(fileContent)) !== null) {
            let relativePath = match[1].replace(/['"]/g, '');
            const currentDir = path.dirname(filePath);
            const absolutePath = path.resolve(currentDir, relativePath);

            const foundData = searchExternalFile(absolutePath, word, searchedFiles);
            if (foundData) return foundData;
        }
    } catch (err) {
        console.error(`Error reading include file ${filePath}:`, err);
    }
    return null;
}

// Helper to clean up formatting and output the Markdown block
function createHoverWindow(word, data, originFile = null) {
    const markdown = new vscode.MarkdownString();
    const sourceLabel = originFile ? ` *(from ${originFile})*` : '';

    if (data.type === 'label') {
        markdown.appendMarkdown(`**Code Label (${data.scope})**${sourceLabel}\n\n`);
        markdown.appendCodeblock(`${data.fullLine}`, 'asm');
    } else if (data.type === 'define') {
        markdown.appendMarkdown(`**Constant Value:** \`${data.value}\`${sourceLabel}\n\n`);
        markdown.appendCodeblock(`.define ${word} = ${data.value}`, 'asm');
    } else if (data.type === 'data') {
        const typeNames = { 'DS': 'String', 'DB': 'Byte', 'DW': 'Word' };
        const typeName = typeNames[data.directive] || 'Data';
        markdown.appendMarkdown(`**Data ${typeName} Definition:**${sourceLabel}\n\n`);
        markdown.appendCodeblock(`${word} ${data.directive} ${data.value}`, 'asm');
    }

    return new vscode.Hover(markdown);
}

function deactivate() {}

module.exports = { activate, deactivate };
