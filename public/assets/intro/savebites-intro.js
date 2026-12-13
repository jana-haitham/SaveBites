/*!
 * SaveBites – Cinematic 3D intro (Three.js r128, procedural models, no image assets)
 * Self-contained: builds its own overlay, plays once per browser session, then reveals the homepage.
 */
(function () {
  'use strict';

  var CFG = {
    key: 'sb_intro_seen_v1',
    three: 'https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js',
    revealAt: 6.3,      // seconds on the timeline when the reveal may begin
    revealDur: 1.25,    // seconds for the expanding reveal
    maxWait: 9,         // hard watchdog (s) – never trap the visitor
    logo: 'assets/img/logo.png' // path relative to the homepage
  };

  var root = document.documentElement;

  // ---- Gates: once per session, reduced motion ----------------------------------------------
  try { if (sessionStorage.getItem(CFG.key)) return; } catch (e) {}
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    try { sessionStorage.setItem(CFG.key, '1'); } catch (e) {}
    return;
  }

  root.classList.add('sb-intro-on'); // instantly covers homepage (see CSS)

  var els = {}, T = null, renderer, scene, camera, items = [], box, lidPivot, leaves = [];
  var running = true, revealStart = null, t0 = performance.now(), last = t0, done = false;
  var hasGL = false, pointer = { x: 0, y: 0, sx: 0, sy: 0 }, loaded = document.readyState === 'complete';
  var shown = { head: 0, mark: 0, name: 0, tag: 0, load: 0 }, skipped = false;

  window.addEventListener('load', function () { loaded = true; });

  // ---- Helpers ---------------------------------------------------------------------------
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function ss(a, b, x) { x = clamp((x - a) / (b - a), 0, 1); return x * x * (3 - 2 * x); }
  function easeOutBack(x) { x = clamp(x, 0, 1); var c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); }
  function lerp(a, b, k) { return a + (b - a) * k; }
  function rnd(a, b) { return a + Math.random() * (b - a); }

  function finish() {
    if (done) return; done = true; running = false;
    try { sessionStorage.setItem(CFG.key, '1'); } catch (e) {}
    try {
      if (scene) scene.traverse(function (o) {
        if (o.geometry) o.geometry.dispose();
        if (o.material) (Array.isArray(o.material) ? o.material : [o.material]).forEach(function (m) { m.dispose(); });
      });
      if (renderer) { renderer.dispose(); if (renderer.forceContextLoss) renderer.forceContextLoss(); }
    } catch (e) {}
    if (els.root && els.root.parentNode) els.root.parentNode.removeChild(els.root);
    root.classList.remove('sb-intro-on'); root.classList.remove('sb-intro-ready');
    window.removeEventListener('resize', onResize);
    window.removeEventListener('pointermove', onPointer);
    document.removeEventListener('keydown', onKey);
  }

  // ---- DOM -------------------------------------------------------------------------------
  function buildDOM() {
    var d = document.createElement('div');
    d.id = 'sb-intro'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-label', 'SaveBites intro'); d.setAttribute('aria-live', 'polite');
    d.innerHTML =
      '<div class="sbi-glow"></div><canvas class="sbi-canvas" aria-hidden="true"></canvas><div class="sbi-grain"></div><div class="sbi-vignette"></div>' +
      '<div class="sbi-headline" aria-hidden="false"><span>Save Food.</span><span>Save Money.</span><span>Save the Planet.</span></div>' +
      '<div class="sbi-brand"><div class="sbi-logo">' +
      '<img class="sbi-mark" alt="" decoding="async">' +
      '<div class="sbi-name" aria-label="SaveBites"></div></div>' +
      '<div class="sbi-tagline">Good Food Deserves Another Chance.</div></div>' +
      '<div class="sbi-loader"><div class="sbi-bar"><div class="sbi-fill"></div></div>' +
      '<div class="sbi-meta"><span class="sbi-msg">Preparing something delicious...</span><span class="sbi-pct">0%</span></div></div>';
    document.body.appendChild(d);
    els.root = d;
    els.canvas = d.querySelector('.sbi-canvas'); els.glow = d.querySelector('.sbi-glow');
    els.head = d.querySelectorAll('.sbi-headline span');
    els.mark = d.querySelector('.sbi-mark'); els.mark.src = CFG.logo; els.mark.onerror = function () { els.mark.style.display = 'none'; };
    els.tag = d.querySelector('.sbi-tagline');
    els.load = d.querySelector('.sbi-loader');
    els.fill = d.querySelector('.sbi-fill');
    els.msg = d.querySelector('.sbi-msg');
    els.pct = d.querySelector('.sbi-pct');
    var nm = d.querySelector('.sbi-name');
    'SaveBites'.split('').forEach(function (ch, i) {
      var s = document.createElement('span'); s.textContent = ch; s.setAttribute('aria-hidden', 'true');
      if (i >= 4) s.className = 'sbi-b'; s.style.transitionDelay = (i * 70) + 'ms'; nm.appendChild(s);
    });
    els.letters = nm.querySelectorAll('span');
    window.addEventListener('resize', onResize);
    window.addEventListener('pointermove', onPointer, { passive: true });
    document.addEventListener('keydown', onKey);
  }

  function onKey(e) { if (e.key === 'Escape') skip(); }
  function onPointer(e) { pointer.x = (e.clientX / innerWidth - .5) * 2; pointer.y = (e.clientY / innerHeight - .5) * 2; }
  function skip() { if (revealStart === null) { skipped = true; revealStart = (performance.now() - t0) / 1000; } }

  // ---- 3D --------------------------------------------------------------------------------
  var T = {}, dust = null, mobile = innerWidth < 700;

  function loadThree(cb) {
    if (window.THREE) return cb(true);
    var s = document.createElement('script'); s.src = CFG.three; s.async = true;
    s.onload = function () { cb(!!window.THREE); }; s.onerror = function () { cb(false); };
    document.head.appendChild(s);
  }

  // ---- procedural textures (tiny canvases, generated once) ----
  function canvasTex(size, draw, repeat) {
    var c = document.createElement('canvas'); c.width = c.height = size; draw(c.getContext('2d'), size);
    var t = new THREE.CanvasTexture(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.anisotropy = 4;
    if (repeat) t.repeat.set(repeat, repeat); return t;
  }
  function speckle(x, s, n, a0, a1, r0, r1) {
    x.fillStyle = '#808080'; x.fillRect(0, 0, s, s);
    for (var i = 0; i < n; i++) {
      var g = Math.floor(rnd(a0, a1)); x.fillStyle = 'rgb(' + g + ',' + g + ',' + g + ')';
      x.beginPath(); x.arc(Math.random() * s, Math.random() * s, rnd(r0, r1), 0, 6.283); x.fill();
    }
  }
  function makeTextures() {
    T.bread = canvasTex(256, function (x, s) { speckle(x, s, 2200, 80, 190, .8, 2.8); }, 2);
    T.skin = canvasTex(256, function (x, s) { speckle(x, s, 3600, 100, 170, .6, 1.6); }, 3);
    T.flake = canvasTex(256, function (x, s) {
      x.fillStyle = '#808080'; x.fillRect(0, 0, s, s);
      for (var i = 0; i < 70; i++) { var g = Math.floor(rnd(60, 200)); x.fillStyle = 'rgb(' + g + ',' + g + ',' + g + ')'; x.fillRect(0, Math.random() * s, s, rnd(1, 4)); }
    }, 2);
  }

  // Studio-style environment (soft boxes) -> PMREM, gives real-looking reflections everywhere
  function makeEnv() {
    var c = document.createElement('canvas'); c.width = 1024; c.height = 512; var x = c.getContext('2d');
    var g = x.createLinearGradient(0, 0, 0, 512);
    g.addColorStop(0, '#fff7e8'); g.addColorStop(.5, '#eadfc6'); g.addColorStop(1, '#8c8268');
    x.fillStyle = g; x.fillRect(0, 0, 1024, 512);
    try { x.filter = 'blur(8px)'; } catch (e) {}
    function bx(px, py, w, h, col, a) { x.globalAlpha = a; x.fillStyle = col; x.fillRect(px, py, w, h); }
    bx(120, 60, 230, 130, '#ffffff', 1); bx(590, 50, 280, 110, '#fffaf0', 1);
    bx(380, 150, 60, 270, '#ffffff', .9); bx(870, 170, 90, 210, '#cdeedc', .7); bx(20, 200, 60, 160, '#ffe9c0', .8);
    x.globalAlpha = 1;
    var tex = new THREE.CanvasTexture(c); tex.mapping = THREE.EquirectangularReflectionMapping; tex.encoding = THREE.sRGBEncoding;
    var pm = new THREE.PMREMGenerator(renderer), env = pm.fromEquirectangular(tex).texture; pm.dispose(); tex.dispose();
    return env;
  }

  function P(color, rough, o) {
    var p = { color: color, roughness: rough, metalness: 0, envMapIntensity: .55 };
    if (o) for (var k in o) p[k] = o[k];
    return new THREE.MeshPhysicalMaterial(p);
  }
  function mesh(g, m, x, y, z) { var o = new THREE.Mesh(g, m); o.position.set(x || 0, y || 0, z || 0); return o; }

  // ---- geometry helpers ----
  function ridged(rad, ridges, amp) { // ridged sphere -> laminated croissant segments
    var g = new THREE.SphereGeometry(rad, 56, 40), p = g.attributes.position, v = new THREE.Vector3();
    for (var i = 0; i < p.count; i++) {
      v.fromBufferAttribute(p, i); var th = Math.acos(clamp(v.y / rad, -1, 1)), k = 1 + amp * Math.sin(th * ridges);
      p.setXYZ(i, v.x * k, v.y * k, v.z * k);
    }
    g.computeVertexNormals(); return g;
  }
  function wavyRing(R, tube, waves, amp) { // ruffled lettuce ring
    var g = new THREE.TorusGeometry(R, tube, 14, 72); g.rotateX(Math.PI / 2);
    var p = g.attributes.position, v = new THREE.Vector3();
    for (var i = 0; i < p.count; i++) { v.fromBufferAttribute(p, i); p.setY(i, v.y + Math.sin(Math.atan2(v.z, v.x) * waves) * amp); }
    g.computeVertexNormals(); return g;
  }
  function ruffTri(R, amp, freq, h) { // ruffled triangular lettuce leaf
    var pts = []; for (var i = 0; i < 3; i++) { var a = Math.PI / 2 + i * 2.0944; pts.push(new THREE.Vector2(Math.cos(a) * R, Math.sin(a) * R)); }
    var sp = new THREE.Shape(pts).getSpacedPoints(120); sp.pop();
    var out = sp.map(function (p, i) { var k = 1 + amp * Math.sin(i * freq); return new THREE.Vector2(p.x * k, p.y * k); });
    var g = new THREE.ExtrudeGeometry(new THREE.Shape(out), { depth: h, bevelEnabled: false, steps: 1 });
    g.rotateX(-Math.PI / 2); g.rotateY(Math.PI); return g;
  }
  function rbox(w, h, d, r, b) { // rounded box with soft bevel
    var iw = w - 2 * b, ih = h - 2 * b, s = new THREE.Shape(), x = -iw / 2, y = -ih / 2;
    s.moveTo(x + r, y); s.lineTo(x + iw - r, y); s.quadraticCurveTo(x + iw, y, x + iw, y + r);
    s.lineTo(x + iw, y + ih - r); s.quadraticCurveTo(x + iw, y + ih, x + iw - r, y + ih);
    s.lineTo(x + r, y + ih); s.quadraticCurveTo(x, y + ih, x, y + ih - r);
    s.lineTo(x, y + r); s.quadraticCurveTo(x, y, x + r, y);
    var g = new THREE.ExtrudeGeometry(s, { depth: d - 2 * b, bevelEnabled: true, bevelThickness: b, bevelSize: b, bevelSegments: 4, curveSegments: 10 });
    g.translate(0, 0, -(d - 2 * b) / 2); return g;
  }

  // ---- foods ----
  function makeBurger() {
    var g = new THREE.Group();
    var bunM = P(0xd88a2e, .52, { bumpMap: T.bread, bumpScale: 0.06, clearcoat: .2, clearcoatRoughness: .5 });
    g.add(mesh(new THREE.CylinderGeometry(1.0, .9, .32, 64), bunM, 0, -.66, 0));
    g.add(mesh(new THREE.CylinderGeometry(1.07, 1.05, .34, 64), P(0x3b1d10, .85, { bumpMap: T.skin, bumpScale: 0.15 }), 0, -.34, 0));
    var ch = mesh(new THREE.BoxGeometry(2.05, .06, 2.05), P(0xf7b52a, .26, { clearcoat: .45 }), 0, -.12, 0); ch.rotation.y = Math.PI / 4; g.add(ch);
    g.add(mesh(wavyRing(1.0, .11, 11, .07), P(0x5fae4b, .5, { side: THREE.DoubleSide, clearcoat: .25 }), 0, .0, 0));
    g.add(mesh(new THREE.CylinderGeometry(.88, .88, .13, 48), P(0xd2271d, .25, { clearcoat: .85, clearcoatRoughness: .1 }), 0, .1, 0));
    var top = mesh(new THREE.SphereGeometry(1.08, 64, 36, 0, Math.PI * 2, 0, Math.PI / 2), bunM, 0, .18, 0); top.scale.y = .9; g.add(top);
    var seedG = new THREE.SphereGeometry(.05, 10, 8), seedM = P(0xf6e4b8, .45), up = new THREE.Vector3(0, 1, 0);
    for (var i = 0; i < 34; i++) {
      var th = Math.random() * 1.05, ph = Math.random() * 6.283, x = 1.08 * Math.sin(th) * Math.cos(ph), z = 1.08 * Math.sin(th) * Math.sin(ph), y = 1.08 * .9 * Math.cos(th) + .2;
      var sd = mesh(seedG, seedM, x, y, z), n = new THREE.Vector3(x / 1.166, (y - .18) / .945, z / 1.166).normalize();
      sd.quaternion.setFromUnitVectors(up, n); sd.rotateY(Math.random() * 6); sd.scale.set(1.5, .6, .9); g.add(sd);
    }
    g.scale.setScalar(.62); return g;
  }
  function makeCroissant() {
    var g = new THREE.Group(), n = 9, up = new THREE.Vector3(0, 1, 0);
    for (var i = 0; i < n; i++) {
      var t = i / (n - 1), a = -1.15 + t * 2.3, rad = .14 + .5 * Math.pow(Math.sin(Math.PI * t), .8);
      var col = new THREE.Color(0xd9984a).lerp(new THREE.Color(0xb06a24), Math.random() * .6);
      var seg = mesh(ridged(rad, 11, .032), P(col, .42, { bumpMap: T.flake, bumpScale: 0.07, clearcoat: .3, clearcoatRoughness: .35 }),
        Math.sin(a) * 1.25, (Math.cos(a) - 1) * .75, 0);
      var tx = Math.cos(a) * 1.25, ty = -Math.sin(a) * .75;
      seg.rotation.z = Math.atan2(-tx, ty); seg.scale.set(1, .62, 1.12); g.add(seg);
    }
    g.scale.setScalar(.85); g.rotation.x = .5; return g;
  }
  function makeSandwich() {
    var g = new THREE.Group(), R = 1.05, y = 0;
    function slice(h, crust, crumb) {
      g.add(mesh(new THREE.CylinderGeometry(R, R, h, 3), P(crust, .6, { bumpMap: T.bread, bumpScale: 0.04 }), 0, y + h / 2, 0));
      g.add(mesh(new THREE.CylinderGeometry(R * .93, R * .93, h + .012, 3), P(crumb, .75, { bumpMap: T.bread, bumpScale: 0.06 }), 0, y + h / 2, 0)); y += h;
    }
    function layer(geo, mat, h) { g.add(mesh(geo, mat, 0, y, 0)); y += h; }
    slice(.16, 0xb97a35, 0xefd9a4);
    layer(ruffTri(R * 1.04, .035, 1.1, .05), P(0x66b052, .5, { side: THREE.DoubleSide, clearcoat: .25 }), .05);
    layer(new THREE.CylinderGeometry(R * .84, R * .84, .08, 3), P(0xd2271d, .25, { clearcoat: .9, clearcoatRoughness: .1 }), .08);
    layer(new THREE.CylinderGeometry(R * 1.0, R * 1.0, .05, 3), P(0xf7b52a, .28, { clearcoat: .4 }), .05);
    layer(new THREE.CylinderGeometry(R * .96, R * .96, .08, 3), P(0xf0a09a, .45, { bumpMap: T.skin, bumpScale: 0.075 }), .08);
    slice(.17, 0xb97a35, 0xefd9a4);
    g.children.forEach(function (c) { c.position.y -= y / 2; });
    g.rotation.x = 1.15; g.rotation.z = .3; g.scale.setScalar(.95); return g;
  }
  function makeDonut() {
    var g = new THREE.Group();
    g.add(mesh(new THREE.TorusGeometry(.7, .3, 40, 72), P(0xc88a4a, .6, { bumpMap: T.bread, bumpScale: 0.06 })));
    var ig = new THREE.TorusGeometry(.7, .315, 40, 96), p = ig.attributes.position, v = new THREE.Vector3();
    for (var i = 0; i < p.count; i++) { v.fromBufferAttribute(p, i); var a = Math.atan2(v.y, v.x), k = 1 + .045 * Math.sin(a * 9); p.setXYZ(i, v.x * k, v.y * k, v.z); }
    ig.computeVertexNormals();
    var ic = mesh(ig, P(0xf08fb0, .2, { clearcoat: .9, clearcoatRoughness: .12 }), 0, 0, .085); ic.scale.set(1, 1, .62); g.add(ic);
    var cols = [0xffffff, 0x7fd1ae, 0xffd85a, 0x6aa8f0], sg = THREE.CapsuleGeometry ? new THREE.CapsuleGeometry(.025, .12, 4, 8) : new THREE.BoxGeometry(.16, .045, .045);
    for (var j = 0; j < 30; j++) {
      var a2 = Math.random() * 6.283, r = .7 + rnd(-.2, .2), sp = mesh(sg, P(cols[j % 4], .35, { clearcoat: .5 }), Math.cos(a2) * r, Math.sin(a2) * r, .27);
      sp.rotation.z = Math.random() * 3; sp.rotation.x = Math.PI / 2; g.add(sp);
    }
    g.rotation.x = 1.0; return g;
  }
  function makeApple() {
    var g = new THREE.Group(), ag = new THREE.SphereGeometry(.62, 64, 48), p = ag.attributes.position, v = new THREE.Vector3(), cols = [];
    var c1 = new THREE.Color(0x9a1812), c2 = new THREE.Color(0xe2562a), c = new THREE.Color();
    for (var i = 0; i < p.count; i++) {
      v.fromBufferAttribute(p, i);
      if (v.y > 0) v.y -= .14 * Math.exp(-Math.pow(Math.hypot(v.x, v.z) / .2, 2));
      var f = clamp(.5 + (v.x / .62) * .45 + .18 * Math.sin(v.y * 9 + v.z * 6), 0, 1);
      c.copy(c1).lerp(c2, f); cols.push(c.r, c.g, c.b); p.setXYZ(i, v.x, v.y * .93, v.z);
    }
    ag.setAttribute('color', new THREE.Float32BufferAttribute(cols, 3)); ag.computeVertexNormals();
    g.add(new THREE.Mesh(ag, P(0xffffff, .26, { vertexColors: true, clearcoat: 1, clearcoatRoughness: .1, bumpMap: T.skin, bumpScale: 0.013 })));
    var st = mesh(new THREE.CylinderGeometry(.025, .04, .3, 10), P(0x5b3a1c, .8), 0, .6, 0); st.rotation.z = .2; g.add(st);
    var lf = leafMesh(.38, 0x4f9a43, .03, .62, 0, -.8); lf.rotation.y = .5; g.add(lf); return g;
  }
  function makeOrange() {
    var g = new THREE.Group();
    g.add(mesh(new THREE.SphereGeometry(.58, 56, 40), P(0xf28c1b, .42, { bumpMap: T.skin, bumpScale: 0.16, clearcoat: .25, clearcoatRoughness: .4 })));
    g.add(mesh(new THREE.CylinderGeometry(.08, .1, .04, 12), P(0x3f7a2c, .7), 0, .57, 0)); return g;
  }
  function leafGeo(len) {
    var s = new THREE.Shape(); s.moveTo(0, 0);
    s.bezierCurveTo(len * .35, len * .25, len * .45, len * .75, 0, len);
    s.bezierCurveTo(-len * .45, len * .75, -len * .35, len * .25, 0, 0);
    var g = new THREE.ShapeGeometry(s, 18), p = g.attributes.position;
    for (var i = 0; i < p.count; i++) p.setZ(i, p.getX(i) * p.getX(i) * 1.8 + p.getY(i) * p.getY(i) * .12);
    g.computeVertexNormals(); return g;
  }
  function leafMesh(len, color, x, y, z, rz) {
    var m = mesh(leafGeo(len), P(color, .45, { side: THREE.DoubleSide, clearcoat: .3, clearcoatRoughness: .4 }), x, y, z); m.rotation.z = rz || 0; return m;
  }

  // ---- hero: reusable SaveBites box with your real logo on the front ----
  function makeBox() {
    var g = new THREE.Group(), gm = P(0x1c4f33, .45, { clearcoat: .35, clearcoatRoughness: .35, envMapIntensity: .3 });
    g.add(mesh(rbox(2.4, 1.15, 1.7, .12, .06), gm));
    g.add(mesh(rbox(2.44, .4, 1.74, .1, .04), P(0xf8f2e4, .5, { clearcoat: .15 }), 0, -.12, 0));
    g.add(mesh(new THREE.BoxGeometry(2.1, .04, 1.4), P(0xf6efe2, .8), 0, .57, 0));
    g.add(mesh(new THREE.SphereGeometry(.42, 32, 24), P(0x5fae4b, .5, { bumpMap: T.skin, bumpScale: 0.05 }), -.5, .62, .1));
    g.add(mesh(new THREE.SphereGeometry(.34, 32, 24), P(0xd2271d, .25, { clearcoat: .9 }), .35, .62, -.1));
    g.add(mesh(new THREE.SphereGeometry(.3, 32, 24), P(0xf6b52c, .45), .75, .6, .25));
    var lm = new THREE.MeshBasicMaterial({ transparent: true, depthWrite: false }), decal = mesh(new THREE.PlaneGeometry(.78, .78), lm, 0, -.1, .875);
    decal.visible = false; g.add(decal);
    new THREE.TextureLoader().load(CFG.logo, function (tx) { tx.encoding = THREE.sRGBEncoding; tx.anisotropy = 4; lm.map = tx; lm.needsUpdate = true; decal.visible = true; }, undefined, function () {});
    lidPivot = new THREE.Group(); lidPivot.position.set(0, .58, -.85);
    lidPivot.add(mesh(rbox(2.46, .16, 1.74, .06, .04), gm, 0, .08, .87));
    lidPivot.add(mesh(rbox(.5, .05, .22, .02, .015), P(0xf8f2e4, .5), 0, .19, 1.62));
    g.add(lidPivot); g.scale.setScalar(.95); return g;
  }

  function initScene() {
    renderer = new THREE.WebGLRenderer({ canvas: els.canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.setClearColor(0x000000, 0);
    renderer.outputEncoding = THREE.sRGBEncoding;
    renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = .82;
    renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    scene = new THREE.Scene();
    scene.fog = new THREE.Fog(0xf3ead8, 21, 48);                // atmospheric depth: far objects melt into the cream
    camera = new THREE.PerspectiveCamera(38, 1, .1, 80);
    makeTextures();
    try { scene.environment = makeEnv(); } catch (e) {}

    scene.add(new THREE.HemisphereLight(0xfff3dc, 0xc7b79a, .22));
    var key = new THREE.DirectionalLight(0xfff6e8, 1.25); key.position.set(4, 12, 6); key.castShadow = true;
    var ms = mobile ? 1024 : 2048; key.shadow.mapSize.set(ms, ms);
    var sc = key.shadow.camera; sc.left = -11; sc.right = 11; sc.top = 11; sc.bottom = -11; sc.near = 1; sc.far = 40;
    key.shadow.bias = -.0004; key.shadow.normalBias = .02; key.shadow.radius = 5; scene.add(key);
    var warm = new THREE.PointLight(0xffd29a, .4, 40); warm.position.set(-7, 2, 5); scene.add(warm);
    var rim = new THREE.PointLight(0x9fe3b4, .55, 40); rim.position.set(0, 4, -7); scene.add(rim);

    var ground = new THREE.Mesh(new THREE.PlaneGeometry(80, 80), new THREE.ShadowMaterial({ opacity: .1, color: 0x3a2a14 }));
    ground.rotation.x = -Math.PI / 2; ground.position.y = -2.9; ground.receiveShadow = true; scene.add(ground);

    box = makeBox(); box.visible = false; scene.add(box);

    var makers = [makeBurger, makeCroissant, makeSandwich, makeDonut, makeApple, makeOrange, makeBurger, makeCroissant, makeDonut, makeApple, makeSandwich, makeOrange];
    if (mobile) makers = makers.slice(0, 8);
    var n = makers.length;
    for (var i = 0; i < n; i++) {
      var obj = makers[i](); scene.add(obj);
      items.push({
        o: obj, i: i, a0: (i / n) * Math.PI * 2, spd: .2 + (i % 3) * .03, delay: .15 + i * .1,
        start: new THREE.Vector3(rnd(-9, 9), rnd(-4, 6), rnd(-26, -10)),
        ph: Math.random() * 6.28, fr: rnd(.7, 1.3), spin: new THREE.Vector3(rnd(-.7, .7), rnd(-.8, .8), rnd(-.3, .3)),
        rr: 1 + (i % 3) * .14, yo: (i % 2 ? 1 : -1) * rnd(.2, .9)
      });
      obj.visible = false;
    }
    for (var j = 0; j < (mobile ? 9 : 14); j++) {
      var lf = leafMesh(rnd(.35, .6), j % 3 ? 0x3f8a5f : 0x6ab27e, 0, 0, 0, 0); scene.add(lf);
      leaves.push({ o: lf, x: rnd(-7, 7), y: rnd(-3, 5), z: rnd(-5, 4), ph: Math.random() * 6.28, sp: rnd(.25, .6), delay: 1.2 + j * .12 });
      lf.visible = false;
    }
    // floating golden dust motes
    var sc2 = document.createElement('canvas'); sc2.width = sc2.height = 64; var sx = sc2.getContext('2d'), rg = sx.createRadialGradient(32, 32, 0, 32, 32, 32);
    rg.addColorStop(0, 'rgba(255,248,225,1)'); rg.addColorStop(.4, 'rgba(255,236,190,.55)'); rg.addColorStop(1, 'rgba(255,236,190,0)'); sx.fillStyle = rg; sx.fillRect(0, 0, 64, 64);
    var N = mobile ? 60 : 140, pos = new Float32Array(N * 3);
    for (var q = 0; q < N; q++) { pos[q * 3] = rnd(-12, 12); pos[q * 3 + 1] = rnd(-4, 7); pos[q * 3 + 2] = rnd(-8, 7); }
    var dg = new THREE.BufferGeometry(); dg.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    dust = new THREE.Points(dg, new THREE.PointsMaterial({ map: new THREE.CanvasTexture(sc2), size: .16, transparent: true, opacity: .8, depthWrite: false, fog: false }));
    scene.add(dust);

    scene.traverse(function (o) { if (o.isMesh && o !== ground && !(o.material && o.material.isMeshBasicMaterial)) o.castShadow = true; });
    onResize(); hasGL = true;
  }

  function onResize() {
    if (!renderer) return;
    var w = els.root.clientWidth, h = els.root.clientHeight;
    var dpr = Math.min(window.devicePixelRatio || 1, w < 700 ? 1.5 : 2);
    renderer.setPixelRatio(dpr); renderer.setSize(w, h, false);
    camera.aspect = w / h; camera.fov = w / h < .8 ? 52 : 38; camera.updateProjectionMatrix();
  }

  function render3D(t, dt) {
    var aspect = camera.aspect, k = clamp(aspect / 1.5, .5, 1);
    var gather = ss(1.1, 3.6, t), rv = revealStart === null ? 0 : clamp((t - revealStart) / CFG.revealDur, 0, 1);

    // camera dolly + pointer parallax; pushes through the scene on reveal
    pointer.sx = lerp(pointer.sx, pointer.x, .05); pointer.sy = lerp(pointer.sy, pointer.y, .05);
    var cz = lerp(19, 13.5, ss(0, 5.2, t)) - ss(0, 1, rv) * 6.5;
    camera.position.set(Math.sin(t * .25) * .9 + pointer.sx * .6, 1.2 + Math.sin(t * .3) * .25 - pointer.sy * .35, cz);
    camera.lookAt(0, .55, 0);

    // reusable box (hero)
    var bt = easeOutBack((t - 1.5) / 1.1);
    box.visible = bt > .001; box.scale.setScalar(Math.max(.001, bt) * .95);
    box.position.set(0, 1.0 + Math.sin(t * 1.2) * .08, 0);
    box.rotation.set(.18, lerp(-2.6, -.38, ss(1.5, 3.4, t)) + Math.sin(t * .6) * .08, 0);
    lidPivot.rotation.x = -lerp(0, 1.05, ss(2.4, 3.5, t)) - Math.sin(t * 2) * .01;

    for (var i = 0; i < items.length; i++) {
      var it = items[i], s = easeOutBack((t - it.delay) / 1.1);
      it.o.visible = s > .001; it.o.scale.setScalar(Math.max(.001, s) * 1.12);
      var a = it.a0 + t * it.spd, Rx = 6.6 * k * it.rr, Rz = 4.4 * it.rr;
      var rx = Math.cos(a) * Rx, ry = 1.1 + it.yo + Math.sin(a * 2 + it.ph) * .35, rz = Math.sin(a) * Rz - .5;
      var e = gather;
      it.o.position.set(
        lerp(it.start.x + Math.sin(t * it.fr + it.ph) * .5, rx, e),
        lerp(it.start.y + Math.cos(t * it.fr + it.ph) * .4, ry, e) + Math.sin(t * it.fr * 1.6 + it.ph) * .12,
        lerp(it.start.z, rz, e));
      it.o.rotation.x += it.spin.x * dt; it.o.rotation.y += it.spin.y * dt; it.o.rotation.z += it.spin.z * dt * .5;
    }
    for (var j = 0; j < leaves.length; j++) {
      var L = leaves[j], ls = ss(L.delay, L.delay + 1, t);
      L.o.visible = ls > .01; L.o.scale.setScalar(ls);
      L.o.position.set(L.x * k + Math.sin(t * L.sp + L.ph) * .8, L.y - ((t * L.sp * .35) % 1) * 0 + Math.cos(t * L.sp * 1.3 + L.ph) * .5, L.z);
      L.o.rotation.set(t * L.sp + L.ph, t * L.sp * .7, Math.sin(t * L.sp + L.ph) * .8);
    }
    if (dust) { dust.rotation.y = t * .03; dust.position.y = Math.sin(t * .4) * .25; }
    renderer.render(scene, camera);
  }

  // ---- Timeline --------------------------------------------------------------------------
  function msgFor(p) { return p < .38 ? 'Preparing something delicious...' : p < .8 ? 'Saving good food...' : 'Almost ready!'; }

  function tick(now) {
    if (!running) return;
    requestAnimationFrame(tick);
    var t = (now - t0) / 1000, dt = Math.min((now - last) / 1000, .05); last = now;
    if (document.hidden) return;

    // DOM cues
    if (t > .9 && !shown.head) { shown.head = 1; }
    if (shown.head) for (var h = 0; h < els.head.length; h++) if (t > .9 + h * .55) els.head[h].classList.add('on');
    if (t > 1.2) els.glow.classList.add('on');
    if (t > 2.4 && !shown.mark) { shown.mark = 1; els.mark.classList.add('on'); }
    if (t > 2.6 && !shown.name) { shown.name = 1; for (var l = 0; l < els.letters.length; l++) els.letters[l].classList.add('on'); }
    if (t > 3.5 && !shown.tag) { shown.tag = 1; els.tag.classList.add('on'); }
    if (t > 3.9 && !shown.load) { shown.load = 1; els.load.classList.add('on'); }

    // progress: time-driven, but holds at 96% until the page has really finished loading
    var p = ss(3.9, CFG.revealAt - .2, t);
    if (!loaded) p = Math.min(p, .96);
    if (revealStart !== null) p = 1;
    els.fill.style.width = (p * 100).toFixed(1) + '%';
    els.pct.textContent = Math.round(p * 100) + '%';
    var m = msgFor(p); if (els.msg.textContent !== m) els.msg.textContent = m;

    if (revealStart === null && ((t >= CFG.revealAt && loaded) || t > CFG.maxWait)) revealStart = t;

    // 3D
    if (hasGL) { try { render3D(t, dt); } catch (e) { hasGL = false; } }

    // Reveal: expanding circular hole opens onto the real homepage
    if (revealStart !== null) {
      els.root.classList.add('sbi-revealing');
      var rv = clamp((t - revealStart) / CFG.revealDur, 0, 1), eased = rv * rv * (3 - 2 * rv);
      var maxR = Math.hypot(innerWidth, innerHeight);
      els.root.style.setProperty('--sbi-r', (eased * maxR).toFixed(0) + 'px');
      if (rv >= 1) finish();
    }
  }

  // ---- Boot ------------------------------------------------------------------------------
  function start() {
    try { buildDOM(); root.classList.add('sb-intro-ready'); } catch (e) { finish(); return; }
    t0 = performance.now(); last = t0;
    requestAnimationFrame(tick);
    loadThree(function (ok) {
      if (!ok || done) return;
      try { initScene(); } catch (e) { hasGL = false; }
    });
    setTimeout(function () { if (!done) { skipped = true; finish(); } }, (CFG.maxWait + CFG.revealDur + 3) * 1000); // watchdog
  }

  if (document.body) start(); else document.addEventListener('DOMContentLoaded', start);
})();
