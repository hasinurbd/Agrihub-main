/*
| AgriHub 3D map.
|
| Printed by mapBox() in includes/map_box.php, with its records inside.
|
| data-shop    show "Add to cart" on each product
| data-base    path from the page to the site root ("" or "../")
| data-fixed   the map can turn, but not zoom, so it always fits its frame
| data-plain   only the map: no buttons, labels or details
| CSS variables --map-left / -right / -top / -bottom keep part of the
| frame free, in pixels or percent, so text can sit beside the map.
|
| To rebuild assets/map/agri-map.js see assets/map/README.md
*/
import { createFlat } from './flat.js';
import { toWorld } from './terrain.js';
import { createWorld } from './world.js';

const TEXT = {
    en: {
        products: 'Produce', farmers: 'Farmers', cold: 'Cold stores', vehicles: 'Vehicles', orders: 'Open orders',
        add: 'Add to cart', hint: 'Drag to turn the map. Double-click to zoom in.', hintTurn: 'Drag to turn the map.', zoomIn: 'Zoom in', zoomOut: 'Zoom out', reset: 'Reset the view', close: 'Close', show: 'Show on the map',
        label: 'Map of Bangladesh. Drag to turn it, or use the arrow keys.',
        division: (d) => `${d} division`, farmerCount: (n) => (n === '1' ? '1 active farmer' : `${n} active farmers`),
        capacity: (n) => `Holds ${n} ton`, left: 'left', organic: 'Organic', safe: 'safe range', open: 'Open',
        noTemp: 'No reading yet', offline: 'Records could not be loaded, so only the map is shown.', to: 'to', seen: 'Last seen',
    },
    bn: {
        products: 'পণ্য', farmers: 'কৃষক', cold: 'হিমাগার', vehicles: 'যানবাহন', orders: 'চলমান অর্ডার',
        add: 'কার্টে যোগ করুন', hint: 'মানচিত্র ঘোরাতে টানুন। বড় করতে ডাবল ক্লিক করুন।', hintTurn: 'মানচিত্র ঘোরাতে টানুন।', zoomIn: 'বড় করুন', zoomOut: 'ছোট করুন', reset: 'আগের অবস্থায় ফিরুন', close: 'বন্ধ করুন', show: 'মানচিত্রে দেখান',
        label: 'বাংলাদেশের মানচিত্র। ঘোরাতে টানুন, অথবা তীর চিহ্ন ব্যবহার করুন।',
        division: (d) => `${BN_DIVISION[d] ?? d} বিভাগ`, farmerCount: (n) => `${n} জন সক্রিয় কৃষক`,
        capacity: (n) => `ধারণক্ষমতা ${n} টন`, left: 'আছে', organic: 'জৈব', safe: 'নিরাপদ সীমা', open: 'খুলুন',
        noTemp: 'এখনও কোনো রিডিং নেই', offline: 'তথ্য লোড করা যায়নি, তাই শুধু মানচিত্র দেখানো হচ্ছে।', to: 'থেকে', seen: 'সর্বশেষ দেখা',
    },
};
const BN_DIVISION = {
    Dhaka: 'ঢাকা', Mymensingh: 'ময়মনসিংহ', Khulna: 'খুলনা', Barishal: 'বরিশাল', Rajshahi: 'রাজশাহী', Rangpur: 'রংপুর',
    Sylhet: 'সিলেট', Chattogram: 'চট্টগ্রাম',
};
const units = (x) => (x.unit === 'kg' || x.qty === 1 ? x.unit : x.unit === 'box' ? 'boxes' : `${x.unit}s`);
const BN_UNIT = { kg: 'কেজি', ton: 'টন', bag: 'বস্তা', crate: 'ক্রেট', liter: 'লিটার', box: 'বাক্স' };
const LAYERS = ['products', 'farmers', 'cold', 'vehicles', 'orders'];
const ICONS = {
    plus: 'M12 5v14M5 12h14', minus: 'M5 12h14', reset: 'M4 12a8 8 0 1 0 2.5-5.8M4 4v5h5', close: 'M6 6l12 12M18 6L6 18',
};

const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

// Builds an element. Text is always set as text, never as HTML.
function h(tag, props = {}, ...children) {
    const el = document.createElement(tag);
    for (const [key, value] of Object.entries(props)) {
        if (value === undefined || value === null || value === false) continue;
        if (key.startsWith('on')) el.addEventListener(key.slice(2), value);
        else el.setAttribute(key, value === true ? '' : value);
    }
    el.append(...children.filter((c) => c !== null && c !== undefined && c !== false));
    return el;
}

function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', ICONS[name]);
    svg.append(path);
    return svg;
}

function mount(root) {
    const base = root.dataset.base ?? '';
    const plain = 'plain' in root.dataset;
    const fixed = 'fixed' in root.dataset;
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const state = { layers: new Set(LAYERS), selected: null, start: 0 };
    const view = { yaw: 0, pitch: 0, zoom: 1, focus: null };
    const goal = { yaw: 0, pitch: 0, zoom: 1, focus: null };
    let lang = document.documentElement.lang === 'bn' ? 'bn' : 'en';
    // includes/map_box.php prints the records inside the map's own element.
    let data = null;
    let failed = false;
    try {
        data = JSON.parse(root.querySelector('script[type="application/json"]').textContent);
    } catch (error) {
        failed = true;
        console.warn('AgriHub map: records not loaded.', error.message);
    }
    let items = [];
    let labels = [];
    let map = null;
    let canvas = null;

    const t = () => TEXT[lang];
    const num = (n, digits = 0) => Number(n).toLocaleString(lang === 'bn' ? 'bn-BD' : 'en-IN', { maximumFractionDigits: digits });

    const stage = h('div', { class: 'agri-map-stage', tabindex: plain ? undefined : '0', role: 'img' });
    const labelBox = h('div', { class: 'agri-map-labels' });
    const chips = h('div', { class: 'agri-map-layers', role: 'group' });
    const tools = h('div', { class: 'agri-map-tools' });
    const card = h('div', { class: 'agri-map-card', role: 'region', 'aria-live': 'polite', hidden: true });
    const note = h('p', { class: 'agri-map-note', hidden: true });
    root.classList.add('agri-map');
    root.append(stage, ...(plain ? [] : [labelBox, chips, tools, card, note]));

    /* ---------- Picture ---------- */

    function build(kind) {
        map?.dispose();
        canvas?.remove();
        canvas = document.createElement('canvas');
        stage.append(canvas);
        if (kind === '3d') {
            map = createWorld(canvas, { still });
            let restore = 0;
            canvas.addEventListener('webglcontextlost', (event) => {
                event.preventDefault();
                restore = setTimeout(() => start('flat'), 2500);
            });
            canvas.addEventListener('webglcontextrestored', () => { clearTimeout(restore); invalidate(); });
        } else {
            map = createFlat(canvas);
        }
        root.dataset.kind = kind;
    }

    function start(kind) {
        try {
            build(kind);
        } catch (error) {
            if (kind === 'flat') throw error;
            // No WebGL on this computer: draw the flat map instead.
            console.info('AgriHub map: 3D is not available here, showing the flat map.', error.message);
            build('flat');
        }
        setDark();
        fill();
        measure();
    }

    function setDark() {
        map.setDark(document.body.classList.contains('theme-dark') || root.dataset.theme === 'dark');
        invalidate();
    }

    function space(name, size) {
        const value = getComputedStyle(root).getPropertyValue(name).trim();
        return value.endsWith('%') ? (parseFloat(value) / 100) * size : parseFloat(value) || 0;
    }

    function measure() {
        const w = stage.clientWidth;
        const hgt = stage.clientHeight;
        if (!w || !hgt) return;
        map.resize(w, hgt, {
            left: space('--map-left', w), right: space('--map-right', w),
            top: space('--map-top', hgt), bottom: space('--map-bottom', hgt),
        });
        invalidate();
    }

    /* ---------- Records ---------- */

    // Records in one district stand around its centre, not inside each other.
    function layout() {
        const list = [];
        const add = (layer, key, x, z, more = {}) => list.push({ layer, key, x, z, ...more });
        for (const place of data?.places ?? []) {
            const [x, z] = toWorld(place.lon, place.lat);
            const key = `place-${place.id}`;
            const here = [];
            if (place.products.length) here.push(['products', { count: place.products.length }]);
            if (place.farmers) here.push(['farmers', {}]);
            if (place.cold.length) here.push(['cold', { alert: place.cold.some((c) => c.ok === false) }]);
            here.forEach(([layer, more], i) => {
                const angle = (i / here.length) * Math.PI * 2 + 0.6;
                const r = here.length > 1 ? 0.2 : 0;
                add(layer, key, x + Math.cos(angle) * r, z + Math.sin(angle) * r, more);
            });
        }
        for (const vehicle of data?.vehicles ?? []) {
            let [x, z] = toWorld(vehicle.lon, vehicle.lat);
            for (let i = 0; i < 24 && list.some((o) => Math.hypot(o.x - x, o.z - z) < 0.32); i++) {
                x += Math.cos(i * 2.4) * 0.09 * Math.sqrt(i + 1);
                z += Math.sin(i * 2.4) * 0.09 * Math.sqrt(i + 1);
            }
            add('vehicles', `vehicle-${vehicle.id}`, x, z, { status: vehicle.status });
        }
        return list;
    }

    function fill() {
        items = layout();
        const at = new Map((data?.places ?? []).map((p) => [p.id, toWorld(p.lon, p.lat)]));
        map.setItems(items, (data?.routes ?? []).map((r) => ({ ...r, from: at.get(r.from), to: at.get(r.to) })).filter((r) => r.from && r.to && r.from !== r.to));
        state.start = performance.now() / 1000;
        if (!plain) drawUi();
        invalidate();
    }

    function drawUi() {
        stage.setAttribute('aria-label', t().label);

        const has = { products: true, farmers: true, cold: true, vehicles: !!data?.vehicles, orders: !!data?.routes };
        chips.hidden = !data;
        chips.setAttribute('aria-label', t().show);
        chips.replaceChildren(...LAYERS.filter((l) => has[l]).map((layer) => h('button', {
            type: 'button', class: 'agri-map-chip', 'data-layer': layer, 'aria-pressed': String(state.layers.has(layer)),
            onclick(event) {
                const on = !state.layers.has(layer);
                state.layers[on ? 'add' : 'delete'](layer);
                event.currentTarget.setAttribute('aria-pressed', String(on));
                invalidate();
            },
        }, h('i', { 'aria-hidden': 'true' }), t()[layer])));

        const tool = (name, title, action) => h('button', { type: 'button', title, 'aria-label': title, onclick: action }, icon(name));
        tools.replaceChildren(
            ...(fixed ? [] : [
                tool('plus', t().zoomIn, () => zoom(1.35)),
                tool('minus', t().zoomOut, () => zoom(1 / 1.35)),
            ]),
            tool('reset', t().reset, () => { select(null); Object.assign(goal, { yaw: 0, pitch: 0, zoom: 1, focus: null }); invalidate(); }),
        );

        labels = [
            ...(data?.places ?? []).map((p) => {
                const [x, z] = toWorld(p.lon, p.lat);
                return {
                    key: `place-${p.id}`, x, z, y: 0.2 + Math.min(6, p.products.length) * 0.11, text: lang === 'bn' ? p.bn : p.name,
                    weight: p.products.length + p.farmers * 2 + p.cold.length * 3, alert: p.cold.some((c) => c.ok === false),
                };
            }),
            ...(data?.vehicles ?? []).map((v) => {
                const item = items.find((i) => i.key === `vehicle-${v.id}`);
                return { key: item.key, x: item.x, z: item.z, y: 0.3, text: v.name, weight: v.status === 'In Transit' ? 9 : 1, vehicle: true };
            }),
        ].sort((a, b) => b.weight - a.weight);
        for (const label of labels) {
            label.el = h('button', {
                type: 'button', class: `agri-map-label${label.alert ? ' is-alert' : ''}${label.vehicle ? ' is-vehicle' : ''}`,
                onclick: () => select(label.key, true),
            }, label.text);
        }
        labelBox.replaceChildren(...labels.map((l) => l.el));
        labels.forEach((l) => { l.w = l.el.offsetWidth; l.h = l.el.offsetHeight; });

        note.hidden = !failed;
        note.textContent = failed ? t().offline : '';
        stage.title = fixed ? t().hintTurn : t().hint;
        drawCard();
    }

    function drawCard() {
        const [kind, id] = (state.selected ?? '').split(/-(.*)/);
        let content = null;
        if (kind === 'place') content = placeCard(data?.places.find((p) => String(p.id) === id));
        if (kind === 'vehicle') content = vehicleCard(data?.vehicles?.find((v) => v.id === id));
        card.hidden = !content;
        card.replaceChildren(...(content ?? []));
        if (content) card.setAttribute('aria-label', card.querySelector('h3').textContent);
    }

    const head = (title, sub) => h('header', {}, h('div', {}, h('h3', {}, title), h('p', {}, sub)),
        h('button', { type: 'button', class: 'agri-map-close', 'aria-label': t().close, onclick: () => select(null) }, icon('close')));

    function placeCard(p) {
        if (!p) return null;
        const products = p.products.map((x) => h('li', { class: 'agri-map-product' },
            h('img', { src: base + x.image, alt: '', width: 48, height: 48, loading: 'lazy' }),
            h('div', {}, h('strong', {}, x.title), h('span', {}, `${num(x.qty)} ${lang === 'bn' ? BN_UNIT[x.unit] : units(x)} ${t().left}${x.organic ? `, ${t().organic.toLowerCase()}` : ''}`)),
            h('div', { class: 'agri-map-buy' }, h('b', {}, `৳${num(x.price)}`, h('small', {}, `/${lang === 'bn' ? BN_UNIT[x.unit] : x.unit}`)),
                // The page's own script listens for data-add.
                'shop' in root.dataset ? h('button', { type: 'button', 'data-add': x.id, 'aria-label': `${t().add}: ${x.title}` }, t().add) : null)));
        const cold = p.cold.map((c) => h('li', { class: `agri-map-store${c.ok === false ? ' is-alert' : ''}` },
            h('div', {}, c.link ? h('a', { href: base + c.link }, c.name) : h('strong', {}, c.name),
                h('span', {}, 'min' in c ? `${t().safe} ${num(c.min, 1)}–${num(c.max, 1)} °C` : t().capacity(num(c.capacity)))),
            'temp' in c ? h('b', {}, c.temp === null ? t().noTemp : `${num(c.temp, 1)} °C`) : null));
        const orders = (data.routes ?? []).filter((r) => r.from === p.id || r.to === p.id).map((r) => h('li', { class: 'agri-map-store' },
            h('div', {}, h('a', { href: base + r.link }, `${r.id}, ${r.buyer}`), h('span', {}, `${r.crop}, ${r.status}`)),
            h('b', {}, `${num(r.qty, 2)} t`)));
        return [
            head(lang === 'bn' ? p.bn : p.name, t().division(p.division) + (p.farmers ? `, ${t().farmerCount(num(p.farmers))}` : '')),
            h('ul', {}, ...cold, ...orders, ...products),
        ];
    }

    function vehicleCard(v) {
        if (!v) return null;
        const row = (a, b) => h('li', { class: 'agri-map-store' }, h('div', {}, h('span', {}, a)), h('b', {}, b));
        return [
            head(v.name, `${v.type}, ${v.status}`),
            h('ul', {}, row('Driver', v.driver), row('Speed', `${num(v.speed)} km/h`),
                v.temp !== null ? row('Cargo temperature', `${num(v.temp, 1)} °C`) : null, row(t().seen, v.seen.slice(0, 16)),
                h('li', { class: 'agri-map-store' }, h('a', { href: base + v.link }, 'Open vehicle'))),
        ];
    }

    function select(key, focus = false) {
        const before = state.selected;
        state.selected = key;
        drawCard();
        if (key && focus) {
            const label = labels.find((l) => l.key === key);
            goal.focus = [label.x, label.z];
            goal.zoom = fixed ? 1 : Math.max(goal.zoom, 1.5);
        } else if (!key && before) {
            goal.zoom = 1;
        }
        invalidate();
    }

    function zoom(by) {
        goal.zoom = fixed ? 1 : clamp(goal.zoom * by, 1, 3.2);
        invalidate();
    }

    /* ---------- Drawing loop: runs only while something moves ---------- */

    let frame = 0;
    let visible = true;
    let last = 0;
    let slow = 0;
    let running = false;

    function invalidate() {
        if (!frame && visible && !document.hidden && map) frame = requestAnimationFrame(draw);
    }

    function draw(ms) {
        frame = 0;
        const time = ms / 1000;
        const step = clamp(time - last, 0.001, 0.1);
        const gap = time - last;
        last = time;
        const mix = still ? 1 : 1 - Math.exp(-step * 7);
        let moving = false;
        for (const key of ['yaw', 'pitch', 'zoom']) {
            const diff = goal[key] - view[key];
            view[key] = Math.abs(diff) < 0.0008 ? goal[key] : view[key] + diff * mix;
            moving ||= view[key] !== goal[key];
        }
        if (goal.focus) {
            view.focus ??= [...goal.focus];
            view.focus = view.focus.map((v, i) => (Math.abs(goal.focus[i] - v) < 0.002 ? goal.focus[i] : v + (goal.focus[i] - v) * mix));
            moving ||= view.focus.some((v, i) => v !== goal.focus[i]);
        } else if (view.zoom <= 1.001) {
            view.focus = null;
        }

        map.render(time, view, state);
        if (!plain) placeLabels();

        const intro = !still && time - state.start < 2.2;
        const orders = map.kind === '3d' && !still && state.layers.has('orders') && data?.routes?.length > 0;
        root.classList.add('is-ready');
        if (moving || intro || orders) {
            // Several slow frames in a row: draw fewer pixels, keep the map.
            slow = gap > 0.05 && running ? slow + 1 : Math.max(0, slow - 1);
            if (slow > 8) {
                slow = 0;
                if (map.lowerQuality()) measure();
            }
            running = true;
            invalidate();
        } else running = false;
    }

    function placeLabels() {
        const w = stage.clientWidth;
        const hgt = stage.clientHeight;
        const left = space('--map-left', w) * 0.94;
        const taken = [];
        const shown = (l) => items.some((i) => i.key === l.key && state.layers.has(i.layer));
        const order = [...labels].sort((a, b) => (b.key === state.selected) - (a.key === state.selected));
        for (const l of order) {
            const [px, py] = map.project(l.x, l.y / Math.sqrt(view.zoom), l.z);
            const x = px - l.w / 2;
            const y = py - l.h - 6;
            const box = [x - 3, y - 1, x + l.w + 3, y + l.h + 1];
            const free = shown(l) && x > left && y > 0 && x + l.w < w && y + l.h < hgt
                && !taken.some((o) => box[0] < o[2] && box[2] > o[0] && box[1] < o[3] && box[3] > o[1]);
            if (free) taken.push(box);
            l.el.classList.toggle('is-off', !free);
            l.el.classList.toggle('is-on', l.key === state.selected);
            l.el.style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px)`;
        }
    }

    /* ---------- Mouse, touch and keyboard ---------- */

    let drag = null;
    const nearest = (event) => {
        const rect = stage.getBoundingClientRect();
        let best = null;
        let bestD = 30;
        for (const item of items) {
            if (!state.layers.has(item.layer)) continue;
            const [x, y] = map.project(item.x, 0.1, item.z);
            const d = Math.hypot(x - (event.clientX - rect.left), y - (event.clientY - rect.top));
            if (d < bestD) { bestD = d; best = item; }
        }
        return best;
    };
    if (!plain) {
        stage.addEventListener('pointerdown', (event) => {
            if (event.button) return;
            drag = { x: event.clientX, y: event.clientY, yaw: goal.yaw, pitch: goal.pitch, moved: 0 };
            stage.setPointerCapture(event.pointerId);
        });
        stage.addEventListener('pointermove', (event) => {
            if (!drag) {
                stage.style.cursor = nearest(event) ? 'pointer' : '';
                return;
            }
            const dx = event.clientX - drag.x;
            const dy = event.clientY - drag.y;
            drag.moved = Math.max(drag.moved, Math.hypot(dx, dy));
            goal.yaw = clamp(drag.yaw - dx * 0.006, -Math.PI, Math.PI);
            goal.pitch = clamp(drag.pitch - (event.pointerType === 'mouse' ? dy * 0.004 : 0), -0.55, 0.45);
            invalidate();
        });
        stage.addEventListener('pointerup', (event) => {
            if (drag && drag.moved < 6) select(nearest(event)?.key ?? null);
            drag = null;
        });
        stage.addEventListener('pointercancel', () => { drag = null; });
        stage.addEventListener('dblclick', () => zoom(1.5));
        // Ctrl + wheel zooms. The plain wheel still scrolls the page.
        stage.addEventListener('wheel', (event) => {
            if (!event.ctrlKey || fixed) return;
            event.preventDefault();
            zoom(event.deltaY < 0 ? 1.2 : 1 / 1.2);
        }, { passive: false });
        stage.addEventListener('keydown', (event) => {
            const act = {
                ArrowLeft: () => { goal.yaw = clamp(goal.yaw + 0.15, -1.5, 1.5); }, ArrowRight: () => { goal.yaw = clamp(goal.yaw - 0.15, -1.5, 1.5); },
                ArrowUp: () => { goal.pitch = clamp(goal.pitch - 0.1, -0.55, 0.45); }, ArrowDown: () => { goal.pitch = clamp(goal.pitch + 0.1, -0.55, 0.45); },
                '+': () => zoom(1.35), '=': () => zoom(1.35), '-': () => zoom(1 / 1.35),
            }[event.key];
            if (act) { event.preventDefault(); act(); invalidate(); }
        });
        root.addEventListener('keydown', (event) => { if (event.key === 'Escape' && state.selected) select(null); });
    }

    /* ---------- Start ---------- */

    new ResizeObserver(() => map && measure()).observe(stage);
    new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; invalidate(); }).observe(root);
    document.addEventListener('visibilitychange', invalidate);
    new MutationObserver(() => map && setDark()).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    new MutationObserver(() => {
        const next = document.documentElement.lang === 'bn' ? 'bn' : 'en';
        if (next !== lang) { lang = next; if (!plain) drawUi(); invalidate(); }
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });

    start('3d');
    document.fonts?.ready.then(() => { labels.forEach((l) => { l.w = l.el.offsetWidth; l.h = l.el.offsetHeight; }); invalidate(); });
}

const init = () => document.querySelectorAll('[data-agri-map]').forEach(mount);
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
