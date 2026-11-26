/* Pathology LIMS - front-end behaviours (vanilla JS, CSP-safe: no inline handlers). */
(function () {
    'use strict';

    const $ = (sel, root) => (root || document).querySelector(sel);
    const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));
    const meta = (name) => { const m = document.querySelector('meta[name="' + name + '"]'); return m ? m.content : ''; };
    const baseUrl = meta('base-url').replace(/\/$/, '');
    const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = (n) => (Number(n) || 0).toFixed(2);

    // ------------------------------------------------------------------ UI helpers
    function toast(message, type) {
        const box = $('#toasts');
        if (!box || !window.bootstrap) { return; }
        const el = document.createElement('div');
        el.className = 'toast align-items-center text-bg-' + (type || 'success') + ' border-0';
        el.setAttribute('role', 'status');
        el.innerHTML = '<div class="d-flex"><div class="toast-body">' + esc(message) + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
        box.appendChild(el);
        const t = new bootstrap.Toast(el, { delay: 4000 });
        t.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    }
    function loading(on) { const l = $('#loading'); if (l) { l.hidden = !on; } }
    window.LIMS = { toast, loading };

    async function api(url, options) {
        const opts = Object.assign({ method: 'GET', headers: {} }, options || {});
        opts.headers['X-Requested-With'] = 'XMLHttpRequest';
        opts.headers['Accept'] = 'application/json';
        opts.headers['X-CSRF-Token'] = meta('csrf-token');
        opts.credentials = 'same-origin';
        const res = await fetch(url, opts);
        let data = {};
        try { data = await res.json(); } catch (e) { data = { ok: false, message: 'Unexpected server response (' + res.status + ')' }; }
        if (res.status === 401) { window.location.reload(); }
        data.status = res.status;
        return data;
    }

    // ------------------------------------------------------------------ confirm dialogs
    let pendingConfirm = null;
    function askConfirm(message, onOk) {
        const modalEl = $('#confirmModal');
        if (!modalEl || !window.bootstrap) { if (window.confirm(message)) { onOk(); } return; }
        $('#confirmMessage').textContent = message;
        pendingConfirm = onOk;
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
    document.addEventListener('click', (e) => {
        if (e.target.closest('#confirmOk')) {
            const m = bootstrap.Modal.getInstance($('#confirmModal'));
            if (m) { m.hide(); }
            if (pendingConfirm) { const fn = pendingConfirm; pendingConfirm = null; fn(); }
        }
    });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || e.defaultPrevented) { return; }
        const submitter = e.submitter;
        const msg = (submitter && submitter.dataset.confirm) || form.dataset.confirm;
        if (msg && !form.dataset.confirmed) {
            e.preventDefault();
            askConfirm(msg, () => {
                form.dataset.confirmed = '1';
                if (submitter && submitter.name) {
                    const h = document.createElement('input');
                    h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value;
                    form.appendChild(h);
                }
                form.requestSubmit ? form.requestSubmit() : form.submit();
            });
            return;
        }
        if (form.dataset.ajax !== undefined) {
            e.preventDefault();
            ajaxSubmit(form, submitter);
            return;
        }
        if ((form.getAttribute('method') || 'get').toLowerCase() === 'post' && !form.dataset.noLoading && !form.getAttribute('target')) {
            const btn = submitter || $('button[type=submit]', form);
            if (btn && !btn.disabled) {
                btn.dataset.originalHtml = btn.innerHTML;
                setTimeout(() => { btn.disabled = true; btn.innerHTML = '<span class="spinner-border me-1"></span>' + btn.innerHTML; }, 0);
            }
        }
    });

    async function ajaxSubmit(form, submitter) {
        const fd = new FormData(form);
        if (submitter && submitter.name) { fd.append(submitter.name, submitter.value); }
        loading(true);
        try {
            const data = await api(form.getAttribute('action'), { method: 'POST', body: fd });
            toast(data.message || (data.ok ? 'Saved' : 'Error'), data.ok ? 'success' : 'danger');
            form.dispatchEvent(new CustomEvent('ajax:done', { detail: data }));
            if (data.ok && form.dataset.reload !== undefined) { setTimeout(() => window.location.reload(), 600); }
        } catch (err) {
            toast('Network error: ' + err.message, 'danger');
        } finally {
            loading(false);
            delete form.dataset.confirmed;
        }
    }

    // ------------------------------------------------------------------ generic actions
    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-sidebar-toggle]');
        if (t) { document.body.classList.toggle('sidebar-open'); }
        const p = e.target.closest('[data-action="print"]');
        if (p) { e.preventDefault(); window.print(); }
        const b = e.target.closest('[data-action="back"]');
        if (b && window.history.length > 1) { e.preventDefault(); window.history.back(); }
        const c = e.target.closest('[data-copy]');
        if (c) {
            const target = $(c.dataset.copy);
            const text = target ? (target.value || target.textContent) : c.dataset.copy;
            navigator.clipboard.writeText(text.trim()).then(() => toast('Copied to clipboard'), () => toast('Copy failed', 'danger'));
        }
        const rm = e.target.closest('[data-remove-row]');
        if (rm) { e.preventDefault(); const row = rm.closest('tr, .row-item'); if (row) { row.remove(); } recalcOrder(); }
        const add = e.target.closest('[data-add-row]');
        if (add) {
            e.preventDefault();
            const tpl = $(add.dataset.template);
            const target = $(add.dataset.addRow);
            if (tpl && target) {
                const idx = Date.now() + Math.floor(Math.random() * 1000);
                const html = tpl.innerHTML.replace(/__i__/g, String(idx));
                target.insertAdjacentHTML('beforeend', html);
            }
        }
    });

    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form && el.form.submit()));

    // ------------------------------------------------------------------ charts
    $$('canvas[data-chart]').forEach((cv) => {
        if (!window.Chart) { return; }
        const labels = JSON.parse(cv.dataset.labels || '[]');
        const values = JSON.parse(cv.dataset.values || '[]');
        const isMoney = cv.dataset.money === '1';
        new Chart(cv, {
            type: cv.dataset.chart,
            data: { labels, datasets: [{ label: cv.dataset.label || '', data: values, borderWidth: 2, tension: .35, fill: cv.dataset.chart === 'line',
                backgroundColor: cv.dataset.chart === 'line' ? 'rgba(25,135,84,.12)' : 'rgba(13,110,253,.75)', borderColor: cv.dataset.chart === 'line' ? '#198754' : '#0d6efd', borderRadius: 6 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false },
                tooltip: { callbacks: { label: (ctx) => (isMoney ? (cv.dataset.currency || '') + Number(ctx.parsed.y).toLocaleString() : ctx.parsed.y) } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    });

    // ------------------------------------------------------------------ patient picker
    $$('[data-patient-picker]').forEach((box) => {
        const input = $('.patient-search-input', box);
        const results = $('.patient-results', box);
        const hidden = $('input[name="patient_id"]', box);
        const selected = $('.selected-patient', box);
        const doctor = document.querySelector('select[name="doctor_id"]');
        let timer = null;
        function choose(p) {
            hidden.value = p.id;
            selected.hidden = false;
            $('.sp-name', selected).textContent = (p.title ? p.title + ' ' : '') + p.name;
            $('.sp-meta', selected).textContent = p.patient_code + ' · ' + (p.age_text || '') + ' · ' + (p.gender || '') + ' · ' + (p.mobile || '');
            results.innerHTML = '';
            input.value = '';
            if (doctor && p.referring_doctor_id && !doctor.value) { doctor.value = p.referring_doctor_id; }
            box.dispatchEvent(new CustomEvent('patient:selected', { detail: p }));
        }
        box.choosePatient = choose;
        if (input) {
            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { results.innerHTML = ''; return; }
                timer = setTimeout(async () => {
                    const data = await api(baseUrl + '/api/patients/search?q=' + encodeURIComponent(q));
                    const rows = data.data || [];
                    results.innerHTML = rows.length ? rows.map((p, i) => '<button type="button" class="list-group-item list-group-item-action" data-idx="' + i + '"><strong>' + esc(p.name) + '</strong> <span class="text-muted small">' + esc(p.patient_code) + ' · ' + esc(p.age_text) + ' · ' + esc(p.mobile) + '</span></button>').join('')
                        : '<div class="list-group-item text-muted small">No patient found. Use "New patient".</div>';
                    $$('[data-idx]', results).forEach((b) => b.addEventListener('click', () => choose(rows[Number(b.dataset.idx)])));
                }, 250);
            });
        }
        const clear = $('.sp-clear', box);
        if (clear) { clear.addEventListener('click', () => { hidden.value = ''; selected.hidden = true; input.focus(); }); }
    });

    const quick = $('#quickPatientForm');
    if (quick) {
        quick.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = await api(quick.getAttribute('action'), { method: 'POST', body: new FormData(quick) });
            if (!data.ok) { toast(data.message || 'Could not save patient', 'danger'); return; }
            toast(data.message);
            const modal = bootstrap.Modal.getInstance(quick.closest('.modal'));
            if (modal) { modal.hide(); }
            quick.reset();
            const picker = $('[data-patient-picker]');
            const p = data.patient;
            p.age_text = (p.age_years ? p.age_years + ' Y' : (p.age_months ? p.age_months + ' M' : p.age_days + ' D'));
            if (picker && picker.choosePatient) { picker.choosePatient(p); }
        });
    }

    // ------------------------------------------------------------------ test picker & order totals
    const filter = $('#test-filter');
    if (filter) {
        filter.addEventListener('input', () => {
            const q = filter.value.trim().toLowerCase();
            $$('.test-picker label').forEach((l) => { l.hidden = q !== '' && !l.textContent.toLowerCase().includes(q); });
            $$('.test-picker .cat').forEach((c) => {
                let n = c.nextElementSibling, any = false;
                while (n && !n.classList.contains('cat')) { if (!n.hidden) { any = true; } n = n.nextElementSibling; }
                c.hidden = !any;
            });
        });
    }
    function recalcOrder() {
        const summary = $('#order-summary');
        if (!summary) { return; }
        const covered = new Set();
        let subtotal = 0, count = 0;
        const lines = [];
        $$('.pkg-check:checked').forEach((p) => {
            subtotal += Number(p.dataset.price); count++;
            lines.push([p.dataset.name, p.dataset.price]);
            (p.dataset.tests || '').split(',').filter(Boolean).forEach((id) => covered.add(id));
        });
        $$('.test-check').forEach((t) => {
            const isCovered = covered.has(t.value);
            t.closest('label').classList.toggle('text-muted', isCovered);
            const badge = t.closest('label').querySelector('.covered');
            if (badge) { badge.hidden = !isCovered; }
            if (t.checked && !isCovered) { subtotal += Number(t.dataset.price); count++; lines.push([t.dataset.name, t.dataset.price]); }
        });
        $$('.extra-row').forEach((row) => {
            const price = Number(($('.extra-price', row) || {}).value || 0);
            const desc = (($('.extra-desc', row) || {}).value || '').trim();
            if (price > 0 && desc) { subtotal += price; lines.push([desc, price]); }
        });
        const dType = ($('[name="discount_type"]') || {}).value || 'fixed';
        const dVal = Number(($('[name="discount_value"]') || {}).value || 0);
        let discount = dType === 'percent' ? subtotal * Math.min(dVal, 100) / 100 : Math.min(dVal, subtotal);
        discount = Math.round(discount * 100) / 100;
        const taxRate = Number(summary.dataset.tax || 0);
        const tax = Math.round((subtotal - discount) * taxRate) / 100;
        const total = Math.round((subtotal - discount + tax) * 100) / 100;
        const set = (sel, v) => { const el = $(sel); if (el) { el.textContent = v; } };
        set('#sum-count', count);
        set('#sum-subtotal', money(subtotal));
        set('#sum-discount', money(discount));
        set('#sum-tax', money(tax));
        set('#sum-total', money(total));
        const list = $('#sum-lines');
        if (list) { list.innerHTML = lines.map((l) => '<li class="d-flex justify-content-between"><span class="text-truncate me-2">' + esc(l[0]) + '</span><span>' + money(l[1]) + '</span></li>').join('') || '<li class="text-muted">No tests selected</li>'; }
        const pay = $('[name="payment_amount"]');
        const full = $('#pay-full');
        if (pay && full && full.checked) { pay.value = money(total); }
        if (pay) { pay.max = money(total); }
    }
    document.addEventListener('change', (e) => {
        if (e.target.matches('.test-check, .pkg-check, [name="discount_type"], #pay-full')) { recalcOrder(); }
    });
    document.addEventListener('input', (e) => {
        if (e.target.matches('[name="discount_value"], .extra-price, .extra-desc')) { recalcOrder(); }
    });
    recalcOrder();

    const createInvoice = $('#create_invoice');
    if (createInvoice) {
        const toggle = () => { const s = $('#billing-fields'); if (s) { s.hidden = !createInvoice.checked; } };
        createInvoice.addEventListener('change', toggle);
        toggle();
    }

    // ------------------------------------------------------------------ formula evaluation (mirror of PHP FormulaEvaluator)
    function evaluateFormula(formula, vars) {
        const tokens = [];
        const re = /\s*(?:(\d+\.?\d*|\.\d+)|\{([A-Za-z0-9_]+)\}|([+\-*/()]))/y;
        let m, pos = 0;
        while (pos < formula.length) {
            re.lastIndex = pos;
            m = re.exec(formula);
            if (!m) { if (/^\s*$/.test(formula.slice(pos))) { break; } return null; }
            pos = re.lastIndex;
            if (m[1] !== undefined) { tokens.push({ t: 'num', v: parseFloat(m[1]) }); }
            else if (m[2] !== undefined) { tokens.push({ t: 'var', v: m[2] }); }
            else { tokens.push({ t: m[3] === '(' || m[3] === ')' ? m[3] : 'op', v: m[3] }); }
        }
        const prec = { '+': 1, '-': 1, '*': 2, '/': 2, neg: 3 };
        const out = [], ops = [];
        let prev = null;
        for (const tk of tokens) {
            if (tk.t === 'num' || tk.t === 'var') { out.push(tk); }
            else if (tk.t === 'op') {
                if (tk.v === '-' && (!prev || prev.t === 'op' || prev.t === '(')) { ops.push({ t: 'neg', v: 'neg' }); }
                else {
                    while (ops.length) { const top = ops[ops.length - 1]; if (top.t === '(' || prec[top.v] < prec[tk.v]) { break; } out.push(ops.pop()); }
                    ops.push(tk);
                }
            } else if (tk.t === '(') { ops.push(tk); }
            else { let found = false; while (ops.length) { const top = ops.pop(); if (top.t === '(') { found = true; break; } out.push(top); } if (!found) { return null; } }
            prev = tk;
        }
        while (ops.length) { const top = ops.pop(); if (top.t === '(') { return null; } out.push(top); }
        const st = [];
        for (const tk of out) {
            if (tk.t === 'num') { st.push(tk.v); }
            else if (tk.t === 'var') { const v = vars[tk.v]; if (v === undefined || v === null || v === '' || isNaN(Number(v))) { return null; } st.push(Number(v)); }
            else if (tk.t === 'neg') { if (!st.length) { return null; } st.push(-st.pop()); }
            else {
                if (st.length < 2) { return null; }
                const b = st.pop(), a = st.pop();
                if (tk.v === '+') { st.push(a + b); } else if (tk.v === '-') { st.push(a - b); } else if (tk.v === '*') { st.push(a * b); }
                else { if (Math.abs(b) < 1e-12) { return null; } st.push(a / b); }
            }
        }
        return st.length === 1 && isFinite(st[0]) ? st[0] : null;
    }

    // ------------------------------------------------------------------ result entry
    const resultsForm = $('#results-form');
    if (resultsForm) {
        let dirty = false;
        const flagFor = (el) => {
            const d = el.dataset;
            const v = el.value.trim();
            if (v === '') { return ''; }
            if (d.type === 'numeric' || d.type === 'calculated') {
                if (isNaN(Number(v))) { return 'ERR'; }
                const n = Number(v);
                if (d.cmin !== '' && d.cmin !== undefined && n < Number(d.cmin)) { return 'LL'; }
                if (d.cmax !== '' && d.cmax !== undefined && n > Number(d.cmax)) { return 'HH'; }
                if (d.min !== '' && d.min !== undefined && n < Number(d.min)) { return 'L'; }
                if (d.max !== '' && d.max !== undefined && n > Number(d.max)) { return 'H'; }
                return '';
            }
            if (d.normal && v.toLowerCase() !== d.normal.toLowerCase()) { return 'A'; }
            return '';
        };
        const badge = { H: '<span class="badge bg-danger">H</span>', L: '<span class="badge bg-primary">L</span>', HH: '<span class="badge bg-danger">Critical H</span>',
            LL: '<span class="badge bg-danger">Critical L</span>', A: '<span class="badge bg-warning text-dark">Abnormal</span>', ERR: '<span class="badge bg-dark">Not a number</span>', '': '' };
        const refresh = (el) => {
            const f = flagFor(el);
            el.classList.toggle('is-abnormal', f !== '' && f !== 'ERR');
            el.classList.toggle('is-critical', f === 'HH' || f === 'LL');
            el.classList.toggle('is-invalid', f === 'ERR');
            const cell = $('#flag-' + el.dataset.id);
            if (cell) { cell.innerHTML = badge[f] || ''; }
        };
        const recalc = (testId) => {
            const vars = {};
            $$('.result-input[data-test="' + testId + '"]').forEach((i) => { vars[i.dataset.code] = i.value.trim(); });
            $$('.result-calc[data-test="' + testId + '"]').forEach((c) => {
                const r = evaluateFormula(c.dataset.formula || '', vars);
                c.value = r === null ? '' : r.toFixed(Number(c.dataset.dp || 2));
                vars[c.dataset.code] = c.value;
                refresh(c);
            });
        };
        $$('.result-input, .result-calc').forEach(refresh);
        resultsForm.addEventListener('input', (e) => {
            if (e.target.classList.contains('result-input')) { refresh(e.target); recalc(e.target.dataset.test); }
            dirty = true;
        });
        resultsForm.addEventListener('change', () => { dirty = true; });
        resultsForm.addEventListener('submit', () => { dirty = false; });
        window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
        // Enter moves to the next result field instead of submitting
        resultsForm.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.matches('input.result-input')) {
                e.preventDefault();
                const inputs = $$('.result-input:not([readonly])', resultsForm);
                const i = inputs.indexOf(e.target);
                if (inputs[i + 1]) { inputs[i + 1].focus(); inputs[i + 1].select && inputs[i + 1].select(); }
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); saveDraft(); }
        });
        async function saveDraft() {
            const fd = new FormData(resultsForm);
            fd.set('action', 'save');
            loading(true);
            const data = await api(resultsForm.getAttribute('action'), { method: 'POST', body: fd });
            loading(false);
            if (data.ok) { dirty = false; }
            toast(data.message || (data.ok ? 'Saved' : 'Error'), data.ok ? 'success' : 'danger');
        }
        const quickSave = $('#quick-save');
        if (quickSave) { quickSave.addEventListener('click', (e) => { e.preventDefault(); saveDraft(); }); }
    }

    // ------------------------------------------------------------------ parameter form: show fields by type
    function syncParamType(sel) {
        const form = sel.closest('form');
        const type = sel.value;
        $$('[data-show-for]', form).forEach((el) => { el.hidden = !el.dataset.showFor.split(',').includes(type); });
    }
    $$('[data-param-type]').forEach((sel) => { sel.addEventListener('change', () => syncParamType(sel)); syncParamType(sel); });

    // ------------------------------------------------------------------ report template designer live preview
    const tplForm = $('#tpl-form');
    const tplFrame = $('#tpl-preview');
    if (tplForm && tplFrame && tplFrame.dataset.base) {
        let timer = null;
        const update = () => {
            const params = new URLSearchParams();
            $$('input, select', tplForm).forEach((el) => {
                if (!el.name || el.name.startsWith('_') || el.name === 'name' || el.name === 'description' || el.name === 'make_default') { return; }
                params.set(el.name, el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value);
            });
            tplFrame.src = tplFrame.dataset.base + '?' + params.toString();
        };
        tplForm.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(update, 500); });
        tplForm.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(update, 200); });
    }

    // ------------------------------------------------------------------ misc
    $$('[data-bs-toggle="tooltip"]').forEach((el) => window.bootstrap && new bootstrap.Tooltip(el));
    $$('.reason-modal').forEach((m) => m.addEventListener('shown.bs.modal', () => { const t = $('textarea, input[type=text]', m); if (t) { t.focus(); } }));
})();
