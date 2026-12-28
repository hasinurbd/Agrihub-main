/*
| The 3D view, drawn with three.js. Everything is low-poly with baked
| colours and no real-time shadows, so it also runs on slow graphics.
*/
import {
    AmbientLight, BoxGeometry, CanvasTexture, Color, ConeGeometry, CylinderGeometry, DirectionalLight, DoubleSide,
    ExtrudeGeometry, Group, HemisphereLight, IcosahedronGeometry, InstancedMesh, Mesh, MeshBasicMaterial,
    MeshLambertMaterial, Object3D, PerspectiveCamera, PlaneGeometry, QuadraticBezierCurve3, Scene, Shape,
    SRGBColorSpace, TubeGeometry, Vector2, Vector3, WebGLRenderer,
} from 'three';
import { bounds, coverAt, nearRiver, onLand, paintLand, paintShadow, random, rings } from './terrain.js';

const FOV = 26;
const DEPTH = 0.32;
const PITCH = 0.66;          // resting tilt, in radians from straight down
const YAW = 0.1;

export function createWorld(canvas, { still }) {
    const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true });
    renderer.outputColorSpace = SRGBColorSpace;
    const scene = new Scene();
    const camera = new PerspectiveCamera(FOV, 1, 1, 120);

    const ambient = new AmbientLight('#ffffff', 0.9);
    const sky = new HemisphereLight('#eaf6ff', '#6b8a4a', 0.9);
    const sun = new DirectionalLight('#fff0cf', 2.1);
    sun.position.set(-6, 9, -4);
    scene.add(ambient, sky, sun);

    /* Land */
    const land = paintLand(Math.min(1600, renderer.capabilities.maxTextureSize));
    const texture = new CanvasTexture(land.canvas);
    texture.colorSpace = SRGBColorSpace;
    texture.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    const top = new MeshLambertMaterial({ map: texture });
    const side = new MeshLambertMaterial({ color: '#8a6b45' });
    for (const ring of rings) {
        const shape = new Shape(ring.map(([x, z]) => new Vector2(x, -z)));
        const geometry = new ExtrudeGeometry(shape, { depth: DEPTH, bevelEnabled: false });
        const position = geometry.attributes.position;
        const uv = geometry.attributes.uv;
        for (let i = 0; i < position.count; i++) {
            uv.setXY(i, (position.getX(i) - bounds.x0) / bounds.w, 1 - (-position.getY(i) - bounds.z0) / bounds.h);
        }
        geometry.rotateX(-Math.PI / 2).translate(0, -DEPTH, 0);
        scene.add(new Mesh(geometry, [top, side]));
    }

    const shade = paintShadow();
    const shadowMaterial = new MeshBasicMaterial({
        map: new CanvasTexture(shade.canvas), color: '#0b3a4a', transparent: true, opacity: 0.34, depthWrite: false,
    });
    const shadow = new Mesh(new PlaneGeometry(shade.w, shade.h).rotateX(-Math.PI / 2), shadowMaterial);
    shadow.position.set((bounds.x0 + bounds.x1) / 2 + 0.22, -DEPTH - 0.14, (bounds.z0 + bounds.z1) / 2 + 0.3);
    scene.add(shadow);

    /* Trees, denser in the Sundarbans, and the eastern hills */
    const rand = random(21);
    const trees = [];
    const hills = [];
    for (let i = 0; i < 9000 && (trees.length < 760 || hills.length < 130); i++) {
        const x = bounds.x0 + rand() * bounds.w;
        const z = bounds.z0 + rand() * bounds.h;
        const cover = coverAt(x, z);
        const keep = cover === 'forest' ? 1 : cover === 'hills' ? 0.5 : 0.09;
        if (rand() > keep || !onLand(x, z) || nearRiver(x, z, 0.12)) continue;
        if (cover === 'hills' && rand() < 0.5 && hills.length < 130) hills.push([x, z, 0.7 + rand() * 0.8]);
        else if (trees.length < 760) trees.push([x, z, 0.65 + rand() * 0.7]);
    }
    const dummy = new Object3D();
    const scatter = (geometry, colours, list, squash = 1) => {
        const mesh = new InstancedMesh(geometry, new MeshLambertMaterial({ color: '#ffffff', flatShading: true }), list.length);
        list.forEach(([x, z, s], i) => {
            dummy.position.set(x, 0, z);
            dummy.rotation.set(0, i * 1.7, 0);
            dummy.scale.set(s, s * squash, s);
            dummy.updateMatrix();
            mesh.setMatrixAt(i, dummy.matrix);
            mesh.setColorAt(i, new Color(colours[i % colours.length]));
        });
        mesh.frustumCulled = false;
        scene.add(mesh);
    };
    scatter(new IcosahedronGeometry(0.045, 0).translate(0, 0.05, 0), ['#2f6b38', '#3b7a3f', '#4a8a45', '#285d33'], trees, 1.25);
    scatter(new ConeGeometry(0.15, 0.17, 6).translate(0, 0.075, 0), ['#4d7f41', '#5b8f4a', '#437339'], hills);

    /* Small models for the records on the map */
    const box = new BoxGeometry(1, 1, 1);
    const materials = {};
    const paint = (color) => (materials[color] ??= new MeshLambertMaterial({ color, flatShading: true }));
    const block = (parent, color, w, h, d, x, y, z) => {
        const mesh = new Mesh(box, paint(color));
        mesh.scale.set(w, h, d);
        mesh.position.set(x, y, z);
        parent.add(mesh);
        return mesh;
    };
    const roof = new CylinderGeometry(0.001, 0.72, 1, 4).rotateY(Math.PI / 4);
    const wheel = new CylinderGeometry(0.032, 0.032, 0.2, 10).rotateX(Math.PI / 2);
    const discGeometry = new CylinderGeometry(1, 1, 0.012, 28);

    const models = {
        // A stack of crates: one for each product on sale there.
        products(item) {
            const g = new Group();
            const n = Math.min(6, item.count);
            for (let i = 0; i < n; i++) {
                const crate = new Group();
                block(crate, '#c98a2b', 0.21, 0.085, 0.17, 0, 0.0425, 0);
                block(crate, ['#f2b90c', '#e4572e', '#7bb02c'][i % 3], 0.17, 0.03, 0.13, 0, 0.093, 0);
                crate.position.set(0, i * 0.108, 0);
                crate.rotation.y = 0.3 + (i % 2) * 0.22;
                g.add(crate);
            }
            return g;
        },
        farmers() {
            const g = new Group();
            block(g, '#f3e3c0', 0.17, 0.11, 0.14, 0, 0.055, 0);
            block(g, '#7a4a25', 0.04, 0.07, 0.01, 0, 0.035, 0.072);
            const thatch = new Mesh(roof, paint('#c2572b'));
            thatch.scale.set(0.21, 0.11, 0.18);
            thatch.position.y = 0.165;
            g.add(thatch);
            return g;
        },
        cold(item) {
            const g = new Group();
            block(g, '#f7fbfc', 0.34, 0.16, 0.22, 0, 0.08, 0);
            block(g, item.alert ? '#d43a2a' : '#1f7fb4', 0.37, 0.035, 0.25, 0, 0.177, 0);
            block(g, '#9db7c1', 0.09, 0.1, 0.01, -0.07, 0.05, 0.112);
            block(g, '#9db7c1', 0.09, 0.1, 0.01, 0.07, 0.05, 0.112);
            block(g, '#cfdde2', 0.08, 0.05, 0.08, 0.09, 0.215, -0.03);
            return g;
        },
        vehicles(item) {
            const g = new Group();
            const cab = item.status === 'In Transit' ? '#ff7a00' : item.status === 'Maintenance' ? '#8b9a9f' : '#0c7a4d';
            block(g, '#ffffff', 0.23, 0.15, 0.15, -0.05, 0.13, 0);
            block(g, cab, 0.1, 0.12, 0.15, 0.125, 0.115, 0);
            block(g, '#16323a', 0.012, 0.05, 0.12, 0.177, 0.135, 0);
            for (const x of [-0.1, 0.11]) {
                const w = new Mesh(wheel, paint('#20303a'));
                w.position.set(x, 0.04, 0);
                g.add(w);
            }
            g.rotation.y = 0.5;
            g.scale.setScalar(1.15);
            return g;
        },
    };

    const objects = [];
    const routes = [];

    function clear() {
        objects.splice(0).forEach((o) => scene.remove(o.group));
        routes.splice(0).forEach((r) => { scene.remove(r.line, r.dot); r.line.geometry.dispose(); r.line.material.dispose(); });
    }

    function setItems(items, orders) {
        clear();
        for (const item of items) {
            const group = models[item.layer](item);
            group.position.set(item.x, 0.004, item.z);
            const disc = new Mesh(discGeometry, new MeshBasicMaterial({ color: '#ffffff', transparent: true, opacity: 0 }));
            disc.scale.set(0.24, 1, 0.24);
            group.add(disc);
            scene.add(group);
            objects.push({ item, group, disc, size: group.scale.x, grow: still ? 1 : 0, delay: objects.length * 0.025 });
        }
        for (const order of orders) {
            const [ax, az] = order.from;
            const [bx, bz] = order.to;
            const lift = 0.35 + Math.hypot(bx - ax, bz - az) * 0.3;
            const curve = new QuadraticBezierCurve3(new Vector3(ax, 0.05, az), new Vector3((ax + bx) / 2, lift * 2, (az + bz) / 2), new Vector3(bx, 0.05, bz));
            const line = new Mesh(new TubeGeometry(curve, 48, 0.042, 8), new MeshBasicMaterial({ color: '#ff7a00' }));
            const dot = new Mesh(new IcosahedronGeometry(0.1, 1), paint('#ffffff'));
            scene.add(line, dot);
            routes.push({ order, curve, line, dot, offset: routes.length * 0.37 });
        }
    }

    /* Camera: fits the whole country into the free part of the frame */
    let width = 1;
    let height = 1;
    let ratio = Math.min(window.devicePixelRatio || 1, 2);
    let distance = 20;
    const target = new Vector3((bounds.x0 + bounds.x1) / 2, 0, (bounds.z0 + bounds.z1) / 2);
    const centre = target.clone();
    const v = new Vector3();

    function placeCamera(view) {
        const pitch = PITCH + view.pitch;
        const yaw = YAW + view.yaw;
        const d = distance / view.zoom;
        const focus = view.focus && view.zoom > 1.01 ? view.focus : null;
        const mix = focus ? Math.min(1, (view.zoom - 1) / 0.6) : 0;
        target.set(focus ? centre.x + (focus[0] - centre.x) * mix : centre.x, 0, focus ? centre.z + (focus[1] - centre.z) * mix : centre.z);
        camera.position.set(
            target.x + d * Math.sin(pitch) * Math.sin(yaw),
            d * Math.cos(pitch),
            target.z + d * Math.sin(pitch) * Math.cos(yaw),
        );
        camera.lookAt(target);
        camera.updateMatrixWorld();
    }

    const edge = rings.flat().filter((_, i) => i % 5 === 0);
    function resize(w, h, inset) {
        width = Math.max(1, w);
        height = Math.max(1, h);
        renderer.setPixelRatio(ratio);
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.clearViewOffset();
        camera.updateProjectionMatrix();

        frameInset = inset;
        fitted = '';
    }

    // Measures the outline at the current angle and sets the distance to fit, so
    // the country stays inside its part of the frame however it is turned.
    let frameInset = { left: 0, right: 0, top: 0, bottom: 0 };
    let fitted = '';
    function fit(yaw, pitch) {
        const key = `${yaw.toFixed(3)} ${pitch.toFixed(3)}`;
        if (key === fitted) return;
        fitted = key;
        const inset = frameInset;
        camera.clearViewOffset();
        camera.updateProjectionMatrix();
        const freeW = Math.max(80, width - inset.left - inset.right);
        const freeH = Math.max(80, height - inset.top - inset.bottom);
        distance = 20;
        let box = null;
        for (let pass = 0; pass < 5; pass++) {
            placeCamera({ yaw, pitch, zoom: 1, focus: null });
            box = { l: Infinity, r: -Infinity, t: Infinity, b: -Infinity };
            for (const [x, z] of edge) {
                v.set(x, 0, z).project(camera);
                box.l = Math.min(box.l, v.x); box.r = Math.max(box.r, v.x);
                box.t = Math.min(box.t, -v.y); box.b = Math.max(box.b, -v.y);
            }
            distance *= Math.max(((box.r - box.l) * width) / 2 / freeW, ((box.b - box.t) * height) / 2 / freeH);
        }
        const cx = ((box.l + box.r) / 2 + 1) * width / 2;
        const cy = ((box.t + box.b) / 2 + 1) * height / 2;
        camera.setViewOffset(width, height, cx - (inset.left + freeW / 2), cy - (inset.top + freeH / 2), width, height);
    }

    const ease = (t) => 1 - (1 - Math.min(1, Math.max(0, t))) ** 3;

    function render(time, view, state) {
        fit(view.yaw, view.pitch);
        placeCamera(view);
        for (const o of objects) {
            const on = state.layers.has(o.item.layer);
            if (!still) o.grow = ease((time - state.start - 0.25 - o.delay) / 0.6);
            const chosen = state.selected !== null && o.item.key === state.selected;
            const scale = o.size * (on ? Math.max(0.001, o.grow) : 0.001) * (chosen ? 1.3 : 1) / Math.sqrt(view.zoom);
            o.group.visible = on;
            o.group.scale.setScalar(scale);
            o.disc.material.opacity = chosen ? 0.75 : 0;
        }
        for (const r of routes) {
            const on = state.layers.has('orders');
            r.line.visible = r.dot.visible = on;
            const t = still ? 0.6 : (time * 0.12 + r.offset) % 1;
            r.curve.getPoint(t, r.dot.position);
            const chosen = state.selected === `order-${r.order.id}`;
            r.line.material.color.set(chosen ? '#ffffff' : '#ff7a00');
        }
        renderer.render(scene, camera);
    }

    return {
        kind: '3d',
        setItems, resize, render,
        project(x, y, z) {
            v.set(x, y, z).project(camera);
            return [((v.x + 1) / 2) * width, ((1 - v.y) / 2) * height];
        },
        setDark(dark) {
            ambient.intensity = dark ? 0.45 : 0.9;
            sky.intensity = dark ? 0.5 : 0.9;
            sun.intensity = dark ? 1.5 : 2.1;
            sun.color.set(dark ? '#cfe2ff' : '#fff0cf');
            shadowMaterial.color.set(dark ? '#000000' : '#0b3a4a');
            shadowMaterial.opacity = dark ? 0.5 : 0.34;
        },
        // Draw fewer pixels when the computer is slow. Returns false at the limit.
        lowerQuality() {
            if (ratio <= 0.75) return false;
            ratio = ratio > 1 ? 1 : 0.75;
            return true;
        },
        dispose() {
            clear();
            renderer.dispose();
        },
    };
}
