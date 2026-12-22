/* Glass: the studio's mark cut from optical glass, moving in front of its own campaigns. */
import * as T from 'three';
import { centre } from './focus.js';
import { form } from './form.js';
export const bg = '#0a0b0e';
export const html = `
<section class="stop" data-dark="1"><div class="panel base"><h1>From the first idea to international presence</h1><div><p class="lead">AK is a brand development studio in London. Strategy, identity, websites, campaigns, shows and PR under one roof.</p><p class="acts"><a class="btn" href="#end">Start a project</a></p></div></div></section>
<section class="stop"><div class="panel duo"><div><h2>A</h2><h3>Andrii Karakushan</h3><p>Brand development, websites and visual communication. Founder of the online magazine Cool’baba.</p></div><div><h2>K</h2><h3>Kostiantyn Lieontiev</h3><p>Fashion producer and brand strategist. Heads London Fashion Day and Odessa Fashion Day.</p></div></div></section>
<section class="stop"><div class="panel base"><h2>Six services, one team accountable for all of them</h2><ul class="rows"><li>Brand strategy</li><li>Identity and creative direction</li><li>Websites and digital</li><li>Photo and film</li><li>Fashion shows and events</li><li>PR and promotion</li></ul></div></section>
<section class="stop" id="end"><div class="panel low"><h2>Tell us what you are building</h2><p class="lead">We read every brief ourselves and reply in writing.</p>${form}</div></section>`;
const ease = (t) => (t < 0 ? 0 : t > 1 ? 1 : t * t * t * (t * (t * 6 - 15) + 10));
export function make({ tex, film, small, shapes, renderer }) {
	const scene = new T.Scene(), cam = new T.PerspectiveCamera(30, 1, 0.1, 100);
	/* Studio light: strips and boxes in a black room */
	const room = new T.Scene(); const lamp = (x, y, z, w, h, c, k) => { const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ color: new T.Color(c).multiplyScalar(k), side: T.DoubleSide })); m.position.set(x, y, z); m.lookAt(0, 0, 0); room.add(m); }; room.background = new T.Color('#06070a'); lamp(-7, 3, 4, 1.2, 9, '#ffffff', 16); lamp(7, 1, 3, 0.7, 10, '#ffffff', 20); lamp(0, 8, 0, 9, 1.4, '#fff4ea', 12); lamp(3, -7, 3, 7, 1.2, '#ff7a30', 9); lamp(-3, 0, -8, 4, 6, '#b9ccff', 2.2); lamp(2, 2, 9, 0.5, 5, '#ffffff', 9); lamp(-5, 2, 8, 3.4, 3.4, '#ffffff', 0.7); lamp(5, -1, 8, 2.4, 4, '#ffe9da', 0.6);
	const pm = new T.PMREMGenerator(renderer); scene.environment = pm.fromScene(room, 0.012).texture; pm.dispose();
	/* Backdrop: campaigns fill the frame and give way to each other in a slow vertical wipe */
	const shots = [[tex('lfd-s8-campaign-movement.webp'), 0.667, 0.3, 1], [film('ofd-s31-campaign'), 1.778, 0.5, 0], [film('lfd-s7-campaign'), 1.778, 0.5, 0], [tex('lfd-westminster-film.webp'), 1.778, 0.42, 0]];
	const bk = new T.ShaderMaterial({ depthWrite: false, uniforms: { a: { value: null }, b: { value: null }, ia: { value: new T.Vector4() }, ib: { value: new T.Vector4() }, k: { value: 0 }, asp: { value: 1 }, t: { value: 0 }, dim: { value: 0.8 }, end: { value: 0 }, va: { value: 0 }, vb: { value: 0 } }, vertexShader: 'varying vec2 u;void main(){u=uv;gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}',
		fragmentShader: `uniform sampler2D a;uniform sampler2D b;uniform vec4 ia;uniform vec4 ib;uniform float k;uniform float asp;uniform float t;uniform float dim;uniform float end;uniform float va;uniform float vb;varying vec2 u;
		vec3 get(sampler2D s,vec4 i,float v,vec2 p,float z){p=(p-.5)/z+.5;vec2 q;float soft=0.;if(i.w>.5&&asp>i.x){float w=i.x/asp*1.55;q=vec2((p.x-.80)/w+.5,(p.y-.5)/1.55*1.0+.62);soft=min(6.,max(max(.03-q.x,q.x-.97),0.)*60.);q.x=clamp(q.x,.015,.985);}else if(asp>i.x)q=vec2(p.x,(p.y-.5)*i.x/asp+1.-i.y);else{float w=asp/i.x;q=vec2((p.x-.5)*w+clamp(i.z,w*.5+.01,.99-w*.5),p.y);}q=clamp(q,.002,.998);vec3 c=texture2D(s,q,soft).rgb;return mix(c,pow(c,vec3(2.2)),v);}
		void main(){float e=k*1.3-.15;float edge=smoothstep(e-.15,e+.15,1.-u.y+.06*sin(u.x*3.+1.));float kk=1.-edge;vec3 A=get(a,ia,va,u+vec2(0.,kk*.10*step(.001,k)),1.06+.03*sin(t*.12));vec3 B=get(b,ib,vb,u-vec2(0.,(1.-kk)*.10),1.06+.03*sin(t*.12+1.));vec3 c=pow(mix(A,B,kk),vec3(1.22))*dim;float sh=max(smoothstep(.75,.0,u.y)*.86,smoothstep(.74,1.,u.y)*.62);c*=1.-sh;float g=smoothstep(.95,.0,length((u-vec2(.5,asp<.85?.72:.66))*vec2(min(asp,1.5),asp<.85?2.7:1.5)));c=mix(c,vec3(.006,.0055,.007)+vec3(.95,.235,.03)*g*g*1.15,end);gl_FragColor=vec4(c,1.);
		#include <colorspace_fragment>
		}` });
	const back = new T.Mesh(new T.PlaneGeometry(1, 1), bk); back.position.z = -7; back.renderOrder = -1; scene.add(back);
	const mat = new T.MeshPhysicalMaterial({ transmission: 1, roughness: 0.035, thickness: 2.1, ior: 1.46, dispersion: small ? 0 : 5, metalness: 0, color: '#ffffff', envMapIntensity: 1.55, specularIntensity: 1, clearcoat: 1, clearcoatRoughness: 0.02 });
	/* Poured glass is never perfectly flat: a faint wave in the surface bends what is behind it */
	{ const n = 256, d = new Uint8Array(n * n * 4), P = Math.PI * 2, w = [[1, 2, 0.3, 1], [2, -1, 1.7, 0.8], [3, 1, 4.1, 0.45], [-1, 3, 2.2, 0.5], [4, 3, 0.9, 0.2]]; for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) { let dx = 0, dy = 0; for (const [a, b, c, k] of w) { const v = Math.cos(P * (a * x + b * y) / n + c) * k; dx += v * a; dy += v * b; } const o = (y * n + x) * 4; d[o] = 128 + dx * 14; d[o + 1] = 128 + dy * 14; d[o + 2] = 255; d[o + 3] = 255; } const t = new T.DataTexture(d, n, n); t.wrapS = t.wrapT = T.RepeatWrapping; t.magFilter = T.LinearFilter; t.minFilter = T.LinearMipmapLinearFilter; t.generateMipmaps = true; t.repeat.set(1 / 1300, 1 / 1300); t.needsUpdate = true; mat.normalMap = t; mat.normalScale.set(0.3, 0.3); }
	const parts = shapes.map((s) => { const g = new T.ExtrudeGeometry(s, { depth: 150, bevelEnabled: true, bevelThickness: 62, bevelSize: 40, bevelOffset: -34, bevelSegments: small ? 6 : 12, curveSegments: 4 }); g.rotateX(Math.PI); g.scale(0.0042, 0.0042, 0.0042); g.computeBoundingBox(); const c = g.boundingBox.getCenter(new T.Vector3()); g.translate(-c.x, -c.y, -c.z); const m = new T.Mesh(g, mat); m.userData.c = c; return m; });
	const mid = parts[0].userData.c.clone().add(parts[1].userData.c).multiplyScalar(0.5); const home = parts.map((p) => p.userData.c.clone().sub(mid)); const mark = new T.Group(); mark.add(...parts); scene.add(mark);
	/* [group x, y, scale, rotX, rotY] and how far the letters stand apart */
	const S = [{ g: [1.15, 1.35, 1.1, 0.07, -0.2], s: 0 }, { g: [0, 1.05, 0.92, 0, 0.0], s: 2.5 }, { g: [-2.2, 1.25, 0.94, 0.1, 0.4], s: 0.1 }, { g: [0, 1.0, 1.0, 0, 0], s: 0 }], ST = [{ g: [0, 1.1, 0.47, 0.04, -0.22], s: 0 }, { g: [0, 1.9, 0.36, 0, 0], s: 0.42 }, { g: [0, 2.2, 0.47, 0.14, 0.34], s: 0 }, { g: [0, 1.5, 0.47, 0, 0], s: 0 }];
	let time = 0, intro = 0;
	return { scene, cam, tone: T.NeutralToneMapping, dark: () => true, films: (w) => [null, 0.45 < w && w < 1.8, 1.45 < w && w < 2.8, null].map((v) => !!v), enter() { intro = 0; },
		frame(w, dt, mx, my, tall, asp) {
			time += dt; intro = Math.min(1, intro + (dt || 1) / 2.4); cam.position.set(mx * 0.5, my * 0.3, 18); cam.lookAt(0, 0, 0); const h = 2 * Math.tan(T.MathUtils.degToRad(15)) * 25 * 1.06; back.scale.set(h * asp, h, 1);
			const i = Math.min(2, Math.floor(w)), f = w - i, e = ease(f), u = bk.uniforms, L = tall ? ST : S, g = (n) => L[i].g[n] + (L[i + 1].g[n] - L[i].g[n]) * e, sp = L[i].s + (L[i + 1].s - L[i].s) * e, q = ease(intro);
			const set = (n, s) => { const [t, r, y, sm] = shots[s]; u[n].value = t.live ?? t; u['i' + n].value.set(r, y, centre(t), sm); u['v' + n].value = t.live ? 1 : 0; }; set('a', i); set('b', i + 1); u.k.value = e; u.asp.value = asp; u.t.value = time; u.end.value = i === 2 ? ease((f - 0.35) / 0.65) : 0; u.dim.value = 0.92;
			mark.position.set(g(0), g(1) + Math.sin(time * 0.5) * 0.06, 0); mark.scale.setScalar(g(2) * (0.86 + 0.14 * q)); mark.rotation.set(g(3) + my * -0.07, g(4) + mx * 0.16 + Math.sin(time * 0.28) * 0.11 + (1 - q) * -1.3 + (i === 1 ? Math.sin(f * Math.PI) * 0.7 : i === 2 ? Math.sin(f * Math.PI) * -0.9 : 0), 0);
			parts.forEach((p, n) => { const d = n ? 1 : -1; p.position.copy(home[n]); p.position.x += d * sp; p.rotation.y = d * -0.28 * Math.min(1, sp / 1.2) + (i === 0 ? d * Math.sin(f * Math.PI) * 1.1 : 0) + Math.sin(time * 0.4 + n) * 0.05 * Math.min(1, sp); });
		} };
}
