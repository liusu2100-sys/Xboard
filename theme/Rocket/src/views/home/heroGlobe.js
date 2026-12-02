// 首页第一屏的地球：画布上的陆地点阵、节点和连线，以及四周轮换的国家卡片。
// 由 Netboard 首页的 public/assets/home-globe.js 改写：mountHeroVisual 返回 destroy，
// 离开首页时停掉动画循环、定时器和事件监听（原脚本按整页刷新设计，不做清理）。
import LAND from './globeLand.js'

var COORDS = {
    hk: [22.3, 114.2], tw: [25.0, 121.5], mo: [22.2, 113.5], cn: [31.2, 121.5], sg: [1.35, 103.8],
    jp: [35.7, 139.7], kr: [37.6, 127.0], us: [37.4, -122.0], ca: [43.7, -79.4], mx: [19.4, -99.1],
    gb: [51.5, -0.1], uk: [51.5, -0.1], de: [50.1, 8.7], fr: [48.9, 2.35], nl: [52.4, 4.9],
    be: [50.85, 4.35], lu: [49.6, 6.1], ch: [47.4, 8.5], at: [48.2, 16.4], it: [41.9, 12.5],
    es: [40.4, -3.7], pt: [38.7, -9.1], ie: [53.3, -6.3], is: [64.1, -21.9], no: [59.9, 10.75],
    se: [59.3, 18.1], fi: [60.2, 24.9], dk: [55.7, 12.6], pl: [52.2, 21.0], cz: [50.1, 14.4],
    hu: [47.5, 19.0], ro: [44.4, 26.1], bg: [42.7, 23.3], rs: [44.8, 20.5], gr: [37.98, 23.7],
    ee: [59.4, 24.75], lv: [56.95, 24.1], lt: [54.7, 25.3], ua: [50.45, 30.5], ru: [55.8, 37.6],
    tr: [41.0, 29.0], il: [32.1, 34.8], ae: [25.2, 55.3], sa: [24.7, 46.7], eg: [30.0, 31.2],
    in: [19.1, 72.9], pk: [24.9, 67.0], bd: [23.8, 90.4], np: [27.7, 85.3], lk: [6.9, 79.85],
    th: [13.75, 100.5], vn: [10.8, 106.7], my: [3.1, 101.7], ph: [14.6, 121.0], id: [-6.2, 106.8],
    kh: [11.55, 104.9], la: [17.97, 102.6], mm: [16.8, 96.15], mn: [47.9, 106.9], kz: [43.2, 76.9],
    au: [-33.9, 151.2], nz: [-36.8, 174.8], br: [-23.5, -46.6], ar: [-34.6, -58.4], cl: [-33.45, -70.65],
    co: [4.7, -74.1], pe: [-12.0, -77.0], za: [-26.2, 28.0], ng: [6.5, 3.4], ke: [-1.3, 36.8]
};

var RAD = Math.PI / 180;
var SPIN = 0.00012; // radians per millisecond, about 7° per second

function init(root, cleanups) {
    var canvas = root.querySelector('.hv-canvas');
    var land = LAND;
    if (!canvas || !land || !canvas.getContext) {
        return;
    }
    var ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var nodes = [];
    try {
        JSON.parse(canvas.getAttribute('data-nodes') || '[]').forEach(function (code) {
            var c = COORDS[String(code).toLowerCase()];
            if (c && nodes.length < 14) {
                nodes.push(toVec(c[0], c[1]));
            }
        });
    } catch (e) {
        nodes = [];
    }
    if (nodes.length < 2) {
        ['hk', 'jp', 'sg', 'us', 'de', 'gb'].forEach(function (code) {
            nodes.push(toVec(COORDS[code][0], COORDS[code][1]));
        });
    }

    var dots = [];
    for (var i = 0; i < land.length; i += 2) {
        dots.push(toVec(land[i] / 10, land[i + 1] / 10));
    }

    // Hub-and-ring links: the first node talks to everyone, neighbours talk to each other.
    var links = [];
    for (var n = 1; n < nodes.length; n++) {
        links.push(makeLink(nodes[0], nodes[n], n));
        if (n + 1 < nodes.length && n % 2 === 1) {
            links.push(makeLink(nodes[n], nodes[n + 1], n + 0.5));
        }
    }

    var size = 0;
    var dpr = 1;
    var rotation = -((nodes[0] && nodes[0].lon) || 110) * RAD + 0.35;
    var tilt = 0.32;
    var velocity = reduceMotion ? 0 : SPIN;
    var dragging = null;
    var visible = true;
    var running = false;
    var rafId = 0;
    var last = 0;
    var clock = 0;
    var focus = null;     // { vec, start, link } of the highlighted country
    var target = null;    // { rotation, tilt } the globe is easing towards
    var holdUntil = 0;    // pause the idle spin while a country is in focus

    // Turns the globe to a country, rings it and fires a beam from the hub.
    function focusOn(code) {
        var c = COORDS[String(code).toLowerCase()];
        if (!c) {
            return false;
        }
        var vec = toVec(c[0], c[1]);
        var wanted = -c[1] * RAD;
        var diff = ((wanted - rotation) % (Math.PI * 2) + Math.PI * 3) % (Math.PI * 2) - Math.PI;
        target = { rotation: rotation + diff, tilt: Math.max(-0.45, Math.min(0.75, 0.12 + c[0] * RAD * 0.6)) };
        var hub = nodes[0];
        var sameAsHub = hub && Math.abs(hub[0] - vec[0]) + Math.abs(hub[1] - vec[1]) + Math.abs(hub[2] - vec[2]) < 1e-6;
        focus = { vec: vec, start: clock, link: hub && !sameAsHub ? makeLink(hub, vec, 0) : null };
        holdUntil = clock + 2900;
        if (!running) {
            rotation = target.rotation;
            tilt = target.tilt;
            target = null;
            draw();
        }
        return true;
    }
    root.nbGlobe = { focus: focusOn };

    function resize() {
        var rect = canvas.getBoundingClientRect();
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        size = Math.max(1, Math.round(rect.width));
        canvas.width = Math.round(size * dpr);
        canvas.height = Math.round(size * dpr);
        draw();
    }

    function project(v, alt) {
        // Orthographic projection after rotating around the Y axis (spin) and X axis (tilt).
        var cr = Math.cos(rotation), sr = Math.sin(rotation);
        var x = v[0] * cr + v[2] * sr;
        var z = -v[0] * sr + v[2] * cr;
        var ct = Math.cos(tilt), st = Math.sin(tilt);
        var y = v[1] * ct - z * st;
        var z2 = v[1] * st + z * ct;
        var k = alt || 1;
        return [x * k, y * k, z2 * k];
    }

    function draw() {
        if (!size) {
            return;
        }
        var w = size;
        var cx = w / 2, cy = w / 2;
        var R = w * 0.36;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, w, w);

        var halo = ctx.createRadialGradient(cx, cy, R * 0.85, cx, cy, R * 1.45);
        halo.addColorStop(0, 'rgba(99,102,241,0.35)');
        halo.addColorStop(1, 'rgba(99,102,241,0)');
        ctx.fillStyle = halo;
        ctx.fillRect(0, 0, w, w);

        var sphere = ctx.createRadialGradient(cx - R * 0.35, cy - R * 0.4, R * 0.1, cx, cy, R);
        sphere.addColorStop(0, '#2c3aa8');
        sphere.addColorStop(0.55, '#141c5c');
        sphere.addColorStop(1, '#070a24');
        ctx.beginPath();
        ctx.arc(cx, cy, R, 0, Math.PI * 2);
        ctx.fillStyle = sphere;
        ctx.fill();

        var dotSize = Math.max(1.1, w / 330);
        for (var i = 0; i < dots.length; i++) {
            var p = project(dots[i]);
            if (p[2] > 0) {
                ctx.globalAlpha = 0.35 + 0.65 * p[2];
                ctx.fillStyle = '#b4c0ff';
                ctx.fillRect(cx + p[0] * R - dotSize / 2, cy - p[1] * R - dotSize / 2, dotSize, dotSize);
            } else if (p[2] > -0.6) {
                ctx.globalAlpha = 0.07;
                ctx.fillStyle = '#8b9cff';
                ctx.fillRect(cx + p[0] * R - dotSize / 2, cy - p[1] * R - dotSize / 2, dotSize * 0.8, dotSize * 0.8);
            }
        }
        ctx.globalAlpha = 1;

        var shade = ctx.createRadialGradient(cx - R * 0.4, cy - R * 0.45, R * 0.05, cx, cy, R * 1.02);
        shade.addColorStop(0, 'rgba(255,255,255,0.14)');
        shade.addColorStop(0.5, 'rgba(255,255,255,0)');
        shade.addColorStop(1, 'rgba(0,0,0,0.45)');
        ctx.beginPath();
        ctx.arc(cx, cy, R, 0, Math.PI * 2);
        ctx.fillStyle = shade;
        ctx.fill();
        ctx.lineWidth = 1.2;
        ctx.strokeStyle = 'rgba(165,180,252,0.45)';
        ctx.stroke();

        links.forEach(function (link) {
            drawLink(link, cx, cy, R);
        });

        nodes.forEach(function (v, index) {
            var p = project(v);
            if (p[2] <= 0.05) {
                return;
            }
            var x = cx + p[0] * R, y = cy - p[1] * R;
            var phase = ((clock / 2600) + index * 0.17) % 1;
            ctx.beginPath();
            ctx.arc(x, y, 3 + phase * 14, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(196,181,253,' + (0.75 * (1 - phase) * p[2]).toFixed(3) + ')';
            ctx.lineWidth = 1.4;
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(x, y, 3.2, 0, Math.PI * 2);
            ctx.fillStyle = '#ffffff';
            ctx.shadowColor = '#a78bfa';
            ctx.shadowBlur = 12;
            ctx.fill();
            ctx.shadowBlur = 0;
        });

        if (focus) {
            drawFocus(cx, cy, R);
        }
    }

    function drawFocus(cx, cy, R) {
        var age = clock - focus.start;
        if (focus.link) {
            var pts = focus.link.points.map(function (pt) { return project(pt.v, pt.alt); });
            var reach = Math.min(1, age / 900);
            var last = Math.max(1, Math.round(reach * (pts.length - 1)));
            ctx.save();
            ctx.lineWidth = 2.4;
            ctx.strokeStyle = 'rgba(240,171,252,0.95)';
            ctx.shadowColor = '#e879f9';
            ctx.shadowBlur = 10;
            ctx.beginPath();
            var drawing = false;
            for (var i = 0; i <= last; i++) {
                var q = pts[i];
                if (q[2] > 0 || (q[0] * q[0] + q[1] * q[1]) > 1) {
                    var qx = cx + q[0] * R, qy = cy - q[1] * R;
                    if (drawing) { ctx.lineTo(qx, qy); } else { ctx.moveTo(qx, qy); drawing = true; }
                } else {
                    drawing = false;
                }
            }
            ctx.stroke();
            ctx.restore();
        }
        var p = project(focus.vec);
        if (p[2] <= 0.02) {
            return;
        }
        var x = cx + p[0] * R, y = cy - p[1] * R;
        for (var k = 0; k < 3; k++) {
            var phase = ((age / 1500) + k / 3) % 1;
            ctx.beginPath();
            ctx.arc(x, y, 6 + phase * 26, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(240,171,252,' + (0.8 * (1 - phase) * p[2]).toFixed(3) + ')';
            ctx.lineWidth = 1.6;
            ctx.stroke();
        }
        ctx.beginPath();
        ctx.arc(x, y, 5, 0, Math.PI * 2);
        ctx.fillStyle = '#fdf4ff';
        ctx.shadowColor = '#e879f9';
        ctx.shadowBlur = 22;
        ctx.fill();
        ctx.shadowBlur = 0;
    }

    function drawLink(link, cx, cy, R) {
        var pts = link.points.map(function (pt) {
            return project(pt.v, pt.alt);
        });
        var visibleAt = function (p) {
            // Points lifted above the surface stay visible slightly past the limb.
            return p[2] > 0 || (p[0] * p[0] + p[1] * p[1]) > 1.0;
        };
        ctx.lineWidth = 1.3;
        ctx.strokeStyle = 'rgba(196,181,253,0.38)';
        ctx.beginPath();
        var open = false;
        for (var i = 0; i < pts.length; i++) {
            var p = pts[i];
            if (visibleAt(p)) {
                var x = cx + p[0] * R, y = cy - p[1] * R;
                if (open) {
                    ctx.lineTo(x, y);
                } else {
                    ctx.moveTo(x, y);
                    open = true;
                }
            } else {
                open = false;
            }
        }
        ctx.stroke();

        var t = ((clock / 3200) + link.offset) % 1;
        var head = Math.floor(t * (pts.length - 1));
        for (var j = 0; j < 7; j++) {
            var idx = head - j;
            if (idx < 0 || !visibleAt(pts[idx])) {
                continue;
            }
            var q = pts[idx];
            ctx.beginPath();
            ctx.arc(cx + q[0] * R, cy - q[1] * R, Math.max(0.6, 2.6 - j * 0.32), 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(233,213,255,' + (1 - j / 7).toFixed(3) + ')';
            ctx.fill();
        }
    }

    function frame(now) {
        if (!running) {
            return;
        }
        var dt = last ? Math.min(64, now - last) : 16;
        last = now;
        clock += dt;
        if (!dragging && target) {
            var ease = Math.min(1, dt / 420);
            rotation += (target.rotation - rotation) * ease;
            tilt += (target.tilt - tilt) * ease;
            if (Math.abs(target.rotation - rotation) < 0.002 && Math.abs(target.tilt - tilt) < 0.002) {
                target = null;
            }
        } else if (!dragging && clock < holdUntil) {
            // Hold still so the focused country stays front and centre.
        } else if (!dragging) {
            rotation += velocity * dt;
            if (Math.abs(velocity) > SPIN) {
                velocity = velocity > 0 ? Math.max(SPIN, velocity * 0.96) : Math.min(-SPIN, velocity * 0.96);
            }
        }
        draw();
        rafId = requestAnimationFrame(frame);
    }

    function start() {
        if (running || reduceMotion || !visible || document.hidden) {
            return;
        }
        running = true;
        last = 0;
        rafId = requestAnimationFrame(frame);
    }

    function stop() {
        running = false;
        cancelAnimationFrame(rafId);
    }

    canvas.addEventListener('pointerdown', function (event) {
        target = null;
        holdUntil = 0;
        dragging = { x: event.clientX, y: event.clientY, rotation: rotation, tilt: tilt, t: performance.now() };
        canvas.setPointerCapture(event.pointerId);
        root.classList.add('is-dragging');
    });
    canvas.addEventListener('pointermove', function (event) {
        if (!dragging) {
            return;
        }
        var scale = 3 / Math.max(1, size);
        var prev = rotation;
        rotation = dragging.rotation + (event.clientX - dragging.x) * scale;
        tilt = Math.max(-0.9, Math.min(0.9, dragging.tilt + (event.clientY - dragging.y) * scale));
        var now = performance.now();
        velocity = (rotation - prev) / Math.max(8, now - (dragging.last || dragging.t));
        dragging.last = now;
        if (!running) {
            draw();
        }
    });
    var release = function () {
        if (!dragging) {
            return;
        }
        dragging = null;
        root.classList.remove('is-dragging');
        if (reduceMotion) {
            velocity = 0;
        } else if (Math.abs(velocity) < SPIN) {
            velocity = velocity < 0 ? -SPIN : SPIN;
        }
    };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            visible = entries[0].isIntersecting;
            if (visible) {
                start();
            } else {
                stop();
            }
        });
        observer.observe(canvas);
        cleanups.push(function () { observer.disconnect(); });
    }
    var onVisibility = function () {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    };
    document.addEventListener('visibilitychange', onVisibility);
    window.addEventListener('resize', resize);
    // 离开首页时停掉动画和监听
    cleanups.push(function () {
        stop();
        document.removeEventListener('visibilitychange', onVisibility);
        window.removeEventListener('resize', resize);
    });

    root.classList.add('is-live');
    resize();
    start();
}

function toVec(lat, lon) {
    var phi = lat * RAD, lam = lon * RAD;
    var v = [Math.cos(phi) * Math.sin(lam), Math.sin(phi), Math.cos(phi) * Math.cos(lam)];
    v.lat = lat;
    v.lon = lon;
    return v;
}

function makeLink(a, b, seed) {
    var dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
    var omega = Math.acos(dot);
    var steps = Math.max(12, Math.round(omega * 40));
    var lift = Math.min(0.2, 0.05 + omega * 0.09);
    var points = [];
    for (var i = 0; i <= steps; i++) {
        var t = i / steps;
        var s = Math.sin(omega) || 1;
        var k1 = Math.sin((1 - t) * omega) / s, k2 = Math.sin(t * omega) / s;
        points.push({
            v: [a[0] * k1 + b[0] * k2, a[1] * k1 + b[1] * k2, a[2] * k1 + b[2] * k2],
            alt: 1 + lift * Math.sin(Math.PI * t)
        });
    }
    return { points: points, offset: (seed * 0.37) % 1 };
}

// Country cards around the globe take turns: the active one glows and the
// globe turns to it. With more countries than slots, cards swap their content.
function cycleCards(root, cleanups) {
    var slots = Array.prototype.slice.call(root.querySelectorAll('[data-hv-slot]'));
    var list = [];
    try {
        list = JSON.parse(root.getAttribute('data-countries') || '[]');
    } catch (e) {
        list = [];
    }
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!slots.length || !list.length || reduce) {
        return;
    }
    var lastUsed = slots.map(function () { return 0; });
    var tick = 0;
    var index = -1;
    var pausedUntil = 0;
    var hovering = false;
    var timers = [];
    var later = function (fn, ms) { timers.push(window.setTimeout(fn, ms)); };
    var every = function (fn, ms) { timers.push(window.setInterval(fn, ms)); };
    cleanups.push(function () {
        timers.forEach(function (id) {
            window.clearTimeout(id);
            window.clearInterval(id);
        });
    });

    var fill = function (slot, country) {
        slot.classList.add('is-swapping');
        later(function () {
            slot.dataset.code = country.code;
            slot.querySelector('.hv-flag').innerHTML = country.flag; // server-rendered, already escaped
            slot.querySelector('strong').textContent = country.name;
            slot.querySelector('small span').textContent = country.status;
            slot.classList.remove('is-swapping');
        }, 240);
    };
    var show = function (i) {
        var country = list[i];
        var visible = slots.filter(function (s) { return s.offsetParent !== null; });
        if (!visible.length) {
            return;
        }
        var slot = visible.filter(function (s) { return s.dataset.code === country.code; })[0];
        if (!slot) {
            slot = visible.reduce(function (oldest, s) {
                return lastUsed[slots.indexOf(s)] < lastUsed[slots.indexOf(oldest)] ? s : oldest;
            }, visible[0]);
            fill(slot, country);
        }
        lastUsed[slots.indexOf(slot)] = ++tick;
        slots.forEach(function (s) { s.classList.toggle('is-active', s === slot); });
        if (root.nbGlobe) {
            root.nbGlobe.focus(country.code);
        }
        index = i;
    };
    var next = function () {
        if (hovering || Date.now() < pausedUntil || document.hidden) {
            return;
        }
        show((index + 1) % list.length);
    };

    slots.forEach(function (slot) {
        slot.addEventListener('mouseenter', function () { hovering = true; });
        slot.addEventListener('mouseleave', function () { hovering = false; });
        slot.addEventListener('click', function () {
            for (var i = 0; i < list.length; i++) {
                if (list[i].code === slot.dataset.code) {
                    show(i);
                    pausedUntil = Date.now() + 6000;
                    return;
                }
            }
        });
    });
    later(function () { show(0); }, 700);
    every(next, 3200);
}

export function mountHeroVisual(root) {
    var cleanups = [];
    init(root, cleanups);
    cycleCards(root, cleanups);
    return function destroy() {
        cleanups.splice(0).forEach(function (fn) { fn(); });
    };
}
