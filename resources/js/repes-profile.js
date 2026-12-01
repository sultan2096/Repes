/**
 * Gestion autonome de la double authentification sur la page profil.
 * Aucun eval, aucune dépendance Alpine : manipulation DOM directe,
 * compatible avec la politique CSP stricte (script-src 'self').
 * Dialogue avec les points d'accès JSON de Laravel Fortify.
 */

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

async function api(path, method = 'GET', body = null) {
    const options = {
        method,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        },
    };
    if (body) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }
    const response = await fetch(path, options);
    let data = null;
    try {
        data = await response.json();
    } catch (e) {
        data = null;
    }
    return { ok: response.ok, status: response.status, data };
}

function show(el) { el?.classList.remove('hidden'); }
function hide(el) { el?.classList.add('hidden'); }

export function initRepesProfile() {
    const root = document.getElementById('repes-2fa');
    if (!root) return;

    const el = {
        stepPassword: document.getElementById('twofa-step-password'),
        password: document.getElementById('twofa-password'),
        confirmPassword: document.getElementById('twofa-confirm-password'),
        passwordError: document.getElementById('twofa-password-error'),
        cancel: document.getElementById('twofa-cancel'),
        stepQr: document.getElementById('twofa-step-qr'),
        qr: document.getElementById('twofa-qr'),
        secret: document.getElementById('twofa-secret'),
        code: document.getElementById('twofa-code'),
        confirmCode: document.getElementById('twofa-confirm-code'),
        codeError: document.getElementById('twofa-code-error'),
        recovery: document.getElementById('twofa-recovery'),
        codes: document.getElementById('twofa-codes'),
        regenerate: document.getElementById('twofa-regenerate'),
        enable: document.getElementById('twofa-enable'),
        showCodes: document.getElementById('twofa-show-codes'),
        disable: document.getElementById('twofa-disable'),
        feedback: document.getElementById('twofa-feedback'),
    };
    const i18n = {
        passwordRequired: root.dataset.msgPasswordRequired,
        passwordIncorrect: root.dataset.msgPasswordIncorrect,
        enableError: root.dataset.msgEnableError,
        codeIncorrect: root.dataset.msgCodeIncorrect,
        enabled: root.dataset.msgEnabled,
        disabled: root.dataset.msgDisabled,
        disableError: root.dataset.msgDisableError,
    };

    let pendingAction = null; // 'enable' | 'disable' | 'codes'

    function feedback(message, isError = false) {
        if (!el.feedback) return;
        el.feedback.textContent = message;
        el.feedback.className = 'rounded-xl px-4 py-2.5 text-sm font-semibold ' +
            (isError ? 'bg-red-50 text-red-700' : 'bg-[#00853F]/10 text-[#00853F]');
        show(el.feedback);
    }

    function renderCodes(codes) {
        if (!el.codes || !Array.isArray(codes)) return;
        el.codes.innerHTML = '';
        codes.forEach((code) => {
            const span = document.createElement('span');
            span.className = 'rounded-lg bg-slate-100 px-3 py-1.5 text-center';
            span.textContent = code;
            el.codes.appendChild(span);
        });
        show(el.recovery);
    }

    async function confirmPassword() {
        hide(el.passwordError);
        const password = el.password?.value || '';
        if (!password) {
            if (el.passwordError) {
                el.passwordError.textContent = i18n.passwordRequired || 'Mot de passe requis.';
                show(el.passwordError);
            }
            return false;
        }
        const res = await api('/user/confirm-password', 'POST', { password });
        if (!res.ok) {
            if (el.passwordError) {
                el.passwordError.textContent = i18n.passwordIncorrect || 'Mot de passe incorrect.';
                show(el.passwordError);
            }
            return false;
        }
        hide(el.stepPassword);
        if (el.password) el.password.value = '';
        return true;
    }

    async function startEnable() {
        const res = await api('/user/two-factor-authentication', 'POST');
        if (!res.ok) {
            feedback(i18n.enableError || 'Impossible d’activer la double authentification.', true);
            return;
        }
        const [qr, secret] = await Promise.all([
            api('/user/two-factor-qr-code'),
            api('/user/two-factor-secret-key'),
        ]);
        if (qr.ok && qr.data?.svg && el.qr) {
            el.qr.innerHTML = qr.data.svg;
        }
        if (secret.ok && secret.data?.secretKey && el.secret) {
            el.secret.textContent = secret.data.secretKey;
        }
        show(el.stepQr);
        el.code?.focus();
    }

    async function confirmCode() {
        hide(el.codeError);
        const code = el.code?.value || '';
        const res = await api('/user/confirmed-two-factor-authentication', 'POST', { code });
        if (!res.ok) {
            if (el.codeError) {
                el.codeError.textContent = i18n.codeIncorrect || 'Code invalide, vérifiez votre application.';
                show(el.codeError);
            }
            return;
        }
        const codes = await api('/user/two-factor-recovery-codes');
        if (codes.ok) renderCodes(codes.data);
        feedback(i18n.enabled || 'Double authentification activée.');
        setTimeout(() => window.location.reload(), 1600);
    }

    async function disable2fa() {
        const res = await api('/user/two-factor-authentication', 'DELETE');
        if (!res.ok) {
            feedback(i18n.disableError || 'Impossible de désactiver la double authentification.', true);
            return;
        }
        feedback(i18n.disabled || 'Double authentification désactivée.');
        setTimeout(() => window.location.reload(), 1200);
    }

    async function loadCodes() {
        const res = await api('/user/two-factor-recovery-codes');
        if (res.ok) renderCodes(res.data);
    }

    async function runPending() {
        const ok = await confirmPassword();
        if (!ok) return;
        if (pendingAction === 'enable') await startEnable();
        else if (pendingAction === 'disable') await disable2fa();
        else if (pendingAction === 'codes') await loadCodes();
        pendingAction = null;
    }

    function askPasswordThen(action) {
        pendingAction = action;
        show(el.stepPassword);
        el.password?.focus();
    }

    el.enable?.addEventListener('click', () => askPasswordThen('enable'));
    el.disable?.addEventListener('click', () => askPasswordThen('disable'));
    el.showCodes?.addEventListener('click', () => askPasswordThen('codes'));
    el.confirmPassword?.addEventListener('click', runPending);
    el.password?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); runPending(); } });
    el.cancel?.addEventListener('click', () => { hide(el.stepPassword); pendingAction = null; });
    el.confirmCode?.addEventListener('click', confirmCode);
    el.code?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); confirmCode(); } });
    el.regenerate?.addEventListener('click', async () => {
        const res = await api('/user/two-factor-recovery-codes', 'POST');
        if (res.ok) {
            const codes = await api('/user/two-factor-recovery-codes');
            if (codes.ok) renderCodes(codes.data);
        }
    });
}
