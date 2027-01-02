import Alpine from 'alpinejs';

window.Alpine = Alpine;

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

Alpine.store('vaultPin', {
    open: false,
    pin: '',
    error: '',
    _resolve: null,
    _reject: null,

    ask(errorMessage = '') {
        this.pin = '';
        this.error = errorMessage;
        this.open = true;
        return new Promise((resolve, reject) => {
            this._resolve = resolve;
            this._reject = reject;
        });
    },

    submit() {
        if (!/^\d{4}$/.test(this.pin)) {
            this.error = 'Please enter a 4-digit PIN.';
            return;
        }
        const entered = this.pin;
        this.open = false;
        this.pin = '';
        this.error = '';
        if (this._resolve) {
            this._resolve(entered);
            this._resolve = null;
            this._reject = null;
        }
    },

    cancel() {
        this.open = false;
        this.pin = '';
        this.error = '';
        if (this._reject) {
            this._reject(new Error('PIN entry cancelled.'));
            this._resolve = null;
            this._reject = null;
        }
    },
});

async function vaultFetch(url, options = {}) {
    let pinHeader = options.headers?.['X-Vault-Pin'] ?? null;

    while (true) {
        const headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            ...(options.headers ?? {}),
        };
        if (pinHeader) {
            headers['X-Vault-Pin'] = pinHeader;
        }

        const response = await fetch(url, {
            method: options.method ?? 'POST',
            headers,
            body: options.body ? JSON.stringify(options.body) : undefined,
        });

        if (response.ok) {
            return response.json();
        }

        let message = 'Request failed.';
        let data = null;
        try {
            data = await response.json();
            message = data.message ?? message;
        } catch (_) {}

        if ((response.status === 423 || response.status === 422) && data?.pin_required) {
            const errMsg = response.status === 422 ? message : '';
            pinHeader = await Alpine.store('vaultPin').ask(errMsg);
            continue;
        }

        throw new Error(message);
    }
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

Alpine.data('sectionCard', (revealUrl) => ({
    revealed: false,
    loading: false,
    countdown: 0,
    timerId: null,
    revealedValues: {},

    async reveal() {
        if (this.revealed) {
            this.mask();
            return;
        }

        this.loading = true;
        try {
            const data = await vaultFetch(revealUrl);
            const map = {};
            (data.fields || []).forEach((f, idx) => {
                map[idx] = f.value ?? '';
            });
            this.revealedValues = map;
            this.revealed = true;
            this.startCountdown();
        } catch (err) {
            Alpine.store('toast').show(err.message || 'Failed to reveal section.', 'error');
        } finally {
            this.loading = false;
        }
    },

    async copyField(idx, staticValue, isSecret, label) {
        if (!isSecret) {
            await window.vaultCopy(staticValue, label);
            return;
        }

        if (!this.revealed) {
            await this.reveal();
        }

        await window.vaultCopy(this.revealedValues[idx] ?? '', label);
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
        this.revealedValues = {};
    },
}));

Alpine.data('visualTreeMap', (entryId = 'default') => ({
    observer: null,
    storageKey: `vault_map_pos_${entryId}`,
    positions: {},
    dragging: null,
    isFullscreen: false,
    pushedHistory: false,

    init() {
        try {
            this.positions = JSON.parse(localStorage.getItem(this.storageKey) || '{}') || {};
        } catch (_) {
            this.positions = {};
        }

        this.$nextTick(() => {
            this.layoutRadial();
            this.applyPositions();
            this.drawLines();
            this.bindDrag();
        });
        setTimeout(() => {
            this.layoutRadial();
            this.applyPositions();
            this.drawLines();
        }, 120);
        window.addEventListener('resize', () => {
            this.layoutRadial();
            this.applyPositions();
            this.drawLines();
        });
        window.addEventListener('popstate', () => {
            if (this.isFullscreen) {
                this.isFullscreen = false;
                this.pushedHistory = false;
                document.body.style.overflow = '';
                this.$nextTick(() => {
                    this.layoutRadial();
                    this.applyPositions();
                    this.drawLines();
                });
                setTimeout(() => this.drawLines(), 60);
            }
        });
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isFullscreen) {
                this.exitFullscreen();
            }
        });

        if (window.ResizeObserver && this.$refs.canvas) {
            this.observer = new ResizeObserver(() => this.drawLines());
            this.observer.observe(this.$refs.canvas);
        }
    },

    enterFullscreen() {
        if (this.isFullscreen) return;
        this.isFullscreen = true;
        document.body.style.overflow = 'hidden';
        if (!this.pushedHistory) {
            history.pushState({ visualMapFullscreen: true }, '');
            this.pushedHistory = true;
        }
        this.$nextTick(() => {
            this.layoutRadial();
            this.applyPositions();
            this.drawLines();
        });
        setTimeout(() => this.drawLines(), 60);
    },

    exitFullscreen() {
        if (!this.isFullscreen) return;
        this.isFullscreen = false;
        document.body.style.overflow = '';
        if (this.pushedHistory) {
            this.pushedHistory = false;
            history.back();
        }
        this.$nextTick(() => {
            this.layoutRadial();
            this.applyPositions();
            this.drawLines();
        });
        setTimeout(() => this.drawLines(), 60);
    },

    toggleFullscreen() {
        if (this.isFullscreen) {
            this.exitFullscreen();
        } else {
            this.enterFullscreen();
        }
    },

    layoutRadial() {
        const canvas = this.$refs.canvas;
        if (!canvas || canvas.offsetParent === null) return;

        const nodeEls = Array.from(canvas.querySelectorAll('[data-node-id]'));
        if (!nodeEls.length) return;

        const childrenMap = {};
        let rootEl = null;

        nodeEls.forEach((el) => {
            const id = el.getAttribute('data-node-id');
            const parentId = el.getAttribute('data-parent-node');
            if (id === 'root' || !parentId) {
                if (id === 'root') rootEl = el;
                return;
            }
            if (!childrenMap[parentId]) childrenMap[parentId] = [];
            childrenMap[parentId].push(el);
        });

        if (!rootEl) return;

        // Compute max tree depth for sizing the radial canvas
        const getDepth = (id, depth = 0) => {
            const kids = childrenMap[id] || [];
            if (!kids.length) return depth;
            return Math.max(...kids.map((k) => getDepth(k.getAttribute('data-node-id'), depth + 1)));
        };
        const maxDepth = getDepth('root', 0);
        const l1Kids = childrenMap['root'] || [];
        const l1Count = l1Kids.length;

        const parentBox = canvas.parentElement;
        const availW = parentBox ? Math.max(300, parentBox.clientWidth - 24) : 640;
        const availH = parentBox ? Math.max(320, parentBox.clientHeight - 24) : 480;

        // Measure actual node dimensions to guarantee generous breathing room and zero overlap
        const childEls = nodeEls.filter((el) => el !== rootEl);
        const maxChildW = childEls.length ? Math.max(...childEls.map((el) => el.offsetWidth || 180)) : 180;
        const maxChildH = childEls.length ? Math.max(...childEls.map((el) => el.offsetHeight || 100)) : 100;

        const minR1X = Math.round(rootEl.offsetWidth / 2 + maxChildW / 2 + 72);
        const minR1Y = Math.round(rootEl.offsetHeight / 2 + maxChildH / 2 + 64);
        const maxReachX = Math.max(minR1X, availW / 2 - maxChildW / 2 - 16);

        let r1X = 0;
        let stepX = 0;
        if (l1Count > 0) {
            if (maxDepth <= 1) {
                r1X = Math.min(Math.max(minR1X, l1Count * 52), maxReachX);
            } else {
                r1X = Math.min(Math.max(minR1X, l1Count * 42), maxReachX * 0.58);
                stepX = Math.max(135, Math.min(195, (maxReachX - r1X) / (maxDepth - 1)));
            }
        }

        const r1Y = l1Count > 0 ? Math.max(minR1Y, l1Count * 40) : 0;
        const stepY = Math.max(160, maxChildH + 55);
        const reachY = l1Count > 0 ? r1Y + Math.max(0, maxDepth - 1) * stepY + maxChildH / 2 + 24 : 120;

        const canvasW = Math.max(availW, Math.round(r1X * 2 + maxChildW + 32));
        let canvasH = Math.max(availH, Math.round(reachY * 2));
        const centerX = canvasW / 2;
        const centerY = canvasH / 2;

        canvas.style.width = `${canvasW}px`;
        canvas.style.height = `${canvasH}px`;

        const placed = [];
        const placeEl = (el, cx, cy, isRoot = false) => {
            el.style.position = 'absolute';
            const w = el.offsetWidth;
            const h = el.offsetHeight;
            const maxLeft = Math.max(8, canvasW - w - 8);
            let left = Math.min(maxLeft, Math.max(8, Math.round(cx - w / 2)));
            let top = Math.max(8, Math.round(cy - h / 2));

            if (!isRoot) {
                const pad = 22;
                for (let attempt = 0; attempt < 12; attempt++) {
                    const hit = placed.find((b) => !(
                        left + w + pad <= b.left ||
                        left >= b.left + b.w + pad ||
                        top + h + pad <= b.top ||
                        top >= b.top + b.h + pad
                    ));
                    if (!hit) break;
                    const dx = (left + w / 2) - centerX;
                    const dy = (top + h / 2) - centerY;
                    const len = Math.hypot(dx, dy) || 1;
                    left = Math.min(maxLeft, Math.max(8, Math.round(left + (dx / len) * 32)));
                    top = Math.max(8, Math.round(top + (dy / len) * 32));
                }
            }

            el.style.left = `${left}px`;
            el.style.top = `${top}px`;
            placed.push({ el, left, top, w, h });
            if (top + h + 16 > canvasH) {
                canvasH = top + h + 16;
                canvas.style.height = `${canvasH}px`;
            }
        };

        placeEl(rootEl, centerX, centerY, true);

        const placeBranch = (parentId, angle, depth, rx, ry) => {
            const kids = childrenMap[parentId] || [];
            if (!kids.length) return;
            const spread = kids.length > 1 ? Math.min(Math.PI * 0.55, (kids.length - 1) * 0.45) : 0;
            kids.forEach((childEl, idx) => {
                const offset = kids.length > 1 ? -spread / 2 + (spread * idx) / (kids.length - 1) : 0;
                const childAngle = angle + offset;
                const px = centerX + rx * Math.cos(childAngle);
                const py = centerY + ry * Math.sin(childAngle);
                placeEl(childEl, px, py);
                placeBranch(
                    childEl.getAttribute('data-node-id'),
                    childAngle,
                    depth + 1,
                    rx + stepX,
                    ry + stepY
                );
            });
        };

        l1Kids.forEach((childEl, idx) => {
            const theta = -Math.PI / 2 + (2 * Math.PI * idx) / l1Count;
            const px = centerX + r1X * Math.cos(theta);
            const py = centerY + r1Y * Math.sin(theta);
            placeEl(childEl, px, py);
            placeBranch(childEl.getAttribute('data-node-id'), theta, 2, r1X + stepX, r1Y + stepY);
        });
    },

    applyPositions() {
        const canvas = this.$refs.canvas;
        if (!canvas) return;
        canvas.querySelectorAll('[data-node-id]').forEach((el) => {
            const id = el.getAttribute('data-node-id');
            const pos = this.positions[id];
            if (pos && typeof pos.x === 'number' && typeof pos.y === 'number') {
                el.style.transform = `translate(${pos.x}px, ${pos.y}px)`;
            } else {
                el.style.transform = '';
            }
        });
    },

    resetLayout() {
        this.positions = {};
        localStorage.removeItem(this.storageKey);
        this.layoutRadial();
        this.applyPositions();
        this.$nextTick(() => this.drawLines());
    },

    bindDrag() {
        const canvas = this.$refs.canvas;
        if (!canvas) return;

        canvas.querySelectorAll('[data-node-id]').forEach((el) => {
            el.style.touchAction = 'none';
            el.addEventListener('pointerdown', (e) => {
                if (e.target.closest('button, a, input, textarea, select')) {
                    return;
                }
                const id = el.getAttribute('data-node-id');
                const current = this.positions[id] || { x: 0, y: 0 };
                this.dragging = {
                    el,
                    id,
                    startX: e.clientX,
                    startY: e.clientY,
                    origX: current.x,
                    origY: current.y,
                };
                el.setPointerCapture(e.pointerId);
                el.classList.add('ring-2', 'ring-indigo-400/50');
            });

            el.addEventListener('pointermove', (e) => {
                if (!this.dragging || this.dragging.id !== el.getAttribute('data-node-id')) {
                    return;
                }
                const nx = this.dragging.origX + (e.clientX - this.dragging.startX);
                const ny = this.dragging.origY + (e.clientY - this.dragging.startY);
                this.positions[this.dragging.id] = { x: nx, y: ny };
                el.style.transform = `translate(${nx}px, ${ny}px)`;
                this.drawLines();
            });

            const stopDrag = () => {
                if (!this.dragging || this.dragging.id !== el.getAttribute('data-node-id')) {
                    return;
                }
                el.classList.remove('ring-2', 'ring-indigo-400/50');
                localStorage.setItem(this.storageKey, JSON.stringify(this.positions));
                this.dragging = null;
                this.drawLines();
            };

            el.addEventListener('pointerup', stopDrag);
            el.addEventListener('pointercancel', stopDrag);
        });
    },

    drawLines() {
        const canvas = this.$refs.canvas;
        const svg = this.$refs.svg;
        if (!canvas || !svg || canvas.offsetParent === null) {
            return;
        }

        const cRect = canvas.getBoundingClientRect();
        const width = Math.max(canvas.scrollWidth, cRect.width);
        const height = Math.max(canvas.scrollHeight, cRect.height);

        svg.setAttribute('width', String(width));
        svg.setAttribute('height', String(height));
        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);

        while (svg.firstChild) {
            svg.removeChild(svg.firstChild);
        }

        const svgNs = 'http://www.w3.org/2000/svg';

        canvas.querySelectorAll('[data-parent-node]').forEach((childEl) => {
            const parentId = childEl.getAttribute('data-parent-node');
            const parentEl = canvas.querySelector(`[data-node-id="${parentId}"]`);
            if (!parentEl) {
                return;
            }

            const pRect = parentEl.getBoundingClientRect();
            const chRect = childEl.getBoundingClientRect();

            const pCenterX = pRect.left - cRect.left + pRect.width / 2;
            const pCenterY = pRect.top - cRect.top + pRect.height / 2;
            const chCenterX = chRect.left - cRect.left + chRect.width / 2;
            const chCenterY = chRect.top - cRect.top + chRect.height / 2;
            const dx = chCenterX - pCenterX;
            const dy = chCenterY - pCenterY;

            let x1, y1, cx1, cy1, cx2, cy2, x2, y2;

            if (Math.abs(dx) > Math.abs(dy) * 1.1) {
                if (dx >= 0) {
                    x1 = pRect.right - cRect.left;
                    y1 = pCenterY;
                    x2 = chRect.left - cRect.left;
                    y2 = chCenterY;
                } else {
                    x1 = pRect.left - cRect.left;
                    y1 = pCenterY;
                    x2 = chRect.right - cRect.left;
                    y2 = chCenterY;
                }
                const midX = x1 + (x2 - x1) * 0.5;
                const swingY = Math.abs(y2 - y1) < 55 ? (dx >= 0 ? 36 : -36) : 0;
                cx1 = midX;
                cy1 = y1 - swingY;
                cx2 = midX;
                cy2 = y2 + swingY;
            } else {
                if (dy >= 0) {
                    x1 = pCenterX;
                    y1 = pRect.bottom - cRect.top;
                    x2 = chCenterX;
                    y2 = chRect.top - cRect.top;
                } else {
                    x1 = pCenterX;
                    y1 = pRect.top - cRect.top;
                    x2 = chCenterX;
                    y2 = chRect.bottom - cRect.top;
                }
                const midY = y1 + (y2 - y1) * 0.5;
                const swingX = Math.abs(x2 - x1) < 55 ? (dy >= 0 ? 40 : -40) : 0;
                cx1 = x1 + swingX;
                cy1 = midY;
                cx2 = x2 - swingX;
                cy2 = midY;
            }

            const color = childEl.getAttribute('data-node-color') || '#64748B';

            const path = document.createElementNS(svgNs, 'path');
            path.setAttribute('d', `M ${x1} ${y1} C ${cx1} ${cy1}, ${cx2} ${cy2}, ${x2} ${y2}`);
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke', color);
            path.setAttribute('stroke-opacity', '0.75');
            path.setAttribute('stroke-width', '2');
            path.setAttribute('stroke-dasharray', '6 5');
            path.setAttribute('stroke-linecap', 'round');
            svg.appendChild(path);

            [[x1, y1], [x2, y2]].forEach(([cx, cy]) => {
                const dot = document.createElementNS(svgNs, 'circle');
                dot.setAttribute('cx', String(cx));
                dot.setAttribute('cy', String(cy));
                dot.setAttribute('r', '4');
                dot.setAttribute('fill', color);
                svg.appendChild(dot);
            });
        });
    },
}));

Alpine.data('entryModal', (templates = {}) => ({
    open: false,
    isEdit: false,
    actionUrl: '',
    templates,
    dragMetaIdx: null,
    dragOverMetaIdx: null,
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
        // Keep new entries clean without auto-populating default metadata rows.
    },

    openCreate(storeUrl, defaultType = 'project') {
        this.isEdit = false;
        this.actionUrl = storeUrl;
        const resolvedType = defaultType || 'project';
        this.form = {
            title: '',
            type: resolvedType,
            url: '',
            notes: '',
            course: { platform: '', category: '', syllabus: '', progress: 0 },
            customMeta: [],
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

    moveMetaRow(index, dir) {
        const target = index + dir;
        if (target < 0 || target >= this.form.customMeta.length) {
            return;
        }
        const items = [...this.form.customMeta];
        [items[index], items[target]] = [items[target], items[index]];
        this.form.customMeta = items;
    },

    startMetaDrag(index, event) {
        this.dragMetaIdx = index;
        if (event?.dataTransfer) {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', String(index));
        }
    },

    dropMetaRow(targetIndex) {
        const from = this.dragMetaIdx;
        this.dragMetaIdx = null;
        this.dragOverMetaIdx = null;
        if (from === null || from === targetIndex) {
            return;
        }
        const items = [...this.form.customMeta];
        const [moved] = items.splice(from, 1);
        items.splice(targetIndex, 0, moved);
        this.form.customMeta = items;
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
