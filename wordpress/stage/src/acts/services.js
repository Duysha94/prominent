/* Six services: one photograph each, behind a sheet of fluted glass. The sheet
   sweeps the frame to change the picture, then draws back and holds the words. */
import { program, FULL, pass } from '../gl.js';
import { mix, steps, inOut, span } from '../math.js';
import { photo } from '../shots.js';

const FLUTED = `in vec2 u;out vec4 o;uniform sampler2D a;uniform sampler2D b;uniform float ia;uniform float ib;uniform float asp;uniform float k;uniform float edge;uniform float tall;uniform float time;uniform float drift;uniform vec2 pan;uniform float rest;uniform float push;
vec2 fit(vec2 p,float i,float z){vec4 r=tall<.5?vec4(rest-.02,0.,1.02,1.):vec4(0.,.42,1.,1.);vec2 s=(p-r.xy)/(r.zw-r.xy);float w=(r.z-r.x)*asp/(r.w-r.y);s=(s-.5)/z+.5;return w>i?vec2(s.x,1.-(1.-s.y)*i/w-(i<1.?.03:0.)):vec2((s.x-.5)*w/i+(i>1.3?.68:.5),s.y);}
vec3 shot(sampler2D t,vec2 q,float l){vec2 m=abs(mod(q+1.,2.)-1.);return textureLod(t,clamp(m,.004,.996),l).rgb;}
void main(){float N=tall<.5?floor(34.*asp/1.6):15.;float ix=floor(u.x*N),lx=fract(u.x*N)*2.-1.;float line=tall<.5?(ix+.5)/N:u.y;float in_=1.-step(edge,line);vec2 p=u+pan;
float order=tall<.5?ix/N:ix/N*.6+u.y*.4;float e=clamp(k*1.9-order*.9,0.,1.);
if(in_>.5){float bulge=lx*(1.-.35*lx*lx);vec2 q=vec2((ix+.5)/N-bulge*.5/N*3.4,u.y)+pan;q.x-=lx*e*(1.-e)*.3;float side=step(lx*.5+.5,e);vec3 c=mix(shot(a,fit(q,ia,1.04+push*.05),2.6),shot(b,fit(q,ib,1.04),2.6),side);
/* the rods: a bright line, a soft shade, and a dark joint between them */
float h=exp(-pow((lx+.52+.1*sin(ix*1.7+drift))/.09,2.)),h2=exp(-pow((lx-.66)/.05,2.));float run=.55+.45*sin(u.y*2.4+ix*.35+drift*1.7);float dark=tall<.5?mix(.30,.62,smoothstep(rest*.55,1.05,line)):mix(.24,.6,smoothstep(.30,.9,u.y));c=c*dark*(1.-.55*pow(abs(lx),4.));c+=vec3(1.,.95,.9)*h*.16*run+vec3(1.,.62,.36)*h2*.10*(1.-run)+vec3(1.,.9,.8)*e*(1.-e)*.35*h;
float cut=tall<.5?smoothstep(1.2/N,0.,edge-line):smoothstep(.006,0.,edge-line);c+=vec3(1.,.8,.62)*cut*.18;o=vec4(c,1.);}
else{float side=step(.5,k);vec3 c=mix(shot(a,fit(p,ia,1.04+push*.05),0.),shot(b,fit(p,ib,1.04),0.),side);float sh=exp(-(line-edge)*(tall<.5?16.:26.));c*=1.-.5*sh;c*=1.-.28*smoothstep(.80,1.,u.y);o=vec4(c,1.);}}`;

export default class Services {
	constructor(el) {
		this.el = el; this.items = [...el.querySelectorAll('.svc__item')]; this.n = this.items.length;
		this.len = 0.42 * this.n; this.tail = 1.05;
		this.fluted = program(FULL, FLUTED); this.shots = []; this.v = 0;
	}
	load() { this.shots = this.items.map((x) => { const a = x.querySelector('[data-svc-img]'); return photo(a.dataset.svcFull || a.dataset.svcImg); }); }
	step(_dt, s) {
		this.v = steps(s.p, this.n, 0.55);
		const i = Math.round(this.v);
		if (i !== this.on) { this.on = i; this.items.forEach((x, k) => x.classList.toggle('is-on', k === i)); }
	}
	/* Where the page has to be for the n-th service to be the one on show. */
	spot(i) { return this.n > 1 ? i / (this.n - 1) : 0; }
	page(s) {
		const { asp, mx, my } = s, tall = asp < 0.85, i = Math.min(this.n - 1, Math.floor(this.v)), f = this.v - i, A = this.shots[i], B = this.shots[Math.min(this.n - 1, i + 1)] || A;
		const r = (t) => (t && t.ready ? t.w / t.h : 0.667), rest = tall ? 0.53 : 0.52, open = inOut(span(s.lead, 0.55, 1));
		const wave = Math.min(span(f, 0, 0.36), 1 - span(f, 0.64, 1));
		pass(this.fluted, { a: A, b: B, ia: r(A), ib: r(B), asp, k: inOut(span(f, 0.22, 0.78)), edge: mix(mix(1.06, rest, open), 1.06, inOut(wave)), tall: tall ? 1 : 0, time: s.time, drift: s.time * 0.25 + s.p * 9 + mx, pan: [mx * 0.008, my * -0.006], rest, push: f });
	}
}
