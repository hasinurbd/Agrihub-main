/*
| The land surface: a painted texture of fields and rivers, shared by the
| 3D map and by the flat map used on computers without WebGL.
*/
import geo from './bangladesh.json';

export const SCALE = 1.7;                       // world units per degree
const MID_LON = 90.35;
const MID_LAT = 23.75;
const LON_SCALE = Math.cos((MID_LAT * Math.PI) / 180);

export const toWorld = (lon, lat) => [(lon - MID_LON) * LON_SCALE * SCALE, (MID_LAT - lat) * SCALE];

export const rings = geo.rings.map((ring) => ring.map(([lon, lat]) => toWorld(lon, lat)));
const rivers = geo.rivers.map((line) => line.map(([lon, lat]) => toWorld(lon, lat)));

const flat = rings.flat();
export const bounds = {
    x0: Math.min(...flat.map((p) => p[0])),
    x1: Math.max(...flat.map((p) => p[0])),
    z0: Math.min(...flat.map((p) => p[1])),
    z1: Math.max(...flat.map((p) => p[1])),
};
bounds.w = bounds.x1 - bounds.x0;
bounds.h = bounds.z1 - bounds.z0;

// The same "random" numbers on every visit, so the map never changes shape.
export function random(seed) {
    return () => {
        seed = (seed + 0x6d2b79f5) | 0;
        let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

export function onLand(x, z) {
    let inside = false;
    for (const ring of rings) {
        for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            const [ax, az] = ring[i];
            const [bx, bz] = ring[j];
            if (az > z !== bz > z && x < ((bx - ax) * (z - az)) / (bz - az) + ax) inside = !inside;
        }
    }
    return inside;
}

export function nearRiver(x, z, distance) {
    return rivers.some((line) => line.some(([ax, az], i) => {
        if (!i) return false;
        const [bx, bz] = line[i - 1];
        const t = Math.max(0, Math.min(1, ((x - ax) * (bx - ax) + (z - az) * (bz - az)) / ((bx - ax) ** 2 + (bz - az) ** 2)));
        return Math.hypot(x - ax - t * (bx - ax), z - az - t * (bz - az)) < distance;
    }));
}

const FIELDS = ['#7fae4e', '#8dba58', '#6f9f45', '#9cc163', '#5f9140', '#86b14a', '#a9c96b', '#779f3f', '#e3c44a', '#d6b544', '#93b957'];
const FOREST = ['#3f7340', '#376a3b', '#467c45', '#2f6036'];
const HILLS = ['#5b8c48', '#527f42', '#669653', '#4a773d'];

// What grows here: the Sundarbans in the south-west, hills in the east.
export function coverAt(x, z) {
    const lon = x / (LON_SCALE * SCALE) + MID_LON;
    const lat = MID_LAT - z / SCALE;
    if (lat < 22.42 && lon > 89 && lon < 89.95) return 'forest';
    if (lon > 91.95 && lat < 23.75) return 'hills';
    if (lat > 24.25 && lon > 91.7 && lon < 92.3 && lat < 24.75) return 'hills';
    return 'fields';
}

function tracePath(ctx, line, px, close) {
    ctx.beginPath();
    line.forEach(([x, z], i) => ctx[i ? 'lineTo' : 'moveTo']((x - bounds.x0) * px, (z - bounds.z0) * px));
    if (close) ctx.closePath();
}

function smoothPath(ctx, line, px) {
    const p = line.map(([x, z]) => [(x - bounds.x0) * px, (z - bounds.z0) * px]);
    ctx.beginPath();
    ctx.moveTo(p[0][0], p[0][1]);
    for (let i = 1; i < p.length - 1; i++) {
        ctx.quadraticCurveTo(p[i][0], p[i][1], (p[i][0] + p[i + 1][0]) / 2, (p[i][1] + p[i + 1][1]) / 2);
    }
    ctx.lineTo(p[p.length - 1][0], p[p.length - 1][1]);
}

export function paintLand(height = 1500) {
    const px = height / bounds.h;
    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil(bounds.w * px);
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    const rand = random(7);

    ctx.fillStyle = '#7fae4e';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    // A patchwork of small plots. Corners are shared, so plots meet exactly.
    const step = height / 62;
    const cols = Math.ceil(canvas.width / step) + 2;
    const rows = Math.ceil(height / step) + 2;
    const corners = [];
    for (let r = 0; r <= rows; r++) {
        for (let c = 0; c <= cols; c++) {
            corners.push([(c - 1 + (rand() - 0.5) * 0.62 + (r % 2) * 0.3) * step, (r - 1 + (rand() - 0.5) * 0.62) * step]);
        }
    }
    const corner = (r, c) => corners[r * (cols + 1) + c];
    ctx.lineWidth = Math.max(1, height / 1100);
    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            const q = [corner(r, c), corner(r, c + 1), corner(r + 1, c + 1), corner(r + 1, c)];
            const cover = coverAt(q[0][0] / px + bounds.x0, q[0][1] / px + bounds.z0);
            const set = cover === 'forest' ? FOREST : cover === 'hills' ? HILLS : FIELDS;
            ctx.fillStyle = set[Math.floor(rand() * set.length)];
            ctx.beginPath();
            q.forEach(([x, y], i) => ctx[i ? 'lineTo' : 'moveTo'](x, y));
            ctx.closePath();
            ctx.fill();
            if (cover !== 'forest') {
                ctx.strokeStyle = 'rgba(52, 92, 40, 0.34)';
                ctx.stroke();
            }
            // Planted rows on some of the plots.
            if (cover === 'fields' && rand() < 0.3) {
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.16)';
                for (let k = 1; k < 5; k++) {
                    const t = k / 5;
                    ctx.beginPath();
                    ctx.moveTo(q[0][0] + (q[1][0] - q[0][0]) * t, q[0][1] + (q[1][1] - q[0][1]) * t);
                    ctx.lineTo(q[3][0] + (q[2][0] - q[3][0]) * t, q[3][1] + (q[2][1] - q[3][1]) * t);
                    ctx.stroke();
                }
            }
        }
    }

    // Sandbanks first, then the water on top.
    ctx.lineCap = ctx.lineJoin = 'round';
    const widths = [0.13, 0.12, 0.075];
    rivers.forEach((line, i) => {
        smoothPath(ctx, line, px);
        ctx.strokeStyle = '#e6d9a8';
        ctx.lineWidth = (widths[i] + 0.045) * px;
        ctx.stroke();
    });
    rivers.forEach((line, i) => {
        smoothPath(ctx, line, px);
        ctx.strokeStyle = '#5fa9c0';
        ctx.lineWidth = widths[i] * px;
        ctx.stroke();
    });

    // A pale shoreline that follows every coast and border.
    ctx.strokeStyle = 'rgba(240, 236, 200, 0.85)';
    ctx.lineWidth = 0.035 * px;
    rings.forEach((ring) => { tracePath(ctx, ring, px, true); ctx.stroke(); });

    return { canvas, px };
}

// Soft shadow in the shape of the country.
export function paintShadow() {
    const px = 60;
    const pad = 1;
    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil((bounds.w + pad * 2) * px);
    canvas.height = Math.ceil((bounds.h + pad * 2) * px);
    const ctx = canvas.getContext('2d');
    // Drawn off the canvas: only its blurred shadow lands on it.
    ctx.shadowColor = '#000';
    ctx.shadowBlur = 26;
    ctx.shadowOffsetX = canvas.width * 2;
    ctx.translate(pad * px - canvas.width * 2, pad * px);
    rings.forEach((ring) => { tracePath(ctx, ring, px, true); ctx.fill(); });
    return { canvas, w: bounds.w + pad * 2, h: bounds.h + pad * 2 };
}
