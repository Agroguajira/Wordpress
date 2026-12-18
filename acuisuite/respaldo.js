/* AcuiSuite · Copia de seguridad
   Crear copia: guarda en un archivo todo lo de este equipo (todas las herramientas, informes, fotos y firmas de AcuiVisita)
   y, si eres super usuario o administrador, también lo de la nube de tu cuenta (clientes, granjas, informes, presupuestos,
   usuarios con su firma y las fotos).
   Restaurar copia: vuelve a poner esos datos sin borrar ni pisar lo que sea más nuevo. */
(function () {
  if (window.AcuiRespaldo) return;
  var base = (document.currentScript && document.currentScript.src || location.href).replace(/respaldo\.js.*$/, '');
  var VER = '';
  function ses() { try { return JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); } catch (e) { return null; } }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function puedeNube(s) { return !!(s && s.token && s.user && (s.user.rol === 'super' || s.user.rol === 'admin')); }
  async function api(action, datos) {
    var s = ses();
    var r = await fetch(base + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, credentials: 'same-origin', body: JSON.stringify(Object.assign({ action: action, token: s && s.token }, datos || {})) });
    var j = await r.json();
    if (!j.ok) throw new Error(j.error === 'SESION' ? 'Tu sesión se cerró. Vuelve a entrar.' : (j.error || 'Error del servidor'));
    return j;
  }
  /* ---------- IndexedDB de AcuiVisita ---------- */
  function abrirIdb() {
    return new Promise(function (ok) {
      try {
        var r = indexedDB.open('acuivisita', 1);
        r.onupgradeneeded = function () { r.result.createObjectStore('kv'); };
        r.onsuccess = function () { ok(r.result); };
        r.onerror = function () { ok(null); };
      } catch (e) { ok(null); }
    });
  }
  function idbTodo(db) {
    return new Promise(function (ok) {
      var o = {}, t = db.transaction('kv', 'readonly').objectStore('kv').openCursor();
      t.onsuccess = function () { var c = t.result; if (c) { o[String(c.key)] = c.value; c.continue(); } else ok(o); };
      t.onerror = function () { ok(o); };
    });
  }
  function idbGet(db, k) { return new Promise(function (ok) { var r = db.transaction('kv', 'readonly').objectStore('kv').get(k); r.onsuccess = function () { ok(r.result == null ? null : r.result); }; r.onerror = function () { ok(null); }; }); }
  function idbSet(db, k, v) { return new Promise(function (ok, mal) { var t = db.transaction('kv', 'readwrite'); t.objectStore('kv').put(v, k); t.oncomplete = function () { ok(); }; t.onerror = function () { mal(t.error); }; }); }

  /* ---------- ventana ---------- */
  var CSS = '#acuiCopia{position:fixed;inset:0;z-index:2147483000;background:rgba(5,20,45,.6);display:grid;place-items:center;padding:16px;font-family:Nunito,system-ui,sans-serif}' +
    '#acuiCopia .cj{background:#fff;color:#14304f;border-radius:18px;max-width:520px;width:100%;max-height:92vh;overflow:auto;padding:22px 22px 18px;box-shadow:0 20px 60px rgba(0,0,0,.35)}' +
    '#acuiCopia h2{margin:0 0 6px;font-size:21px;font-weight:700;color:#0a2a5e}#acuiCopia p{margin:6px 0;font-size:14.5px;line-height:1.45}' +
    '#acuiCopia .bt{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}#acuiCopia button{font:inherit;font-weight:700;font-size:15px;border-radius:11px;padding:10px 16px;cursor:pointer;border:1.5px solid #c9d8ea;background:#fff;color:#0a2a5e}' +
    '#acuiCopia button.pri{background:linear-gradient(180deg,#25c3ff,#079ee6);border-color:transparent;color:#fff}#acuiCopia button:disabled{opacity:.55;cursor:default}' +
    '#acuiCopia .op{display:block;background:#f2f7fc;border:1px solid #dbe7f3;border-radius:12px;padding:10px 12px;margin-top:8px;font-size:14.5px}#acuiCopia .op input{margin-right:8px;transform:scale(1.2)}' +
    '#acuiCopia .op small{display:block;color:#5a6f86;margin:3px 0 0 26px}#acuiCopia .pr{margin-top:12px;font-weight:700;color:#0a6fb0;min-height:20px}#acuiCopia .mal{color:#c62828}#acuiCopia .ok{color:#1b7f3b}' +
    '#acuiCopia ul{margin:6px 0 0;padding-left:20px;font-size:14px}' +
    '#acuiCopia .auto{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;background:#e9f7ee;border:1px solid #bfe5cb;border-radius:12px;padding:10px 12px;margin:10px 0 4px;font-size:14px}#acuiCopia .auto b{color:#156b33}#acuiCopia .auto span{flex:1;min-width:160px;color:#2d5a3c}#acuiCopia .auto button{padding:7px 12px;font-size:14px}';
  function ventana(html) {
    cerrar();
    if (!document.getElementById('acuiCopiaCss')) { var st = document.createElement('style'); st.id = 'acuiCopiaCss'; st.textContent = CSS; document.head.appendChild(st); }
    var d = document.createElement('div'); d.id = 'acuiCopia';
    d.innerHTML = '<div class="cj">' + html + '</div>';
    d.addEventListener('click', function (e) { if (e.target === d && !d.dataset.ocupado) cerrar(); });
    document.body.appendChild(d);
    return d;
  }
  function cerrar() { var d = document.getElementById('acuiCopia'); if (d) d.remove(); }
  function hoy() { var d = new Date(), z = function (n) { return String(n).padStart(2, '0'); }; return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + '-' + z(d.getHours()) + z(d.getMinutes()); }

  async function entregar(blob, nombre) {
    if (window.AcuiApp && window.AcuiApp.guardar) {
      var du = await new Promise(function (ok) { var rd = new FileReader(); rd.onload = function () { ok(String(rd.result)); }; rd.readAsDataURL(blob); });
      window.AcuiApp.guardar(du, nombre, 'application/json'); return;
    }
    var u = URL.createObjectURL(blob), a = document.createElement('a');
    a.href = u; a.download = nombre; document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(u); }, 20000);
  }

  /* ---------- crear copia ---------- */
  async function crear(d, conNube, modo) {
    var pr = d.querySelector('.pr'), J = JSON.stringify, partes = [], n = { ls: 0, idb: 0, img: 0, datos: 0, fotos: 0, usuarios: 0 };
    var s = ses();
    pr.textContent = 'Leyendo los datos de este equipo…';
    var ls = {};
    for (var i = 0; i < localStorage.length; i++) { var k = localStorage.key(i); if (k && k !== 'acuisuite:sesion') { ls[k] = localStorage.getItem(k); n.ls++; } }
    partes.push('{"app":"AcuiSuite","tipo":"copia","formato":1,"version":' + J(VER) + ',"fecha":' + J(new Date().toISOString()) +
      ',"usuario":' + J(s && s.user ? s.user.usuario : '') + ',"cuenta":' + J(s && s.cuenta ? s.cuenta : null) + ',"local":{"ls":' + J(ls) + ',"idb":{');
    var db = await abrirIdb(), primero = true;
    if (db) {
      var todo = await idbTodo(db);
      Object.keys(todo).forEach(function (k) { if (k === 'sync2') return; partes.push((primero ? '' : ',') + J(k) + ':' + J(todo[k])); primero = false; n.idb++; if (k.indexOf('img:') === 0) n.img++; });
    }
    partes.push('}}');
    if (conNube) {
      pr.textContent = 'Copiando los datos de la nube…';
      var r = await api('respaldo');
      n.datos = r.datos.length; n.usuarios = (r.usuarios || []).length;
      partes.push(',"nube":{"cuenta":' + J(r.cuenta) + ',"datos":' + J(r.datos) + ',"usuarios":' + J(r.usuarios || []) + ',"perfilAdmin":' + J(r.perfilAdmin || null) + ',"fotos":{');
      var f = r.fotos || [];
      for (var j = 0; j < f.length; j++) {
        pr.textContent = 'Copiando fotos y firmas de la nube… ' + (j + 1) + ' de ' + f.length;
        try { var g = await api('getImg', { id: f[j] }); if (g.data) { partes.push((n.fotos ? ',' : '') + J(f[j]) + ':' + J(g.data)); n.fotos++; } } catch (e) { }
      }
      partes.push('}}');
    }
    partes.push('}');
    var nombre = 'AcuiSuite-copia-' + hoy() + '.json';
    var blob = new Blob(partes, { type: 'application/json' });
    try { localStorage.setItem('acuisuite:ultimaCopia', new Date().toISOString()); } catch (e) { }
    if (modo === 'drive') {
      var file = new File([blob], nombre, { type: 'application/json' });
      if (!(window.AcuiApp && window.AcuiApp.guardar) && navigator.canShare && navigator.canShare({ files: [file] })) {
        try { await navigator.share({ files: [file], title: nombre }); pr.innerHTML = '<span class="ok">✓ Copia enviada. Si elegiste Drive, ya está en tu Google Drive.</span>'; return n; }
        catch (e) { if (e.name === 'AbortError') { pr.textContent = 'Envío cancelado.'; return n; } }
      }
      await entregar(blob, nombre);
      if (window.AcuiApp && window.AcuiApp.guardar) { pr.innerHTML = '<span class="ok">✓ Copia lista. En la lista que se abre, elige <b>Drive</b> para subirla.</span>'; return n; }
      pr.innerHTML = '<span class="ok">✓ Se descargó <b>' + esc(nombre) + '</b>.</span> Ahora súbelo a tu Drive: se abrió Google Drive en otra pestaña; arrastra el archivo ahí o usa <b>Nuevo › Subir archivo</b>.';
      try { window.open('https://drive.google.com/drive/my-drive', '_blank'); } catch (e) { }
      return n;
    }
    await entregar(blob, nombre);
    pr.innerHTML = '<span class="ok">✓ Copia lista: ' + esc(nombre) + '</span>';
    return n;
  }

  /* ---------- restaurar copia ---------- */
  function mezclarVisita(local, copia) {
    var A, B;
    try { A = JSON.parse(local || 'null'); } catch (e) { A = null; }
    try { B = JSON.parse(copia || 'null'); } catch (e) { B = null; }
    if (!B) return { v: local, n: 0 };
    if (!A) return { v: copia, n: (B.clientes || []).length + (B.granjas || []).length + (B.informes || []).length };
    var n = 0;
    ['clientes', 'granjas', 'informes'].forEach(function (t) {
      var L = A[t] = A[t] || [], idx = {};
      L.forEach(function (x, i) { idx[x.id] = i; });
      (B[t] || []).forEach(function (x) {
        if (!x || !x.id) return;
        if (idx[x.id] == null) { L.push(x); n++; }
        else if ((x.upd || 0) > (L[idx[x.id]].upd || 0)) { L[idx[x.id]] = x; n++; }
      });
    });
    A.ajustes = A.ajustes || {};
    Object.keys(B.ajustes || {}).forEach(function (k) { var v = A.ajustes[k]; if (v == null || v === '' || (k === 'consecutivo' && (B.ajustes[k] || 0) > (v || 0))) A.ajustes[k] = B.ajustes[k]; });
    return { v: JSON.stringify(A), n: n };
  }
  function mezclarPresupuestos(local, copia) {
    var A, B;
    try { A = JSON.parse(local || 'null'); } catch (e) { A = null; }
    try { B = JSON.parse(copia || 'null'); } catch (e) { B = null; }
    if (!B || !B.docs) return local;
    if (!A || !A.docs) return copia;
    Object.keys(B.docs).forEach(function (id) { var a = A.docs[id], b = B.docs[id]; if (!a || ((b && b.upd) || 0) > ((a && a.upd) || 0)) A.docs[id] = b; });
    return JSON.stringify(A);
  }
  async function restaurar(d, C, opt) {
    var pr = d.querySelector('.pr'), res = [];
    if (opt.equipo) {
      pr.textContent = 'Restaurando en este equipo…';
      var ls = (C.local && C.local.ls) || {}, cambiadas = 0;
      Object.keys(ls).forEach(function (k) {
        if (k === 'acuisuite:sesion') return;
        var act = localStorage.getItem(k), v = ls[k];
        if (act === v) return;
        if (k === 'acuipresupuesto:lista' && !opt.reemplazar) v = mezclarPresupuestos(act, v);
        else if (act != null && act !== '' && !opt.reemplazar) return;
        try { localStorage.setItem(k, v); cambiadas++; } catch (e) { }
      });
      var idb = (C.local && C.local.idb) || {}, db = await abrirIdb(), nV = 0, nI = 0;
      if (db) {
        var ks = Object.keys(idb);
        for (var i = 0; i < ks.length; i++) {
          var k = ks[i], v = idb[k];
          if (k === 'sync2') continue;
          var act = await idbGet(db, k);
          if (/^data(:c\d+)?$/.test(k)) { var m = opt.reemplazar ? { v: v, n: 1 } : mezclarVisita(act, v); if (m.v !== act) { await idbSet(db, k, m.v); nV += m.n; } }
          else if (act == null || opt.reemplazar) { await idbSet(db, k, v); if (k.indexOf('img:') === 0) nI++; }
        }
      }
      res.push('Este equipo: ' + cambiadas + ' ajuste' + (cambiadas === 1 ? '' : 's') + ' de herramientas, ' + nV + ' registro' + (nV === 1 ? '' : 's') + ' de AcuiVisita y ' + nI + ' foto' + (nI === 1 ? '' : 's') + ' o firma' + (nI === 1 ? '' : 's') + '.');
    }
    if (opt.nube && C.nube) {
      var N = C.nube, D = N.datos || [], tot = 0, us = 0;
      for (var a = 0; a < D.length || a === 0; a += 250) {
        pr.textContent = 'Restaurando la nube… ' + Math.min(a + 250, D.length) + ' de ' + D.length + ' registros';
        var r = await api('restaurar', { datos: D.slice(a, a + 250), usuarios: a === 0 ? N.usuarios || [] : [], perfilAdmin: a === 0 ? N.perfilAdmin || null : null });
        tot += r.n || 0; us += r.usuarios || 0;
        if (!D.length) break;
      }
      var F = Object.keys(N.fotos || {}), nf = 0;
      for (var j = 0; j < F.length; j++) {
        pr.textContent = 'Subiendo fotos y firmas… ' + (j + 1) + ' de ' + F.length;
        try { var p = await api('putImg', { id: F[j], data: N.fotos[F[j]] }); if (!p.existe) nf++; } catch (e) { }
      }
      res.push('Nube: ' + tot + ' registro' + (tot === 1 ? '' : 's') + ' recuperado' + (tot === 1 ? '' : 's') + ', ' + us + ' usuario' + (us === 1 ? '' : 's') + ' (con su firma) y ' + nf + ' foto' + (nf === 1 ? '' : 's') + ' o firma' + (nf === 1 ? '' : 's') + '.');
    }
    pr.innerHTML = '<span class="ok">✓ Copia restaurada.</span>';
    return res;
  }

  /* ---------- pantallas ---------- */
  function abrir(ver) {
    VER = ver || VER;
    var s = ses(), nube = puedeNube(s), ult = localStorage.getItem('acuisuite:ultimaCopia');
    var d = ventana('<h2>Copia de seguridad</h2>' +
      '<p>Guarda en un archivo todo lo de AcuiSuite: informes, clientes, granjas, firmas, presupuestos y los datos de todas las herramientas. Haz una copia <b>antes de cada actualización</b> y guárdala en tu PC o en Drive.</p>' +
      (ult ? '<p style="color:#5a6f86;font-size:13px">Última copia en este equipo: ' + esc(new Date(ult).toLocaleString('es-CO')) + '</p>' : '') +
      (s && s.token ? '<div class="auto"><b>🕒 Copias automáticas</b><span id="cpAutoU">Buscando la última…</span><button id="cpAutoV">Ver copias automáticas</button></div>' : '') +
      '<label class="op"><input type="checkbox" id="cpNube"' + (nube ? ' checked' : ' disabled') + '>Incluir la nube de la empresa' +
      '<small>' + (nube ? 'Clientes, granjas, informes, presupuestos, usuarios con su firma y las fotos guardadas en el servidor.' : (s && s.token ? 'Solo el super usuario o el administrador pueden copiar la nube.' : 'Entra con tu usuario para incluir la nube.')) + '</small></label>' +
      '<div class="bt"><button class="pri" id="cpCrear">Crear copia</button><button class="pri" id="cpDrive">Enviar a mi Drive</button><button id="cpRest">Restaurar copia</button><button id="cpRestD">Restaurar desde Google Drive</button><button id="cpX">Cerrar</button></div>' +
      '<p style="color:#5a6f86;font-size:13px;margin-top:10px"><b>Para seguir en otro equipo:</b> toca <b>Enviar a mi Drive</b>. En la otra tablet o PC entra con tu usuario, abre esta misma ventana, toca <b>Restaurar copia</b> y elige el archivo desde <b>Drive</b>.</p>' +
      '<input type="file" id="cpArch" accept=".json,application/json" hidden><div class="pr"></div>' +
      '');
    if (s && s.token) { ultimaAuto(d, nube); d.querySelector('#cpAutoV').onclick = function () { auto(); }; }
    d.querySelector('#cpX').onclick = cerrar;
    function correr(modo) { return async function () {
      var b = this; b.disabled = true; d.dataset.ocupado = 1;
      try { await crear(d, nube && d.querySelector('#cpNube').checked, modo); }
      catch (e) { d.querySelector('.pr').innerHTML = '<span class="mal">No se pudo crear la copia: ' + esc(e.message || e) + '</span>'; }
      b.disabled = false; delete d.dataset.ocupado;
    }; }
    d.querySelector('#cpCrear').onclick = correr('descargar');
    d.querySelector('#cpDrive').onclick = correr('drive');
    d.querySelector('#cpRest').onclick = function () { d.querySelector('#cpArch').click(); };
    d.querySelector('#cpRestD').onclick = function () {
      var tactil = (window.matchMedia && matchMedia('(pointer: coarse)').matches) || /AcuiSuiteApp/.test(navigator.userAgent);
      var pr = d.querySelector('.pr');
      if (tactil) {
        pr.innerHTML = 'En la lista que se abre toca <b>☰</b> o <b>Examinar</b>, elige <b>Drive</b> y busca el archivo <b>AcuiSuite-copia-….json</b>.';
        setTimeout(function () { d.querySelector('#cpArch').click(); }, 400);
      } else {
        pr.innerHTML = '1. Se abrió tu Google Drive en otra pestaña: busca <b>AcuiSuite-copia-….json</b> y descárgalo.<br>2. Vuelve aquí y toca <b>Elegir la copia descargada</b>.<div class="bt" style="margin-top:8px"><button class="pri" id="cpElegir">Elegir la copia descargada</button></div>';
        try { window.open('https://drive.google.com/drive/search?q=AcuiSuite-copia', '_blank'); } catch (e) { }
        d.querySelector('#cpElegir').onclick = function () { d.querySelector('#cpArch').click(); };
      }
    };
    d.querySelector('#cpArch').onchange = async function () {
      var f = this.files && this.files[0]; if (!f) return;
      var pr = d.querySelector('.pr'); pr.textContent = 'Leyendo la copia…';
      var C;
      try { C = JSON.parse(await f.text()); } catch (e) { pr.innerHTML = '<span class="mal">Ese archivo no es una copia de AcuiSuite.</span>'; return; }
      if (!C || C.app !== 'AcuiSuite' || C.tipo !== 'copia') { pr.innerHTML = '<span class="mal">Ese archivo no es una copia de AcuiSuite.</span>'; return; }
      confirmar(C);
    };
  }
  // fecha de la última copia automática (en la ventana principal)
  async function ultimaAuto(d, nube) {
    var el = d.querySelector('#cpAutoU'), s = ses(), t = [];
    try {
      if (nube) { var L = await api('respaldosLista'); var r = (L.respaldos || [])[0]; t.push(r ? 'Nube: ' + r.fecha.split('-').reverse().join('/') + ' (' + (L.respaldos || []).length + ' guardadas)' : 'Nube: la primera se hace hoy'); }
      var p = await api('pull', { since: 0, tipo: 'equipo' }), eq = localStorage.getItem('acuisuite:equipo');
      var m = (p.items || []).filter(function (x) { return !x.del && x.id === 'equipo:' + s.user.usuario + ':' + eq; })[0];
      var f = m ? (function () { try { return JSON.parse(m.json).fecha; } catch (e) { return null; } })() : null;
      t.push('Este equipo: ' + (f ? new Date(f).toLocaleDateString('es-CO') : 'la primera se hace hoy'));
      el.textContent = t.join(' · ');
    } catch (e) { el.textContent = 'Necesitas internet para verlas.'; }
  }
  // ventana con todas las copias automáticas
  function auto(ver) {
    VER = ver || VER;
    var s = ses(), nube = puedeNube(s);
    if (!s || !s.token) { var d0 = ventana('<h2>Copias automáticas</h2><p>Entra con tu usuario para ver las copias automáticas.</p><div class="bt"><button id="cpX">Cerrar</button></div>'); d0.querySelector('#cpX').onclick = cerrar; return; }
    var d = ventana('<h2>🕒 Copias automáticas</h2>' +
      '<p>AcuiSuite hace solo, <b>cada día</b>, una copia de ' + (nube ? '<b>la nube de tu cuenta</b> (clientes, granjas, informes, presupuestos, usuarios, firmas y fotos) y de ' : '') + '<b>los datos de cada equipo</b>. Las de la nube se conservan 30 días.</p>' +
      '<p style="font-size:13px;color:#5a6f86">Restaurar no borra nada: solo agrega lo que falta y actualiza lo que en la copia es más nuevo.</p>' +
      '<div id="cpAuto" style="font-size:14px">Buscando…</div><div class="pr"></div>' +
      '<div class="bt"><button id="cpVolver">Copia de seguridad</button><button class="pri" id="cpX">Cerrar</button></div>');
    d.querySelector('#cpX').onclick = cerrar;
    d.querySelector('#cpVolver').onclick = function () { abrir(); };
    automaticas(d, nube);
  }
  async function automaticas(d, nube) {
    var el = d.querySelector('#cpAuto'), s = ses(), h = '';
    try {
      var p = await api('pull', { since: 0, tipo: 'equipo' });
      var mios = (p.items || []).filter(function (x) { return !x.del && (nube || x.id.indexOf('equipo:' + s.user.usuario + ':') === 0); }).map(function (x) { try { return JSON.parse(x.json); } catch (e) { return null; } }).filter(Boolean);
      mios.sort(function (a, b) { return b.fecha.localeCompare(a.fecha); });
      h += '<b style="display:block;margin-top:10px;color:#0a2a5e">Equipos (la última de cada tablet, celular o PC)</b>';
      h += mios.length ? mios.map(function (m, k) { return '<div class="op" style="display:flex;align-items:center;gap:10px"><span style="flex:1">' + (m.usuario === s.user.usuario ? 'Mis datos' : 'Datos de <b>' + esc(m.usuario) + '</b>') + ' en <b>' + esc(m.nombre) + '</b> · ' + esc(new Date(m.fecha).toLocaleString('es-CO', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })) + (m.equipo === localStorage.getItem('acuisuite:equipo') ? ' (este equipo)' : '') + '</span><button data-eq="' + k + '">Traer</button></div>'; }).join('') : '<p style="font-size:13px">Todavía no hay copias de tus equipos; la primera se hace sola hoy.</p>';
      if (nube) {
        var L = await api('respaldosLista');
        var R = L.respaldos || [];
        h = '<b style="display:block;margin-top:6px;color:#0a2a5e">Nube de la empresa (' + R.length + ')</b>' + (R.length ? R.map(function (x) { return '<div class="op" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><span style="flex:1;min-width:150px">' + esc(x.fecha.split('-').reverse().join('/')) + ' <small style="display:inline;margin:0;color:#5a6f86">' + x.kb + ' KB</small></span><button data-dl="' + esc(x.nombre) + '">Descargar</button><button data-sv="' + esc(x.nombre) + '">Restaurar</button></div>'; }).join('') : '<p style="font-size:13px">La primera se hace sola hoy, la primera vez que alguien usa AcuiSuite.</p>') + h;
      }
      el.innerHTML = h;
      el.querySelectorAll('[data-eq]').forEach(function (b) { b.onclick = function () { var m = mios[+b.dataset.eq]; confirmar({ app: 'AcuiSuite', tipo: 'copia', fecha: m.fecha, usuario: s.user.usuario, version: m.version, local: { ls: m.ls, idb: {} } }); }; });
      el.querySelectorAll('[data-dl]').forEach(function (b) { b.onclick = async function () { b.disabled = true; b.textContent = 'Bajando…'; try { var r = await api('respaldoBajar', { nombre: b.dataset.dl }); await entregar(new Blob([r.copia], { type: 'application/json' }), 'AcuiSuite-copia-automatica-' + b.dataset.dl.slice(6, 16) + '.json'); b.textContent = '✓ Descargada'; } catch (e) { b.textContent = 'Error'; el.insertAdjacentHTML('beforeend', '<p class="mal">' + esc(e.message) + '</p>'); } b.disabled = false; }; });
      el.querySelectorAll('[data-sv]').forEach(function (b) { b.onclick = async function () { b.disabled = true; b.textContent = 'Bajando…'; try { var r = await api('respaldoBajar', { nombre: b.dataset.sv }); confirmar(JSON.parse(r.copia)); } catch (e) { b.textContent = 'Error'; el.insertAdjacentHTML('beforeend', '<p class="mal">' + esc(e.message) + '</p>'); } }; });
    } catch (e) { el.innerHTML = '<span class="mal">' + esc(e.message || e) + '</span>'; }
  }
  function contar(C) {
    var o = { cli: 0, gra: 0, inf: 0, pre: 0, img: 0, us: 0 };
    var idb = (C.local && C.local.idb) || {};
    Object.keys(idb).forEach(function (k) {
      if (k.indexOf('img:') === 0) o.img++;
      if (/^data(:c\d+)?$/.test(k)) { try { var v = JSON.parse(idb[k]); o.cli += (v.clientes || []).length; o.gra += (v.granjas || []).length; o.inf += (v.informes || []).length; } catch (e) { } }
    });
    try { o.pre = Object.keys(JSON.parse(C.local.ls['acuipresupuesto:lista']).docs || {}).length; } catch (e) { }
    var n = C.nube ? { cli: 0, gra: 0, inf: 0, pre: 0, img: Object.keys(C.nube.fotos || {}).length, us: (C.nube.usuarios || []).length } : null;
    if (n) (C.nube.datos || []).forEach(function (x) { if (x.del) return; if (x.tipo === 'cliente') n.cli++; else if (x.tipo === 'granja') n.gra++; else if (x.tipo === 'informe') n.inf++; else if (x.tipo === 'presupuesto') n.pre++; });
    return { l: o, n: n };
  }
  function confirmar(C) {
    var s = ses(), k = contar(C), L = k.l, N = k.n, nube = puedeNube(s);
    var otraCuenta = C.nube && C.nube.cuenta && s && s.cuenta && C.nube.cuenta.id !== s.cuenta.id;
    var d = ventana('<h2>Restaurar copia</h2>' +
      '<p>Copia del <b>' + esc(new Date(C.fecha).toLocaleString('es-CO')) + '</b>' + (C.usuario ? ' hecha por <b>' + esc(C.usuario) + '</b>' : '') + (C.version ? ' (versión ' + esc(C.version) + ')' : '') + '.</p>' +
      '<label class="op"><input type="checkbox" id="rsEq" checked>Este equipo<small>' + L.cli + ' clientes, ' + L.gra + ' granjas, ' + L.inf + ' informes, ' + L.pre + ' presupuestos y ' + L.img + ' fotos o firmas, más los datos de las otras herramientas.</small></label>' +
      (N ? '<label class="op"><input type="checkbox" id="rsNu"' + (nube && !otraCuenta ? ' checked' : ' disabled') + '>La nube de la empresa<small>' +
        (otraCuenta ? 'Esta copia es de otra cuenta (' + esc(C.nube.cuenta.nombre) + '). Entra con un usuario de esa cuenta para restaurarla.' : !nube ? 'Solo el super usuario o el administrador pueden restaurar la nube.' :
          N.cli + ' clientes, ' + N.gra + ' granjas, ' + N.inf + ' informes, ' + N.pre + ' presupuestos, ' + N.us + ' usuarios con su firma y ' + N.img + ' fotos.') + '</small></label>' : '') +
      '<label class="op"><input type="checkbox" id="rsRe">Reemplazar los datos de este equipo<small>Sin marcar, solo se agrega lo que falta y se actualiza lo que en la copia es más nuevo. Nada se borra.</small></label>' +
      '<div class="bt"><button class="pri" id="rsGo">Restaurar</button><button id="rsX">Cancelar</button></div><div class="pr"></div><div id="rsRes"></div>');
    d.querySelector('#rsX').onclick = cerrar;
    d.querySelector('#rsGo').onclick = async function () {
      var b = this, x = d.querySelector('#rsX');
      var opt = { equipo: d.querySelector('#rsEq').checked, nube: !!(d.querySelector('#rsNu') && d.querySelector('#rsNu').checked), reemplazar: d.querySelector('#rsRe').checked };
      if (!opt.equipo && !opt.nube) { d.querySelector('.pr').innerHTML = '<span class="mal">Marca qué quieres restaurar.</span>'; return; }
      b.disabled = true; x.disabled = true; d.dataset.ocupado = 1;
      try {
        var r = await restaurar(d, C, opt);
        d.querySelector('#rsRes').innerHTML = '<ul>' + r.map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('') + '</ul>';
        b.textContent = 'Recargar'; b.disabled = false; b.onclick = function () { location.reload(); };
      } catch (e) { d.querySelector('.pr').innerHTML = '<span class="mal">No se pudo restaurar: ' + esc(e.message || e) + '</span>'; b.disabled = false; }
      x.disabled = false; x.textContent = 'Cerrar'; delete d.dataset.ocupado;
    };
  }
  window.AcuiRespaldo = { abrir: abrir, auto: auto };
})();
