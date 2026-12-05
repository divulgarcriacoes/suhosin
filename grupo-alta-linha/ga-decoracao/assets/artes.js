/* Artes para redes sociais: o vendedor escolhe o produto, a arte sai com os dados dele (nome, WhatsApp, QR code) e a legenda pronta. Tudo no navegador. */
(function () {
  var G = window.GAR; if (!G) return;
  var $ = function (i) { return document.getElementById(i); };
  var P = G.prods, S = G.v;
  var FMT = { story: [1080, 1920], feed: [1080, 1350], quad: [1080, 1080] };
  var EST = {
    escuro: { bg: "#39393B", tx: "#FFFFFF", ac: "#E8481F", pn: "#FFFFFF", sub: "#D9D9D9" },
    claro: { bg: "#F7F3EC", tx: "#141414", ac: "#B71C22", pn: "#FFFFFF", sub: "#6b6560" },
    vermelho: { bg: "#B71C22", tx: "#FFFFFF", ac: "#F5C542", pn: "#8f1318", sub: "#f3d0d1" }
  };
  var cur = null, imgs = {}, legEditada = false, tmr = 0, busy = 0;
  var cv = $("gar-cv"), g = cv.getContext("2d");

  function esc(s) { var d = document.createElement("div"); d.textContent = s == null ? "" : s; return d.innerHTML; }
  function load(u) {
    return new Promise(function (r) {
      if (!u) return r(null);
      if (imgs[u]) return r(imgs[u]);
      var i = new Image(); i.crossOrigin = "anonymous";
      i.onload = function () { imgs[u] = i; r(i); };
      i.onerror = function () { r(null); };
      i.src = u;
    });
  }
  function rr(x, y, w, h, r) { g.beginPath(); g.moveTo(x + r, y); g.arcTo(x + w, y, x + w, y + h, r); g.arcTo(x + w, y + h, x, y + h, r); g.arcTo(x, y + h, x, y, r); g.arcTo(x, y, x + w, y, r); g.closePath(); }
  function linhas(t, w, max) {
    var ws = String(t).split(/\s+/), out = [], l = "";
    for (var i = 0; i < ws.length; i++) {
      var tt = l ? l + " " + ws[i] : ws[i];
      if (g.measureText(tt).width > w && l) { out.push(l); l = ws[i]; } else l = tt;
    }
    if (l) out.push(l);
    if (out.length > max) {
      out = out.slice(0, max); var u = out[max - 1];
      while (u.length > 1 && g.measureText(u + "…").width > w) u = u.slice(0, -1);
      out[max - 1] = u + "…";
    }
    return out;
  }
  function ajusta(t, fam, w, ini, min, peso) {
    var f = ini; g.font = (peso || "") + f + "px " + fam;
    while (f > min && g.measureText(t).width > w) { f -= 2; g.font = (peso || "") + f + "px " + fam; }
    return f;
  }
  function cover(im, x, y, w, h) {
    var s = Math.max(w / im.width, h / im.height), dw = im.width * s, dh = im.height * s;
    g.drawImage(im, x + (w - dw) / 2, y + (h - dh) / 2, dw, dh);
  }
  function contain(im, x, y, w, h) {
    var s = Math.min(w / im.width, h / im.height), dw = im.width * s, dh = im.height * s;
    g.drawImage(im, x + (w - dw) / 2, y + (h - dh) / 2, dw, dh);
  }
  function destinoQR() {
    var nome = cur ? cur.n : "";
    if ($("gar-qd").value === "whats" && S.wa) return S.wa + encodeURIComponent("Olá! Vi o produto " + nome + " e quero saber mais.");
    return S.loja;
  }
  function desenhaQR(x, y, tam, cor, semFundo) {
    var url = destinoQR(); if (!url || typeof qrcode === "undefined") return false;
    var q = qrcode(0, "M"); q.addData(url); q.make();
    var n = q.getModuleCount();
    if (!semFundo) { g.fillStyle = "#FFFFFF"; rr(x, y, tam, tam, 18); g.fill(); }
    var ic = Math.max(2, Math.floor(tam * 0.88 / n)), off = Math.round((tam - ic * n) / 2);
    g.fillStyle = cor;
    for (var r = 0; r < n; r++) for (var k = 0; k < n; k++) if (q.isDark(r, k)) g.fillRect(x + off + k * ic, y + off + r * ic, ic, ic);
    return true;
  }

  /* logo na cor certa para o fundo: se o logo tem fundo transparente, vira branco no escuro e escuro no claro */
  function logoPara(im, escuro, modo) {
    try {
      if (modo === "campanha") return im;
      var c = document.createElement("canvas"), w = Math.min(im.width, 600), h = Math.round(im.height * w / im.width); c.width = w; c.height = h;
      var x = c.getContext("2d"); x.drawImage(im, 0, 0, w, h);
      var d = x.getImageData(0, 0, w, h).data, n = 0, soma = 0, opaco = 0;
      for (var i = 0; i < d.length; i += 4) { if (d[i + 3] > 40) { n++; soma += (d[i] * 0.3 + d[i + 1] * 0.59 + d[i + 2] * 0.11); } if (d[i + 3] > 240) opaco++; }
      if (modo === "branco" || modo === "preto") { if (!n) return im; x.globalCompositeOperation = "source-in"; x.fillStyle = modo === "branco" ? "#FFFFFF" : "#141414"; x.fillRect(0, 0, w, h); return c; }
      if (!n || opaco / (w * h) > 0.85) return im; /* tem fundo proprio: usa como esta */
      var lum = soma / n; if (escuro ? lum > 150 : lum < 110) return im;
      x.globalCompositeOperation = "source-in"; x.fillStyle = escuro ? "#FFFFFF" : "#141414"; x.fillRect(0, 0, w, h);
      return c;
    } catch (e) { return im; }
  }
  function w(t) { return g.measureText(t).width; }
  function hex(h) { h = String(h || "#0a0a0a").replace("#", ""); if (h.length === 3) h = h.replace(/(.)/g, "$1$1"); var n = parseInt(h, 16); if (isNaN(n)) n = 0x0a0a0a; return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; }
  /* onde esta o produto na foto: janela do corte (cover) que pega a regiao mais "cheia de detalhe" */
  var focos = {};
  function foco(il, W, H) {
    var key = il.src + W + "x" + H; if (focos[key]) return focos[key];
    var res = { x: 0.5, y: 0.5 };
    try {
      var sc = Math.max(W / il.width, H / il.height), vw = W / (il.width * sc), vh = H / (il.height * sc), n = 64, hh = Math.max(8, Math.round(n * il.height / il.width));
      var c = document.createElement("canvas"); c.width = n; c.height = hh; var x = c.getContext("2d"); x.drawImage(il, 0, 0, n, hh);
      var d = x.getImageData(0, 0, n, hh).data, lum = function (i, j) { var o = (j * n + i) * 4; return d[o] * 0.3 + d[o + 1] * 0.59 + d[o + 2] * 0.11; };
      var col = new Array(n).fill(0), row = new Array(hh).fill(0);
      for (var j = 1; j < hh; j++) for (var i = 1; i < n; i++) { var gx = Math.abs(lum(i, j) - lum(i - 1, j)), gy = Math.abs(lum(i, j) - lum(i, j - 1)); col[i] += gx + gy; row[j] += gx + gy; }
      var best = function (arr, frac) {
        var len = arr.length, win = Math.max(1, Math.round(len * frac)); if (win >= len) return 0.5;
        var tot = 0, i; for (i = 0; i < win; i++) tot += arr[i]; var bs = tot, bi = 0;
        for (i = win; i < len; i++) { tot += arr[i] - arr[i - win]; if (tot > bs) { bs = tot; bi = i - win + 1; } }
        return bi / (len - win);
      };
      if (vw < 0.999) res.x = best(col, vw); if (vh < 0.999) res.y = best(row, vh);
    } catch (e) { }
    return focos[key] = res;
  }
  function coverF(im, x, y, w0, h0, fx, fy) {
    var sc = Math.max(w0 / im.width, h0 / im.height), dw = im.width * sc, dh = im.height * sc;
    g.drawImage(im, x - (dw - w0) * fx, y - (dh - h0) * fy, dw, dh);
  }

  /* ---- itens soltos: cada um pode ser arrastado e redimensionado ---- */
  var bgImg = null, bgUrl = "", bgCustom = false, texC = {}, lcImg = null, A = { il: null, ilogo: null, ifoto: null }, off = {}, boxes = [], sel = null, drag = null, fcache = {};
  var NOMES = { p1: "Produto 1", p2: "Produto 2", p3: "Produto 3",  logo: "Logo", cat: "Categoria", foto: "Foto do produto", titulo: "Nome do produto", preco: "Preço", vend: "Foto, nome e cargo", fone: "Telefone", end: "Endereço", qr: "QR code" };
  function O(id) { var k = $("gar-f").value; off[k] = off[k] || {}; return off[k][id] = off[k][id] || { x: 0, y: 0, s: 1 }; }
  function el(id, bx, by, bw, bh, fn) {
    var o = O(id), cx = bx + bw / 2, cy = by + bh / 2;
    if (o.h) return; /* item excluido */
    g.save(); g.translate(cx + o.x, cy + o.y); g.scale(o.s, o.s); g.translate(-cx, -cy); fn(); g.restore();
    boxes.push({ id: id, x: cx + o.x - bw * o.s / 2, y: cy + o.y - bh * o.s / 2, w: bw * o.s, h: bh * o.s });
  }
  /* foto como fundo da arte inteira, sem cortar o produto: fundo desfocado + foto inteira com bordas suaves */
  function fotoFundo(il, W, H) {
    g.save(); if ("filter" in g) g.filter = "blur(30px) brightness(.85)"; cover(il, -80, -80, W + 160, H + 160); g.restore();
  }
  function fotoCheiaPlano(il, W, H, topo, ty) {
    var asp = il.width / il.height; if (Math.abs(asp - W / H) < 0.12) return { cover: true, x: 0, y: 0, w: W, h: H };
    var y0 = Math.max(0, topo - 70), avail = ty - 10 - y0, sc = Math.min(W / il.width, avail / il.height), dw = Math.round(il.width * sc), dh = Math.round(il.height * sc);
    return { cover: false, x: Math.round((W - dw) / 2), y: Math.round(y0 + (avail - dh) / 2), w: dw, h: dh };
  }
  function fotoSuave(il, dw, dh) {
    var key = il.src + dw + "x" + dh; if (fcache[key]) return fcache[key];
    var oc = document.createElement("canvas"); oc.width = dw; oc.height = dh; var o = oc.getContext("2d"); o.drawImage(il, 0, 0, dw, dh); o.globalCompositeOperation = "destination-in";
    var fx = Math.min(70, dw * 0.08) / dw, fy = Math.min(70, dh * 0.08) / dh, gh = o.createLinearGradient(0, 0, dw, 0), gv = o.createLinearGradient(0, 0, 0, dh);
    gh.addColorStop(0, "rgba(0,0,0,0)"); gh.addColorStop(fx, "#000"); gh.addColorStop(1 - fx, "#000"); gh.addColorStop(1, "rgba(0,0,0,0)");
    gv.addColorStop(0, "rgba(0,0,0,0)"); gv.addColorStop(fy, "#000"); gv.addColorStop(1 - fy, "#000"); gv.addColorStop(1, "rgba(0,0,0,0)");
    o.fillStyle = gh; o.fillRect(0, 0, dw, dh); o.fillStyle = gv; o.fillRect(0, 0, dw, dh);
    return fcache[key] = oc;
  }

  /* uma linha (cartao branco) de produto quando a arte tem varios produtos */
  function linhaProd(it, x, y, w0, h0, i, k, FT, FB, e) {
    el("p" + (i + 1), x, y, w0, h0, function () {
      g.save(); rr(x, y, w0, h0, 34); g.clip(); g.fillStyle = "#FFFFFF"; g.fillRect(x, y, w0, h0);
      var pw = Math.round(w0 * 0.46), mg2 = Math.round(h0 * 0.05);
      if (it.im) contain(it.im, x + mg2, y + mg2, pw - mg2, h0 - mg2 * 2);
      var tx = x + pw + 8, tw = w0 - pw - 36, fs2 = Math.round(80 * k), tl2;
      for (;;) { g.font = fs2 + "px " + FT; tl2 = linhas(String(it.n).toUpperCase(), tw, 3); if ((tl2.length <= 3 && fs2 * tl2.length * 1.02 <= h0 * (it.d ? 0.36 : 0.46)) || fs2 <= 30) break; fs2 -= 3; }
      g.fillStyle = "#1d1d1f"; g.textAlign = "left"; var yy2 = y + h0 * 0.12 + fs2 * 0.86; for (var q = 0; q < tl2.length; q++) g.fillText(tl2[q], tx, yy2 + q * fs2 * 1.02);
      if ($("gar-pr").checked && it.p) {
        var pf2 = Math.round(76 * k); for (;;) { g.font = pf2 + "px " + FT; if (w(it.p) <= tw || pf2 <= 28) break; pf2 -= 3; }
        var by2 = y + h0 - h0 * 0.12; g.fillStyle = e.ac; g.fillText(it.p, tx, by2);
        if (it.d) { var df2 = Math.round(pf2 * 0.55); g.font = df2 + "px " + FT; var dt2 = "de " + it.d, dw2 = w(dt2); g.fillStyle = "#8a8580"; g.fillText(dt2, tx, by2 - pf2 * 0.95); g.fillRect(tx, by2 - pf2 * 0.95 - df2 * 0.3, dw2, 3); }
      }
      g.restore();
    });
  }
  /* texturas iguais as do catalogo: grao e madeira */
  function textura(tp, W, H, escuro) {
    if (tp === "grao") {
      var key = "g" + escuro; if (!texC[key]) { var c = document.createElement("canvas"); c.width = c.height = 256; var x = c.getContext("2d"), d = x.createImageData(256, 256), cc = escuro ? 255 : 0; for (var i = 0; i < d.data.length; i += 4) { d.data[i] = d.data[i + 1] = d.data[i + 2] = cc; d.data[i + 3] = Math.random() * (escuro ? 34 : 26); } x.putImageData(d, 0, 0); texC[key] = c; }
      g.fillStyle = g.createPattern(texC[key], "repeat"); g.fillRect(0, 0, W, H);
    } else if (tp === "madeira") {
      for (var px = 0; px < W; px += 24) { g.fillStyle = escuro ? "rgba(255,255,255,.06)" : "rgba(0,0,0,.035)"; g.fillRect(px, 0, 2, H); g.fillStyle = escuro ? "rgba(0,0,0,.10)" : "rgba(0,0,0,.06)"; g.fillRect(px + 9, 0, 1, H); }
    }
  }
  function render() {
    if (!cur) return;
    var il = A.il, ilogo = A.ilogo, ifoto = A.ifoto; boxes = [];
    var fm = $("gar-f").value, f = FMT[fm], W = f[0], H = f[1], es = $("gar-e").value, e = EST[es], escuro = es !== "claro";
    var exs = A.ex || [], multi = exs.length > 0, full = $("gar-fd").value === "foto" && !!il && !multi; if (full) { es = "escuro"; e = EST.escuro; escuro = true; }
    var dgI = Math.max(0, Math.min(100, parseInt($("gar-dg").value, 10) || 0)) / 100, dgC = hex($("gar-dc").value);
    if (full && dgI > 0.4 && (dgC[0] * 0.3 + dgC[1] * 0.59 + dgC[2] * 0.11) > 170) { e = EST.claro; escuro = false; } /* degradê claro: letras escuras */
    if (!full) {
      if (bgImg) { es = "escuro"; e = EST.escuro; escuro = true; }
      else if (bgCustom) { var bc = hex($("gar-bgc").value), bl = bc[0] * 0.3 + bc[1] * 0.59 + bc[2] * 0.11; escuro = bl <= 150; e = Object.assign({}, escuro ? (es === "claro" ? EST.escuro : EST[es]) : EST.claro, { bg: $("gar-bgc").value }); }
    }
    var rgba = function (a) { return "rgba(" + dgC[0] + "," + dgC[1] + "," + dgC[2] + "," + a + ")"; };
    if (cv.width !== W || cv.height !== H) { cv.width = W; cv.height = H; }
    var k = fm === "story" ? 1 : (fm === "feed" ? 0.84 : 0.7), m = 64;
    var FT = '"Bebas Neue",Impact,Arial,sans-serif', FB = 'Arial,Helvetica,sans-serif', FQ = 'Quicksand,"Segoe UI",Arial,sans-serif';
    g.clearRect(0, 0, W, H); g.fillStyle = e.bg; g.fillRect(0, 0, W, H);
    if (!full) {
      if (bgImg) { cover(bgImg, 0, 0, W, H); var ov = g.createLinearGradient(0, 0, 0, H); ov.addColorStop(0, "rgba(20,24,26,.55)"); ov.addColorStop(1, "rgba(20,24,26,.78)"); g.fillStyle = ov; g.fillRect(0, 0, W, H); }
      else textura($("gar-tx").value, W, H, escuro);
    }
    g.textBaseline = "alphabetic"; g.textAlign = "left"; if ("letterSpacing" in g) g.letterSpacing = "0px";

    /* medidas do layout */
    var lbox = [Math.round(430 * (0.6 + k * 0.4)), Math.round(150 * (0.6 + k * 0.4))], ly = 56, lgd = null, lw0 = 0;
    var lmod = $("gar-lg").value, lsrc = (lmod === "campanha" && lcImg) ? lcImg : ilogo; if (lmod === "campanha" && !lcImg) lmod = "auto";
    if (lsrc) { lgd = logoPara(lsrc, escuro, lmod); var s0 = Math.min(lbox[0] / lgd.width, lbox[1] / lgd.height); lw0 = lgd.width * s0; lbox[1] = lgd.height * s0; } else lbox[1] = 100;
    var topo = ly + lbox[1] + 36;
    var bh = Math.round(330 * k), by = H - 28 - bh, qsz = Math.round(300 * k), temQR = $("gar-qr").checked, qx = W - m - qsz, qy = by + bh - qsz - 4;
    var trH = Math.round(190 * k), ty = by - 36 - trH;
    var mostraPreco = $("gar-pr").checked && cur.p, pwid = 0, pfs = Math.round(124 * k);
    if (mostraPreco) { g.font = pfs + "px " + FT; pwid = w(cur.p); var maxp = (W - 2 * m) * 0.5; while (pwid > maxp && pfs > 40) { pfs -= 4; g.font = pfs + "px " + FT; pwid = w(cur.p); } }
    var tw0 = W - 2 * m - (mostraPreco ? pwid + 36 : 0), fs = Math.round(124 * k), tl;
    for (;;) { g.font = fs + "px " + FT; tl = linhas(cur.n.toUpperCase(), tw0, 9); if ((tl.length <= 2 && (tl.length === 1 || fs * 2.05 <= trH)) || fs <= 40) break; fs -= 4; }
    if (tl.length > 2) tl = linhas(cur.n.toUpperCase(), tw0, 2);
    var ix = fm === "story" ? Math.round(W * 0.1) : m, iw2 = W - ix * 2, ihh = ty - 30 - topo; if (ihh < 240) ihh = 240;

    /* 1) foto do produto */
    if (multi) {
      var its = [{ n: cur.n, p: cur.p, d: cur.d, im: il }].concat(exs), nI = its.length, gp = 22, areaH = ty + trH - topo, rh = Math.floor((areaH - gp * (nI - 1)) / nI);
      its.forEach(function (it, i) { linhaProd(it, ix, topo + i * (rh + gp), iw2, rh, i, k, FT, FB, e); });
    } else if (full) {
      fotoFundo(il, W, H); var fo = foco(il, W, H);
      el("foto", 0, 0, W, H, function () { coverF(il, 0, 0, W, H, fo.x, fo.y); });
      var gt = g.createLinearGradient(0, 0, 0, topo + 120); gt.addColorStop(0, rgba(0.65 * dgI)); gt.addColorStop(1, rgba(0)); g.fillStyle = gt; g.fillRect(0, 0, W, topo + 120);
      var gy = ty - 330, gb = g.createLinearGradient(0, gy, 0, H); gb.addColorStop(0, rgba(0)); gb.addColorStop(0.3, rgba(0.72 * dgI)); gb.addColorStop(0.55, rgba(0.9 * dgI)); gb.addColorStop(1, rgba(dgI)); g.fillStyle = gb; g.fillRect(0, gy, W, H - gy); /* degradê começa acima do nome do produto */
    } else {
      el("foto", ix, topo, iw2, ihh, function () {
        var mg = Math.round(iw2 * 0.02), jx = ix + mg, jy = topo + mg, jw = iw2 - mg * 2, jh = ihh - mg * 2; /* 2% de margem em todos os cantos */
        g.save(); rr(ix, topo, iw2, ihh, 40); g.clip(); g.fillStyle = "#FFFFFF"; g.fillRect(ix, topo, iw2, ihh);
        var zz = O("foto").z || 1;
        if (il && zz > 1) { /* com zoom: a foto preenche o quadro todo, sem borda branca */ g.save(); rr(ix, topo, iw2, ihh, 40); g.clip(); var ccx = ix + iw2 / 2, ccy = topo + ihh / 2; g.translate(ccx, ccy); g.scale(zz, zz); g.translate(-ccx, -ccy); cover(il, ix, topo, iw2, ihh); g.restore(); }
        else if (il) { var asp = il.width / il.height; g.save(); rr(jx, jy, jw, jh, 28); g.clip(); var zcx = jx + jw / 2, zcy = jy + jh / 2; g.translate(zcx, zcy); g.scale(zz, zz); g.translate(-zcx, -zcy); contain(il, jx, jy, jw, jh); /* foto sempre inteira */ g.restore(); }
        g.restore();
        if (!il) { g.fillStyle = "#B71C22"; g.font = "bold 30px " + FB; g.textAlign = "center"; g.fillText("Não foi possível carregar a foto do produto", W / 2, topo + ihh / 2); g.textAlign = "left"; }
      });
    }

    /* 2) logo e categoria */
    if (lgd) el("logo", m, ly, lw0, lbox[1], function () { g.drawImage(lgd, m, ly, lw0, lbox[1]); });
    else { g.font = "78px " + FT; var nlg = (S.un || "Alta Linha").toUpperCase(), wl = w(nlg); el("logo", m, ly + 14, wl, 80, function () { g.fillStyle = e.tx; g.font = "78px " + FT; g.fillText(nlg, m, ly + 80); }); }
    if (cur.c) { var cf = Math.round(30 * (0.8 + k * 0.2)); g.font = "bold " + cf + "px " + FB; var wc = w(cur.c.toUpperCase()); el("cat", W - m - wc, ly + 58 - cf, wc, cf + 8, function () { g.fillStyle = e.ac; g.font = "bold " + cf + "px " + FB; g.fillText(cur.c.toUpperCase(), W - m - wc, ly + 58); }); }

    /* 3) nome do produto e preço */
    if (!multi) {
    g.font = fs + "px " + FT; var lh = fs * 1.0, ty0 = ty + (trH - tl.length * lh) / 2 + fs * 0.86, tmax = 0; tl.forEach(function (l) { tmax = Math.max(tmax, w(l)); });
    var cenT = !mostraPreco, tx1 = cenT ? Math.round((W - tmax) / 2) : m; /* sem preço: nome centralizado */
    el("titulo", tx1, ty0 - fs * 0.86, tmax, tl.length * lh, function () { g.fillStyle = e.tx; g.font = fs + "px " + FT; for (var i = 0; i < tl.length; i++) g.fillText(tl[i], cenT ? Math.round((W - w(tl[i])) / 2) : m, ty0 + i * lh); });
    if (mostraPreco) {
      var df = Math.round(46 * k), dt = cur.d ? "de " + cur.d : ""; g.font = df + "px " + FT; var dw0 = dt ? w(dt) : 0; g.font = pfs + "px " + FT; var bw0 = Math.max(pwid, dw0);
      el("preco", W - m - bw0, ty, bw0, trH, function () {
        g.textAlign = "right";
        if (dt) { g.font = df + "px " + FT; g.fillStyle = e.sub; var dy = ty + trH * 0.28; g.fillText(dt, W - m, dy); g.fillRect(W - m - dw0, dy - df * 0.32, dw0, 3); }
        g.font = pfs + "px " + FT; g.fillStyle = e.ac; g.fillText(cur.p, W - m, ty + trH * (dt ? 0.95 : 0.78)); g.textAlign = "left";
      });
    }

    }
    /* 4) vendedor, telefone, endereço */
    var lw = (temQR ? qx - 30 : W - m) - m, ph = Math.round(190 * k), px = m + 14, yy = by, tx0 = px;
    if (ifoto) tx0 = px + ph + Math.round(46 * k);
    var nw = (temQR ? qx - 20 : W - m) - tx0;
    var nf = ajusta(S.nome, FQ, nw, Math.round(62 * k), 24, "500 "), wn = w(S.nome), wcg = 0, cf2 = Math.round(30 * k);
    if (S.cargo) { g.font = "500 " + cf2 + "px " + FQ; if ("letterSpacing" in g) g.letterSpacing = Math.round(7 * k) + "px"; while (w(S.cargo) > nw && cf2 > 14) { cf2 -= 2; g.font = "500 " + cf2 + "px " + FQ; } wcg = w(S.cargo); if ("letterSpacing" in g) g.letterSpacing = "0px"; }
    el("vend", px, yy, (tx0 - px) + Math.max(wn, wcg), ph, function () {
      if (ifoto) { g.save(); g.beginPath(); g.arc(px + ph / 2, yy + ph / 2, ph / 2, 0, 7); g.clip(); cover(ifoto, px, yy, ph, ph); g.restore(); g.strokeStyle = e.ac; g.lineWidth = Math.max(4, 6 * k); g.beginPath(); g.arc(px + ph / 2, yy + ph / 2, ph / 2, 0, 7); g.stroke(); }
      g.fillStyle = e.tx; g.font = "500 " + nf + "px " + FQ; g.fillText(S.nome, tx0, yy + ph / 2 - 2);
      if (S.cargo) { g.fillStyle = e.sub; g.font = "500 " + cf2 + "px " + FQ; if ("letterSpacing" in g) g.letterSpacing = Math.round(7 * k) + "px"; g.fillText(S.cargo, tx0, yy + ph / 2 + cf2 + 14); if ("letterSpacing" in g) g.letterSpacing = "0px"; }
    });
    var y2 = by + bh - Math.round(66 * k); /* endereço termina na base do QR code */
    if (S.tel) {
      var lab = "LIGUE AGORA MESMO:", lf = Math.round(54 * k), tf = Math.round(88 * k), gap = Math.round(20 * k), a1, a2;
      for (;;) { g.font = lf + "px " + FT; a1 = w(lab); g.font = tf + "px " + FT; a2 = w(S.tel); if (a1 + gap + a2 <= lw - 14 || tf <= 30) break; lf -= 3; tf -= 5; }
      el("fone", px, y2 - tf, a1 + gap + a2, tf + 8, function () {
        g.font = lf + "px " + FT; g.fillStyle = e.tx; g.fillText(lab, px, y2); g.font = tf + "px " + FT; g.fillStyle = e.ac; g.fillText(S.tel, px + a1 + gap, y2);
      });
    }
    var endTxt = String(S.end || "").trim(), cid = String(S.cidade || "").trim();
    if (cid && endTxt.toLowerCase().indexOf(cid.toLowerCase()) < 0) endTxt = endTxt ? endTxt + " - " + cid : cid; /* endereço + bairro/cidade */
    if (endTxt) {
      var eu = endTxt.toUpperCase(), af = ajusta(eu, FT, lw - 14, Math.round(46 * k), 22, ""), we = w(eu), ey = by + bh;
      el("end", px, ey - af, we, af + 8, function () { g.fillStyle = e.tx; g.font = af + "px " + FT; g.fillText(eu, px, ey); });
    }

    /* 5) QR code */
    if (temQR) el("qr", qx, qy, qsz, qsz + 4, function () {
      g.fillStyle = "#FFFFFF"; rr(qx, qy, qsz, qsz + 4, 26 * k + 6); g.fill();
      desenhaQR(qx + Math.round(26 * k), qy + Math.round(18 * k), qsz - Math.round(52 * k), "#141414", true);
      g.fillStyle = "#6b6560"; ajusta("APONTE A CÂMERA", FB, qsz - 20, Math.round(22 * k), 11, "bold "); g.textAlign = "center"; g.fillText("APONTE A CÂMERA", qx + qsz / 2, qy + qsz - Math.round(14 * k)); g.textAlign = "left";
    });
    marca();
  }
  async function desenha() {
    if (!cur) return;
    var meu = ++busy;
    try { await Promise.all([document.fonts.load('80px "Bebas Neue"'), document.fonts.load('40px "Quicksand"')]); } catch (x) { }
    var il = await load(cur.img), ilogo = await load(S.logo), ifoto = S.foto ? await load(S.foto) : null;
    if (meu !== busy) return;
    var ex = [];
    for (var qi = 2; qi <= 3; qi++) { var pid = parseInt($("gar-p" + qi).value, 10), pp = null; for (var z = 0; z < P.length; z++) if (P[z].i === pid) pp = P[z]; if (pp) ex.push({ n: pp.n, p: pp.p, d: pp.d, im: await load(pp.img) }); }
    if (meu !== busy) return;
    A = { il: il, ilogo: ilogo, ifoto: ifoto, ex: ex };
    render();
    if (!legEditada) $("gar-leg").value = legenda();
  }
  /* moldura tracejada do item escolhido (fica por cima da arte, nao entra no arquivo baixado) */
  function marca() {
    var d = $("gar-sel"), sw = $("gar-szw"), b = null;
    for (var i = boxes.length - 1; i >= 0; i--) if (boxes[i].id === sel) { b = boxes[i]; break; }
    if (!b) { d.style.display = "none"; sw.style.display = "none"; $("gar-zw").style.display = "none"; return; }
    var r = cv.getBoundingClientRect(), wr = cv.parentNode.getBoundingClientRect(), sx = r.width / cv.width;
    d.style.display = "block"; d.style.left = (r.left - wr.left + b.x * sx - 4) + "px"; d.style.top = (r.top - wr.top + b.y * sx - 4) + "px"; d.style.width = (b.w * sx + 8) + "px"; d.style.height = (b.h * sx + 8) + "px";
    sw.style.display = ""; $("gar-szn").textContent = NOMES[sel] || ""; $("gar-sz").value = Math.round(O(sel).s * 100);
    var zw = $("gar-zw"), zon = sel === "foto" && $("gar-fd").value !== "foto"; zw.style.display = zon ? "" : "none"; if (zon) { var zp = Math.round((O("foto").z || 1) * 100); $("gar-z").value = zp; $("gar-zv").textContent = zp; }
  }
  function pt(ev) { var r = cv.getBoundingClientRect(); return { x: (ev.clientX - r.left) * cv.width / r.width, y: (ev.clientY - r.top) * cv.height / r.height }; }
  function acha(p) { for (var i = boxes.length - 1; i >= 0; i--) { var b = boxes[i]; if (p.x >= b.x - 8 && p.x <= b.x + b.w + 8 && p.y >= b.y - 8 && p.y <= b.y + b.h + 8) return b.id; } return null; }
  cv.addEventListener("pointerdown", function (ev) {
    var p = pt(ev), id = acha(p); sel = id;
    if (id) { var o = O(id); drag = { id: id, sx: p.x, sy: p.y, ox: o.x, oy: o.y }; try { cv.setPointerCapture(ev.pointerId); } catch (x) { } ev.preventDefault(); }
    render();
  });
  cv.addEventListener("pointermove", function (ev) {
    var p = pt(ev);
    if (drag) { var o = O(drag.id); o.x = drag.ox + p.x - drag.sx; o.y = drag.oy + p.y - drag.sy; render(); } else cv.style.cursor = acha(p) ? "move" : "default";
  });
  ["pointerup", "pointercancel"].forEach(function (n) { cv.addEventListener(n, function () { drag = null; }); });
  $("gar-sz").addEventListener("input", function () { if (sel) { O(sel).s = Math.max(0.3, parseInt(this.value, 10) / 100); render(); } });
  $("gar-z").addEventListener("input", function () { O("foto").z = parseInt(this.value, 10) / 100; $("gar-zv").textContent = this.value; render(); });
  $("gar-del").addEventListener("click", function () {
    if (!sel) return; var id = sel, mm = /^p(\d)$/.exec(id);
    if (mm && mm[1] !== "1") { var ch = [2, 3].filter(function (n) { return $("gar-p" + n).value; }), n2 = ch[parseInt(mm[1], 10) - 2]; if (n2) { sel = null; $("gar-p" + n2).value = ""; $("gar-r" + n2).style.display = "none"; $("gar-add").style.display = ""; aviso("Produto excluído da arte."); agenda(); return; } }
    O(id).h = true; sel = null; render(); aviso("Item excluído. Para trazer de volta, use \"Restaurar posições\".");
  });
  $("gar-add").addEventListener("click", function () {
    var r = $("gar-r2").style.display === "none" ? 2 : ($("gar-r3").style.display === "none" ? 3 : 0); if (!r) return;
    $("gar-r" + r).style.display = "flex"; if (r === 3 || $("gar-r3").style.display === "flex") this.style.display = "none"; $("gar-p" + r).focus();
  });
  Array.prototype.forEach.call(document.querySelectorAll(".gar-rm"), function (b) {
    b.addEventListener("click", function () { var n = b.getAttribute("data-n"); $("gar-p" + n).value = ""; $("gar-r" + n).style.display = "none"; $("gar-add").style.display = ""; agenda(); });
  });
  /* fundo: cor, textura e imagem (as mesmas capas do catalogo + as minhas + inserir) */
  var bgLoc = [];
  function bgUi() {
    var box = $("gar-bgs"), L = []; (GAR.minhas || []).forEach(function (u) { L.push(u); }); (GAR.capas || []).forEach(function (u) { if (!ehTex(u)) L.push(u); }); bgLoc.forEach(function (u) { L.push(u); });
    var st = "width:64px;height:64px;border-radius:10px;border:2px solid #e5e5e5;background:#fff;cursor:pointer;padding:0;overflow:hidden;font-size:11px;font-weight:700";
    var h = '<button type="button" data-u="" style="' + st + (bgUrl === "" ? ";border-color:#B71C22" : "") + '">Nenhuma</button>';
    L.forEach(function (u) { h += '<button type="button" data-u="' + esc(u) + '" style="' + st + (bgUrl === u ? ";border-color:#B71C22" : "") + '"><img src="' + esc(u) + '" style="width:100%;height:100%;object-fit:cover"></button>'; });
    h += '<button type="button" id="gar-bgi" style="' + st + '">+ Inserir fundo</button>'; box.innerHTML = h;
    Array.prototype.forEach.call(box.querySelectorAll("button[data-u]"), function (b) { b.addEventListener("click", function () { escolheBg(b.getAttribute("data-u")); }); });
    $("gar-bgi").addEventListener("click", function () { $("gar-bgf").click(); });
  }
  /* texturas em foto: aparecem pelo NOME no seletor "Textura do fundo" e so carregam a imagem quando escolhidas */
  var TEXN = { "tecido-verde": "Tecido verde", "marmore-claro": "Mármore claro", "cimento": "Cimento", "marmore-preto": "Mármore preto e dourado", "ardosia": "Ardósia", "madeira-branca": "Madeira branca", "couro-preto": "Couro preto", "juta": "Juta", "madeira-marrom": "Madeira marrom", "couro-marrom": "Couro marrom", "terrazzo": "Terrazzo", "papel-pessego": "Papel pêssego", "pedra-preta": "Pedra preta" };
  function ehTex(u) { return /\/tex-[^\/]+\.jpg$/.test(u); }
  function texNome(u) { var k = u.replace(/^.*\/tex-/, "").replace(/\.jpg$/, ""); return TEXN[k] || k.replace(/-/g, " "); }
  (function () {
    var sel = $("gar-tx"); (GAR.capas || []).filter(ehTex).forEach(function (u) { var o = document.createElement("option"); o.value = "img:" + u; o.textContent = texNome(u); sel.appendChild(o); });
  })();
  function sincTx() { var sel = $("gar-tx"); if (ehTex(bgUrl)) sel.value = "img:" + bgUrl; else if (sel.value.indexOf("img:") === 0) sel.value = "lisa"; }
  function escolheBg(u) { bgUrl = u; sincTx(); if (!u) { bgImg = null; bgUi(); render(); return; } load(u).then(function (im) { bgImg = im; bgUi(); render(); if (!im) aviso("Não consegui abrir essa imagem de fundo."); }); }
  $("gar-bgf").addEventListener("change", function () {
    var f = this.files && this.files[0]; if (!f) return; var rd = new FileReader();
    rd.onload = function () { bgLoc.push(rd.result); escolheBg(rd.result); }; rd.readAsDataURL(f); this.value = "";
  });
  $("gar-bgc").addEventListener("input", function () { bgCustom = true; render(); });
  $("gar-e").addEventListener("change", function () { bgCustom = false; $("gar-bgc").value = EST[$("gar-e").value].bg; });
  $("gar-tx").addEventListener("change", function () { var v = this.value; if (v.indexOf("img:") === 0) escolheBg(v.slice(4)); else if (ehTex(bgUrl)) escolheBg(""); else render(); });
  bgUi();
  function mostraLg() { $("gar-lcw").style.display = $("gar-lg").value === "campanha" ? "" : "none"; }
  $("gar-lg").addEventListener("change", function () { mostraLg(); render(); });
  $("gar-lc").addEventListener("change", function () {
    var f = this.files && this.files[0]; if (!f) return; var rd = new FileReader();
    rd.onload = function () { var im = new Image(); im.onload = function () { lcImg = im; $("gar-lcn").textContent = f.name; render(); }; im.src = rd.result; }; rd.readAsDataURL(f);
  });
  function mostraDg() { $("gar-dgw").style.display = $("gar-fd").value === "foto" ? "" : "none"; }
  $("gar-fd").addEventListener("change", mostraDg);
  $("gar-dg").addEventListener("input", function () { $("gar-dgv").textContent = this.value; render(); });
  $("gar-dc").addEventListener("input", render);
  $("gar-rs").addEventListener("click", function () { off = {}; sel = null; render(); aviso("Itens de volta ao lugar."); });
  window.addEventListener("resize", marca);
  function agenda() { clearTimeout(tmr); tmr = setTimeout(desenha, 80); }

  function legenda() {
    if (!cur) return "";
    var t = ($("gar-t").value || "").trim(), L = [];
    if (t) { L.push(t); L.push(""); }
    var itl = [cur].concat(A.ex || []);
    itl.forEach(function (it) { L.push("✨ " + it.n); if ($("gar-pr").checked && it.p) L.push("💰 " + (it.d ? "De " + it.d + " por " : "") + it.p); if (itl.length > 1) L.push(""); });
    L.push("");
    if (S.tel) L.push("📲 Chame no WhatsApp: " + S.tel);
    if (S.loja) L.push("🛋️ Veja mais na minha loja: " + S.loja);
    if (S.cidade) L.push("📍 " + S.cidade);
    L.push("");
    var tag = String(cur.c || "").normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[^a-zA-Z0-9]/g, "").toLowerCase();
    L.push("#decoracao #casa #decoracaodeinteriores" + (tag ? " #" + tag : "") + " #altalinha");
    return L.join("\n");
  }

  function ppUi() {
    var gr = {}, ord = []; P.forEach(function (p) { var c = p.c || "Outros"; if (!gr[c]) { gr[c] = []; ord.push(c); } gr[c].push(p); });
    ord.sort(function (a, b) { return a.localeCompare(b, "pt"); });
    var h = ""; ord.forEach(function (c) { h += '<optgroup label="' + esc(c) + '">'; gr[c].forEach(function (p) { h += '<option value="' + p.i + '">' + esc(p.n) + "</option>"; }); h += "</optgroup>"; });
    var sl = $("gar-pp"); sl.innerHTML = h; if (cur) sl.value = cur.i;
  }
  function extrasUi() {
    [$("gar-p2"), $("gar-p3")].forEach(function (sl) { var v = sl.value, h = '<option value="">— escolha o produto —</option>'; for (var j = 0; j < P.length; j++) if (P[j].i !== cur.i) h += '<option value="' + P[j].i + '">' + esc(P[j].n) + "</option>"; sl.innerHTML = h; sl.value = v && parseInt(v, 10) !== cur.i ? v : ""; });
  }
  /* trocar o produto sem perder nada do que o vendedor ja montou (formato, fundo, logo, posicoes, textos) */
  $("gar-pp").addEventListener("change", function () {
    var id = parseInt(this.value, 10), np = null; for (var i = 0; i < P.length; i++) if (P[i].i === id) np = P[i]; if (!np) return;
    cur = np; legEditada = false; $("gar-tit").textContent = cur.n; extrasUi();
    var tem = !!cur.p, estava = $("gar-prl").style.display !== "none"; $("gar-prl").style.display = tem ? "" : "none"; if (!tem) $("gar-pr").checked = false; else if (!estava) $("gar-pr").checked = true;
    desenha();
  });
  function abre(id) {
    for (var i = 0; i < P.length; i++) if (P[i].i === id) cur = P[i];
    if (!cur) return;
    $("gar-r2").style.display = "none"; $("gar-r3").style.display = "none"; $("gar-add").style.display = "";
    [$("gar-p2"), $("gar-p3")].forEach(function (sl) { var h = '<option value="">— nenhum —</option>'; for (var j = 0; j < P.length; j++) if (P[j].i !== cur.i) h += '<option value="' + P[j].i + '">' + esc(P[j].n) + '</option>'; sl.innerHTML = h; });
    ppUi(); legEditada = false; off = {}; sel = null; mostraDg(); $("gar-t").value = ""; $("gar-m").style.display = "flex"; document.body.style.overflow = "hidden";
    $("gar-tit").textContent = cur.n; $("gar-msg").textContent = "";
    $("gar-prl").style.display = cur.p ? "" : "none"; if (!cur.p) $("gar-pr").checked = false; else $("gar-pr").checked = true;
    desenha();
  }
  function fecha() { $("gar-m").style.display = "none"; document.body.style.overflow = ""; cur = null; }
  function aviso(t) { $("gar-msg").textContent = t; setTimeout(function () { $("gar-msg").textContent = ""; }, 3500); }
  function nomeArq() { return (cur.n || "arte").normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[^a-zA-Z0-9]+/g, "-").toLowerCase().slice(0, 40) + "-" + $("gar-f").value + ".png"; }
  function blob(cb) { try { cv.toBlob(function (b) { cb(b); }, "image/png"); } catch (x) { cb(null); } }
  function baixa() {
    blob(function (b) {
      if (!b) { aviso("Não consegui gerar a imagem. Tente de novo."); return; }
      var a = document.createElement("a"); a.href = URL.createObjectURL(b); a.download = nomeArq(); document.body.appendChild(a); a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500); aviso("Arte baixada.");
    });
  }
  function compartilha() {
    blob(function (b) {
      if (!b) { aviso("Não consegui gerar a imagem."); return; }
      var f = new File([b], nomeArq(), { type: "image/png" });
      if (navigator.canShare && navigator.canShare({ files: [f] })) navigator.share({ files: [f], text: $("gar-leg").value }).catch(function () { });
      else { baixa(); }
    });
  }
  function copia() {
    var t = $("gar-leg").value;
    function velho() { var a = $("gar-leg"); a.select(); try { document.execCommand("copy"); aviso("Legenda copiada."); } catch (x) { aviso("Selecione e copie a legenda."); } }
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(t).then(function () { aviso("Legenda copiada."); }, velho); else velho();
  }

  function catsUi(keep) {
    var cnt = {}, so = $("gar-so").checked; P.forEach(function (p) { if (so && !p.m) return; if (p.c) cnt[p.c] = (cnt[p.c] || 0) + 1; });
    var h = '<option value="">Todas as categorias</option>'; Object.keys(cnt).sort(function (a, b) { return a.localeCompare(b, "pt"); }).forEach(function (c) { h += '<option value="' + esc(c) + '">' + esc(c) + " (" + cnt[c] + ")</option>"; });
    var sl = $("gar-cat"), v = keep ? sl.value : ""; sl.innerHTML = h; sl.value = cnt[v] ? v : "";
  }
  function lista() {
    var q = ($("gar-q").value || "").toLowerCase().trim(), so = $("gar-so").checked, ct = $("gar-cat").value, h = "", n = 0;
    P.forEach(function (p) {
      if (so && !p.m) return; if (ct && p.c !== ct) return; if (q && (p.n + " " + p.c).toLowerCase().indexOf(q) < 0) return; n++;
      h += '<button type="button" class="gar-c" data-i="' + p.i + '"><span class="gar-im"><img loading="lazy" src="' + esc(p.img) + '" alt=""></span><b>' + esc(p.n) + '</b><small>' + esc(p.c) + (p.p ? " · " + esc(p.p) : "") + '</small><em>Criar arte</em></button>';
    });
    $("gar-g").innerHTML = h || '<p style="grid-column:1/-1;color:#6b6560">Nenhum produto encontrado.' + (so ? " Desmarque “Só os da minha loja” para ver todos." : "") + '</p>';
    $("gar-n").textContent = n + " produtos";
  }
  $("gar-g").addEventListener("click", function (ev) { var b = ev.target.closest(".gar-c"); if (b) abre(parseInt(b.dataset.i, 10)); });
  $("gar-q").addEventListener("input", lista); $("gar-so").addEventListener("change", function () { catsUi(true); lista(); }); $("gar-cat").addEventListener("change", lista);
  ["gar-p2", "gar-p3", "gar-f", "gar-e", "gar-fd", "gar-pr", "gar-qr", "gar-qd"].forEach(function (i) { $(i).addEventListener("change", agenda); });
  $("gar-t").addEventListener("input", function () { agenda(); });
  $("gar-leg").addEventListener("input", function () { legEditada = true; });
  $("gar-x").addEventListener("click", fecha);
  $("gar-m").addEventListener("click", function (ev) { if (ev.target === $("gar-m")) fecha(); });
  document.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && $("gar-m").style.display !== "none") fecha(); });
  $("gar-bx").addEventListener("click", baixa); $("gar-bs").addEventListener("click", compartilha); $("gar-bc").addEventListener("click", copia);
  $("gar-bl").addEventListener("click", function () { legEditada = false; $("gar-leg").value = legenda(); aviso("Legenda refeita."); });
  if (!P.some(function (p) { return p.m; })) $("gar-so").checked = false;
  catsUi(false); lista();
})();
