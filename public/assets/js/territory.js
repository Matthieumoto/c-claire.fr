// « Le territoire de Claire » — relief réel (IGN RGE ALTI) en WebGL écrit à la main.
// Courbes de niveau calculées dans le shader, Seine et Aube en ruban, étiquettes HTML projetées.
// Chargé uniquement sur ordinateur, si le mouvement est autorisé (voir app.js). ~9 Ko.

const EXAG = 9;          // exagération verticale (la vallée est peu marquée)
const FOV = 25 * Math.PI / 180;
const INK = [21 / 255, 24 / 255, 42 / 255];
const CHALK = [242 / 255, 238 / 255, 230 / 255];
const RIVER = [224 / 255, 144 / 255, 111 / 255];

// ---------------------------------------------------------------- maths
const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
const norm = (a) => { const l = Math.hypot(...a) || 1; return [a[0] / l, a[1] / l, a[2] / l]; };
const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
function perspective(fov, aspect, near, far) {
  const f = 1 / Math.tan(fov / 2), nf = 1 / (near - far);
  return [f / aspect, 0, 0, 0, 0, f, 0, 0, 0, 0, (far + near) * nf, -1, 0, 0, 2 * far * near * nf, 0];
}
function lookAt(eye, target, up) {
  const z = norm(sub(eye, target)), x = norm(cross(up, z)), y = cross(z, x);
  return [x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0, -dot(x, eye), -dot(y, eye), -dot(z, eye), 1];
}
function mul(a, b) {
  const o = new Array(16);
  for (let c = 0; c < 4; c++) for (let r = 0; r < 4; r++) {
    o[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3];
  }
  return o;
}
const ease = (t) => 1 - Math.pow(1 - t, 3);

// ---------------------------------------------------------------- shaders
function sources(gl2) {
  const v = gl2 ? '#version 300 es\n#define IN in\n#define OUT out\n' : '#define IN attribute\n#define OUT varying\n';
  const f = gl2 ? '#version 300 es\nprecision highp float;\n#define IN in\nout vec4 fragColor;\n' : '#extension GL_OES_standard_derivatives : enable\nprecision highp float;\n#define IN varying\n#define fragColor gl_FragColor\n';
  return {
    terrainV: v + `
      IN vec3 aPos; IN vec3 aNormal; IN float aH; IN vec2 aUV;
      uniform mat4 uMVP;
      OUT float vH; OUT vec3 vN; OUT vec2 vUV;
      void main() { vH = aH; vN = aNormal; vUV = aUV; gl_Position = uMVP * vec4(aPos, 1.0); }`,
    terrainF: f + `
      IN float vH; IN vec3 vN; IN vec2 vUV;
      uniform vec3 uInk; uniform vec3 uChalk; uniform float uAlpha;
      float line(float v, float w) {
        float d = abs(fract(v - 0.5) - 0.5) / max(fwidth(v), 1e-4);
        return 1.0 - clamp(d - w + 0.5, 0.0, 1.0);
      }
      void main() {
        float minor = line(vH / 10.0, 0.55);
        float major = line(vH / 50.0, 1.0);
        float shade = clamp(dot(normalize(vN), normalize(vec3(-0.55, 0.7, -0.45))), 0.0, 1.0);
        vec3 col = uInk + vec3(0.05) * (shade - 0.62);
        col = mix(col, uChalk, minor * 0.16 + major * 0.36);
        vec2 e = min(vUV, 1.0 - vUV);
        float a = smoothstep(0.0, 0.08, min(e.x, e.y)) * uAlpha;
        fragColor = vec4(col * a, a);
      }`,
    riverV: v + `
      IN vec3 aPos; IN vec2 aUV; uniform mat4 uMVP; OUT vec2 vUV;
      void main() { vUV = aUV; gl_Position = uMVP * vec4(aPos, 1.0); }`,
    riverF: f + `
      IN vec2 vUV; uniform vec3 uColor; uniform float uAlpha;
      void main() {
        vec2 e = min(vUV, 1.0 - vUV);
        float a = smoothstep(0.0, 0.08, min(e.x, e.y)) * uAlpha;
        fragColor = vec4(uColor * a, a);
      }`,
  };
}

function program(gl, vs, fs) {
  const p = gl.createProgram();
  for (const [type, src] of [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]]) {
    const s = gl.createShader(type);
    gl.shaderSource(s, src);
    gl.compileShader(s);
    if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s));
    gl.attachShader(p, s);
  }
  gl.linkProgram(p);
  if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(p));
  return p;
}

function attrib(gl, prog, name, data, size) {
  const loc = gl.getAttribLocation(prog, name);
  if (loc < 0) return null;
  const buf = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, buf);
  gl.bufferData(gl.ARRAY_BUFFER, data, gl.STATIC_DRAW);
  return { loc, buf, size };
}
function bindAttribs(gl, list) {
  list.forEach((a) => { if (!a) return; gl.bindBuffer(gl.ARRAY_BUFFER, a.buf); gl.enableVertexAttribArray(a.loc); gl.vertexAttribPointer(a.loc, a.size, gl.FLOAT, false, 0, 0); });
}
function unbindAttribs(gl, list) { list.forEach((a) => a && gl.disableVertexAttribArray(a.loc)); }

// ---------------------------------------------------------------- montage
export async function mount(figure) {
  const stage = figure.querySelector('.territory__stage');
  const canvas = document.createElement('canvas');
  canvas.setAttribute('aria-hidden', 'true');
  let gl = canvas.getContext('webgl2', { antialias: true, premultipliedAlpha: true, alpha: true });
  const gl2 = !!gl;
  if (!gl) {
    gl = canvas.getContext('webgl', { antialias: true, premultipliedAlpha: true, alpha: true });
    if (!gl || !gl.getExtension('OES_standard_derivatives')) return;
  }

  const [meta, buf] = await Promise.all([
    fetch(figure.dataset.src).then((r) => r.json()),
    fetch(figure.dataset.relief).then((r) => r.arrayBuffer()),
  ]);
  const { nx, ny, zmin, widthKm: W, heightKm: H } = meta;
  const z = new Uint16Array(buf);
  const hAt = (i, j) => z[j * nx + i] / 10;
  const yOf = (h) => (h - zmin) / 1000 * EXAG;

  // Maillage du terrain
  const pos = new Float32Array(nx * ny * 3), nrm = new Float32Array(nx * ny * 3), hs = new Float32Array(nx * ny), uv = new Float32Array(nx * ny * 2);
  for (let j = 0; j < ny; j++) for (let i = 0; i < nx; i++) {
    const k = j * nx + i, u = i / (nx - 1), v = j / (ny - 1), h = hAt(i, j);
    pos.set([(u - 0.5) * W, yOf(h), (v - 0.5) * H], k * 3);
    hs[k] = h;
    uv.set([u, v], k * 2);
    const dx = (yOf(hAt(Math.min(i + 1, nx - 1), j)) - yOf(hAt(Math.max(i - 1, 0), j))) / (2 * W / (nx - 1));
    const dz = (yOf(hAt(i, Math.min(j + 1, ny - 1))) - yOf(hAt(i, Math.max(j - 1, 0)))) / (2 * H / (ny - 1));
    nrm.set(norm([-dx, 1, -dz]), k * 3);
  }
  const idx = new Uint16Array((nx - 1) * (ny - 1) * 6);
  let o = 0;
  for (let j = 0; j < ny - 1; j++) for (let i = 0; i < nx - 1; i++) {
    const a = j * nx + i, b = a + 1, c = a + nx, d = c + 1;
    idx.set([a, c, b, b, c, d], o);
    o += 6;
  }

  // Rubans des rivières
  const rp = [], ruv = [];
  const halfW = 0.09;
  for (const key of ['seine', 'aube']) for (const line of meta.rivers[key]) {
    for (let s = 0; s < line.length - 1; s++) {
      const [u0, v0, h0] = line[s], [u1, v1, h1] = line[s + 1];
      const p0 = [(u0 - 0.5) * W, yOf(h0) + 0.035, (v0 - 0.5) * H], p1 = [(u1 - 0.5) * W, yOf(h1) + 0.035, (v1 - 0.5) * H];
      const d = norm([p1[0] - p0[0], 0, p1[2] - p0[2]]);
      const n = [-d[2] * halfW, 0, d[0] * halfW];
      const A = [p0[0] + n[0], p0[1], p0[2] + n[2]], B = [p0[0] - n[0], p0[1], p0[2] - n[2]];
      const C = [p1[0] + n[0], p1[1], p1[2] + n[2]], D = [p1[0] - n[0], p1[1], p1[2] - n[2]];
      rp.push(...A, ...B, ...C, ...C, ...B, ...D);
      for (const [u, v] of [[u0, v0], [u0, v0], [u1, v1], [u1, v1], [u0, v0], [u1, v1]]) ruv.push(u, v);
    }
  }

  const src = sources(gl2);
  const tp = program(gl, src.terrainV, src.terrainF);
  const rpg = program(gl, src.riverV, src.riverF);
  const tAttr = [attrib(gl, tp, 'aPos', pos, 3), attrib(gl, tp, 'aNormal', nrm, 3), attrib(gl, tp, 'aH', hs, 1), attrib(gl, tp, 'aUV', uv, 2)];
  const ibuf = gl.createBuffer();
  gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ibuf);
  gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, idx, gl.STATIC_DRAW);
  const rAttr = [attrib(gl, rpg, 'aPos', new Float32Array(rp), 3), attrib(gl, rpg, 'aUV', new Float32Array(ruv), 2)];
  const riverCount = rp.length / 3;

  // Étiquettes HTML → positions 3D
  const labels = [...figure.querySelectorAll('.tlabel')].map((el) => {
    const u = Number(el.dataset.u), v = Number(el.dataset.v), h = Number(el.dataset.z);
    return { el, p: [(u - 0.5) * W, yOf(h) + 0.05, (v - 0.5) * H, 1] };
  });

  stage.insertBefore(canvas, stage.querySelector('.territory__labels'));

  // Caméra : départ en vue de dessus (identique au SVG), puis inclinaison.
  const D0 = H / (2 * Math.tan(FOV / 2));
  const from = { pitch: 89.5, yaw: 0, dist: D0, tx: 0, tz: 0 };
  const to = { pitch: 52, yaw: -9, dist: D0 * 0.86, tx: -0.6, tz: -3.5 };
  const cam = { ...from };
  const offs = { yaw: 0, pitch: 0, tyaw: 0, tpitch: 0, scroll: 0 };
  let t0 = null;
  let raf = 0;
  let visible = true;
  let w = 0, h = 0;

  function resize() {
    const dpr = Math.min(devicePixelRatio || 1, 2);
    w = stage.clientWidth;
    h = stage.clientHeight;
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
    gl.viewport(0, 0, canvas.width, canvas.height);
    request();
  }

  function frame(now) {
    raf = 0;
    if (!visible) return;
    t0 ??= now;
    const k = ease(Math.min(1, (now - t0 - 250) / 2200 > 0 ? (now - t0 - 250) / 2200 : 0));
    for (const key in from) cam[key] = from[key] + (to[key] - from[key]) * k;
    offs.yaw += (offs.tyaw - offs.yaw) * 0.06;
    offs.pitch += (offs.tpitch - offs.pitch) * 0.06;
    const pitch = (cam.pitch + offs.pitch * k) * Math.PI / 180;
    const yaw = (cam.yaw + (offs.yaw + offs.scroll) * k) * Math.PI / 180;
    const target = [cam.tx, 0.4, cam.tz];
    const eye = [target[0] + cam.dist * Math.cos(pitch) * Math.sin(yaw), target[1] + cam.dist * Math.sin(pitch), target[2] + cam.dist * Math.cos(pitch) * Math.cos(yaw)];
    const mvp = mul(perspective(FOV, w / h, 1, 400), lookAt(eye, target, [0, 1, 0]));

    gl.clearColor(0, 0, 0, 0);
    gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
    gl.enable(gl.DEPTH_TEST);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);

    gl.useProgram(tp);
    gl.uniformMatrix4fv(gl.getUniformLocation(tp, 'uMVP'), false, mvp);
    gl.uniform3fv(gl.getUniformLocation(tp, 'uInk'), INK);
    gl.uniform3fv(gl.getUniformLocation(tp, 'uChalk'), CHALK);
    gl.uniform1f(gl.getUniformLocation(tp, 'uAlpha'), 1);
    bindAttribs(gl, tAttr);
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ibuf);
    gl.drawElements(gl.TRIANGLES, idx.length, gl.UNSIGNED_SHORT, 0);
    unbindAttribs(gl, tAttr);

    gl.useProgram(rpg);
    gl.uniformMatrix4fv(gl.getUniformLocation(rpg, 'uMVP'), false, mvp);
    gl.uniform3fv(gl.getUniformLocation(rpg, 'uColor'), RIVER);
    gl.uniform1f(gl.getUniformLocation(rpg, 'uAlpha'), 1);
    gl.depthFunc(gl.LEQUAL);
    bindAttribs(gl, rAttr);
    gl.drawArrays(gl.TRIANGLES, 0, riverCount);
    unbindAttribs(gl, rAttr);

    for (const l of labels) {
      const c = [0, 1, 2, 3].map((r) => mvp[r] * l.p[0] + mvp[4 + r] * l.p[1] + mvp[8 + r] * l.p[2] + mvp[12 + r]);
      const x = (c[0] / c[3] * 0.5 + 0.5) * w, y = (1 - (c[1] / c[3] * 0.5 + 0.5)) * h;
      const inside = c[3] > 0 && x > 8 && x < w - 8 && y > 8 && y < h - 8;
      l.el.style.setProperty('--x', `${x.toFixed(1)}px`);
      l.el.style.setProperty('--y', `${y.toFixed(1)}px`);
      l.el.style.opacity = inside ? '' : '0';
    }

    if (!figure.classList.contains('is-3d')) figure.classList.add('is-3d');
    const settled = k >= 1 && Math.abs(offs.tyaw - offs.yaw) < 0.01 && Math.abs(offs.tpitch - offs.pitch) < 0.01;
    if (!settled) request();
  }
  const request = () => { if (!raf && visible) raf = requestAnimationFrame(frame); };

  // Interactions discrètes : la souris incline légèrement, le défilement fait pivoter.
  figure.addEventListener('pointermove', (e) => {
    const r = stage.getBoundingClientRect();
    offs.tyaw = ((e.clientX - r.left) / r.width - 0.5) * 6;
    offs.tpitch = -((e.clientY - r.top) / r.height - 0.5) * 4;
    request();
  });
  figure.addEventListener('pointerleave', () => { offs.tyaw = 0; offs.tpitch = 0; request(); });
  addEventListener('scroll', () => {
    const r = figure.getBoundingClientRect();
    const p = Math.min(1, Math.max(0, (innerHeight - r.top) / (innerHeight + r.height)));
    offs.scroll = (p - 0.5) * 8;
    request();
  }, { passive: true });
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; request(); }).observe(figure);
  new ResizeObserver(resize).observe(stage);
  canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); figure.classList.remove('is-3d'); canvas.remove(); });
  resize();
}
