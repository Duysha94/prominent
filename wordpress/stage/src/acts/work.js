/* Shoots and shows: the reader stands inside a round hall. Six projects hang
   in front, the studio's archive covers the wall behind them. */
import { program, FULL, pass, sheet, draw } from '../gl.js';
import { persp, view, mix, steps, clamp, span, out, inOut } from '../math.js';
import { photo, best, small } from '../shots.js';

const DARK = `in vec2 u;out vec4 o;uniform float asp;void main(){vec2 p=(u-vec2(.5,.55))*vec2(asp,1.);o=vec4(vec3(.051,.047,.043)+vec3(.10,.055,.03)*exp(-dot(p,p)*2.4),1.);}`;
const ARC_V = `layout(location=0) in vec2 a;out vec2 u;out float th;out float y;uniform mat4 P;uniform mat4 V;uniform float R;uniform float mid;uniform float wide;uniform vec2 yy;uniform float bend;
void main(){u=a;th=mid+(a.x-.5)*wide;y=mix(yy.x,yy.y,a.y);float r=R-bend*sin(a.x*3.14159);gl_Position=P*V*vec4(sin(th)*r,y,-cos(th)*r,1.);}`;
const ARC_F = `in vec2 u;in float th;in float y;out vec4 o;uniform sampler2D map;uniform float im;uniform float box;uniform float lit;uniform float look;uniform float rad;uniform float slide;uniform float al;
void main(){vec2 s=vec2(box,1.);vec2 q=abs((u-.5)*s)-(s*.5-rad);float e=length(max(q,0.))+min(max(q.x,q.y),0.)-rad;float m=1.-smoothstep(-fwidth(e),fwidth(e),e);if(m<=0.)discard;vec2 p=box>im?vec2(u.x,(u.y-.5)*im/box+.5+.5*(1.-im/box)*.6):vec2((u.x-.5)*box/im+.5,u.y);p=(p-.5)*.90+.5;p.x+=slide*.045;vec3 c=texture(map,p).rgb;
float d=mod(th-look+3.14159,6.28318)-3.14159;float l=lit*(d<0.?mix(1.,.10,smoothstep(.26,.62,-d)):mix(1.,.45,smoothstep(.3,1.1,d)));c=mix(vec3(.051,.047,.043),c,l);c+=vec3(1.,.80,.62)*.16*(1.-smoothstep(0.,.006,abs(e+.004)))*l;o=vec4(c,1.)*m*al;}`;

export default class Work {
	constructor(el, data) {
		this.el = el; this.cards = [...el.querySelectorAll('.card')]; this.n = this.cards.length; this.old = data.archive || [];
		this.len = 0.46 * this.n; this.tail = 0;
		this.dark = program(FULL, DARK); this.arc = program(ARC_V, ARC_F); this.flat = sheet(14, 1); this.set = []; this.wall = [];
	}
	load() {
		if (this.set.length) return;
		this.set = this.cards.map((c) => photo(best(c.querySelector('img'))));
		this.wall = this.old.slice(0, small() ? 18 : 36).map((u) => photo(u));
	}
	lay(tall, asp) {
		/* Side by side along the wall, each as wide as its own picture. */
		const R = 5, h = tall ? (asp > 0.53 ? 1.75 : 2.25) : 3.15; let at = 0;
		return this.set.map((t) => { const im = t.ready ? t.w / t.h : 0.667, hh = im > 1 ? h * (tall ? 0.62 : 0.74) : h, w = Math.min(hh * im, tall ? 2.6 : 4.4), a = w / R, mid = at + a / 2; at += a + (tall ? 0.16 : 0.12); return { t, im, h: hh, w, a, mid }; });
	}
	step(_dt, s) {
		this.v = steps(s.p, this.n, 0.42);
		const i = clamp(Math.round(this.v), 0, this.n - 1);
		if (i !== this.on) { this.on = i; this.cards.forEach((x, k) => x.classList.toggle('is-on', k === i)); }
	}
	spot(i) { return this.n > 1 ? i / (this.n - 1) : 0; }
	page(s) {
		const { asp, mx, my, time, lead } = s, tall = asp < 0.85, L = this.lay(tall, asp), i = Math.min(this.n - 1, Math.floor(this.v)), f = this.v - i, a = L[i].mid, b = L[Math.min(this.n - 1, i + 1)].mid, look = mix(a, b, f) + (1 - out(lead)) * -1.1, away = Math.sin(f * Math.PI);
		pass(this.dark, { asp });
		const shift = tall ? 0 : -0.17, turn = -(look + shift) - mx * 0.05, z = mix(0.2, 1.5, away) + (1 - out(lead)) * 2.4, back = [-Math.sin(look) * z, 0, Math.cos(look) * z];
		const P = persp(tall ? 1.02 : 0.86, asp, 0.05), V = view(back, [-my * 0.03, turn, away * 0.025 * Math.sign(s.speed || 0)]);
		/* the archive, turning at its own pace */
		const N = this.wall.length;
		if (N) {
			const R = 9, h = 2.05, gap = 0.18, w = h * 0.667, per = Math.floor((Math.PI * 2 * R) / (w + gap)), da = (Math.PI * 2) / per, own = look * 0.42;
			for (let r = 0; r < 4; r++) for (let k = 0; k < per; k++) {
				const th = k * da + (r % 2) * da * 0.5 + own + time * 0.004 * (r % 2 ? 1 : -1), rel = Math.abs(((th - look - shift + Math.PI * 9) % (Math.PI * 2)) - Math.PI);
				if (rel > 0.95 + (asp > 1 ? asp * 0.18 : 0)) continue;
				const t = this.wall[(k * 5 + r * 11) % N];
				draw(this.arc, this.flat, { P, V, R, mid: th, wide: w / R, yy: [(r - 2) * (h + gap) + gap / 2, (r - 1) * (h + gap) - gap / 2], bend: 0, map: t, im: 0.667, box: w / h, lit: 0.30 + 0.12 * away, look: look + shift, rad: 0.02, slide: 0, al: 1 }, { blend: true });
			}
		}
		L.forEach((c, k) => {
			if (Math.abs(c.mid - look) > 1.7) return;
			const on = 1 - clamp(Math.abs(k - this.v)), up = tall ? (asp > 0.53 ? 0.36 : 0.24) : 0.1, h = c.h * (1 + 0.05 * on);
			draw(this.arc, this.flat, { P, V, R: 5 - on * 0.25, mid: c.mid, wide: c.a * (1 + 0.05 * on), yy: [up - h / 2, up + h / 2], bend: clamp(s.speed * 0.25, -0.35, 0.35), map: c.t, im: c.im, box: c.w / c.h, lit: 1, look, rad: 0.022, slide: k - this.v, al: 1 }, { blend: true });
		});
	}
}
