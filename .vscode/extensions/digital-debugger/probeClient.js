const net = require('net');

class ProbeClient {
    constructor(host = '127.0.0.1', port = 41115) {
        this.host = host;
        this.port = port;
    }

    send(payloadObj) {
        return new Promise((resolve, reject) => {
            const client = new net.Socket();
            let data = '';

            client.setTimeout(500);
            client.connect(this.port, this.host, () => {
                client.write(JSON.stringify(payloadObj) + '\n');
            });

            client.on('data', (chunk) => { data += chunk.toString('utf8'); });
            client.on('end', () => {
                try {
                    resolve(JSON.parse(data));
                } catch (e) {
                    reject(new Error(`Invalid JSON from probe: ${data}`));
                }
            });
            client.on('timeout', () => { client.destroy(); reject(new Error('Probe timeout')); });
            client.on('error', (err) => reject(err));
        });
    }

    async setBreakpoints(addresses) {
        try { return await this.send({ cmd: 'setBreakpoints', addrs: addresses }); }
        catch { return null; }
    }

    async getRegisters() {
        try { return await this.send({ cmd: 'getRegisters' }); }
        catch { return {}; }
    }

    async readMemory(offset, length) {
        try { return await this.send({ cmd: 'readMem', offset, length }); }
        catch { return null; }
    }
}

module.exports = { ProbeClient };
