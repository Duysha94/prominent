/* A thin layer over WebGL 2: programs, meshes, textures and render targets. */
export let gl = null;
let quad = null;
let blank = null;

export const begin = (canvas, any) => {
	const o = { alpha: false, antialias: false, depth: false, powerPreference: 'high-performance', failIfMajorPerformanceCaveat: !any };
	gl = canvas.getContext('webgl2', o);
	if (!gl || gl.isContextLost()) return false;
	if (!gl.getExtension('EXT_color_buffer_float') && !gl.getExtension('EXT_color_buffer_half_float')) return false;
	if (!any) {
		const info = gl.getExtension('WEBGL_debug_renderer_info');
		if (/swiftshader|llvmpipe|softpipe|software|basic render/i.test(String(gl.getParameter(info ? info.UNMASKED_RENDERER_WEBGL : gl.RENDERER)))) return false;
	}
	aniso = gl.getExtension('EXT_texture_filter_anisotropic');
	side = gl.getExtension('KHR_parallel_shader_compile');
	gl.depthFunc(gl.LEQUAL);
	quad = mesh({ 0: [[-1, -1, 1, -1, -1, 1, 1, 1], 2] }, null, gl.TRIANGLE_STRIP);
	blank = texture();
	return true;
};
let aniso = null, side = null;
const made = [];

const HEAD = '#version 300 es\nprecision highp float;precision highp int;\n';
export const program = (vs, fs) => {
	const id = gl.createProgram();
	for (const [type, src] of [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]]) {
		const s = gl.createShader(type);
		gl.shaderSource(s, HEAD + src);
		gl.compileShader(s);
		gl.attachShader(id, s);
	}
	gl.linkProgram(id);
	const p = { id, u: {} };
	made.push(p);
	return p;
};
/* The browser builds the programs in the background; the page is only changed once they all work. */
export const compiled = async () => {
	const rest = () => new Promise((r) => { setTimeout(r, 24); });
	for (let i = 0; side && i < 400 && made.some((p) => !gl.getProgramParameter(p.id, side.COMPLETION_STATUS_KHR)); i++) await rest();
	for (const p of made.splice(0)) { look(p); if (!side) await rest(); }
};
const look = ({ id, u }) => {
	if (!gl.getProgramParameter(id, gl.LINK_STATUS)) throw new Error('stage: ' + gl.getProgramInfoLog(id) + gl.getAttachedShaders(id).map((s) => gl.getShaderInfoLog(s) || '').join(' '));
	for (let i = 0, n = gl.getProgramParameter(id, gl.ACTIVE_UNIFORMS); i < n; i++) {
		const a = gl.getActiveUniform(id, i), name = a.name.replace('[0]', '');
		u[name] = { at: gl.getUniformLocation(id, name), type: a.type };
	}
};
/* The full-frame pass: `u` runs 0..1 across the picture. */
export const FULL = 'layout(location=0) in vec2 a;out vec2 u;void main(){u=a*.5+.5;gl_Position=vec4(a,0.,1.);}';

export const mesh = (attrs, index, mode) => {
	const vao = gl.createVertexArray();
	gl.bindVertexArray(vao);
	let count = 0;
	for (const at in attrs) {
		const [data, size, type = gl.FLOAT, stride = 0] = attrs[at];
		gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
		gl.bufferData(gl.ARRAY_BUFFER, Array.isArray(data) ? new Float32Array(data) : data, gl.STATIC_DRAW);
		gl.enableVertexAttribArray(+at);
		gl.vertexAttribPointer(+at, size, type, false, stride, 0);
		if (+at === 0 && !index) count = data.length / size;
	}
	if (index) {
		const data = Array.isArray(index) ? new Uint16Array(index) : index;
		gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
		gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, data, gl.STATIC_DRAW);
		count = data.length;
	}
	gl.bindVertexArray(null);
	return { vao, count, index: !!index, mode: mode ?? gl.TRIANGLES };
};
/* A flat sheet of cells: position 0..1 in both directions. */
export const sheet = (nx, ny) => {
	const p = [], ix = [];
	for (let y = 0; y <= ny; y++) for (let x = 0; x <= nx; x++) p.push(x / nx, y / ny);
	for (let y = 0; y < ny; y++) for (let x = 0; x < nx; x++) { const k = y * (nx + 1) + x; ix.push(k, k + 1, k + nx + 1, k + 1, k + nx + 2, k + nx + 1); }
	return mesh({ 0: [p, 2] }, ix);
};

export const texture = () => {
	const t = { tex: gl.createTexture(), w: 1, h: 1, ready: false };
	gl.bindTexture(gl.TEXTURE_2D, t.tex);
	gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array([13, 12, 11, 255]));
	return t;
};
export const fill = (t, src, { wrap = gl.CLAMP_TO_EDGE, mips = true, flip = true, alpha = false } = {}) => {
	gl.bindTexture(gl.TEXTURE_2D, t.tex);
	gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, flip);
	gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, alpha);
	gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, src);
	gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
	gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, wrap);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, wrap === gl.REPEAT ? gl.CLAMP_TO_EDGE : wrap);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, mips ? gl.LINEAR_MIPMAP_LINEAR : gl.LINEAR);
	if (mips) {
		gl.generateMipmap(gl.TEXTURE_2D);
		if (aniso) gl.texParameterf(gl.TEXTURE_2D, aniso.TEXTURE_MAX_ANISOTROPY_EXT, 8);
	}
	t.w = src.videoWidth || src.naturalWidth || src.width;
	t.h = src.videoHeight || src.naturalHeight || src.height;
	t.ready = true;
	return t;
};

/* A picture to draw into, then read from. `soft` keeps a chain of blurred copies. */
export const target = ({ soft = false, half = false, msaa = false, depth = true } = {}) => {
	const t = { tex: gl.createTexture(), fb: gl.createFramebuffer(), ms: null, w: 0, h: 0, ready: true };
	const inner = half ? gl.RGBA16F : gl.RGBA8;
	let color = null, z = null, samples = -1;
	t.size = (w, h, aa = 0) => {
		w = Math.max(2, Math.round(w)); h = Math.max(2, Math.round(h));
		const n = msaa ? Math.min(aa, gl.getParameter(gl.MAX_SAMPLES)) : 0;
		if (w === t.w && h === t.h && n === samples) return;
		t.w = w; t.h = h; samples = n;
		gl.bindTexture(gl.TEXTURE_2D, t.tex);
		gl.texImage2D(gl.TEXTURE_2D, 0, inner, w, h, 0, gl.RGBA, half ? gl.HALF_FLOAT : gl.UNSIGNED_BYTE, null);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, half ? gl.NEAREST : soft ? gl.LINEAR_MIPMAP_LINEAR : gl.LINEAR);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, half ? gl.NEAREST : gl.LINEAR);
		const wrap = half ? gl.CLAMP_TO_EDGE : gl.MIRRORED_REPEAT;
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, wrap);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, wrap);
		gl.bindFramebuffer(gl.FRAMEBUFFER, t.fb);
		gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, t.tex, 0);
		if (z) gl.deleteRenderbuffer(z);
		if (color) gl.deleteRenderbuffer(color);
		if (t.ms) gl.deleteFramebuffer(t.ms);
		z = color = t.ms = null;
		if (n) {
			t.ms = gl.createFramebuffer();
			gl.bindFramebuffer(gl.FRAMEBUFFER, t.ms);
			color = gl.createRenderbuffer();
			gl.bindRenderbuffer(gl.RENDERBUFFER, color);
			gl.renderbufferStorageMultisample(gl.RENDERBUFFER, n, inner, w, h);
			gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.RENDERBUFFER, color);
		}
		if (depth) {
			z = gl.createRenderbuffer();
			gl.bindRenderbuffer(gl.RENDERBUFFER, z);
			if (n) gl.renderbufferStorageMultisample(gl.RENDERBUFFER, n, gl.DEPTH_COMPONENT24, w, h);
			else gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT24, w, h);
			gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, z);
		}
	};
	t.open = (r = 0.051, g = 0.047, b = 0.043, a = 1) => {
		gl.bindFramebuffer(gl.FRAMEBUFFER, t.ms || t.fb);
		gl.viewport(0, 0, t.w, t.h);
		gl.depthMask(true);
		gl.clearColor(r, g, b, a);
		gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
	};
	t.close = () => {
		if (t.ms) {
			gl.bindFramebuffer(gl.READ_FRAMEBUFFER, t.ms);
			gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, t.fb);
			gl.blitFramebuffer(0, 0, t.w, t.h, 0, 0, t.w, t.h, gl.COLOR_BUFFER_BIT, gl.NEAREST);
		}
		if (soft) { gl.bindTexture(gl.TEXTURE_2D, t.tex); gl.generateMipmap(gl.TEXTURE_2D); }
	};
	return t;
};
export const screen = (w, h) => { gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.viewport(0, 0, w, h); };

/* Draw one mesh. Colours are premultiplied; depth, blending and culling are asked for by name. */
export const draw = (p, m, u, { blend = false, depth = false, write = depth, cull = 0 } = {}) => {
	gl.useProgram(p.id);
	let unit = 0;
	for (const k in p.u) {
		const { at, type } = p.u[k], v = u[k];
		if (type === gl.SAMPLER_2D) {
			gl.activeTexture(gl.TEXTURE0 + unit);
			gl.bindTexture(gl.TEXTURE_2D, (v && v.tex) || blank.tex);
			gl.uniform1i(at, unit++);
		} else if (v === undefined) continue;
		else if (type === gl.FLOAT) gl.uniform1f(at, v);
		else if (type === gl.INT || type === gl.BOOL) gl.uniform1i(at, v);
		else if (type === gl.FLOAT_VEC2) gl.uniform2fv(at, v);
		else if (type === gl.FLOAT_VEC3) gl.uniform3fv(at, v);
		else if (type === gl.FLOAT_VEC4) gl.uniform4fv(at, v);
		else if (type === gl.FLOAT_MAT4) gl.uniformMatrix4fv(at, false, v);
	}
	blend ? gl.enable(gl.BLEND) : gl.disable(gl.BLEND);
	gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
	depth ? gl.enable(gl.DEPTH_TEST) : gl.disable(gl.DEPTH_TEST);
	gl.depthMask(write);
	if (cull) { gl.enable(gl.CULL_FACE); gl.cullFace(cull > 0 ? gl.BACK : gl.FRONT); } else gl.disable(gl.CULL_FACE);
	gl.bindVertexArray(m.vao);
	if (m.index) gl.drawElements(m.mode, m.count, gl.UNSIGNED_SHORT, 0);
	else gl.drawArrays(m.mode, 0, m.count);
	gl.depthMask(true);
	gl.activeTexture(gl.TEXTURE0);
};
export const pass = (p, u, o) => draw(p, quad, u, o);
