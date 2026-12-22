/* Page behaviour: scroll drives the ride, words follow it, and everything works without the 3D city too. */
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)], root = document.documentElement;
const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v)), header = $('#top'), after = $('#after'), shade = $('#shade');
const stops = $$('.stop'), bar = $('#stops'), nav = $('#nav'), menu = $('#menu');
let boxes = [], u = 0, paused = false, world = null, still = !root.classList.contains('live');
const small = () => innerWidth <= 760, upright = () => innerWidth / innerHeight < 0.8 || (innerWidth <= 960 && innerHeight > 560);

/* Where are we */
const measure = () => { boxes = stops.map((s) => [s.offsetTop, s.offsetHeight]); };
const place = () => { const y = scrollY; for (let i = boxes.length - 1; i >= 0; i--) if (y >= boxes[i][0] || !i) return i + clamp((y - boxes[i][0]) / (boxes[i][1] || 1), 0, 0.9999); return 0; };
let lastY = 0, on = -1;
function read() {
	const y = scrollY; u = place(); const end = after.getBoundingClientRect().top, past = end < 90;
	if (!still) {
		const f = u % 1, now = f < 0.6 ? Math.floor(u) : f > 0.88 ? Math.floor(u) + 1 : -1;
		if (now !== on) {
			on = now; stops.forEach((s, i) => s.classList.toggle('on', i === on)); const s = stops[on];
			shade.className = !s || (on === 0 && innerHeight > 560) ? '' : on === 0 ? 'left' : on === 7 ? 'low' : s.classList.contains('left') ? 'left' : 'right';
			bar.classList.toggle('on', (u > 0.88 && u < 6.7)); $$('a', bar).forEach((a) => +a.dataset.u === Math.round(on < 0 ? u : on) ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
		}
	}
	root.classList.toggle('past', end < innerHeight * 0.75);
	if (!root.classList.contains('open')) { header.classList.toggle('away', past && y > lastY && y > 200); } if (y !== lastY) lastY = y;
	const under = document.elementsFromPoint(innerWidth / 2, 60).find((e) => e.closest('section') && !e.closest('header'))?.closest('section'); const light = past && under && ['work', 'studio', 'how'].includes(under.id);
	header.classList.toggle('light', !!light); header.classList.toggle('solid', past);
	const id = u >= 1 && u < 7 && !past ? 'strategy' : past ? under?.id : ''; $$('a:not(.btn)', nav).forEach((a) => a.hash === '#' + id ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
	if (!still) depth();
}
/* The page below keeps moving in depth: rows slide against each other, the film grows, the prints turn */
const tilt = $('.tilt'), rows = $$('.row'), player = $('#player'), prints = $$('.prints figure'), steps = $$('#how li');
const seen = (el) => { const b = el.getBoundingClientRect(); return clamp((innerHeight - b.top) / (innerHeight + b.height)); };
function depth() {
	if (after.getBoundingClientRect().top > innerHeight) return; const p = seen(tilt), open = clamp(p * 2.4), W = innerWidth;
	tilt.style.transform = `rotateX(${(1 - open) * 32}deg) translateY(${(1 - open) * 60}px)`; rows.forEach((r, i) => { const room = Math.max(0, r.scrollWidth - W); r.style.transform = `translateX(${-(i ? 1 - p : p) * room}px)`; });
	const f = clamp(seen(player) * 2.1); player.style.transform = `perspective(1400px) rotateX(${(1 - f) * 14}deg) scale(${0.78 + f * 0.22})`;
	prints.forEach((g, i) => { const q = seen(g) - 0.5; g.style.transform = `translateY(${q * (i ? -120 : 40)}px) rotateY(${q * (i ? 22 : -16)}deg)`; });
}

/* The city */
const cv = $('#world'); let raf = 0, last = 0, mx = 0, my = 0, tx = 0, ty = 0, uu = 0, level = 0, times = [];
async function city() {
	if (world || still) return;
	try {
		const T = await import('three'), pick = (p) => import('three/addons/' + p + '.js');
		const [{ EffectComposer }, { RenderPass }, { UnrealBloomPass }, { OutputPass }, { SVGLoader }, C, { MARK }] = await Promise.all([pick('postprocessing/EffectComposer'), pick('postprocessing/RenderPass'), pick('postprocessing/UnrealBloomPass'), pick('postprocessing/OutputPass'), pick('loaders/SVGLoader'), import('./city.js'), import('./mark.js')]);
		const r = new T.WebGLRenderer({ canvas: cv, antialias: false, powerPreference: 'high-performance' }); r.toneMapping = T.ACESFilmicToneMapping;
		const L = new T.TextureLoader(), first = [], tex = (src) => { let done; first.push(new Promise((k) => (done = k))); const t = L.load(src, done, undefined, done); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 4; return t; };
		const reel = {}, film = (n) => { const t = tex(`media/film/${n}.jpg`); t.film = n; return t; };
		await document.fonts.load('750 60px Onest', 'Your brand');
		const c = C.city({ tex, film, small: small(), markShapes: new SVGLoader().parse(MARK).paths.flatMap((p) => SVGLoader.createShapes(p)) }); c.setName('Your brand'); r.toneMappingExposure = c.exposure;
		const comp = new EffectComposer(r, new T.WebGLRenderTarget(1, 1, { type: T.HalfFloatType, samples: small() ? 2 : 4 })), bloom = new UnrealBloomPass(new T.Vector2(1, 1), ...c.bloom); comp.addPass(new RenderPass(c.scene, c.cam)); comp.addPass(bloom); comp.addPass(new OutputPass());
		const DPR = [1.75, 1.35, 1, 0.75, 0.6];
		const size = () => { const w = innerWidth, h = cv.clientHeight || innerHeight, d = Math.min(devicePixelRatio || 1, DPR[level]); r.setPixelRatio(d); r.setSize(w, h, false); comp.setPixelRatio(d); comp.setSize(w, h); bloom.enabled = level < 4; const m = small() ? 512 : 1024; c.mirror.getRenderTarget().setSize(m >> (level > 2 ? 1 : 0), m >> (level > 2 ? 1 : 0)); c.cam.aspect = w / h; };
		/* Films play only on the screen you are looking at */
		const films = (now) => c.screens.forEach((o) => { const n = o.own.film; if (!n || o.taken) return; const near = Math.abs(now - o.stop) < 0.75 || (o.stop === 1 && now < 1); let v = reel[n]; if (near && !paused && !navigator.connection?.saveData) { if (!v) { v = reel[n] = Object.assign(document.createElement('video'), { muted: true, loop: true, playsInline: true, src: `media/film/${n}.mp4` }); v.ontimeupdate = () => { if (o.live || v.currentTime < 1.6) return; v.ontimeupdate = null; const t = new T.VideoTexture(v); t.colorSpace = T.SRGBColorSpace; o.live = t; if (!o.taken) { o.mat.uniforms.map.value = t; o.mat.uniforms.vid.value = 1; } }; } if (v.paused) v.play().catch(() => {}); } else if (v && !v.paused) v.pause(); });
		c.screens.forEach((o) => { if (o.stop >= 0) o.stop += 1; }); // screens count from the first service, stops from the opening
		world = { r, comp, c, size, films, level: (n) => { level = n; size(); } }; size(); await Promise.race([Promise.all(first), new Promise((k) => setTimeout(k, 6000))]); measure(); read(); uu = u; tick(performance.now()); root.classList.add('ready');
	} catch (e) { console.warn('3D view is not available', e); setView(true); }
}
function tick(t) {
	raf = 0; if (!world || still) return; const raw = last ? Math.max(0, (t - last) / 1000) : 0.016, dt = Math.min(0.05, raw); last = t; const covered = after.getBoundingClientRect().top <= 0;
	if (!covered && !document.hidden) {
		uu += (u - uu) * (1 - Math.exp(-raw * 7)); if (Math.abs(u - uu) < 0.0002) uu = u; mx += (tx - mx) * Math.min(1, dt * 3); my += (ty - my) * Math.min(1, dt * 3);
		world.c.frame(Math.min(uu, 7.99), paused ? 0 : dt, mx, my, upright()); world.c.cam.updateProjectionMatrix(); world.films(uu); world.comp.render();
		if (raw < 0.4) times.push(raw); if (times.length > 45) { const m = times.sort((a, b) => a - b)[22]; times = []; if (m > 0.027 && level < 4) world.level(level + 1); }
	}
	raf = requestAnimationFrame(tick);
}

/* Simple view */
function setView(simple) { still = simple; root.classList.toggle('simple', simple); root.classList.toggle('live', !simple); $('#simple').textContent = simple ? '3D view' : 'Simple view'; [tilt, ...rows, player, ...prints].forEach((e) => (e.style.transform = '')); on = -1; measure(); read(); if (!simple) { city(); if (world && !raf) { last = 0; raf = requestAnimationFrame(tick); } } }
$('#simple').onclick = () => { const y = $('#open'); setView(!still); y.scrollIntoView({ behavior: 'instant' }); };
$('#pause').onclick = (e) => { paused = !paused; e.currentTarget.setAttribute('aria-pressed', paused); e.currentTarget.textContent = paused ? 'Play motion' : 'Pause motion'; };

/* The visitor's name on the screens */
const input = $('#name'), brand = $('#f-brand'), who = $('#who'); let touched = false, trip = 0;
const named = () => input.value.trim().replace(/\s+/g, ' ');
input.oninput = () => { const n = named(); world?.c.setName(n || 'Your brand'); if (!touched) brand.value = n; who.textContent = n || 'your brand'; if (root.classList.contains('tour')) $('#tour span').textContent = `${n || 'Your brand'} is all over town`; };
brand.oninput = () => { touched = true; who.textContent = brand.value.trim() || 'your brand'; };
const glide = (to, ms) => new Promise((done) => { const from = scrollY, t0 = performance.now(), id = ++trip; const step = (t) => { if (id !== trip) return done(false); const k = clamp((t - t0) / ms), e = k < 0.5 ? 4 * k ** 3 : 1 - (-2 * k + 2) ** 3 / 2; scrollTo({ top: from + (to - from) * e, behavior: 'instant' }); k < 1 ? requestAnimationFrame(step) : done(true); }; requestAnimationFrame(step); });
for (const ev of ['wheel', 'touchstart', 'keydown']) addEventListener(ev, () => { trip++; root.classList.remove('flying'); }, { passive: true });
$('#fill').onclick = async () => { if (!named()) { input.focus(); return; } if (!world) return; world.c.takeover(true); $('#tour span').textContent = `${named()} is all over town`; root.classList.add('tour', 'flying'); await glide(boxes[1][0] + 2, 7000); root.classList.remove('flying'); $('#undo').focus({ preventScroll: true }); };
input.onkeydown = (e) => { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); $('#fill').click(); } };
$('#undo').onclick = () => { world?.c.takeover(false); root.classList.remove('tour', 'flying'); };

/* Menu */
const setMenu = (open) => { header.classList.toggle('open', open); root.classList.toggle('open', open); document.body.style.overflow = open ? 'hidden' : ''; menu.setAttribute('aria-expanded', open); menu.textContent = open ? 'Close' : 'Menu'; for (const e of [$('#main'), $('#tools'), $('.skip')]) e.inert = open; };
menu.onclick = () => setMenu(menu.getAttribute('aria-expanded') !== 'true'); addEventListener('keydown', (e) => { if (e.key === 'Escape' && root.classList.contains('open')) { setMenu(false); menu.focus(); } });
document.addEventListener('click', (e) => { const a = e.target.closest('a[href^="#"]'); if (!a) return; const to = $(a.hash); if (!to) return; e.preventDefault(); setMenu(false); const top = to.classList.contains('stop') && !still ? to.offsetTop + (to.id === 'open' ? 0 : 4) : to.getBoundingClientRect().top + scrollY - (to.closest('#after') && to.id !== 'work' ? 0 : still ? 0 : to.id === 'work' ? -1 : 0); const far = Math.abs(top - scrollY) / innerHeight; still || far > 9 ? scrollTo({ top, behavior: 'instant' }) : glide(top, 700 + far * 260); if (to.id === 'brief') setTimeout(() => $('#f-name').focus({ preventScroll: true }), still || far > 9 ? 50 : 800 + far * 260); });
/* Keyboard: the ride comes to the control that has focus */
document.addEventListener('focusin', (e) => { const s = e.target.closest('.stop'); if (s && !still && !s.classList.contains('on') && e.target.matches(':focus-visible')) scrollTo({ top: s.offsetTop + 4, behavior: 'instant' }); });

/* Films and form */
const io = new IntersectionObserver(([e]) => { if (e.isIntersecting && !still && !paused) player.play().catch(() => {}); else player.pause(); }, { threshold: 0.25 }); io.observe(player);
$$('[data-film]').forEach((b) => (b.onclick = () => { $$('[data-film]').forEach((x) => x.setAttribute('aria-pressed', x === b)); player.poster = `media/film/${b.dataset.film}.jpg`; player.src = `media/film/${b.dataset.film}.mp4`; player.setAttribute('aria-label', $('b', b).textContent); player.controls = still; player.play().catch(() => {}); }));
$('#form').onsubmit = (e) => { e.preventDefault(); const bad = $$('[required]').filter((f) => { const x = !f.checkValidity(); f.setAttribute('aria-invalid', x); return x; }); $('#sent').textContent = bad.length ? 'Please add your name and a valid email.' : 'Thank you. This is a preview, so nothing was sent.'; bad[0]?.focus(); };

addEventListener('pointermove', (e) => { if (e.pointerType !== 'mouse') return; tx = e.clientX / innerWidth * 2 - 1; ty = 1 - e.clientY / innerHeight * 2; }, { passive: true });
addEventListener('scroll', read, { passive: true }); let rs; addEventListener('resize', () => { clearTimeout(rs); rs = setTimeout(() => { if (innerWidth > 760) setMenu(false); measure(); world?.size(); read(); }, 120); });
new ResizeObserver(() => { measure(); read(); }).observe($('#ride')); measure(); read(); document.fonts.ready.then(() => { measure(); read(); }); if (still) setView(true); else city(); window.ak = { frame() { world.comp.render(); }, get u() { return u; }, get level() { return level; }, get world() { return world; } };
