/* "You bring the idea": the studio's list of services as one long satin ribbon,
   winding through the season's campaign. */
import { program, FULL, pass, mesh, draw, texture } from '../gl.js';
import { persp, view, curve, cross, sub, unit, mix, out, clamp } from '../math.js';
import { strip } from '../type.js';
import { photo } from '../shots.js';

const BACKDROP = `in vec2 u;out vec4 o;uniform sampler2D a;uniform float ia;uniform float asp;uniform float zoom;uniform vec2 pan;uniform float tall;uniform vec3 deep;
void main(){vec2 p=(u-.5)/zoom+.5+pan;float soft=0.;vec2 q;if(tall<.5){float hh=1.34,ww=ia*hh/asp;q=vec2((p.x-.745)/ww+.40,(p.y-.5)/hh+.565);soft=clamp(max(.04-q.x,q.x-.96)*40.,0.,7.);}else{float ww=max(1.,ia/asp);q=vec2((p.x-.5)/ww+.44,(p.y-.5)*asp/ia*ww*1.+.45);}
vec3 c=textureLod(a,clamp(q,.02,.98),soft).rgb;float l=tall<.5?smoothstep(.78,.12,u.x):smoothstep(.70,.46,u.y);c=mix(c,deep,l*.93);c*=1.-.45*smoothstep(.75,1.,u.y)*.8;c*=1.-.5*smoothstep(.22,.0,u.y);o=vec4(c,1.);}`;
export const RIB_V = `layout(location=0) in vec3 a;layout(location=1) in vec3 n;layout(location=2) in vec2 t;out vec3 w;out vec3 m;out vec2 q;uniform mat4 P;uniform mat4 V;uniform float time;uniform float sway;
void main(){vec3 p=a+n*sin(t.x*1.7+time*.9)*sway;w=(V*vec4(p,1.)).xyz;m=mat3(V)*n;q=t;gl_Position=P*vec4(w,1.);}`;
export const RIB_F = `in vec3 w;in vec3 m;in vec2 q;out vec4 o;uniform sampler2D map;uniform float at;uniform float ratio;uniform float from;uniform float to;uniform float al;
void main(){if(q.x<from||q.x>to)discard;vec3 I=normalize(w),N=normalize(m);bool f=dot(N,I)<0.;if(!f)N=-N;float d=.5+.5*dot(N,normalize(vec3(-.35,.8,.5)));vec3 R=reflect(I,N);
/* satin: a broad sheen that stretches along the weave, and a fine edge */
float s=pow(max(dot(R,normalize(vec3(-.3,.75,.6))),0.),6.)*.55+pow(max(dot(R,normalize(vec3(.75,.25,.6))),0.),26.)*.7;vec3 b=f?vec3(.953,.439,.129):vec3(.80,.30,.07);vec3 c=b*(.22+.95*d*d);
float t=texture(map,vec2((f?q.x:-q.x)/ratio+at,mix(-.06,1.1,q.y))).a;c=mix(c,vec3(.055,.024,.01)+c*.05,t);c+=vec3(1.,.82,.66)*s*(1.-.55*t)*(f?1.:.5);float e=smoothstep(.0,.035,q.y)*smoothstep(1.,.965,q.y);c*=.72+.28*e;c=mix(c,c*vec3(.42,.36,.5),smoothstep(-6.,-15.,w.z)*.7);o=vec4(c,1.)*al;}`;
/* A strip of cloth along a line, turning about it as it goes. */
export const ribbon = (pts, twist, width, n = 260, across = 10) => {
	const c = curve(pts, n), pos = [], nor = [], uv = [], ix = [];
	let run = 0;
	c.forEach((p, i) => {
		const T = unit(sub(c[Math.min(n, i + 1)], c[Math.max(0, i - 1)])), side = unit(cross(T, [0, 1, 0.0001])), up = cross(side, T), a = twist(i / n), ca = Math.cos(a), sa = Math.sin(a);
		const W = up.map((v, k) => v * ca + side[k] * sa), N = cross(T, W);
		if (i) run += Math.hypot(...sub(p, c[i - 1]));
		for (let j = 0; j <= across; j++) {
			const v = j / across, d = (v - 0.5) * width, bow = (0.25 - (v - 0.5) ** 2) * width * 0.35;
			pos.push(p[0] + W[0] * d + N[0] * bow, p[1] + W[1] * d + N[1] * bow, p[2] + W[2] * d + N[2] * bow);
			const nn = unit(N.map((x, k) => x + W[k] * (v - 0.5) * 0.9));
			nor.push(...nn); uv.push(run / width, v);
			if (i < n && j < across) { const k = i * (across + 1) + j; ix.push(k, k + across + 1, k + 1, k + 1, k + across + 1, k + across + 2); }
		}
	});
	return { mesh: mesh({ 0: [pos, 3], 1: [nor, 3], 2: [uv, 2] }, ix), long: run / width };
};
export const words = (el) => strip([...new Set([...el.querySelectorAll('.band__item')].map((x) => x.textContent))].flatMap((t) => [[t, 'solid'], ['', 'gap'], ['', 'gap'], ['✦', 'slash'], ['', 'gap'], ['', 'gap']]), { px: 180, ink: '#000', em: '#000', max: 8192 });

export default class Idea {
	constructor(el, data) {
		this.el = el; this.len = 0.95; this.tail = 1.05;
		this.url = data.backdrop; this.shot = texture(); this.map = data.words;
		this.back = program(FULL, BACKDROP); this.cloth = program(RIB_V, RIB_F);
		this.wide = ribbon([[13, 5, -13], [7, 3.4, -7], [3.2, 1.9, -2.6], [1.2, 0.2, 0.2], [2.9, -1.5, 2.1], [5.3, -0.6, 0.4], [3.6, 0.6, -2.4], [0.4, -1.9, -1.2], [-3, -2.55, 0.8], [-7, -2.4, 0.4], [-12, -4, -1]], (t) => 0.35 + Math.sin(t * 13) * 0.75 + t * 1.2, 1.02);
		this.high = ribbon([[5, 5, -9], [2.4, 3.6, -4], [-0.6, 2.4, -1], [-1.1, 1.0, 0.6], [0.7, 0.5, 1.4], [1.7, 1.5, -0.4], [0.2, 0.2, -1.6], [-2, -0.4, 0], [-5, -0.6, 0]], (t) => 0.35 + Math.sin(t * 11) * 0.8 + t, 0.56);
	}
	load() { this.shot = photo(this.url); }
	step() {}
	page(s) {
		const { asp, mx, my, p, cut, time, lead } = s, tall = asp < 0.85, r = tall ? this.high : this.wide, all = clamp(lead * 0.55 + p * 0.6 + cut * 0.35);
		pass(this.back, { a: this.shot, ia: this.shot.w / this.shot.h || 0.667, asp, zoom: 1.02 + 0.1 * p + 0.08 * cut, pan: [mx * 0.01, p * 0.03 - my * 0.008], tall: tall ? 1 : 0, deep: [0.012, 0.03, 0.12] });
		const V = view([mx * 0.5 + mix(1.1, -0.35, p), mix(0.5, -0.15, p) - my * 0.3 - (tall ? 0.75 : 0), mix(8.6, 7.4, p) - cut * 1.2], [my * 0.03, mix(0.1, -0.05, p) - mx * 0.03, 0]);
		draw(this.cloth, r.mesh, { P: persp(0.72, asp, 0.1), V, time, sway: 0.07, map: this.map, ratio: this.map.ratio * 0.9, at: -time * 0.012 - all * 0.16, from: -1, to: r.long * out(all * 1.25) + 0.2, al: 1 }, { depth: true, blend: true });
	}
}
