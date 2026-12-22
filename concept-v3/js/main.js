import * as T from 'three';
import { SVGLoader } from 'three/addons/loaders/SVGLoader.js';
import { MARK } from './mark.js';
import * as gallery from './gallery.js'; import * as glass from './glass.js'; import * as frame from './frame.js';
const V = [gallery, glass, frame], names = ['gallery', 'glass', 'frame'], $ = (s) => document.querySelector(s), $$ = (s) => [...document.querySelectorAll(s)], clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v)), calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const stage = $('#stage'), cv = $('#c'), small = innerWidth < 760; let r; try { r = new T.WebGLRenderer({ canvas: cv, antialias: true, powerPreference: 'high-performance' }); } catch { document.body.classList.add('flat'); }
const L = new T.TextureLoader(), shapes = new SVGLoader().parse(MARK).paths.flatMap((p) => SVGLoader.createShapes(p));
let level = 0; const DPR = [2, 1.5, 1.1, 0.8]; if (r && small) r.transmissionResolutionScale = 0.75; const size = () => { if (!r) return; r.setPixelRatio(Math.min(devicePixelRatio || 1, DPR[level])); r.setSize(innerWidth, cv.clientHeight, false); };
let jobs = []; const tex = (n) => { let ok; jobs.push(new Promise((k) => (ok = k))); const t = L.load('media/' + n, ok, undefined, ok); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 8; return t; };
/* A still first, then the film on top of it once it is really playing */
const reels = {}, film = (n) => { const t = tex(n + '-film.webp'); t.name = n; reels[n] ??= { on: [], v: null }; reels[n].on.push(t); return t; };
const play = (n, want) => { const f = reels[n]; if (want && !f.v) { const v = (f.v = Object.assign(document.createElement('video'), { muted: true, loop: true, playsInline: true, src: `media/${n}.mp4` })); v.ontimeupdate = () => { if (v.currentTime < 0.3) return; v.ontimeupdate = null; const t = new T.VideoTexture(v); t.colorSpace = T.SRGBColorSpace; f.on.forEach((x) => { x.live = t; x.clock = () => v.currentTime; }); }; } if (f.v) want && f.v.paused ? f.v.play().catch(() => {}) : !want && !f.v.paused && f.v.pause(); };
const worlds = []; let cur = -1, world = null, stops = [], u = 0, uu = 0, mx = 0, my = 0, tx = 0, ty = 0, paused = calm, last = 0, times = [], on = -1, token = 0;
const HOLD = 0.42, along = (x) => { const i = Math.min(stops.length - 1, Math.floor(x)), s = x - i; return Math.min(stops.length - 1, i + (s < HOLD ? 0 : (s - HOLD) / (1 - HOLD))); };
const read = () => { if (!r) return stops.forEach((s) => s.classList.add('on')); const h = innerHeight, y = scrollY; let i = stops.findLastIndex((s) => y >= s.offsetTop - 1); i = Math.max(0, i); u = i + clamp((y - stops[i].offsetTop) / (stops[i].offsetHeight || 1), 0, 0.9999); const f = u % 1, now = f < HOLD + 0.12 ? Math.floor(u) : f > 0.86 ? Math.min(stops.length - 1, Math.floor(u) + 1) : -1; if (now !== on) { on = now; stops.forEach((s, k) => s.classList.toggle('on', k === on)); } };
async function mount(i) {
	const me = ++token; document.body.dataset.v = names[i]; document.documentElement.style.background = V[i].bg; stage.innerHTML = V[i].html; stops = $$('.stop'); on = -1; scrollTo({ top: 0, behavior: 'instant' }); read(); uu = 0; cur = i; world = null; cv.style.opacity = 0; $('header nav a').textContent = i === 1 ? 'Founders' : 'Work'; if (!r) { window.shown = i; return; }
	await document.fonts.load('560 40px "Funnel Display"'); if (!worlds[i]) { jobs = []; const w = V[i].make({ tex, film, small, shapes, renderer: r }); w.ready = Promise.all(jobs); worlds[i] = w; } await worlds[i].ready; if (me !== token) return;
	world = worlds[i]; world.scene.background = new T.Color(V[i].bg); r.toneMapping = world.tone; r.toneMappingExposure = 1; size(); world.enter(); last = 0; cv.style.opacity = 1; document.documentElement.classList.add('ready'); window.shown = i;
}
function tick(t) {
	requestAnimationFrame(tick); if (!world || document.hidden) return; const raw = last ? Math.max(0, (t - last) / 1000) : 0.016, dt = Math.min(0.05, raw); last = t; uu += (u - uu) * (calm ? 1 : 1 - Math.exp(-raw * 6)); if (Math.abs(u - uu) < 0.0002) uu = u; if (!paused) { mx += (tx - mx) * Math.min(1, dt * 3); my += (ty - my) * Math.min(1, dt * 3); }
	const asp = innerWidth / cv.clientHeight, w = along(uu); world.cam.aspect = asp; world.frame(w, paused ? 0 : dt, mx, my, asp < 0.85, asp); world.cam.updateProjectionMatrix(); r.render(world.scene, world.cam);
	const f = world.films?.(w) ?? []; for (const n in reels) play(n, !paused && !!f[n === 'ofd-s31-campaign' ? 1 : cur === 1 ? 2 : 3]);
	if (raw < 0.4) times.push(raw); if (times.length > 50) { const m = times.sort((a, b) => a - b)[25]; times = []; if (m > 0.026 && level < 3) { level++; size(); } }
}
addEventListener('scroll', read, { passive: true }); addEventListener('resize', () => { size(); read(); moveHighlight(); }); addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') { tx = e.clientX / innerWidth * 2 - 1; ty = 1 - e.clientY / innerHeight * 2; } }, { passive: true });
document.addEventListener('click', (e) => { const a = e.target.closest('a[href^="#"]'); if (!a) return; e.preventDefault(); const k = a.hash === '#end' ? stops.length - 1 : a.hash === '#top' ? 0 : a.hash === '#work' ? [2, 1, 1][cur] : [1, 2, 4][cur]; scrollTo({ top: stops[Math.min(k, stops.length - 1)].offsetTop + 2, behavior: calm ? 'instant' : 'smooth' }); });
document.addEventListener('focusin', (e) => { const s = e.target.closest('.stop'); if (s && !s.classList.contains('on') && e.target.matches(':focus-visible')) scrollTo({ top: s.offsetTop + 2, behavior: 'instant' }); });
$('#pause').onclick = (e) => { paused = !paused; e.currentTarget.textContent = paused ? 'Play motion' : 'Pause motion'; }; if (paused) $('#pause').textContent = 'Play motion';

/* Picker */
const picker = $('.proto-picker'), highlight = picker.querySelector('.proto-picker-highlight'), items = [...picker.querySelectorAll('.proto-picker-item:not(.proto-picker-replay)')], replay = picker.querySelector('.proto-picker-replay'); let current = 0;
function moveHighlight() { const el = items[current]; highlight.style.width = el.offsetWidth + 'px'; highlight.style.transform = `translateX(${el.offsetLeft}px)`; }
function setActive(i) { if (i < 0 || i >= V.length) return; current = i; items.forEach((el, j) => { el.toggleAttribute('data-active', j === i); if (j === i) el.setAttribute('aria-current', 'true'); else el.removeAttribute('aria-current'); }); moveHighlight(); try { const url = new URL(location); url.searchParams.set('v', i + 1); history.replaceState(null, '', url); } catch {} mount(i); }
items.forEach((el, i) => el.addEventListener('click', () => setActive(i))); replay.addEventListener('click', () => mount(current));
document.addEventListener('keydown', (e) => { if (/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.metaKey || e.ctrlKey || e.altKey) return; const n = parseInt(e.key, 10); if (n >= 1 && n <= V.length) setActive(n - 1); else if (e.key === 'ArrowRight') setActive((current + 1) % V.length); else if (e.key === 'ArrowLeft') setActive((current - 1 + V.length) % V.length); else if (e.key === 'r' || e.key === 'R') mount(current); });
const q = parseInt(new URLSearchParams(location.search).get('v'), 10); setActive(q >= 1 && q <= V.length ? q - 1 : 0); requestAnimationFrame(() => requestAnimationFrame(() => picker.setAttribute('data-ready', ''))); requestAnimationFrame(tick);
