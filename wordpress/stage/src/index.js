/* AK Studio — the stage. On capable screens the front page keeps its layout
   and its words, and its pictures move onto one pane of thick glass that stays
   with the reader from section to section: it fills the screen with the opening
   film, draws back beside the words, turns over for every next picture, lines
   up into a row and comes back for the runway films. Without WebGL 2, with
   reduced motion or on a data-saver connection nothing here runs and the page
   stays as the theme prints it. */
import { gl, begin, program, FULL, pass, target, screen, compiled } from './gl.js';
import { clamp, span, inOut, smooth } from './math.js';
import * as glassware from './glass.js';
import { Pane, ready, lens, blend } from './pane.js';
import { reel, rest } from './shots.js';
import { Hero, Idea, Services, Sites, Work, Platforms, Finale } from './scenes.js';

const CAST = { hero: Hero, idea: Idea, services: Services, sites: Sites, work: Work, platforms: Platforms };
const COPY = 'in vec2 u;out vec4 o;uniform sampler2D a;void main(){o=vec4(textureLod(a,u,0.).rgb,1.);}';

const d = document, root = d.documentElement;
const cfg = window.akStage || {};

export const open = async ({ gsap, ST, lenis, giveUp }) => {
	const main = d.querySelector('main'), hero = main && main.querySelector('[data-hero]');
	if (!hero) return false;
	const canvas = Object.assign(d.createElement('canvas'), { className: 'stage' });
	canvas.setAttribute('aria-hidden', 'true');
	if (!begin(canvas, window.akStageKeep)) return false;
	if (d.fonts) await d.fonts.ready;

	const copyP = program(FULL, COPY), copy = (a) => pass(copyP, { a });
	glassware.ready(); ready();
	const page = target({ soft: true, msaa: true }), final = target({ msaa: true });

	/* ── Which section plays which scene ───────────────────────────── */
	const band = main.querySelector('.band');
	const cast = [...main.children].filter((el) => CAST[el.dataset.act]).map((el) => [el, CAST[el.dataset.act], el.dataset.act]);
	const acts = [];
	/* The page changes length when the stage goes up or down: keep the reader at the part they were in. */
	const hold = () => {
		if (scrollY < innerHeight * 0.4) return () => {};
		const seat = [...main.querySelectorAll('.act__pin, :scope > :not(.act)'), d.querySelector('.site-foot')].filter(Boolean).find((x) => x.getBoundingClientRect().bottom > innerHeight * 0.45), top = seat ? seat.getBoundingClientRect().top : 0;
		return () => {
			if (!seat) return;
			const a = acts.find((x) => x.el === seat && !x.loose), y = a && a.box.isConnected ? a.box.getBoundingClientRect().top + scrollY + 2 : seat.getBoundingClientRect().top + scrollY - Math.min(top, innerHeight * 0.3);
			lenis ? (lenis.resize(), lenis.scrollTo(y, { immediate: true, force: true })) : scrollTo(0, y);
		};
	};
	const wrap = (a, name) => {
		const el = a.el, box = d.createElement('div');
		box.className = `act act--${name}`;
		el.before(box); box.append(el);
		el.classList.add('act__pin');
		a.copy = el.querySelector('.wp-block-group__inner-container');
		if (a.dress && a.n > 1) a.dress(a.copy);
		if (name !== 'hero') [...a.copy.children].forEach((x, i) => { x.classList.add('cue'); x.style.setProperty('--i', i); });
		a.box = box; a.name = name;
	};
	cast.forEach(([el, A]) => acts.push(new A(el)));
	const foot = d.querySelector('.site-foot'), coda = foot ? new Finale(foot) : null;
	await compiled();
	const back = hold();
	if (band && cast.length > 1) band.classList.add('sr-only');
	cast.forEach((c, i) => wrap(acts[i], c[2]));
	/* Sections that follow each other share one place on the screen: the pane stays, the words change. */
	acts.forEach((a, i) => {
		let n = a.box.nextElementSibling;
		if (n === band) n = n.nextElementSibling;
		a.next = acts[i + 1] && acts[i + 1].box === n ? acts[i + 1] : null;
		if (a.next) a.next.prev = a; else a.tail = 0;
	});
	acts.forEach((a) => {
		a.span = a.len + a.tail;
		a.box.style.setProperty('--act', a.span + 1);
		a.box.classList.toggle('act--on', !!a.next);
	});
	if (coda) { coda.box = foot; coda.name = 'finale'; coda.span = 1e3; acts.push(coda); foot.classList.add('act--finale'); }
	/* On a phone the studio's figures stand with the statement; the first screen is too small for them. */
	const figures = hero.querySelector('.stats'), idea = acts.find((a) => a.name === 'idea'), figuresHome = figures && figures.parentElement;
	const seatFigures = () => { if (!figures || !idea) return; const to = innerWidth > 900 ? figuresHome : idea.copy; if (figures.parentElement !== to) { to.append(figures); figures.classList.toggle('cue', to !== figuresHome); } };
	seatFigures();
	root.classList.add('has-stage');
	d.body.prepend(canvas);
	if (ST) ST.refresh();
	back();

	/* ── Size and quality ──────────────────────────────────────────── */
	let W = 1, H = 1, level = window.akStageLevel || 0, view = [1, 1];
	const DPR = [1.75, 1.3, 1, 0.75];
	const size = () => {
		seatFigures();
		const q = Math.min(devicePixelRatio || 1, DPR[level]);
		view = [root.clientWidth, canvas.clientHeight];
		const w = Math.round(view[0] * q), h = Math.round(view[1] * q);
		if (w !== W || h !== H) { W = canvas.width = w; H = canvas.height = h; }
		for (const t of [page, final]) t.size(W, H, level < 2 ? 4 : 0);
		acts.forEach(fit);
		acts.forEach((a) => { a.top = a.box.getBoundingClientRect().top + scrollY; });
	};
	/* Words that need more height than the screen has are set smaller until they fit;
	   what they leave free belongs to the pane. */
	const fit = (a) => {
		const wide = innerWidth > 900, head = parseFloat(getComputedStyle(root).getPropertyValue('--head-h')) || 72;
		if (a.loose) {
			const r = a.el.getBoundingClientRect(), g = a.el.querySelector('.wp-block-columns'), h = a.el.querySelector('h2, .is-style-display-xl');
			if (g && h) { const t = h.getBoundingClientRect().bottom - r.top, b = g.getBoundingClientRect().top - r.top; a.seat = { x: 0, y: 1 - (t + b) / view[1], h: Math.max(0.3, (b - t) * 2 / view[1] * 0.62) }; }
			return;
		}
		if (a.name === 'hero') {
			/* The mark hangs in the picture's free corner: above the words, or beside their first line. */
			const pin = a.el.getBoundingClientRect().top, y = (el, end) => el.getBoundingClientRect()[end ? 'bottom' : 'top'] - pin, u = 2 / view[1];
			const intro = a.el.querySelector('.hero__intro'), edge = intro.getBoundingClientRect().right - parseFloat(getComputedStyle(intro).paddingRight), lines = [...a.el.querySelectorAll('.kinetic__phrase:first-child')];
			const run = document.createRange(); lines[0] && run.selectNodeContents(lines[0]);
			const spot = (b, w) => ({ b, s: Math.min((b - head) * u * 1.6, w * u / 1.16) });
			const over = spot(y(a.el.querySelector('.hero__meta')) - 18, view[0] * 0.8), by = wide && lines[1] ? spot(y(lines[1].closest('.kinetic__row')) - 10, edge - run.getBoundingClientRect().right - 40) : over;
			const best = by.s > over.s ? by : over;
			a.big = Math.min(best.s, wide ? 1 : 1.2);
			a.seat = [wide ? (edge - view[0] / 2) * u - a.big * 0.58 : 0, 1 - (head + best.b) / view[1]];
			return;
		}
		const box = a.copy, pin = a.el.getBoundingClientRect(), css = getComputedStyle(box), tall = a.el.clientHeight;
		const kids = () => [...box.children].filter((x) => { const c = getComputedStyle(x); return c.position !== 'absolute' && c.display !== 'none'; }).map((x) => x.getBoundingClientRect()).filter((r) => r.height > 0);
		const need = () => { const r = kids(); return r.length ? Math.max(...r.map((x) => x.bottom)) - Math.min(...r.map((x) => x.top)) : 0; };
		box.style.zoom = '';
		a.settle && a.settle();
		if (!a.row) { const room = wide ? tall - head - tall * 0.05 : tall * (a.name === 'sites' ? 0.6 : 0.62); for (let z = 1; need() > room && z > 0.66; ) box.style.zoom = (z -= 0.04).toFixed(2); }
		const inset = parseFloat(css.getPropertyValue('--side')) || 24, all = kids(), L = pin.left, T = pin.top;
		let room;
		if (a.row) {
			const top = all[0].top - T, title = box.querySelector('h2').getBoundingClientRect().bottom - T, words = Math.min(...a.items.map((x) => x.getBoundingClientRect().top)) - T;
			room = [0, Math.max(title, top) + tall * 0.035, view[0], words - tall * 0.04];
		} else if (wide) room = [box.getBoundingClientRect().right - L + view[0] * 0.035, head + tall * 0.02, view[0] - inset * (a.beside ? 1.7 : 1), tall * 0.95];
		else room = [inset, head * 0.92, view[0] - inset, Math.min(...all.map((r) => r.top)) - T - 26];
		/* Fit the pane in, with air for its tilt. */
		const w = Math.max(80, room[2] - room[0]), h = Math.max(80, room[3] - room[1]), asp = clamp(w / h, ...a.shape), k = a.row ? 0.97 : 0.92, ph = Math.min(h, w / asp) * k, pw = ph * asp, cx = (room[0] + room[2]) / 2, cy = (room[1] + room[3]) / 2, u = 2 / view[1];
		a.place = { x: (cx - view[0] / 2) * u, y: (view[1] / 2 - cy) * u, w: pw * u, h: ph * u, r: 0.05, t: wide ? 0.045 : 0.032 };
		for (const [n, v] of [['--px', cx - pw / 2], ['--py', cy - ph / 2], ['--pw', pw], ['--ph', ph]]) a.el.style.setProperty(n, v.toFixed(1) + 'px');
	};
	size();
	addEventListener('resize', size);
	if (ST) ST.addEventListener('refresh', size);
	new ResizeObserver(() => acts.forEach((a) => { a.top = a.box.getBoundingClientRect().top + scrollY; })).observe(main);

	/* ── One frame ─────────────────────────────────────────────────── */
	const pane = new Pane(), hand = new Pane(), row = [];
	let time = 0, mx = 0, my = 0, tx = 0, ty = 0, speed = 0, last = scrollY, way = 1, live = null, clear = false, was = null;
	addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') { tx = e.clientX / innerWidth * 2 - 1; ty = e.clientY / innerHeight * 2 - 1; } }, { passive: true });
	const locate = () => {
		const y = scrollY;
		for (const a of acts) {
			const at = (y - a.top) / view[1];
			if (at < (a.prev ? 0 : -1) || at >= a.span + (a.next ? 0 : 1)) continue;
			if (a.loose) return { a, at: at + 1, lift: at * 2, p: 0, cut: 0 };
			return { a, at, p: clamp(at / a.len), cut: a.next ? clamp((at - a.len) / a.tail) : 0, lift: at < 0 ? at * 2 : Math.max(0, at - a.span) * 2 };
		}
		return null;
	};
	/* The words of a scene are on while the scene itself is. */
	const cue = (now) => {
		const on = !now || now.a.loose || now.at < -0.7 ? null : now.cut < 0.2 ? now.a : now.cut > (now.a.next && now.a.next.row ? 0.9 : 0.6) ? now.a.next : null;
		if (on === live) return;
		live && live.box.classList.remove('is-live');
		live = on;
		live && live.box.classList.add('is-live');
	};
	/* A scene fetches its pictures while the one before it is playing. */
	const warm = (...set) => { for (const x of set) if (x && !x.warm) { x.warm = true; x.load && x.load(); } };
	const frame = (dt) => {
		const now = locate();
		cue(now);
		if (!now) { rest(); was = null; if (!clear) { clear = true; screen(W, H); gl.clearColor(0.051, 0.047, 0.043, 1); gl.clear(gl.COLOR_BUFFER_BIT); } return false; }
		clear = false;
		time += dt;
		const { a, p, cut, lift } = now, b = a.next, asp = W / H, cam = lens(asp);
		const s = { asp, w: W, h: H, time, mx, my, cut, at: now.at, lift, cam, fast: level > 1, fit: (x) => x.place };
		if (a.loose) { a.draw(s, page, final); screen(W, H); copy(final); was = a; return true; }
		warm(a, (time > 2 || cut > 0) && acts[acts.indexOf(a) + 1]);
		a.step(p, dt);
		const over = cut > 0.42, act = over ? b : a, jump = !was || (was !== a && was.next !== a && was.prev !== a);
		if (over) b.step(0, 0);
		was = a;
		/* Where the pane stands, and which picture it shows. */
		const k = inOut(span(cut, a.name === 'hero' ? 0.12 : 0.08, 0.94)), from = a.pose(s, p), pose = b ? blend(from, b.pose(s, 0), k) : from, sway = Math.sin(k * Math.PI);
		pose.z = (pose.z || 0) - sway * (a.name === 'hero' ? 0.25 : 0.3);
		const own = a.dark ? smooth(span(cut, 0.2, 0.8)) : 1;
		pose.ry += (mx * 0.07 + Math.sin(time * 0.45) * 0.012) * own; pose.rx += (my * 0.05 - clamp(speed * 0.03, -0.07, 0.07)) * own;
		pose.y += lift + Math.sin(time * 0.6) * 0.006 * own;
		const face = act.face(over ? 0 : p);
		pane.show(face, way, jump);
		pane.step(dt);

		const film = a.dark && cut < 0.72, look = { px: [W, H], shade: [a.dark ? 1 - smooth(span(cut, 0.05, 0.5)) : 0, ...(asp < 0.85 ? [0, 0.16, 0.62] : [1, 0.34, 0.9])], glow: 0.2 * own };
		const paint = () => {
			/* The row's other panes come out from behind the first. */
			const r = a.row ? a : b && b.row && over ? b : null;
			if (r) {
				const open = r === a ? 1 : smooth(span(cut, 0.55, 1));
				const order = r.items.map((_, i) => i).filter((i) => i && Math.abs(i - r.v) < 3.6).sort((q, w) => Math.abs(w - r.v) - Math.abs(q - r.v));
				for (const i of order) {
					const q = r.stand(s, i, open), one = row[i] || (row[i] = new Pane());
					one.show(r.faces[i], 1, true);
					one.draw(cam, { ...q, y: q.y + lift, ry: q.ry + mx * 0.05 }, { ...look, dim: q.dim * open, glow: 0.1 * open });
				}
			}
			pane.draw(cam, pose, { ...look, dim: pose.dim ?? from.dim ?? 1 });
			const q = a.beside ? a : b && b.beside && over ? b : null;
			if (q && q.phones) {
				const show = q === a ? 1 - smooth(span(cut, 0.02, 0.3)) : smooth(span(cut, 0.7, 1)), m = { ...pose }, g = q.phones[q.at(q === a ? p : 0)];
				if (g && show > 0.01) { hand.show(g, way, !hand.lit); hand.step(dt, 5.6); hand.lit = true; const f = q.phone(s, m); hand.draw(cam, { ...f, y: f.y - (1 - show) * 0.25, z: f.z + (1 - show) * 0.2, show }, { ...look, glow: 0, shadow: 0.16 }); }
				else hand.lit = false;
			} else hand.lit = false;
		};
		if (film) {
			page.open(); paint(); page.close();
			let first = true;
			const under = () => { if (first) { final.open(); copy(page); first = false; } };
			a.mark(s, under, page);
			under();
		} else { final.open(); paint(); }
		final.close();
		screen(W, H);
		copy(final);
		reel();
		return true;
	};

	/* ── Keep it running well, or step back ────────────────────────── */
	let slow = [], spent = 0, good = 0, bad = 0, climbs = 0, warmup = 4, shown = false, off = false;
	d.addEventListener('visibilitychange', () => { slow = []; spent = 0; });
	const stage = { acts, frame, size, settle() { pane.settle(); hand.settle(); }, pane, freeze: false, get level() { return level; }, set time(t) { time = t; } };
	window.akStage = Object.assign(cfg, { stage });
	const tick = (_t, ms) => {
		if (off || stage.freeze || d.hidden) return;
		const dt = Math.min(0.05, ms / 1000), v = (scrollY - last) / innerHeight / Math.max(0.008, ms / 1000);
		if (Math.abs(scrollY - last) > 0.5) way = scrollY > last ? 1 : -1;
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
		if (figures) { figuresHome.append(figures); figures.classList.remove('cue'); }
		gsap.ticker.remove(tick);
		rest();
		canvas.remove();
		root.classList.remove('has-stage', 'stage-on');
		acts.forEach((a) => { if (a.loose) return; a.el.classList.remove('act__pin'); a.made && a.made.remove(); a.el.querySelectorAll('.is-on').forEach((x) => x.classList.remove('is-on')); a.copy && (a.copy.style.zoom = ''); a.el.querySelectorAll('.cue').forEach((x) => { x.classList.remove('cue'); x.style.removeProperty('--i'); }); a.box.replaceWith(a.el); });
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
		const list = a.items || [], i = list.findIndex((x) => x.contains(e.target)), p = i >= 0 ? a.spot(i) : 0;
		if (a === live && (i < 0 || i === a.on)) return;
		const y = a.top + a.len * p * view[1] + 2;
		lenis ? lenis.scrollTo(y, { immediate: true }) : scrollTo(0, y);
	});
	return stage;
};
window.akOpenStage = open;
