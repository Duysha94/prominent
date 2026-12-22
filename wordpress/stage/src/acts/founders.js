/* One letter each: the mark comes apart, and inside each letter runs the work
   its founder is known for: websites in the A, the runway in the K. */
import { program, FULL, pass, target, texture, fill } from '../gl.js';
import { persp, view, mix, out, span } from '../math.js';
import { film, best } from '../shots.js';
import { glass, HOME } from '../glass.js';

const NIGHT = `in vec2 u;out vec4 o;uniform float asp;uniform vec2 pa;uniform vec2 pb;uniform float spread;uniform sampler2D inner;
void main(){vec2 q=(u-pa)*vec2(asp,1.),r=(u-pb)*vec2(asp,1.);vec3 g=textureLod(inner,u,6.).rgb;vec3 c=vec3(.051,.047,.043)+(vec3(.30,.115,.03)+g*.35)*(exp(-dot(q,q)*5.)+exp(-dot(r,r)*5.))*.55;o=vec4(c,1.);}`;
const INNER = `in vec2 u;out vec4 o;uniform sampler2D a;uniform sampler2D b;uniform float ia;uniform float ib;uniform float asp;uniform vec4 ra;uniform vec4 rb;uniform vec4 pan;
vec2 fit(vec2 p,vec4 r,float i){vec2 s=(p-r.xy)/r.zw;float w=r.z*asp/r.w;return w>i?vec2(s.x,(s.y-.5)*i/w+.5):vec2((s.x-.5)*w/i+.5,s.y);}
void main(){bool l=abs(u.x-ra.x-ra.z*.5)*rb.z<abs(u.x-rb.x-rb.z*.5)*ra.z;if(ra.x==rb.x)l=u.y>(ra.y+rb.y+rb.w)*.5;vec2 p=l?fit(u,ra,ia):fit(u,rb,ib);p=clamp(p+pan.xy*.4,.003,.997);vec3 c=texture(b,p).rgb*1.08+.02;if(l){vec2 q=(u-ra.xy)/ra.zw-.5;q.x*=ra.z*asp/ra.w;q=mat2(.94,-.34,.34,.94)*q*1.75;float fw=1.75*ra.z*asp/ra.w*length(vec2(dFdx(u.x)/ra.z,0.))*1.3;q+=vec2(pan.z,0.);float row=floor(q.y*2.2);q.x+=row*.31+(mod(row,2.)*2.-1.)*pan.w;vec2 g=vec2(q.x*1.375,q.y*2.2);vec2 n=fract(g);vec2 id=floor(g);float k=mod(id.x*2.+id.y*3.,6.);vec2 cell=vec2(mod(k,3.),floor(k/3.));vec2 m=(n-.5)*1.05+.5;vec2 pw=vec2(1.375,2.2)*fw,ed=smoothstep(vec2(0.),pw,m)*smoothstep(vec2(0.),pw,1.-m);float on=ed.x*ed.y,lod=log2(max(1.,fw*1.375*512.));c=mix(vec3(.10,.07,.05),textureLod(a,(cell+clamp(m,.012,.988))/vec2(3.,2.),lod).rgb*1.04,on);}o=vec4(c,1.);}`;

export default class Founders {
	constructor(el, data) {
		this.el = el; this.len = 0.85; this.tail = 0; this.data = data;
		this.night = program(FULL, NIGHT); this.fillP = program(FULL, INNER); this.inner = target({ soft: true, depth: false });
	}
	load() {
		if (this.a) return;
		const vs = document.querySelectorAll('.platform video'), hero = vs[vs.length - 1] || document.querySelector('.hero__clip');
		this.a = this.sheet([...document.querySelectorAll('.screens__view img')].slice(0, 6).map(best));
		this.b = film(hero && hero.poster, hero && (hero.dataset.srcSm || hero.dataset.src));
	}
	/* Six websites on one sheet, three by two. */
	sheet(urls) {
		const t = texture(), w = 512, h = 320, c = Object.assign(document.createElement('canvas'), { width: w * 3, height: h * 2 }), x = c.getContext('2d');
		if (!urls.length) return t;
		Promise.all(Array.from({ length: 6 }, (_, i) => { const m = Object.assign(new Image(), { crossOrigin: 'anonymous' }); m.src = urls[i % urls.length]; return m.decode().then(() => { x.imageSmoothingQuality = 'high'; x.drawImage(m, (i % 3) * w, i > 2 ? h : 0, w, h); }).catch(() => {}); })).then(() => fill(t, c));
		return t;
	}
	step() {}
	spots(asp) { return asp < 0.85 ? [[0.5, 0.745], [0.5, 0.375]] : [[0.27, asp > 1.85 ? 0.635 : 0.60], [0.73, asp > 1.85 ? 0.635 : 0.60]]; }
	page(s) {
		const { asp, w, h, time, mx } = s, [A, B] = this.spots(asp), tall = asp < 0.85, zw = tall ? [0.92, 0.30] : [0.42, 0.66];
		this.b.want();
		this.inner.size(w, h); this.inner.open();
		pass(this.fillP, { a: this.a, b: this.b.now, ia: this.a.w / this.a.h, ib: this.b.now.w / this.b.now.h || 1.78, asp, ra: [A[0] - zw[0] / 2, A[1] - zw[1] / 2, ...zw], rb: [B[0] - zw[0] / 2, B[1] - zw[1] / 2, ...zw], pan: [Math.sin(time * 0.12) * 0.03 + mx * 0.02, Math.cos(time * 0.1) * 0.03, mx * 0.03, time * 0.035 + s.p * 0.5] });
		this.inner.close();
		s.again();
		pass(this.night, { asp, pa: A, pb: B, inner: this.inner });
	}
	glass(s, into, page) {
		const { asp, mx, my, time, p, at } = s, tall = asp < 0.85, spots = this.spots(asp), e = out(span(at, 0.35, 1.25)), H = 2 * 9 * Math.tan(0.33), size = tall ? 3.1 : asp > 1.85 ? 5.7 : 6.6, cam = { P: persp(0.66, asp, 0.1), V: view([mx * 0.25, -my * 0.15, 9], [0, 0, 0]) };
		glass(into, s.w, s.h, [0, 1].map((k) => { const d = k ? 1 : -1, x = (spots[k][0] - 0.5) * H * asp, y = (spots[k][1] - 0.5) * H, c = HOME[k]; return { i: k, s: size * (k && !tall ? 1.12 : 1), p: [mix(c[0] * size * (tall ? 0.8 : 1), x, e), mix(c[1] * size + (tall ? 0.9 : 0.4), y, e) + Math.sin(time * 0.5 + k * 2) * 0.05, 0], r: [0.05 - my * 0.12, mix(d * 1.5 * Math.sin(e * Math.PI), 0, e) + d * -0.20 + mx * 0.25 + Math.sin(time * 0.3 + k) * 0.10 + (p - 0.5) * d * 0.25, 0], inside: 0.97, still: 0.62, next: this.inner }; }), cam, { page, time, light: time * 0.06 + p * 1.6 + mx * 0.4, fast: s.fast, deep: 0.55, tint: [0.2, 0.25, 0.3] });
	}
}
