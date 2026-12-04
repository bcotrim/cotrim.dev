(function () {
	'use strict';

	const RAMP = ' .,:-~;=+*o%#@';
	const CELL = { w: 30, h: 50 };
	const BOOT_MS = 1400;
	const TONES = {
		'.': 0.22, ',': 0.22, ':': 0.28,
		';': 0.42, '-': 0.38, '~': 0.42, '=': 0.48,
		'+': 0.6, '*': 0.66, 'o': 0.7,
		'#': 0.88, '%': 0.92, '@': 1,
	};

	const VERT = `
		attribute vec2 position;
		attribute vec2 uv;
		varying vec2 vUv;
		void main() {
			vUv = uv;
			gl_Position = vec4(position, 0.0, 1.0);
		}
	`;

	const FRAG = `
		#ifdef GL_FRAGMENT_PRECISION_HIGH
		precision highp float;
		#else
		precision mediump float;
		#endif
		uniform sampler2D tLuma;
		uniform sampler2D tAtlas;
		uniform vec2 uGrid;
		uniform float uGlyphs;
		uniform float uTime;
		uniform vec2 uPointer;
		uniform float uPointerAmt;
		uniform float uRadius;
		uniform float uBoot;
		uniform float uAspect;
		uniform vec3 uColor;
		uniform vec3 uHot;
		varying vec2 vUv;

		float hash(vec2 p) {
			return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453);
		}

		void main() {
			vec2 uv = vec2(vUv.x, 1.0 - vUv.y);
			vec2 cell = floor(uv * uGrid);
			vec2 local = fract(uv * uGrid);
			vec2 center = (cell + 0.5) / uGrid;

			float lum = pow(texture2D(tLuma, center).r, 0.85);
			float present = step(0.02, lum);

			vec2 delta = (center - uPointer) * vec2(uAspect, 1.0);
			float dist = length(delta);
			float field = smoothstep(uRadius, 0.0, dist) * uPointerAmt;
			float wave = fract(uTime * 0.55);
			float ring = smoothstep(0.035, 0.0, abs(dist - wave * uRadius * 1.6)) * (1.0 - wave) * uPointerAmt;

			float flicker = step(0.988, hash(cell + floor(uTime * 7.0))) * 0.3 * present;
			float l = clamp(lum + flicker + ring * 0.4 * present, 0.0, 1.0);

			float row = cell.y / uGrid.y;
			float edge = uBoot * 1.2 - 0.2 * hash(vec2(cell.x, 7.0));
			float booted = step(row, edge);
			float scan = smoothstep(0.03, 0.0, abs(row - edge)) * step(uBoot, 0.999);

			float idx = floor(l * (uGlyphs - 1.0) + 0.5);
			float glyph = texture2D(tAtlas, vec2((idx + local.x) / uGlyphs, local.y)).r;
			float photo = texture2D(tLuma, uv).r;

			float ink = mix(glyph * (0.55 + 0.45 * l), photo * 0.95, field * 0.9);
			vec3 col = mix(uColor, uHot, clamp(smoothstep(0.55, 1.0, l) + field * 0.5, 0.0, 1.0));
			float a = clamp(ink * booted + scan * (0.25 + 0.5 * present), 0.0, 1.0);
			gl_FragColor = vec4(col * a, a);
		}
	`;

	function fromAsciiText(text, cellAspect, scale) {
		cellAspect = cellAspect || 5 / 3;
		scale = scale || 4;
		const lines = text.replace(/\s+$/, '').split('\n');
		const cols = Math.max.apply(null, lines.map((l) => l.length));
		const rows = lines.length;
		const width = cols * scale;
		const height = Math.round(rows * scale * cellAspect);
		const coarse = new Float32Array(cols * rows);
		lines.forEach((line, y) => {
			for (let x = 0; x < cols; x++) coarse[y * cols + x] = TONES[line[x]] || 0;
		});

		const data = new Uint8Array(width * height);
		for (let y = 0; y < height; y++) {
			const gy = Math.min(rows - 1, (y / height) * rows);
			const y0 = Math.floor(gy);
			const y1 = Math.min(rows - 1, y0 + 1);
			const fy = gy - y0;
			for (let x = 0; x < width; x++) {
				const gx = Math.min(cols - 1, (x / width) * cols);
				const x0 = Math.floor(gx);
				const x1 = Math.min(cols - 1, x0 + 1);
				const fx = gx - x0;
				const top = coarse[y0 * cols + x0] * (1 - fx) + coarse[y0 * cols + x1] * fx;
				const bottom = coarse[y1 * cols + x0] * (1 - fx) + coarse[y1 * cols + x1] * fx;
				data[y * width + x] = Math.round((top * (1 - fy) + bottom * fy) * 255);
			}
		}
		return { width, height, data };
	}

	async function fromText(text, fontFamily, opts) {
		const o = opts || {};
		const width = Math.max(1, Math.round(o.width || 360));
		const height = Math.max(1, Math.round(o.height || 150));
		const size = o.size || height * 0.95;
		const font = `${o.weight || 700} ${Math.round(size)}px ${fontFamily}`;
		try { await document.fonts.load(font, text); } catch (_) {}
		const canvas = document.createElement('canvas');
		canvas.width = width;
		canvas.height = height;
		const ctx = canvas.getContext('2d', { willReadFrequently: true });
		ctx.fillStyle = '#000';
		ctx.fillRect(0, 0, width, height);
		ctx.font = font;
		if ('letterSpacing' in ctx) ctx.letterSpacing = `${o.letterSpacing !== undefined ? o.letterSpacing : -Math.round(height * 0.05)}px`;
		ctx.fillStyle = '#fff';
		ctx.textAlign = o.align || 'center';
		ctx.textBaseline = 'middle';
		ctx.fillText(text, ctx.textAlign === 'left' ? 0 : width / 2, height * (o.middle || 0.54));
		const pixels = ctx.getImageData(0, 0, width, height).data;
		const data = new Uint8Array(width * height);
		for (let i = 0; i < data.length; i++) data[i] = Math.min(255, pixels[i * 4] * (o.gain || 1));
		return { width, height, data };
	}

	function toRgb(value, fallback) {
		const c = document.createElement('canvas');
		c.width = c.height = 1;
		const ctx = c.getContext('2d', { willReadFrequently: true });
		ctx.fillStyle = fallback;
		if (value && value.trim()) ctx.fillStyle = value.trim();
		ctx.fillRect(0, 0, 1, 1);
		const d = ctx.getImageData(0, 0, 1, 1).data;
		return [d[0] / 255, d[1] / 255, d[2] / 255];
	}

	async function buildAtlas(fontFamily) {
		const font = `500 ${Math.round(CELL.h * 0.78)}px ${fontFamily}`;
		try { await document.fonts.load(font, RAMP); } catch (_) {}
		const canvas = document.createElement('canvas');
		canvas.width = CELL.w * RAMP.length;
		canvas.height = CELL.h;
		const ctx = canvas.getContext('2d');
		ctx.fillStyle = '#000';
		ctx.fillRect(0, 0, canvas.width, canvas.height);
		ctx.fillStyle = '#fff';
		ctx.font = font;
		ctx.textAlign = 'center';
		ctx.textBaseline = 'middle';
		Array.from(RAMP).forEach((ch, i) => ctx.fillText(ch, (i + 0.5) * CELL.w, CELL.h * 0.54));
		return canvas;
	}

	function createProgram(gl) {
		const shader = (type, src) => {
			const s = gl.createShader(type);
			gl.shaderSource(s, src);
			gl.compileShader(s);
			return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
		};
		const vs = shader(gl.VERTEX_SHADER, VERT);
		const fs = shader(gl.FRAGMENT_SHADER, FRAG);
		if (!vs || !fs) return null;
		const program = gl.createProgram();
		gl.attachShader(program, vs);
		gl.attachShader(program, fs);
		gl.linkProgram(program);
		return gl.getProgramParameter(program, gl.LINK_STATUS) ? program : null;
	}

	function createTexture(gl, unit, upload) {
		const tex = gl.createTexture();
		gl.activeTexture(gl.TEXTURE0 + unit);
		gl.bindTexture(gl.TEXTURE_2D, tex);
		gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
		gl.pixelStorei(gl.UNPACK_ALIGNMENT, 1);
		upload();
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
		return tex;
	}

	async function mount(container, source, opts) {
		const o = opts || {};
		const cellAspect = o.cellAspect || 5 / 3;
		const radius = o.radius || 0.2;
		const columnsFor = typeof o.columns === 'function' ? o.columns : () => o.columns || 80;
		if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return null;

		const canvas = document.createElement('canvas');
		canvas.className = 'phos-ascii-canvas';
		canvas.setAttribute('aria-hidden', 'true');

		let gl = null;
		try {
			gl = canvas.getContext('webgl', { alpha: true, premultipliedAlpha: true, depth: false, antialias: false });
		} catch (_) {}
		if (!gl) return null;
		const program = createProgram(gl);
		if (!program) return null;

		const styles = getComputedStyle(container);
		const atlas = await buildAtlas(styles.fontFamily);

		gl.useProgram(program);
		gl.clearColor(0, 0, 0, 0);

		const buffer = gl.createBuffer();
		gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 0, 0, 3, -1, 2, 0, -1, 3, 0, 2]), gl.STATIC_DRAW);
		const aPos = gl.getAttribLocation(program, 'position');
		const aUv = gl.getAttribLocation(program, 'uv');
		gl.enableVertexAttribArray(aPos);
		gl.vertexAttribPointer(aPos, 2, gl.FLOAT, false, 16, 0);
		gl.enableVertexAttribArray(aUv);
		gl.vertexAttribPointer(aUv, 2, gl.FLOAT, false, 16, 8);

		createTexture(gl, 0, () => gl.texImage2D(gl.TEXTURE_2D, 0, gl.LUMINANCE, source.width, source.height, 0, gl.LUMINANCE, gl.UNSIGNED_BYTE, source.data));
		createTexture(gl, 1, () => gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, atlas));

		const loc = (name) => gl.getUniformLocation(program, name);
		const u = {
			grid: loc('uGrid'),
			time: loc('uTime'),
			pointer: loc('uPointer'),
			pointerAmt: loc('uPointerAmt'),
			boot: loc('uBoot'),
			aspect: loc('uAspect'),
		};
		gl.uniform1i(loc('tLuma'), 0);
		gl.uniform1i(loc('tAtlas'), 1);
		gl.uniform1f(loc('uGlyphs'), RAMP.length);
		gl.uniform1f(loc('uRadius'), radius);
		function setColors() {
			const cs = getComputedStyle(container);
			gl.uniform3fv(loc('uColor'), toRgb(cs.getPropertyValue('--ink'), cs.color));
			gl.uniform3fv(loc('uHot'), toRgb(cs.getPropertyValue('--hi'), cs.color));
			dirty = true;
			wake();
		}
		gl.uniform2f(u.pointer, -10, -10);

		container.append(canvas);

		let dirty = true;
		let visible = true;
		let pointerTarget = 0;
		let pointerAmt = 0;
		let lastPointer = 0;
		let raf = 0;
		let lastFrame = 0;
		const start = performance.now();

		function resize() {
			const rect = container.getBoundingClientRect();
			if (!rect.width || !rect.height) return;
			const dpr = Math.min(window.devicePixelRatio || 1, 2);
			canvas.width = Math.round(rect.width * dpr);
			canvas.height = Math.round(rect.height * dpr);
			gl.viewport(0, 0, canvas.width, canvas.height);
			const cols = columnsFor(rect.width);
			const rows = Math.max(1, Math.round(rect.height / (rect.width / cols) / cellAspect));
			gl.uniform2f(u.grid, cols, rows);
			gl.uniform1f(u.aspect, rect.width / rect.height);
			dirty = true;
			wake();
		}

		function frame(now) {
			raf = 0;
			if (!visible || document.hidden) return;
			const boot = Math.min(1, (now - start) / BOOT_MS);
			if (now - lastPointer > 2200) pointerTarget = 0;
			const next = pointerAmt + (pointerTarget - pointerAmt) * 0.08;
			const active = boot < 1 || Math.abs(next - pointerAmt) > 0.001 || next > 0.01;
			const interval = active ? 0 : 1000 / 12;

			if (dirty || now - lastFrame >= interval) {
				pointerAmt = next;
				gl.uniform1f(u.time, (now - start) / 1000);
				gl.uniform1f(u.boot, 1 - Math.pow(1 - boot, 3));
				gl.uniform1f(u.pointerAmt, pointerAmt);
				gl.clear(gl.COLOR_BUFFER_BIT);
				gl.drawArrays(gl.TRIANGLES, 0, 3);
				lastFrame = now;
				dirty = false;
			}
			raf = requestAnimationFrame(frame);
		}

		function wake() {
			if (!raf && visible && !document.hidden) raf = requestAnimationFrame(frame);
		}

		function onPointer(event) {
			const rect = canvas.getBoundingClientRect();
			if (!rect.width || !rect.height) return;
			const x = (event.clientX - rect.left) / rect.width;
			const y = (event.clientY - rect.top) / rect.height;
			gl.uniform2f(u.pointer, x, y);
			pointerTarget = x > -0.15 && x < 1.15 && y > -0.15 && y < 1.15 ? 1 : 0;
			lastPointer = performance.now();
			wake();
		}

		function onLeave() {
			pointerTarget = 0;
			wake();
		}

		const ro = new ResizeObserver(resize);
		ro.observe(container);
		const io = new IntersectionObserver((entries) => {
			visible = entries.some((e) => e.isIntersecting);
			wake();
		});
		io.observe(container);

		window.addEventListener('pointermove', onPointer, { passive: true });
		window.addEventListener('pointerdown', onPointer, { passive: true });
		document.documentElement.addEventListener('pointerleave', onLeave);
		document.addEventListener('visibilitychange', wake);

		document.addEventListener('phos-change', setColors);
		setColors();
		resize();
		container.classList.add('is-live');
		wake();

		return function destroy() {
			cancelAnimationFrame(raf);
			ro.disconnect();
			io.disconnect();
			window.removeEventListener('pointermove', onPointer);
			window.removeEventListener('pointerdown', onPointer);
			document.documentElement.removeEventListener('pointerleave', onLeave);
			document.removeEventListener('visibilitychange', wake);
			document.removeEventListener('phos-change', setColors);
			canvas.remove();
			container.classList.remove('is-live');
			const lose = gl.getExtension('WEBGL_lose_context');
			if (lose) lose.loseContext();
		};
	}

	window.cotrimAscii = { mount, fromAsciiText, fromText };
})();
