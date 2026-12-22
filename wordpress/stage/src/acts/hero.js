/* Opening: the headline's three rows are a hall of letters around the camera,
   the film runs on the far wall, the glass mark hangs in the middle. */
import { program, FULL, pass, sheet, draw } from '../gl.js';
import { persp, view, mix, out, inOut, span, smooth, apply, trs } from '../math.js';
import { strip, parts } from '../type.js';
import { film, small } from '../shots.js';
import { glass, HOME, HEART } from '../glass.js';

const WALL = `in vec2 u;out vec4 o;uniform sampler2D a;uniform sampler2D b;uniform float ia;uniform float ib;uniform float asp;uniform float k;uniform vec2 pan;uniform float zoom;uniform float dim;
vec2 fit(vec2 p,float i){return asp>i?vec2(p.x,(p.y-.5)*i/asp+.5):vec2((p.x-.5)*asp/i+.5,p.y);}
void main(){vec2 p=u-.5;p*=1.-.10*dot(p,p)*2.;p=p/zoom+.5+pan;
/* one film gives way to the next behind a passing row of fluted glass */
float n=floor(u.x*22.),l=fract(u.x*22.)*2.-1.,e=clamp(k*2.2-n/22.*1.2,0.,1.),w=sin(e*3.14159);vec2 q=p+vec2(-l*.055*w,0.);
vec3 c=mix(textureLod(a,clamp(fit(q,ia),.002,.998),w*2.).rgb,textureLod(b,clamp(fit(q,ib),.002,.998),w*2.).rgb,step(l*.5+.5,e));c+=w*.12*exp(-pow((l+.5)/.16,2.));
float y=1.-u.y,g=y<.24?mix(.72,.18,y/.24):y<.52?mix(.18,.26,(y-.24)/.28):y<.82?mix(.26,.86,(y-.52)/.3):mix(.86,1.,(y-.82)/.18);float v=clamp((length((vec2(u.x,y)-vec2(.5,.38))/vec2(1.3,.9))-.35)/.65,0.,1.)*.7;g=1.-(1.-g)*(1.-v);if(asp<.85)g=max(g,smoothstep(.36,.52,y)*.74);
o=vec4(mix(c,vec3(.051,.047,.043),1.-(1.-g)*dim),1.);}`;
const ROW_V = `layout(location=0) in vec2 a;out vec2 t;out float th;uniform mat4 P;uniform mat4 V;uniform float R;uniform float y;uniform float h;uniform float len;uniform float at;uniform float wave;
void main(){th=(a.x-.5)*5.4;float r=R;vec3 p=vec3(sin(th)*r,y+(a.y-.5)*h+sin(th*2.+wave)*wave*.0,-cos(th)*r);t=vec2(th*6./len+at,a.y);gl_Position=P*V*vec4(p,1.);}`;
const ROW_F = `in vec2 t;in float th;out vec4 o;uniform sampler2D map;uniform float side;uniform float al;
void main(){vec4 c=texture(map,t);if(side>=0.){float m=smoothstep(.35,.65,c.a);vec3 e=mix(vec3(.13,.05,.02),vec3(.80,.33,.08),side*side)*(0.75+.35*sin(th*3.+1.));o=vec4(e,1.)*m*al;}else o=c*al;}`;

export default class Hero {
	constructor(el) {
		this.el = el;
		this.len = 0.7; this.tail = 1.15;
		this.wall = program(FULL, WALL); this.row = program(ROW_V, ROW_F); this.band = sheet(150, 1);
		this.clips = [...el.querySelectorAll('.hero__clip')].map((v) => film(v.poster, small() && v.dataset.srcSm ? v.dataset.srcSm : v.dataset.src));
		this.rows = [...el.querySelectorAll('.kinetic__row')].slice(0, 3).map((r) => {
			const line = r.classList.contains('kinetic__row--outline'), p = r.querySelector('.kinetic__phrase');
			return { line, map: strip([['', 'gap'], ...parts(p, line ? 'line' : 'solid'), ['', 'gap'], ['/', 'slash']], { px: 360 }), dir: Number(r.dataset.dir) || -1, speed: Number(r.dataset.speed) || 0.5, at: 0.1 };
		});
		this.now = 0; this.was = 0; this.k = 1; this.held = 0; this.born = 0;
	}
	get films() { return this.clips; }
	step(dt, s) {
		this.born = Math.min(1, this.born + dt / 2.6);
		this.held += dt;
		this.k = Math.min(1, this.k + dt / 1.5);
		if (this.held > 7 && s.cut <= 0 && this.clips.length > 1) { this.held = 0; this.was = this.now; this.now = (this.now + 1) % this.clips.length; this.k = 0; this.el.dispatchEvent(new CustomEvent('ak:clip', { detail: this.now })); }
		for (const r of this.rows) r.at -= r.dir * r.speed * dt * 0.05 * (1 + Math.min(9, Math.abs(s.speed) * 5));
	}
	camera(s) {
		const { asp, mx, my, p, cut } = s, tall = asp < 0.85, b = out(this.born), fov = tall ? 1.15 : 1.0;
		const z = mix(4.4, 1.8, b), e = inOut(Math.min(1, p / 1)), mark = this.mark(s);
		/* The dive: the camera goes for the widest part of the letter and through it. */
		const goal = apply(trs(mark[0].p, [0, 0, 0], mark[0].s), HEART[0]), k = smooth(span(cut, 0, 0.92));
		const near = 0.09, far = z - goal[2], d = far * (near / far) ** k;
		const pos = [mix(mx * 0.35, goal[0], 1 - (1 - k) ** 2.2), mix(-my * 0.2 + e * 0.12, goal[1], 1 - (1 - k) ** 2.2), goal[2] + d];
		const rot = [my * 0.03 * (1 - k), -mx * 0.07 * (1 - k), (1 - b) * 0.32 + k * (1 - k) * -0.5];
		return { P: persp(fov, asp, 0.01), V: view(pos, rot), k };
	}
	mark(s) {
		const { asp, time, p, cut, mx, my } = s, tall = asp < 0.85, b = out(this.born), size = tall ? 2.35 : 4.3, at = tall ? [0.06, 1.12, -2.6] : [1.2, 0.30, -2.7], e = inOut(p), k = smooth(span(cut, 0, 0.7));
		const turn = Math.sin(time * 0.42) * 0.2 + mx * 0.3, apart = (1 - b) * 3.2 + e * 0.35 + k * 1.6;
		return [0, 1].map((i) => {
			const d = i ? 1 : -1, still = i ? 1 : 1 - k;
			return { i, s: size, p: [at[0] + HOME[i][0] * size * Math.cos(turn * 0.6) + d * apart * (tall ? 0.5 : 0.62) * (i ? 1 : 1 - k), at[1] + HOME[i][1] * size + Math.sin(time * 0.6 + i) * 0.05 + (i ? k * 0.6 : 0), at[2] + d * Math.sin(turn) * 0.3 + (1 - b) * 1.4],
				r: [(0.05 - my * 0.14 + Math.sin(time * 0.33) * 0.05) * still, (turn - d * e * 0.55 - (1 - b) * d * 2.2 + (i ? k * 1.8 : 0)) * still, (1 - b) * d * 0.5 * still], show: Math.min(1, b * 3) };
		});
	}
	page(s) {
		const { asp, mx, my, p, cut } = s, A = this.clips[this.was], B = this.clips[this.now], c = this.camera(s), tall = asp < 0.85, b = out(this.born);
		B && B.want(); this.k < 1 && A && A.want();
		const r = (f) => (f ? f.now.w / f.now.h : 1.78);
		pass(this.wall, { a: A && A.now, b: B && B.now, ia: r(A), ib: r(B), asp, k: this.k, pan: [mx * 0.018, -my * 0.012], zoom: 1.12 + 0.1 * (1 - b) + 0.5 * c.k * c.k, dim: 1 });
		const low = asp > 1.85, h = tall ? 0.94 : low ? 1.36 : 1.62, gap = tall ? 0.82 : low ? 1.16 : 1.40, mid = tall ? 1.95 : low ? 0.72 : 0.42;
		this.rows.forEach((row, i) => {
			const y = mid + (1 - i) * gap, u = { P: c.P, V: c.V, y: y + (1 - i) * c.k * 1.4, h, len: h * row.map.ratio, at: row.at + (1 - b) * row.dir * 0.9 + p * row.dir * -0.05, wave: 0, map: row.map, al: Math.min(1, b * 2) * (1 - span(cut, 0.45, 0.8)) };
			if (row.line) return draw(this.row, this.band, { ...u, R: 6, side: -1 }, { blend: true });
			const n = s.fast ? 7 : 14;
			for (let k = n; k > 0; k--) draw(this.row, this.band, { ...u, R: 6 + (k / n) * 0.42, side: 1 - k / n }, { blend: true });
			draw(this.row, this.band, { ...u, R: 6, side: -1 }, { blend: true });
		});
	}
	glass(s, into, page, next) {
		const c = this.camera(s), m = this.mark(s), a = smooth(span(s.cut, 0.12, 0.62)), flat = smooth(span(s.cut, 0.55, 0.9));
		m[0].inside = next ? a : 0; m[0].still = next ? flat : 0; m[1].inside = next ? a * 0.9 : 0;
		glass(into, s.w, s.h, m.map((q) => ({ ...q, next })), c, { page, time: s.time, light: s.time * 0.05 + s.p * 1.2 + s.mx * 0.4, fast: s.fast });
	}
}
