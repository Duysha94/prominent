/* A night city at blue hour. The studio's real work plays on its screens. */
import * as T from 'three';
import { Reflector } from 'three/addons/objects/Reflector.js';
const V = (x, y, z) => new T.Vector3(x, y, z), rnd = (() => { let s = 7; return () => { s = (s * 16807) % 2147483647; return (s - 1) / 2147483646; }; })();

const SKY = /* glsl */`
float h21(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
float vn(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h21(i),h21(i+vec2(1,0)),f.x),mix(h21(i+vec2(0,1)),h21(i+vec2(1,1)),f.x),f.y);}
float fbm(vec2 p){float a=.5,s=0.;for(int i=0;i<5;i++){s+=a*vn(p);p=p*2.03+17.;a*=.5;}return s;}
vec3 skyBase(vec3 d){
	float y=max(d.y,0.);float side=smoothstep(-.9,.9,d.x*.8-d.z*.5);
	vec3 top=vec3(.006,.016,.055),mid=vec3(.022,.052,.165),low=mix(vec3(.07,.10,.27),vec3(.36,.16,.22),side),rim=mix(vec3(.15,.17,.38),vec3(.92,.40,.22),side);
	vec3 c=mix(mid,top,smoothstep(.12,.7,y));c=mix(low,c,smoothstep(.0,.26,y));c=mix(rim,c,smoothstep(-.01,.085,y));return c;
}`;
const FOG = /* glsl */`
vec3 haze(vec3 col,vec3 wp){vec3 v=wp-cameraPosition;float dist=length(v);vec3 d=v/dist;float f=1.-exp(-pow(dist*.00125,1.7));f*=mix(1.,.6,smoothstep(20.,190.,wp.y));d.y=max(d.y,.012);return mix(col,skyBase(normalize(d))*.8,clamp(f,0.,.96));}`;

export function city({ tex, film, markShapes, small }) {
	const scene = new T.Scene(), cam = new T.PerspectiveCamera(42, 1, 2, 3000), time = { value: 0 };

	/* Sky */
	const sky = new T.Mesh(new T.SphereGeometry(2400, 48, 24), new T.ShaderMaterial({ side: T.BackSide, depthWrite: false, uniforms: { time }, vertexShader: 'varying vec3 d;void main(){d=position;gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}',
		fragmentShader: `varying vec3 d;uniform float time;${SKY}
		void main(){vec3 n=normalize(d);vec3 c=skyBase(n);float y=max(n.y,.001);vec2 p=n.xz/(y+.16);float cl=fbm(p*1.1+vec2(time*.006,0.));cl=smoothstep(.5,.86,cl)*smoothstep(.0,.12,n.y)*(1.-smoothstep(.45,.8,n.y));float side=smoothstep(-.9,.9,n.x*.8-n.z*.5);
		c=mix(c,mix(vec3(.10,.13,.29),vec3(.62,.3,.3),side)*(.55+.6*fbm(p*2.6)),cl*.62);float s=step(.9975,h21(floor(n.xz/(y+.3)*240.)));c+=s*smoothstep(.25,.6,n.y)*.35*(1.-cl);gl_FragColor=vec4(c,1.);}` }));
	sky.frustumCulled = false; scene.add(sky);

	/* Facades: windows, floors and sky reflections are drawn in the shader, from world position */
	const facade = (o = {}) => new T.ShaderMaterial({
		uniforms: { time, lit: { value: o.lit ?? 0.27 }, tint: { value: new T.Color(o.tint ?? '#0b1424') }, cell: { value: new T.Vector2(...(o.cell ?? [1.75, 3.05])) }, warm: { value: o.warm ?? 0.72 } },
		vertexShader: `varying vec3 wp;varying vec3 wn;flat varying float seed;flat varying float hgt;void main(){mat4 m=modelMatrix;seed=.31;hgt=999.;
			#ifdef USE_INSTANCING
			m=modelMatrix*instanceMatrix;seed=fract(sin(dot(instanceMatrix[3].xz,vec2(12.9898,78.233)))*43758.5453);hgt=length(instanceMatrix[1].xyz);
			#endif
			vec4 w=m*vec4(position,1.);wp=w.xyz;wn=normalize(mat3(m)*(normal/vec3(dot(m[0],m[0]),dot(m[1],m[1]),dot(m[2],m[2]))));gl_Position=projectionMatrix*viewMatrix*w;}`,
		fragmentShader: `varying vec3 wp;varying vec3 wn;flat varying float seed;flat varying float hgt;uniform float time;uniform float lit;uniform vec3 tint;uniform vec2 cell;uniform float warm;${SKY}${FOG}
		void main(){vec3 n=normalize(wn),v=normalize(wp-cameraPosition);if(hgt>900.){n=normalize(cross(dFdx(wp),dFdy(wp)));if(dot(n,v)>0.)n=-n;n=normalize(floor(n*64.+.5));}vec3 col;
			if(n.y>.8){col=tint*.5+vec3(.01,.014,.03);}
			else{
				vec3 t=normalize(cross(vec3(0,1,0),n));vec2 c=cell*(1.+vec2(.5,.25)*(h21(vec2(seed,3.))-.35));vec2 uv=vec2(dot(wp,t),wp.y)/c;vec2 id=floor(uv),f=fract(uv);vec2 w=fwidth(uv);float far=smoothstep(.28,.95,max(w.x,w.y));
				vec2 e=max(w*.9,.02);float win=smoothstep(.09-e.x,.09+e.x,f.x)*(1.-smoothstep(.91-e.x,.91+e.x,f.x))*smoothstep(.2-e.y,.2+e.y,f.y)*(1.-smoothstep(.86-e.y,.86+e.y,f.y));
				float r=h21(id+seed*91.),fl=h21(vec2(id.y,seed*37.)),zone=h21(floor(id*vec2(.22,.5))+seed*13.);
				float on=step(1.-lit*(.35+1.3*zone),r)+step(.93,fl)*step(.25,r);on=clamp(on,0.,1.);
				vec3 lamp=mix(vec3(.62,.78,1.),vec3(1.,.66,.33),step(h21(id*1.7+seed),warm));float power=.25+1.35*pow(h21(id+7.),2.5);float blind=.86-.6*pow(h21(id+11.),3.);float inside=.35+.75*smoothstep(.2,.86,f.y);inside=mix(inside,.62,smoothstep(blind-e.y,blind+e.y,f.y));inside*=1.-.55*smoothstep(.42,.2,f.y)*step(.4,h21(id+23.))*smoothstep(.1,.3,abs(f.x-h21(id+29.)));inside*=1.-.8*(1.-smoothstep(.02,.02+e.x,abs(f.x-.5)))*step(.35,h21(vec2(seed,8.)));power*=inside;
				float flick=1.-step(.9975,h21(id+floor(time*.35)))*.7;
				vec3 refl=skyBase(normalize(reflect(v,n)+vec3(0.,.02,0.)));float fr=.1+.75*pow(1.-max(dot(-v,n),0.),3.2);
				vec3 glass=mix(tint*.55,refl,fr);vec3 skin=mix(tint,mix(vec3(.085,.05,.038),vec3(.10,.092,.085),step(.8,seed)),step(.58,seed)*step(hgt,75.));vec3 wall=skin*(.7+.3*h21(vec2(id.y,1.)))+refl*.03;wall*=.8+.2*smoothstep(.0,.06,f.y);
				vec3 near=mix(wall,glass+lamp*on*power*flick*.95,win);vec3 avg=mix(tint*.7,refl,fr*.6)+vec3(1.,.72,.45)*lit*.26;
				col=mix(near,avg,far);col*=.75+.35*smoothstep(0.,40.,wp.y);col+=vec3(1.,.55,.25)*.1*exp(-wp.y*.16);
				float bay=dot(wp,t)/5.2,bf=fract(bay),bw=fwidth(bay);float shop=step(wp.y,4.7)*step(hgt,400.);float gl=smoothstep(.05,.05+bw,bf)*(1.-smoothstep(.95-bw,.95,bf))*step(.5,wp.y)*step(wp.y,3.9);float sr=h21(vec2(floor(bay),seed*7.));vec3 sc=mix(vec3(1.,.62,.3),mix(vec3(.75,.85,1.),vec3(1.,.36,.3),step(.6,fract(sr*7.))),step(.66,sr));
				col=mix(col,skin*.5+sc*gl*(.25+1.1*step(.28,sr))*(.35+.8*vn(vec2(bay*7.,wp.y*.9)+sr*40.)*smoothstep(.3,2.6,wp.y)),shop);
			}
			col=haze(col,wp);gl_FragColor=vec4(col,1.);}`,
	});

	/* Blocks: a wide avenue at x = 0, low houses at the river, towers behind */
	const box = new T.BoxGeometry(1, 1, 1).translate(0, 0.5, 0), list = [], roofs = [];
	const hill = (x, z, cx, cz, r) => Math.exp(-((x - cx) ** 2 + (z - cz) ** 2) / (r * r));
	for (let z = 62; z > -1050; z -= 44) for (let x = -760; x <= 760; x += 42) {
		if (Math.abs(x) < 34) { if (z < -470 && Math.abs(x) < 30 && z > -520) continue; if (z > -540) continue; }
		if (z > 20 && x < -28 && x > -190) continue; // the landmarks' bank
		const core = 215 * hill(x, z, 230, -430, 150) + 150 * hill(x, z, -260, -640, 170) + 90 * hill(x, z, 60, -800, 260), n = rnd() < 0.45 ? 2 : 1;
		for (let i = 0; i < n; i++) {
			let w = (n === 1 ? 30 : 14) * (0.82 + rnd() * 0.24), dd = 31 * (0.8 + rnd() * 0.24), ox = n === 1 ? 0 : (i ? 8.2 : -8.2), edge = Math.abs(x) < 60 ? Math.sign(x) * Math.max(0, 40.5 + w / 2 - Math.abs(x + ox)) : 0, base = 15 + rnd() * 15 + Math.min(18, Math.max(0, -z) * 0.05), h = base + core * (0.25 + rnd() * 0.85) + (Math.abs(x) < 80 ? 14 + rnd() * 16 : 0);
			list.push([x + ox + edge, z, w, h, dd]); if (h > 70) { list.push([x + ox + edge, z, w * 0.62, h + 9 + rnd() * 12, dd * 0.6]); roofs.push(V(x + ox + edge, h + 20, z)); } else if (rnd() > 0.5) list.push([x + ox + edge + (rnd() - 0.5) * w * 0.4, z, w * 0.36, h + 3.2, dd * 0.4]);
		}
	}
	const Z = (i) => 20 - i * 62, side = (i) => (i % 2 ? -1 : 1); for (let i = 0; i < 6; i++) list.push([side(i) * 48, Z(i) + 6, 17, 41 + (i * 7) % 12, 27]); [[-1, -76], [1, -136], [-1, -198], [1, -260]].forEach(([d, z]) => list.push([d * 47, z + 4, 14, 36, 22]));
	const blocks = new T.InstancedMesh(box, facade(), list.length), m = new T.Matrix4(), q0 = new T.Quaternion();
	list.forEach(([x, z, w, h, dd], i) => blocks.setMatrixAt(i, m.compose(V(x, 0, z), q0, V(w, h, dd)))); blocks.frustumCulled = false; scene.add(blocks);

	/* Landmarks */
	const lm = new T.Group(); scene.add(lm);
	const shard = new T.Mesh(new T.CylinderGeometry(1.4, 21, 224, 8, 1).translate(0, 112, 0), facade({ lit: 0.5, cell: [1.9, 3.6], tint: '#13233c', warm: 0.5 })); shard.position.set(118, 0, -300); shard.rotation.y = 0.35; lm.add(shard);
	const gh = [...Array(26)].map((_, i) => { const t = i / 25; return new T.Vector2(24 * Math.pow(Math.sin(Math.PI * (0.27 + 0.73 * t)), 0.72) + 0.02, t * 172); });
	const gherkin = new T.Mesh(new T.LatheGeometry(gh, 28), facade({ lit: 0.62, cell: [3.4, 3.4], tint: '#0f2a33', warm: 0.35 })); gherkin.position.set(330, 0, -470); lm.add(gherkin);
	/* Clock tower and palace: floodlit stone, drawn from world position */
	const st = (up = 30, rib = 1.9) => new T.ShaderMaterial({ uniforms: { up: { value: up }, rib: { value: rib } }, vertexShader: `varying vec3 wp;varying vec3 wn;void main(){mat4 m=modelMatrix;
			#ifdef USE_INSTANCING
			m=modelMatrix*instanceMatrix;
			#endif
			vec4 w=m*vec4(position,1.);wp=w.xyz;wn=normal;gl_Position=projectionMatrix*viewMatrix*w;}`, fragmentShader: `varying vec3 wp;varying vec3 wn;uniform float up;uniform float rib;${SKY}${FOG}
			void main(){vec3 n=normalize(wn);if(n.y>.8){gl_FragColor=vec4(haze(vec3(.02,.02,.03),wp),1.);return;}float x=dot(wp,normalize(cross(vec3(0,1,0),n)))/rib,y=wp.y/(rib*2.1);float fx=fract(x),fy=fract(y),wx=fwidth(x),far=smoothstep(.3,.9,wx);
			float pil=smoothstep(.0,.1,fx)*smoothstep(1.,.9,fx);float slot=smoothstep(.24,.32,fx)*smoothstep(.76,.68,fx)*smoothstep(.16,.24,fy)*smoothstep(.86,.78,fy);float band=smoothstep(.0,.05,fy)*smoothstep(1.,.96,fy);
			float lamp=.5+1.1*exp(-wp.y/up)+.35*exp(-abs(wp.y-60.)/9.)*step(50.,up);lamp*=n.x*.0+mix(.62,1.,step(.5,abs(n.z)));vec3 stone=vec3(.82,.46,.17);
			vec3 near=stone*lamp*(.42+.58*pil)*(.7+.3*band);near=mix(near,mix(vec3(.05,.03,.03),vec3(1.1,.7,.3),step(.72,h21(floor(vec2(x,y))))),slot*.85);vec3 c=mix(near,stone*lamp*.62,far);gl_FragColor=vec4(haze(c*.82,wp),1.);}` });
	const tower = new T.Group(); const bx = (w, h, y, mat) => { const o = new T.Mesh(new T.BoxGeometry(w, h, w).translate(0, h / 2, 0), mat); o.position.y = y; tower.add(o); return o; };
	const ts = st(80, 1.62); bx(13, 56, 0, ts); bx(15, 16, 56, ts); bx(13.4, 8, 72, ts);
	const face = (() => { const c = document.createElement('canvas'); c.width = c.height = 256; const g = c.getContext('2d'); g.fillStyle = '#fff2cf'; g.beginPath(); g.arc(128, 128, 122, 0, 7); g.fill(); g.strokeStyle = '#3a2a16'; g.lineWidth = 9; g.beginPath(); g.arc(128, 128, 117, 0, 7); g.stroke(); g.lineWidth = 3; g.beginPath(); g.arc(128, 128, 88, 0, 7); g.stroke(); for (let i = 0; i < 12; i++) { g.save(); g.translate(128, 128); g.rotate(i * Math.PI / 6); g.fillStyle = '#3a2a16'; g.fillRect(-4, -112, 8, 20); g.restore(); } g.lineCap = 'round'; for (const [a, l, w] of [[-0.95, 58, 10], [1.05, 86, 7]]) { g.lineWidth = w; g.beginPath(); g.moveTo(128, 128); g.lineTo(128 + Math.sin(a) * l, 128 - Math.cos(a) * l); g.stroke(); } const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; return t; })();
	for (let i = 0; i < 4; i++) { const f = new T.Mesh(new T.CircleGeometry(6.1, 40), new T.MeshBasicMaterial({ map: face, color: new T.Color(1.5, 1.4, 1.2) })); f.position.set(Math.sin(i * Math.PI / 2) * 7.6, 64, Math.cos(i * Math.PI / 2) * 7.6); f.rotation.y = i * Math.PI / 2; tower.add(f); }
	const cap = (r1, r0, h, y, c) => { const o = new T.Mesh(new T.CylinderGeometry(r1, r0, h, 4, 1).rotateY(Math.PI / 4), new T.MeshBasicMaterial({ color: c })); o.position.y = y + h / 2; tower.add(o); }; cap(5.2, 10, 10, 80, '#4a3f3a'); cap(4.6, 4.6, 4, 90, '#d99a52'); cap(0.3, 5, 14, 94, '#3f3835');
	tower.position.set(-104, 0, 58); lm.add(tower);
	{
		const parts = [[-141, 57, 62, 17, 18], [-141, 57, 64, 13.5, 21], [-178, 57, 17, 36, 17], [-114, 57, 9, 22, 20], [-141, 57, 9, 24, 22]], hall = new T.InstancedMesh(box, st(16, 1.5), parts.length); parts.forEach(([x, z, w, h, dd], i) => hall.setMatrixAt(i, m.compose(V(x, 0, z), q0, V(w, h, dd)))); hall.frustumCulled = false; lm.add(hall);
		const pin = []; for (let x = -171; x <= -110; x += 5.1) pin.push([x, 17, 67.2, 5.2]); for (const x of [-145.5, -136.5]) for (const z of [46.5, 67.5]) pin.push([x, 24, z, 8]); for (const x of [-186, -170]) for (const z of [49, 65]) pin.push([x, 36, z, 9]); for (const x of [-118, -110]) pin.push([x, 22, 67, 7]);
		const pins = new T.InstancedMesh(new T.ConeGeometry(0.75, 1, 6).translate(0, 0.5, 0), new T.MeshBasicMaterial({ color: '#a5662b' }), pin.length); pin.forEach(([x, y, z, h], i) => pins.setMatrixAt(i, m.compose(V(x, y, z), q0, V(1, h, 1)))); pins.frustumCulled = false; lm.add(pins);
	}
	/* The wheel */
	const wheel = new T.Group(), ring = new T.Group(), glow = (r, g, b) => new T.MeshBasicMaterial({ color: new T.Color(r, g, b) }); const R = 47;
	for (const z of [-1.4, 1.4]) { const o = new T.Mesh(new T.TorusGeometry(R, 0.42, 6, 120), glow(0.95, 0.75, 2.3)); o.position.z = z; ring.add(o); }
	const pods = new T.InstancedMesh(new T.SphereGeometry(1.7, 14, 10), glow(1.4, 1.7, 2.4), 32), spoke = new T.InstancedMesh(new T.CylinderGeometry(0.07, 0.07, R, 4).translate(0, R / 2, 0), glow(0.35, 0.33, 0.7), 64), up = V(0, 1, 0);
	for (let i = 0; i < 32; i++) { const a = i / 32 * Math.PI * 2; pods.setMatrixAt(i, m.makeTranslation(Math.cos(a) * (R + 2.6), Math.sin(a) * (R + 2.6), 0)); for (const s of [0, 1]) spoke.setMatrixAt(i * 2 + s, m.compose(V(0, 0, s ? 2.4 : -2.4), new T.Quaternion().setFromUnitVectors(up, V(Math.cos(a), Math.sin(a), s ? -0.05 : 0.05).normalize()), V(1, 1, 1))); }
	ring.add(pods, spoke); wheel.add(ring); for (const x of [-20, 20]) { const o = new T.Mesh(new T.CylinderGeometry(0.7, 1.1, 60, 8), new T.MeshBasicMaterial({ color: '#8a90b8' })); o.position.set(x / 2, -27, -8); o.rotation.z = x > 0 ? 0.33 : -0.33; o.rotation.x = 0.28; wheel.add(o); }
	wheel.position.set(-236, 44, 72); wheel.scale.setScalar(0.78); wheel.rotation.y = 0.42; lm.add(wheel);
	/* A bridge over the river: the road rises on to it and comes down into the avenue */
	const rise = (z) => { const t = Math.min(1, Math.max(0, (z - 58) / 40)); return t * t * (3 - 2 * t) * 5; };
	{
		const prof = [[-15, -2.6], [-15, 1.1], [-14.4, 1.1], [-14.4, 0.05], [14.4, 0.05], [14.4, 1.1], [15, 1.1], [15, -2.6]], P = [], n = 44, z0 = 58, z1 = 420, I = [];
		for (let i = 0; i <= n; i++) { const z = z0 + (z1 - z0) * Math.pow(i / n, 1.6), y = rise(z); for (const [x, dy] of prof) P.push(x, y + dy * Math.min(1, y + 0.02), z); }
		for (let i = 0; i < n; i++) for (let k = 0; k < 7; k++) { const a0 = i * 8 + k, b0 = a0 + 8; I.push(a0, b0, a0 + 1, a0 + 1, b0, b0 + 1); }
		const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(P, 3)); g.setIndex(I);
		const b = new T.Mesh(g, new T.ShaderMaterial({ side: T.DoubleSide, vertexShader: 'varying vec3 wp;void main(){wp=position;gl_Position=projectionMatrix*viewMatrix*vec4(position,1.);}', fragmentShader: `varying vec3 wp;${SKY}${FOG}void main(){float ax=abs(wp.x);vec3 c=vec3(.022,.026,.045);if(ax<14.3){float dash=smoothstep(.16,.1,abs(ax-4.6))*step(.5,fract(wp.z*.11))+smoothstep(.12,.07,abs(ax-.35));c=vec3(.03,.032,.045)+vec3(.09,.085,.08)*dash;float l=abs(fract(wp.z/14.5+.5)-.5)*14.5;c+=vec3(1.,.6,.3)*.22*exp(-(l*l*.03+(ax-12.)*(ax-12.)*.05));c+=skyBase(normalize(vec3(wp.x-cameraPosition.x,20.,wp.z-cameraPosition.z)))*.10;}else c+=vec3(1.,.6,.3)*.06;gl_FragColor=vec4(haze(c,wp),1.);}` })); b.frustumCulled = false; scene.add(b);
		const piers = new T.InstancedMesh(box, new T.MeshBasicMaterial({ color: '#0a1020' }), 5); for (let i = 0; i < 5; i++) piers.setMatrixAt(i, m.compose(V(0, -4, 112 + i * 46), q0, V(31, 7.2, 6))); piers.frustumCulled = false; scene.add(piers);
	}

	/* Street lights and beacons */
	const lampN = 200, lamps = new T.InstancedMesh(new T.SphereGeometry(0.3, 10, 8), glow(3.4, 2.15, 1.1), lampN), poles = new T.InstancedMesh(new T.CylinderGeometry(0.07, 0.12, 1, 6).translate(0, 0.5, 0), new T.MeshBasicMaterial({ color: '#141a2c' }), 100);
	for (let i = 0; i < lampN; i++) { const s = i % 2 ? 1 : -1; if (i < 100) { const z = 319 - Math.floor(i / 2) * 14.5, y = rise(z), x = s * (z > 70 ? 14.2 : 16.4); lamps.setMatrixAt(i, m.makeTranslation(x, y + 7.6, z)); poles.setMatrixAt(i, m.compose(V(x, y, z), q0, V(1, 7.4, 1))); } else lamps.setMatrixAt(i, m.makeTranslation(-900 + (i - 100) * 18, 5, 84.5)); }
	lamps.frustumCulled = poles.frustumCulled = false; scene.add(lamps, poles);
	const beacon = new T.InstancedMesh(new T.SphereGeometry(0.95, 8, 6), glow(5, 0.35, 0.2), roofs.length); roofs.forEach((p, i) => beacon.setMatrixAt(i, m.makeTranslation(p.x, p.y, p.z))); beacon.frustumCulled = false; scene.add(beacon);

	/* Traffic: British side of the road. White towards the camera, red away from it */
	const N = small ? 150 : 250, parts = [[0, 1.84, 0.72, 4.4, 0, 0.68, 0], [1, 1.52, 0.58, 2.2, 0, 1.3, 0.25], [2, 0.42, 0.17, 0.06, -0.62, 0.74, -2.22], [2, 0.42, 0.17, 0.06, 0.62, 0.74, -2.22], [3, 0.46, 0.14, 0.06, -0.62, 0.84, 2.22], [3, 0.46, 0.14, 0.06, 0.62, 0.84, 2.22]], cg = new T.InstancedBufferGeometry();
	{
		const P = [], Nn = [], K = [], C = [], I = []; for (const [k, w, h, l, x, y, z] of parts) { const g = new T.BoxGeometry(w, h, l), o = P.length / 3; const pa = g.attributes.position.array, na = g.attributes.normal.array; for (let i = 0; i < pa.length; i += 3) { const taper = k === 1 && pa[i + 1] > 0 ? 0.74 : 1; P.push(pa[i] * taper, pa[i + 1], pa[i + 2] * taper); Nn.push(na[i], na[i + 1], na[i + 2]); K.push(k); C.push(x, y, z); } for (const i of g.index.array) I.push(i + o); }
		cg.setAttribute('position', new T.Float32BufferAttribute(P, 3)); cg.setAttribute('nn', new T.Float32BufferAttribute(Nn, 3)); cg.setAttribute('k', new T.Float32BufferAttribute(K, 1)); cg.setAttribute('ce', new T.Float32BufferAttribute(C, 3)); cg.setIndex(I); cg.instanceCount = N;
		const a = new Float32Array(N * 4); for (let i = 0; i < N; i++) { if (i > N * 0.6) { const row = 84 - Math.floor(rnd() * 11) * 44 - 22, d = rnd() < 0.5; a.set([row + (d ? 2.6 : -2.6), rnd() * 1300, (d ? 1 : -1) * (9 + rnd() * 5), 2 + rnd() * 0.9], i * 4); } else { const d = i % 2 < 1, lane = i % 4 < 2 ? 2.6 : 7; a.set([d ? lane : -lane, (Math.floor(i / 4) + 0.15 + rnd() * 0.7) * (900 / (N * 0.15)), (d ? 1 : -1) * (lane < 5 ? 15 : 11.5), 1 + rnd() * 0.9], i * 4); } } cg.setAttribute('a', new T.InstancedBufferAttribute(a, 4));
	}
	const cars = new T.Mesh(cg, new T.ShaderMaterial({ uniforms: { time }, vertexShader: `attribute vec4 a;attribute vec3 nn;attribute vec3 ce;attribute float k;uniform float time;varying vec3 wp;varying vec3 n;flat varying float kk;flat varying float sd;
		float rise(float z){float t=clamp((z-58.)/40.,0.,1.);return t*t*(3.-2.*t)*5.;}
		void main(){kk=k;sd=fract(a.w*37.);bool cr=a.w>=2.;float dir=sign(a.z);float z=cr?mod(a.y+time*a.z,1300.)-650.:320.-mod(a.y-time*a.z,900.);
			vec3 o=cr?vec3(z,0.,a.x):vec3(a.x,rise(z),z);float far=1.;if(k>1.5)far=1.+max(0.,length(o-cameraPosition)-40.)*.011;vec3 p=position*far+ce;n=nn;p.xz*=-dir;n.xz*=-dir;if(cr){p=vec3(-p.z,p.y,p.x);n=vec3(-n.z,n.y,n.x);}
			wp=p+o;gl_Position=projectionMatrix*viewMatrix*vec4(wp,1.);}`,
		fragmentShader: `varying vec3 wp;varying vec3 n;flat varying float kk;flat varying float sd;${SKY}${FOG}
		void main(){vec3 v=normalize(wp-cameraPosition);vec3 c;if(kk>2.5)c=vec3(3.4,.16,.1);else if(kk>1.5)c=vec3(3.,2.7,2.2);else{vec3 r=skyBase(normalize(reflect(v,normalize(n))+vec3(0.,.05,0.)));vec3 paint=sd<.4?vec3(.01,.012,.018):sd<.62?vec3(.17,.18,.2):sd<.8?vec3(.05,.055,.07):sd<.92?vec3(.012,.03,.09):vec3(.16,.012,.014);float fr=.12+.6*pow(1.-abs(dot(v,normalize(n))),3.);c=kk>.5?r*(.25+fr)*.8:paint*(.5+.5*max(n.y,0.))+r*fr;c+=vec3(1.,.6,.3)*.03*max(n.y,0.);}
		gl_FragColor=vec4(haze(c,wp),1.);}` }));
	cars.frustumCulled = false; scene.add(cars);
	/* Red buses */
	const busTex = (() => { const c = document.createElement('canvas'); c.width = 256; c.height = 104; const g = c.getContext('2d'); g.fillStyle = '#b3131b'; g.fillRect(0, 0, 256, 104); for (const y of [14, 60]) { g.fillStyle = '#ffe2ab'; g.fillRect(8, y, 240, 24); g.fillStyle = '#7d0d12'; for (let x = 8; x < 250; x += 40) g.fillRect(x, y, 4, 24); } g.fillStyle = '#2a0507'; g.fillRect(0, 96, 256, 8); const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; return t; })();
	const busSide = new T.MeshBasicMaterial({ map: busTex, color: new T.Color(0.8, 0.74, 0.68) }), busRed = new T.MeshBasicMaterial({ color: '#8d0f16' }), buses = [0, 1, 2, 3, 4].map((i) => { const b = new T.Mesh(new T.BoxGeometry(2.6, 4.5, 11), [busSide, busSide, busRed, busRed, busSide, busSide]); b.userData = { z: 60 + i * 170, dir: i % 2 ? 1 : -1 }; scene.add(b); return b; });

	/* Screens: the work itself */
	const screens = [], halo = (() => { const c = document.createElement('canvas'); c.width = c.height = 128; const g = c.getContext('2d'), r = g.createRadialGradient(64, 64, 0, 64, 64, 64); r.addColorStop(0, 'rgba(255,255,255,.75)'); r.addColorStop(0.4, 'rgba(255,255,255,.22)'); r.addColorStop(1, 'rgba(255,255,255,0)'); g.fillStyle = r; g.fillRect(0, 0, 128, 128); return new T.CanvasTexture(c); })();
	const addScreen = (map, w, h, x, y, z, tint, gain = 1.1, stop = -1) => {
		const g = new T.Group(), mat = new T.ShaderMaterial({ uniforms: { map: { value: map }, k: { value: gain }, vid: { value: 0 }, grid: { value: new T.Vector2(w * 7, h * 7) } }, vertexShader: 'varying vec2 u;varying vec3 wp;void main(){u=uv;wp=(modelMatrix*vec4(position,1.)).xyz;gl_Position=projectionMatrix*viewMatrix*vec4(wp,1.);}', fragmentShader: `uniform sampler2D map;uniform float k;uniform float vid;uniform vec2 grid;varying vec2 u;varying vec3 wp;${SKY}${FOG}void main(){vec3 c=texture2D(map,u).rgb;c=mix(c,pow(c,vec3(2.2)),vid);vec2 g=fract(u*grid);float w=max(fwidth(u.x*grid.x),fwidth(u.y*grid.y));float led=mix(.8+.34*smoothstep(.5,.1,length(g-.5)),1.,smoothstep(.2,.6,w));gl_FragColor=vec4(haze(c*k*led,wp),1.);}` });
		const s = new T.Mesh(new T.PlaneGeometry(w, h), mat), dark = new T.MeshBasicMaterial({ color: '#060a14' }), frame = new T.Mesh(new T.BoxGeometry(w + 0.7, h + 0.7, 1.4), dark); frame.position.z = -1.1; g.add(frame, s);
		if (Math.abs(x) > 1) for (const dy of [-h * 0.32, h * 0.32]) { const x0 = Math.abs(x) + w * 0.26, p = new T.Mesh(new T.BoxGeometry(45 - x0, 0.6, 0.6), dark); p.position.set(Math.sign(x) * (45 + x0) / 2, y + dy, z + w * 0.26 * 0.613 - 2.4); scene.add(p); }
		const l = new T.Mesh(new T.PlaneGeometry(w * 2, h * 2.2), new T.MeshBasicMaterial({ map: halo, color: tint, transparent: true, opacity: 0.2, blending: T.AdditiveBlending, depthWrite: false })); l.position.z = -1.8; g.add(l);
		g.position.set(x, y, z); g.rotation.y = -Math.sign(x) * 0.55; scene.add(g); screens.push({ g, mat, l, gain, stop, own: map, tallScreen: h > w }); return mat;
	};
	const F = film, P = (n) => tex('media/photo/' + n + '.webp'), S = (n) => tex('media/web/' + n + '.webp');
	/* One main screen per stop, alternating sides; smaller ones between them */
	addScreen(F('lfd-westminster'), 32, 18, 24.5, 24, Z(0), '#ff6f73', 1.05, 0);
	addScreen(F('ofd-s31-campaign'), 32, 18, -24.5, 24, Z(1), '#ff6b7f', 0.95, 1);
	addScreen(S('lenieboya'), 32, 20, 24.5, 24.5, Z(2), '#ffd9c9', 0.86, 2);
	addScreen(P('lfd-s8-campaign-close-up'), 15.4, 23.1, -20, 25, Z(3) + 3, '#1f62ff', 1.3, 3); addScreen(P('lfd-s8-campaign-portrait'), 15.4, 23.1, -34, 25, Z(3) + 11.6, '#2b6dff', 1.3, 3);
	addScreen(F('lfd-s7-runway'), 32, 18, 24.5, 24, Z(4), '#9db4ff', 1.75, 4);
	addScreen(F('lfd-s7-campaign'), 32, 18, -24.5, 24, Z(5), '#cfe3d6', 0.95, 5);
	addScreen(S('wolax'), 19, 11.9, -28.5, 14.5, -76, '#b9c4d6', 0.95); addScreen(P('web-prominent-cover'), 11, 13.75, 31, 16, -136, '#7fb0ff', 0.9); addScreen(S('keka'), 19, 11.9, -28.5, 14.5, -198, '#c98a6a', 1.1); addScreen(P('web-coolbaba-cover'), 11, 13.75, 31, 16, -260, '#a7b7ff', 0.95);

	/* The studio's own tower and sign at the end of the avenue */
	const hq = new T.InstancedMesh(box, facade({ lit: 0.55, warm: 0.85, tint: '#101a2e' }), 2); hq.setMatrixAt(0, m.compose(V(0, 0, -500), q0, V(52, 84, 40))); hq.setMatrixAt(1, m.compose(V(0, 0, -505), q0, V(38, 92, 28))); hq.frustumCulled = false; scene.add(hq);
	const signMat = new T.MeshBasicMaterial({ side: T.DoubleSide }), signLit = new T.Color(1.12, 0.215, 0.012), sign = new T.Group(); let signOn = 1; for (const s of markShapes) { const g = new T.ExtrudeGeometry(s, { depth: 90, bevelEnabled: false, curveSegments: 8 }); g.translate(-1000, -905, 0); g.rotateX(Math.PI); g.scale(0.026, 0.026, 0.026); sign.add(new T.Mesh(g, [signMat, new T.MeshBasicMaterial({ color: '#7a2c08', side: T.DoubleSide })])); }
	sign.position.set(0, 94.5, -478); scene.add(sign); { const l = new T.Mesh(new T.PlaneGeometry(130, 80), new T.MeshBasicMaterial({ map: halo, color: '#ff7a2a', transparent: true, opacity: 0.38, blending: T.AdditiveBlending, depthWrite: false })); l.position.set(0, 106, -484); scene.add(l); sign.userData.l = l; }

	const nameCanvas = (w, h, draw) => { const c = document.createElement('canvas'); c.width = w; c.height = h; const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 4; t.draw = (s) => { draw(c.getContext('2d'), w, h, s); t.needsUpdate = true; }; return t; };
	const fit = (g, t, w, max) => { let z = max; do { z -= 6; g.font = `750 ${z}px Onest, sans-serif`; g.letterSpacing = `${-z * 0.035}px`; } while (g.measureText(t).width > w && z > 40); return z; };
	const wideName = (bg, ink) => (g, w, h, t) => { g.fillStyle = bg; g.fillRect(0, 0, w, h); g.fillStyle = ink; g.textAlign = 'center'; g.textBaseline = 'middle'; const z = fit(g, t, w * 0.86, h * 0.62); g.fillText(t, w / 2 - z * 0.017, h / 2 + z * 0.04); };
	const tallName = (bg, ink) => (g, w, h, t) => { g.fillStyle = bg; g.fillRect(0, 0, w, h); g.fillStyle = ink; g.save(); g.translate(w / 2, h / 2); g.rotate(-Math.PI / 2); g.textAlign = 'center'; g.textBaseline = 'middle'; const z = fit(g, t, h * 0.86, w * 0.62); g.fillText(t, 0, z * 0.04); g.restore(); };
	const nt = nameCanvas(1536, 640, wideName('#f0590f', '#fff')), names = [nameCanvas(1280, 720, wideName('#f0590f', '#fff')), nameCanvas(1280, 720, wideName('#f4f3ef', '#11131c')), nameCanvas(720, 1080, tallName('#f4f3ef', '#f0590f'))];
	const setName = (t) => { nt.draw(t); names.forEach((n) => n.draw(t)); };
	const takeover = (on) => screens.forEach((o, i) => { if (o.name) return; const u = o.mat.uniforms; o.taken = on; if (on) { u.map.value = o.tallScreen ? names[2] : names[o.stop % 2 === 0 ? 0 : 1]; u.vid.value = 0; } else { u.map.value = o.live ?? o.own; u.vid.value = o.live ? 1 : 0; } });
	{ const sgn = addScreen(nt, 45, 18.75, 0.001, 68, -478.6, '#ff7a2a', 0.95); const o = screens[screens.length - 1]; o.g.rotation.y = 0; o.name = 1; }

	/* Ground: wet streets and the river mirror everything above them */
	const mirror = new Reflector(new T.PlaneGeometry(3200, 3200), { textureWidth: small ? 512 : 1024, textureHeight: small ? 512 : 1024, clipBias: 0.02, multisample: small ? 0 : 2, shader: { name: 'wet', uniforms: { color: { value: null }, tDiffuse: { value: null }, textureMatrix: { value: null }, time }, vertexShader: 'uniform mat4 textureMatrix;varying vec4 uv4;varying vec3 wp;void main(){uv4=textureMatrix*vec4(position,1.);wp=(modelMatrix*vec4(position,1.)).xyz;gl_Position=projectionMatrix*viewMatrix*vec4(wp,1.);}',
		fragmentShader: `uniform sampler2D tDiffuse;uniform float time;varying vec4 uv4;varying vec3 wp;${SKY}${FOG}
		void main(){vec2 b=uv4.xy/uv4.w;float ax=abs(wp.x);float river=smoothstep(70.,74.,wp.z)*(1.-smoothstep(690.,700.,wp.z));float dist=length(wp-cameraPosition);
			vec2 w1=vec2(vn(wp.xz*vec2(.16,.5)+time*vec2(.25,.5)),vn(wp.xz*vec2(.21,.62)-time*vec2(.2,.35)+9.))-.5;vec2 w2=vec2(vn(wp.xz*1.3+time*.7),vn(wp.xz*1.5-time*.6+4.))-.5;
			float puddle=smoothstep(.38,.62,fbm(wp.xz*.07));vec2 rough=(vec2(vn(wp.xz*3.1),vn(wp.xz*3.3+5.))-.5);
			vec2 off=mix(rough*vec2(.004,.012)*(1.-puddle*.8)*clamp(40./dist,.1,1.),(w1*vec2(.05,.13)+w2*vec2(.012,.035))*clamp(60./dist,.12,1.),river);
			vec3 r=vec3(0.);float tw=0.;for(int i=0;i<7;i++){float k=float(i)/6.;float s=mix(.09*(1.-puddle*.6),.03,river)*k*clamp(70./dist,.15,1.);float wt=1.-k*.75;r+=texture2D(tDiffuse,b+off*(1.+k)+vec2(0.,s)).rgb*wt;tw+=wt;}r/=tw;
			float fr=pow(1.-max(dot(normalize(cameraPosition-wp),vec3(0,1,0)),0.),3.);vec3 base=mix(vec3(.012,.016,.03),vec3(.006,.02,.045),river);
			float pave=smoothstep(15.6,15.7,ax)*(1.-river);float road=(1.-pave)*(1.-river);
			float dash=smoothstep(.16,.1,abs(ax-4.6))*step(.5,fract(wp.z*.11))+smoothstep(.12,.07,abs(ax-.35))+smoothstep(.1,.05,abs(ax-14.6));float gn=vn(wp.xz*2.3)*.5+vn(wp.xz*9.)*.5;base=mix(base,vec3(.017,.018,.026)*(.8+.4*gn),1.-river);base+=vec3(.2,.19,.17)*dash*road*(1.-smoothstep(60.,170.,dist))*.4;
			vec2 sl=abs(fract(wp.xz/vec2(1.6,2.4))-.5);float jw=smoothstep(.0,.03,min(.5-sl.x,.5-sl.y));base=mix(base,vec3(.042,.038,.042)*(.75+.25*mix(1.,jw,1.-smoothstep(30.,90.,dist))),pave);
			float lz=abs(fract((wp.z-15.)/14.5+.5)-.5)*14.5;float pool=exp(-(lz*lz+(ax-16.4)*(ax-16.4))*.035);base+=vec3(1.,.58,.27)*(.16*pool)*(1.-river);base+=vec3(1.,.6,.32)*.12*exp(-max(40.-ax,0.)*.22)*pave;
			float kr=mix(mix(.12,.5,puddle*.8),.1,pave);vec3 c=base+r*mix(kr,.8,river)*mix(.5,1.,fr);c=haze(c,wp);gl_FragColor=vec4(c,1.);}` } });
	mirror.rotation.x = -Math.PI / 2; scene.add(mirror);

	/* Flight: over the river, across the bridge, up the avenue from screen to screen, to the studio's sign */
	const path = (tall) => {
		const a = [V(-46, 38, 380)], b = [V(-46, 94, 0)]; if (tall) { a[0].set(-58, 44, 430); b[0].set(-60, 128, 0); }
		for (let i = 0; i < 6; i++) { const s = side(i); if (tall) { a.push(V(-s * 7, 15, Z(i) + 50)); b.push(V(s * 22, 8.5, Z(i))); } else { a.push(V(-s * 7, 15, Z(i) + 50)); b.push(V(s * 6, 21, Z(i))); } }
		a.push(tall ? V(0, 62, -290) : V(0, 62, -352)); b.push(tall ? V(0, 58, -480) : V(0, 72, -480)); const c = (p) => new T.CatmullRomCurve3(p, false, 'catmullrom', 0.42); return [c(a), c(b)];
	};
	const paths = [path(false), path(true)], a = V(0, 0, 0), b = V(0, 0, 0), ease = (t) => t * t * (3 - 2 * t), HOLD = 0.5;
	/* u = stop number + how far through it: a slow drift while the text is up, then the ride to the next one */
	const along = (u) => { const i = Math.min(6, Math.floor(u)), s = u - i; return Math.min(7, i + (s < HOLD ? s * 0.16 : HOLD * 0.16 + ease((s - HOLD) / (1 - HOLD)) * (1 - HOLD * 0.16))); };
	const nearStop = (u, i) => { const d = along(u) - (i + 1); return Math.max(0, 1 - Math.abs(d) * 1.6); };
	return {
		scene, cam, screens, setName, takeover, mirror, bloom: [0.34, 0.55, 0.92], exposure: 1.1,
		frame(u, dt, mx, my, tall) {
			time.value += dt; const w = along(u), t = w / 7, [A, B] = paths[tall ? 1 : 0]; A.getPoint(t, a); B.getPoint(t, b); const mid = Math.sin(Math.PI * (w % 1));
			cam.position.copy(a); cam.position.x += mx * 1.5; cam.position.y += my * 1.1; cam.lookAt(b.x + mx * 2.5, b.y + my * 2, b.z); cam.fov = (tall ? 66 : 45) + mid * (w > 0.4 && w < 6.6 ? 7 : 0);
			if (w > 1 && w < 6) cam.rotateZ((Math.floor(w) % 2 ? 1 : -1) * mid * 0.045);
			const calm = w < 0.6 || w > 6.4 ? 1 : 0; signOn += ((calm ? 1 : 0.2) - signOn) * Math.min(1, dt * 4 || (dt ? 1 : 0.2)); signMat.color.copy(signLit).multiplyScalar(signOn); sign.userData.l.material.opacity = 0.38 * signOn;
			for (const o of screens) { const f = o.name ? signOn : o.taken ? 1 / o.gain : calm ? 1 : o.stop < 0 ? 0.42 : 0.3 + 0.7 * Math.min(1, nearStop(u, o.stop) * 1.5); o.f = o.f === undefined ? f : o.f + (f - o.f) * Math.min(1, dt * 5); o.mat.uniforms.k.value = o.gain * o.f; o.l.material.opacity = 0.2 * o.f; }
			ring.rotation.z = time.value * 0.045; beacon.material.color.setRGB(2.2 + 3 * Math.max(0, Math.sin(time.value * 2.2)), 0.3, 0.18);
			for (const o of buses) { const z = ((o.userData.z + time.value * 9) % 860); o.position.set(o.userData.dir > 0 ? 11 : -11, 0, o.userData.dir > 0 ? -520 + z : 330 - z); o.position.y = rise(o.position.z) + 2.7; }
		},
	};
}
