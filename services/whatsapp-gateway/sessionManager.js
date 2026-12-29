import fs from 'node:fs';
import path from 'node:path';
import pino from 'pino';
import QRCode from 'qrcode';
import makeWASocket, {
    DisconnectReason,
    fetchLatestBaileysVersion,
    useMultiFileAuthState,
} from '@whiskeysockets/baileys';

const sessionsDir = path.resolve(process.env.SESSIONS_DIR || './sessions');
const logLevel = process.env.LOG_LEVEL || 'warn';
const logger = pino({ level: logLevel });

/** @type {Map<string, any>} */
const sessions = new Map();

function sanitizeTenantId(raw) {
    const id = String(raw ?? '').trim();
    if (!/^\d+$/.test(id)) {
        throw new Error('Invalid tenantId');
    }
    return id;
}

function tenantSessionPath(tenantId) {
    return path.join(sessionsDir, `tenant-${tenantId}`);
}

function ensureSessionsRoot() {
    if (!fs.existsSync(sessionsDir)) {
        fs.mkdirSync(sessionsDir, { recursive: true, mode: 0o700 });
    }
}

function getOrCreateState(tenantId) {
    if (!sessions.has(tenantId)) {
        sessions.set(tenantId, {
            tenantId,
            sock: null,
            status: 'disconnected', // disconnected | connecting | qr_ready | connected
            qrDataUrl: null,
            connectedPhone: null,
            lastError: null,
            reconnecting: false,
            reconnectTimer: null,
            manualLogout: false,
            updatedAt: new Date().toISOString(),
        });
    }
    return sessions.get(tenantId);
}

function extractPhoneFromJid(jid) {
    if (!jid) return null;
    const base = String(jid).split('@')[0].split(':')[0];
    return /^\d+$/.test(base) ? base : null;
}

export function normalizeBdPhone(rawPhone) {
    let digits = String(rawPhone ?? '').replace(/\D+/g, '');
    if (!digits) return '';
    if (digits.startsWith('00')) digits = digits.slice(2);
    if (digits.startsWith('01') && digits.length === 11) {
        digits = `880${digits.slice(1)}`;
    } else if (digits.startsWith('1') && digits.length === 10) {
        digits = `880${digits}`;
    }
    return digits;
}

export function getStatus(rawTenantId) {
    const tenantId = sanitizeTenantId(rawTenantId);
    const dirExists = fs.existsSync(tenantSessionPath(tenantId));
    const entry = sessions.get(tenantId);

    if (!entry) {
        return {
            tenantId,
            status: 'disconnected',
            hasSavedSession: dirExists,
            connectedPhone: null,
            qrAvailable: false,
            lastError: null,
            updatedAt: null,
        };
    }

    return {
        tenantId,
        status: entry.status,
        hasSavedSession: dirExists,
        connectedPhone: entry.connectedPhone,
        qrAvailable: Boolean(entry.qrDataUrl),
        lastError: entry.lastError,
        updatedAt: entry.updatedAt,
    };
}

export function getQr(rawTenantId) {
    const tenantId = sanitizeTenantId(rawTenantId);
    const entry = sessions.get(tenantId);
    return {
        tenantId,
        status: entry?.status || 'disconnected',
        qrDataUrl: entry?.qrDataUrl || null,
        connectedPhone: entry?.connectedPhone || null,
        lastError: entry?.lastError || null,
    };
}

export async function connectTenant(rawTenantId) {
    const tenantId = sanitizeTenantId(rawTenantId);
    ensureSessionsRoot();

    const entry = getOrCreateState(tenantId);
    entry.manualLogout = false;

    if (entry.sock && (entry.status === 'connected' || entry.status === 'qr_ready' || entry.status === 'connecting')) {
        return getStatus(tenantId);
    }

    if (entry.reconnectTimer) {
        clearTimeout(entry.reconnectTimer);
        entry.reconnectTimer = null;
    }

    entry.status = 'connecting';
    entry.lastError = null;
    entry.qrDataUrl = null;
    entry.updatedAt = new Date().toISOString();

    const authDir = tenantSessionPath(tenantId);
    if (!fs.existsSync(authDir)) {
        fs.mkdirSync(authDir, { recursive: true, mode: 0o700 });
    }

    const { state, saveCreds } = await useMultiFileAuthState(authDir);

    let version;
    try {
        const latest = await fetchLatestBaileysVersion();
        version = latest.version;
    } catch {
        version = undefined;
    }

    const sock = makeWASocket({
        version,
        auth: state,
        logger,
        printQRInTerminal: false,
        browser: ['ISP Management', 'Chrome', '1.0.0'],
        syncFullHistory: false,
        markOnlineOnConnect: false,
    });

    entry.sock = sock;
    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            try {
                entry.qrDataUrl = await QRCode.toDataURL(qr, { width: 280, margin: 1 });
                entry.status = 'qr_ready';
                entry.lastError = null;
                entry.updatedAt = new Date().toISOString();
            } catch (err) {
                entry.lastError = `QR generation failed: ${err.message}`;
                entry.updatedAt = new Date().toISOString();
            }
        }

        if (connection === 'open') {
            entry.status = 'connected';
            entry.qrDataUrl = null;
            entry.connectedPhone = extractPhoneFromJid(sock.user?.id);
            entry.lastError = null;
            entry.reconnecting = false;
            entry.updatedAt = new Date().toISOString();
        }

        if (connection === 'close') {
            const statusCode = lastDisconnect?.error?.output?.statusCode;
            const loggedOut = statusCode === DisconnectReason.loggedOut || entry.manualLogout;

            entry.sock = null;
            entry.qrDataUrl = null;
            entry.updatedAt = new Date().toISOString();

            if (loggedOut) {
                entry.status = 'disconnected';
                entry.connectedPhone = null;
                entry.lastError = entry.manualLogout ? null : 'Logged out from WhatsApp device.';
                try {
                    fs.rmSync(authDir, { recursive: true, force: true });
                } catch {
                    // ignore cleanup errors
                }
                return;
            }

            entry.status = 'disconnected';
            entry.lastError = lastDisconnect?.error?.message || `Disconnected (code: ${statusCode ?? 'unknown'})`;

            if (!entry.reconnecting) {
                entry.reconnecting = true;
                entry.reconnectTimer = setTimeout(() => {
                    entry.reconnecting = false;
                    connectTenant(tenantId).catch((err) => {
                        entry.lastError = err.message;
                        entry.updatedAt = new Date().toISOString();
                    });
                }, 5000);
            }
        }
    });

    return getStatus(tenantId);
}

export async function sendMessage(rawTenantId, rawPhone, text) {
    const tenantId = sanitizeTenantId(rawTenantId);
    const phone = normalizeBdPhone(rawPhone);
    const message = String(text ?? '').trim();

    if (!phone || phone.length < 10) {
        throw new Error('Invalid recipient phone number.');
    }
    if (!message) {
        throw new Error('Message text is empty.');
    }

    const entry = sessions.get(tenantId);
    if (!entry || !entry.sock || entry.status !== 'connected') {
        throw new Error('WhatsApp session is not connected for this tenant.');
    }

    let jid = `${phone}@s.whatsapp.net`;
    try {
        const lookup = await entry.sock.onWhatsApp(phone);
        const match = Array.isArray(lookup) ? lookup.find((item) => item?.exists) : null;
        if (!match) {
            throw new Error(`Number ${phone} is not registered on WhatsApp.`);
        }
        if (match.jid) {
            jid = match.jid;
        }
    } catch (lookupErr) {
        if (String(lookupErr?.message || '').includes('not registered on WhatsApp')) {
            throw lookupErr;
        }
        logger.warn({ tenantId, phone, err: lookupErr?.message }, 'onWhatsApp lookup failed, falling back to default JID');
    }

    const result = await entry.sock.sendMessage(jid, { text: message });

    return {
        ok: true,
        tenantId,
        phone,
        jid,
        messageId: result?.key?.id || null,
    };
}

export async function logoutTenant(rawTenantId) {
    const tenantId = sanitizeTenantId(rawTenantId);
    const entry = getOrCreateState(tenantId);
    entry.manualLogout = true;

    if (entry.reconnectTimer) {
        clearTimeout(entry.reconnectTimer);
        entry.reconnectTimer = null;
    }

    if (entry.sock) {
        try {
            await entry.sock.logout();
        } catch {
            try {
                entry.sock.end();
            } catch {
                // ignore
            }
        }
    }

    entry.sock = null;
    entry.status = 'disconnected';
    entry.qrDataUrl = null;
    entry.connectedPhone = null;
    entry.lastError = null;
    entry.reconnecting = false;
    entry.updatedAt = new Date().toISOString();

    const authDir = tenantSessionPath(tenantId);
    try {
        fs.rmSync(authDir, { recursive: true, force: true });
    } catch {
        // ignore
    }

    return getStatus(tenantId);
}

export async function restoreSavedSessions() {
    ensureSessionsRoot();
    const dirs = fs.readdirSync(sessionsDir, { withFileTypes: true });
    for (const dirent of dirs) {
        if (!dirent.isDirectory()) continue;
        const match = dirent.name.match(/^tenant-(\d+)$/);
        if (!match) continue;
        const tenantId = match[1];
        const credsFile = path.join(sessionsDir, dirent.name, 'creds.json');
        if (!fs.existsSync(credsFile)) continue;

        connectTenant(tenantId).catch((err) => {
            logger.warn({ tenantId, err: err.message }, 'Failed to restore WhatsApp session');
        });
    }
}
