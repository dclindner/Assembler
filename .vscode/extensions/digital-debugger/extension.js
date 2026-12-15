const vscode = require('vscode');
const { DigitalDebugSession } = require('./debugSession');

function activate(context) {
    const factory = {
        createDebugAdapterDescriptor(_session) {
            return new vscode.DebugAdapterInlineImplementation(new DigitalDebugSession());
        }
    };

    context.subscriptions.push(
        vscode.debug.registerDebugAdapterDescriptorFactory('digital-asm', factory)
    );
}

function deactivate() {}

module.exports = { activate, deactivate };
