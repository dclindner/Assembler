const net = require('net');

class DigitalClient {
    constructor(host = '127.0.0.1', port = 41114) {
        this.host = host;
        this.port = port;
    }

    sendCommand(command) {
        return new Promise((resolve, reject) => {
            const client = new net.Socket();
            let recvBuffer = Buffer.alloc(0);
            let settled = false;

            const finish = (err, result) => {
                if (settled) return;
                settled = true;
                client.destroy();
                if (err) reject(err);
                else resolve(result);
            };

            client.setTimeout(2000);

            client.connect(this.port, this.host, () => {
                const payload = Buffer.from(command, 'utf8');
                const header = Buffer.alloc(2);
                header.writeUInt16BE(payload.length, 0);
                client.write(Buffer.concat([header, payload]));
            });

            client.on('data', (chunk) => {
                recvBuffer = Buffer.concat([recvBuffer, chunk]);
                if (recvBuffer.length >= 2) {
                    const expectedLen = recvBuffer.readUInt16BE(0);
                    if (recvBuffer.length >= 2 + expectedLen) {
                        const response = recvBuffer.subarray(2, 2 + expectedLen).toString('utf8');
                        if (response.startsWith('ok')) {
                            const parts = response.split(':');
                            const pc = parts[1] ? parseInt(parts[1], 16) : null;
                            finish(null, { ok: true, pc, raw: response });
                        } else {
                            finish(new Error(`Digital error: ${response}`));
                        }
                    }
                }
            });

            client.on('timeout', () => finish(new Error(`Timeout waiting for reply to "${command}"`)));
            client.on('close', () => finish(new Error(`Socket closed without reply for "${command}"`)));
            client.on('error', (err) => finish(err));
        });
    }

    start(hexPath) { return this.sendCommand(`start:${hexPath}`); }
    debug(hexPath) { return this.sendCommand(`debug:${hexPath}`); }
    step()         { return this.sendCommand('step'); }
    run()          { return this.sendCommand('run'); }
    stop()         { return this.sendCommand('stop'); }
}

module.exports = { DigitalClient };
