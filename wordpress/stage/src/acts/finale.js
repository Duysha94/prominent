/* The last page of the shot: ribbon, mark and light together behind the footer. */
import { program, FULL, pass, draw } from '../gl.js';
import { persp, view, mix, out } from '../math.js';
import { ribbon, RIB_V, RIB_F } from './idea.js';
import { glass, HOME } from '../glass.js';

const EMBER = `in vec2 u;out vec4 o;uniform float asp;uniform float p;uniform float tall;uniform float time;uniform float up;
void main(){vec2 c=tall<.5?vec2(.70,.44):vec2(.6,.48);c.y+=up;vec2 q=(u-c)*vec2(asp,1.);float r=length(q*vec2(.85,1.15));vec3 k=vec3(.043,.038,.035);k+=vec3(.95,.34,.06)*exp(-r*r*5.5)*.52*p;k+=vec3(.55,.12,.03)*exp(-r*1.7)*.42*p;k+=vec3(1.,.62,.30)*exp(-r*r*34.)*.30*p;o=vec4(k,1.);}`;

export default class Finale {
	constructor(el, data) {
		this.el = el; this.loose = true; this.len = 1; this.tail = 0; this.map = data.words;
		this.ember = program(FULL, EMBER); this.cloth = program(RIB_V, RIB_F);
		this.wide = ribbon([[13, 4.5, -8], [7.5, 3, -4], [3.6, 2.7, -2.6], [0.9, 1.6, -1.5], [1.4, 0.0, 0.9], [4.0, -0.7, 1.9], [6.1, 0.4, 0.2], [4.6, 2.0, -2.2], [1.6, 0.6, -3.4], [1.8, -1.6, -2.2], [5, -2.6, -0.6], [10, -3, 1]], (t) => 0.4 + Math.sin(t * 12) * 0.7 + t * 1.4, 0.92, 320);
	}
	step() {}
	/* Below the headline, and carried up with it as the footer scrolls on. */
	cam(s) { const tall = s.asp < 0.85, dist = tall ? 13 : 9.2, down = 2 * Math.tan(0.36) * dist * ((tall ? 0.2 : 0.16) - Math.max(0, s.at)); return { P: persp(0.72, s.asp, 0.1), V: view([s.mx * 0.4 + (tall ? 2.6 : 0), -s.my * 0.25 + (tall ? -1.2 : 0) + down, dist], [s.my * 0.02, -s.mx * 0.03, 0]) }; }
	page(s) {
		const { asp, time, p, at } = s;
		pass(this.ember, { asp, p: 0.55 + 0.45 * p, tall: asp < 0.85 ? 1 : 0, time, up: Math.max(0, at) });
		draw(this.cloth, this.wide.mesh, { ...this.cam(s), time, sway: 0.08, map: this.map, ratio: this.map.ratio * 0.9, at: -time * 0.014 - at * 0.10, from: -1, to: this.wide.long * out(p * 1.1), al: 1 }, { depth: true, blend: true });
	}
	glass(s, into, page) {
		const { mx, my, time, p, at } = s, size = 4.3, tall = s.asp < 0.85, e = out(p), turn = mix(1.9, -0.28, e) + Math.sin(time * 0.35) * 0.16 + mx * 0.25 - at * 0.35;
		glass(into, s.w, s.h, [0, 1].map((k) => { const d = k ? 1 : -1; return { i: k, s: size, p: [(tall ? 2.6 : 2.35) + HOME[k][0] * size * Math.cos(turn) + d * (1 - e) * 1.6, (tall ? 0.7 : 0.95) + HOME[k][1] * size + Math.sin(time * 0.5 + k) * 0.05, 1.2 - d * Math.sin(turn) * size * 0.2], r: [0.08 - my * 0.1, turn, 0] }; }), this.cam(s), { page, time, light: time * 0.05 + p + mx * 0.4, fast: s.fast });
	}
}
