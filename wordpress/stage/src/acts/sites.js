/* The websites: real screens hanging in space, one behind another. Scrolling
   flies past each one; the phone version travels a little ahead of it. */
import { gl, program, FULL, pass, sheet, draw, texture, fill } from '../gl.js';
import { persp, view, mix, steps, clamp, span, trs, out } from '../math.js';
import { photo, best, small } from '../shots.js';

const AIR = `in vec2 u;out vec4 o;uniform vec3 hue;uniform float asp;uniform vec2 at;uniform sampler2D map;
void main(){vec2 p=(u-at)*vec2(asp,1.);vec3 c=vec3(.051,.047,.043);vec3 g=textureLod(map,vec2(.5)+(u-at)*.55,6.5).rgb;float f=exp(-dot(p,p)*1.5);c+=(g*.62+hue*.10)*f*.62;c+=vec3(.95,.40,.10)*.10*exp(-dot(p-vec2(.75,-.6),p-vec2(.75,-.6))*2.2);o=vec4(c,1.);}`;
const SLAB_V = `layout(location=0) in vec2 a;out vec2 u;out vec3 w;out vec3 n;uniform mat4 P;uniform mat4 MV;uniform vec2 size;uniform float bow;uniform float z;
void main(){u=a;vec2 q=(a-.5)*size;float x=q.x;vec3 p=vec3(q,z+bow*x*x);w=(MV*vec4(p,1.)).xyz;n=mat3(MV)*normalize(vec3(-2.*bow*x,0.,1.));gl_Position=P*vec4(w,1.);}`;
const SLAB_F = `in vec2 u;in vec3 w;in vec3 n;out vec4 o;uniform sampler2D map;uniform vec2 size;uniform float rad;uniform float side;uniform float al;uniform float dim;uniform float sweep;
void main(){vec2 q=abs((u-.5)*size)-(size*.5-rad);float e=length(max(q,0.))+min(max(q.x,q.y),0.)-rad;float aa=fwidth(e);float m=1.-smoothstep(-aa,aa,e);if(m<=0.)discard;vec3 I=normalize(w),N=normalize(n);bool back=dot(N,I)>0.;if(back)N=-N;vec3 R=reflect(I,N);
float key=pow(max(dot(R,normalize(vec3(-.55,.65,.52))),0.),30.),rim=1.-smoothstep(0.,aa*1.6+.012,abs(e+.006));float F=pow(1.-max(dot(-I,N),0.),4.);
vec3 c;if(side>0.){c=mix(vec3(.045,.04,.038),vec3(.32,.22,.16),pow(clamp(-N.x*.5+.5+(u.y-.5)*.5,0.,1.),2.))*mix(.5,1.,side);c+=rim*vec3(1.,.62,.36)*.45*side;}
else{c=back?vec3(.05,.045,.042):texture(map,u).rgb;float g=u.x*.8+u.y*.6-sweep;c+=vec3(1.)*.10*smoothstep(.16,.0,abs(g))+vec3(1.)*.05*smoothstep(.05,.0,abs(g-.27));c+=key*.25+F*vec3(.5,.42,.38)*.5;c=mix(c,vec3(1.,.90,.82),rim*.55);}
o=vec4(mix(vec3(.051,.047,.043),c,dim),1.)*m*al;}`;

export default class Sites {
	constructor(el) {
		this.el = el; this.cards = [...el.querySelectorAll('.card')].filter((c) => c.querySelector('.screens__view img')); this.n = this.cards.length;
		this.len = 0.5 * this.n; this.tail = 1.25;
		this.air = program(FULL, AIR); this.slab = program(SLAB_V, SLAB_F); this.flat = sheet(24, 1); this.set = []; this.hue = [0.2, 0.2, 0.2];
	}
	load() {
		if (this.set.length) return;
		this.set = this.cards.map((c) => {
			const wide = c.querySelector('.screens__view img'), tall = c.querySelector('.screens__screen img'), bar = c.querySelector('.screens__bar span');
			return { screen: this.window(best(wide), bar ? bar.textContent : ''), phone: tall ? photo(best(tall), { cap: 1024 }) : null };
		});
	}
	/* The screenshot inside its browser window, as one picture. */
	window(url, name) {
		const t = texture(), img = Object.assign(new Image(), { crossOrigin: 'anonymous' });
		img.src = url;
		img.decode().then(() => {
			const w = small() ? 1000 : 1536, bar = Math.round(w * 0.031), h = Math.round(w * img.naturalHeight / img.naturalWidth) + bar, c = Object.assign(document.createElement('canvas'), { width: w, height: h }), x = c.getContext('2d');
			x.fillStyle = '#1c1917'; x.fillRect(0, 0, w, h);
			x.imageSmoothingQuality = 'high';
			x.drawImage(img, 0, bar, w, h - bar);
			['#f37021', '#5a534b', '#5a534b'].forEach((f, i) => { x.fillStyle = f; x.beginPath(); x.arc(bar * (0.75 + i * 0.6), bar / 2, bar * 0.15, 0, 7); x.fill(); });
			x.fillStyle = '#b0a99d'; x.font = `500 ${bar * 0.42}px "JetBrains Mono"`; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(name, w / 2, bar / 2);
			fill(t, c); t.ratio = w / h;
		}).catch(() => {});
		return t;
	}
	step(dt, s) {
		this.v = steps(s.p, this.n, 0.5) + (s.lead < 1 ? (out(s.lead) - 1) * 0.9 : 0);
		const i = clamp(Math.round(this.v), 0, this.n - 1);
		if (i !== this.on) { this.on = i; this.cards.forEach((x, k) => x.classList.toggle('is-on', k === i)); }
	}
	spot(i) { return this.n > 1 ? i / (this.n - 1) : 0; }
	page(s) {
		const { asp, mx, my, time, cut } = s, tall = asp < 0.85, u = this.v, P = persp(0.66, asp, 0.1), V = view([mx * 0.45, -my * 0.28, 9], [my * 0.025, -mx * 0.045, 0]), near = this.set[clamp(Math.round(u), 0, this.n - 1)];
		pass(this.air, { hue: this.hue, asp, at: tall ? [0.5, 0.62] : [0.66, 0.52], map: near && near.screen });
		const W = tall ? 2.5 : 5.7, x0 = tall ? 0.06 : 1.35, y0 = tall ? 0.42 : 0.12;
		for (let i = this.n - 1; i >= 0; i--) {
			const d = i - u;
			if (d < -1.02 || d > 4.2) continue;
			const g = Math.max(d, 0), l = Math.max(-d, 0), t = this.set[i];
			const p = [x0 + g * (tall ? 0.5 : 1.15) + l * l * (tall ? 2.2 : 3.4), y0 + g * (tall ? 0.5 : 0.42) + l * l * (tall ? 3.4 : 2.6), -g * 3.1 + l * 5.4], r = [0.03 - l * 0.75, -0.30 - g * 0.10 - l * 0.85 + Math.sin(time * 0.35 + i) * 0.025, l * 0.28 + g * 0.012];
			const al = clamp(1 - span(l, 0.72, 1)) * clamp(4.2 - d), dim = 1 / (1 + g * 0.75), H = W / (t.screen.ratio || 1.55), bow = 0.012 + Math.abs(s.speed) * 0.02;
			const put = (map, w, h, rad, pos, rot, deep) => {
				const MV = mul4(V, trs(pos, rot, 1)), o = { P, MV, size: [w, h], rad, map, al, dim, bow, sweep: 0.4 + d * 1.6 + mx * 0.35 + Math.sin(time * 0.2) * 0.1 };
				const n = s.fast ? 4 : 8;
				for (let k = n; k > 0; k--) draw(this.slab, this.flat, { ...o, z: -deep * k / n, side: 1 - (k - 1) / n * 0.8 }, { blend: true });
				draw(this.slab, this.flat, { ...o, z: 0, side: 0 }, { blend: true });
			};
			put(t.screen, W, H, tall ? 0.07 : 0.11, p, r, 0.13);
			if (t.phone) { const ph = H * (tall ? 0.86 : 0.8), pw = ph * (t.phone.w / t.phone.h || 0.46), c = Math.cos(r[1]), n = Math.sin(r[1]), off = -W * 0.5 + pw * (tall ? 0.5 : 0.18), up = 0.55 + l * 1.4; put(t.phone, pw, ph, pw * 0.11, [p[0] + off * c + up * n, p[1] - H * 0.16 - g * 0.05, p[2] - off * n + up * c], [r[0], r[1] + 0.16 + l * 0.3, r[2]], 0.09); }
		}
	}
}
import { mul as mul4 } from '../math.js';
