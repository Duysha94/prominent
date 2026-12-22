/* The AK mark in thick optical glass. It bends whatever picture stands behind
   it, and can show another picture inside: the way into the next scene. */
import { gl, program, mesh, draw, target } from './gl.js';
import { mul, trs, apply } from './math.js';
import GEO from './mark.json';

/* The studio around the glass, shared by everything made of it. Needs `light`. */
export const STUDIO = `float box(float x,float c,float h,float f){return smoothstep(h+f,h-f,abs(x-c));}
/* The studio around the glass: tall white strips, a top box, the brand's orange from below. */
vec3 studio(vec3 d){float a=atan(d.x,d.z)+light;a=mod(a+3.14159,6.28318)-3.14159;float y=d.y;vec3 k=vec3(.012,.013,.016);
k+=vec3(1.,.97,.93)*4.2*box(a,-.95,.07,.05)*box(y,.1,.75,.12);k+=vec3(.95,.97,1.)*1.9*box(a+y*.55,.5,.17,.05)*box(y,.1,.62,.2);k+=vec3(.95,.97,1.)*.9*box(a+y*.55,.16,.05,.03)*box(y,.1,.62,.2);k+=vec3(1.,.8,.66)*.8*box(a+y*.55,-.42,.2,.16)*box(y,-.05,.5,.3);k+=vec3(1.)*3.*box(a,2.35,.05,.05)*box(y,0.,.8,.1);
k+=vec3(1.,.42,.1)*2.4*box(a,-2.3,.3,.2)*box(y,-.1,.7,.2);k+=vec3(1.,.95,.88)*1.5*smoothstep(.74,.95,y);k+=vec3(1.,.36,.07)*1.7*smoothstep(-.35,-.95,y);return k;}
`;
const VERT = `layout(location=0) in vec3 pos;layout(location=1) in vec3 nor;uniform mat4 MV;uniform mat4 P;centroid out vec3 w;centroid out vec3 n;centroid out vec3 l;
void main(){l=pos/60000.;w=(MV*vec4(l,1.)).xyz;n=mat3(MV)*(nor/127.);gl_Position=P*vec4(w,1.);}`;
const BACK = `centroid in vec3 w;centroid in vec3 n;centroid in vec3 l;out vec4 o;uniform vec3 c;uniform float s;void main(){o=vec4(normalize(n),(length(w)-length(c))/s);}`;
const FRONT = `centroid in vec3 w;centroid in vec3 n;centroid in vec3 l;out vec4 o;uniform sampler2D page;uniform sampler2D next;uniform sampler2D back;uniform mat4 P;uniform mat4 MV;uniform vec2 px;uniform float s;uniform vec3 c;uniform float time;uniform float light;uniform float show;uniform int taps;uniform float deep;uniform float inside;uniform float still;uniform vec3 tint;uniform float rim;
${STUDIO}mat3 R;
void far(ivec2 f,vec3 b0,vec3 N,float dw,out vec3 B,out float t){vec4 b=texelFetch(back,clamp(f,ivec2(0),textureSize(back,0)-1),0);if(length(b.xyz)<.1){B=-N;t=s*.02;return;}B=normalize(b.xyz);float z=dot(B,R[2]),k=smoothstep(.75,1.,abs(z));if(abs(z)>.985)B=R[2]*sign(z);B=normalize(B+b0*k*sign(z));t=clamp(b.w*s-dw,s*.004,s*.5);}
vec2 seen(vec3 q){vec4 k=P*vec4(q,1.);return k.xy/k.w*.5+.5;}
vec2 bend(vec3 I,vec3 N,vec3 B,float t,float ior,out vec3 q){vec3 a=refract(I,N,1./ior);vec3 p=w+a*t;vec3 b=refract(a,-B,ior);if(dot(b,b)<.01)b=reflect(a,-B);q=b;float z=min(b.z,-.22);vec3 h=p+vec3(b.xy/-z,-1.)*deep*s;vec3 g=p+I/-I.z*deep*s;return seen(vec3(mix(h.xy,g.xy,still),h.z));}
void main(){vec3 I=normalize(w);R=mat3(MV)/s;vec3 N=normalize(n);if(dot(N,I)>0.)N=-N;
/* Poured glass is never quite flat: a slow wave and a slight dome give every face some lens. */
vec3 f=R*vec3(l.xy*.62+.035*vec2(sin(l.y*17.+l.x*6.+time*.35),cos(l.x*15.-l.y*5.-time*.3)),0.)*(1.-still);float face=smoothstep(.75,1.,abs(dot(N,R[2])));N=normalize(N+f*face*sign(dot(N,R[2])));
ivec2 fc=ivec2(gl_FragCoord.xy*px);float dw=length(w)-length(c);
vec3 acc=vec3(0.),sum=vec3(0.),q,B,Bm=vec3(0.),qm=vec3(0.),alt=vec3(0.);float t,tm=0.;
far(fc,f,N,dw,B,t);vec2 ts=vec2(textureSize(page,0)),hm=bend(I,N,B,t,1.41,q)*ts;float gw=max(length(dFdx(hm)),length(dFdy(hm))),sw=length(bend(I,N,B,t,1.535,q)*ts-hm)/float(taps);float lod=clamp(log2(max(min(gw,6.),sw*1.3)),0.,4.);
/* Each colour of the spectrum looks at a slightly different spot of the far side, which also smooths its edges. */
for(int i=0;i<taps;i++){float x=(float(i)+.5)/float(taps);vec3 weight=clamp(vec3(1.5-abs(x-.12)*4.2,1.4-abs(x-.5)*4.2,1.5-abs(x-.88)*4.2),0.,1.)+.02;
for(int k=0;k<2;k++){float r=float(i*2+k)*2.4;far(fc+ivec2(round(vec2(cos(r),sin(r))*1.45)),f,N,dw,B,t);vec2 h=bend(I,N,B,t,mix(1.41,1.535,x),q);acc+=textureLod(page,h,lod).rgb*weight;if(inside>0.)alt+=textureLod(next,h,lod).rgb*weight;sum+=weight;qm+=q;Bm+=B;tm+=t;}}
vec3 g=mix(acc/sum,alt/sum,inside);qm=normalize(qm);B=normalize(Bm);t=tm/float(taps*2);
/* Rays that never reach the picture leave towards the studio lights: bright cut edges. */
float lost=smoothstep(-.42,-.08,qm.z)*(1.-still);g=mix(g,studio(qm)*.62,lost*.92);
g*=mix(exp(-t/s*tint),vec3(1.),still);
float F=.04+.96*pow(1.-max(dot(-I,N),.2),5.);vec3 sp=studio(reflect(I,N))*(F*1.5+.1);vec3 sb=studio(reflect(I,-B))*.05;sp=(1.-exp(-(sp+sb)*1.25))*(1.-still*face);
g=1.-(1.-clamp(g,0.,1.))*(1.-sp);g+=vec3(1.,.55,.25)*.05*pow(1.-max(dot(-I,N),0.),2.)*(1.-still);
/* Where a rounded edge is thinner than a pixel, settle on its average instead of sparkling. */
float thin=max((1.-smoothstep(3.,11.,rim))*(1.-face)*.8,1.-smoothstep(.02,.30,dot(-I,N)))*(1.-still);g=mix(g,textureLod(page,gl_FragCoord.xy*px/vec2(textureSize(back,0)),1.5).rgb*.62+vec3(.2,.17,.15),thin);
o=vec4(g,1.)*show;}`;

const bytes = (s) => Uint8Array.from(atob(s), (k) => k.charCodeAt(0)).buffer;
let backP, frontP, backT, letters;
export const ready = () => {
	backP = program(VERT, BACK);
	frontP = program(VERT, FRONT);
	backT = target({ half: true });
	letters = GEO.map((g) => mesh({ 0: [new Int16Array(bytes(g.P)), 3, gl.SHORT, 8], 1: [new Int8Array(bytes(g.N)), 3, gl.BYTE, 4] }, new Uint16Array(bytes(g.I))));
};
/* Where each letter sits inside the whole mark, and the widest spot on its face. */
export const HOME = GEO.map((g) => g.h);
export const HEART = [[0.2148, 0.0877, 0.058], [0.0865, 0.1588, 0.058]];

/* poses: [{ i: letter, p: [x,y,z], r: [x,y,z], s, show }] */
export const glass = (into, w, h, poses, cam, look) => {
	const { P, V } = cam, k = look.fast ? 0.6 : 1;
	backT.size(w * k, h * k);
	const set = poses.filter((q) => (q.show ?? 1) > 0.003).map((q) => {
		const MV = mul(V, trs(q.p, q.r, q.s)), c = apply(V, q.p);
		return { mesh: letters[q.i], u: { MV, P, s: q.s, c, rim: 0.028 * q.s * P[5] * h / (2 * Math.max(0.01, -c[2])), show: q.show ?? 1, inside: q.inside ?? 0, still: q.still ?? 0, next: q.next } };
	}).sort((a, b) => a.u.c[2] - b.u.c[2]);
	if (!set.length) return;
	backT.open(0, 0, 0, 0);
	for (const g of set) draw(backP, g.mesh, g.u, { depth: true, cull: -1 });
	into(); // back to the picture being drawn
	for (const g of set) {
		draw(frontP, g.mesh, { ...g.u, page: look.page, next: g.u.next, back: backT, px: [backT.w / w, backT.h / h], time: look.time, light: look.light ?? 0, taps: look.fast ? 4 : 8, deep: look.deep ?? 0.9, tint: look.tint ?? [0.55, 0.75, 1] }, { depth: true, blend: true, cull: 1 });
	}
};
