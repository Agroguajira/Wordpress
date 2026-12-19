/*
 * AcuiSuite · Presupuesto entre varias personas (1.5.74)
 * Cada quien envía solo lo que cambió y recibe lo de los demás, dato por dato, sin recargar la página.
 * Las operaciones son las mismas de api/juntos.php.
 */
(function () {
  var VERSION = '1.5.100';
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var copia = function (o) { return JSON.parse(JSON.stringify(o)); };
  var nid = function () { return Math.random().toString(36).slice(2, 8) + Date.now().toString(36).slice(-5); };
  /* texto igual para dos objetos iguales, aunque sus campos estén en otro orden */
  function can(v) { if (v === undefined) return 'u'; if (v === null || typeof v !== 'object') return JSON.stringify(v); if (Array.isArray(v)) return '[' + v.map(can).join() + ']'; return '{' + Object.keys(v).sort().filter(function (k) { return v[k] !== undefined; }).map(function (k) { return k + ':' + can(v[k]); }).join() + '}'; }
  /* huella de una foto: la misma de PHP (crc32b) */
  var T32 = null, H = new Map();
  function huella(s) {
    if (typeof s !== 'string' || s.slice(0, 5) !== 'data:') return s; if (H.has(s)) return H.get(s);
    if (!T32) { T32 = []; for (var n = 0; n < 256; n++) { var c = n; for (var k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; T32[n] = c >>> 0; } }
    var r = 0xFFFFFFFF; for (var i = 0; i < s.length; i++) r = T32[(r ^ s.charCodeAt(i)) & 255] ^ (r >>> 8); r = '~' + ('0000000' + ((r ^ 0xFFFFFFFF) >>> 0).toString(16)).slice(-8); if (H.size > 400) H.clear(); H.set(s, r); return r;
  }
  var igual = function (k, a, b) { if (a === b) return true; if (k === 'img') return huella(a) === huella(b); if ((a === undefined || a === null) && (b === undefined || b === null)) return true; return can(a) === can(b); };
  function ponIds(d) { var ya = {}; d.pres.cats.forEach(function (c) { if (!c.i || ya[c.i]) c.i = nid(); ya[c.i] = 1; c.it.forEach(function (x) { if (!x.i || ya[x.i]) x.i = nid(); ya[x.i] = 1; }); }); return d; }
  var pos = function (L, id) { for (var k = 0; k < L.length; k++) if (L[k].i === id) return k; return -1; };
  function buscar(d, id) { for (var k = 0; k < d.pres.cats.length; k++) { var j = pos(d.pres.cats[k].it, id); if (j >= 0) return { c: d.pres.cats[k], k: k, j: j, x: d.pres.cats[k].it[j] }; } return null; }
  function mete(L, x, desp) { var j = desp == null ? -1 : pos(L, desp); if (desp != null && j < 0) j = L.length - 1; L.splice(j + 1, 0, x); }
  function ordena(L, ids) { var por = {}, N = []; L.forEach(function (x) { por[x.i] = x; }); ids.forEach(function (i) { if (por[i]) { N.push(por[i]); delete por[i]; } }); L.forEach(function (x, k) { if (por[x.i]) mete(N, x, k ? L[k - 1].i : null); }); L.splice.apply(L, [0, L.length].concat(N)); }
  var blanco = function (x) { return !String(x.d || '').trim() && !(+x.q > 0) && !(+x.p > 0) && !x.url && !x.img; };

  function aplicar(d, ops) {
    var C = d.pres.cats;
    ops.forEach(function (o) {
      var w, k, n, r;
      switch (o[0]) {
        case 'p': r = o[1].slice(); var u = r.pop(); n = d; r.forEach(function (q) { if (!n[q] || typeof n[q] !== 'object') n[q] = {}; n = n[q]; }); if (o.length < 3) delete n[u]; else n[u] = o[2]; break;
        case 'c+': if (pos(C, o[1].i) < 0) mete(C, { n: o[1].n, it: [], i: o[1].i }, o[2]); break;
        case 'cn': k = pos(C, o[1]); if (k >= 0) C[k].n = o[2]; break;
        case 'c-': k = pos(C, o[1]); if (k >= 0) { C[k].it = C[k].it.filter(function (x) { return o[2].indexOf(x.i) < 0; }); if (!C[k].it.length) C.splice(k, 1); } break;
        case 'co': ordena(C, o[1]); break;
        case 'i+': k = pos(C, o[1]); if (k >= 0 && !buscar(d, o[2].i)) mete(C[k].it, Object.assign({}, o[2]), o[3]); break;
        case 'i': w = buscar(d, o[1]); if (w) { if (o.length < 4) delete w.x[o[2]]; else w.x[o[2]] = o[3]; } break;
        case 'i-': w = buscar(d, o[1]); if (w) w.c.it.splice(w.j, 1); break;
        case 'im': w = buscar(d, o[1]); k = pos(C, o[2]); if (w && k >= 0) { w.c.it.splice(w.j, 1); mete(C[k].it, w.x, o[3]); } break;
        case 'io': k = pos(C, o[1]); if (k >= 0) ordena(C[k].it, o[2]); break;
      }
    });
    return d;
  }
  /* qué operaciones llevan de A a B. sinVacios: un ítem recién agregado se envía cuando ya tiene algo escrito */
  function dif(A, B, sinVacios) {
    var O = [], campos = function (a, b, ruta, salvo) { Object.keys(Object.assign({}, a, b)).forEach(function (k) { if (k === salvo || igual(k, a[k], b[k])) return; O.push(b[k] === undefined ? ['p', ruta.concat(k)] : ['p', ruta.concat(k), b[k]]); }); };
    if (!!A.borrador !== !!B.borrador) O.push(['p', ['borrador'], !!B.borrador]);
    campos(A.pres, B.pres, ['pres'], 'cats'); campos(A.plan || {}, B.plan || {}, ['plan'], 'proys'); campos((A.plan || {}).proys || {}, (B.plan || {}).proys || {}, ['plan', 'proys']);
    var CA = A.pres.cats, CB = B.pres.cats, ia = {}, ib = {}; CA.forEach(function (c) { c.it.forEach(function (x) { ia[x.i] = { c: c, x: x }; }); }); CB.forEach(function (c) { c.it.forEach(function (x) { ib[x.i] = 1; }); });
    CB.forEach(function (c, k) { var a = pos(CA, c.i); if (a < 0) O.push(['c+', { i: c.i, n: c.n }, k ? CB[k - 1].i : null]); else if (CA[a].n !== c.n) O.push(['cn', c.i, c.n]); });
    var fuera = {};
    CB.forEach(function (c) { var p = null; c.it.forEach(function (x) { var a = ia[x.i]; if (!a) { if (sinVacios && blanco(x)) { fuera[x.i] = 1; return; } O.push(['i+', c.i, x, p]); } else { if (a.c.i !== c.i) O.push(['im', x.i, c.i, p]); Object.keys(Object.assign({}, a.x, x)).forEach(function (f) { if (f === 'i' || igual(f, a.x[f], x[f])) return; O.push(x[f] === undefined ? ['i', x.i, f] : ['i', x.i, f, x[f]]); }); } p = x.i; }); });
    CA.forEach(function (c) { if (pos(CB, c.i) < 0) O.push(['c-', c.i, c.it.filter(function (x) { return !ib[x.i]; }).map(function (x) { return x.i; })]); else c.it.forEach(function (x) { if (!ib[x.i]) O.push(['i-', x.i]); }); });
    var R = aplicar(copia(A), O), de = function (L) { return L.filter(function (x) { return !fuera[x.i]; }).map(function (x) { return x.i; }); };
    if (de(R.pres.cats).join() !== de(CB).join()) O.push(['co', de(CB)]);
    CB.forEach(function (c) { var k = pos(R.pres.cats, c.i); if (k >= 0 && de(R.pres.cats[k].it).join() !== de(c.it).join()) O.push(['io', c.i, de(c.it)]); });
    return O;
  }
  /* deja a D igual a N sin cambiar de objetos: lo que la pantalla tiene en la mano sigue siendo lo mismo */
  function volcar(D, N) {
    var ob = {}, oc = {}; D.pres.cats.forEach(function (c) { oc[c.i] = c; c.it.forEach(function (x) { ob[x.i] = x; }); });
    var pon = function (a, b, salvo) { Object.keys(a).forEach(function (k) { if (k !== salvo && !(k in b)) delete a[k]; }); Object.keys(b).forEach(function (k) { if (k !== salvo && !igual(k, a[k], b[k])) a[k] = b[k]; }); };
    pon(D.pres, N.pres, 'cats'); D.plan = D.plan || {}; pon(D.plan, N.plan || {}); ['num', 'creado', 'borrador', 'rev'].forEach(function (k) { if (N[k] !== undefined) D[k] = N[k]; });
    var C = N.pres.cats.map(function (c) { var m = oc[c.i] || { it: [] }, L = c.it.map(function (x) { var y = ob[x.i]; if (!y) return x; pon(y, x); return y; }); m.n = c.n; m.i = c.i; m.it.splice.apply(m.it, [0, m.it.length].concat(L)); return m; });
    D.pres.cats.splice.apply(D.pres.cats, [0, D.pres.cats.length].concat(C));
  }
  var flaco = function (d) { var e = copia(d); e.pres.cats.forEach(function (c) { c.it.forEach(function (x) { if (x.img) x.img = huella(x.img); }); }); return e; };
  var limpio = function (d) { var e = copia(d);['upd', 'subido', 'rev', 'muerto'].forEach(function (k) { delete e[k]; }); if (!e.plan) e.plan = {}; if (!e.plan.proys) e.plan.proys = {}; return e; };

  /* ---------- en palabras ---------- */
  var CAMPO = { p: ['precio', 'precios'], q: ['cantidad', 'cantidades'], d: ['nombre', 'nombres'], u: ['unidad', 'unidades'], m: ['mes de compra', 'fechas de compra'], du: ['mes de compra', 'fechas de compra'], dd: ['día de compra', 'fechas de compra'], url: ['link', 'links'], img: ['foto', 'fotos'] };
  var PRES = { nombre: 'el nombre del proyecto', unidad: 'el tipo de proyecto', ubic: 'la ubicación', resp: 'el responsable', fecha: 'la fecha', gIni: 'el inicio de las compras' };
  var PLAN = { gr: 'la granja del proyecto', esp: 'la especie', est: 'los estanques', estV: 'los estanques', asig: 'los estanques', otras: 'las especies', peces: 'la cantidad de peces', mort: 'la mortalidad', proys: 'la Proyección', pzs: 'los precios', ciclos: 'los ciclos', siem: 'los ciclos', grupo: 'las siembras', cada: 'las siembras', mes0: 'la primera siembra', anio: 'el año de inicio', anos: 'los años a proyectar', inc: 'el aumento de precios' };
  var q1 = function (t) { return '«' + (String(t || '').trim() || 'ítem sin nombre') + '»'; };
  var uy = function (L) { return L.length < 2 ? L.join('') : L.slice(0, -1).join(', ') + ' y ' + L[L.length - 1]; };
  /* junta los cambios de una persona: { categoría: {…} } */
  function reunir(G, det, id) {
    (det || []).forEach(function (x) {
      var g = /^(p|co)$/.test(x.k) || !x.ci ? '*' : x.ci, W = G[g] = G[g] || { c: x.c, mas: {}, men: {}, cam: {}, pre: {}, ids: [], otros: {} }; if (x.c) W.c = x.c; if (id && W.ids.indexOf(id) < 0) W.ids.push(id);
      if (x.k === 'i+') { if (W.men[x.i]) delete W.men[x.i]; else W.mas[x.i] = x.d || ''; }
      else if (x.k === 'i-') { if (W.mas[x.i] !== undefined) delete W.mas[x.i]; else W.men[x.i] = x.d || ''; Object.keys(W.cam).forEach(function (k) { if (W.cam[k].i === x.i) delete W.cam[k]; }); }
      else if (x.k === 'i') { if (W.mas[x.i] !== undefined) { if (x.f === 'd') W.mas[x.i] = x.b || ''; return; } if (!CAMPO[x.f]) return; var k = x.i + '|' + x.f, o = W.cam[k]; if (o) o.b = x.b; else W.cam[k] = { i: x.i, f: x.f, d: x.d, a: x.a, b: x.b }; if (x.f === 'd' && W.cam[k]) W.cam[k].d = W.cam[k].a || x.b; if (can(W.cam[k].a) === can(W.cam[k].b)) delete W.cam[k]; }
      else if (x.k === 'p') { var r = String(x.f).split('.'), t = r[0] === 'pres' ? PRES[r[1]] : r[0] === 'plan' ? PLAN[r[1]] : ''; if (t) W.pre[t] = 1; }
      else if (x.k === 'im') W.otros.im = (W.otros.im || 0) + 1;
      else W.otros[x.k] = x;
    });
    return G;
  }
  function frase(W, o) {
    var P = [], en = W.c ? ' en ' + W.c : '', t, ks;
    if (W.otros['c+']) P.push('agregó la categoría ' + q1(W.c)); if (W.otros.cn) P.push('le cambió el nombre a ' + q1(W.otros.cn.a) + ': ahora es ' + q1(W.otros.cn.c));
    if (W.otros['c-']) P.push('borró la categoría ' + q1(W.c) + (W.otros['c-'].n ? ' con ' + (W.otros['c-'].n === 1 ? '1 ítem' : W.otros['c-'].n + ' ítems') : '')); if (W.otros['c-q']) P.push('borró ' + (W.otros['c-q'].n === 1 ? '1 ítem' : W.otros['c-q'].n + ' ítems') + ' de ' + W.c);
    if (W.otros.todo) P.push('guardó el presupuesto completo'); if (W.otros.resta) P.push('restauró el presupuesto desde una copia'); if (W.otros.nuevo) P.push('creó el presupuesto');
    ks = Object.keys(W.cam).map(function (k) { return W.cam[k]; });
    if (ks.length === 1 && /^(p|q)$/.test(ks[0].f) && !(+ks[0].a > 0)) P.push('le puso ' + CAMPO[ks[0].f][0] + ' a ' + q1(ks[0].d) + ': ' + o.val(ks[0].f, ks[0].b));
    else if (ks.length === 1) { var x = ks[0]; P.push(x.f === 'd' ? 'le cambió el nombre a ' + q1(x.a) + ': ahora es ' + q1(x.b) : (x.b == null || x.b === '' ? 'quitó ' : 'cambió ') + (/^(q|u)$/.test(x.f) ? 'la ' : x.f === 'img' ? 'la ' : 'el ') + CAMPO[x.f][0] + ' de ' + q1(x.d) + (/^(p|q)$/.test(x.f) ? ' de ' + o.val(x.f, x.a) + ' a ' + o.val(x.f, x.b) : '')); }
    else if (ks.length) { var N = {}; ks.forEach(function (x) { var f = CAMPO[x.f][1]; N[f] = N[f] || {}; N[f][x.i] = 1; }); var F = Object.keys(N); if (F.length > 3) P.push('actualizó ' + ks.length + ' datos' + en); else P.push('actualizó ' + uy(F.map(function (f) { var n = Object.keys(N[f]).length; return n + ' ' + (n === 1 ? f.replace(/^fechas/, 'fecha').replace(/links$/, 'link').replace(/des$/, 'd').replace(/([aeio])s$/, '$1') : f); })) + en); }
    ks = Object.keys(W.mas); if (ks.length && !W.otros['c+']) P.push('agregó ' + (ks.length === 1 && W.mas[ks[0]] ? q1(W.mas[ks[0]]) : ks.length === 1 ? '1 ítem' : ks.length + ' ítems') + en); else if (ks.length) P.push('le puso ' + (ks.length === 1 ? '1 ítem' : ks.length + ' ítems'));
    ks = Object.keys(W.men); if (ks.length) P.push('borró ' + (ks.length === 1 ? q1(W.men[ks[0]]) : ks.length + ' ítems') + (W.c ? ' de ' + W.c : ''));
    if (W.otros.im) P.push('pasó ' + (W.otros.im === 1 ? '1 ítem' : W.otros.im + ' ítems') + ' a ' + W.c);
    ks = Object.keys(W.pre); if (ks.length) P.push('cambió ' + uy(ks.slice(0, 4)));
    if (!P.length && (W.otros.io || W.otros.co)) P.push(W.c ? 'cambió el orden de ' + W.c : 'cambió el orden de las categorías');
    return uy(P);
  }
  var COL = ['#1D4ED8', '#B45309', '#7C3AED', '#0F766E', '#BE185D', '#15803D', '#C2410C', '#4338CA'];
  var color = function (u) { var n = 0, s = String(u); for (var i = 0; i < s.length; i++) n = (n * 31 + s.charCodeAt(i)) >>> 0; return COL[n % COL.length]; };
  var corto = function (n) { var p = String(n || '').trim().split(/\s+/); return p.length > 2 ? p[0] + ' ' + p[1] : p.join(' '); };
  var ini = function (n) { return corto(n).split(' ').map(function (p) { return p.charAt(0); }).join('').slice(0, 2).toUpperCase() || '?'; };

  function css() {
    if (document.getElementById('jnCss')) return; var s = document.createElement('style'); s.id = 'jnCss';
    s.textContent = '.jnB{display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:12.5px;font-weight:700;color:var(--muted)}.jnB .e.ok{color:#178a36}.jnB .e.no{color:#b45309}.jnB button{font:inherit;color:var(--navy);background:var(--card,#fff);border:1px solid var(--line);border-radius:999px;padding:3px 11px;min-height:28px;cursor:pointer}' +
      '.jnG{display:inline-flex;align-items:center;gap:6px;border-radius:999px;border:1px solid var(--line);background:var(--card,#fff);padding:2px 10px 2px 3px;color:var(--ink,#16324a)}.jnG i,.jnV i{font-style:normal;display:inline-grid;place-items:center;width:22px;height:22px;border-radius:50%;background:var(--jc);color:#fff;font-size:10px;font-weight:700;flex:none}' +
      '#jnP{position:fixed;right:16px;bottom:16px;z-index:2147482000;display:flex;flex-direction:column;gap:8px;width:min(390px,calc(100vw - 24px));pointer-events:none}.jnV{pointer-events:auto;display:flex;gap:10px;align-items:flex-start;background:var(--card,#fff);color:var(--ink,#16324a);border:1px solid var(--line);border-left:5px solid var(--jc);border-radius:12px;box-shadow:0 10px 28px rgba(10,42,94,.22);padding:10px 12px;font-size:13.5px;line-height:1.4;animation:jnE .22s ease-out}.jnV>div{flex:1;min-width:0}.jnV b{font-weight:700}.jnV small{display:block;color:var(--muted)}.jnV .bt{display:flex;gap:8px;flex-wrap:wrap;margin-top:7px}.jnV .bt button{font:inherit;font-size:12.5px;font-weight:700;border-radius:8px;border:1px solid var(--line);background:transparent;color:var(--navy);padding:5px 11px;min-height:32px;cursor:pointer}.jnV .bt button.p{background:#0d4fa8;border-color:#0d4fa8;color:#fff}.jnV .x{border:0;background:none;color:var(--muted);font-size:18px;line-height:1;padding:2px 4px;cursor:pointer}.jnV i{width:28px;height:28px;font-size:11px}.jnV ul{margin:4px 0 0;padding-left:17px}' +
      '@keyframes jnE{from{opacity:0;transform:translateY(10px)}}@media(prefers-reduced-motion:reduce){.jnV{animation:none}}@media(max-width:700px){#jnP{right:12px;bottom:12px}}@media print{#jnP,.jnB{display:none!important}}' +
      '#presB tr.jnN td{animation:jnL 5s ease-out}@keyframes jnL{0%,45%{background:#fff3c4}}#presB tr.jnO td{box-shadow:inset 0 2px 0 var(--jc),inset 0 -2px 0 var(--jc)}#presB tr.jnO td:first-child{position:relative}#presB tr.jnO td:first-child::before{content:attr(data-q);position:absolute;left:0;top:-9px;z-index:2;background:var(--jc);color:#fff;font-size:10px;font-weight:700;line-height:1.5;padding:0 7px;border-radius:6px;white-space:nowrap}' +
      '#jnH{position:fixed;inset:0;z-index:2147483300;background:rgba(8,24,48,.5);display:grid;place-items:center;padding:14px}#jnH .c{background:var(--card,#fff);color:var(--ink,#16324a);border-radius:16px;width:min(720px,100%);max-height:min(86vh,820px);display:flex;flex-direction:column;overflow:hidden}#jnH header{display:flex;align-items:center;gap:10px;padding:13px 16px;color:#fff;background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0)}#jnH header b{flex:1;font-size:16px}#jnH header button{border:0;background:rgba(255,255,255,.16);color:#fff;border-radius:8px;width:34px;height:34px;font-size:19px;cursor:pointer}#jnH .l{overflow:auto;padding:4px 16px 14px}#jnH h4{margin:14px 0 4px;font-size:12.5px;color:var(--muted)}#jnH .r{display:flex;gap:10px;align-items:flex-start;padding:9px 0;border-top:1px solid var(--line);font-size:13.5px;line-height:1.4}#jnH .r .t{flex:1;min-width:0}#jnH .r small{color:var(--muted);display:block}#jnH .r button{font:inherit;font-size:12.5px;font-weight:700;border-radius:8px;border:1px solid var(--line);background:transparent;color:var(--navy);padding:5px 11px;min-height:32px;cursor:pointer}#jnH .r i{font-style:normal;display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--jc);color:#fff;font-size:11px;font-weight:700;flex:none}';
    document.head.appendChild(s);
  }

  /* o = {S(), api, yo(), arreglar, puesto(d,inf), ocupado(), ed(), val, estado(), guardarLocal(), subir, activo(), tocado(d), borrado(d,quien), ver(id,cat)} */
  window.acuiJuntos = function (o) {
    css(); var ES = {}, ses = nid() + nid(), tS = 0, tP = 0, falla = 0, mios = new Map(), uso = Date.now(), KB = 'acuipresupuesto:base:', KV = 'acuipresupuesto:visto', guar = false;
    var lee = function (k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } }, pon = function (k, v) { try { v == null ? localStorage.removeItem(k) : localStorage.setItem(k, JSON.stringify(v)); } catch (e) { } };
    var pend = function (d) { return !!d && !!d.subido && d.upd !== d.subido; };
    function E(d, base) {
      var e = ES[d.id]; if (e) return e; e = ES[d.id] = { rev: d.rev || 0, gente: [], prim: true }; var g = lee(KB + d.id);
      if (base) { e.base = limpio(base); e.rev = base.rev || 0; e.firme = true; }
      else if (g && g.base && pend(d)) { e.base = g.base; e.rev = g.rev; e.firme = true; var I = {}; d.pres.cats.forEach(function (c) { c.it.forEach(function (x) { if (x.img) I[huella(x.img)] = x.img; }); }); e.base.pres.cats.forEach(function (c) { c.it.forEach(function (x) { if (I[x.img]) x.img = I[x.img]; }); }); }
      else e.base = limpio(d);
      if (!e.rev || e.base.pres.cats.some(function (c) { return !c.i || c.it.some(function (x) { return !x.i; }); })) { e.refs = d.pres.cats.map(function (c) { return { c: c, it: c.it.slice() }; }); e.rev = 0; }
      else if (!pend(d)) { var v = (lee(KV) || {})[d.id]; if (v && v < e.rev) e.rev = v; }
      return e;
    }
    /* los presupuestos de antes no traían identificadores: se toman los del servidor, en el mismo orden */
    function casar(e, srv) {
      var usa = {}; e.refs.forEach(function (r, k) { var s = srv.pres.cats[k]; if (!s || s.n !== r.c.n || usa[s.i]) s = srv.pres.cats.find(function (c) { return c.n === r.c.n && !usa[c.i]; }); var b = e.base.pres.cats[k]; if (!s) { r.c.i = r.c.i || nid(); if (b) b.i = r.c.i; s = { it: [] }; } else { usa[s.i] = 1; r.c.i = s.i; if (b) b.i = s.i; } var u2 = {}; r.it.forEach(function (x, j) { var y = s.it[j]; if (!y || (y.d || '') !== ((b && b.it[j] || x).d || '') || u2[y.i]) y = s.it.find(function (z) { return !u2[z.i] && (z.d || '') === ((b && b.it[j] || x).d || ''); }); x.i = y ? y.i : nid(); u2[x.i] = 1; if (b && b.it[j]) b.it[j].i = x.i; }); });
      e.refs = null;
    }
    function fotos(d, srv) { var I = {}, falta = false; d.pres.cats.forEach(function (c) { c.it.forEach(function (x) { if (x.img) I[huella(x.img)] = x.img; }); }); srv.pres.cats.forEach(function (c) { c.it.forEach(function (x) { if (typeof x.img === 'string' && x.img.charAt(0) === '~') { if (I[x.img]) x.img = I[x.img]; else falta = true; } }); }); return falta; }
    function persiste(d) { d = d || o.S(); if (!d || !d.subido) return; var e = ES[d.id]; if (e && e.base && !e.refs && pend(d)) { if (!lee(KB + d.id) || !e.gb) { e.gb = 1; pon(KB + d.id, { rev: e.rev, base: flaco(e.base) }); } } else if (!pend(d)) { pon(KB + d.id, null); if (e) e.gb = 0; } }
    function visto(d) { var v = lee(KV) || {}; if (v[d.id] !== d.rev) { v[d.id] = d.rev; pon(KV, v); } }

    /* envía lo mío y trae lo de los demás */
    function sinc(d) { var e = E(d); if (!d.subido) return Promise.resolve(false); if (e.va) { e.otra = true; return e.va; } e.va = uno(d, e).then(function (r) { e.va = null; if (e.otra) { e.otra = false; return sinc(d); } return r; }, function (x) { e.va = null; e.otra = false; throw x; }); return e.va; }
    function uno(d, e) {
      var act = d === o.S(), oc = act && o.ocupado(), ops = [], antes = d.upd, queda = pend(d) && (oc || !!e.refs); if (!e.refs) ponIds(d);
      if (!oc && !e.refs && pend(d)) ops = dif(e.base, limpio(d), true); if (ops.length) { guar = act; estado(); }
      return o.api('preSinc', { doc: d.id, rev: e.rev, ops: ops, ses: ses, ed: act ? o.ed() : '', fondo: act && o.activo() ? 0 : 1, conImg: e.conImg ? 1 : 0 }).then(function (r) {
        if (ES[d.id] !== e) return false; falla = 0; guar = false; if (act) { var g0 = can(e.gente); e.gente = r.gente || []; if (can(e.gente) !== g0) gente(); }
        if (r.borrado) { delete ES[d.id]; pon(KB + d.id, null); o.borrado(d, r.quien); return false; }
        if (r.falta) { delete ES[d.id]; d.rev = 0; return o.subir([d]).then(function () { return true; }); }
        if (d === o.S() && o.ocupado() && r.doc) { if (ops.length) { aplicar(e.base, copia(ops)); anota(ops); } estado(); return false; }
        var mas = false;
        if (r.doc) {
          var srv = o.arreglar(r.doc); if (fotos(d, srv) && !e.conImg) { e.conImg = 1; e.otra = true; if (ops.length) { aplicar(e.base, copia(ops)); anota(ops); } return false; } e.conImg = 0;
          if (e.refs) { casar(e, srv); ponIds(d); }
          var b2 = aplicar(copia(e.base), copia(ops)), mio = dif(b2, limpio(d)); srv.rev = r.rev; var nue = aplicar(copia(srv), mio), hubo = dif(limpio(d), limpio(nue)).length > 0; e.base = limpio(srv); e.gb = 0;
          if (hubo) o.puesto(d, function () { volcar(d, nue); }, r.cambios || []); d.num = srv.num; mas = mio.length > 0 && dif(e.base, limpio(d), true).length > 0;
        } else if (ops.length) { aplicar(e.base, copia(ops)); e.gb = 0; }
        if (r.mio === undefined && ops.length) { e.rev = -1; e.otra = true; } else e.rev = r.rev;
        d.rev = r.rev; if (queda) { if (e.refs === null && !oc) e.otra = true; } else if (d.upd === antes && !mas) d.upd = d.subido = r.upd || antes; else { d.subido = Math.min(antes, d.upd - 1); if (mas && d.upd === antes) e.otra = true; }
        if (act) { avisa(r.cambios || [], e.prim, ops, d); visto(d); } e.prim = false; anota(ops, d); persiste(d); o.guardarLocal(); estado(); return true;
      });
    }
    function anota(ops, d) { var t = Date.now(); ops.forEach(function (x) { if (x[0] === 'i') mios.set('i|' + x[1] + '|' + x[2], { v: x[3], t: t }); else if (x[0] === 'p') mios.set('p|' + x[1].join('.'), { v: x[2], t: t }); else if (x[0] === 'i+') ['d', 'q', 'p', 'u'].forEach(function (f) { mios.set('i|' + x[2].i + '|' + f, { v: x[2][f], t: t }); }); }); }

    /* ---------- cada cuánto ---------- */
    function pronto(ms) { clearTimeout(tS); tS = setTimeout(function () { var d = o.S(); if (d && d.subido && !d.muerto && navigator.onLine) sinc(d).catch(error); else estado(); }, ms == null ? 1200 : ms); }
    function error(e) { guar = false; falla++; if (e && e.message === 'SESION') falla = 9; estado(); }
    function ciclo() { clearTimeout(tP); var d = o.S(), e = d && ES[d.id], q = Date.now() - uso; tP = setTimeout(ciclo, falla ? Math.min(30000, 4000 * falla) : q > 300000 ? 15000 : e && e.gente.length ? 3500 : 7000); if (d && d.subido && !d.muerto && navigator.onLine && document.visibilityState === 'visible' && o.yo() && !(e && e.va)) sinc(d).catch(error); }
    ['keydown', 'pointerdown'].forEach(function (k) { document.addEventListener(k, function () { var dor = Date.now() - uso > 300000; uso = Date.now(); if (dor) ciclo(); }, true); });
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { uso = Date.now(); ciclo(); } });
    window.addEventListener('online', function () { falla = 0; ciclo(); }); window.addEventListener('offline', function () { estado(); });
    window.addEventListener('pagehide', function () { salir(o.S()); });
    /* al salir: lo que falte por enviar va en el último aviso (y queda también en este equipo) */
    function salir(d) {
      if (!d || !d.subido || d.muerto) return; var e = ES[d.id], s = o.ses(); if (!e || !s || !navigator.onLine) return; persiste(d); var ops = !e.refs && !e.va && pend(d) ? dif(e.base, limpio(d), true) : [], b = JSON.stringify({ action: 'preSinc', token: s.token, doc: d.id, rev: e.rev, ops: ops, ses: ses, salir: 1 });
      if (b.length > 60000) b = JSON.stringify({ action: 'preSinc', token: s.token, doc: d.id, rev: e.rev, ses: ses, salir: 1 }); try { fetch('../api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, credentials: 'same-origin', body: b, keepalive: true }).catch(function () { }); } catch (x) { }
    }

    /* ---------- barra: guardado, quién está e historial ---------- */
    function estado() { var b = document.querySelector('.jnB'); if (b) b.innerHTML = barra(true); }
    function barra(dentro) {
      var d = o.S(), e = d && ES[d.id], t, c = ''; if (!d || d.muerto) return dentro ? '' : '<span class="jnB"></span>';
      if (!d.subido) t = o.lleno(d) ? 'Todavía no está guardado: oprime Guardar' : ''; else if (!navigator.onLine) { t = pend(d) ? 'Sin internet: tus cambios están en este equipo y se suben al volver la señal' : 'Sin internet'; c = 'no'; } else if (falla > 1) { t = falla >= 9 ? 'Vuelve a entrar con tu usuario: tus cambios están en este equipo' : 'No se pudo guardar en la nube; se intenta de nuevo'; c = 'no'; } else if (pend(d) || guar) t = 'Guardando…'; else { t = '✓ Guardado'; c = 'ok'; }
      var h = t ? '<span class="e ' + c + '" role="status">' + t + '</span>' : ''; var ya = {};
      if (e) e.gente.forEach(function (g) { if (ya[g.u] || g.u === (o.yo() || {}).usuario) return; ya[g.u] = 1; h += '<span class="jnG" style="--jc:' + color(g.u) + '" title="' + esc(g.n) + ' está en este presupuesto"><i>' + esc(ini(g.n)) + '</i>' + esc(corto(g.n)) + '</span>'; });
      if (d.subido) h += '<button type="button" data-jnh>Historial</button>'; return dentro ? h : '<span class="jnB">' + h + '</span>';
    }
    document.addEventListener('click', function (ev) { if (ev.target.closest && ev.target.closest('[data-jnh]')) historial(); });
    function gente() { estado(); marcas(); }
    function marcas() {
      var d = o.S(), e = d && ES[d.id]; document.querySelectorAll('#presB tr.jnO').forEach(function (t) { t.classList.remove('jnO'); }); if (!e) return;
      e.gente.forEach(function (g) { var t = g.ed && fila(g.ed); if (t) { t.classList.add('jnO'); t.style.setProperty('--jc', color(g.u)); t.cells[0].dataset.q = corto(g.n); } });
    }
    function fila(id) { var w = buscar(o.S(), id); return w ? document.querySelector('#presB tr[data-k="' + w.k + '"][data-j="' + w.j + '"]') : null; }
    function resalta(ids) { ids.forEach(function (i) { var t = fila(i); if (t) { t.classList.remove('jnN'); void t.offsetWidth; t.classList.add('jnN'); setTimeout(function () { t.classList.remove('jnN'); }, 5200); } }); }

    /* ---------- avisos ---------- */
    var V = {};
    function tarjeta(k, u, n, html, bot, dura) {
      var p = document.getElementById('jnP'); if (!p) { p = document.createElement('div'); p.id = 'jnP'; p.setAttribute('aria-live', 'polite'); document.body.appendChild(p); } var v = V[k], el = v && v.el;
      if (!el) { el = document.createElement('div'); el.className = 'jnV'; p.appendChild(el); while (p.children.length > 4) { var a = p.firstChild; Object.keys(V).forEach(function (q) { if (V[q].el === a) quita(q); }); if (a.parentNode) a.remove(); } v = V[k] = { el: el }; }
      el.style.setProperty('--jc', color(u)); el.innerHTML = '<i>' + esc(ini(n)) + '</i><div>' + html + (bot && bot.length ? '<div class="bt">' + bot.map(function (b, j) { return '<button type="button"' + (b.p ? ' class="p"' : '') + ' data-b="' + j + '">' + esc(b.t) + '</button>'; }).join('') + '</div>' : '') + '</div><button type="button" class="x" title="Cerrar" aria-label="Cerrar">×</button>';
      el.onclick = function (ev) { var b = ev.target.closest('button'); if (!b) return; var f = b.dataset.b !== undefined && bot[+b.dataset.b].f; quita(k); if (f) f(); };
      clearTimeout(v.t); if (dura) { v.t = setTimeout(function () { quita(k); }, dura); el.onmouseenter = function () { clearTimeout(v.t); }; el.onmouseleave = function () { v.t = setTimeout(function () { quita(k); }, 4000); }; } return v;
    }
    function quita(k) { if (V[k]) { clearTimeout(V[k].t); V[k].el.remove(); delete V[k]; } }
    function quitaTodo() { Object.keys(V).forEach(quita); }
    var quien = function (c) { return c.u === (o.yo() || {}).usuario ? 'Tu otro equipo' : corto(c.n) || 'Otra persona'; };
    function avisa(L, prim, ops, d) {
      var yo = (o.yo() || {}).usuario, t = Date.now(), env = {}, ids = [], G = {}; (ops || []).forEach(function (x) { if (x[0] === 'i') env['i|' + x[1] + '|' + x[2]] = x[3]; });
      if (prim) L = L.filter(function (c) { return c.u !== yo; }); if (!L.length) return;
      if (prim) { var R = []; L.forEach(function (c) { var g = G[c.u] = G[c.u] || { n: corto(c.n), w: {} }; reunir(g.w, c.det, c.id); }); Object.keys(G).forEach(function (u) { Object.keys(G[u].w).forEach(function (k) { var f = frase(G[u].w[k], o); if (f) R.push('<li><b>' + esc(G[u].n) + '</b> ' + esc(f) + '</li>'); }); }); if (R.length) tarjeta('desde', L[0].u, L[0].n, '<b>Desde la última vez que entraste</b><ul>' + R.slice(0, 5).join('') + (R.length > 5 ? '<li>y ' + (R.length - 5) + ' cambios más</li>' : '') + '</ul>', [{ t: 'Ver historial', f: historial }], 30000); return; }
      L.forEach(function (c) {
        var nom = quien(c), det = (c.det || []).filter(function (x) {
          if (x.k === 'i' || x.k === 'i+') ids.push(x.i); if ((x.k !== 'i' && x.k !== 'p') || c.u === yo) return true; var k = x.k === 'i' ? 'i|' + x.i + '|' + x.f : 'p|' + x.f, m = mios.get(k), it = x.k === 'i' && CAMPO[x.f];
          /* los dos cambiaron el mismo dato al mismo tiempo: quedó el mío, que llegó después */
          if (it && k in env && can(env[k]) !== can(x.b)) { tarjeta('c' + k, c.u, c.n, '<b>' + esc(nom) + '</b> también cambió ' + art(x.f) + ' de ' + esc(q1(x.d)) + ': puso <b>' + esc(o.val(x.f, x.b)) + '</b> y quedó lo tuyo, <b>' + esc(o.val(x.f, env[k])) + '</b>.', [{ t: 'Dejar lo de ' + nom.split(' ')[0], f: function () { pone(x.i, x.f, x.b); } }, { t: 'Dejar lo mío', p: 1 }], 45000); return false; }
          if (it && m && t - m.t < 900000 && can(m.v) !== can(x.b)) { var v = m.v; mios.delete(k); tarjeta('c' + k, c.u, c.n, '<b>' + esc(nom) + '</b> cambió ' + art(x.f) + ' que habías puesto en ' + esc(q1(x.d)) + ', de <b>' + esc(o.val(x.f, x.a)) + '</b> a <b>' + esc(o.val(x.f, x.b)) + '</b>.', [{ t: 'Volver a lo mío', p: 1, f: function () { pone(x.i, x.f, v); } }, { t: 'Dejar así' }], 45000); return false; } return true;
        });
        var W = reunir({}, det, c.id); Object.keys(W).forEach(function (g) {
          var k = 'a' + c.u + '|' + g, v = V[k], w = v && v.g ? v.g : {}; reunir(w, det.filter(function (x) { return (/^(p|co)$/.test(x.k) || !x.ci ? '*' : x.ci) === g; }), c.id); var X = w[g], f = X && frase(X, o); if (!f) return;
          var bot = [], vivos = Object.keys(X.mas).concat(Object.keys(X.cam).map(function (z) { return X.cam[z].i; })).filter(function (i) { return buscar(d, i); }), men = Object.keys(X.men), idl = X.ids.slice();
          if (vivos.length) bot.push({ t: 'Ver', f: function () { o.ver(vivos[0], g); setTimeout(function () { resalta(vivos); }, 60); } });
          if (men.length) bot.push({ t: 'Recuperar', f: function () { devolver(idl, function (p) { return p[0] === 'i+' && men.indexOf(p[2].i) >= 0; }, men.length === 1 ? 'Se recuperó ' + q1(X.men[men[0]]) : 'Se recuperaron ' + men.length + ' ítems'); } }); else if (X.otros['c-'] || X.otros['c-q']) bot.push({ t: 'Recuperar', f: function () { devolver(idl, function (p) { return (p[0] === 'c+' && p[1].i === g) || (p[0] === 'i+' && p[1] === g); }, 'Se recuperó ' + X.c); } });
          tarjeta(k, c.u, c.n, '<b>' + esc(nom) + '</b> ' + esc(f), bot, bot.length ? 14000 : 10000).g = w;
        });
      });
      resalta(ids);
    }
    var art = function (f) { return (/^(q|u|img)$/.test(f) ? 'la ' : 'el ') + CAMPO[f][0]; };
    function pone(i, f, v) { var w = buscar(o.S(), i); if (!w) return o.toast('Ese ítem ya no está en el presupuesto'); o.puesto(o.S(), function () { if (v === undefined || v === null) delete w.x[f]; else w.x[f] = v; }, []); o.tocado(); resalta([i]); }
    function devolver(ids, filtro, txt) { var d = o.S(); return o.api('preHistorial', { doc: d.id, inv: ids }).then(function (r) { if (d !== o.S()) return; var O = (r.ops || []).filter(filtro || function () { return true; }); if (!O.length) return o.toast('Ese cambio ya no se puede deshacer'); ponIds(d); var a = limpio(d), n = aplicar(copia(d), O); if (!dif(a, limpio(n)).length) return o.toast('Ya está como antes de ese cambio'); o.puesto(d, function () { volcar(d, n); }, []); o.tocado(); o.toast(txt || 'Listo: quedó como antes de ese cambio'); resalta(O.map(function (p) { return p[0] === 'i+' ? p[2].i : p[0] === 'i' ? p[1] : ''; }).filter(Boolean)); }).catch(function (e) { o.toast('No se pudo: ' + e.message); }); }

    /* ---------- historial ---------- */
    function historial() {
      var d = o.S(); if (!navigator.onLine) return o.toast('El historial necesita internet'); var m = document.createElement('div'); m.id = 'jnH'; m.innerHTML = '<div class="c" role="dialog" aria-modal="true" aria-label="Historial del presupuesto"><header><b>Historial del presupuesto</b><button type="button" data-x title="Cerrar" aria-label="Cerrar">×</button></header><div class="l"><p>Cargando…</p></div></div>'; var y = document.getElementById('jnH'); if (y) y.remove(); document.body.appendChild(m);
      var G = [], cerrar = function () { m.remove(); document.removeEventListener('keydown', tec); }, tec = function (e) { if (e.key === 'Escape') cerrar(); }; document.addEventListener('keydown', tec); m.querySelector('[data-x]').focus();
      m.onclick = function (e) { if (e.target === m || e.target.closest('[data-x]')) return cerrar(); var b = e.target.closest('[data-d]'); if (b) { var g = G[+b.dataset.d]; cerrar(); devolver(g.ids); } };
      (pend(d) ? sinc(d).catch(function () { }) : Promise.resolve()).then(function () { return o.api('preHistorial', { doc: d.id }); }).then(function (r) {
        /* lo que una persona hizo seguido (menos de 10 minutos entre cambio y cambio) va en una sola línea */
        (r.items || []).forEach(function (x) { var f = new Date(x.f.replace(' ', 'T') + 'Z').getTime(), u = G[G.length - 1]; if (u && u.u === x.u && u.f0 - f < 600000) { u.L.unshift(x); u.f0 = f; } else G.push({ u: x.u, n: x.n, f: f, f0: f, L: [x] }); });
        var dia = '', h = ''; G.forEach(function (g, j) { var w = {}, F = new Date(g.f), z = F.toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }); g.L.forEach(function (x) { reunir(w, x.det, x.id); }); g.ids = g.L.map(function (x) { return x.id; }); var T = Object.keys(w).map(function (k) { return frase(w[k], o); }).filter(Boolean), pu = g.L.some(function (x) { return (x.det || []).some(function (y) { return !/^(nuevo|todo|resta)$/.test(y.k); }); }); if (!T.length) return; if (z !== dia) { dia = z; h += '<h4>' + z.charAt(0).toUpperCase() + z.slice(1) + '</h4>'; } h += '<div class="r" style="--jc:' + color(g.u) + '"><i>' + esc(ini(g.n)) + '</i><div class="t"><b>' + esc(corto(g.n)) + '</b> ' + T.slice(0, 6).map(esc).join('; ') + (T.length > 6 ? ' y más' : '') + '<small>' + F.toLocaleTimeString('es-CO', { hour: 'numeric', minute: '2-digit' }) + '</small></div>' + (pu ? '<button type="button" data-d="' + j + '">Deshacer</button>' : '') + '</div>'; });
        m.querySelector('.l').innerHTML = h || '<p>Todavía no hay cambios anotados. Desde ahora, aquí queda quién cambió qué y cuándo.</p>';
      }).catch(function (e) { m.querySelector('.l').innerHTML = '<p>No se pudo cargar: ' + esc(e.message) + '</p>'; });
    }
    ciclo();
    return { sinc: sinc, pronto: pronto, pend: pend, persiste: persiste, enlazar: E, conBase: function (d) { return !!ES[d.id] || !!lee(KB + d.id); }, soltar: function (id) { delete ES[id]; pon(KB + id, null); }, salir: salir, barra: barra, marcas: marcas, estado: estado, quitaTodo: quitaTodo, tarjeta: tarjeta, historial: historial, ponIds: ponIds,
      foto: function () { var d = o.S(); ponIds(d); return { id: d.id, d: limpio(d) }; },
      /* deshace lo mío sin tocar lo que otros hicieron mientras tanto */
      volver: function (a, b) { var d = o.S(); if (d.id !== a.id) { o.toast('Ese presupuesto ya no está abierto'); return false; } var n = aplicar(copia(d), dif(b.d, a.d)); o.puesto(d, function () { volcar(d, n); }, []); o.tocado(); return true; }, _: { dif: dif, aplicar: aplicar, volcar: volcar, huella: huella, limpio: limpio } };
  };
})();
