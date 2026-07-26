const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

function activate(context) {
    // const myLogChannel = vscode.window.createOutputChannel("My Extension Logs");
    // myLogChannel.appendLine("=== CUSTOM ASM HOVER & JUMP EXTENSION ACTIVE ===");
    // myLogChannel.show(true);

    const selector = [{ scheme: 'file', language: 'asm' }];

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

            // Look for .include directives
            const includeRegex = /\.include\s+(\S+)/gi;
            let match;
            const searchedFiles = new Set([document.fileName]);

            while ((match = includeRegex.exec(fileText)) !== null) {
                let relativePath = match[1].replace(/['"]/g, '');
                const currentDir = path.dirname(document.fileName);
                let absolutePath = path.resolve(currentDir, relativePath);

                // PATH FIX: Fallback to workspace root if file isn't found locally
                if (!fs.existsSync(absolutePath)) {
                    const workspaceFolders = vscode.workspace.workspaceFolders;
                    if (workspaceFolders && workspaceFolders.length > 0) {
                        const fallback = path.resolve(workspaceFolders[0].uri.fsPath, relativePath);
                        if (fs.existsSync(fallback)) absolutePath = fallback;
                    }
                }

                const foundData = searchExternalFile(absolutePath, hoveredWord, searchedFiles);
                if (foundData) {
                    // myLogChannel.appendLine("Found Data Path: " + foundData.uri.fsPath);
                    // myLogChannel.appendLine("Absolute Path: " + absolutePath);
                    return createHoverWindow(hoveredWord, foundData, foundData.uri.fsPath);
                }
            }
            return null;
        }
    });

    // --- 2. DEFINITION PROVIDER (JUMP) ---
    const definitionProvider = vscode.languages.registerDefinitionProvider(selector, {
        provideDefinition(document, position, token) {
            const range = document.getWordRangeAtPosition(position);
            if (!range) return null;

            const hoveredWord = document.getText(range);
            const fileText = document.getText();

            // Check local file
            const localResult = findDefinitionInText(fileText, hoveredWord);
            if (localResult) {
                return new vscode.Location(document.uri, new vscode.Position(localResult.line, localResult.character));
            }

            // Search includes
            const includeRegex = /\.include\s+(\S+)/gi;
            let match;
            const searchedFiles = new Set([document.fileName]);

            while ((match = includeRegex.exec(fileText)) !== null) {
                let relativePath = match[1].replace(/['"]/g, '');
                const currentDir = path.dirname(document.fileName);
                let absolutePath = path.resolve(currentDir, relativePath);

                // PATH FIX: Fallback to workspace root if file isn't found locally
                if (!fs.existsSync(absolutePath)) {
                    const workspaceFolders = vscode.workspace.workspaceFolders;
                    if (workspaceFolders && workspaceFolders.length > 0) {
                        const fallback = path.resolve(workspaceFolders[0].uri.fsPath, relativePath);
                        if (fs.existsSync(fallback)) absolutePath = fallback;
                    }
                }

                const foundData = searchExternalFile(absolutePath, hoveredWord, searchedFiles);
                if (foundData) {
                    return new vscode.Location(foundData.uri, new vscode.Position(foundData.line, foundData.character));
                }
            }
            return null;
        }
    });
    
    // --- 3. DOCUMENT SYMBOL PROVIDER (OUTLINE VIEW WITH COMMENT FILTERING) ---
    const documentSymbolProvider = vscode.languages.registerDocumentSymbolProvider(selector, {
        provideDocumentSymbols(document, token) {
            const symbols = [];
            const lineCount = document.lineCount;
            const fullText = document.getText();

            // Find ranges of all block comments /* ... */ to ignore them safely
            const blockCommentRegex = /\/\*[\s\S]*?\*\//g;
            const blockCommentRanges = [];
            let blockMatch;

            while ((blockMatch = blockCommentRegex.exec(fullText)) !== null) {
                blockCommentRanges.push({
                    start: blockMatch.index,
                    end: blockMatch.index + blockMatch[0].length
                });
            }

            // Target regex patterns for symbol matching
            const labelRegex = /(?:^|\s)([a-zA-Z_][a-zA-Z0-9_]*)\s*(::|:)/;
            const defineRegex = /\.define\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*=\s*(\S+)/i;
            const dataRegex = /(?:^|\b)([a-zA-Z_][a-zA-Z0-9_]*)\s+(DS|DB|DW)\s+(.+)/i;

            for (let i = 0; i < lineCount; i++) {
                const currentLine = document.lineAt(i);
                let text = currentLine.text;

                // 1. Skip inline comments completely (; or //)
                const inlineCommentIdx = text.search(/;| \/\/|\/\//);
                if (inlineCommentIdx !== -1) {
                    text = text.substring(0, inlineCommentIdx);
                }

                // If line is blank or just comment whitespace, save execution cycles
                if (!text.trim()) continue;

                // 2. Map line index bounds to skip text buried in global multi-line block comments
                const lineOffsetStart = document.offsetAt(new vscode.Position(i, 0));
                const isInBlockComment = blockCommentRanges.some(range => 
                    lineOffsetStart >= range.start && lineOffsetStart <= range.end
                );
                if (isInBlockComment) continue;

                // Match Code Labels
                const labelMatch = text.match(labelRegex);
                if (labelMatch) {
                    const name = labelMatch[1];
                    const isGlobal = labelMatch[2] === '::';
                    const charIndex = text.indexOf(name);
                    const position = new vscode.Position(i, charIndex >= 0 ? charIndex : 0);
                    const range = currentLine.range;

                    symbols.push(new vscode.DocumentSymbol(
                        name,
                        isGlobal ? 'Global Label' : 'Local Label',
                        isGlobal ? vscode.SymbolKind.Function : vscode.SymbolKind.Method,
                        range,
                        new vscode.Range(position, position)
                    ));
                    continue;
                }

                // Match Defines
                const defineMatch = text.match(defineRegex);
                if (defineMatch) {
                    const name = defineMatch[1];
                    const val = defineMatch[2];
                    const charIndex = text.indexOf(name);
                    const position = new vscode.Position(i, charIndex >= 0 ? charIndex : 0);
                    const range = currentLine.range;

                    symbols.push(new vscode.DocumentSymbol(
                        name,
                        `= ${val}`,
                        vscode.SymbolKind.Constant,
                        range,
                        new vscode.Range(position, position)
                    ));
                    continue;
                }

                // Match Data Directives
                const dataMatch = text.match(dataRegex);
                if (dataMatch) {
                    const name = dataMatch[1];
                    const type = dataMatch[2].toUpperCase();
                    const charIndex = text.indexOf(name);
                    const position = new vscode.Position(i, charIndex >= 0 ? charIndex : 0);
                    const range = currentLine.range;

                    symbols.push(new vscode.DocumentSymbol(
                        name,
                        `${type} allocation`,
                        vscode.SymbolKind.Variable,
                        range,
                        new vscode.Range(position, position)
                    ));
                }
            }
            return symbols;
        }
    });

    context.subscriptions.push(hoverProvider, definitionProvider, documentSymbolProvider);

}

// --- RECURSIVE FILE SCANNER ---
// function searchExternalFile(filePath, word, searchedFiles) {
//     if (searchedFiles.has(filePath)) return null;
//     searchedFiles.add(filePath);
//     if (!fs.existsSync(filePath)) return null;

//     try {
//         const fileContent = fs.readFileSync(filePath, 'utf8');
//         const result = findDefinitionInText(fileContent, word);
//         if (result) {
//             return { ...result, uri: vscode.Uri.file(filePath) };
//         }

//         const includeRegex = /\.include\s+(\S+)/gi;
//         let match;
//         while ((match = includeRegex.exec(fileContent)) !== null) {
//             let relativePath = match[1].replace(/['"]/g, '');
//             const currentDir = path.dirname(filePath);
//             let absolutePath = path.resolve(currentDir, relativePath);

//             // PATH FIX: Fallback to workspace root if nested includes break
//             if (!fs.existsSync(absolutePath)) {
//                 const workspaceFolders = vscode.workspace.workspaceFolders;
//                 if (workspaceFolders && workspaceFolders.length > 0) {
//                     const fallback = path.resolve(workspaceFolders[0].uri.fsPath, relativePath);
//                     if (fs.existsSync(fallback)) absolutePath = fallback;
//                 }
//             }

//             const foundData = searchExternalFile(absolutePath, word, searchedFiles);
//             if (foundData) return foundData;
//         }
//     } catch (err) {
//         console.error(`Error reading include file ${filePath}:`, err);
//     }
//     return null;
// }
function searchExternalFile(filePath, word, searchedFiles) {
  if (searchedFiles.has(filePath)) return null;
  searchedFiles.add(filePath);

  if (!fs.existsSync(filePath)) return null;

  try {
    const fileContent = fs.readFileSync(filePath, 'utf8');
    
    // 1. Check local file first
    const result = findDefinitionInText(fileContent, word);
    if (result) {
      return { ...result, uri: vscode.Uri.file(filePath) };
    }

    // 2. Localize regex to prevent state bleed across recursion
    const includeRegex = /\.include\s+(\S+)/gi; 
    let match;

    while ((match = includeRegex.exec(fileContent)) !== null) {
      let relativePath = match[1].replace(/['"]/g, '');
      const currentDir = path.dirname(filePath);
      let absolutePath = path.resolve(currentDir, relativePath);

      if (!fs.existsSync(absolutePath)) {
        const workspaceFolders = vscode.workspace.workspaceFolders;
        if (workspaceFolders && workspaceFolders.length > 0) {
          const fallback = path.resolve(workspaceFolders[0].uri.fsPath, relativePath);
          if (fs.existsSync(fallback)) absolutePath = fallback;
        }
      }

      // 3. Drill down into the child file
      const foundData = searchExternalFile(absolutePath, word, searchedFiles);
      
      // 4. Explicitly pass the child's valid result up the call stack
      if (foundData) return foundData; 
    }
  } catch (err) {
    console.error(`Error reading include file ${filePath}:`, err);
  }

  return null;
}


// --- FORMAT CONSOLE OUTPUT ---
function createHoverWindow(word, data, originFile = null) {
    const markdown = new vscode.MarkdownString();
    const displayFile = originFile ? path.basename(originFile) : null;
    const sourceLabel = displayFile ? ` *(from ${displayFile})*` : '';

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

// --- LINE-BY-LINE DEFINITION PARSER ---
function findDefinitionInText(text, word) {
    const lines = text.split(/\r?\n/);

    for (let i = 0; i < lines.length; i++) {
        const currentLine = lines[i];

        const labelRegex = new RegExp(`(?:^|\\s)${word}\\s*(::|:)`);
        const labelMatch = currentLine.match(labelRegex);
        if (labelMatch) {
            const scope = labelMatch[1] === '::' ? 'Global Scope' : 'Local Scope';
            const charIndex = currentLine.indexOf(word);
            return { 
                type: 'label', 
                scope: scope, 
                fullLine: currentLine.trim(),
                line: i,
                character: charIndex >= 0 ? charIndex : 0
            };
        }

        const defineRegex = new RegExp(`\\.define\\s+${word}\\s*=\\s*(\\S+)`, 'i');
        const defineMatch = currentLine.match(defineRegex);
        if (defineMatch) {
            const charIndex = currentLine.indexOf(word);
            return { 
                type: 'define', 
                value: defineMatch[1],
                line: i,
                character: charIndex >= 0 ? charIndex : 0
            };
        }

        const dsRegex = new RegExp(`(?:^|\\b)${word}\\s+(DS|DB|DW)\\s+(.+)`, 'i');
        const dsMatch = currentLine.match(dsRegex);
        if (dsMatch) {
            const charIndex = currentLine.indexOf(word);
            return { 
                type: 'data', 
                directive: dsMatch[1].toUpperCase(), 
                value: dsMatch[2].trim(),
                line: i,
                character: charIndex >= 0 ? charIndex : 0
            };
        }
    }
    return null;
}

function deactivate() {}

module.exports = { activate, deactivate };
