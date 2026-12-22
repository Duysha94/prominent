/* Words from the page, set in the page's own faces, as pictures for the stage. */
import { gl, texture, fill } from './gl.js';

const INK = '#f1ece2', ORANGE = '#f37021';
export const fonts = () => Promise.all(['condensed 820 40px Archivo', 'italic 400 40px "Instrument Serif"', '500 20px "JetBrains Mono"'].map((f) => document.fonts.load(f))).catch(() => {});

/* parts: [text, 'solid' | 'line' | 'em' | 'slash' | 'gap'] */
export const strip = (parts, { px = 320, ink = INK, em = ORANGE, max = 4096 } = {}) => {
	const c = document.createElement('canvas'), x = c.getContext('2d');
	const set = (kind, k) => {
		const caps = kind === 'solid' || kind === 'line';
		x.font = caps ? `condensed 820 ${px * k}px Archivo` : `italic 400 ${px * k * (kind === 'em' ? 1.12 : 0.6)}px "Instrument Serif"`;
		if ('letterSpacing' in x) x.letterSpacing = caps ? `${-0.015 * px * k}px` : '0px';
		return caps ? 0.93 : 1; // Archivo at 70 %, a touch narrower than "condensed"
	};
	const gap = 0.16 * px, wide = (k) => parts.reduce((s, [t, kind]) => s + (kind === 'gap' ? gap * k : x.measureText('').width + (set(kind, k) * x.measureText(kind === 'solid' || kind === 'line' ? t.toUpperCase() : t).width)), 0);
	const full = wide(1), k = Math.min(1, max / full);
	c.width = Math.ceil(full * k);
	c.height = Math.ceil(px * 1.2 * k);
	let at = 0;
	const base = px * 0.88 * k;
	for (const [t, kind] of parts) {
		if (kind === 'gap') { at += gap * k; continue; }
		const s = set(kind, k), word = kind === 'solid' || kind === 'line' ? t.toUpperCase() : t;
		x.save();
		x.translate(at, base);
		x.scale(s, 1);
		if (kind === 'line') { x.strokeStyle = ink; x.lineWidth = Math.max(2, px * k * 0.0125); x.lineJoin = 'round'; x.strokeText(word, 0, 0); } else { x.fillStyle = kind === 'solid' ? ink : em; x.fillText(word, 0, 0); }
		x.restore();
		at += s * x.measureText(word).width;
	}
	const t = fill(texture(), c, { wrap: gl.REPEAT, alpha: true });
	t.ratio = c.width / c.height;
	return t;
};
/* A headline's own words and accents, read from the block. */
export const parts = (el, kind) => [...el.childNodes].flatMap((n) => (n.nodeType === 3 ? (n.textContent.trim() || n.textContent ? [[n.textContent.replace(/\s+/g, ' '), kind]] : []) : n.nodeName === 'BR' ? [] : [[n.textContent, 'em']]));
