// Latar hero beranda: kabut hijau yang mengalir pelan (WebGL), port dari komponen React "shader-art".
// Tanpa WebGL hero tampil dengan latar polos. "Kurangi gerakan": satu frame diam.
(() => {
  const canvas = document.querySelector('.hero-shader');
  const gl = canvas?.getContext('webgl', { antialias: false, depth: false });
  if (!gl) return;
  const hero = canvas.parentElement;
  const SPEED = 1, INTENSITY = 0.85, SCALE = 1;
  const MAX_PIXELS = 500000; // bentuknya halus, jadi resolusi rendah tidak terlihat dan ringan di GPU bawaan laptop/HP

  const VERTEX = 'attribute vec2 position; void main() { gl_Position = vec4(position, 0.0, 1.0); }';
  const FRAGMENT = `precision highp float;
uniform vec3 base, accent, ink;
uniform vec4 view, field; // view: ukuran, kursor; field: waktu, skala, intensitas, tarikan
vec2 hash(vec2 p) {
  vec3 q = fract(p.xyx * vec3(0.1031, 0.103, 0.0973)); q += dot(q, q.yzx + 33.33);
  return fract((q.xx + q.yz) * q.zy) * 2.0 - 1.0;
}
float noise(vec2 p) {
  vec2 i = floor(p), f = fract(p), u = f * f * f * (f * (f * 6.0 - 15.0) + 10.0), e = vec2(1, 0);
  return mix(mix(dot(hash(i), f), dot(hash(i + e), f - e), u.x),
    mix(dot(hash(i + e.yx), f - e.yx), dot(hash(i + 1.0), f - 1.0), u.x), u.y);
}
float fbm(vec2 p) {
  float sum = 0.0;
  for (int i = 0; i < 4; i++) {
    sum += 0.5 * pow(0.45, float(i)) * noise(p);
    p = mat2(1.6, 1.2, -1.2, 1.6) * p + vec2(3.1, 1.7);
  }
  return sum;
}
void main() {
  vec2 uv = (gl_FragCoord.xy - 0.5 * view.xy) / min(view.x, view.y), d = uv - view.zw;
  float near = field.w * exp(-dot(d, d) * 5.0), t = field.x * 0.04;
  vec2 p = (uv - d * near * 0.5) * 0.85 / field.y;
  vec2 q = vec2(fbm(p + vec2(0.0, t)), fbm(p + vec2(5.2, 1.3) - t));
  vec2 r = vec2(fbm(p + 3.0 * q + vec2(1.7, 9.2) + 0.6 * t), fbm(p + 3.0 * q + vec2(8.3, 2.8) - 0.5 * t));
  float v = clamp(0.5 + 1.8 * fbm(p + 2.4 * r), 0.0, 1.0), lift = v + 0.9 * (length(r) - 0.15);
  float light = smoothstep(0.35, 0.7, dot(base, vec3(0.2126, 0.7152, 0.0722)));
  vec3 shade = mix(base * 0.7, mix(base, ink, 0.08), light);
  vec3 color = mix(shade, mix(base, accent, mix(0.12, 0.08, light)), smoothstep(0.2, 0.8, v));
  float halo = pow(smoothstep(0.3, 1.0, lift), 2.0), core = pow(smoothstep(0.7, 1.05, lift), 2.0);
  float glow = (halo + core) * 0.75 * mix(1.0, 0.7, light) + near * 0.3;
  color = mix(color, accent, clamp(glow * field.z, 0.0, 1.0));
  float sheen = exp(-abs(q.x - q.y) * 18.0) * smoothstep(0.3, 0.8, v) * mix(0.1, 0.05, light);
  color = mix(color, ink, core * core * mix(0.4, 0.0, light) * field.z + sheen);
  color = mix(color, shade, smoothstep(0.35, 1.25, length(uv)) * 0.5);
  gl_FragColor = vec4(color + hash(gl_FragCoord.xy + fract(field.x) * 61.0).x / 170.0, 1.0);
}`;

  let at = null, raf = 0, last = 0, time = 80, onScreen = true;
  const pointer = { over: false, pull: 0, x: 0, y: 0 };
  const calm = matchMedia('(prefers-reduced-motion: reduce)');

  // Warna dari token situs (--paper, --accent, --ink), format #RRGGBB.
  const token = (name) => getComputedStyle(hero).getPropertyValue(name).trim().match(/[0-9a-f]{2}/gi).map((h) => parseInt(h, 16) / 255);

  function build() {
    const program = gl.createProgram();
    [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, FRAGMENT]].forEach(([kind, source]) => {
      const shader = gl.createShader(kind);
      gl.shaderSource(shader, source);
      gl.compileShader(shader);
      gl.attachShader(program, shader);
    });
    gl.bindAttribLocation(program, 0, 'position');
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return null;
    gl.useProgram(program);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(0);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    [['base', '--paper'], ['accent', '--accent'], ['ink', '--ink']].forEach(([uniform, name]) => gl.uniform3fv(gl.getUniformLocation(program, uniform), token(name)));
    return { view: gl.getUniformLocation(program, 'view'), field: gl.getUniformLocation(program, 'field') };
  }

  function draw(step) {
    pointer.pull += ((pointer.over ? 1 : 0) - pointer.pull) * (1 - Math.exp(-step * 3));
    time += step * SPEED;
    const w = canvas.clientWidth, h = canvas.clientHeight;
    const fit = Math.min(1, Math.sqrt(MAX_PIXELS / Math.max(1, w * h)));
    const width = Math.max(1, Math.floor(w * fit)), height = Math.max(1, Math.floor(h * fit));
    if (canvas.width !== width || canvas.height !== height) Object.assign(canvas, { width, height });
    gl.viewport(0, 0, width, height);
    gl.uniform4f(at.view, width, height, pointer.x, pointer.y);
    gl.uniform4f(at.field, time, SCALE, INTENSITY, pointer.pull);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
  }

  function tick(now) {
    const running = at && onScreen && !calm.matches && !document.hidden;
    const step = running && last ? Math.min((now - last) / 1000, 0.1) : 0;
    last = running ? now : 0;
    raf = running ? requestAnimationFrame(tick) : 0;
    if (at) draw(step);
  }
  const wake = () => { raf ||= requestAnimationFrame(tick); };

  at = build();
  canvas.hidden = !at;
  new ResizeObserver(wake).observe(canvas);
  new IntersectionObserver((seen) => { onScreen = seen.at(-1).isIntersecting; wake(); }).observe(canvas);
  calm.addEventListener('change', wake);
  document.addEventListener('visibilitychange', wake);
  hero.addEventListener('pointermove', (e) => {
    if (e.pointerType === 'touch') return;
    const r = canvas.getBoundingClientRect(), side = Math.max(1, Math.min(r.width, r.height));
    Object.assign(pointer, { over: true, x: (e.clientX - r.left - r.width / 2) / side, y: (r.top + r.height / 2 - e.clientY) / side });
  });
  hero.addEventListener('pointerleave', () => { pointer.over = false; });
  canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); at = null; canvas.hidden = true; });
  canvas.addEventListener('webglcontextrestored', () => { at = build(); canvas.hidden = !at; wake(); });
})();
