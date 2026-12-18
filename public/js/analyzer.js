/* TrafficMonitor: analisis kepadatan + deteksi jenis kendaraan di browser.
   Mode "motion": background subtraction (cepat, tanpa model).
   Mode "ai"    : TensorFlow.js + COCO-SSD (motor, mobil, bus, truk, sepeda).
   Pakai: TrafficAnalyzer(canvas, () => params, hasil => {...}, teksStatus => {...}) */
window.TrafficAnalyzer = function (canvas, getParams, onResult, onStatus) {
  var DW = 640, DH = 360, W = 320, H = 180, N = W * H;
  function mk(w, h) { var c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
  var cx = canvas.getContext('2d');
  var src = mk(DW, DH), sx = src.getContext('2d', { willReadFrequently: true });
  var sm = mk(W, H), smx = sm.getContext('2d', { willReadFrequently: true });
  var ov = mk(W, H), ovx = ov.getContext('2d');
  var vid = document.createElement('video'); vid.muted = true; vid.playsInline = true;
  var defRoi = { x: 40, y: 120, w: 560, h: 200 };
  var roi = Object.assign({}, defRoi), bg = null, mode = null, drag = null, engine = 'motion';
  var ema = 0, lastRun = 0, frames = 0, lastT = performance.now(), fps = 0;
  var cars = [], lanes = [78, 102, 126, 150];
  var model = null, modelBase = null, busy = false, lastDet = 0, dets = [], hist = [];
  var CLS = { motorcycle: 'motor', car: 'car', bus: 'bus', truck: 'truck', bicycle: 'bicycle' };
  var COL = { motor: '#fb923c', car: '#38bdf8', bus: '#facc15', truck: '#c084fc', bicycle: '#4ade80' };
  var LBL = { motor: 'Motor', car: 'Mobil', bus: 'Bus', truck: 'Truk', bicycle: 'Sepeda' };
  function status(t) { if (onStatus) onStatus(t); }

  /* ---------- demo simulasi ---------- */
  function demoFrame(d) {
    sx.save(); sx.scale(2, 2);
    sx.fillStyle = '#6d737b'; sx.fillRect(0, 0, W, H);
    sx.fillStyle = '#7f9b6b'; sx.fillRect(0, 0, W, 60);
    sx.fillStyle = '#d9d9d9';
    for (var l = 1; l < 4; l++) { var y = (lanes[l - 1] + lanes[l]) / 2 + 6; for (var x = 0; x < W; x += 30) sx.fillRect(x, y, 16, 2); }
    if (Math.random() < d * 0.012) {
      var ln = Math.floor(Math.random() * 4);
      if (cars.every(function (c) { return c.l !== ln || c.x > 40; }))
        cars.push({ l: ln, x: -26, v: 0.8 + Math.random() * 1.4, w: 20 + Math.random() * 10, c: 'hsl(' + Math.floor(Math.random() * 360) + ',55%,50%)' });
    }
    cars.forEach(function (c) {
      var lead = null;
      cars.forEach(function (o) { if (o !== c && o.l === c.l && o.x > c.x && (!lead || o.x < lead.x)) lead = o; });
      var v = c.v; if (lead && lead.x - c.x - c.w < 10) v = Math.min(v, lead.v * 0.9);
      c.x += v * 1.2;
    });
    cars = cars.filter(function (c) { return c.x < W + 30; });
    cars.forEach(function (c) { sx.fillStyle = c.c; sx.fillRect(c.x, lanes[c.l] - 6, c.w, 12); });
    sx.restore();
  }

  /* ---------- mode gerakan ---------- */
  function motionStep(p) {
    smx.drawImage(src, 0, 0, W, H);
    var d = smx.getImageData(0, 0, W, H).data, g = new Float32Array(N);
    for (var i = 0, j = 0; i < N; i++, j += 4) g[i] = 0.299 * d[j] + 0.587 * d[j + 1] + 0.114 * d[j + 2];
    if (!bg) bg = Float32Array.from(g);
    var th = +p.th, a = +p.lr / 200, mask = new Uint8Array(N);
    var rx = roi.x / 2, ry = roi.y / 2, rw = roi.w / 2, rh = roi.h / 2;
    var x0 = Math.floor(rx), y0 = Math.floor(ry), x1 = Math.min(W, Math.ceil(rx + rw)), y1 = Math.min(H, Math.ceil(ry + rh));
    var fg = 0, tot = 0;
    for (var y = y0; y < y1; y++) for (var x = x0; x < x1; x++) { var k = y * W + x; tot++; if (Math.abs(g[k] - bg[k]) > th) { mask[k] = 1; fg++; } }
    for (var k2 = 0; k2 < N; k2++) bg[k2] = bg[k2] * (1 - a) + g[k2] * a;

    var w2 = W >> 1, h2 = H >> 1, m2 = new Uint8Array(w2 * h2);
    for (var yy = 0; yy < h2; yy++) for (var xx = 0; xx < w2; xx++) { var q = (yy * 2) * W + xx * 2; if (mask[q] | mask[q + 1] | mask[q + W] | mask[q + W + 1]) m2[yy * w2 + xx] = 1; }
    var cnt = 0, st = [], minA = +p.ms;
    for (var s = 0; s < m2.length; s++) {
      if (m2[s] !== 1) continue; var area = 0; st.push(s); m2[s] = 2;
      while (st.length) {
        var c = st.pop(); area++; var cc = c % w2;
        if (cc > 0 && m2[c - 1] === 1) { m2[c - 1] = 2; st.push(c - 1); }
        if (cc < w2 - 1 && m2[c + 1] === 1) { m2[c + 1] = 2; st.push(c + 1); }
        if (c >= w2 && m2[c - w2] === 1) { m2[c - w2] = 2; st.push(c - w2); }
        if (c < m2.length - w2 && m2[c + w2] === 1) { m2[c + w2] = 2; st.push(c + w2); }
      }
      if (area >= minA) cnt++;
    }
    var occ = tot ? fg / tot * 100 : 0; ema = ema ? ema * 0.85 + occ * 0.15 : occ;

    var im = ovx.createImageData(W, H), od = im.data;
    for (var k3 = 0; k3 < N; k3++) if (mask[k3]) { var z = k3 * 4; od[z] = 239; od[z + 1] = 68; od[z + 2] = 68; od[z + 3] = 150; }
    ovx.putImageData(im, 0, 0);
    cx.drawImage(src, 0, 0); cx.drawImage(ov, 0, 0, DW, DH);
    return { occ: ema, cnt: cnt, types: null };
  }

  /* ---------- mode AI (COCO-SSD) ---------- */
  function aiStep(p, t) {
    sx.drawImage(vid, 0, 0, DW, DH);
    if (!busy && t - lastDet > 200) {
      busy = true; lastDet = t;
      model.detect(src, 60, (+p.conf) / 100).then(function (r) { dets = r; busy = false; }).catch(function () { busy = false; });
    }
    cx.drawImage(src, 0, 0);
    var types = { motor: 0, car: 0, bus: 0, truck: 0, bicycle: 0 };
    var cell = 8, gw = Math.ceil(roi.w / cell), gh = Math.ceil(roi.h / cell), grid = new Uint8Array(gw * gh);
    cx.font = '600 12px sans-serif'; cx.textBaseline = 'top';
    dets.forEach(function (d) {
      var k = CLS[d['class']]; if (!k) return;
      var b = d.bbox, mx = b[0] + b[2] / 2, my = b[1] + b[3] / 2;
      var inside = mx >= roi.x && mx <= roi.x + roi.w && my >= roi.y && my <= roi.y + roi.h;
      cx.globalAlpha = inside ? 1 : 0.35; cx.lineWidth = 2; cx.strokeStyle = COL[k]; cx.strokeRect(b[0], b[1], b[2], b[3]);
      if (inside) {
        cx.fillStyle = COL[k]; var tw = cx.measureText(LBL[k]).width + 8; cx.fillRect(b[0], b[1] - 16 < 0 ? b[1] : b[1] - 16, tw, 16);
        cx.fillStyle = '#0a1f4d'; cx.fillText(LBL[k], b[0] + 4, (b[1] - 16 < 0 ? b[1] : b[1] - 16) + 2);
        types[k]++;
        var ax = Math.max(b[0], roi.x), bx = Math.min(b[0] + b[2], roi.x + roi.w), ay = Math.max(b[1], roi.y), by = Math.min(b[1] + b[3], roi.y + roi.h);
        for (var gy = Math.floor((ay - roi.y) / cell); gy <= Math.floor((by - roi.y - 1) / cell); gy++)
          for (var gx = Math.floor((ax - roi.x) / cell); gx <= Math.floor((bx - roi.x - 1) / cell); gx++)
            if (gx >= 0 && gx < gw && gy >= 0 && gy < gh) grid[gy * gw + gx] = 1;
      }
    });
    cx.globalAlpha = 1;
    var cov = 0; for (var i = 0; i < grid.length; i++) cov += grid[i];
    var occ = grid.length ? cov / grid.length * 100 : 0; ema = ema ? ema * 0.8 + occ * 0.2 : occ;
    hist.push(types); if (hist.length > 5) hist.shift();
    var avg = {}, total = 0;
    Object.keys(types).forEach(function (k) { var s = 0; hist.forEach(function (h) { s += h[k]; }); avg[k] = Math.round(s / hist.length); total += avg[k]; });
    return { occ: ema, cnt: total, types: avg };
  }

  function addScript(url) {
    return new Promise(function (res, rej) {
      var s = document.createElement('script'); s.src = url; s.onload = res; s.onerror = function () { rej(new Error('Gagal memuat ' + url)); };
      document.head.appendChild(s);
    });
  }
  function loadModel(base) {
    if (model && modelBase === base) return Promise.resolve();
    status('Memuat model AI (pertama kali bisa beberapa detik)...');
    var chain = window.tf ? Promise.resolve() : addScript('https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@4.22.0');
    return chain.then(function () { return window.cocoSsd ? 0 : addScript('https://cdn.jsdelivr.net/npm/@tensorflow-models/coco-ssd@2.2.3'); })
      .then(function () { return cocoSsd.load({ base: base }); })
      .then(function (m) { model = m; modelBase = base; dets = []; hist = []; status(''); });
  }

  /* ---------- loop ---------- */
  function tick(t) {
    requestAnimationFrame(tick);
    if (!mode || t - lastRun < 50) return; lastRun = t;
    var p = getParams(), r;
    if (mode === 'demo') { demoFrame(+p.dd); r = motionStep(p); }
    else {
      if (vid.readyState < 2) return;
      if (engine === 'ai' && model) r = aiStep(p, t);
      else { sx.drawImage(vid, 0, 0, DW, DH); r = motionStep(p); }
    }
    cx.strokeStyle = '#60a5fa'; cx.lineWidth = 2; cx.setLineDash([8, 5]); cx.strokeRect(roi.x, roi.y, roi.w, roi.h); cx.setLineDash([]);
    frames++; if (t - lastT > 1000) { fps = frames * 1000 / (t - lastT); frames = 0; lastT = t; }
    r.fps = fps; r.engine = (mode === 'video' && engine === 'ai' && model) ? 'ai' : 'motion'; onResult(r);
  }

  function pt(e) { var r = canvas.getBoundingClientRect(); return { x: Math.max(0, Math.min(DW, (e.clientX - r.left) / r.width * DW)), y: Math.max(0, Math.min(DH, (e.clientY - r.top) / r.height * DH)) }; }
  canvas.style.touchAction = 'none';
  canvas.onpointerdown = function (e) { canvas.setPointerCapture(e.pointerId); drag = pt(e); };
  canvas.onpointermove = function (e) { if (!drag) return; var p = pt(e); roi = { x: Math.min(drag.x, p.x), y: Math.min(drag.y, p.y), w: Math.abs(p.x - drag.x), h: Math.abs(p.y - drag.y) }; };
  canvas.onpointerup = function () { drag = null; if (roi.w < 20 || roi.h < 20) roi = Object.assign({}, defRoi); };

  cx.fillStyle = '#0a1f4d'; cx.fillRect(0, 0, DW, DH); cx.fillStyle = '#93c5fd'; cx.font = '18px sans-serif'; cx.textAlign = 'center';
  cx.fillText('Pilih sumber video di bawah', DW / 2, DH / 2); cx.textAlign = 'left';
  requestAnimationFrame(tick);

  return {
    demo: function () { vid.pause(); mode = 'demo'; cars = []; bg = null; },
    file: function (f) { vid.srcObject = null; vid.loop = true; vid.src = URL.createObjectURL(f); vid.play().catch(function () {}); mode = 'video'; bg = null; },
    screen: function () {
      var md = navigator.mediaDevices;
      if (!md || !md.getDisplayMedia) return Promise.reject(new Error('Browser tidak mendukung bagikan layar'));
      return md.getDisplayMedia({ video: true, audio: false }).then(function (s) {
        vid.removeAttribute('src'); vid.srcObject = s; vid.loop = false; vid.play().catch(function () {});
        mode = 'video'; bg = null;
        s.getVideoTracks()[0].onended = function () { mode = null; vid.srcObject = null; };
      });
    },
    useAI: function (on, base) {
      if (!on) { engine = 'motion'; status(''); return Promise.resolve(); }
      return loadModel(base || 'lite_mobilenet_v2').then(function () { engine = 'ai'; });
    },
    resetRoi: function () { roi = Object.assign({}, defRoi); },
    resetBg: function () { bg = null; }
  };
};
