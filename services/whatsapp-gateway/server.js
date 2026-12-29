import 'dotenv/config';
import express from 'express';
import {
    connectTenant,
    getQr,
    getStatus,
    logoutTenant,
    restoreSavedSessions,
    sendMessage,
} from './sessionManager.js';

const HOST = process.env.HOST || '127.0.0.1';
const PORT = Number.parseInt(process.env.PORT || '3100', 10);
const API_KEY = String(process.env.WA_GATEWAY_API_KEY || '').trim();

if (!API_KEY || API_KEY.length < 16) {
    console.error('[whatsapp-gateway] WA_GATEWAY_API_KEY must be set (at least 16 characters).');
    process.exit(1);
}

const app = express();
app.disable('x-powered-by');
app.use(express.json({ limit: '64kb' }));

app.get('/health', (_req, res) => {
    res.json({ ok: true, service: 'isp-whatsapp-gateway', uptime: Math.floor(process.uptime()) });
});

app.use((req, res, next) => {
    const provided = String(req.headers['x-wa-api-key'] || '').trim();
    if (!provided || provided !== API_KEY) {
        return res.status(401).json({ ok: false, error: 'Unauthorized' });
    }
    return next();
});

app.get('/status/:tenantId', (req, res) => {
    try {
        return res.json({ ok: true, data: getStatus(req.params.tenantId) });
    } catch (err) {
        return res.status(400).json({ ok: false, error: err.message });
    }
});

app.post('/connect/:tenantId', async (req, res) => {
    try {
        const data = await connectTenant(req.params.tenantId);
        return res.json({ ok: true, data });
    } catch (err) {
        return res.status(500).json({ ok: false, error: err.message });
    }
});

app.get('/qr/:tenantId', (req, res) => {
    try {
        return res.json({ ok: true, data: getQr(req.params.tenantId) });
    } catch (err) {
        return res.status(400).json({ ok: false, error: err.message });
    }
});

app.post('/send', async (req, res) => {
    try {
        const { tenantId, phone, message } = req.body || {};
        const data = await sendMessage(tenantId, phone, message);
        return res.json({ ok: true, data });
    } catch (err) {
        return res.status(422).json({ ok: false, error: err.message });
    }
});

app.post('/logout/:tenantId', async (req, res) => {
    try {
        const data = await logoutTenant(req.params.tenantId);
        return res.json({ ok: true, data });
    } catch (err) {
        return res.status(500).json({ ok: false, error: err.message });
    }
});

app.listen(PORT, HOST, () => {
    console.log(`[whatsapp-gateway] Listening on http://${HOST}:${PORT}`);
    restoreSavedSessions().catch((err) => {
        console.error('[whatsapp-gateway] Session restore failed:', err.message);
    });
});
