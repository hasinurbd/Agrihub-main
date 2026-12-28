/*
| The same map seen from straight above, on a plain 2D canvas.
| Used only when the browser cannot create a WebGL picture at all.
*/
import { bounds, paintLand, paintShadow, rings } from './terrain.js';

const COLOURS = { products: '#f2b90c', farmers: '#c2572b', cold: '#1f7fb4', vehicles: '#f08a1d' };

export function createFlat(canvas) {
    const ctx = canvas.getContext('2d');
    const land = paintLand(1200);
    const shade = paintShadow();
    let items = [];
    let orders = [];
    let width = 1;
    let height = 1;
    let base = { k: 1, x: 0, y: 0 };
    let now = base;
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    const project = (x, y, z) => [now.x + x * now.k, now.y + z * now.k];

    return {
        kind: 'flat',
        project,
        setItems(nextItems, nextOrders) { items = nextItems; orders = nextOrders; },
        setDark() {},
        lowerQuality: () => false,
        dispose() {},
        resize(w, h, inset) {
            width = w;
            height = h;
            canvas.width = Math.round(w * ratio);
            canvas.height = Math.round(h * ratio);
            const freeW = Math.max(80, w - inset.left - inset.right);
            const freeH = Math.max(80, h - inset.top - inset.bottom);
            const k = Math.min(freeW / bounds.w, freeH / bounds.h);
            base = {
                k,
                x: inset.left + freeW / 2 - ((bounds.x0 + bounds.x1) / 2) * k,
                y: inset.top + freeH / 2 - ((bounds.z0 + bounds.z1) / 2) * k,
            };
        },
        render(time, view, state) {
            const [fx, fz] = view.focus ?? [(bounds.x0 + bounds.x1) / 2, (bounds.z0 + bounds.z1) / 2];
            const k = base.k * view.zoom;
            now = { k, x: base.x + fx * (base.k - k), y: base.y + fz * (base.k - k) };
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            ctx.clearRect(0, 0, width, height);
            const at = (w, h, dx = 0, dy = 0) => [now.x + ((bounds.x0 + bounds.x1) / 2 - w / 2) * k + dx, now.y + ((bounds.z0 + bounds.z1) / 2 - h / 2) * k + dy, w * k, h * k];
            ctx.globalAlpha = 0.35;
            ctx.drawImage(shade.canvas, ...at(shade.w, shade.h, 6, 10));
            ctx.globalAlpha = 1;
            ctx.save();
            ctx.beginPath();
            rings.forEach((ring) => {
                ring.forEach(([x, z], i) => ctx[i ? 'lineTo' : 'moveTo'](...project(x, 0, z)));
                ctx.closePath();
            });
            ctx.clip();
            ctx.drawImage(land.canvas, ...at(bounds.w, bounds.h));
            ctx.restore();
            if (state.layers.has('orders')) {
                ctx.strokeStyle = '#f08a1d';
                ctx.lineWidth = 2.5;
                for (const o of orders) {
                    const a = project(o.from[0], 0, o.from[1]);
                    const b = project(o.to[0], 0, o.to[1]);
                    ctx.beginPath();
                    ctx.moveTo(...a);
                    ctx.quadraticCurveTo((a[0] + b[0]) / 2, (a[1] + b[1]) / 2 - 40, ...b);
                    ctx.stroke();
                }
            }
            for (const item of items) {
                if (!state.layers.has(item.layer)) continue;
                const [x, y] = project(item.x, 0, item.z);
                ctx.beginPath();
                ctx.arc(x, y, item.key === state.selected ? 9 : 6, 0, Math.PI * 2);
                ctx.fillStyle = item.alert ? '#d43a2a' : COLOURS[item.layer];
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = '#fff';
                ctx.stroke();
            }
        },
    };
}
