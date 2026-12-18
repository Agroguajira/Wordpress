/* AcuiSuite · Manual y ayuda: se abre como una pestaña más de la herramienta (no es ventana emergente).
   Índice por categorías a la izquierda, buscador por título y contenido, artículo con ruta e imprimir. */
(function () {
  if (window.acuiManualAbrir) return;
  var enInicio = !!document.getElementById('suiteInicio');
  var B = enInicio ? './' : '../';
  var VER = ((document.querySelector('script[src*="manual.js"]') || {}).src || '').replace(/.*[?&]v=([\d.]+).*/, '$1');
  if (!/^[\d.]+$/.test(VER)) VER = '1';
  var p = location.pathname;
  var HER = enInicio ? 'inicio' : /\/panel\//.test(p) ? 'panel' : /acuipresupuesto/.test(p) ? 'presupuesto' : /acuivisita/.test(p) ? 'visita' :
    /acuifeed/.test(p) ? 'feed' : /acuivol/.test(p) ? 'vol' : /acuiagua/.test(p) ? 'agua' : /acuiform/.test(p) ? 'form' : 'inicio';
  var M = null, abierto = false, actual = null, ocultos = [], abCat = null;
  /* ícono y color de cada sección */
  var CATI = [[/presupuesto|proyecci|ciclos|insumos|guardados/i, '#178a36', '<path d="M5 3h11l3 3v15H5z"/><path d="M9 10h6M9 14h6M9 18h3"/>'], [/visita|informe|monitoreo|cliente/i, '#0d58b0', '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3h6v3H9zM9 12l2 2 4-4"/>'], [/feed|alimento|inventario|formular/i, '#c2620c', '<path d="M6 8h12l1 12H5z"/><path d="M8 8c0-3 1-4 4-4s4 1 4 4"/>'], [/volumen|estanque/i, '#0a7ea0', '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v12c0 1.700 3.600 3 8 3s8-1.300 8-3V6"/>'], [/agua|seguimiento|evaluar|rangos|par[aá]metros/i, '#0a84c6', '<path d="M12 3s6 6.500 6 11a6 6 0 0 1-12 0c0-4.500 6-11 6-11z"/>'], [/f[oó]rmula/i, '#7b3fd1', '<path d="M10 3v6L4.500 18.500A2 2 0 0 0 6.200 21h11.600a2 2 0 0 0 1.700-2.500L14 9V3"/><path d="M8.500 3h7M7.500 15h9"/>'], [/panel|equipo|cuentas|mensaje/i, '#35507a', '<path d="M3 21h18M5 21V7l7-4 7 4v14"/><path d="M9 10h1M14 10h1M9 14h1M14 14h1"/>'], [/perfil|copias|internet|preguntas/i, '#5b6b80', '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'], [/bot[oó]n/i, '#0d58b0', '<rect x="3" y="7" width="18" height="10" rx="5"/><circle cx="16" cy="12" r="2.500"/>'], [/./, '#0d58b0', '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.500v.01"/>']];
  function iconoCat(n) { var x = CATI.filter(function (c) { return c[0].test(n); })[0]; return '<i style="background:' + x[1] + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + x[2] + '</svg></i>'; }

  function esc(t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function plano(h) { return String(h || '').replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ').replace(/&[a-z]+;/g, ' ').replace(/\s+/g, ' ').trim(); }
  function norm(t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function cargar(src) { return new Promise(function (ok, mal) { var s = document.createElement('script'); s.src = src; s.onload = ok; s.onerror = mal; document.head.appendChild(s); }); }

  function datos() {
    if (M) return Promise.resolve(M);
    /* en el inicio el manual trae todas las herramientas: una categoría por herramienta */
    var TODAS = [['presupuesto', 'Presupuesto y Proyección'], ['visita', 'Visita'], ['feed', 'Feed'], ['vol', 'Volumen'], ['agua', 'Monitoreo'], ['form', 'Fórmula']];
    try { var rs = ((JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null') || {}).user || {}).rol; if (rs === 'super' || rs === 'admin') TODAS.push(['panel', 'Panel de administración']); } catch (e) {}
    var L = [cargar(B + 'comun/manual/comun.js?v=' + VER)].concat((HER === 'inicio' ? ['inicio'].concat(TODAS.map(function (x) { return x[0]; })) : [HER]).map(function (x) { return cargar(B + 'comun/manual/' + x + '.js?v=' + VER); }));
    return Promise.all(L).then(function () {
      var X = window.ACUI_MAN || {}, H = X[HER] || X.inicio || { titulo: 'AcuiSuite', cats: [] }, C = X.comun || { cats: [] }, cats = (H.cats || []).slice();
      if (HER === 'inicio') {
        var cm = []; (C.cats || []).forEach(function (c) { cm = cm.concat(c.a); });
        cats.push({ n: 'Botones del encabezado', a: cm.filter(function (a) { return a.id === 'c-barra'; }) });
        TODAS.forEach(function (x) { var T = X[x[0]]; if (!T) return; var A = []; T.cats.forEach(function (c) { (c.a || []).forEach(function (a) { var b = {}; for (var k in a) b[k] = a[k]; b.id = x[0] + '.' + a.id; A.push(b); }); }); cats.push({ n: x[1], a: A }); });
        cats.push({ n: 'Perfil, copias y sin internet', a: cm.filter(function (a) { return a.id !== 'c-barra'; }) });
      } else cats = cats.concat(C.cats || []);
      var arts = [];
      cats.forEach(function (c, ci) { (c.a || []).forEach(function (a) { a.cat = c.n; a.ci = ci; a.txt = norm(a.t + ' ' + plano(a.h) + ' ' + (a.k || '')); arts.push(a); }); });
      M = { titulo: H.titulo || 'AcuiSuite', cats: cats, arts: arts };
      return M;
    });
  }

  function css() {
    if (document.getElementById('acuiManCss')) return;
    var st = document.createElement('style'); st.id = 'acuiManCss';
    st.textContent =
      '#acuiMan{--mb:#fff;--mt:#14233a;--ml:#dde5ef;--mm:#5b6b80;--ms:#eef4fb;--ma:#0d58b0;--mn:#fff8e1;font-family:Nunito,"Segoe UI",system-ui,sans-serif;color:var(--mt);width:min(90%,1500px);max-width:none;margin:18px auto 30px;padding:0 14px;box-sizing:border-box}' +
      'html.acuiOscuro #acuiMan{--mb:#14212f;--mt:#e6edf6;--ml:#2a3b52;--mm:#9fb0c4;--ms:#1a2c42;--ma:#5fb0ff;--mn:#2e2a14}' +
      '#acuiMan *{box-sizing:border-box}#acuiMan .mtop{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}' +
      '#acuiMan .mtop h1{margin:0;font-size:24px;font-weight:700;flex:1;min-width:220px}#acuiMan .mtop h1 small{display:block;font-size:13.5px;color:var(--mm);font-weight:700;margin-top:2px}' +
      '#acuiMan button{font:inherit;cursor:pointer}#acuiMan .mvol{border:0;border-radius:12px;padding:10px 16px;background:linear-gradient(180deg,#1677d4,#0b4a98);color:#fff;font-weight:700;font-size:14.5px}#acuiMan .mvol:hover{background:#0b3d9c}' +
      '#acuiMan .mnGrid{display:grid;grid-template-columns:320px minmax(0,1fr);gap:20px;align-items:start}' +
      '#acuiMan .mside{background:var(--mb);border:1px solid var(--ml);border-radius:14px;overflow:hidden;position:sticky;top:12px;max-height:calc(100vh - 24px);display:flex;flex-direction:column}' +
      '#acuiMan .mbus{display:flex;align-items:center;gap:8px;padding:12px 14px;border-bottom:1px solid var(--ml)}#acuiMan .mbus svg{width:20px;height:20px;color:var(--mm);flex:none}' +
      '#acuiMan .mbus input{flex:1;min-width:0;border:0;outline:0;background:none;color:var(--mt);font:inherit;font-size:15.5px}#acuiMan .mbus button{border:0;background:none;color:var(--mm);font-size:18px;padding:0 2px}' +
      '#acuiMan .mlist{overflow:auto;padding:6px 0 12px}#acuiMan .mcat{margin:14px 18px 4px;font-size:12.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--mm)}' +
      '#acuiMan .mlist{padding:8px}#acuiMan .msec{border-radius:12px;margin-bottom:2px}#acuiMan .msec.mab{background:var(--ms);margin-bottom:6px}' +
      '#acuiMan .mplg{display:flex;align-items:center;gap:11px;width:100%;min-height:50px;text-align:left;border:0;border-radius:12px;background:none;color:var(--mt);padding:7px 10px;font-size:15px;line-height:1.25;font-weight:700}#acuiMan .mplg i{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;color:#fff;flex:none}#acuiMan .mplg i svg{width:19px;height:19px}#acuiMan .mplg span{flex:1;min-width:0}#acuiMan .mplg small{display:block;font-size:12.5px;font-weight:600;color:var(--mm)}#acuiMan .mplg .mfl{width:18px;height:18px;color:var(--mm);flex:none;transition:transform .18s}#acuiMan .mplg[aria-expanded=true] .mfl{transform:rotate(180deg)}#acuiMan .mplg:hover{background:var(--ms)}#acuiMan .mplg.on{background:var(--ms);color:var(--ma)}#acuiMan button:focus-visible{outline:3px solid #22c6f4;outline-offset:-2px}' +
      '#acuiMan .mart{display:block;width:100%;text-align:left;border:0;background:none;color:var(--mt);padding:8px 12px;font-size:14.5px;line-height:1.35;border-radius:9px}#acuiMan .mart1{padding:0 8px 9px 22px;margin-left:14px;position:relative}#acuiMan .mart1:before{content:"";position:absolute;left:12px;top:2px;bottom:12px;width:2px;border-radius:2px;background:var(--ml)}' +
      '#acuiMan .mart:hover{background:var(--mb)}#acuiMan .mart.on{background:var(--ma);color:var(--mb);font-weight:700}#acuiMan .mart.on small{color:inherit;opacity:.85}@media (prefers-reduced-motion:reduce){#acuiMan .mplg .mfl{transition:none}}' +
      '#acuiMan .mres{margin:10px 18px 2px;font-size:13px;color:var(--mm);font-weight:700}#acuiMan .mart small{display:block;color:var(--mm);font-size:12.5px;margin-top:2px}' +
      '#acuiMan .mcont{background:var(--mb);border:1px solid var(--ml);border-radius:14px;padding:26px 34px 30px;min-height:420px}' +
      '#acuiMan .mruta{font-size:13.5px;color:var(--mm);font-weight:700}#acuiMan .mruta a{color:var(--mm);text-decoration:none}#acuiMan .mruta a:hover{text-decoration:underline}' +
      '#acuiMan .mhead{display:flex;align-items:flex-start;gap:10px;border-bottom:1px solid var(--ml);padding-bottom:12px;margin-bottom:16px}#acuiMan .mhead h2{margin:4px 0 0;font-size:28px;line-height:1.2;font-weight:700;flex:1}' +
      '#acuiMan .mimp{border:1px solid var(--ml);background:none;color:var(--ma);border-radius:10px;padding:8px 10px;display:flex;align-items:center;gap:6px;font-weight:700;font-size:13.5px}#acuiMan .mimp svg{width:18px;height:18px}' +
      '#acuiMan .mtx{font-size:16px;line-height:1.65}#acuiMan .mtx h3{font-size:19px;margin:22px 0 6px}#acuiMan .mtx h4{font-size:16.5px;margin:16px 0 4px}#acuiMan .mtx p{margin:8px 0}' +
      '#acuiMan .mtx ul,#acuiMan .mtx ol{margin:6px 0 10px;padding-left:24px}#acuiMan .mtx li{margin:4px 0}' +
      '#acuiMan .mtx table{border-collapse:collapse;margin:10px 0;width:100%;font-size:14.5px}#acuiMan .mtx th,#acuiMan .mtx td{white-space:normal;border:1px solid var(--ml);padding:7px 10px;text-align:left;vertical-align:top}#acuiMan .mtx th{background:var(--ms);color:var(--mt)!important;font-weight:700}#acuiMan .mtx td{color:var(--mt)}' +
      '#acuiMan .mtx .nota{border-left:4px solid var(--ma);background:var(--ms);padding:10px 14px;border-radius:0 10px 10px 0;margin:12px 0}' +
      '#acuiMan .mtx .ojo{border-left:4px solid #e0a800;background:var(--mn);padding:10px 14px;border-radius:0 10px 10px 0;margin:12px 0}' +
      '#acuiMan .mtx kbd,#acuiMan .mtx .bt{display:inline-block;border:1px solid var(--ml);border-radius:7px;padding:0 7px;font-weight:700;background:var(--ms);font-size:.92em;white-space:nowrap}' +
      '#acuiMan mark{background:#ffe58a;color:#14233a;border-radius:3px;padding:0 2px}' +
      '#acuiMan .mpie{display:flex;justify-content:space-between;gap:10px;margin-top:26px;padding-top:14px;border-top:1px solid var(--ml);flex-wrap:wrap}' +
      '#acuiMan .mpie button{border:1px solid var(--ml);background:none;color:var(--ma);border-radius:10px;padding:9px 14px;font-weight:700;font-size:14px;max-width:48%;text-align:left}' +
      '#acuiMan .mdud{margin-top:18px;font-size:14px;color:var(--mm)}#acuiMan .mdud button{border:0;background:none;color:var(--ma);font-weight:700;padding:0;text-decoration:underline}' +
      '#acuiMan .mind{display:none}' +
      '@media (max-width:860px){#acuiMan .mnGrid{grid-template-columns:minmax(0,1fr)}#acuiMan .mtx{overflow-x:auto;overflow-wrap:anywhere}#acuiMan .mside{position:static;max-height:none}#acuiMan .mside .mlist{display:none}#acuiMan .mside.ver .mlist{display:block;max-height:60vh}' +
      '#acuiMan .mind{display:block;width:100%;border:0;border-top:1px solid var(--ml);background:var(--ms);color:var(--mt);font-weight:700;padding:11px;font-size:14.5px}#acuiMan .mcont{padding:18px 16px 22px}#acuiMan .mhead h2{font-size:23px}#acuiMan .mtx{font-size:15.5px}}' +
      '@media print{body.acuiManImp>*:not(#acuiMan){display:none!important}body.acuiManImp #acuiMan .mtop,body.acuiManImp #acuiMan .mside,body.acuiManImp #acuiMan .mpie,body.acuiManImp #acuiMan .mimp,body.acuiManImp #acuiMan .mdud{display:none!important}' +
      'body.acuiManImp #acuiMan{max-width:none;margin:0;padding:0;--mb:#fff;--mt:#000;--ml:#ccc;--ms:#f2f2f2}body.acuiManImp #acuiMan .mnGrid{display:block}body.acuiManImp #acuiMan .mcont{border:0;padding:0}html.acuiConPie body.acuiManImp{padding:0!important}}';
    document.head.appendChild(st);
  }

  var LUPA = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>';
  var IMP = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>';

  function lista(q) {
    var h = '', qn = norm(q).trim(), pal = qn.split(/\s+/).filter(Boolean);
    if (pal.length) {
      var R = M.arts.filter(function (a) { return pal.every(function (w) { return a.txt.indexOf(w) >= 0; }); });
      R.sort(function (x, y) { var tx = pal.every(function (w) { return norm(x.t).indexOf(w) >= 0; }), ty = pal.every(function (w) { return norm(y.t).indexOf(w) >= 0; }); return (ty ? 1 : 0) - (tx ? 1 : 0); });
      h += '<div class="mres">' + (R.length ? R.length + (R.length === 1 ? ' artículo encontrado' : ' artículos encontrados') : 'No encontramos nada con «' + esc(q) + '». Prueba con otra palabra.') + '</div>';
      R.forEach(function (a) { h += '<button type="button" class="mart' + (a === actual ? ' on' : '') + '" data-a="' + esc(a.id) + '">' + esc(a.t) + '<small>' + esc(a.cat) + '</small></button>'; });
      return h;
    }
    M.cats.forEach(function (c) {
      if (!(c.a || []).length) return;
      var ab = abCat === c.n, una = c.a.length === 1;
      /* una sección con un solo tema lo abre de una vez; las demás se abren y se cierran al tocarlas */
      if (una) { h += '<div class="msec"><button type="button" class="mplg muna' + (c.a[0] === actual ? ' on' : '') + '" data-a="' + esc(c.a[0].id) + '">' + iconoCat(c.n) + '<span>' + esc(c.n) + '</span></button></div>'; return; }
      h += '<div class="msec' + (ab ? ' mab' : '') + '"><button type="button" class="mplg" data-cat="' + esc(c.n) + '" aria-expanded="' + ab + '">' + iconoCat(c.n) + '<span>' + esc(c.n) + '<small>' + c.a.length + ' temas</small></span><svg class="mfl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></button>';
      if (!ab) { h += '</div>'; return; } h += '<div class="mart1">';
      (c.a || []).forEach(function (a) { h += '<button type="button" class="mart' + (a === actual ? ' on' : '') + '" data-a="' + esc(a.id) + '">' + esc(a.t) + '</button>'; });
      h += '</div></div>';
    });
    return h;
  }

  function marcar(html, q) {
    var pal = norm(q).trim().split(/\s+/).filter(function (w) { return w.length > 1; });
    if (!pal.length) return html;
    var d = document.createElement('div'); d.innerHTML = html;
    var w = document.createTreeWalker(d, NodeFilter.SHOW_TEXT), nodos = [], n;
    while ((n = w.nextNode())) nodos.push(n);
    nodos.forEach(function (t) {
      var s = t.nodeValue, ns = norm(s), pos = [];
      pal.forEach(function (p) { var i = ns.indexOf(p); while (i >= 0) { pos.push([i, i + p.length]); i = ns.indexOf(p, i + p.length); } });
      if (!pos.length) return;
      pos.sort(function (a, b) { return a[0] - b[0]; });
      var f = document.createDocumentFragment(), k = 0;
      pos.forEach(function (r) { if (r[0] < k) return; f.appendChild(document.createTextNode(s.slice(k, r[0]))); var m = document.createElement('mark'); m.textContent = s.slice(r[0], r[1]); f.appendChild(m); k = r[1]; });
      f.appendChild(document.createTextNode(s.slice(k)));
      t.parentNode.replaceChild(f, t);
    });
    return d.innerHTML;
  }

  function articulo(a) {
    if (actual !== a) abCat = a.cat;   // al abrir un tema se ve su sección
    actual = a;
    var W = document.getElementById('acuiMan'); if (!W) return;
    var q = W.querySelector('.mbus input').value, i = M.arts.indexOf(a), ant = M.arts[i - 1], sig = M.arts[i + 1];
    W.querySelector('.mcont').innerHTML =
      '<div class="mruta"><a href="#" data-ini>Manual de ' + esc(M.titulo) + '</a> › ' + esc(a.cat) + '</div>' +
      '<div class="mhead"><h2>' + esc(a.t) + '</h2><button type="button" class="mimp" data-imp title="Imprimir este artículo">' + IMP + 'Imprimir</button></div>' +
      '<div class="mtx">' + marcar(a.h, q) + '</div>' +
      '<div class="mdud">¿No encontraste lo que buscabas? <button type="button" data-sug>Escríbenos una sugerencia</button> y lo agregamos al manual.</div>' +
      '<div class="mpie">' + (ant ? '<button type="button" data-a="' + esc(ant.id) + '">← ' + esc(ant.t) + '</button>' : '<span></span>') + (sig ? '<button type="button" data-a="' + esc(sig.id) + '" style="text-align:right">' + esc(sig.t) + ' →</button>' : '') + '</div>';
    if (!q) W.querySelector('.mlist').innerHTML = lista('');
    W.querySelectorAll('.mart').forEach(function (b) { b.classList.toggle('on', b.dataset.a === a.id); });
    W.querySelector('.mside').classList.remove('ver');
    try { history.replaceState(history.state, '', '#manual/' + encodeURIComponent(a.id)); } catch (e) {}
    var top = W.getBoundingClientRect().top + window.scrollY - 10;
    if (window.scrollY > top) window.scrollTo(0, top);
  }

  function ocultar() {
    ocultos = [];
    Array.prototype.forEach.call(document.body.children, function (el) {
      if (el.id === 'acuiMan' || el.id === 'acuiBarra' || el.id === 'acuiTitulo' || el.id === 'acuiPieBar' || /^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(el.tagName)) return;
      if (el.classList.contains('acuiPie') || el.classList.contains('acuiManQueda') || el.querySelector('#acuiApps')) return;
      if (getComputedStyle(el).position === 'fixed') return;
      if (el.style.display === 'none') return;
      ocultos.push([el, el.style.display]); el.style.display = 'none';
    });
  }
  function cerrar(sinHist) {
    var W = document.getElementById('acuiMan'); if (!W) return;
    W.remove(); abierto = false;
    ocultos.forEach(function (x) { x[0].style.display = x[1]; }); ocultos = [];
    document.body.classList.remove('acuiManAbierto');
    if (!sinHist && /^#manual/.test(location.hash)) { try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {} }
    window.scrollTo(0, 0);
    try { window.dispatchEvent(new CustomEvent('acuiManual', { detail: { abierto: false } })); } catch (e) {}
  }
  window.acuiManualCerrar = cerrar;

  window.acuiManualAbrir = function (idArt) {
    css();
    datos().then(function () {
      var W = document.getElementById('acuiMan');
      if (!W) {
        W = document.createElement('div'); W.id = 'acuiMan';
        var nomHer = enInicio ? 'Volver al inicio' : 'Volver a ' + M.titulo;
        W.innerHTML = '<div class="mtop"><h1>Manual y ayuda<small>' + esc(M.titulo) + ' · busca cualquier duda o recorre el índice</small></h1><button type="button" class="mvol" data-vol>← ' + esc(nomHer) + '</button></div>' +
          '<div class="mnGrid"><aside class="mside"><label class="mbus">' + LUPA + '<input type="search" placeholder="Buscar en el manual" aria-label="Buscar en el manual"><button type="button" data-lim title="Borrar búsqueda" hidden>✕</button></label>' +
          '<button type="button" class="mind" data-ind>☰ Ver el índice del manual</button><nav class="mlist"></nav></aside><article class="mcont"></article></div>';
        ocultar();
        var ref = document.getElementById('acuiBarra'), cola = document.querySelector('.acuiManQueda');
        if (cola) cola.parentNode.insertBefore(W, cola.nextSibling);
        else if (ref && ref.parentNode === document.body) ref.parentNode.insertBefore(W, ref.nextSibling);
        else { var hd = document.querySelector('#acuiApps'); var top = hd ? hd.closest('body > *') : null; if (top) top.parentNode.insertBefore(W, top.nextSibling); else document.body.insertBefore(W, document.body.firstChild); }
        document.body.classList.add('acuiManAbierto');
        abierto = true;
        var inp = W.querySelector('.mbus input'), lim = W.querySelector('[data-lim]'), nav = W.querySelector('.mlist');
        actual = null; nav.innerHTML = lista('');
        var tq = 0;
        inp.addEventListener('input', function () {
          lim.hidden = !inp.value; clearTimeout(tq);
          tq = setTimeout(function () { nav.innerHTML = lista(inp.value); W.querySelector('.mside').classList.add('ver'); if (actual) articulo(actual); W.querySelector('.mside').classList.add('ver'); }, 120);
        });
        inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var b = nav.querySelector('.mart'); if (b) b.click(); } });
        lim.onclick = function () { inp.value = ''; lim.hidden = true; nav.innerHTML = lista(''); if (actual) articulo(actual); inp.focus(); };
        W.addEventListener('click', function (e) {
          var t = e.target.closest('[data-cat],[data-a],[data-vol],[data-imp],[data-ini],[data-sug],[data-ind]'); if (!t) return;
          if (t.hasAttribute('data-cat')) { abCat = abCat === t.dataset.cat ? null : t.dataset.cat; var sc = nav.scrollTop; nav.innerHTML = lista(''); nav.scrollTop = sc; var nb = nav.querySelector('[aria-expanded=true]') || [].filter.call(nav.querySelectorAll('[data-cat]'), function (x) { return x.dataset.cat === t.dataset.cat; })[0]; if (nb) nb.focus({ preventScroll: true }); return; }
          if (t.hasAttribute('data-ini')) { e.preventDefault(); articulo(M.arts[0]); return; }
          if (t.hasAttribute('data-vol')) { cerrar(); return; }
          if (t.hasAttribute('data-ind')) { W.querySelector('.mside').classList.toggle('ver'); return; }
          if (t.hasAttribute('data-sug')) { if (window.acuiSugerir) window.acuiSugerir(); else alert('Inicia sesión para enviar sugerencias.'); return; }
          if (t.hasAttribute('data-imp')) { document.body.classList.add('acuiManImp'); setTimeout(function () { window.print(); setTimeout(function () { document.body.classList.remove('acuiManImp'); }, 400); }, 50); return; }
          var a = M.arts.filter(function (x) { return x.id === t.dataset.a; })[0]; if (a) articulo(a);
        });
        try { if (!/^#manual/.test(location.hash)) history.pushState({ acuiMan: 1 }, '', '#manual'); } catch (e) {}
        try { window.dispatchEvent(new CustomEvent('acuiManual', { detail: { abierto: true } })); } catch (e) {}
      }
      var a = M.arts.filter(function (x) { return x.id === idArt; })[0] || M.arts[0];
      if (a) articulo(a);
      window.scrollTo(0, 0);
    }).catch(function () { alert('No se pudo cargar el manual. Revisa la conexión e intenta de nuevo.'); });
  };
  window.addEventListener('popstate', function () { if (abierto && !/^#manual/.test(location.hash)) cerrar(true); });
})();
