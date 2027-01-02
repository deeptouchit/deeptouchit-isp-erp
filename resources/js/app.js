(function () {
    'use strict';

    function postToFlutter(payload) {
        try {
            if (window.FlutterBridge && typeof window.FlutterBridge.postMessage === 'function') {
                window.FlutterBridge.postMessage(JSON.stringify(payload));
                return true;
            }
        } catch (e) {
            // Fall back to standard browser behavior if native channel rejects.
        }
        return false;
    }

    function fallbackCopyText(text) {
        return new Promise(function (resolve, reject) {
            try {
                const ta = document.createElement('textarea');
                ta.value = String(text ?? '');
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.top = '-9999px';
                ta.style.left = '-9999px';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                ta.setSelectionRange(0, ta.value.length);
                const ok = document.execCommand('copy');
                document.body.removeChild(ta);
                if (ok) {
                    resolve(true);
                } else {
                    reject(new Error('execCommand copy failed'));
                }
            } catch (err) {
                reject(err);
            }
        });
    }

    function showToast(message, type) {
        const msg = String(message ?? '').trim();
        if (!msg) return;

        if (window.Swal && typeof window.Swal.fire === 'function') {
            const icon = type === 'error' ? 'error' : (type === 'warning' ? 'warning' : (type === 'success' ? 'success' : 'info'));
            window.Swal.fire({
                icon: icon,
                text: msg,
                toast: true,
                position: 'top-end',
                timer: 3500,
                showConfirmButton: false,
            });
            return;
        }

        const existing = document.getElementById('app-bridge-toast');
        if (existing) existing.remove();

        const colors = {
            error: { bg: '#fff1f2', border: '#fecdd3', text: '#9f1239' },
            warning: { bg: '#fffbeb', border: '#fde68a', text: '#92400e' },
            success: { bg: '#ecfdf5', border: '#a7f3d0', text: '#065f46' },
            info: { bg: '#f0f9ff', border: '#bae6fd', text: '#0c4a6e' },
        };
        const palette = colors[type] || colors.info;

        const el = document.createElement('div');
        el.id = 'app-bridge-toast';
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        el.textContent = msg;
        el.style.cssText = [
            'position:fixed',
            'left:50%',
            'bottom:76px',
            'transform:translateX(-50%)',
            'z-index:99999',
            'max-width:min(92vw,380px)',
            'padding:10px 14px',
            'border-radius:10px',
            'border:1px solid ' + palette.border,
            'background:' + palette.bg,
            'color:' + palette.text,
            'font-size:12.5px',
            'font-weight:600',
            'line-height:1.4',
            'box-shadow:0 10px 25px -8px rgba(15,23,42,0.22)',
            'text-align:center',
        ].join(';');

        document.body.appendChild(el);
        setTimeout(function () {
            if (el && el.parentNode) el.parentNode.removeChild(el);
        }, 3800);
    }

    const AppBridge = {
        isNative: function () {
            return Boolean(window.FlutterBridge && typeof window.FlutterBridge.postMessage === 'function');
        },

        notify: function (message, type) {
            showToast(message, type || 'info');
        },

        print: function (url) {
            const targetUrl = url || window.location.href;
            if (postToFlutter({ action: 'print', url: targetUrl })) {
                return true;
            }
            if (url && url !== window.location.href) {
                window.open(url, '_blank', 'noopener,noreferrer');
                return true;
            }
            window.print();
            return true;
        },

        download: function (url, filename) {
            if (!url) return false;
            if (postToFlutter({ action: 'download', url: url, filename: filename || '' })) {
                return true;
            }
            const a = document.createElement('a');
            a.href = url;
            if (filename) a.download = filename;
            a.rel = 'noopener noreferrer';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            return true;
        },

        openExternal: function (url) {
            if (!url) return false;
            if (postToFlutter({ action: 'openExternal', url: url })) {
                return true;
            }
            window.open(url, '_blank', 'noopener,noreferrer');
            return true;
        },

        copyText: function (text) {
            const value = String(text ?? '');
            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function' && window.isSecureContext) {
                return navigator.clipboard.writeText(value).then(
                    function () { return true; },
                    function () { return fallbackCopyText(value); }
                );
            }
            return fallbackCopyText(value);
        },

        share: function (data) {
            const payload = {
                title: data && data.title ? String(data.title) : document.title,
                text: data && data.text ? String(data.text) : '',
                url: data && data.url ? String(data.url) : window.location.href,
            };
            if (postToFlutter({ action: 'share', title: payload.title, text: payload.text, url: payload.url })) {
                return Promise.resolve(true);
            }
            if (navigator.share) {
                return navigator.share(payload).then(function () { return true; }).catch(function () { return false; });
            }
            return AppBridge.copyText(payload.url);
        },

        haptic: function (type) {
            return postToFlutter({ action: 'haptic', type: type || 'light' });
        },

        registerFcmToken: function (token, platform, deviceName) {
            const cleanToken = String(token ?? '').trim();
            if (!cleanToken) return Promise.resolve({ ok: false });
            try {
                window.dispatchEvent(new CustomEvent('appbridge:fcm-token', {
                    detail: { token: cleanToken, platform: platform || '', deviceName: deviceName || '' },
                }));
            } catch (e) {}

            const path = window.location.pathname || '';
            const endpoint = path.startsWith('/admin')
                ? '/admin/device-tokens'
                : (path.startsWith('/customer') ? '/customer/device-tokens' : '');

            if (!endpoint) {
                return Promise.resolve({ ok: true, token: cleanToken, skipped: true });
            }

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            return fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    fcm_token: cleanToken,
                    platform: platform || 'android',
                    device_name: deviceName || null,
                }),
            }).then(function (res) {
                return res.json().then(function (data) {
                    return { ok: res.ok, data: data };
                });
            }).catch(function () {
                return { ok: false };
            });
        },
    };

    window.AppBridge = AppBridge;
    window.copyToClipboard = AppBridge.copyText;
})();
