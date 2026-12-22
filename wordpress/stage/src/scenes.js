/* What the pane shows in each section, and where it stands. A scene never draws
   over words: it is told which part of the screen its section leaves free and
   fits the pane into that. */
import { clamp, mix, span, smooth, out, steps } from './math.js';
import { photo, film, best, small } from './shots.js';
import { program, FULL, pass } from './gl.js';
import { glass, HOME } from './glass.js';

const still = (url, focus) => { const t = photo(url); return { tex: t, get ready() { return t.ready; }, focus }; };
const moving = (poster, src, focus) => { const f = film(poster, src); return { get tex() { return f.now; }, get lamp() { return f.still; }, get ready() { return f.now.ready; }, want() { f.want(); }, focus }; };
const focusOf = (el) => { const m = /(-?[\d.]+)%\s+(-?[\d.]+)%/.exec(getComputedStyle(el).objectPosition || ''); return m ? [m[1] / 100, m[2] / 100] : [0.5, 0.4]; };
/* The mark is cast in the brand's own orange. */
const AMBER = [0.5, 5.5, 13];
const src = (v) => (small() && v.dataset.srcSm ? v.dataset.srcSm : v.dataset.src);

/* Items that take turns: which one is on follows the scroll, its words follow it. */
class Turns {
	constructor(el, items) { this.el = el; this.items = items; this.n = items.length; this.faces = []; this.on = -1; }
	at(p) { return Math.min(this.n - 1, Math.floor(clamp(p) * this.n)); }
	spot(i) { return (i + 0.5) / this.n; }
	mark(i) {
		if (i === this.on) return;
		this.on = i;
		this.items.forEach((x, k) => x.classList.toggle('is-on', k === i));
		if (this.count) this.count.textContent = String(i + 1).padStart(2, '0');
	}
	dress(box) {
		if (this.constructor === Services) return;
		const p = Object.assign(document.createElement('p'), { className: 'act__count', innerHTML: `<span>01</span><i></i>${String(this.n).padStart(2, '0')}` });
		p.setAttribute('aria-hidden', 'true');
		box.append(p); this.made = p; this.count = p.firstElementChild; this.bar = p.querySelector('i');
	}
	face(p) { return this.faces[this.at(p)]; }
	step(p) { this.mark(this.at(p)); if (this.bar) this.bar.style.setProperty('--p', clamp(p).toFixed(3)); }
}

/* 1 — The film fills the screen; the mark hangs in front of it and opens. */
export class Hero {
	constructor(el) {
		this.el = el; this.len = 0.25; this.tail = 1.15; this.dark = 1;
		this.clips = [...el.querySelectorAll('.hero__clip')].map((v) => moving(v.poster, src(v), focusOf(v)));
		this.now = 0; this.k = 0; this.held = 0; this.born = 0;
		const me = this, reel = me.clips;
		/* One face for the whole reel: its films dissolve into each other. */
		this.reel = {
			get tex() { return reel[me.now].tex; }, get lamp() { return reel[me.now].lamp; }, get focus() { return reel[me.now].focus; }, get ready() { return true; },
			get next() { return me.k > 0 ? reel[me.then].tex : null; }, get focusNext() { return me.k > 0 ? reel[me.then].focus : null; }, get k() { return smooth(me.k); },
			want() { reel[me.now].want(); if (me.k > 0) reel[me.then].want(); },
		};
	}
	get then() { return (this.now + 1) % this.clips.length; }
	step(_p, dt) {
		this.born = Math.min(1, this.born + dt / 2.4);
		if (this.clips.length < 2) return;
		this.held += dt;
		if (this.held < 7) return;
		if (this.k === 0) { if (!this.clips[this.then].ready) return; this.el.dispatchEvent(new CustomEvent('ak:clip', { detail: this.then })); }
		this.k += dt / 1.4;
		if (this.k >= 1) { this.now = this.then; this.k = 0; this.held = 0; }
	}
	face() { return this.reel; }
	pose(s) { const e = 1.09 + 0.05 * (1 - out(this.born)); return { x: 0, y: 0, z: -0.06, w: 2 * s.asp * e, h: 2 * e, r: 0.03, t: 0.045 }; }
	/* Two letters of thick glass: they come together on arrival and part to let the pane through. */
	mark(s, into, page) {
		const tall = s.asp < 0.85, b = out(this.born), go = smooth(span(s.cut, 0.0, 0.62)), size = this.big || 0.9;
		if (go > 0.995 || size < 0.36) return;
		const at = this.seat || [0, 0.4], turn = -0.24 + Math.sin(s.time * 0.3) * 0.09 + s.mx * 0.16;
		glass(into, s.w, s.h, [0, 1].map((i) => {
			const d = i ? 1 : -1, off = (1 - b) * 0.35 + go * (tall ? 1.2 : i ? 1.5 : 2.4);
			return { i, s: size, p: [at[0] + HOME[i][0] * size + d * off, at[1] + HOME[i][1] * size + Math.sin(s.time * 0.5) * 0.008, 0.42 + go * 0.5], r: [0.05 - s.my * 0.08, turn + d * (go * 0.9 + (1 - b) * 0.7), 0], show: Math.min(1, b * 2.5) };
		}), s.cam, { page, time: s.time, light: s.time * 0.03 + go + s.mx * 0.25, fast: s.fast, deep: 0.8, tint: AMBER });
	}
}

/* 2 — The film draws back into a pane beside the statement. */
export class Idea {
	constructor(el) { this.el = el; this.len = 0.55; this.tail = 0.8; this.shape = [0.78, 1.5]; }
	face() { return this.prev ? this.prev.face(0) : null; }
	step(p, dt) { this.prev && this.prev.step(p, dt); }
	pose(s, p) { return { ...s.fit(this), ry: -0.17 + 0.06 * p, rx: 0.02 }; }
}

/* 3 — Six services, a photograph each. */
export class Services extends Turns {
	constructor(el) { super(el, [...el.querySelectorAll('.svc__item')]); this.len = 0.46 * this.n; this.tail = 0.85; this.shape = small() ? [0.74, 1.2] : [0.7, 0.78]; }
	/* Room for the longest description, so nothing around the list moves when another one opens. */
	settle() {
		const list = this.items[0].parentElement, was = this.items.map((x) => x.classList.contains('is-on'));
		list.style.minHeight = ''; list.classList.add('is-still');
		const tall = this.items.map((x) => { this.items.forEach((y) => y.classList.toggle('is-on', y === x)); return list.offsetHeight; });
		this.items.forEach((x, i) => x.classList.toggle('is-on', was[i]));
		list.style.minHeight = Math.max(...tall) + 'px';
		requestAnimationFrame(() => list.classList.remove('is-still'));
	}
	load() { this.faces = this.items.map((x) => { const a = x.querySelector('[data-svc-img]'); return still(a.dataset.svcFull || a.dataset.svcImg, [0.5, 0.43]); }); }
	pose(s) { return { ...s.fit(this), ry: -0.15, rx: 0.015 }; }
}

/* 4 — Websites: the page on the pane, its phone version on a small one in front. */
export class Sites extends Turns {
	constructor(el) {
		super(el, [...el.querySelectorAll('.card')]); this.len = 0.5 * this.n; this.tail = 0.95; this.shape = [1.6, 1.6]; this.beside = true;
	}
	load() {
		const shot = (x, q) => { const i = x.querySelector(q); return i ? still(best(i), [0.5, 0]) : null; };
		this.faces = this.items.map((x) => shot(x, '.screens__browser img') || shot(x, 'img'));
		this.phones = this.items.map((x) => shot(x, '.screens__phone img'));
	}
	pose(s) { const f = s.fit(this); return { ...f, ry: -0.13, rx: 0.015, r: 0.035, t: 0.035 }; }
	/* Stands on the lower corner of the big pane. */
	phone(s, m) { const h = m.h * 0.78, w = h * 0.47; return { x: m.x + m.w / 2 - w * (s.asp < 0.85 ? 0.62 : 0.55), y: m.y - m.h / 2 + h * 0.36, z: 0.3, w, h, ry: m.ry - 0.05, rx: m.rx, r: 0.045, t: 0.03 }; }
}

/* 5 — Shoots and shows: a row of panes, the one in the middle facing the reader. */
export class Work extends Turns {
	constructor(el) {
		super(el, [...el.querySelectorAll('.work__track > .card')]); this.len = 0.5 * this.n; this.tail = 0; this.shape = [0.68, 0.72]; this.row = true; this.v = 0;
	}
	load() { this.faces = this.items.map((x) => { const i = x.querySelector('.card__media img'); return still(best(i), focusOf(i)); }); }
	at(p) { return Math.round(steps(p, this.n, 0.42)); }
	spot(i) { return this.n > 1 ? i / (this.n - 1) : 0; }
	face() { return this.faces[0]; }
	step(p) { this.v = steps(p, this.n, 0.42); super.step(p); }
	pose(s) { return this.stand(s, 0, 1); }
	stand(s, i, open) {
		const f = s.fit(this), o = i - this.v, a = Math.min(1, Math.abs(o)), far = Math.max(0, Math.abs(o) - 1);
		return { ...f, x: f.x + Math.sign(o) * (a * 1.16 + far * 0.86) * f.w * mix(0.3, 1, open), z: -a * 0.42 - far * 0.3 - (1 - open) * a * 0.9, ry: -Math.sign(o) * Math.min(0.62, a * 0.5 + far * 0.1), dim: mix(1, 0.42, a) * mix(1, 0.75, Math.min(1, far)) };
	}
}

/* 6 — The two runway platforms, a film each. */
export class Platforms extends Turns {
	constructor(el) {
		super(el, [...el.querySelectorAll('.platform')]); this.len = 0.75 * this.n; this.tail = 0; this.shape = [1.05, 1.6];
	}
	load() { this.faces = this.items.map((x) => { const v = x.querySelector('video'), i = x.querySelector('img'); return v ? moving(v.poster, src(v), focusOf(v)) : still(best(i), focusOf(i)); }); }
	pose(s) { return { ...s.fit(this), ry: -0.15, rx: 0.015 }; }
}

/* 7 — The mark again, whole, behind the footer's first line. The glass is lit
   from behind by lamps only it can see; the page around it stays dark. */
const LAMPS = `in vec2 u;out vec4 o;uniform float asp;uniform vec2 c;uniform float p;uniform float own;
float h(vec2 q){return fract(sin(dot(q,vec2(12.9898,78.233)))*43758.5453);}
void main(){vec2 q=(u-c)*vec2(asp,1.);float r=length(q*vec2(.8,1.1));vec3 k=vec3(.051,.047,.043);
if(own>.5){float a=q.x*.8+q.y*.6;k+=vec3(1.,.93,.84)*(.95*exp(-pow((a+.10)/.13,2.))+.55*exp(-pow((a-.20)/.07,2.))+.30*exp(-r*r*5.))*p;}
else k+=vec3(.55,.24,.10)*exp(-r*r*13.)*.15*p;
k+=(h(gl_FragCoord.xy)-.5)*.008;o=vec4(k,1.);}`;
export class Finale {
	constructor(el) { this.el = el; this.loose = true; this.lamps = program(FULL, LAMPS); }
	draw(s, page, final) {
		const tall = s.asp < 0.85, seat = this.seat || { x: 0, y: 0, h: 0.8 }, e = out(clamp(s.at * 1.1)), size = Math.min(seat.h * 1.5, s.asp * (tall ? 1.5 : 1.1)), y = seat.y + s.lift;
		const u = { asp: s.asp, c: [0.5 + seat.x / s.asp / 2, 0.5 + (y - 0.02) / 2], p: e };
		page.open(); pass(this.lamps, { ...u, own: 1 }); page.close();
		let first = true;
		const under = () => { if (first) { final.open(); pass(this.lamps, { ...u, own: 0 }); first = false; } };
		const turn = mix(1.2, -0.2, e) + Math.sin(s.time * 0.3) * 0.12 + s.mx * 0.2;
		glass(under, s.w, s.h, [0, 1].map((i) => { const d = i ? 1 : -1; return { i, s: size, p: [seat.x + HOME[i][0] * size * Math.cos(turn) + d * (1 - e) * 0.9, y + HOME[i][1] * size, 0.2 - HOME[i][0] * size * Math.sin(turn)], r: [0.06 - s.my * 0.08, turn, 0], show: Math.min(1, e * 3) }; }), s.cam, { page, time: s.time, light: s.time * 0.03 + e + s.mx * 0.3, fast: s.fast, deep: 0.8, tint: AMBER });
		under();
		final.close();
	}
}
