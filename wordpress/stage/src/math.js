export const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
export const mix = (a, b, t) => a + (b - a) * t;
export const span = (v, a, b) => clamp((v - a) / (b - a));
export const smooth = (t) => { t = clamp(t); return t * t * t * (t * (t * 6 - 15) + 10); };
export const inOut = (t) => { t = clamp(t); return t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2; };
export const out = (t) => 1 - (1 - clamp(t)) ** 4;
/* Rest on each step, then travel: turns even scrolling into poses with moves between them. */
export const steps = (v, n, hold = 0.45) => {
	const x = clamp(v) * (n - 1), i = Math.min(n - 1, Math.floor(x)), f = x - i, h = hold / 2;
	return i + (n > 1 ? inOut(span(f, h, 1 - h)) : 0);
};

/* Column-major 4×4 matrices. */
export const persp = (fov, asp, n = 0.02, f = 80) => { const t = 1 / Math.tan(fov / 2); return [t / asp, 0, 0, 0, 0, t, 0, 0, 0, 0, (f + n) / (n - f), -1, 0, 0, 2 * f * n / (n - f), 0]; };
export const mul = (a, b) => { const o = new Array(16); for (let c = 0; c < 4; c++) for (let r = 0; r < 4; r++) o[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3]; return o; };
export const trs = (p, r = [0, 0, 0], s = 1) => {
	const [sx, sy, sz] = Array.isArray(s) ? s : [s, s, s];
	const cx = Math.cos(r[0]), nx = Math.sin(r[0]), cy = Math.cos(r[1]), ny = Math.sin(r[1]), cz = Math.cos(r[2]), nz = Math.sin(r[2]);
	return [(cy * cz + ny * nx * nz) * sx, cx * nz * sx, (-ny * cz + cy * nx * nz) * sx, 0, (-cy * nz + ny * nx * cz) * sy, cx * cz * sy, (ny * nz + cy * nx * cz) * sy, 0, ny * cx * sz, -nx * sz, cy * cx * sz, 0, p[0], p[1], p[2], 1];
};
/* What a camera standing at p, turned by r, sees. */
export const view = (p, r = [0, 0, 0]) => {
	const m = trs([0, 0, 0], r), o = [m[0], m[4], m[8], 0, m[1], m[5], m[9], 0, m[2], m[6], m[10], 0, 0, 0, 0, 1];
	for (let i = 0; i < 3; i++) o[12 + i] = -(o[i] * p[0] + o[4 + i] * p[1] + o[8 + i] * p[2]);
	return o;
};
export const apply = (m, [x, y, z]) => [m[0] * x + m[4] * y + m[8] * z + m[12], m[1] * x + m[5] * y + m[9] * z + m[13], m[2] * x + m[6] * y + m[10] * z + m[14]];
export const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
export const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
export const unit = (a) => { const l = Math.hypot(...a) || 1; return [a[0] / l, a[1] / l, a[2] / l]; };
/* A smooth line through points, and the turning frame along it. */
export const curve = (pts, n) => {
	const at = (t) => {
		const x = t * (pts.length - 1), i = Math.min(pts.length - 2, Math.floor(x)), f = x - i, g = (k) => pts[clamp(k, 0, pts.length - 1)];
		const [a, b, c, e] = [g(i - 1), g(i), g(i + 1), g(i + 2)];
		return b.map((_, k) => 0.5 * (2 * b[k] + (c[k] - a[k]) * f + (2 * a[k] - 5 * b[k] + 4 * c[k] - e[k]) * f * f + (3 * b[k] - a[k] - 3 * c[k] + e[k]) * f * f * f));
	};
	return Array.from({ length: n + 1 }, (_, i) => at(i / n));
};
