/* Frame: one project at a time, full screen. The picture is built from columns that turn to show the next project. */
import * as T from 'three';
import { centre } from './focus.js';
import { form } from './form.js';
export const bg = '#0c0c0d';
export const html = `
<section class="stop"><div class="panel base"><h1>From the first idea to international presence</h1><div><p class="lead">AK is a brand development studio in London. Strategy, identity, websites, campaigns, shows and PR under one roof.</p><p class="acts"><a class="btn" href="#end">Start a project</a></p></div></div></section>
<section class="stop"><div class="panel case"><h2>Odessa Fashion Day</h2><dl><div><dt>Project</dt><dd>Season 31, UNYIELDING</dd></div><div><dt>We did</dt><dd>Campaign film and two days of shows in Odesa</dd></div></dl></div></section>
<section class="stop"><div class="panel case"><h2>Lenie Boya</h2><dl><div><dt>Project</dt><dd>Online store for a British luxury womenswear label</dd></div><div><dt>We did</dt><dd>Design and development</dd></div></dl></div></section>
<section class="stop"><div class="panel case"><h2>London Fashion Day</h2><dl><div><dt>Project</dt><dd>Season 7, Fashion Beyond Borders</dd></div><div><dt>We did</dt><dd>Film at sunrise on Regent Street, a day of shows in Hyde Park</dd></div></dl></div></section>
<section class="stop" id="end"><div class="panel base"><div><h2>Tell us what you are building</h2>${form}</div><ul class="rows"><li>Brand strategy</li><li>Identity and creative direction</li><li>Websites and digital</li><li>Photo and film</li><li>Fashion shows and events</li><li>PR and promotion</li></ul></div></section>`;
const ease = (t) => (t < 0 ? 0 : t > 1 ? 1 : t < 0.5 ? 16 * t ** 5 : 1 - (-2 * t + 2) ** 5 / 2);
export function make({ tex, film }) {
	const scene = new T.Scene(), cam = new T.PerspectiveCamera(32, 1, 0.1, 100), group = new T.Group(); scene.add(group);
	/* picture, its proportions, which part to keep in view: across, down */
	const shots = [[tex('lfd-s8-campaign-portrait.webp'), 0.667, 0.42, 0.36], [film('ofd-s31-campaign'), 1.778, 0.39, 0.5], [tex('lenieboya.webp'), 1.6, 0.62, 0.55, 1.3, 0.84], [film('lfd-s7-campaign'), 1.778, 0.63, 0.45, 1, 0.84], [tex('lfd-s8-campaign-movement.webp'), 0.667, 0.5, 0.2, 1, 0.8]];
	let flat, cols = [], n = 0, W = 0; const shared = { a: { value: null }, b: { value: null }, ia: { value: new T.Vector3() }, ib: { value: new T.Vector3() }, ea: { value: new T.Vector2(1, 1) }, eb: { value: new T.Vector2(1, 1) }, va: { value: 0 }, vb: { value: 0 }, asp: { value: 1 }, wide: { value: 1 }, zoom: { value: 1 }, shift: { value: new T.Vector2() } };
	const build = (count, w) => { group.clear(); cols = []; n = count; W = w; const c = w / count, geo = new T.BoxGeometry(c, 1, c); shared.wide.value = w; for (let i = -1; i < count; i++) { const m = new T.ShaderMaterial({ uniforms: { ...shared, x: { value: i < 0 ? 0 : (i + 0.5) * c - w / 2 }, turn: { value: 0 } }, vertexShader: 'varying vec3 p;varying vec3 n;varying vec3 wn;void main(){p=position;n=normal;wn=normalize(mat3(modelMatrix)*normal);gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}',
		fragmentShader: `uniform sampler2D a;uniform sampler2D b;uniform vec3 ia;uniform vec3 ib;uniform vec2 ea;uniform vec2 eb;uniform float va;uniform float vb;uniform float asp;uniform float wide;uniform float zoom;uniform vec2 shift;uniform float x;uniform float turn;varying vec3 p;varying vec3 n;varying vec3 wn;
		vec3 get(sampler2D s,vec3 i,float v,vec2 q,vec2 e){q=(q-.5)/(zoom*e.x)+.5+shift;vec2 r=asp>i.x?vec2(1.,i.x/asp):vec2(asp/i.x,1.);vec2 o=(1.-r)*vec2(i.y,1.-i.z);vec3 c=texture2D(s,clamp(q*r+o,.001,.999)).rgb;return mix(c,pow(c,vec3(2.2)),v)*e.y;}
		void main(){vec3 c;if(n.z>.5)c=get(a,ia,va,vec2((x+p.x)/wide+.5,p.y+.5),ea);else if(n.x>.5)c=get(b,ib,vb,vec2((x-p.z)/wide+.5,p.y+.5),eb);else c=vec3(.012);float l=mix(.16,1.,pow(max(wn.z,0.),1.4));c*=l;float s=smoothstep(.68,.0,p.y+.5);c*=1.-s*.9;c*=1.-smoothstep(.72,1.,p.y+.5)*.62;c*=.95;gl_FragColor=vec4(c,1.);
		#include <colorspace_fragment>
		}` }); if (i < 0) { flat = new T.Mesh(new T.PlaneGeometry(w, 1), m); group.add(flat); continue; } const b = new T.Mesh(geo, m); b.position.set((i + 0.5) * c - w / 2, 0, -c / 2); group.add(b); cols.push(b); } };
	let time = 0, intro = 0;
	return { scene, cam, tone: T.NoToneMapping, dark: () => true, films: (w) => [false, 0.4 < w && w < 1.95, false, 2.4 < w && w < 3.95, false], enter() { intro = 0; },
		frame(w, dt, mx, my, tall, asp) {
			time += dt; intro = Math.min(1, intro + (dt || 1) / 1.8); const count = tall ? 5 : asp < 1.4 ? 7 : 9; if (count !== n || Math.abs(W - asp) > 0.002) build(count, asp); const D = 0.5 / Math.tan(T.MathUtils.degToRad(16));
			const i = Math.min(3, Math.floor(w)), f = w - i, mid = Math.sin(Math.PI * Math.min(1, Math.max(0, f))), u = shared, open = 1 - ease(intro); const set = (k, s) => { const [t, r, x, y, z = 1, dm = 1] = shots[s]; u['e' + k].value.set(z, dm); u[k].value = t.live ?? t; u['i' + k].value.set(r, t.live && asp < r ? Math.min(1, Math.max(0, (centre(t) - asp / r / 2) / (1 - asp / r))) : x, y); u['v' + k].value = t.live ? 1 : 0; }; set('a', i); set('b', i + 1);
			u.asp.value = asp; u.zoom.value = 1.07 + 0.02 * Math.sin(time * 0.2); u.shift.value.set(mx * 0.008, my * 0.008); cam.position.set(mx * 0.05 * (1 + mid * 3), my * 0.03 * (1 + mid * 3), D * (0.985 + 0.36 * mid * mid + 0.3 * open)); cam.lookAt(0, 0, -0.05); group.rotation.y = (mid * mid * 0.2 + open * 0.24) * (i % 2 ? -1 : 1);
			const still = f < 0.0005 || f > 0.9995; flat.visible = still; if (f > 0.9995) set('a', i + 1);
			cols.forEach((b, k) => { const o = i % 2 ? n - 1 - k : k, q = ease((f - (o / n) * 0.42) / 0.58); b.rotation.y = -q * Math.PI / 2; b.position.z = -W / n / 2; b.visible = !still; });
		} };
}
