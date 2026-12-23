const WebSocket = require('ws');

const PORT = 8080;
const wss = new WebSocket.Server({ port: PORT });

console.log(`WebSocket server berjalan di ws://localhost:${PORT}`);

wss.on('connection', (ws) => {
  ws.on('message', (raw) => {
    const text = raw.toString().trim();
    if (!text) return;

    let payload;
    try {
      const parsed = JSON.parse(text);
      payload = {
        event: parsed.event || 'TRANSAKSI_UPDATED',
        message: parsed.message || 'Data transaksi diperbarui',
        data: parsed.data || {},
        timestamp: parsed.timestamp || new Date().toISOString(),
      };
    } catch (_) {
      payload = {
        event: 'RAW_EVENT',
        message: text,
        data: {},
        timestamp: new Date().toISOString(),
      };
    }

    const encoded = JSON.stringify(payload);
    wss.clients.forEach((client) => {
      if (client.readyState === WebSocket.OPEN) {
        client.send(encoded);
      }
    });
  });
});