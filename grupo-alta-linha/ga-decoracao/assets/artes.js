/* Artes para redes sociais: o vendedor escolhe o produto, a arte sai com os dados dele (nome, WhatsApp, QR code) e a legenda pronta. Tudo no navegador. */
(function () {
  var G = window.GAR; if (!G) return;
  var $ = function (i) { return document.getElementById(i); };
  var P = G.prods, S = G.v;
  var FMT = { story: [1080, 1920], feed: [1080, 1350], quad: [1080, 1080] };
  var EST = {
    claro: { bg: "#F7F3EC", tx: "#141414", ac: "#B71C22", pn: "#FFFFFF", sub: "#6b6560" },
    escuro: { bg: "#141414", tx: "#FFFFFF", ac: "#FF4D00", pn: "#222222", sub: "#bdbdbd" },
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
  function desenhaQR(x, y, tam, cor) {
    var url = destinoQR(); if (!url || typeof qrcode === "undefined") return false;
    var q = qrcode(0, "M"); q.addData(url); q.make();
    var n = q.getModuleCount();
    g.fillStyle = "#FFFFFF"; rr(x, y, tam, tam, 18); g.fill();
    var ic = Math.max(2, Math.floor(tam * 0.88 / n)), off = Math.round((tam - ic * n) / 2);
    g.fillStyle = cor;
    for (var r = 0; r < n; r++) for (var k = 0; k < n; k++) if (q.isDark(r, k)) g.fillRect(x + off + k * ic, y + off + r * ic, ic, ic);
    return true;
  }

  async function desenha() {
    if (!cur) return;
    var meu = ++busy;
    var f = FMT[$("gar-f").value], W = f[0], H = f[1], e = EST[$("gar-e").value];
    cv.width = W; cv.height = H;
    try { await document.fonts.load('80px "Bebas Neue"'); } catch (x) { }
    var il = await load(cur.img), ilogo = await load(S.logo), ifoto = S.foto ? await load(S.foto) : null;
    if (meu !== busy) return;
    var story = $("gar-f").value === "story", quad = $("gar-f").value === "quad";
    var m = 64, FT = '"Bebas Neue",Impact,Arial,sans-serif', FB = 'Arial,Helvetica,sans-serif';
    g.clearRect(0, 0, W, H); g.fillStyle = e.bg; g.fillRect(0, 0, W, H);
    if ($("gar-e").value === "claro") { g.fillStyle = "#EFE8DC"; g.fillRect(0, 0, W, 10); }

    /* topo: logo + categoria */
    var ty = m, th = 70;
    if (ilogo) { var lw = ilogo.width * (th / ilogo.height); if (lw > 420) { lw = 420; } var lh = lw * ilogo.height / ilogo.width; g.drawImage(ilogo, m, ty + (th - lh) / 2, lw, lh); }
    else { g.fillStyle = e.tx; g.font = "56px " + FT; g.textBaseline = "middle"; g.textAlign = "left"; g.fillText(S.un || "Alta Linha", m, ty + th / 2); }
    if (cur.c) { g.fillStyle = e.ac; g.font = "bold 28px " + FB; g.textAlign = "right"; g.textBaseline = "middle"; g.fillText(cur.c.toUpperCase(), W - m, ty + th / 2); }
    var topo = ty + th + 30;

    /* base: dados do vendedor */
    var ph = story ? 360 : (quad ? 214 : 280), py = H - m - ph, pw = W - m * 2;
    /* título e preço */
    var fs = story ? 92 : (quad ? 64 : 80), tl;
    for (;;) { g.font = fs + "px " + FT; tl = linhas(cur.n.toUpperCase(), pw, 9); if (tl.length <= 2 || fs <= 44) break; fs -= 4; }
    if (tl.length > 2) tl = linhas(cur.n.toUpperCase(), pw, 2);
    var lh2 = fs * 1.05;
    var mostraPreco = $("gar-pr").checked && cur.p;
    var preH = mostraPreco ? (quad ? 70 : 96) : 0;
    var tb = tl.length * lh2 + preH + 12;
    var ih = py - 30 - tb - 24 - topo; if (ih < 200) ih = 200;

    /* foto do produto */
    g.save(); rr(m, topo, pw, ih, 36); g.clip(); g.fillStyle = "#FFFFFF"; g.fillRect(m, topo, pw, ih);
    if (il) { var asp = il.width / il.height; if (asp > 0.75 && asp < 1.6 && Math.abs(asp - pw / ih) < 0.2) cover(il, m, topo, pw, ih); else contain(il, m + 18, topo + 18, pw - 36, ih - 36); }
    g.restore();

    /* título */
    var y = topo + ih + 24; g.fillStyle = e.tx; g.font = fs + "px " + FT; g.textAlign = "left"; g.textBaseline = "top";
    for (var i = 0; i < tl.length; i++) g.fillText(tl[i], m, y + i * lh2);
    y += tl.length * lh2 + 6;
    if (mostraPreco) {
      var px = m, pfs = quad ? 62 : 84;
      if (cur.d) { g.font = "bold " + (quad ? 24 : 30) + "px " + FB; g.fillStyle = e.sub; var tx = "de " + cur.d; g.fillText(tx, px, y + 6); var wd = g.measureText(tx).width; g.fillRect(px, y + 6 + (quad ? 12 : 15), wd, 3); px += wd + 22; }
      g.font = pfs + "px " + FT; g.fillStyle = e.ac; g.textBaseline = "top"; g.fillText(cur.p, px, y - (quad ? 6 : 8));
    }

    /* painel do vendedor */
    g.fillStyle = e.pn; rr(m, py, pw, ph, 36); g.fill();
    var pad = 30, qs = ph - pad * 2 - 30, qx = m + pw - pad - qs, temQR = false;
    if ($("gar-qr").checked) temQR = desenhaQR(qx, py + pad, qs, "#141414");
    var tx0 = m + pad, tw = (temQR ? qx - 24 : m + pw - pad) - tx0;
    if (ifoto && !quad) { var d = Math.min(120, ph - pad * 2 - 60); g.save(); g.beginPath(); g.arc(tx0 + d / 2, py + pad + d / 2, d / 2, 0, 7); g.clip(); cover(ifoto, tx0, py + pad, d, d); g.restore(); g.strokeStyle = e.ac; g.lineWidth = 5; g.beginPath(); g.arc(tx0 + d / 2, py + pad + d / 2, d / 2, 0, 7); g.stroke(); tx0 += d + 24; tw -= d + 24; }
    var yy = py + pad; g.textAlign = "left"; g.textBaseline = "top";
    g.fillStyle = e.tx; g.font = "bold " + (quad ? 34 : 40) + "px " + FB; var nl = linhas(S.nome, tw, 1); g.fillText(nl[0] || "", tx0, yy); yy += quad ? 42 : 50;
    if (S.cargo) { g.fillStyle = e.sub; g.font = (quad ? 22 : 26) + "px " + FB; g.fillText(linhas(S.cargo, tw, 1)[0], tx0, yy); yy += quad ? 32 : 38; }
    if (S.tel) { g.fillStyle = e.ac; var pf = ajusta("WhatsApp " + S.tel, FT, tw, quad ? 54 : 74, 28, ""); g.fillText("WhatsApp " + S.tel, tx0, yy + 4); yy += pf + 10; }
    if (S.ig) { g.fillStyle = e.tx; g.font = (quad ? 22 : 28) + "px " + FB; g.fillText(linhas("@" + S.ig, tw, 1)[0], tx0, yy); }
    if (temQR) { g.fillStyle = e.sub; ajusta("APONTE A CÂMERA", FB, qs + pad, 20, 12, "bold "); g.textAlign = "center"; g.fillText("APONTE A CÂMERA", qx + qs / 2, py + pad + qs + 8); }
    if (!il) { g.fillStyle = "#B71C22"; g.font = "bold 30px " + FB; g.textAlign = "center"; g.fillText("Não foi possível carregar a foto do produto", W / 2, topo + ih / 2); }
    if (!legEditada) $("gar-leg").value = legenda();
  }
  function agenda() { clearTimeout(tmr); tmr = setTimeout(desenha, 80); }

  function legenda() {
    if (!cur) return "";
    var t = ($("gar-t").value || "").trim(), L = [];
    if (t) { L.push(t); L.push(""); }
    L.push("✨ " + cur.n);
    if ($("gar-pr").checked && cur.p) L.push("💰 " + (cur.d ? "De " + cur.d + " por " : "") + cur.p);
    L.push("");
    if (S.tel) L.push("📲 Chame no WhatsApp: " + S.tel);
    if (S.loja) L.push("🛋️ Veja mais na minha loja: " + S.loja);
    if (S.cidade) L.push("📍 " + S.cidade);
    L.push("");
    var tag = String(cur.c || "").normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[^a-zA-Z0-9]/g, "").toLowerCase();
    L.push("#decoracao #casa #decoracaodeinteriores" + (tag ? " #" + tag : "") + " #altalinha");
    return L.join("\n");
  }

  function abre(id) {
    for (var i = 0; i < P.length; i++) if (P[i].i === id) cur = P[i];
    if (!cur) return;
    legEditada = false; $("gar-t").value = ""; $("gar-m").style.display = "flex"; document.body.style.overflow = "hidden";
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

  function lista() {
    var q = ($("gar-q").value || "").toLowerCase().trim(), so = $("gar-so").checked, h = "", n = 0;
    P.forEach(function (p) {
      if (so && !p.m) return; if (q && (p.n + " " + p.c).toLowerCase().indexOf(q) < 0) return; n++;
      h += '<button type="button" class="gar-c" data-i="' + p.i + '"><span class="gar-im"><img loading="lazy" src="' + esc(p.img) + '" alt=""></span><b>' + esc(p.n) + '</b><small>' + esc(p.c) + (p.p ? " · " + esc(p.p) : "") + '</small><em>Criar arte</em></button>';
    });
    $("gar-g").innerHTML = h || '<p style="grid-column:1/-1;color:#6b6560">Nenhum produto encontrado.' + (so ? " Desmarque “Só os da minha loja” para ver todos." : "") + '</p>';
    $("gar-n").textContent = n + " produtos";
  }
  $("gar-g").addEventListener("click", function (ev) { var b = ev.target.closest(".gar-c"); if (b) abre(parseInt(b.dataset.i, 10)); });
  $("gar-q").addEventListener("input", lista); $("gar-so").addEventListener("change", lista);
  ["gar-f", "gar-e", "gar-pr", "gar-qr", "gar-qd"].forEach(function (i) { $(i).addEventListener("change", agenda); });
  $("gar-t").addEventListener("input", function () { agenda(); });
  $("gar-leg").addEventListener("input", function () { legEditada = true; });
  $("gar-x").addEventListener("click", fecha);
  $("gar-m").addEventListener("click", function (ev) { if (ev.target === $("gar-m")) fecha(); });
  document.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && $("gar-m").style.display !== "none") fecha(); });
  $("gar-bx").addEventListener("click", baixa); $("gar-bs").addEventListener("click", compartilha); $("gar-bc").addEventListener("click", copia);
  $("gar-bl").addEventListener("click", function () { legEditada = false; $("gar-leg").value = legenda(); aviso("Legenda refeita."); });
  if (!P.some(function (p) { return p.m; })) $("gar-so").checked = false;
  lista();
})();
