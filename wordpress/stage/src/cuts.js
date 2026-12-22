/* The ways from one scene into the next. Each gets both pictures and a 0..1 progress. */
import { program, FULL, pass, draw, mesh } from './gl.js';
import { persp, view, smooth, inOut, mix, span } from './math.js';
import { ribbon, RIB_V, RIB_F } from './acts/idea.js';
import { glass, HEART } from './glass.js';

const COPY = `in vec2 u;out vec4 o;uniform sampler2D a;void main(){o=vec4(texture(a,u).rgb,1.);}`;
const SPLIT = `in vec2 u;out vec4 o;uniform sampler2D a;uniform sampler2D b;uniform float asp;uniform float y;uniform float tilt;uniform float gone;
void main(){vec2 p=(u-.5)*2.;p.x*=asp;vec2 n=vec2(-sin(tilt),cos(tilt));float d=dot(p-vec2(0.,y),n);float near=exp(-abs(d)*2.2);vec2 q=u+n/vec2(asp,1.)*near*.05*sign(d)*gone;vec3 c=d>0.?textureLod(a,q,0.).rgb:textureLod(b,q,0.).rgb;c*=1.-.55*exp(-max(abs(d)-.32,0.)*4.5)*gone;o=vec4(c,1.);}`;

/* The frame stands as tall blades of glass that turn edge-on, one after another. */
const BLADE_V = `layout(location=0) in vec3 a;layout(location=1) in vec3 n;layout(location=2) in float i;out vec2 ua;out vec3 m;out vec3 w;out float e;out float edge;flat out float face;uniform float asp;uniform float k;uniform float N;uniform mat4 P;uniform float dist;
void main(){float at=(i+.5)/N,wait=.30*at+.10*(.5+.5*sin(i*2.4))+.18*abs(at-.62);float t=clamp((k-wait)/(.52),0.,1.);e=t*t*(3.-2.*t);float g=e*1.5708,cs=cos(g),sn=sin(g),wide=2.*asp/N;vec3 l=vec3(a.x*wide,(a.y-.5)*2.,a.z*wide*.10);
vec3 p=vec3(l.x*cs+l.z*sn,l.y,-l.x*sn+l.z*cs);m=vec3(n.x*cs+n.z*sn,n.y,-n.x*sn+n.z*cs);float up=sin(t*3.14159);p.x+=(at*2.-1.)*asp*(1.+.22*e);p.y*=1.+.5*e;p.z+=up*.35+e*e*.9-a.z*0.-(1.-e)*wide*.05;
ua=vec2((i+.5+a.x)/N,a.y);edge=a.x*2.;face=n.z;w=vec3(p.xy,p.z-dist);gl_Position=P*vec4(w,1.);}`;
const BLADE_F = `in vec2 ua;in vec3 m;in vec3 w;in float e;in float edge;flat in float face;out vec4 o;uniform sampler2D a;uniform sampler2D b;uniform vec2 px;
void main(){vec3 N=normalize(m),I=normalize(w);if(dot(N,I)>0.)N=-N;vec2 s=gl_FragCoord.xy/px;vec3 R=reflect(I,N);float F=pow(1.-max(dot(-I,N),0.),3.);
vec3 g=vec3(texture(b,s+vec2(N.x*.094+edge*.012,0.)).r,texture(b,s+vec2(N.x*.085+edge*.010,0.)).g,texture(b,s+vec2(N.x*.076+edge*.008,0.)).b);
float hl=pow(max(dot(R,normalize(vec3(-.6,.35,.72))),0.),22.)*.5+pow(max(dot(R,normalize(vec3(.85,.1,.5))),0.),40.)*.5;
vec3 c;if(face>.5){float k=smoothstep(.10,.62,e);c=mix(texture(a,ua+vec2(N.x*.05*e,0.)).rgb,g*.86+.015,k);c+=vec3(1.,.95,.9)*(hl+F*.35)*smoothstep(0.,.2,e);c+=vec3(1.,.78,.6)*exp(-pow((1.-abs(edge))/.05,2.))*.55*smoothstep(0.,.12,e);}
else if(face<-.5)c=g*.8;else c=g*.55+mix(vec3(1.,.55,.24),vec3(1.,.96,.9),.5+.5*sin(w.y*2.2+w.x))*(.30+.5*hl);
float al=1.-smoothstep(.78,1.,e);o=vec4(c,1.)*al;}`;
const blades = (count) => {
	const pos = [], nor = [], id = [];
	const face = (q, n) => { for (const k of [0, 1, 2, 0, 2, 3]) { pos.push(...q[k]); nor.push(...n); } };
	for (let i = 0; i < count; i++) {
		const from = pos.length / 3, x = 0.5, z = 0.5;
		face([[-x, 0, z], [x, 0, z], [x, 1, z], [-x, 1, z]], [0, 0, 1]);
		face([[x, 0, -z], [-x, 0, -z], [-x, 1, -z], [x, 1, -z]], [0, 0, -1]);
		face([[x, 0, z], [x, 0, -z], [x, 1, -z], [x, 1, z]], [1, 0, 0]);
		face([[-x, 0, -z], [-x, 0, z], [-x, 1, z], [-x, 1, -z]], [-1, 0, 0]);
		for (let k = from; k < pos.length / 3; k++) id.push(i);
	}
	return mesh({ 0: [pos, 3], 1: [nor, 3], 2: [id, 1] });
};

let copyP, splitP, clothP, bladeP, wipe;
const rows = new Map();
export const ready = () => {
	copyP = program(FULL, COPY); splitP = program(FULL, SPLIT); clothP = program(RIB_V, RIB_F); bladeP = program(BLADE_V, BLADE_F);
	wipe = ribbon([[-11, 0, -2.5], [-7, 0.5, -1], [-3.5, -0.35, 0.6], [0, 0.2, 0.9], [3.5, -0.2, 0.4], [7, 0.45, -1.2], [11, 0, -3]], (t) => Math.sin(t * 9) * 0.5, 3.4, 160, 14);
};
export const copy = (a) => pass(copyP, { a });

/* The services ribbon sweeps up the frame; the next scene is already behind it. */
export const sweep = ({ a, b, k, s, words }) => {
	const e = mix(k, inOut(k), 0.45), y = mix(-2.35, 2.35, e), tilt = -0.17 + 0.1 * Math.sin(e * 3);
	pass(splitP, { a, b, asp: s.asp, y, tilt, gone: smooth(span(k, 0, 0.1)) * (1 - smooth(span(k, 0.9, 1))) });
	const d = 8, f = 0.72, u = Math.tan(f / 2) * d, V = view([0, 0, d]);
	const T = [Math.cos(tilt), Math.sin(tilt), 0, 0, -Math.sin(tilt), Math.cos(tilt), 0, 0, 0, 0, 1, 0, 0, y * u, 0, 1];
	const M = V.slice(); for (let c = 0; c < 4; c++) for (let r = 0; r < 4; r++) M[c * 4 + r] = V[r] * T[c * 4] + V[4 + r] * T[c * 4 + 1] + V[8 + r] * T[c * 4 + 2] + V[12 + r] * T[c * 4 + 3];
	draw(clothP, wipe.mesh, { P: persp(f, s.asp, 0.1), V: M, time: s.time * 1.6 + e * 5, sway: 0.24, map: words, ratio: words.ratio * 0.9, at: -e * 0.55, from: -1, to: 99, al: 1 }, { depth: true, blend: true });
};
/* Blades of glass turn edge-on and let the next scene through. */
export const louvre = ({ a, b, k, s }) => {
	const f = 0.72, dist = 1 / Math.tan(f / 2), N = Math.max(5, Math.floor(34 * s.asp / 1.6 / 2));
	if (!rows.has(N)) rows.set(N, blades(N));
	pass(copyP, { a: b });
	draw(bladeP, rows.get(N), { a, b, k, N, asp: s.asp, P: persp(f, s.asp, 0.05), dist, px: [s.w, s.h] }, { depth: true, blend: true, cull: 1 });
};
/* The K turns in from the side, already holding the next scene, and the camera goes through it. */
export const through = ({ into, page, b, k, s }) => {
	const tall = s.asp < 0.85, size = tall ? 3.4 : 5.2, e = smooth(span(k, 0, 0.55)), dive = smooth(span(k, 0.3, 0.97)), z = 9;
	const at = [mix(tall ? 3.4 : 7.2, tall ? 0 : 0.5, e), mix(1.4, 0, e), mix(-3, 0, e)], r = [mix(0.5, 0, e), mix(-3.3, 0, e), mix(0.5, 0, e)];
	const goal = [at[0] + HEART[1][0] * size, at[1] + HEART[1][1] * size, at[2] + HEART[1][2] * size], far = z - goal[2], d = far * (0.085 / far) ** dive, near = 1 - (1 - dive) ** 2.2;
	const cam = { P: persp(0.66, s.asp, 0.01), V: view([goal[0] * near, goal[1] * near, goal[2] + d], [0, 0, dive * (1 - dive) * 0.5]) };
	glass(into, s.w, s.h, [{ i: 1, s: size, p: at, r, inside: smooth(span(k, 0.10, 0.42)), still: smooth(span(k, 0.58, 0.9)), next: b }], cam, { page, time: s.time, light: k * 2, fast: s.fast });
};
