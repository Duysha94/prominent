/* The pane: one slab of thick glass with a picture set in the middle of it,
   like a print mounted behind acrylic. Everything the page shows is shown on
   it. To change the picture it turns over, and the next one is on the other
   side. Its size, corners and thickness are free, so it can grow from a small
   print to the whole screen without being swapped for anything else. */
import { program, mesh, sheet, draw } from './gl.js';
import { mul, trs, clamp } from './math.js';
import { STUDIO } from './glass.js';

const VERT = `layout(location=0) in vec4 a;layout(location=1) in vec3 f;uniform mat4 M;uniform mat4 PV;uniform vec3 size;uniform vec2 edge;centroid out vec3 l;centroid out vec3 n;
void main(){float r=max(edge.x,edge.y),b=edge.y;l=vec3(a.xy*(size.xy-r)+a.zw*(r-b+f.x*b),f.z*(size.z-b)+f.y*b);n=vec3(a.zw*f.x,f.y);if(dot(a.zw,a.zw)<.01)n=vec3(0.,0.,f.z);gl_Position=PV*M*vec4(l,1.);}`;
const FRAG = `centroid in vec3 l;centroid in vec3 n;out vec4 o;uniform sampler2D a;uniform sampler2D b;uniform float k;uniform vec4 ca;uniform vec4 cb;uniform vec3 size;uniform vec3 eye;uniform mat4 M;uniform float light;uniform float dim;uniform float show;uniform vec4 shade;uniform vec2 px;
${STUDIO}
vec2 fold(vec2 p){return abs(mod(p+3.,4.)-2.)-1.;}
vec3 seen(vec3 I,vec3 N,float ior){vec3 r=refract(I,N,1./ior);vec2 p=fold((l.xy+r.xy*abs(l.z)/max(abs(r.z),.12))/size.xy)*.5+.5;vec3 c=texture(a,(p-.5)*ca.xy+ca.zw).rgb;if(k>0.)c=mix(c,texture(b,(p-.5)*cb.xy+cb.zw).rgb,k);return c;}
void main(){vec3 I=normalize(l-eye),N=normalize(n);float c=max(dot(-I,N),0.),flat_=smoothstep(.9,1.,abs(N.z));
vec3 g=flat_>.999?seen(I,N,1.49):vec3(seen(I,N,1.43).r,seen(I,N,1.49).g,seen(I,N,1.57).b);
g*=mix(vec3(.62,.60,.58),vec3(1.),flat_);
float F=.04+.96*pow(1.-c,5.);vec3 s=studio(mat3(M)*reflect(I,N));
s=1.-exp(-s*(F*1.15+(1.-flat_)*.11));
if(shade.x>0.){vec2 q=gl_FragCoord.xy/px;float d=mix(1.,.16,smoothstep(shade.z,shade.w,1.-q.y));d*=mix(.62,1.,smoothstep(0.,.2,1.-q.y));d*=mix(.72,1.,smoothstep(-.1,.6,q.x*shade.y+1.-shade.y));g*=mix(1.,d,shade.x);}
g=1.-(1.-g)*(1.-s);o=vec4(mix(vec3(.051,.047,.043),g,dim),1.)*show;}`;

/* Light from the picture on the dark behind it; with ink above zero, a soft shadow instead. */
const HALO_V = `layout(location=0) in vec2 a;uniform mat4 M;uniform mat4 PV;uniform vec3 size;uniform float pad;uniform vec3 off;out vec2 p;void main(){p=(a*2.-1.)*(size.xy+pad);gl_Position=PV*M*vec4(p+off.xy,off.z,1.);}`;
const HALO_F = `in vec2 p;out vec4 o;uniform sampler2D a;uniform vec4 ca;uniform vec3 size;uniform float pad;uniform float al;uniform float ink;
void main(){vec2 q=abs(p)-size.xy+.05;float d=length(max(q,0.))+min(max(q.x,q.y),0.);float e=clamp(1.-max(d,0.)/pad,0.,1.);e=e*e*e;vec2 u=clamp(p/size.xy*.25+.5,.2,.8);vec3 c=textureLod(a,(u-.5)*ca.xy+ca.zw,8.).rgb;
float g=fract(sin(dot(gl_FragCoord.xy,vec2(12.9898,78.233)))*43758.5453)-.5;c=c*e*al+g*.006*step(.001,e*al);o=mix(vec4(max(c,0.),0.),vec4(0.,0.,0.,e*al),ink);}`;

let slabP, haloP, slab, plate;
export const ready = () => {
	slabP = program(VERT, FRAG); haloP = program(HALO_V, HALO_F); plate = sheet(1, 1);
	const at = [], form = [], ix = [], round = 10, corners = [[1, 1], [-1, 1], [-1, -1], [1, -1]];
	const profile = [90, 72, 54, 36, 18, 0].map((d) => [Math.cos(d * Math.PI / 180), Math.sin(d * Math.PI / 180), 1]);
	profile.push(...profile.slice().reverse().map(([x, y]) => [x, -y, -1]));
	const ring = 4 * (round + 1);
	corners.forEach(([sx, sy], c) => { for (let i = 0; i <= round; i++) { const t = (c + i / round) * Math.PI / 2; for (const f of profile) { at.push(sx, sy, Math.cos(t), Math.sin(t)); form.push(...f); } } });
	const m = profile.length;
	for (let i = 0; i < ring; i++) for (let j = 0; j < m - 1; j++) { const p = i * m + j, q = ((i + 1) % ring) * m + j; ix.push(p, p + 1, q, q, p + 1, q + 1); }
	for (const z of [1, -1]) {
		const mid = at.length / 4, j = z > 0 ? 0 : m - 1;
		at.push(0, 0, 0, 0); form.push(0, z, z);
		for (let i = 0; i < ring; i++) { const p = i * m + j, q = ((i + 1) % ring) * m + j; z > 0 ? ix.push(mid, p, q) : ix.push(mid, q, p); }
	}
	slab = mesh({ 0: [at, 4], 1: [form, 3] }, ix);
};

/* How a picture is cut to fill a pane of another shape, keeping its subject in. */
const crop = (t, asp, [fx, fy] = [0.5, 0.5]) => {
	const i = t && t.ready ? t.w / t.h : asp, w = Math.min(1, asp / i), h = Math.min(1, i / asp);
	return [w, h, clamp(fx, w / 2, 1 - w / 2), clamp(1 - fy, h / 2, 1 - h / 2)];
};

/* A face is what one side of the pane shows: { tex, ready, focus, next, k, want() }. */
export class Pane {
	constructor() { this.phi = 0; this.v = 0; this.slot = 0; this.faces = { 0: null }; }
	show(face, dir = 1, now = false) {
		const here = Math.round(this.phi);
		if (now || !this.faces[here]) { this.phi = this.slot = here; this.v = 0; this.faces = { [here]: face }; return; }
		if (this.faces[this.slot] === face) return;
		this.slot = this.faces[here] === face ? here : here + (dir < 0 ? -1 : 1);
		this.faces[this.slot] = face;
	}
	step(dt, w = 6.4) {
		const goal = this.faces[this.slot] && this.faces[this.slot].ready ? this.slot : Math.round(this.phi);
		for (let i = 0; i < 2; i++) { const h = dt / 2; this.v += ((goal - this.phi) * w * w - this.v * 2 * w) * h; this.phi += this.v * h; }
		if (Math.abs(goal - this.phi) < 0.0004 && Math.abs(this.v) < 0.002) { this.phi = goal; this.v = 0; }
	}
	settle() { this.phi = this.slot; this.v = 0; }
	get face() { return this.faces[Math.round(this.phi)]; }
	/* Turned away from its picture: 0 facing the reader, 1 edge-on. */
	get turned() { return Math.abs(Math.sin(this.phi * Math.PI)); }
	draw(cam, pose, look = {}) {
		const face = this.face;
		if (!face || (pose.show ?? 1) < 0.004) return;
		face.want && face.want();
		const spin = (this.phi - Math.round(this.phi)) * Math.PI, { x, y, z = 0, w, h, rx = 0, ry = 0, rz = 0, r = 0.05, t = 0.05 } = pose;
		const M = trs([x, y, z - this.turned * w * 0.32], [rx, ry + spin, rz]), size = [w / 2, h / 2, t], asp = w / h, tex = face.tex, on = face.next, back = M.slice();
		/* The reader's eye in the pane's own measure. */
		const d = [cam.eye[0] - M[12], cam.eye[1] - M[13], cam.eye[2] - M[14]], eye = [0, 1, 2].map((i) => M[i * 4] * d[0] + M[i * 4 + 1] * d[1] + M[i * 4 + 2] * d[2]);
		const ca = crop(tex, asp, face.focus), u = { M: back, PV: cam.PV, size, a: tex, ca };
		const glow = (look.glow ?? 0.2) * (pose.show ?? 1) * (look.dim ?? 1);
		if (look.shadow) draw(haloP, plate, { ...u, pad: look.shadow, al: 0.62 * (pose.show ?? 1), ink: 1, off: [0.02, -0.05, -t * 2] }, { blend: true, depth: true, write: false });
		if (glow > 0.004) draw(haloP, plate, { ...u, a: face.lamp || tex, pad: Math.min(w, h) * 0.62, al: glow, ink: 0, off: [0, -h * 0.04, -t * 1.5] }, { blend: true, depth: true, write: false });
		draw(slabP, slab, { ...u, edge: [r, Math.min(t * 0.55, 0.03)], eye, b: on || tex, cb: on ? crop(on, asp, face.focusNext || face.focus) : ca, k: on ? face.k : 0, light: 0.18, dim: look.dim ?? 1, show: pose.show ?? 1, shade: look.shade || [0, 0, 0, 1], px: look.px || [1, 1] }, { depth: true, blend: (pose.show ?? 1) < 1, cull: 1 });
	}
}
export const lens = (asp, fov = 0.5) => {
	const dist = 1 / Math.tan(fov / 2), eye = [0, 0, dist];
	const n = 0.1, f = 40, k = 1 / Math.tan(fov / 2);
	const P = [k / asp, 0, 0, 0, 0, k, 0, 0, 0, 0, (f + n) / (n - f), -1, 0, 0, 2 * f * n / (n - f), 0];
	const V = [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, -dist, 1];
	return { P, V, PV: mul(P, V), eye, dist };
};
export const blend = (a, b, k) => { const o = {}; for (const i of ['x', 'y', 'z', 'w', 'h', 'rx', 'ry', 'rz', 'r', 't']) o[i] = (a[i] ?? 0) + ((b[i] ?? 0) - (a[i] ?? 0)) * k; return o; };
