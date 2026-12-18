/* ------------------------------------------------------------------
   Kawan Mobil — Client-side interactivity (pure JS, no framework)
   ------------------------------------------------------------------ */

const PREFIX = 'kawan-mobil:';
const MAX_COMPARE = 3;
const JT = 1_000_000;
const FUEL_PRICE = 10_000;

/* ----------------------------- Helpers ----------------------------- */
const esc = (str) =>
    String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const fmtNumber = (n) => Number(n).toLocaleString('id-ID');

const fmtRupiahShort = (value) => {
    if (value >= JT) {
        const jt = value / JT;
        const text = Number.isInteger(jt) ? String(jt) : jt.toLocaleString('id-ID', { maximumFractionDigits: 1 });
        return `Rp${text} juta`;
    }
    return `Rp${Math.round(value / 1000).toLocaleString('id-ID')} ribu`;
};

const fmtRupiahRange = (r) => {
    if (r.min >= JT && r.max >= JT) {
        const fmt = (v) => {
            const jt = v / JT;
            return Number.isInteger(jt) ? String(jt) : jt.toLocaleString('id-ID', { maximumFractionDigits: 1 });
        };
        return `Rp${fmt(r.min)}–${fmt(r.max)} juta`;
    }
    return `${fmtRupiahShort(r.min)} – ${fmtRupiahShort(r.max)}`;
};

const fmtRange = (r, unit = '') => {
    const u = unit ? ` ${unit}` : '';
    return r.min === r.max ? `${fmtNumber(r.min)}${u}` : `${fmtNumber(r.min)}–${fmtNumber(r.max)}${u}`;
};

const fmtDate = (iso) => {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};

const statusMarkHtml = (status) => {
    if (status === 'unavailable') return '<span aria-hidden="true" class="leading-none">—</span>';
    const cls =
        status === 'verified'
            ? 'bg-teal'
            : status === 'demo'
              ? 'border-[1.5px] border-dashed border-demo-ink'
              : 'border-[1.5px] border-navy';
    return `<i aria-hidden="true" class="inline-block size-2 shrink-0 ${cls}"></i>`;
};

/* ------------------------------ Store ------------------------------ */
const readStore = (key, fallback) => {
    try {
        const raw = window.localStorage.getItem(PREFIX + key);
        if (!raw) return fallback;
        return JSON.parse(raw);
    } catch {
        return fallback;
    }
};

const writeStore = (key, value) => {
    try {
        window.localStorage.setItem(PREFIX + key, JSON.stringify(value));
    } catch {
        // ignore quota errors
    }
    window.dispatchEvent(new CustomEvent('kawan:store', { detail: { key } }));
};

const savedStore = {
    get: () => {
        const v = readStore('saved', []);
        return Array.isArray(v) ? v.filter((x) => typeof x === 'string') : [];
    },
    toggle(slug) {
        const cur = this.get();
        const next = cur.includes(slug) ? cur.filter((s) => s !== slug) : [slug, ...cur];
        writeStore('saved', next);
        return next.includes(slug);
    },
    set(list) {
        writeStore('saved', list);
    },
};

const compareStore = {
    get: () => {
        const v = readStore('compare', []);
        return Array.isArray(v) ? v.filter((x) => typeof x === 'string') : [];
    },
    toggle(slug) {
        const cur = this.get();
        if (cur.includes(slug)) {
            writeStore('compare', cur.filter((s) => s !== slug));
            return 'removed';
        }
        if (cur.length >= MAX_COMPARE) return 'full';
        writeStore('compare', [...cur, slug]);
        return 'added';
    },
    set(list) {
        writeStore('compare', list.slice(0, MAX_COMPARE));
    },
    clear() {
        writeStore('compare', []);
    },
};

const checklistStore = {
    all: () => {
        const v = readStore('checklists', []);
        return Array.isArray(v) ? v.filter((s) => s && typeof s === 'object' && typeof s.id === 'string' && typeof s.answers === 'object') : [];
    },
    get(id) {
        return this.all().find((s) => s.id === id);
    },
    create(carSlug, name) {
        const now = new Date().toISOString();
        const session = {
            id: `ck-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 6)}`,
            name,
            carSlug,
            createdAt: now,
            updatedAt: now,
            answers: {},
            notes: {},
        };
        writeStore('checklists', [session, ...this.all()]);
        return session;
    },
    update(id, patchFn) {
        writeStore(
            'checklists',
            this.all().map((s) => (s.id === id ? { ...patchFn(s), updatedAt: new Date().toISOString() } : s)),
        );
    },
    remove(id) {
        const removed = this.get(id);
        writeStore('checklists', this.all().filter((s) => s.id !== id));
        return removed;
    },
    restore(session) {
        writeStore('checklists', [session, ...this.all().filter((s) => s.id !== session.id)]);
    },
};

/* ------------------------------ Toast ------------------------------ */
const showToast = (message, action = null) => {
    const root = document.getElementById('km-toast-root');
    if (!root) return;
    const el = document.createElement('div');
    el.className = 'animate-enter pointer-events-auto flex items-center gap-4 rounded-[var(--radius-float)] bg-navy px-4 py-3 text-small text-white shadow-[var(--shadow-float)]';
    el.innerHTML = `<span>${esc(message)}</span>`;
    if (action && action.label && typeof action.onClick === 'function') {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'font-ui cursor-pointer font-semibold text-white underline underline-offset-4';
        btn.textContent = action.label;
        btn.addEventListener('click', () => {
            action.onClick();
            el.remove();
        });
        el.appendChild(btn);
    }
    root.appendChild(el);
    window.setTimeout(() => el.remove(), 4200);
};

/* ---------------------- Global Header, Tray, Buttons ---------------------- */
const syncGlobalUI = () => {
    const saved = savedStore.get();
    const compare = compareStore.get();
    const carNames = window.KAWAN_CAR_NAMES || {};

    document.querySelectorAll('[data-saved-count]').forEach((el) => {
        el.textContent = saved.length > 0 ? String(saved.length) : '';
        el.hidden = saved.length === 0;
    });
    document.querySelectorAll('[data-saved-icon]').forEach((el) => {
        el.setAttribute('fill', saved.length > 0 ? 'currentColor' : 'none');
    });
    document.querySelectorAll('[data-compare-count]').forEach((el) => {
        el.textContent = compare.length > 0 ? String(compare.length) : '';
        el.hidden = compare.length === 0;
    });

    document.querySelectorAll('[data-save-toggle]').forEach((btn) => {
        const slug = btn.dataset.saveToggle;
        const active = saved.includes(slug);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.classList.toggle('border-navy', active);
        btn.classList.toggle('bg-teal-tint', active);
        btn.classList.toggle('text-teal-ink', active);
        const icon = btn.querySelector('svg');
        if (icon) icon.setAttribute('fill', active ? 'currentColor' : 'none');
        const label = btn.querySelector('span');
        if (label) label.textContent = active ? 'Tersimpan' : 'Simpan';
    });

    document.querySelectorAll('[data-compare-toggle]').forEach((btn) => {
        const slug = btn.dataset.compareToggle;
        const active = compare.includes(slug);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.classList.toggle('border-navy', active);
        btn.classList.toggle('bg-navy', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('border-gray', !active);
        btn.classList.toggle('bg-white', !active);
        btn.classList.toggle('text-charcoal', !active);
        const label = btn.querySelector('span');
        if (label) label.textContent = active ? 'Dipilih' : 'Bandingkan';
    });

    // Compare Tray
    const tray = document.getElementById('km-compare-tray');
    if (tray) {
        const valid = compare.filter((s) => carNames[s]);
        if (valid.length === 0 || window.KAWAN_IS_COMPARE_PAGE) {
            tray.hidden = true;
            tray.innerHTML = '';
        } else {
            tray.hidden = false;
            const ready = valid.length >= 2;
            const message = valid.length === 1 ? 'Pilih minimal 1 mobil lagi' : valid.length === MAX_COMPARE ? 'Penuh, maksimal 3 mobil' : `${valid.length} dari 3 mobil`;
            const slotsHtml = [0, 1, 2]
                .map((i) => {
                    const slug = valid[i];
                    if (slug) {
                        return `<li class="font-ui flex h-9 min-w-0 max-w-[260px] flex-1 items-center justify-between gap-2 rounded-[var(--radius-control)] border border-navy pl-3 pr-1 text-[13px] font-semibold text-navy">
                            <span class="truncate">${esc(carNames[slug])}</span>
                            <button type="button" data-tray-remove="${esc(slug)}" aria-label="Hapus ${esc(carNames[slug])}" class="grid size-7 shrink-0 cursor-pointer place-items-center rounded text-ink-2 hover:bg-navy/[0.06] hover:text-navy">✕</button>
                        </li>`;
                    }
                    return `<li class="font-ui flex h-9 max-w-[260px] flex-1 items-center rounded-[var(--radius-control)] border border-dashed border-gray px-3 text-[13px] font-semibold text-ink-2">Slot ${i + 1} kosong</li>`;
                })
                .join('');
            const compareUrl = `${window.KAWAN_ROUTES?.bandingkan || '/bandingkan'}?m=${valid.join(',')}`;
            tray.innerHTML = `
                <div class="flex items-center gap-3 px-4 py-2.5 lg:gap-4 lg:py-3">
                    <p class="label-caps hidden text-ink-2 lg:block">Bandingkan</p>
                    <ul class="hidden flex-1 gap-2 lg:flex">${slotsHtml}</ul>
                    <p class="min-w-0 flex-1 text-small lg:flex-none">
                        <span class="font-ui font-semibold text-navy lg:hidden">${valid.length} mobil dipilih · </span>
                        <span class="text-ink-2">${esc(message)}</span>
                    </p>
                    <button type="button" data-tray-clear class="font-ui hidden h-9 cursor-pointer items-center rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06] sm:inline-flex">Kosongkan</button>
                    ${
                        ready
                            ? `<a href="${esc(compareUrl)}" class="font-ui inline-flex h-9 shrink-0 items-center justify-center rounded-[var(--radius-control)] bg-navy px-3 text-[13px] font-semibold text-white hover:bg-navy-hover">Lihat perbandingan</a>`
                            : `<span aria-disabled="true" class="font-ui inline-flex h-9 shrink-0 items-center justify-center rounded-[var(--radius-control)] bg-navy/40 px-3 text-[13px] font-semibold text-white">Lihat perbandingan</span>`
                    }
                </div>`;
        }
    }
};

document.addEventListener('click', (e) => {
    const saveBtn = e.target.closest('[data-save-toggle]');
    if (saveBtn) {
        const slug = saveBtn.dataset.saveToggle;
        const name = saveBtn.dataset.carName || slug;
        const added = savedStore.toggle(slug);
        showToast(added ? `${name} disimpan` : `${name} dihapus dari tersimpan`);
        return;
    }

    const cmpBtn = e.target.closest('[data-compare-toggle]');
    if (cmpBtn) {
        const slug = cmpBtn.dataset.compareToggle;
        const name = cmpBtn.dataset.carName || slug;
        const res = compareStore.toggle(slug);
        if (res === 'full') showToast('Maksimal 3 mobil dalam perbandingan.');
        else if (res === 'added') showToast(`${name} ditambahkan ke perbandingan`);
        else showToast(`${name} dihapus dari perbandingan`);
        return;
    }

    const rmTray = e.target.closest('[data-tray-remove]');
    if (rmTray) {
        compareStore.toggle(rmTray.dataset.trayRemove);
        return;
    }

    if (e.target.closest('[data-tray-clear]')) {
        compareStore.clear();
        return;
    }

    // Popovers (<x-data-tag> & <x-term>)
    const trigger = e.target.closest('[data-popover-trigger]');
    if (trigger) {
        const wrap = trigger.closest('.km-popover');
        const panel = wrap?.querySelector('[data-popover-panel]');
        if (panel) {
            const willOpen = panel.hidden;
            document.querySelectorAll('[data-popover-panel]').forEach((p) => {
                p.hidden = true;
                p.closest('.km-popover')?.querySelector('[data-popover-trigger]')?.setAttribute('aria-expanded', 'false');
            });
            panel.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
        return;
    }

    if (!e.target.closest('.km-popover')) {
        document.querySelectorAll('[data-popover-panel]').forEach((p) => {
            p.hidden = true;
            p.closest('.km-popover')?.querySelector('[data-popover-trigger]')?.setAttribute('aria-expanded', 'false');
        });
    }

    // Share page button
    const shareBtn = e.target.closest('[data-share-page]');
    if (shareBtn) {
        const data = {
            title: shareBtn.dataset.shareTitle || document.title,
            text: shareBtn.dataset.shareText || '',
            url: window.location.href,
        };
        if (navigator.share) {
            navigator.share(data).catch(() => {});
        } else if (navigator.clipboard) {
            navigator.clipboard.writeText(data.url).then(() => showToast('Tautan halaman disalin')).catch(() => {});
        }
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('[data-popover-panel]').forEach((p) => {
            p.hidden = true;
            p.closest('.km-popover')?.querySelector('[data-popover-trigger]')?.setAttribute('aria-expanded', 'false');
        });
    }
});

window.addEventListener('kawan:store', syncGlobalUI);
window.addEventListener('storage', syncGlobalUI);

/* ---------------------- Page: Car Discovery (/mobil) ---------------------- */
const initDiscovery = () => {
    const form = document.getElementById('km-discovery-form');
    if (!form) return;

    const toggle = document.getElementById('km-filter-toggle');
    const panel = document.getElementById('filter-panel');
    if (toggle && panel) {
        toggle.addEventListener('click', () => {
            const open = panel.classList.toggle('grid');
            panel.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    form.querySelectorAll('[data-auto-submit]').forEach((el) => {
        el.addEventListener('change', () => form.submit());
    });

    const transInput = document.getElementById('f-transmisi');
    form.querySelectorAll('[data-trans-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (transInput) {
                transInput.value = btn.dataset.transBtn;
                form.submit();
            }
        });
    });

    const qInput = document.getElementById('q');
    if (qInput) {
        let timer = null;
        qInput.addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => form.submit(), 350);
        });
    }
};

/* ---------------------- Page: Car Insight (/mobil/{slug}) ---------------------- */
const initInsight = () => {
    const data = window.KAWAN_INSIGHT_DATA;
    const root = document.getElementById('km-insight-root');
    if (!data || !root) return;

    const variantSelect = document.getElementById('varian-select');
    const kmInput = document.getElementById('km-bulan');

    const renderCalc = () => {
        const vId = variantSelect?.value;
        const v = data.variants.find((x) => x.id === vId) || data.variants[0];
        if (!v) return;

        const rawKm = Number(kmInput?.value ?? 1000);
        const monthlyKm = Number.isFinite(rawKm) ? Math.max(0, Math.min(10000, rawKm)) : 0;
        const annualKm = monthlyKm * 12;

        root.querySelectorAll('[data-v-name]').forEach((el) => { el.textContent = v.name; });
        root.querySelectorAll('[data-v-fuel-type]').forEach((el) => { el.textContent = v.fuel; });
        root.querySelectorAll('[data-annual-km]').forEach((el) => { el.textContent = fmtNumber(annualKm); });

        const vPrice = root.querySelector('[data-v-price]');
        if (vPrice) vPrice.textContent = v.marketPrice?.value ? fmtRupiahRange(v.marketPrice.value) : 'Belum ada data harga';

        const vEngine = root.querySelector('[data-v-engine]');
        if (vEngine) vEngine.textContent = `${v.engineCc?.value != null ? `${fmtNumber(v.engineCc.value)} cc` : 'Belum ada data'}, ${v.fuel}`;

        const vPower = root.querySelector('[data-v-power]');
        if (vPower) vPower.textContent = v.powerPs?.value != null ? `${fmtNumber(v.powerPs.value)} PS` : 'Belum ada data';

        const vTransLabel = root.querySelector('[data-v-trans-label]');
        if (vTransLabel) vTransLabel.textContent = v.transmissionLabel;

        const vTransKind = root.querySelector('[data-v-trans-kind]');
        if (vTransKind) vTransKind.textContent = data.transmissionLabels[v.transmission] || v.transmission;

        const vFuelEcon = root.querySelector('[data-v-fuel-econ]');
        if (vFuelEcon) {
            vFuelEcon.innerHTML = v.fuelEconomy?.value
                ? `<span class="num">${esc(fmtRange(v.fuelEconomy.value, 'km/l'))}</span> <span class="text-small text-ink-2">pemakaian nyata</span>`
                : `<span class="text-ink-2">${esc(v.fuelEconomy?.note || 'Belum ada data')}</span>`;
        }
        const vFuelPlain = root.querySelector('[data-v-fuel-econ-plain]');
        if (vFuelPlain) vFuelPlain.textContent = v.fuelEconomy?.value ? fmtRange(v.fuelEconomy.value, 'km/l') : 'belum ada data';

        const fuelRange = v.fuelEconomy?.value
            ? {
                  min: Math.round((annualKm / v.fuelEconomy.value.max) * FUEL_PRICE),
                  max: Math.round((annualKm / v.fuelEconomy.value.min) * FUEL_PRICE),
              }
            : null;
        const annualFuelEl = root.querySelector('[data-annual-fuel]');
        if (annualFuelEl) annualFuelEl.textContent = fuelRange ? fmtRupiahRange(fuelRange) : 'Belum dapat dihitung';

        const annualTotalEl = root.querySelector('[data-annual-total]');
        if (annualTotalEl) {
            if (data.annualTax && data.serviceCost && fuelRange) {
                annualTotalEl.textContent = fmtRupiahRange({
                    min: data.annualTax.min + data.serviceCost.min + fuelRange.min,
                    max: data.annualTax.max + data.serviceCost.max + fuelRange.max,
                });
            } else {
                annualTotalEl.textContent = 'Sebagian komponen biaya belum tersedia';
            }
        }
    };

    variantSelect?.addEventListener('change', renderCalc);
    kmInput?.addEventListener('input', renderCalc);

    // Scroll spy
    const ids = ['ringkasan', 'plus-minus', 'penyakit', 'biaya', 'kesimpulan'];
    const sections = ids.map((id) => document.getElementById(id)).filter(Boolean);
    if (sections.length > 0 && 'IntersectionObserver' in window) {
        const obs = new IntersectionObserver(
            (entries) => {
                const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                const id = visible[0]?.target?.id;
                if (!id) return;
                root.querySelectorAll('[data-sec-link]').forEach((a) => {
                    const on = a.dataset.secLink === id;
                    if (a.closest('nav.hidden.lg\\:block') || a.classList.contains('border-l-2')) {
                        a.classList.toggle('border-navy', on);
                        a.classList.toggle('text-navy', on);
                        a.classList.toggle('border-transparent', !on);
                        a.classList.toggle('text-ink-2', !on);
                    } else {
                        a.classList.toggle('text-navy', on);
                        a.classList.toggle('underline', on);
                        a.classList.toggle('underline-offset-4', on);
                        a.classList.toggle('text-ink-2', !on);
                    }
                });
            },
            { rootMargin: '-96px 0px -65% 0px', threshold: 0 },
        );
        sections.forEach((s) => obs.observe(s));
    }
};

/* ---------------------- Page: Comparison (/bandingkan) ---------------------- */
const initComparePage = () => {
    const data = window.KAWAN_COMPARE_DATA;
    const root = document.getElementById('km-compare-root');
    if (!data || !root) return;

    const allCars = data.cars;
    const findCar = (slug) => allCars.find((c) => c.slug === slug);
    let priority = 'irit';

    // Sync from URL ?m=slug1,slug2
    const params = new URLSearchParams(window.location.search);
    const m = params.get('m');
    if (m) {
        const fromUrl = m.split(',').map((s) => s.trim()).filter((s) => Boolean(findCar(s))).slice(0, MAX_COMPARE);
        if (fromUrl.length > 0) compareStore.set(fromUrl);
    }

    const combineRange = (values) => {
        const known = values.filter((v) => v.value !== null && v.value !== undefined);
        if (known.length === 0) return { value: null, status: 'unavailable' };
        const status = known.some((v) => v.status === 'demo') ? 'demo' : known.some((v) => v.status === 'estimated') ? 'estimated' : 'verified';
        return {
            value: { min: Math.min(...known.map((v) => v.value.min)), max: Math.max(...known.map((v) => v.value.max)) },
            status,
        };
    };
    const fuelOf = (c) => combineRange(c.variants.map((v) => ({ value: v.fuelEconomy?.value ?? null, status: v.fuelEconomy?.status })));
    const engineOf = (c) =>
        combineRange(c.variants.map((v) => ({ value: v.engineCc?.value == null ? null : { min: v.engineCc.value, max: v.engineCc.value }, status: v.engineCc?.status })));
    const priceOf = (c) => combineRange(c.variants.map((v) => ({ value: v.marketPrice?.value ?? null, status: v.marketPrice?.status })));
    const routineOf = (c) => {
        const t = c.ownership.annualTax;
        const s = c.ownership.serviceCostPerYear;
        if (!t?.value || !s?.value) return { value: null, status: 'unavailable' };
        const status = [t.status, s.status].includes('demo') ? 'demo' : [t.status, s.status].includes('estimated') ? 'estimated' : 'verified';
        return { value: { min: t.value.min + s.value.min, max: t.value.max + s.value.max }, status };
    };
    const mid = (r) => (r.min + r.max) / 2;

    const buildRows = (list) => {
        const cell = (val, status, fmt) => (val ? { text: fmt(val), status } : { text: 'Belum ada data', status: 'unavailable' });
        return [
            { id: 'harga', label: 'Harga pasar', group: 'Harga dan biaya', hint: 'Kisaran semua varian', cells: list.map((c) => { const r = priceOf(c); return cell(r.value, r.status, fmtRupiahRange); }) },
            { id: 'pajak', label: 'Pajak tahunan', group: 'Harga dan biaya', cells: list.map((c) => cell(c.ownership.annualTax?.value, c.ownership.annualTax?.status, fmtRupiahRange)) },
            { id: 'servis', label: 'Servis rutin per tahun', group: 'Harga dan biaya', cells: list.map((c) => cell(c.ownership.serviceCostPerYear?.value, c.ownership.serviceCostPerYear?.status, fmtRupiahRange)) },
            { id: 'rutin', label: 'Pajak + servis per tahun', group: 'Harga dan biaya', hint: 'Belum termasuk BBM dan perbaikan', cells: list.map((c) => { const r = routineOf(c); return cell(r.value, r.status, fmtRupiahRange); }) },
            { id: 'bodi', label: 'Jenis bodi', group: 'Ukuran dan mesin', cells: list.map((c) => ({ text: c.bodyLabel })) },
            { id: 'kursi', label: 'Jumlah kursi', group: 'Ukuran dan mesin', cells: list.map((c) => c.seats?.value == null ? { text: 'Belum ada data', status: 'unavailable' } : { text: String(c.seats.value), status: c.seats.status }) },
            { id: 'transmisi', label: 'Transmisi tersedia', group: 'Ukuran dan mesin', cells: list.map((c) => ({ text: Array.from(new Set(c.variants.map((v) => v.transmission))).map((t) => data.transmissionLabels[t] || t).join(', ') })) },
            { id: 'mesin', label: 'Kapasitas mesin', group: 'Ukuran dan mesin', cells: list.map((c) => { const r = engineOf(c); return cell(r.value, r.status, (v) => fmtRange(v, 'cc')); }) },
            { id: 'bbm', label: 'Konsumsi BBM', group: 'Ukuran dan mesin', hint: 'Pemakaian nyata, semakin besar semakin irit', cells: list.map((c) => { const r = fuelOf(c); return cell(r.value, r.status, (v) => fmtRange(v, 'km/l')); }) },
            { id: 'risiko', label: 'Risiko utama', group: 'Risiko dan kecocokan', cells: list.map((c) => ({ text: '', list: c.verdict.mainRisks })) },
            { id: 'cocok', label: 'Cocok untuk', group: 'Risiko dan kecocokan', cells: list.map((c) => ({ text: '', list: c.verdict.suitableFor })) },
        ];
    };

    const conclusionFor = (prio, list) => {
        const names = (cs) => cs.map((c) => c.name).join(' dan ');
        if (prio === 'irit') {
            const wd = list.map((c) => ({ c, r: fuelOf(c).value })).filter((x) => x.r);
            if (!wd.length) return ['Belum ada data konsumsi BBM untuk mobil yang dipilih.'];
            wd.sort((a, b) => mid(b.r) - mid(a.r));
            return [
                `Menurut data konsumsi BBM pemakaian nyata, ${wd[0].c.name} paling irit (${fmtRange(wd[0].r, 'km/l')}).`,
                ...wd.slice(1).map((x) => `${x.c.name}: ${fmtRange(x.r, 'km/l')}.`),
                'Angka ini gabungan semua varian. Varian manual umumnya sedikit lebih irit dari otomatis.',
            ];
        }
        if (prio === 'kabin-luas') {
            const seven = list.filter((c) => (c.seats?.value ?? 0) >= 7);
            const others = list.filter((c) => !seven.includes(c));
            if (!seven.length) return ['Tidak ada mobil tujuh kursi di pilihan Anda. Semua pilihan berkapasitas lima orang.'];
            return [
                `Jika Anda sering membawa 6–7 orang: ${names(seven)} memiliki tujuh kursi.`,
                ...(others.length ? [`${names(others)} hanya lima kursi.`] : []),
                'Baris ketiga MPV kecil umumnya lebih nyaman untuk anak-anak atau perjalanan pendek.',
            ];
        }
        if (prio === 'perawatan-murah') {
            const wd = list.map((c) => ({ c, r: routineOf(c).value })).filter((x) => x.r);
            if (!wd.length) return ['Belum ada data pajak dan servis yang lengkap untuk mobil yang dipilih.'];
            wd.sort((a, b) => mid(a.r) - mid(b.r));
            return [
                `Dari pajak dan servis rutin per tahun, ${wd[0].c.name} paling rendah (${fmtRupiahRange(wd[0].r)}).`,
                ...wd.slice(1).map((x) => `${x.c.name}: ${fmtRupiahRange(x.r)}.`),
                'Belum termasuk BBM dan perbaikan di luar servis rutin. Lihat bagian Penyakit Umum di halaman masing-masing mobil.',
            ];
        }
        const fit = list.filter((c) => (c.goodFor || []).includes(prio));
        const notFit = list.filter((c) => !fit.includes(c));
        const what = prio === 'kota' ? 'pemakaian di kota' : 'perjalanan jauh';
        return [
            fit.length ? `Berdasarkan analisis di halaman Insight, ${names(fit)} dinilai cocok untuk ${what}.` : `Tidak ada pilihan Anda yang dinilai menonjol untuk ${what}.`,
            ...notFit.map((c) => {
                const r = c.verdict.notSuitableFor?.[0];
                return `${c.name}: ${r ? `kurang cocok untuk ${r.charAt(0).toLowerCase()}${r.slice(1)}.` : 'tidak ada catatan khusus.'}`;
            }),
        ];
    };

    const render = () => {
        const stored = compareStore.get();
        const selected = stored.map(findCar).filter(Boolean);
        const available = allCars.filter((c) => !stored.includes(c.slug));

        const optionsHtml = available.map((c) => `<option value="${esc(c.slug)}">${esc(c.name)} (${esc(c.yearsLabel)})</option>`).join('');

        if (selected.length === 0) {
            root.innerHTML = `
                <div class="border-y border-line py-10">
                    <h3 class="text-h3 font-semibold">Belum ada mobil dipilih untuk dibandingkan</h3>
                    <div class="measure mt-2 text-ink-2">
                        <p>Pilih dua atau tiga mobil dari daftar di bawah, atau tambahkan dari halaman pencarian.</p>
                        <div class="mt-5 max-w-[360px]">
                            <label for="add-first" class="label-caps mb-2 block text-ink-2">Pilih mobil pertama</label>
                            <select id="add-first" data-cmp-add class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal">
                                <option value="">Pilih mobil…</option>${optionsHtml}
                            </select>
                        </div>
                    </div>
                    <div class="mt-5"><a href="/mobil" class="font-ui inline-flex h-9 items-center rounded-[var(--radius-control)] bg-navy px-3 text-[13px] font-semibold text-white hover:bg-navy-hover">Cari dari daftar mobil</a></div>
                </div>`;
            return;
        }

        const activePrio = data.priorities.find((p) => p.id === priority) || data.priorities[0];
        const hi = new Set(activePrio.rows);
        const rows = buildRows(selected);
        const conclusions = selected.length >= 2 ? conclusionFor(priority, selected) : [];

        const slotsHtml = [0, 1, 2]
            .map((idx) => {
                const car = selected[idx];
                if (car) {
                    return `<div class="flex items-start justify-between gap-3 border border-navy bg-white p-4">
                        <div class="min-w-0">
                            <span class="text-small text-ink-2">${esc(car.bodyLabel)} · ${esc(car.yearsLabel)}</span>
                            <a href="/mobil/${esc(car.slug)}" class="font-ui mt-1 block truncate text-[17px] font-semibold text-navy hover:underline hover:underline-offset-4">${esc(car.name)}</a>
                            <a href="/checklist/${esc(car.slug)}" class="mt-2 inline-flex items-center gap-1 text-small text-teal-ink hover:underline">Checklist</a>
                        </div>
                        <button type="button" data-cmp-remove="${esc(car.slug)}" aria-label="Hapus ${esc(car.name)}" class="grid size-8 shrink-0 cursor-pointer place-items-center rounded text-ink-2 hover:bg-navy/[0.06] hover:text-navy">✕</button>
                    </div>`;
                }
                return `<div class="border border-dashed border-gray bg-paper p-4">
                    <label for="slot-select-${idx}" class="label-caps mb-2 block text-ink-2">+ Tambah mobil ke-${idx + 1}</label>
                    <select id="slot-select-${idx}" data-cmp-add class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal">
                        <option value="">Pilih mobil…</option>${optionsHtml}
                    </select>
                </div>`;
            })
            .join('');

        let bodyHtml = '';
        if (selected.length < 2) {
            bodyHtml = `<p class="border-l-2 border-navy pl-4 text-ink-2">Pilih minimal <strong class="font-ui text-navy">satu mobil lagi</strong> di kotak atas untuk melihat tabel perbandingan dan kesimpulan.</p>`;
        } else {
            const desktopRows = data.groups
                .map((grp) => {
                    const grpRows = rows.filter((r) => r.group === grp);
                    return `<tr><th colspan="${selected.length + 1}" class="label-caps bg-muted-bg/70 px-3 py-2 text-navy">${esc(grp)}</th></tr>` +
                        grpRows
                            .map((row) => {
                                const isHi = hi.has(row.id);
                                return `<tr class="border-b border-line align-top ${isHi ? 'bg-teal-tint/55' : ''}">
                                    <th scope="row" class="py-3.5 pl-3 pr-4 font-normal">
                                        <span class="font-ui block font-semibold text-charcoal">${esc(row.label)}${isHi ? ' <span class="label-caps ml-2 text-teal-ink">Prioritas</span>' : ''}</span>
                                        ${row.hint ? `<span class="mt-0.5 block text-small text-ink-2">${esc(row.hint)}</span>` : ''}
                                    </th>
                                    ${row.cells
                                        .map(
                                            (cell) => `<td class="py-3.5 pr-6">
                                                ${
                                                    cell.list
                                                        ? `<ul class="list-disc space-y-1 pl-4 text-small">${cell.list.map((it) => `<li>${esc(it)}</li>`).join('')}</ul>`
                                                        : `<span class="${cell.status === 'unavailable' ? 'text-small text-ink-2' : 'num'}">${esc(cell.text)}</span>`
                                                }
                                                ${
                                                    cell.status && cell.status !== 'unavailable'
                                                        ? `<span class="mt-1 flex items-center gap-1.5 text-[11px] uppercase tracking-wider text-ink-2">${statusMarkHtml(cell.status)}${esc(cell.status === 'demo' ? 'Demo' : data.statusLabels[cell.status] || cell.status)}</span>`
                                                        : ''
                                                }
                                            </td>`,
                                        )
                                        .join('')}
                                </tr>`;
                            })
                            .join('');
                })
                .join('');

            const mobileGroups = data.groups
                .map((grp) => {
                    const grpRows = rows.filter((r) => r.group === grp);
                    return `<section>
                        <h3 class="label-caps border-b-2 border-navy pb-2 text-navy">${esc(grp)}</h3>
                        <div class="divide-y divide-line">
                            ${grpRows
                                .map((row) => {
                                    const isHi = hi.has(row.id);
                                    return `<div class="py-4 ${isHi ? '-mx-3 bg-teal-tint/60 px-3' : ''}">
                                        <p class="label-caps text-charcoal">${esc(row.label)}${isHi ? ' <span class="ml-2 text-teal-ink">· Relevan</span>' : ''}</p>
                                        <div class="mt-2 grid gap-3 ${selected.length === 3 ? 'grid-cols-3' : 'grid-cols-2'}">
                                            ${row.cells
                                                .map(
                                                    (cell, i) => `<div class="min-w-0">
                                                        <p class="truncate text-small text-ink-2">${esc(selected[i].name)}</p>
                                                        ${
                                                            cell.list
                                                                ? `<ul class="mt-1 list-disc space-y-1 pl-4 text-small">${cell.list.map((it) => `<li>${esc(it)}</li>`).join('')}</ul>`
                                                                : `<p class="num mt-0.5 text-small text-charcoal">${esc(cell.text)}</p>`
                                                        }
                                                    </div>`,
                                                )
                                                .join('')}
                                        </div>
                                    </div>`;
                                })
                                .join('')}
                        </div>
                    </section>`;
                })
                .join('');

            bodyHtml = `
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-[240px]">
                        <label for="prioritas-select" class="label-caps mb-2 block text-ink-2">Prioritas kebutuhan Anda</label>
                        <select id="prioritas-select" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal">
                            ${data.priorities.map((p) => `<option value="${esc(p.id)}" ${p.id === priority ? 'selected' : ''}>${esc(p.label)}</option>`).join('')}
                        </select>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="cmp-share" class="font-ui inline-flex h-9 cursor-pointer items-center gap-2 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">Bagikan perbandingan</button>
                        <button type="button" id="cmp-clear" class="font-ui inline-flex h-9 cursor-pointer items-center rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06]">Kosongkan semua</button>
                    </div>
                </div>

                <section aria-labelledby="h-kesimpulan-banding">
                    <div id="h-kesimpulan-banding" class="border-t-2 border-navy pt-3">
                        <p class="label-caps text-ink-2">Kesimpulan untuk prioritas: ${esc(activePrio.label)}</p>
                        <h2 class="mt-2 text-h2-sm md:text-h2">Pertimbangan berdasarkan data yang ada</h2>
                    </div>
                    <ul class="mt-4 space-y-2 border-l-2 border-navy pl-5 text-body-lg">
                        ${conclusions.map((l) => `<li>${esc(l)}</li>`).join('')}
                    </ul>
                </section>

                <div class="hidden overflow-x-auto lg:block">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b-2 border-navy">
                                <th class="label-caps w-[220px] py-3 pr-4 text-ink-2">Aspek</th>
                                ${selected.map((car) => `<th class="py-3 pr-6 font-ui text-[16px] font-bold text-navy"><a href="/mobil/${esc(car.slug)}" class="hover:underline hover:underline-offset-4">${esc(car.name)}</a><span class="block text-small font-normal text-ink-2">${esc(car.yearsLabel)}</span></th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>${desktopRows}</tbody>
                    </table>
                </div>

                <div class="space-y-8 lg:hidden">${mobileGroups}</div>`;
        }

        root.innerHTML = `<div class="space-y-10"><section aria-label="Mobil yang dibandingkan" class="grid gap-4 border-y border-line py-5 sm:grid-cols-3">${slotsHtml}</section>${bodyHtml}</div>`;
    };

    root.addEventListener('change', (e) => {
        if (e.target.matches('[data-cmp-add]') && e.target.value) {
            const car = findCar(e.target.value);
            if (!car) return;
            const res = compareStore.toggle(car.slug);
            if (res === 'full') showToast('Maksimal 3 mobil dalam perbandingan.');
            else showToast(`${car.name} ditambahkan ke perbandingan`);
            render();
        } else if (e.target.id === 'prioritas-select') {
            priority = e.target.value;
            render();
        }
    });

    root.addEventListener('click', (e) => {
        const rm = e.target.closest('[data-cmp-remove]');
        if (rm) {
            const car = findCar(rm.dataset.cmpRemove);
            compareStore.toggle(rm.dataset.cmpRemove);
            if (car) showToast(`${car.name} dihapus dari perbandingan`, { label: 'Urungkan', onClick: () => { compareStore.toggle(car.slug); render(); } });
            render();
        } else if (e.target.id === 'cmp-clear') {
            compareStore.clear();
            render();
        } else if (e.target.id === 'cmp-share') {
            const sel = compareStore.get().map(findCar).filter(Boolean);
            const url = `${window.location.origin}/bandingkan?m=${sel.map((c) => c.slug).join(',')}`;
            if (navigator.share) navigator.share({ title: 'Perbandingan mobil · Kawan Mobil', url }).catch(() => {});
            else if (navigator.clipboard) navigator.clipboard.writeText(url).then(() => showToast('Tautan perbandingan disalin')).catch(() => {});
        }
    });

    render();
};

/* ---------------------- Page: Checklist Hub (/checklist) ---------------------- */
const initChecklistHub = () => {
    const startBtn = document.getElementById('km-start-checklist');
    const select = document.getElementById('pilih-mobil-cek');
    const sessionsSec = document.getElementById('km-checklist-sessions');
    const meta = window.KAWAN_CHECKLIST_META || {};
    const generalSlug = window.KAWAN_GENERAL_SLUG || 'umum';

    if (startBtn && select) {
        startBtn.addEventListener('click', () => {
            const slug = select.value;
            const info = meta[slug];
            if (!info) return;
            const dateStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            const label = `${info.title} (${dateStr})`;
            const created = checklistStore.create(slug, label);
            window.location.href = `/checklist/${encodeURIComponent(slug)}?sesi=${encodeURIComponent(created.id)}`;
        });
    }

    if (!sessionsSec) return;

    const renderSessions = () => {
        const list = checklistStore.all();
        if (list.length === 0) {
            sessionsSec.hidden = true;
            sessionsSec.innerHTML = '';
            return;
        }
        sessionsSec.hidden = false;
        const rows = list
            .map((s) => {
                const info = meta[s.carSlug] || meta[generalSlug] || { title: 'Checklist', total: 0, itemIds: [] };
                let baik = 0, perlu = 0, masalah = 0;
                info.itemIds.forEach((id) => {
                    const a = s.answers?.[id];
                    if (a === 'baik') baik++;
                    else if (a === 'perlu') perlu++;
                    else if (a === 'masalah') masalah++;
                });
                const answered = baik + perlu + masalah;
                const url = `/checklist/${encodeURIComponent(s.carSlug)}?sesi=${encodeURIComponent(s.id)}`;
                return `<li class="flex flex-wrap items-center justify-between gap-4 py-4">
                    <div class="min-w-0">
                        <a href="${esc(url)}" class="font-ui text-[17px] font-semibold text-navy hover:underline hover:underline-offset-4">${esc(s.name || info.title)}</a>
                        <p class="mt-0.5 text-small text-ink-2">${esc(info.title)} · Diperbarui ${esc(fmtDate(s.updatedAt))} · <span class="num text-charcoal">${answered}/${info.total}</span> diisi (Baik ${baik}, Perlu cek ${perlu}, Bermasalah ${masalah})</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="${esc(url)}" class="font-ui inline-flex h-9 items-center rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">Buka</a>
                        <button type="button" data-del-session="${esc(s.id)}" aria-label="Hapus sesi ${esc(s.name)}" class="grid size-9 cursor-pointer place-items-center rounded text-ink-2 hover:bg-red-tint hover:text-red-ink">✕</button>
                    </div>
                </li>`;
            })
            .join('');
        sessionsSec.innerHTML = `<div id="h-sesi" class="border-t-2 border-navy pt-3"><p class="label-caps text-ink-2">Sesi tersimpan di perangkat ini (${list.length})</p><h2 class="mt-2 text-h2-sm md:text-h2">Lanjutkan pemeriksaan Anda</h2></div><ul class="mt-4 divide-y divide-line border-b border-line">${rows}</ul>`;
    };

    sessionsSec.addEventListener('click', (e) => {
        const del = e.target.closest('[data-del-session]');
        if (!del) return;
        const removed = checklistStore.remove(del.dataset.delSession);
        if (removed) {
            showToast(`Sesi "${removed.name}" dihapus`, {
                label: 'Urungkan',
                onClick: () => {
                    checklistStore.restore(removed);
                    renderSessions();
                },
            });
            renderSessions();
        }
    });

    renderSessions();
};

/* ---------------------- Page: Checklist Runner (/checklist/{slug}) ---------------------- */
const initChecklistRunner = () => {
    const def = window.KAWAN_CHECKLIST_DEF;
    const root = document.getElementById('km-checklist-runner');
    if (!def || !root) return;

    const generalSlug = window.KAWAN_GENERAL_SLUG || 'umum';
    let sessionId = window.KAWAN_INITIAL_SESSION || null;
    if (!sessionId || !checklistStore.get(sessionId)) {
        const existing = checklistStore.all().find((s) => s.carSlug === def.slug);
        if (existing) {
            sessionId = existing.id;
        } else {
            const dStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            sessionId = checklistStore.create(def.slug, `${def.slug === generalSlug ? 'Pemeriksaan unit' : def.title} (${dStr})`).id;
        }
    }

    let activeCat = 'semua';
    let showSummary = false;
    let confirmReset = false;
    const openNotes = {};
    const criticalSet = new Set(def.categories.filter((c) => c.critical).map((c) => c.id));

    const summarize = (session) => {
        const counts = { baik: 0, perlu: 0, masalah: 0, belum: 0 };
        const problems = [];
        const needsCheck = [];
        def.items.forEach((item) => {
            const a = session.answers?.[item.id];
            if (!a) counts.belum++;
            else counts[a]++;
            if (a === 'masalah') problems.push(item);
            if (a === 'perlu') needsCheck.push(item);
        });
        const criticalProblems = problems.filter((i) => criticalSet.has(i.category));
        const advice = criticalProblems.length > 0 ? 'stop' : problems.length > 0 || needsCheck.length > 0 ? 'periksa' : counts.belum > 0 ? 'belum-lengkap' : 'lengkap';
        return { total: def.items.length, counts, problems, needsCheck, criticalProblems, advice };
    };

    const summaryToText = (session, s) => {
        const lines = [
            `Hasil checklist Kawan Mobil — ${session.name}`,
            `Mobil: ${def.title}`,
            `Baik ${s.counts.baik} · Perlu dicek ${s.counts.perlu} · Bermasalah ${s.counts.masalah} · Belum diisi ${s.counts.belum}`,
        ];
        if (s.problems.length) {
            lines.push('', 'Bermasalah:');
            s.problems.forEach((i) => lines.push(`- ${i.title}${session.notes?.[i.id] ? ` (${session.notes[i.id]})` : ''}`));
        }
        if (s.needsCheck.length) {
            lines.push('', 'Perlu dicek:');
            s.needsCheck.forEach((i) => lines.push(`- ${i.title}${session.notes?.[i.id] ? ` (${session.notes[i.id]})` : ''}`));
        }
        lines.push('', 'Catatan: ini hasil pemeriksaan mandiri, bukan diagnosis mekanik.');
        return lines.join('\n');
    };

    const render = () => {
        const session = checklistStore.get(sessionId);
        if (!session) return;
        const s = summarize(session);
        const answered = s.total - s.counts.belum;
        const pct = s.total > 0 ? Math.round((answered / s.total) * 100) : 0;
        const modelSessions = checklistStore.all().filter((x) => x.carSlug === def.slug);

        const adviceMap = {
            stop: {
                title: 'Tahan transaksi sebelum diperiksa mekanik atau terverifikasi',
                body: 'Ada poin yang ditandai Bermasalah pada kategori kritis (Dokumen, Rem, atau Kaki-kaki). Kategori ini menyangkut legalitas kepemilikan atau keselamatan berkendara.',
                tone: 'border-l-red text-red-ink',
            },
            periksa: {
                title: 'Bawa daftar temuan ini ke mekanik sebelum menawar harga akhir',
                body: 'Ada komponen yang ditandai Bermasalah atau Perlu diperiksa. Mintalah bengkel independen menghitung estimasi biaya perbaikan agar Anda punya dasar tawar yang wajar.',
                tone: 'border-l-amber text-amber-ink',
            },
            'belum-lengkap': {
                title: 'Belum ada masalah tercatat, tetapi pemeriksaan belum lengkap',
                body: `Masih ada ${s.counts.belum} poin yang belum diisi. Poin yang dilewati bisa saja menyimpan risiko yang belum terlihat.`,
                tone: 'border-l-navy text-navy',
            },
            lengkap: {
                title: 'Semua poin terisi Baik dalam pengamatan awal Anda',
                body: 'Meski pengamatan fisik terlihat baik, pemeriksaan mandiri tidak menggantikan pengecekan mesin, kolong, dan pemindai OBD di bengkel.',
                tone: 'border-l-teal text-teal-ink',
            },
        };
        const adv = adviceMap[s.advice];

        const catButtons = [
            `<button type="button" data-cat-btn="semua" class="font-ui shrink-0 cursor-pointer rounded-[var(--radius-control)] border px-3 py-1.5 text-[12px] font-semibold ${activeCat === 'semua' ? 'border-navy bg-navy text-white' : 'border-line bg-white text-charcoal'}">Semua (${def.items.length})</button>`,
            ...def.categories.map((cat) => {
                const items = def.items.filter((i) => i.category === cat.id);
                const done = items.filter((i) => Boolean(session.answers?.[i.id])).length;
                const on = activeCat === cat.id;
                return `<button type="button" data-cat-btn="${esc(cat.id)}" class="font-ui shrink-0 cursor-pointer rounded-[var(--radius-control)] border px-3 py-1.5 text-[12px] font-semibold ${on ? 'border-navy bg-navy text-white' : 'border-line bg-white text-charcoal'}">${esc(cat.label)} <span class="num ${on ? 'text-white/85' : 'text-ink-2'}">${done}/${items.length}</span></button>`;
            }),
        ].join('');

        let mainHtml = '';
        if (showSummary) {
            const listBlock = (title, cls, arr) =>
                arr.length === 0
                    ? ''
                    : `<div><h3 class="label-caps border-b border-navy pb-2 ${cls}">${esc(title)} (${arr.length})</h3><ul class="divide-y divide-line">${arr
                          .map(
                              (it) => `<li class="py-4"><p class="font-ui font-semibold text-navy">${esc(it.title)}</p><p class="measure mt-1 text-small text-ink-2">${esc(it.ifProblem)}</p>${session.notes?.[it.id] ? `<p class="mt-1.5 text-small text-charcoal"><span class="font-ui font-semibold">Catatan Anda:</span> ${esc(session.notes[it.id])}</p>` : ''}</li>`,
                          )
                          .join('')}</ul></div>`;

            mainHtml = `
                <section class="mt-8 space-y-8" aria-labelledby="h-ringkasan-cek">
                    <div id="h-ringkasan-cek" class="border-t-2 border-navy pt-3">
                        <p class="label-caps text-ink-2">Ringkasan pemeriksaan · ${esc(session.name)}</p>
                        <h2 class="mt-2 text-h2-sm md:text-h2">Hasil pengamatan Anda</h2>
                        <p class="measure mt-2 text-ink-2">Kami tidak menampilkan skor persentase kesehatan mobil. Satu masalah dokumen atau rem lebih menentukan daripada puluhan poin eksterior yang mulus.</p>
                    </div>
                    <div class="border border-line border-l-4 bg-white p-5 ${adv.tone}">
                        <p class="label-caps">Saran langkah berikutnya</p>
                        <h3 class="mt-1 text-h3 font-bold text-navy">${esc(adv.title)}</h3>
                        <p class="measure mt-1.5 text-body text-charcoal">${esc(adv.body)}</p>
                        <p class="mt-3 text-small text-ink-2">Dasar aturan: saran ini muncul otomatis jika ada status “Bermasalah” di Dokumen/Rem/Kaki-kaki, atau jika masih ada poin yang perlu dicek/belum diisi. Bukan diagnosis mekanis.</p>
                    </div>
                    <dl class="grid grid-cols-2 border-y border-line bg-white sm:grid-cols-4">
                        <div class="border-b border-r border-line p-4 sm:border-b-0"><dt class="label-caps text-teal-ink">Baik</dt><dd class="num mt-1 text-[26px] text-navy">${s.counts.baik}</dd></div>
                        <div class="border-b border-line p-4 sm:border-b-0 sm:border-r"><dt class="label-caps text-amber-ink">Perlu diperiksa</dt><dd class="num mt-1 text-[26px] text-navy">${s.counts.perlu}</dd></div>
                        <div class="border-r border-line p-4"><dt class="label-caps text-red-ink">Bermasalah</dt><dd class="num mt-1 text-[26px] text-navy">${s.counts.masalah}</dd></div>
                        <div class="p-4"><dt class="label-caps text-ink-2">Belum diisi</dt><dd class="num mt-1 text-[26px] text-ink-2">${s.counts.belum}</dd></div>
                    </dl>
                    ${listBlock('Ditandai bermasalah', 'text-red-ink', s.problems)}
                    ${listBlock('Perlu ditanyakan ke penjual atau mekanik', 'text-amber-ink', s.needsCheck)}
                    <div class="flex flex-wrap gap-3 border-t border-line pt-5">
                        <button type="button" data-ck-share class="font-ui inline-flex h-11 cursor-pointer items-center gap-2 rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">Bagikan / salin hasil (${esc(def.title)})</button>
                        <button type="button" data-toggle-summary class="font-ui inline-flex h-11 cursor-pointer items-center rounded-[var(--radius-control)] border border-gray bg-white px-4 text-[14px] font-semibold text-charcoal hover:bg-muted-bg">Lanjutkan mengisi checklist</button>
                    </div>
                </section>`;
        } else {
            const visCats = activeCat === 'semua' ? def.categories : def.categories.filter((c) => c.id === activeCat);
            const borderByState = { baik: 'border-l-teal', perlu: 'border-l-amber', masalah: 'border-l-red' };
            mainHtml = `<div class="mt-8 space-y-12">${visCats
                .map((cat) => {
                    const items = def.items.filter((i) => i.category === cat.id);
                    if (!items.length) return '';
                    return `<section aria-labelledby="cat-${esc(cat.id)}">
                        <div id="cat-${esc(cat.id)}" class="border-t-2 border-navy pt-3">
                            <p class="label-caps text-ink-2">${esc(cat.critical ? `${cat.label} · Berkaitan keselamatan / legalitas` : cat.label)}</p>
                            <h2 class="mt-2 text-h2-sm md:text-h2">${esc(cat.label)}</h2>
                        </div>
                        <ul class="mt-4 space-y-3">
                            ${items
                                .map((item) => {
                                    const st = session.answers?.[item.id];
                                    const note = session.notes?.[item.id] || '';
                                    const noteOpen = Boolean(openNotes[item.id] || note);
                                    const btnHtml = [
                                        ['baik', 'Baik', 'aria-checked:border-teal aria-checked:bg-teal-tint aria-checked:text-teal-ink'],
                                        ['perlu', 'Perlu diperiksa', 'aria-checked:border-amber aria-checked:bg-amber-tint aria-checked:text-amber-ink'],
                                        ['masalah', 'Bermasalah', 'aria-checked:border-red aria-checked:bg-red-tint aria-checked:text-red-ink'],
                                    ]
                                        .map(
                                            ([v, lbl, sty]) => `<button type="button" role="radio" aria-checked="${st === v ? 'true' : 'false'}" data-ans-item="${esc(item.id)}" data-ans-val="${v}" class="font-ui inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-[var(--radius-control)] border border-gray bg-white px-3.5 text-[13px] font-semibold text-charcoal transition-colors ${sty}">${lbl}</button>`,
                                        )
                                        .join('');

                                    return `<li class="border border-line border-l-[3px] bg-white p-4 transition-colors sm:p-5 ${st ? borderByState[st] : 'border-l-line'}">
                                        ${item.modelSpecific ? '<p class="label-caps mb-1.5 border-l-2 border-navy pl-2 text-navy">Khusus model ini · Penyakit umum</p>' : ''}
                                        <h3 class="font-ui text-[17px] font-semibold text-charcoal">${esc(item.title)}</h3>
                                        <details class="group mt-2">
                                            <summary class="font-ui inline-flex cursor-pointer items-center gap-1 text-[13px] font-semibold text-teal-ink">Cara memeriksa</summary>
                                            <ol class="measure mt-2 list-decimal space-y-1 pl-5 text-small text-charcoal">${item.how.map((h) => `<li>${esc(h)}</li>`).join('')}</ol>
                                        </details>
                                        <div role="radiogroup" aria-label="Status: ${esc(item.title)}" class="mt-4 flex flex-wrap gap-2">${btnHtml}</div>
                                        ${st === 'perlu' || st === 'masalah' ? `<p class="measure mt-3 text-small ${st === 'masalah' ? 'text-red-ink' : 'text-amber-ink'}"><strong class="font-ui">Arti temuan ini:</strong> ${esc(item.ifProblem)}</p>` : ''}
                                        <div class="mt-3">
                                            ${
                                                !noteOpen
                                                    ? `<button type="button" data-open-note="${esc(item.id)}" class="font-ui cursor-pointer text-small font-semibold text-ink-2 underline underline-offset-2 hover:text-navy">+ Tambah catatan</button>`
                                                    : `<div class="max-w-[520px]"><label for="note-${esc(item.id)}" class="label-caps mb-1 block text-ink-2">Catatan pengamatan Anda</label><input id="note-${esc(item.id)}" data-note-item="${esc(item.id)}" value="${esc(note)}" placeholder="Contoh: Bunyi muncul saat belok patah ke kanan" maxlength="240" class="h-9 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-small text-charcoal focus:border-navy focus:outline-none"></div>`
                                            }
                                        </div>
                                    </li>`;
                                })
                                .join('')}
                        </ul>
                    </section>`;
                })
                .join('')}<div class="border-t border-line pt-6"><button type="button" data-toggle-summary class="font-ui inline-flex h-11 cursor-pointer items-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">Lihat hasil pemeriksaan (${answered}/${s.total})</button></div></div>`;
        }

        root.innerHTML = `
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="${esc(window.KAWAN_CHECKLIST_HUB_URL || '/checklist')}" class="font-ui inline-flex items-center gap-1.5 text-[14px] font-semibold text-teal-ink hover:underline hover:underline-offset-4">← Semua sesi checklist</a>
                ${window.KAWAN_MODEL_URL ? `<a href="${esc(window.KAWAN_MODEL_URL)}" class="font-ui text-[14px] font-semibold text-teal-ink underline underline-offset-4">Lihat analisis ${esc(def.title)}</a>` : ''}
            </div>
            <header class="mt-6">
                <p class="label-caps text-ink-2">Lembar pemeriksaan unit bekas</p>
                <h1 class="mt-1 text-h1-sm md:text-h1">${esc(def.title)}</h1>
                <p class="measure mt-2 text-small text-ink-2">Pernyataan batasan: checklist ini memandu pengamatan fisik mandiri dan <strong>tidak mendiagnosis kerusakan mekanis secara otomatis</strong>. Tetap periksakan unit ke bengkel sebelum membayar.</p>
                <div class="mt-6 grid gap-4 border-y border-line bg-white p-4 sm:grid-cols-[1fr_auto] sm:items-end">
                    <div>
                        <label for="session-name" class="label-caps mb-2 block text-ink-2">Nama catatan unit (misalnya lokasi atau nama penjual)</label>
                        <input id="session-name" value="${esc(session.name)}" placeholder="Contoh: Unit putih di Rungkut" maxlength="80" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    </div>
                    <div class="flex flex-wrap gap-2">
                        ${modelSessions.length > 1 ? `<select id="switch-session" aria-label="Ganti sesi tersimpan" class="font-ui h-9 rounded-[var(--radius-control)] border border-gray bg-white px-2.5 text-[13px] font-semibold text-charcoal">${modelSessions.map((ms) => `<option value="${esc(ms.id)}" ${ms.id === session.id ? 'selected' : ''}>${esc(ms.name || 'Tanpa nama')}</option>`).join('')}</select>` : ''}
                        <button type="button" data-new-session class="font-ui inline-flex h-9 cursor-pointer items-center rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">+ Unit lain</button>
                        ${
                            !confirmReset
                                ? `<button type="button" data-reset-ask ${answered === 0 ? 'disabled' : ''} class="font-ui inline-flex h-9 cursor-pointer items-center rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06] disabled:opacity-40">Kosongkan</button>`
                                : `<span class="inline-flex items-center gap-2"><button type="button" data-reset-confirm class="font-ui inline-flex h-9 cursor-pointer items-center rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal">Ya, kosongkan</button><button type="button" data-reset-cancel class="font-ui inline-flex h-9 cursor-pointer items-center px-2 text-[13px] font-semibold text-charcoal">Batal</button></span>`
                        }
                    </div>
                </div>
            </header>
            <div class="sticky top-16 z-20 -mx-4 border-b border-line bg-paper/95 px-4 py-3 sm:-mx-8 sm:px-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-[200px] flex-1">
                        <div class="flex items-baseline justify-between text-small">
                            <span class="font-ui font-semibold text-navy"><span class="num">${answered}</span> / <span class="num">${s.total}</span> poin diisi</span>
                            <span class="text-ink-2">Baik <strong class="num text-teal-ink">${s.counts.baik}</strong> · Perlu cek <strong class="num text-amber-ink">${s.counts.perlu}</strong> · Bermasalah <strong class="num text-red-ink">${s.counts.masalah}</strong></span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full bg-line" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100"><div class="h-full bg-navy transition-all duration-150" style="width:${pct}%"></div></div>
                    </div>
                    <button type="button" data-toggle-summary class="font-ui inline-flex h-9 shrink-0 cursor-pointer items-center rounded-[var(--radius-control)] ${showSummary ? 'border border-gray bg-white text-charcoal' : 'bg-navy text-white'} px-3 text-[13px] font-semibold">${showSummary ? 'Kembali ke daftar periksa' : 'Lihat hasil pemeriksaan'}</button>
                </div>
                ${!showSummary ? `<div class="mt-3 flex gap-2 overflow-x-auto pb-1">${catButtons}</div>` : ''}
            </div>
            ${mainHtml}`;
    };

    root.addEventListener('click', (e) => {
        const ans = e.target.closest('[data-ans-item]');
        if (ans) {
            const id = ans.dataset.ansItem;
            const val = ans.dataset.ansVal;
            checklistStore.update(sessionId, (s) => {
                const next = { ...(s.answers || {}) };
                if (next[id] === val) delete next[id];
                else next[id] = val;
                return { ...s, answers: next };
            });
            render();
            return;
        }
        const openN = e.target.closest('[data-open-note]');
        if (openN) {
            openNotes[openN.dataset.openNote] = true;
            render();
            document.getElementById(`note-${openN.dataset.openNote}`)?.focus();
            return;
        }
        const catBtn = e.target.closest('[data-cat-btn]');
        if (catBtn) {
            activeCat = catBtn.dataset.catBtn;
            render();
            return;
        }
        if (e.target.closest('[data-toggle-summary]')) {
            showSummary = !showSummary;
            render();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }
        if (e.target.closest('[data-new-session]')) {
            sessionId = checklistStore.create(def.slug, `${def.title} — unit baru`).id;
            showSummary = false;
            showToast('Sesi checklist baru dimulai');
            render();
            return;
        }
        if (e.target.closest('[data-reset-ask]')) { confirmReset = true; render(); return; }
        if (e.target.closest('[data-reset-cancel]')) { confirmReset = false; render(); return; }
        if (e.target.closest('[data-reset-confirm]')) {
            const cur = checklistStore.get(sessionId);
            const prevA = { ...(cur?.answers || {}) };
            const prevN = { ...(cur?.notes || {}) };
            checklistStore.update(sessionId, (s) => ({ ...s, answers: {}, notes: {} }));
            confirmReset = false;
            showToast('Isian sesi ini dikosongkan', {
                label: 'Urungkan',
                onClick: () => {
                    checklistStore.update(sessionId, (s) => ({ ...s, answers: prevA, notes: prevN }));
                    render();
                },
            });
            render();
            return;
        }
        if (e.target.closest('[data-ck-share]')) {
            const cur = checklistStore.get(sessionId);
            const text = summaryToText(cur, summarize(cur));
            if (navigator.share) navigator.share({ title: cur.name, text }).catch(() => {});
            else if (navigator.clipboard) navigator.clipboard.writeText(text).then(() => showToast('Ringkasan checklist disalin ke papan klip')).catch(() => {});
        }
    });

    root.addEventListener('input', (e) => {
        if (e.target.id === 'session-name') {
            checklistStore.update(sessionId, (s) => ({ ...s, name: e.target.value.slice(0, 80) }));
        } else if (e.target.matches('[data-note-item]')) {
            const id = e.target.dataset.noteItem;
            const txt = e.target.value.slice(0, 240);
            checklistStore.update(sessionId, (s) => {
                const next = { ...(s.notes || {}) };
                if (txt.trim()) next[id] = txt;
                else delete next[id];
                return { ...s, notes: next };
            });
        }
    });

    root.addEventListener('change', (e) => {
        if (e.target.id === 'switch-session') {
            sessionId = e.target.value;
            render();
        }
    });

    render();
};

/* ---------------------- Page: Tanya Kawan (/tanya) ---------------------- */
const initChat = () => {
    const init = window.KAWAN_CHAT_INIT;
    const form = document.getElementById('km-chat-form');
    if (!init || !form) return;

    const input = document.getElementById('tanya-input');
    const submit = document.getElementById('km-chat-submit');
    const msgBox = document.getElementById('km-chat-messages');
    const clearBtn = document.getElementById('km-chat-clear');
    const errEl = document.getElementById('tanya-err');
    const hintEl = document.getElementById('km-chat-hint');
    const countEl = document.getElementById('km-chat-count');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let loading = false;

    const setErr = (msg) => {
        if (!errEl || !hintEl) return;
        if (msg) {
            errEl.textContent = msg;
            errEl.hidden = false;
            hintEl.hidden = true;
            input.setAttribute('aria-invalid', 'true');
        } else {
            errEl.hidden = true;
            hintEl.hidden = false;
            input.removeAttribute('aria-invalid');
        }
    };

    const renderAnswer = (answer, mode) => {
        const expl = (answer.explanation || []).map((p) => `<p class="measure">${esc(p)}</p>`).join('');
        const checks = (answer.checks || []).length
            ? `<div class="mt-5 border-t border-line pt-4"><p class="label-caps text-navy">Yang perlu diperiksa</p><ol class="measure mt-2 list-decimal space-y-1.5 pl-5 text-small text-charcoal">${answer.checks.map((c) => `<li>${esc(c)}</li>`).join('')}</ol></div>`
            : '';
        const hasFacts = (answer.facts || []).length > 0;
        const hasEst = (answer.estimates || []).length > 0;
        const split = hasFacts || hasEst
            ? `<div class="mt-5 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                ${hasFacts ? `<div><p class="label-caps flex items-center gap-1.5 text-teal-ink">${statusMarkHtml('verified')}Fakta katalog</p><ul class="mt-1.5 list-disc space-y-1 pl-4 text-small text-ink-2">${answer.facts.map((f) => `<li>${esc(f)}</li>`).join('')}</ul></div>` : ''}
                ${hasEst ? `<div><p class="label-caps flex items-center gap-1.5 text-ink-2">${statusMarkHtml('estimated')}Estimasi / rentang</p><ul class="mt-1.5 list-disc space-y-1 pl-4 text-small text-ink-2">${answer.estimates.map((e) => `<li>${esc(e)}</li>`).join('')}</ul></div>` : ''}
              </div>`
            : '';
        const related = (answer.related || []).length
            ? `<div class="mt-5 flex flex-wrap gap-4 border-t border-line pt-4">
                ${answer.related.map((r) => `<a href="${esc(init.mobilBaseUrl)}/${esc(r.slug)}" class="font-ui inline-flex items-center gap-1 text-small font-semibold text-teal-ink hover:underline hover:underline-offset-4">${esc(r.label)} →</a>`).join('')}
                <a href="${esc(init.checklistUrl)}" class="font-ui inline-flex items-center gap-1 text-small font-semibold text-teal-ink hover:underline hover:underline-offset-4">Buka checklist pemeriksaan →</a>
              </div>`
            : '';
        const sources = (answer.sources || []).length ? `<p class="mt-4 border-t border-line pt-3 text-small text-ink-2">Sumber: ${esc(answer.sources.join(' · '))}</p>` : '';

        return `<article class="border-t border-line bg-white p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="label-caps text-navy">Kawan</p>
                <span class="label-caps text-ink-2">${mode === 'demo' ? 'Mode demo' : 'AI aktif'}</span>
            </div>
            <p class="measure mt-2 text-body-lg text-charcoal">${esc(answer.short)}</p>
            ${expl ? `<div class="mt-4 space-y-2 text-body text-charcoal">${expl}</div>` : ''}
            ${checks}${split}${related}${sources}
        </article>`;
    };

    const ask = async (question) => {
        const trimmed = String(question || '').trim();
        if (!trimmed) { setErr('Tulis pertanyaan Anda terlebih dahulu.'); return; }
        if (trimmed.length > 400) { setErr('Pertanyaan maksimal 400 karakter.'); return; }

        setErr(null);
        loading = true;
        submit.disabled = true;
        input.disabled = true;
        input.value = '';
        countEl.textContent = '0/400';
        msgBox.hidden = false;
        clearBtn.hidden = false;

        const userNode = document.createElement('div');
        userNode.innerHTML = `<p class="label-caps text-ink-2">Anda</p><p class="mt-1 font-ui text-[17px] font-semibold text-navy">${esc(trimmed)}</p>`;
        const loadNode = document.createElement('div');
        loadNode.className = 'border-t border-line pt-5 text-small text-ink-2';
        loadNode.textContent = 'Kawan sedang menyusun jawaban…';
        msgBox.append(userNode, loadNode);

        try {
            const res = await fetch(window.KAWAN_ROUTES?.apiTanya || '/api/tanya', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ question: trimmed }),
            });
            const data = await res.json();
            loadNode.remove();
            if (!res.ok || !data.answer) {
                userNode.remove();
                setErr(data.error || 'Kawan AI tidak dapat dihubungi saat ini.');
                input.value = trimmed;
                countEl.textContent = `${trimmed.length}/400`;
                if (!msgBox.children.length) { msgBox.hidden = true; clearBtn.hidden = true; }
                return;
            }
            const botNode = document.createElement('div');
            botNode.innerHTML = renderAnswer(data.answer, data.mode || init.mode);
            msgBox.appendChild(botNode);
        } catch {
            loadNode.remove();
            userNode.remove();
            setErr('Gagal terhubung ke server. Periksa koneksi Anda lalu coba lagi.');
            input.value = trimmed;
            countEl.textContent = `${trimmed.length}/400`;
        } finally {
            loading = false;
            submit.disabled = false;
            input.disabled = false;
        }
    };

    input.addEventListener('input', () => {
        countEl.textContent = `${input.value.length}/400`;
        if (errEl && !errEl.hidden) setErr(null);
    });
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!loading) ask(input.value);
    });
    clearBtn?.addEventListener('click', () => {
        msgBox.innerHTML = '';
        msgBox.hidden = true;
        clearBtn.hidden = true;
    });
    document.querySelectorAll('[data-sample-q]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!loading) ask(btn.dataset.sampleQ);
        });
    });

    if (init.initialQuery) ask(init.initialQuery);
};

/* ---------------------- Page: Saved List (/tersimpan) ---------------------- */
const initSavedPage = () => {
    const root = document.getElementById('km-saved-root');
    const pool = document.getElementById('km-saved-pool');
    const emptyTpl = document.getElementById('km-saved-empty');
    if (!root || !pool || !emptyTpl) return;

    const meta = window.KAWAN_CHECKLIST_META || {};

    const render = () => {
        const saved = savedStore.get();
        const sessions = checklistStore.all();

        let carsHtml = `<section aria-labelledby="h-mobil-simpan">
            <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-navy pb-3">
                <h2 id="h-mobil-simpan" class="font-ui text-h3 font-semibold text-navy">Mobil yang disimpan (<span data-saved-list-count>${saved.length}</span>)</h2>
                ${saved.length > 0 ? `<div class="flex flex-wrap gap-2">
                    ${saved.length >= 2 ? `<a href="/bandingkan?m=${esc(saved.slice(0, MAX_COMPARE).join(','))}" class="font-ui inline-flex h-9 items-center rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">Bandingkan ${Math.min(saved.length, MAX_COMPARE)} teratas</a>` : ''}
                    <button type="button" id="km-saved-clear" class="font-ui inline-flex h-9 cursor-pointer items-center rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06]">Hapus semua</button>
                </div>` : ''}
            </div>
            <div id="km-saved-cars-slot"></div>
        </section>`;

        let sessionsHtml = '';
        if (sessions.length > 0) {
            sessionsHtml = `<section aria-labelledby="h-sesi-cek">
                <div id="h-sesi-cek" class="border-t-2 border-navy pt-3">
                    <p class="label-caps text-ink-2">Checklist pemeriksaan (${sessions.length})</p>
                    <h2 class="mt-2 text-h2-sm md:text-h2">Catatan cek unit di lokasi</h2>
                </div>
                <ul class="mt-4 divide-y divide-line border-b border-line">
                    ${sessions
                        .map((s) => {
                            const info = meta[s.carSlug] || meta.umum || { title: 'Checklist', total: 0, itemIds: [] };
                            const answered = info.itemIds.filter((id) => Boolean(s.answers?.[id])).length;
                            const url = `/checklist/${encodeURIComponent(s.carSlug)}?sesi=${encodeURIComponent(s.id)}`;
                            return `<li class="flex flex-wrap items-center justify-between gap-4 py-4">
                                <div>
                                    <a href="${esc(url)}" class="font-ui font-semibold text-navy hover:underline hover:underline-offset-4">${esc(s.name || info.title)}</a>
                                    <p class="text-small text-ink-2">${esc(info.title)} · ${answered}/${info.total} poin diisi · Diperbarui ${esc(fmtDate(s.updatedAt))}</p>
                                </div>
                                <a href="${esc(url)}" class="font-ui inline-flex h-9 items-center rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">Lanjutkan</a>
                            </li>`;
                        })
                        .join('')}
                </ul>
            </section>`;
        }

        root.innerHTML = carsHtml + sessionsHtml;
        const slot = document.getElementById('km-saved-cars-slot');
        if (saved.length === 0) {
            slot.appendChild(emptyTpl.content.cloneNode(true));
        } else {
            const ul = document.createElement('ul');
            saved.forEach((slug) => {
                const src = pool.querySelector(`[data-car-row="${slug}"]`);
                if (src) ul.appendChild(src.cloneNode(true));
            });
            slot.appendChild(ul);
        }

        document.getElementById('km-saved-clear')?.addEventListener('click', () => {
            const prev = [...saved];
            savedStore.set([]);
            showToast('Daftar tersimpan dikosongkan', { label: 'Urungkan', onClick: () => savedStore.set(prev) });
        });

        syncGlobalUI();
    };

    window.addEventListener('kawan:store', (e) => {
        if (e.detail?.key === 'saved' || e.detail?.key === 'checklists') render();
    });
    render();
};

/* ----------------------------- Init ----------------------------- */
document.addEventListener('DOMContentLoaded', () => {
    syncGlobalUI();
    initDiscovery();
    initInsight();
    initComparePage();
    initChecklistHub();
    initChecklistRunner();
    initChat();
    initSavedPage();
});
