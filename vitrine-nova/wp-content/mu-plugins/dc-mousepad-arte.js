/* Monte a arte do seu mouse pad (BLAIR 93282-106): prévia em perspectiva na foto do laboratório.
   Fundo: 10 artes (com busca), imagem própria ou cor lisa. Logo livre: arrasta para qualquer lugar do mouse pad, tamanho e giro.
   Telefone e Instagram saem impressos embaixo do logo. */
(function () {
  var D = window.DCMPA;
  var root = document.getElementById('dcmpa');
  if (!D || !root) { return; }
  var W = D.w, H = D.h, NP = 1600;
  var cv = document.getElementById('dcmpa-cv'), ctx = cv.getContext('2d', { willReadFrequently: true });
  cv.width = NP; cv.height = NP;
  var $ = function (id) { return document.getElementById(id); };
  var S = {
    bg: { type: 'cor', cor: '#0B2A5B', img: null, file: null },
    logo: { img: null, file: null, x: 0.5, y: 0.4, w: 0.34, rot: 0, variant: 'auto' },
    cont: { x: 0.5, y: 0.8, w: 0.34, rot: 0 },
    sel: 'logo',
    tel: D.tel || '', ig: D.ig || ''
  };
  var logos = {}, base = null, ent = null, hm = null, outImg = null, boxes = {}, raf = 0, ready = false, artImgs = {};

  function load(src, cb) {
    var im = new Image();
    im.onload = function () { cb(im); };
    im.onerror = function () { cb(null); };
    im.src = src;
  }

  /* homografia: 4 pontos de origem -> 4 de destino (8 coeficientes) */
  function homog(s, d) {
    var a = [], i, c, r, k, p, t, f;
    for (i = 0; i < 4; i++) {
      a.push([s[i][0], s[i][1], 1, 0, 0, 0, -d[i][0] * s[i][0], -d[i][0] * s[i][1], d[i][0]]);
      a.push([0, 0, 0, s[i][0], s[i][1], 1, -d[i][1] * s[i][0], -d[i][1] * s[i][1], d[i][1]]);
    }
    for (c = 0; c < 8; c++) {
      p = c;
      for (r = c + 1; r < 8; r++) { if (Math.abs(a[r][c]) > Math.abs(a[p][c])) { p = r; } }
      t = a[c]; a[c] = a[p]; a[p] = t;
      for (r = 0; r < 8; r++) {
        if (r === c) { continue; }
        f = a[r][c] / a[c][c];
        for (k = c; k < 9; k++) { a[r][k] -= f * a[c][k]; }
      }
    }
    var h = [];
    for (c = 0; c < 8; c++) { h.push(a[c][8] / a[c][c]); }
    return h;
  }
  function toArt(px, py) {
    var w = hm[6] * px + hm[7] * py + 1;
    return { u: (hm[0] * px + hm[1] * py + hm[2]) / w, v: (hm[3] * px + hm[4] * py + hm[5]) / w };
  }

  /* prepara a foto, a máscara e a lista de pixels do mouse pad (uma vez) */
  function prepara(foto, masc) {
    var c = document.createElement('canvas'); c.width = NP; c.height = NP;
    var x = c.getContext('2d', { willReadFrequently: true });
    x.drawImage(foto, 0, 0, NP, NP);
    base = x.getImageData(0, 0, NP, NP);
    var mc = document.createElement('canvas'); mc.width = NP; mc.height = NP;
    var mx = mc.getContext('2d', { willReadFrequently: true });
    var k = 0.97;
    mx.drawImage(masc, 154, 930, Math.round(masc.naturalWidth * k), Math.round(masc.naturalHeight * k));
    var md = mx.getImageData(0, 0, NP, NP).data;
    /* cantos do mouse pad na foto (topo, direita, frente, esquerda), um pouco para fora por causa dos cantos arredondados */
    var C = D.cantos.map(function (p) { return [p[0], p[1]]; }), cx = 0, cy = 0, i;
    for (i = 0; i < 4; i++) { cx += C[i][0] / 4; cy += C[i][1] / 4; }
    for (i = 0; i < 4; i++) { C[i] = [cx + (C[i][0] - cx) * 1.03, cy + (C[i][1] - cy) * 1.03]; }
    hm = homog(C, [[0, 0], [W - 1, 0], [W - 1, H - 1], [0, H - 1]]);
    /* claridade de referência do mouse pad branco (percentil 93) */
    var ls = [], j, L;
    for (i = 0; i < NP * NP; i += 7) {
      if (md[i * 4 + 3] > 130) { j = i * 4; ls.push(0.299 * base.data[j] + 0.587 * base.data[j + 1] + 0.114 * base.data[j + 2]); }
    }
    ls.sort(function (a, b) { return a - b; });
    var p93 = ls.length ? Math.max(120, ls[Math.floor(ls.length * 0.93)]) : 235;
    /* borda branca que não existe: pixels claros e sem cor até 7 px para fora da máscara também recebem a arte */
    var R = 7, cov = new Uint8Array(NP * NP), dil = new Uint8Array(NP * NP), tmp = new Uint8Array(NP * NP), y, a, xx;
    for (i = 0; i < NP * NP; i++) { if (md[i * 4 + 3] > 8) { cov[i] = 1; } }
    for (y = 880; y < 1480; y++) {
      for (x2 = 100; x2 < 1500; x2++) {
        var v = 0;
        for (a = -R; a <= R; a++) { xx = x2 + a; if (xx >= 0 && xx < NP && cov[y * NP + xx]) { v = 1; break; } }
        tmp[y * NP + x2] = v;
      }
    }
    for (y = 880; y < 1480; y++) {
      for (var x3 = 100; x3 < 1500; x3++) {
        var v2 = 0;
        for (a = -R; a <= R; a++) { var yy = y + a; if (yy >= 0 && yy < NP && tmp[yy * NP + x3]) { v2 = 1; break; } }
        dil[y * NP + x3] = v2;
      }
    }
    var idx = [], U = [], V = [], AL = [], SB = [], FX = [], px, py, w, al, mxv, mnv, sat, li;
    for (py = 880; py < 1480; py++) {
      for (px = 100; px < 1500; px++) {
        i = py * NP + px; j = i * 4; al = 0; var fx = 1;
        if (cov[i] || dil[i]) {
          al = cov[i] ? md[j + 3] / 255 : 0;
          if (al < 0.98) {
            mxv = Math.max(base.data[j], base.data[j + 1], base.data[j + 2]); mnv = Math.min(base.data[j], base.data[j + 1], base.data[j + 2]);
            sat = mxv > 0 ? (mxv - mnv) / mxv : 0; li = (mxv + mnv) / 2;
            if (li > 75 && sat < 0.3) { al = 1; fx = 0.82; }
          }
        }
        if (al <= 0) { continue; }
        w = hm[6] * px + hm[7] * py + 1;
        L = Math.min(255, (0.299 * base.data[j] + 0.587 * base.data[j + 1] + 0.114 * base.data[j + 2]) * 255 / p93);
        idx.push(j); U.push((hm[0] * px + hm[1] * py + hm[2]) / w); V.push((hm[3] * px + hm[4] * py + hm[5]) / w);
        AL.push(al); SB.push(255 - L); FX.push(fx);
      }
    }
    ent = { n: idx.length, idx: Int32Array.from(idx), U: Float32Array.from(U), V: Float32Array.from(V), AL: Float32Array.from(AL), SB: Float32Array.from(SB), FX: Float32Array.from(FX) };
    outImg = ctx.createImageData(NP, NP);
    outImg.data.set(base.data);
    ready = true;
    desenha();
  }
  var x2;

  /* ---- arte plana (o que vai para a gráfica) ---- */
  function luzMedia(c2, x, y, w, h) {
    var d = c2.getImageData(Math.max(0, Math.round(x)), Math.max(0, Math.round(y)), Math.max(1, Math.round(w)), Math.max(1, Math.round(h))).data, s = 0, n = 0, i;
    for (i = 0; i < d.length; i += 16) { s += 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]; n++; }
    return n ? s / n : 128;
  }
  function logoImg(escuro) {
    var v = S.logo.variant;
    if (S.logo.file) { return S.logo.img; }
    if (v !== 'auto' && logos[v]) { return logos[v]; }
    return escuro ? (logos.ce || logos.branco || logos.cor || logos.vb || logos.v) : (logos.cor || logos.branco || logos.v || logos.vb);
  }
  /* ícones simples (WhatsApp e Instagram) desenhados com linhas, na cor do texto */
  function desenhaIcone(c2, k, x, y, s, cor) {
    var cx = x + s / 2, r;
    c2.save(); c2.strokeStyle = cor; c2.fillStyle = cor; c2.lineWidth = s * 0.1; c2.lineCap = 'round'; c2.lineJoin = 'round';
    if (k === 'wa') {
      /* mesmo ícone da bolsa e do kit: balão com o rabinho embaixo à esquerda e o telefone cheio dentro */
      var u = s * 1.1 / 100, g = c2;
      g.translate(cx, y); g.lineWidth = 8 * u;
      g.beginPath(); g.arc(0, 0, 40 * u, Math.PI * 0.80, Math.PI * 0.66 + Math.PI * 2, false); g.lineTo(-43 * u, 44 * u); g.closePath(); g.stroke();
      g.beginPath(); g.moveTo(-17 * u, -23 * u); g.bezierCurveTo(-23 * u, -22 * u, -27 * u, -15 * u, -25 * u, -7 * u); g.bezierCurveTo(-21 * u, 9 * u, -9 * u, 21 * u, 7 * u, 25 * u); g.bezierCurveTo(15 * u, 27 * u, 22 * u, 23 * u, 23 * u, 17 * u);
      g.lineTo(24 * u, 12 * u); g.bezierCurveTo(24 * u, 10 * u, 23 * u, 8 * u, 21 * u, 7 * u); g.lineTo(12 * u, 3 * u); g.bezierCurveTo(10 * u, 2 * u, 8 * u, 3 * u, 7 * u, 4 * u); g.lineTo(3 * u, 9 * u);
      g.bezierCurveTo(-5 * u, 5 * u, -11 * u, -1 * u, -15 * u, -9 * u); g.lineTo(-10 * u, -13 * u); g.bezierCurveTo(-9 * u, -14 * u, -8 * u, -16 * u, -9 * u, -18 * u); g.lineTo(-13 * u, -27 * u); g.bezierCurveTo(-14 * u, -28 * u, -15 * u, -29 * u, -17 * u, -23 * u);
      g.closePath(); g.fill();
    } else {
      var q = s * 0.84, x0 = x + (s - q) / 2, y0 = y - q / 2, rr = q * 0.28;
      c2.beginPath(); c2.moveTo(x0 + rr, y0); c2.lineTo(x0 + q - rr, y0); c2.arcTo(x0 + q, y0, x0 + q, y0 + rr, rr); c2.lineTo(x0 + q, y0 + q - rr); c2.arcTo(x0 + q, y0 + q, x0 + q - rr, y0 + q, rr);
      c2.lineTo(x0 + rr, y0 + q); c2.arcTo(x0, y0 + q, x0, y0 + q - rr, rr); c2.lineTo(x0, y0 + rr); c2.arcTo(x0, y0, x0 + rr, y0, rr); c2.closePath(); c2.stroke();
      c2.beginPath(); c2.arc(cx, y, q * 0.2, 0, Math.PI * 2); c2.stroke();
      c2.beginPath(); c2.arc(x0 + q * 0.78, y0 + q * 0.22, q * 0.05, 0, Math.PI * 2); c2.fill();
    }
    c2.restore();
  }
  function compoe(c2) {
    var b = S.bg, i, k, dw, dh;
    c2.save();
    c2.clearRect(0, 0, W, H);
    if (b.type === 'cor' || !b.img) {
      c2.fillStyle = b.cor; c2.fillRect(0, 0, W, H);
    } else {
      var iw = b.img.naturalWidth, ih = b.img.naturalHeight;
      k = Math.max(W / iw, H / ih); dw = iw * k; dh = ih * k;
      c2.drawImage(b.img, (W - dw) / 2, (H - dh) / 2, dw, dh);
    }
    boxes = {};
    var lg = S.logo, ct = S.cont;
    var im = null, lw = 0, lh = 0, escuro;
    if (lg.img || logos.cor || logos.branco || logos.v || logos.vb) {
      escuro = luzMedia(c2, lg.x * W - lg.w * W / 2, lg.y * H - lg.w * H / 4, lg.w * W, lg.w * H / 2) < 150;
      im = lg.img && lg.file ? lg.img : logoImg(escuro);
    }
    if (im) {
      lw = lg.w * W; lh = lw * im.naturalHeight / im.naturalWidth;
      c2.save(); c2.translate(lg.x * W, lg.y * H); c2.rotate(lg.rot * Math.PI / 180);
      c2.drawImage(im, -lw / 2, -lh / 2, lw, lh); c2.restore();
      boxes.logo = { cx: lg.x * W, cy: lg.y * H, hw: lw / 2, hh: lh / 2, rot: lg.rot * Math.PI / 180 };
    }
    /* telefone e Instagram: bloco separado do logo, na mesma linha (como na bolsa), com o ícone de cada um */
    var tel = (S.tel || '').trim(), ig = (S.ig || '').trim(), itens = [];
    if (tel) { itens.push({ k: 'wa', t: tel }); }
    if (ig) { itens.push({ k: 'ig', t: ig.charAt(0) === '@' ? ig : '@' + ig }); }
    if (itens.length) {
      var fs = Math.max(22, ct.w * W * 0.075), ic = fs * 1.05, gi = fs * 0.35, gp = fs * 1.4, tw = 0, i2;
      c2.font = '700 ' + fs + 'px Arial, Helvetica, sans-serif';
      for (i2 = 0; i2 < itens.length; i2++) { itens[i2].w = ic + gi + c2.measureText(itens[i2].t).width; tw += itens[i2].w + (i2 ? gp : 0); }
      var esc2 = luzMedia(c2, ct.x * W - tw / 2, ct.y * H - fs * 0.7, tw, fs * 1.4) < 150, cor2 = S.ccor || (esc2 ? '#FFFFFF' : '#111111'), xx0 = -tw / 2;
      c2.save(); c2.translate(ct.x * W, ct.y * H); c2.rotate(ct.rot * Math.PI / 180);
      c2.font = '700 ' + fs + 'px Arial, Helvetica, sans-serif'; c2.textAlign = 'left'; c2.textBaseline = 'middle'; c2.fillStyle = cor2;
      for (i2 = 0; i2 < itens.length; i2++) {
        desenhaIcone(c2, itens[i2].k, xx0, 0, ic, cor2);
        c2.fillText(itens[i2].t, xx0 + ic + gi, 0 + fs * 0.04);
        xx0 += itens[i2].w + gp;
      }
      c2.restore();
      boxes.cont = { cx: ct.x * W, cy: ct.y * H, hw: tw / 2, hh: fs * 0.7, rot: ct.rot * Math.PI / 180 };
    }
    c2.restore();
  }
  var art = document.createElement('canvas'); art.width = W; art.height = H;
  var actx = art.getContext('2d', { willReadFrequently: true });

  /* ---- prévia na foto (perspectiva + sombra do tecido) ---- */
  function desenha() {
    if (!ready) { return; }
    compoe(actx);
    var ad = actx.getImageData(0, 0, W, H).data, o = outImg.data, b = base.data;
    var n = ent.n, idx = ent.idx, U = ent.U, V = ent.V, AL = ent.AL, SB = ent.SB, FX = ent.FX;
    var e, j, u, v, x0, y0, fx, fy, p, q, r, g, bl, a1, a2, a3, a4, sb, al, W1 = W - 1, H1 = H - 1;
    for (e = 0; e < n; e++) {
      j = idx[e]; u = U[e]; v = V[e];
      if (u < 0) { u = 0; } else if (u > W1) { u = W1; }
      if (v < 0) { v = 0; } else if (v > H1) { v = H1; }
      x0 = u | 0; y0 = v | 0; if (x0 >= W1) { x0 = W1 - 1; } if (y0 >= H1) { y0 = H1 - 1; }
      fx = u - x0; fy = v - y0;
      p = (y0 * W + x0) * 4; q = p + W * 4;
      a1 = (1 - fx) * (1 - fy); a2 = fx * (1 - fy); a3 = (1 - fx) * fy; a4 = fx * fy;
      r = ad[p] * a1 + ad[p + 4] * a2 + ad[q] * a3 + ad[q + 4] * a4;
      g = ad[p + 1] * a1 + ad[p + 5] * a2 + ad[q + 1] * a3 + ad[q + 5] * a4;
      bl = ad[p + 2] * a1 + ad[p + 6] * a2 + ad[q + 2] * a3 + ad[q + 6] * a4;
      sb = SB[e]; al = AL[e]; fx = FX[e];
      r = Math.max(0, r * fx - sb); g = Math.max(0, g * fx - sb); bl = Math.max(0, bl * fx - sb);
      o[j] = b[j] + (r - b[j]) * al; o[j + 1] = b[j + 1] + (g - b[j + 1]) * al; o[j + 2] = b[j + 2] + (bl - b[j + 2]) * al; o[j + 3] = 255;
    }
    ctx.putImageData(outImg, 0, 0);
  }
  function pede() { if (!raf) { raf = requestAnimationFrame(function () { raf = 0; desenha(); }); } }

  /* ---- mouse / toque: arrastar o logo ---- */
  var drag = null;
  function ptFoto(ev) {
    var r = cv.getBoundingClientRect();
    return { x: (ev.clientX - r.left) * NP / r.width, y: (ev.clientY - r.top) * NP / r.height };
  }
  function acerta(k, u, v) {
    var bx = boxes[k];
    if (!bx) { return false; }
    var dx = u - bx.cx, dy = v - bx.cy, c = Math.cos(-bx.rot), s = Math.sin(-bx.rot), lx = dx * c - dy * s, ly = dx * s + dy * c;
    return Math.abs(lx) <= bx.hw * 1.05 + 10 && Math.abs(ly) <= bx.hh * 1.05 + 10;
  }
  function abreSecao(sec) {
    [].forEach.call(root.querySelectorAll('.dcmpa-sec'), function (x) { x.classList.remove('on'); x.querySelector('.dcmpa-sh').setAttribute('aria-expanded', 'false'); });
    if (sec) { sec.classList.add('on'); sec.querySelector('.dcmpa-sh').setAttribute('aria-expanded', 'true'); }
  }
  function seleciona(k, abrir) {
    S.sel = k;
    $('dcmpa-size-' + k).value = Math.round(S[k].w * 100); $('dcmpa-rot-' + k).value = Math.round(S[k].rot);
    if (abrir) { abreSecao(root.querySelector('.dcmpa-sec[data-k="' + k + '"]')); }
  }
  cv.addEventListener('pointerdown', function (ev) {
    if (!ready) { return; }
    var p = ptFoto(ev), a = toArt(p.x, p.y);
    if (a.u < -30 || a.u > W + 30 || a.v < -30 || a.v > H + 30) { return; }
    if (acerta('cont', a.u, a.v)) { seleciona('cont', true); } else if (acerta('logo', a.u, a.v)) { seleciona('logo', true); }
    else { var it = S[S.sel]; it.x = Math.max(0, Math.min(1, a.u / W)); it.y = Math.max(0, Math.min(1, a.v / H)); }
    var it2 = S[S.sel];
    drag = { du: it2.x * W - a.u, dv: it2.y * H - a.v };
    cv.setPointerCapture(ev.pointerId); ev.preventDefault(); pede();
  });
  cv.addEventListener('pointermove', function (ev) {
    if (!drag) { return; }
    var p = ptFoto(ev), a = toArt(p.x, p.y), it = S[S.sel];
    it.x = Math.max(0, Math.min(1, (a.u + drag.du) / W)); it.y = Math.max(0, Math.min(1, (a.v + drag.dv) / H));
    pede();
  });
  function solta() { drag = null; }
  cv.addEventListener('pointerup', solta); cv.addEventListener('pointercancel', solta);
  cv.addEventListener('wheel', function (ev) {
    var p = ptFoto(ev), a = toArt(p.x, p.y), k = acerta('cont', a.u, a.v) ? 'cont' : (acerta('logo', a.u, a.v) ? 'logo' : '');
    if (!k) { return; }
    ev.preventDefault(); seleciona(k, true);
    S[k].w = Math.max(0.08, Math.min(0.9, S[k].w * (ev.deltaY < 0 ? 1.06 : 0.94)));
    $('dcmpa-size-' + k).value = Math.round(S[k].w * 100); pede();
  }, { passive: false });

  /* ---- controles ---- */
  function semAcento(t) { return (t || '').toLowerCase().normalize('NFD').replace(new RegExp('[\\u0300-\\u036f]', 'g'), ''); }
  function marcaArte(el) {
    [].forEach.call(root.querySelectorAll('.dcmpa-t'), function (x) { x.classList.toggle('on', x === el); });
  }
  [].forEach.call(root.querySelectorAll('.dcmpa-t'), function (el) {
    el.addEventListener('click', function () {
      var id = el.getAttribute('data-i');
      load(el.getAttribute('data-u'), function (im) {
        if (!im) { msg('Não consegui abrir essa arte. Tente outra.'); return; }
        S.bg = { type: 'img', img: im, cor: S.bg.cor, file: null }; marcaArte(el); pede();
      });
    });
  });
  $('dcmpa-q').addEventListener('input', function () {
    var q = semAcento(this.value.trim()), n = 0;
    [].forEach.call(root.querySelectorAll('.dcmpa-t'), function (el) {
      var ok = !q || semAcento(el.getAttribute('data-k')).indexOf(q) > -1;
      el.style.display = ok ? '' : 'none'; if (ok) { n++; }
    });
    $('dcmpa-vazio').style.display = n ? 'none' : 'block';
  });
  $('dcmpa-up').addEventListener('change', function () {
    var f = this.files && this.files[0]; if (!f) { return; }
    var u = URL.createObjectURL(f);
    load(u, function (im) {
      if (!im) { msg('Esse arquivo não é uma imagem válida (use JPG, PNG ou WEBP).'); return; }
      S.bg = { type: 'img', img: im, cor: S.bg.cor, file: f }; marcaArte(null); pede();
    });
  });
  $('dcmpa-cor').addEventListener('input', function () { S.bg = { type: 'cor', img: null, cor: this.value, file: null }; marcaArte(null); var hx = $('dcmpa-hex'); if (hx) { hx.value = this.value.toUpperCase(); } pede(); });
  (function () {
    var hx = $('dcmpa-hex'); if (!hx) { return; }
    hx.addEventListener('input', function () {
      var v = hx.value.trim(); if (v && v.charAt(0) !== '#') { v = '#' + v; }
      if (!/^#[0-9a-fA-F]{6}$/.test(v)) { return; }
      var c = $('dcmpa-cor'); c.value = v.toLowerCase(); c.dispatchEvent(new Event('input', { bubbles: true }));
    });
  })();
  $('dcmpa-logo-up').addEventListener('change', function () {
    var f = this.files && this.files[0]; if (!f) { return; }
    var u = URL.createObjectURL(f);
    load(u, function (im) {
      if (!im) { msg('Esse arquivo não é uma imagem válida (use PNG com fundo transparente).'); return; }
      S.logo.img = im; S.logo.file = f; pede();
    });
  });
  /* versões do logo já salvas da escola (as mesmas do painel), como na pasta */
  var ROT = { cor: 'Colorido', branco: 'Branco', ce: 'Colorido p/ fundo escuro', v: 'Vertical colorido', vb: 'Vertical branco', ve: 'Vertical colorido p/ fundo escuro' };
  (function () {
    var box = $('dcmpa-lv'), ks = ['cor', 'branco', 'ce', 'v', 'vb', 've'].filter(function (k) { return D.logos && D.logos[k]; });
    if (!box) { return; }
    if (!ks.length) { box.style.display = 'none'; return; }
    function tile(k, rot, inner) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'dcmpa-lv' + (k === 'auto' ? ' on' : ''); b.setAttribute('data-lv', k);
      b.innerHTML = '<div class="pv">' + inner + '</div><span>' + rot + '</span>';
      b.addEventListener('click', function () {
        S.logo.variant = k; S.logo.file = null;
        [].forEach.call(box.querySelectorAll('.dcmpa-lv'), function (x) { x.classList.toggle('on', x === b); }); pede();
      });
      box.appendChild(b);
    }
    tile('auto', 'Automático', '<i>Auto</i>');
    ks.forEach(function (k) { tile(k, ROT[k], '<img src="' + D.logos[k] + '" alt="">'); });
  })();
  ['logo', 'cont'].forEach(function (k) {
    $('dcmpa-size-' + k).addEventListener('input', function () { S.sel = k; S[k].w = (+this.value) / 100; pede(); });
    $('dcmpa-rot-' + k).addEventListener('input', function () { S.sel = k; S[k].rot = +this.value; pede(); });
    $('dcmpa-center-' + k).addEventListener('click', function () { S.sel = k; S[k].x = 0.5; S[k].y = (k === 'logo') ? 0.4 : 0.8; S[k].rot = 0; $('dcmpa-rot-' + k).value = 0; pede(); });
  });
  $('dcmpa-tel').addEventListener('input', function () { S.tel = this.value; pede(); });
  $('dcmpa-ig').addEventListener('input', function () { S.ig = this.value; pede(); });
  /* cor da letra e do icone do telefone/Instagram (vazio = automatica: branca no fundo escuro, preta no claro) */
  (function () {
    var cc = $('dcmpa-ccor'), ch = $('dcmpa-chex'), ca = $('dcmpa-cauto'); if (!cc || !ch || !ca) { return; }
    function usa(v) { S.ccor = v; ca.classList.toggle('on', !v); pede(); }
    cc.addEventListener('input', function () { ch.value = cc.value.toUpperCase(); usa(ch.value); });
    ch.addEventListener('input', function () { var v = ch.value.trim(); if (v && v.charAt(0) !== '#') { v = '#' + v; } if (/^#[0-9a-fA-F]{6}$/.test(v)) { cc.value = v.toLowerCase(); usa(v.toUpperCase()); } });
    ca.addEventListener('click', function () { ch.value = ''; usa(null); var sw = $('dcmpa-csw'); if (sw) { [].forEach.call(sw.children, function (x) { x.classList.remove('on'); }); } });
    function coresDoLogo(src,cb){/* cores principais do logo da escola (sem o branco e o preto de fundo), para a cor da letra */var im=new Image();im.onload=function(){try{var c=document.createElement('canvas'),n=64;c.width=n;c.height=n;var g=c.getContext('2d');g.drawImage(im,0,0,n,n);var d=g.getImageData(0,0,n,n).data,h={},i,k,r,gg,b;for(i=0;i<d.length;i+=4){if(d[i+3]<160){continue;}r=d[i];gg=d[i+1];b=d[i+2];if(Math.min(r,gg,b)>232||Math.max(r,gg,b)<28){continue;}k=(r>>4)+','+(gg>>4)+','+(b>>4);if(!h[k]){h[k]={n:0,r:0,g:0,b:0};}h[k].n++;h[k].r+=r;h[k].g+=gg;h[k].b+=b;}var L=Object.keys(h).map(function(k){var o=h[k];return [o.n,Math.round(o.r/o.n),Math.round(o.g/o.n),Math.round(o.b/o.n)];}).sort(function(a,b){return b[0]-a[0];}),out=[];L.forEach(function(x){if(out.length>=4||x[0]<6){return;}for(var j=0;j<out.length;j++){var y=out[j];if(Math.abs(x[1]-y[1])+Math.abs(x[2]-y[2])+Math.abs(x[3]-y[3])<90){return;}}out.push(x);});cb(out.map(function(x){return '#'+[x[1],x[2],x[3]].map(function(v){return ('0'+v.toString(16)).slice(-2);}).join('').toUpperCase();}));}catch(e){cb([]);}};im.onerror=function(){cb([]);};im.src=src;}
    function mostraSw(L){var sw=$('dcmpa-csw');if(!sw){return;}L=L.concat(['#FFFFFF','#000000']);sw.innerHTML='';L.forEach(function(h){var b=document.createElement('button');b.type='button';b.title=h;b.setAttribute('aria-label','Cor '+h);b.style.background=h;b.addEventListener('click',function(){var t=ch;t.value=h;t.dispatchEvent(new Event('input',{bubbles:true}));[].forEach.call(sw.children,function(x){x.classList.toggle('on',x===b);});});sw.appendChild(b);});}
    var u0 = D.logos && (D.logos.cor || D.logos.v || D.logos.ce); if (u0) { coresDoLogo(u0, mostraSw); } else { mostraSw([]); }
  })();
  function msg(t, ok) { var m = $('dcmpa-msg'); m.textContent = t || ''; m.className = 'dcmpa-msg' + (ok ? ' ok' : ''); }

  /* ---- sanfona: um passo aberto por vez ---- */
  [].forEach.call(root.querySelectorAll('.dcmpa-sh'), function (h) {
    h.addEventListener('click', function () {
      var sec = h.parentNode, abrir = !sec.classList.contains('on');
      abreSecao(abrir ? sec : null);
      if (abrir && sec.getAttribute('data-k')) { S.sel = sec.getAttribute('data-k'); }
    });
  });

  /* ---- salvar a arte e liberar o botão do carrinho ---- */
  function blob(c, tipo, q) { return new Promise(function (res) { c.toBlob(res, tipo, q); }); }
  $('dcmpa-done').addEventListener('click', function () {
    var bt = this;
    if (!D.logado) { msg('Entre na sua conta para continuar.'); if (D.login) { location.href = D.login; } return; }
    bt.disabled = true; msg('Salvando a arte…', true);
    compoe(actx);
    var pv = document.createElement('canvas'); pv.width = 1200; pv.height = 1200;
    desenha(); pv.getContext('2d').drawImage(cv, 0, 0, 1200, 1200);
    Promise.all([blob(art, 'image/png'), blob(pv, 'image/jpeg', 0.9)]).then(function (r) {
      var fd = new FormData();
      fd.append('action', 'dcmpa_salvar'); fd.append('n', D.nonce);
      fd.append('arte', r[0], 'arte.png'); fd.append('previa', r[1], 'previa.jpg');
      if (S.bg.file) { fd.append('fundo', S.bg.file, S.bg.file.name); }
      if (S.logo.file) { fd.append('logo_env', S.logo.file, S.logo.file.name); }
      fd.append('contatos', [S.tel, S.ig].filter(Boolean).join(' | '));
      return fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (x) { return x.json(); });
    }).then(function (j) {
      bt.disabled = false;
      if (!j || !j.success) { msg((j && j.data && j.data.msg) || 'Não foi possível salvar a arte. Tente de novo.'); return; }
      ['arte', 'previa', 'fundo', 'logo'].forEach(function (k) { var i = $('dcmpa_' + k); if (i) { i.value = j.data[k] || ''; } });
      var ct = $('dcmpa_contatos'); if (ct) { ct.value = [S.tel, S.ig].filter(Boolean).join(' | '); }
      msg('Arte salva! Colocando no carrinho…', true); bt.disabled = true;
      var f = document.querySelector('form.cart'); if (!f) { bt.disabled = false; msg('Não encontrei o formulário de compra. Recarregue a página.'); return; }
      var sb = f.querySelector('.single_add_to_cart_button') || f.querySelector('[type=submit]'), fd2 = new FormData(f);
      if (sb && sb.name && !fd2.has(sb.name)) { fd2.append(sb.name, sb.value); }
      if (!fd2.has('add-to-cart')) { fd2.append('add-to-cart', D.pid); }
      fetch(f.getAttribute('action') || location.href, { method: 'POST', body: fd2, credentials: 'same-origin' })
        .then(function () { location.href = D.carrinho || '/carrinho/'; })
        .catch(function () { bt.disabled = false; msg('Falha de conexão. Tente de novo.'); });
    }).catch(function () { bt.disabled = false; msg('Falha de conexão. Tente de novo.'); });
  });

  /* ---- carrega foto, máscara e logo da escola ---- */
  var falta = 2;
  var fo = null, mk = null;
  function fim() { if (--falta === 0) { if (fo && mk) { prepara(fo, mk); } else { msg('Não consegui carregar a foto do mouse pad. Recarregue a página.'); } } }
  load(D.foto, function (im) { fo = im; fim(); });
  load(D.masc, function (im) { mk = im; fim(); });
  ['cor', 'branco', 'ce', 'v', 'vb', 've'].forEach(function (k) {
    if (D.logos && D.logos[k]) { load(D.logos[k], function (im) { if (im) { logos[k] = im; pede(); } }); }
  });
  /* abre já com a primeira arte (a pessoa vê o efeito logo de cara) */
  var t0 = root.querySelector('.dcmpa-t');
  if (t0) { t0.click(); }

  /* ---- compra igual ao kit: a tabela de quantidades vira botões (quantidade + preço por unidade) ---- */
  (function () {
    var tb = document.querySelector('.dcprice-table'); if (!tb) { return; }
    var ch = $('dcmpa-qch'); if (!ch) { return; }
    tb.style.display = 'none';
    var rs = tb.querySelectorAll('input[name="dcprice_qty"]'), bt = $('dcmpa-done'), tot = $('dcmpa-tot');
    function un(q) { var u = tb.querySelector('.dcprice-cell-unit[data-qty="' + q + '"]'); return u ? u.textContent.trim() : ''; }
    function rot() {
      [].forEach.call(ch.children, function (b) {
        var q = b.getAttribute('data-q'), t2 = un(q), h = '<b>' + q + ' unid.</b>' + (t2 ? t2 + '/un.' : '');
        if (b.innerHTML !== h) { b.innerHTML = h; }
      });
      var r = tb.querySelector('input[name="dcprice_qty"]:checked'), bg = document.querySelector('.dcprice-big-total');
      if (r) {
        var q2 = r.value, tt = bg ? bg.textContent.trim() : '';
        var h2 = q2 + ' unid. × ' + un(q2) + (tt ? ' = <b>' + tt + '</b>' : '');
        if (tot && tot.innerHTML !== h2) { tot.innerHTML = h2; }
        var vt = $('dcmpa-vt'); if (vt && vt.innerHTML !== h2) { vt.innerHTML = h2; }
        if (bt && !bt.disabled) { bt.textContent = 'Pedir ' + q2 + ' unidades'; }
      }
    }
    function marca() { [].forEach.call(rs, function (r, i) { ch.children[i].classList.toggle('on', r.checked); }); rot(); }
    [].forEach.call(rs, function (r) {
      var b = document.createElement('button'); b.type = 'button'; b.setAttribute('data-q', r.value);
      b.addEventListener('click', function () { r.click(); marca(); });
      ch.appendChild(b); r.addEventListener('change', marca);
    });
    marca();
    new MutationObserver(rot).observe(tb, { subtree: true, childList: true, characterData: true });
    var bg2 = document.querySelector('.dcprice-big-total'); if (bg2) { new MutationObserver(rot).observe(bg2, { subtree: true, childList: true, characterData: true }); }
  })();
})();
