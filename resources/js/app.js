import Alpine from 'alpinejs';

window.Alpine = Alpine;

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function vaultFetch(url, options = {}) {
    const response = await fetch(url, {
        method: options.method ?? 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            ...(options.headers ?? {}),
        },
        body: options.body ? JSON.stringify(options.body) : undefined,
    });

    if (!response.ok) {
        let message = 'Request failed.';
        try {
            const data = await response.json();
            message = data.message ?? message;
        } catch (_) {}
        throw new Error(message);
    }

    return response.json();
}

async function copyTextToClipboard(text) {
    if (text === null || text === undefined || text === '') {
        return false;
    }

    const stringValue = typeof text === 'object' ? JSON.stringify(text, null, 2) : String(text);

    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(stringValue);
            return true;
        } catch (_) {
            // Fall through to textarea fallback
        }
    }

    const textarea = document.createElement('textarea');
    textarea.value = stringValue;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    textarea.style.left = '-9999px';
    document.body.appendChild(textarea);
    textarea.select();

    let copied = false;
    try {
        copied = document.execCommand('copy');
    } finally {
        document.body.removeChild(textarea);
    }

    return copied;
}

Alpine.store('theme', {
    mode: localStorage.getItem('vault_theme') === 'light' ? 'light' : 'dark',

    toggle() {
        this.mode = this.mode === 'dark' ? 'light' : 'dark';
        localStorage.setItem('vault_theme', this.mode);
        const isLight = this.mode === 'light';
        document.documentElement.classList.toggle('theme-light', isLight);
        const meta = document.getElementById('vault-theme-color');
        if (meta) {
            meta.setAttribute('content', isLight ? '#F8FAFC' : '#13161C');
        }
    },
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// Global form submit loader & double-submit protection for all mutating forms
const SPINNER_SVG = `<svg class="w-3.5 h-3.5 animate-spin shrink-0 inline-block mr-1.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>`;

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET' || form.hasAttribute('data-no-loader')) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';

    const submitter = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
    const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

    buttons.forEach((btn) => {
        btn.disabled = true;
        btn.classList.add('opacity-65', 'cursor-not-allowed');
    });

    if (submitter instanceof HTMLButtonElement) {
        submitter.dataset.originalHtml = submitter.innerHTML;
        const loadingText = submitter.dataset.loadingText;
        if (loadingText) {
            submitter.innerHTML = `${SPINNER_SVG}<span>${loadingText}</span>`;
        } else {
            submitter.innerHTML = `${SPINNER_SVG}${submitter.innerHTML}`;
        }
    }
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[data-original-html]').forEach((btn) => {
            btn.innerHTML = btn.dataset.originalHtml;
            delete btn.dataset.originalHtml;
        });
        form.querySelectorAll('button[disabled], input[disabled]').forEach((btn) => {
            btn.disabled = false;
            btn.classList.remove('opacity-65', 'cursor-not-allowed');
        });
    });
});

Alpine.store('toast', {
    items: [],

    show(message, type = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, message, type });
        setTimeout(() => {
            this.dismiss(id);
        }, 3500);
    },

    dismiss(id) {
        this.items = this.items.filter((item) => item.id !== id);
    },
});

Alpine.data('credentialCard', (revealUrl, copyUrl) => ({
    revealed: false,
    loading: false,
    countdown: 0,
    timerId: null,
    secrets: {
        username: null,
        password: null,
        extra_data: null,
    },

    async reveal() {
        if (this.revealed) {
            this.mask();
            return;
        }

        this.loading = true;
        try {
            const data = await vaultFetch(revealUrl);
            this.secrets = {
                username: data.username ?? '',
                password: data.password ?? '',
                extra_data: data.extra_data ?? null,
            };
            this.revealed = true;
            this.startCountdown();
        } catch (err) {
            Alpine.store('toast').show(err.message || 'Failed to reveal credential.', 'error');
        } finally {
            this.loading = false;
        }
    },

    async copy(field, label = 'Value') {
        try {
            const data = await vaultFetch(copyUrl, { body: { field } });
            const value = data.value ?? data[field];

            if (value === null || value === undefined || value === '') {
                Alpine.store('toast').show(`${label} is empty.`, 'info');
                return;
            }

            const ok = await copyTextToClipboard(value);
            if (ok) {
                Alpine.store('toast').show(`${label} copied!`, 'success');
            } else {
                Alpine.store('toast').show('Clipboard copy failed.', 'error');
            }
        } catch (err) {
            Alpine.store('toast').show(err.message || 'Failed to copy.', 'error');
        }
    },

    startCountdown() {
        this.stopCountdown();
        this.countdown = 30;
        this.timerId = setInterval(() => {
            this.countdown -= 1;
            if (this.countdown <= 0) {
                this.mask();
            }
        }, 1000);
    },

    stopCountdown() {
        if (this.timerId) {
            clearInterval(this.timerId);
            this.timerId = null;
        }
    },

    mask() {
        this.stopCountdown();
        this.revealed = false;
        this.countdown = 0;
        this.secrets = { username: null, password: null, extra_data: null };
    },
}));

Alpine.data('partnerNid', (revealUrl) => ({
    revealed: false,
    loading: false,
    nid: null,
    countdown: 0,
    timerId: null,

    async reveal() {
        if (this.revealed) {
            this.hide();
            return;
        }

        this.loading = true;
        try {
            const data = await vaultFetch(revealUrl);
            this.nid = data.nid_or_voter_id || 'Not provided';
            this.revealed = true;
            this.startCountdown();
        } catch (err) {
            Alpine.store('toast').show(err.message || 'Failed to reveal NID.', 'error');
        } finally {
            this.loading = false;
        }
    },

    startCountdown() {
        this.stopCountdown();
        this.countdown = 30;
        this.timerId = setInterval(() => {
            this.countdown -= 1;
            if (this.countdown <= 0) {
                this.hide();
            }
        }, 1000);
    },

    stopCountdown() {
        if (this.timerId) {
            clearInterval(this.timerId);
            this.timerId = null;
        }
    },

    hide() {
        this.stopCountdown();
        this.revealed = false;
        this.nid = null;
        this.countdown = 0;
    },
}));

Alpine.data('bankAccountCard', (revealUrl) => ({
    revealed: false,
    loading: false,
    countdown: 0,
    timerId: null,
    secrets: {
        ibanking_username: null,
        ibanking_password: null,
        card_number: null,
        card_expiry: null,
        pin_or_tpin: null,
    },

    async copyPlain(value, label = 'Value') {
        if (!value) {
            Alpine.store('toast').show(`${label} is empty.`, 'info');
            return;
        }
        const ok = await copyTextToClipboard(value);
        Alpine.store('toast').show(ok ? `${label} copied!` : 'Clipboard copy failed.', ok ? 'success' : 'error');
    },

    async reveal() {
        if (this.revealed) {
            this.mask();
            return;
        }

        this.loading = true;
        try {
            const data = await vaultFetch(revealUrl);
            this.secrets = {
                ibanking_username: data.ibanking_username ?? '',
                ibanking_password: data.ibanking_password ?? '',
                card_number: data.card_number ?? '',
                card_expiry: data.card_expiry ?? '',
                pin_or_tpin: data.pin_or_tpin ?? '',
            };
            this.revealed = true;
            this.startCountdown();
        } catch (err) {
            Alpine.store('toast').show(err.message || 'Failed to reveal bank secrets.', 'error');
        } finally {
            this.loading = false;
        }
    },

    startCountdown() {
        this.stopCountdown();
        this.countdown = 30;
        this.timerId = setInterval(() => {
            this.countdown -= 1;
            if (this.countdown <= 0) {
                this.mask();
            }
        }, 1000);
    },

    stopCountdown() {
        if (this.timerId) {
            clearInterval(this.timerId);
            this.timerId = null;
        }
    },

    mask() {
        this.stopCountdown();
        this.revealed = false;
        this.countdown = 0;
        this.secrets = {
            ibanking_username: null,
            ibanking_password: null,
            card_number: null,
            card_expiry: null,
            pin_or_tpin: null,
        };
    },
}));

Alpine.data('entryModal', (templates = {}) => ({
    open: false,
    isEdit: false,
    actionUrl: '',
    templates,
    form: {
        title: '',
        type: 'project',
        url: '',
        notes: '',
        course: {
            platform: '',
            category: '',
            syllabus: '',
            progress: 0,
        },
        customMeta: [],
    },

    init() {
        this.$watch('form.type', (newType) => {
            if (!this.isEdit && this.open) {
                this.applyTemplate(newType);
            }
        });
    },

    applyTemplate(typeSlug) {
        const hasValues = this.form.customMeta.some((r) => (r.value ?? '').trim() !== '');
        if (hasValues) {
            return;
        }
        const preset = this.templates[typeSlug] ?? [];
        this.form.customMeta = preset.map((key) => ({ key, value: '' }));
    },

    openCreate(storeUrl, defaultType = 'project') {
        this.isEdit = false;
        this.actionUrl = storeUrl;
        const resolvedType = defaultType || 'project';
        const preset = this.templates[resolvedType] ?? [];
        this.form = {
            title: '',
            type: resolvedType,
            url: '',
            notes: '',
            course: { platform: '', category: '', syllabus: '', progress: 0 },
            customMeta: preset.map((key) => ({ key, value: '' })),
        };
        this.open = true;
    },

    openEdit(updateUrl, entry) {
        this.isEdit = true;
        this.actionUrl = updateUrl;
        const meta = entry.metadata ?? {};
        const courseKeys = ['platform', 'category', 'syllabus', 'progress'];
        const customMeta = Object.entries(meta)
            .filter(([key]) => entry.type !== 'course' || !courseKeys.includes(key))
            .map(([key, value]) => ({ key, value: typeof value === 'object' ? JSON.stringify(value) : String(value ?? '') }));

        this.form = {
            title: entry.title ?? '',
            type: entry.type ?? 'project',
            url: entry.url ?? '',
            notes: entry.notes ?? '',
            course: {
                platform: meta.platform ?? '',
                category: meta.category ?? '',
                syllabus: meta.syllabus ?? '',
                progress: Number(meta.progress ?? 0),
            },
            customMeta,
        };
        this.open = true;
    },

    addMetaRow() {
        this.form.customMeta.push({ key: '', value: '' });
    },

    removeMetaRow(index) {
        this.form.customMeta.splice(index, 1);
    },
}));

window.vaultCopy = async (value, label = 'Value') => {
    if (value === null || value === undefined || value === '') {
        Alpine.store('toast').show(`${label} is empty.`, 'info');
        return;
    }
    const ok = await copyTextToClipboard(value);
    Alpine.store('toast').show(ok ? `${label} copied!` : 'Clipboard copy failed.', ok ? 'success' : 'error');
};

Alpine.store('search', {
    open: false,
    show() {
        this.open = true;
    },
    hide() {
        this.open = false;
    },
});

Alpine.data('searchPalette', () => ({
    query: '',
    spaceId: '',
    loading: false,
    debounceId: null,
    results: {
        entries: [],
        bank_accounts: [],
        credentials: [],
        partners: [],
    },

    init() {
        this.$watch('$store.search.open', (val) => {
            if (val) {
                this.$nextTick(() => this.$refs.searchInput?.focus());
            }
        });
    },

    selectSpace(id) {
        this.spaceId = String(id ?? '');
        this.runSearch();
    },

    onInput() {
        clearTimeout(this.debounceId);
        const q = this.query.trim();
        if (q.length < 2) {
            this.results = { entries: [], bank_accounts: [], credentials: [], partners: [] };
            return;
        }
        this.loading = true;
        this.debounceId = setTimeout(() => this.runSearch(), 180);
    },

    async runSearch() {
        const q = this.query.trim();
        if (q.length < 2) {
            this.loading = false;
            return;
        }
        this.loading = true;
        try {
            const params = new URLSearchParams({ q });
            if (this.spaceId) {
                params.set('space_id', this.spaceId);
            }
            const res = await fetch(`/search?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (res.ok) {
                this.results = await res.json();
            }
        } finally {
            this.loading = false;
        }
    },

    get hasResults() {
        return (
            this.results.entries.length > 0 ||
            this.results.bank_accounts.length > 0 ||
            this.results.credentials.length > 0 ||
            this.results.partners.length > 0
        );
    },
}));

Alpine.start();
