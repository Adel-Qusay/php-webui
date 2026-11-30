(() => {
    'use strict';

    const bootEl = document.getElementById('auth-bootstrap');
    const boot = bootEl ? JSON.parse(bootEl.textContent || '{}') : {};
    const basePath = boot.basePath || '';
    const useQueryRoute = Boolean(boot.useQueryRoute);
    const csrfToken = boot.csrfToken || '';
    const i18n = boot.i18n || {};

    function apiUrl(path) {
        if (!useQueryRoute) {
            return `${basePath}${path}`;
        }
        const qIdx = path.indexOf('?');
        const route = qIdx >= 0 ? path.slice(0, qIdx) : path;
        const extra = qIdx >= 0 ? `&${path.slice(qIdx + 1)}` : '';
        return `${basePath}/index.php?_route=${encodeURIComponent(route)}${extra}`;
    }

    const form = document.getElementById('authForm');
    const toggleBtn = document.getElementById('toggleAuthMode');
    const nameGroup = document.getElementById('nameFieldGroup');
    const nameInput = document.getElementById('authName');
    const heading = document.getElementById('authHeading');
    const submitBtn = document.getElementById('authSubmitBtn');
    const guestLangSelect = document.getElementById('guestLangSelect');

    if (typeof alertify !== 'undefined') {
        alertify.set('notifier', 'position', 'top-center');
    }

    if (guestLangSelect) {
        guestLangSelect.addEventListener('change', async () => {
            try {
                await fetch(apiUrl('/api/auth/locale'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({ language: guestLangSelect.value }),
                });
                window.location.reload();
            } catch {
                window.location.reload();
            }
        });
    }

    if (toggleBtn && form) {
        toggleBtn.addEventListener('click', () => {
            const isLogin = form.dataset.mode === 'login';
            const nextMode = isLogin ? 'register' : 'login';
            form.dataset.mode = nextMode;
            if (nameGroup) {
                nameGroup.classList.toggle('d-none', nextMode === 'login');
            }
            if (nameInput) {
                nameInput.required = nextMode === 'register';
            }
            if (heading) {
                heading.textContent = nextMode === 'register'
                    ? (i18n.sign_up || 'Create Account')
                    : (i18n.sign_in || 'Sign In');
            }
            if (submitBtn) {
                submitBtn.textContent = nextMode === 'register'
                    ? (i18n.sign_up || 'Create Account')
                    : (i18n.sign_in || 'Sign In');
            }
            toggleBtn.textContent = nextMode === 'register'
                ? (toggleBtn.dataset.loginLabel || 'Sign In')
                : (toggleBtn.dataset.registerLabel || 'Create Account');
        });
    }

    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const mode = form.dataset.mode || 'login';
            const endpoint = mode === 'register' ? '/api/auth/register' : '/api/auth/login';

            const payload = {
                name: nameInput ? nameInput.value.trim() : '',
                email: (document.getElementById('authEmail')?.value || '').trim(),
                password: document.getElementById('authPassword')?.value || '',
            };

            if (submitBtn) {
                submitBtn.disabled = true;
            }
            try {
                const res = await fetch(apiUrl(endpoint), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || i18n.error_generic || 'Authentication failed.');
                }
                window.location.assign(`${basePath}${data.redirect || '/'}`);
            } catch (err) {
                if (typeof alertify !== 'undefined') {
                    alertify.error(err.message || 'Error');
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        });
    }
    const creditEl = document.getElementById('ecDevCredit');
    if (creditEl) {
        const creditLink = document.createElement('a');
        creditLink.href = atob('aHR0cHM6Ly9naXRodWIuY29tL0FkZWwtUXVzYXk=');
        creditLink.textContent = atob('QVE=');
        creditLink.target = '_blank';
        creditLink.rel = 'noopener noreferrer';
        creditEl.textContent = atob('UEhQIFdlYlVJIERldmVsb3BlZCBieSA=');
        creditEl.appendChild(creditLink);
    }
})();
