/* AK Studio — the stage. On capable screens the front page becomes one
   continuous 3D shot: every section keeps its own words, links and place in
   the page, and its pictures move onto a canvas behind them. Without WebGL 2,
   with reduced motion or on a data-saver connection nothing here runs and the
   page stays as the theme prints it. */
import { gl, begin, program, FULL, pass, target, screen, compiled } from './gl.js';
import { clamp, span } from './math.js';
import * as glassware from './glass.js';
import * as cuts from './cuts.js';
import { fonts } from './type.js';
import { reel, rest } from './shots.js';
import Hero from './acts/hero.js';
import Idea, { words } from './acts/idea.js';
import Services from './acts/services.js';
import Sites from './acts/sites.js';
import Work from './acts/work.js';
import Platforms from './acts/platforms.js';
import Founders from './acts/founders.js';
import Finale from './acts/finale.js';

const CAST = { hero: Hero, idea: Idea, services: Services, sites: Sites, work: Work, platforms: Platforms, founders: Founders };

const LENS = `in vec2 u;out vec4 o;uniform sampler2D a;uniform float rush;uniform float time;uniform float asp;
float hash(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
void main(){vec2 c=u-.5;float r=dot(c*vec2(asp,1.),c*vec2(asp,1.));vec2 d=c*r*rush*.10;vec3 k=vec3(textureLod(a,u-d*1.35,0.).r,textureLod(a,u-d,0.).g,textureLod(a,u-d*.65,0.).b);
k+=(hash(gl_FragCoord.xy+fract(time)*61.)-.5)*.028;k*=1.-.22*smoothstep(.35,1.25,r);o=vec4(k,1.);}`;

const d = document, root = d.documentElement;
const cfg = window.akStage || {};

export const open = async ({ gsap, ST, lenis, giveUp }) => {
	const main = d.querySelector('main'), hero = main && main.querySelector('[data-hero]');
	if (!hero) return false;
	const canvas = Object.assign(d.createElement('canvas'), { className: 'stage' });
	canvas.setAttribute('aria-hidden', 'true');
	if (!begin(canvas, window.akStageKeep)) return false;
	await fonts();

	const lens = program(FULL, LENS);
	glassware.ready(); cuts.ready();
	const page = target({ soft: true, msaa: true }), full = target({ msaa: true }), other = target({ msaa: true }), final = target({ msaa: true });

	/* ── Which section plays which scene ───────────────────────────── */
	const band = main.querySelector('.band'), ribbonWords = band ? words(band) : null;
	const data = { ...cfg, words: ribbonWords };
	const cast = [...main.children].filter((el) => CAST[el.dataset.act] && (el.dataset.act !== 'idea' || ribbonWords)).map((el) => [el, CAST[el.dataset.act], el.dataset.act]);
	const acts = [];
	/* The page changes length when the stage goes up or down: keep the reader at the part they were in. */
	const hold = () => {
		if (scrollY < innerHeight * 0.4) return () => {};
		const seat = [...main.querySelectorAll('.act__pin, :scope > :not(.act)'), d.querySelector('.site-foot')].filter(Boolean).find((x) => x.getBoundingClientRect().bottom > innerHeight * 0.45), top = seat ? seat.getBoundingClientRect().top : 0;
		return () => {
			if (!seat) return;
			const a = acts.find((x) => x.el === seat && !x.loose), y = a && a.box.isConnected ? a.box.getBoundingClientRect().top + scrollY + a.in * innerHeight + 2 : seat.getBoundingClientRect().top + scrollY - Math.min(top, innerHeight * 0.3);
			lenis ? (lenis.resize(), lenis.scrollTo(y, { immediate: true, force: true })) : scrollTo(0, y);
		};
	};
	const wrap = (a, name) => {
		const el = a.el;
		const box = d.createElement('div');
		box.className = `act act--${name}`;
		el.before(box); box.append(el);
		el.classList.add('act__pin');
		if (name !== 'hero') [...(el.querySelector('.wp-block-group__inner-container') || el).children].forEach((x, i) => { x.classList.add('cue'); x.style.setProperty('--i', i); });
		a.box = box; a.name = name;
	};
	cast.forEach(([el, A]) => acts.push(new A(el, data)));
	const foot = d.querySelector('.site-foot'), coda = foot && ribbonWords ? new Finale(foot, data) : null;
	await compiled();
	const back = hold();
	if (band && cast.length > 1) band.classList.add('sr-only');
	cast.forEach((c, i) => wrap(acts[i], c[2]));
	acts.forEach((a, i) => {
		let n = a.box.nextElementSibling;
		if (n === band) n = n.nextElementSibling;
		a.next = acts[i + 1] && acts[i + 1].box === n ? acts[i + 1] : null;
		if (a.next) a.next.prev = a; else a.tail = 0;
	});
	acts.forEach((a) => {
		a.in = a.prev ? 0 : a.name === 'hero' ? 0 : 1; // seconds of page over which the sheet above lifts off
		a.out = a.next ? 0 : 1;
		a.span = a.in + a.len + a.tail + a.out;
		a.box.style.setProperty('--act', a.span + 1);
		a.box.classList.toggle('act--under', a.in > 0);
	});
	if (coda) { const a = coda; a.box = foot; a.name = 'finale'; a.in = 0; a.out = 0; a.span = 1e3; acts.push(a); foot.classList.add('act--finale'); }
	[...main.children].forEach((c) => { if (!c.classList.contains('act') && c !== band) c.classList.add('sheet'); });
	root.classList.add('has-stage');
	d.body.prepend(canvas);
	if (ST) ST.refresh();
	back();

	/* ── Size and quality ──────────────────────────────────────────── */
	let W = 1, H = 1, level = window.akStageLevel || 0;
	const DPR = [1.75, 1.3, 1, 0.75];
	const size = () => {
		const q = Math.min(devicePixelRatio || 1, DPR[level]);
		const w = Math.round(root.clientWidth * q), h = Math.round(canvas.clientHeight * q);
		if (w !== W || h !== H) { W = canvas.width = w; H = canvas.height = h; }
		const aa = level < 2 ? 4 : 0;
		for (const t of [page, full, other, final]) t.size(W, H, aa);
		acts.forEach(fit);
		acts.forEach((a) => { a.top = a.box.getBoundingClientRect().top + scrollY; });
	};
	/* Words that need more height than the screen has are set smaller until they fit. */
	const fit = (a) => {
		if (a.loose) return;
		const hero = a.name === 'hero', box = a.el.querySelector(hero ? '.hero__intro' : '.wp-block-group__inner-container'), tall = a.el.clientHeight;
		if (!box) return;
		box.style.zoom = '';
		const pad = getComputedStyle(box), room = hero ? tall * (innerWidth < 901 ? 0.6 : 0.47) : tall - parseFloat(pad.paddingTop) - parseFloat(pad.paddingBottom) * 0.5;
		const kids = hero ? [box] : [...box.children].filter((x) => { const c = getComputedStyle(x); return c.position !== 'absolute' && c.display !== 'none'; });
		if (!kids.length) return;
		const need = () => { const r = kids.map((x) => x.getBoundingClientRect()); return Math.max(...r.map((x) => x.bottom)) - Math.min(...r.map((x) => x.top)); };
		for (let z = 1; need() > room && z > 0.66; ) box.style.zoom = (z -= 0.05).toFixed(2);
	};
	size();
	addEventListener('resize', size);
	if (ST) ST.addEventListener('refresh', size);
	new ResizeObserver(() => acts.forEach((a) => { a.top = a.box.getBoundingClientRect().top + scrollY; })).observe(main);

	/* ── One frame ─────────────────────────────────────────────────── */
	let time = 0, mx = 0, my = 0, tx = 0, ty = 0, speed = 0, last = scrollY, live = null;
	addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') { tx = e.clientX / innerWidth * 2 - 1; ty = e.clientY / innerHeight * 2 - 1; } }, { passive: true });
	const locate = () => {
		const vh = canvas.clientHeight || innerHeight, y = scrollY;
		for (const a of acts) {
			const at = (y - a.top) / vh;
			if (at < (a.prev ? -0.02 : -1) || at >= a.span) continue;
			if (a.loose) return { a, at, p: clamp(at + 1), cut: 0 };
			const p = clamp((at - a.in) / a.len), cut = a.next ? clamp((at - a.in - a.len) / a.tail) : 0;
			return { a, at, p, cut };
		}
		return null;
	};
	/* The words of a scene are on while the scene itself is. */
	const cue = (now) => {
		const on = now && now.at > -0.35 && (!now.a.next || now.cut < 0.16) ? now.a : now && now.a.next && now.cut > 0.93 ? now.a.next : null;
		if (on === live) return;
		live && live.box.classList.remove('is-live');
		live = on;
		live && live.box.classList.add('is-live');
	};
	const paint = (a, s, into, next) => {
		/* A scene with glass in it needs its picture first, then the glass in front. */
		if (!a.glass) { into.open(); a.page(s); into.close(); return; }
		page.open(); a.page({ ...s, again: () => page.open() }); page.close();
		let first = true;
		const back = () => { if (first) { into.open(); cuts.copy(page); first = false; } };
		a.glass(s, back, page, next);
		if (first) back();
		into.close();
	};
	/* A scene fetches its pictures while the one before it is playing. */
	const warm = (...set) => { for (const x of set) if (x && !x.warm) { x.warm = true; x.load && x.load(); } };
	const frame = (dt) => {
		const now = locate();
		cue(now);
		if (!now) { rest(); return false; }
		time += dt;
		const { a, p, cut } = now, b = a.next, asp = W / H, base = { asp, w: W, h: H, time, mx, my, speed, fast: level > 1 };
		const s = { ...base, p, cut, lead: 1, at: now.at };
		warm(a, (time > 3 || cut > 0) && acts[acts.indexOf(a) + 1]);
		a.step(dt, s);
		if (b && cut > 0.001) {
			const t = { ...base, p: 0, cut: 0, lead: cut, at: 0 };
			b.step(dt, t);
			paint(b, t, other);
			if (a.name === 'hero') paint(a, s, final, other);
			else if (a.name === 'sites') {
				page.open(); a.page(s); page.close();
				let first = true;
				const back = () => { if (first) { final.open(); cuts.copy(page); first = false; } };
				cuts.through({ into: back, page, b: other, k: cut, s });
				back();
				final.close();
			} else {
				paint(a, s, full);
				final.open();
				(a.name === 'idea' ? cuts.sweep : cuts.louvre)({ a: full, b: other, k: cut, s, words: ribbonWords });
				final.close();
			}
		} else paint(a, s, final);
		screen(W, H);
		pass(lens, { a: final, rush: clamp(Math.abs(speed) * 0.35, 0, 1), time, asp });
		reel();
		return true;
	};

	/* ── Keep it running well, or step back ────────────────────────── */
	let slow = [], spent = 0, good = 0, bad = 0, climbs = 0, warmup = 4, shown = false, off = false;
	d.addEventListener('visibilitychange', () => { slow = []; spent = 0; });
	const stage = { acts, frame, size, freeze: false, get level() { return level; }, set time(t) { time = t; } };
	window.akStage = Object.assign(cfg, { stage });
	const tick = (_t, ms) => {
		if (off || stage.freeze || d.hidden) return;
		const dt = Math.min(0.05, ms / 1000), v = (scrollY - last) / innerHeight / Math.max(0.008, ms / 1000);
		last = scrollY;
		speed += (v - speed) * (1 - Math.exp(-dt * 7));
		mx += (tx - mx) * (1 - Math.exp(-dt * 3.5)); my += (ty - my) * (1 - Math.exp(-dt * 3.5));
		try { if (!frame(dt)) return; } catch (e) { console.warn(e); close(); return; }
		if (!shown) { shown = true; root.classList.add('stage-on'); }
		if (window.akStageKeep || warmup-- > 0) return;
		/* Judge after 45 frames, or sooner when they come slowly: three heavy frames are enough to act on. */
		slow.push(ms); spent += ms;
		if (slow.length > 45 || (spent > 1200 && slow.length > 3)) {
			const m = slow.sort((q, w) => q - w)[slow.length >> 1];
			slow = []; spent = 0;
			if (m > 24 && level < 3) { level = m > 60 ? 3 : level + 1; good = 0; size(); }
			else if (m > 45) { if (++bad > 1) close(); }
			else {
				bad = 0;
				/* Only the start was heavy? Then climb back, a few times at most. */
				if (m < 19 && level > 0 && climbs < 3 && ++good > 4) { level--; climbs++; good = 0; size(); }
			}
		}
	};
	gsap.ticker.add(tick);
	/* Take the stage down and give the page back as it was. */
	const close = () => {
		if (off) return;
		off = true;
		const back = hold();
		if (foot) foot.classList.remove('act--finale');
		gsap.ticker.remove(tick);
		rest();
		canvas.remove();
		root.classList.remove('has-stage', 'stage-on');
		acts.forEach((a) => { if (a.loose) return; a.el.classList.remove('act__pin'); a.el.querySelectorAll('.cue').forEach((x) => { x.classList.remove('cue'); x.style.removeProperty('--i'); }); a.box.replaceWith(a.el); });
		main.querySelectorAll('.sheet').forEach((x) => x.classList.remove('sheet'));
		if (band) band.classList.remove('sr-only');
		giveUp && giveUp();
		back();
	};
	stage.close = close;
	/* A phone on its side has no room for pinned scenes. */
	addEventListener('resize', () => { if (innerHeight < 440) close(); });
	canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); close(); });

	/* Moving through the page by keyboard brings each scene and item on. */
	d.addEventListener('focusin', (e) => {
		const a = !off && acts.find((x) => !x.loose && x.box.contains(e.target));
		if (!a || !e.target.matches(':focus-visible')) return;
		const list = a.items || a.cards || [], i = list.findIndex((x) => x.contains(e.target)), p = i >= 0 ? a.spot(i) : 0;
		if (a === live && (i < 0 || i === a.on)) return;
		const y = a.top + (a.in + a.len * p) * canvas.clientHeight + 2;
		lenis ? lenis.scrollTo(y, { immediate: true }) : scrollTo(0, y);
	});
	return stage;
};
window.akOpenStage = open;
