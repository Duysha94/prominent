/* The two runway platforms: each one's film fills the frame, and the mark in
   front bends it. Between them the letters part, turn and close again. */
import { program, FULL, pass } from '../gl.js';
import { persp, view, mix, steps, inOut, span, smooth } from '../math.js';
import { film, small } from '../shots.js';
import { glass, HOME } from '../glass.js';

const SCREEN = `in vec2 u;out vec4 o;uniform sampler2D a;uniform sampler2D b;uniform float ia;uniform float ib;uniform float asp;uniform float k;uniform float time;uniform float tall;uniform vec2 pan;uniform vec2 fa;uniform vec2 fb;
vec2 fit(vec2 p,float i,vec2 f){if(tall>.5){p.y=(p.y-.36)/.64;float s=asp/.64;return vec2((p.x-.5)*s/i+f.x,p.y);}return asp>i?vec2(p.x,(p.y-.5)*i/asp+.5):vec2((p.x-.5)*asp/i+.5,p.y);}
void main(){float e=k*1.36-.18;float wave=.05*sin(u.x*5.+time*.5)+.03*sin(u.x*11.-time*.8);float l=1.-u.y+wave-e;float m=smoothstep(.05,-.05,l);float lens=exp(-pow(l/.13,2.))*step(.001,k)*step(k,.999);vec2 off=vec2(cos(u.x*5.+time*.5)*.012,-l*.9)*lens;
vec2 p=(u-.5)*.94+.5+pan;vec3 A=texture(a,clamp(fit(p+off+vec2(0.,k*.10),ia,fa),.003,.997)).rgb,B=texture(b,clamp(fit(p-off-vec2(0.,(1.-k)*.10),ib,fb),.003,.997)).rgb;vec3 c=mix(A,B,m);c+=vec3(1.,.9,.82)*lens*.10;
float s=tall<.5?1.-(1.-smoothstep(.62,.22,u.x)*.88)*(1.-smoothstep(.5,.0,u.y)*.5):smoothstep(.62,.36,u.y);c=mix(c,vec3(.04,.035,.032),s);c*=1.-(tall>.5?.86*smoothstep(.66,.88,u.y):.4*smoothstep(.82,1.,u.y));o=vec4(c,1.);}`;

export default class Platforms {
	constructor(el) {
		this.el = el; this.cards = [...el.querySelectorAll('.platform')]; this.n = this.cards.length; this.len = 0.95 * this.n; this.tail = 0;
		this.scr = program(FULL, SCREEN); this.films = [];
	}
	load() { if (!this.films.length) this.films = this.cards.map((c) => { const v = c.querySelector('video'), i = c.querySelector('img'); return v ? film(v.poster, small() && v.dataset.srcSm ? v.dataset.srcSm : v.dataset.src) : film(i && i.src); }); }
	step(_dt, s) {
		this.v = steps(s.p, this.n, 0.5);
		const i = Math.round(this.v);
		if (i !== this.on) { this.on = i; this.cards.forEach((x, k) => x.classList.toggle('is-on', k === i)); }
	}
	spot(i) { return this.n > 1 ? i / (this.n - 1) : 0; }
	page(s) {
		const i = Math.min(this.n - 1, Math.floor(this.v)), f = this.v - i, A = this.films[i], B = this.films[Math.min(this.n - 1, i + 1)], r = (x) => x.now.w / x.now.h || 1.78;
		A.want(); if (f > 0.02) B.want();
		pass(this.scr, { a: A.now, b: B.now, ia: r(A), ib: r(B), asp: s.asp, k: f, time: s.time, tall: s.asp < 0.85 ? 1 : 0, pan: [s.mx * 0.01, -s.my * 0.008 + (s.p - 0.5) * 0.02], fa: [i ? 0.24 : 0.5, 0], fb: [0.24, 0] });
	}
	glass(s, into, page) {
		const { asp, mx, my, time } = s, tall = asp < 0.85, i = Math.min(this.n - 1, Math.floor(this.v)), f = this.v - i, part = Math.sin(smooth(f) * Math.PI), size = tall ? 2.55 : 5.5, at = tall ? [0.05, 1.35] : [1.75, 0.35], cam = { P: persp(0.66, asp, 0.1), V: view([mx * 0.35, -my * 0.2, 9], [0, -mx * 0.02, 0]) };
		const turn = mix(-0.34, 0.30, inOut(s.p)) + Math.sin(time * 0.3) * 0.10 + mx * 0.22;
		glass(into, s.w, s.h, [0, 1].map((k) => { const d = k ? 1 : -1; return { i: k, s: size, p: [at[0] + HOME[k][0] * size * Math.cos(turn) + d * part * (tall ? 0.4 : 0.75), at[1] + HOME[k][1] * size + d * part * -0.35 + Math.sin(time * 0.5 + k) * 0.05, d * -Math.sin(turn) * size * 0.2 + part * 0.8], r: [0.08 - my * 0.10 + part * d * 0.35, turn + smooth(f) * Math.PI * d * 0 + part * d * 1.25, part * -d * 0.18] }; }), cam, { page, time, light: time * 0.05 + s.p * 2 + mx * 0.4, fast: s.fast, deep: 1.0 });
	}
}
