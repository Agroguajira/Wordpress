/* AcuiSuite · Vista previa en ventana emergente (igual en todas las herramientas).
   window.acuiVista({blob, nombre, titulo}) muestra las páginas del PDF dentro de la app
   (se dibujan con pdf.js, así se ve también en celulares, tabletas y la app de Android)
   con los botones Descargar, Compartir y Cerrar. */
(function () {
  if (window.acuiExportar) return;
  var me = document.currentScript && document.currentScript.src;
  var BASE = me ? me.replace(/vistaprevia\.js.*$/, '') : (location.href.replace(/[^/]*$/, '') + '../');
  var pdfjsP = null;
  function cargarPdfjs() {
    if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
    if (pdfjsP) return pdfjsP;
    pdfjsP = new Promise(function (ok, mal) {
      var s = document.createElement('script');
      s.src = BASE + 'comun/pdfjs/pdf.min.js';
      s.onload = function () {
        try { window.pdfjsLib.GlobalWorkerOptions.workerSrc = BASE + 'comun/pdfjs/pdf.worker.min.js'; ok(window.pdfjsLib); } catch (e) { mal(e); }
      };
      s.onerror = function () { pdfjsP = null; mal(new Error('No se pudo cargar el visor')); };
      document.head.appendChild(s);
    });
    return pdfjsP;
  }
  var css = '#acvP{position:fixed;inset:0;z-index:2147483000;background:rgba(5,18,38,.72);display:flex;align-items:center;justify-content:center;padding:14px;box-sizing:border-box;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}'
    + '#acvP .acvC{background:#fff;color:#0b2554;border-radius:16px;width:min(980px,100%);height:min(94vh,100%);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.4)}'
    + '#acvP .acvH{display:flex;align-items:center;gap:10px;padding:12px 16px;border-bottom:1px solid #dde6f0}'
    + '#acvP .acvH h2{margin:0;font-size:17px;flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
    + '#acvP .acvX{border:0;background:#eef3f8;color:#0b2554;width:36px;height:36px;border-radius:50%;font-size:20px;cursor:pointer;line-height:1}'
    + '#acvP .acvZ{border:0;background:#eef3f8;color:#0b2554;width:36px;height:36px;border-radius:50%;font-size:20px;font-weight:700;cursor:pointer;line-height:1}'
    + '#acvP .acvB{flex:1;overflow:auto;background:#e9eef4;padding:14px;-webkit-overflow-scrolling:touch}'
    + '#acvP .acvB canvas{display:block;margin:0 auto 14px;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.18);max-width:100%;height:auto}'
    + '#acvP .acvB iframe{width:100%;height:100%;border:0;background:#fff}'
    + '#acvP .acvM{text-align:center;color:#46607c;padding:40px 10px;font-size:15px}'
    + '#acvP .acvF{display:flex;gap:10px;padding:12px 16px;border-top:1px solid #dde6f0;flex-wrap:wrap;justify-content:flex-end}'
    + '#acvP .acvF button{border:0;border-radius:11px;padding:11px 18px;font-size:15px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px}'
    + '#acvP .acvD{background:#0d58b0;color:#fff}#acvP .acvS{background:#2e9f45;color:#fff}#acvP .acvO{background:#eef3f8;color:#0b2554}'
    + '#acvP .acvT{position:absolute;left:50%;bottom:24px;transform:translateX(-50%);background:#0b2554;color:#fff;padding:9px 16px;border-radius:10px;font-size:14px;opacity:0;transition:opacity .2s;pointer-events:none}'
    + '#acvP .acvT.on{opacity:1}'
    + '#acvP .acvW{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 16px;background:#fff1c9;color:#6b4a00;font-size:14px;border-bottom:1px solid #f1d27a}#acvP .acvW span{flex:1;min-width:200px}#acvP .acvW button{border:0;border-radius:10px;padding:8px 14px;font-weight:700;background:#0d58b0;color:#fff;cursor:pointer}#acvP .acvF button:disabled{opacity:.45;cursor:not-allowed}'
    + '@media (max-width:560px){#acvP{padding:0}#acvP .acvC{border-radius:0;height:100%}#acvP .acvF button{flex:1;justify-content:center;padding:12px 8px}#acvP .acvB{padding:8px}}'
    + '.acvDark #acvP .acvC{background:#0f1e33;color:#e8eef6}';
  function estilo() { if (document.getElementById('acvCss')) return; var s = document.createElement('style'); s.id = 'acvCss'; s.textContent = css; document.head.appendChild(s); }
  function aDataUrl(blob) { return new Promise(function (ok) { var r = new FileReader(); r.onload = function () { ok(String(r.result)); }; r.readAsDataURL(blob); }); }
  function bajar(blob, fn) { var u = URL.createObjectURL(blob), a = document.createElement('a'); a.href = u; a.download = fn; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(u); }, 8000); }
  // guarda o comparte el archivo: en la app de Android usa su puente; en el navegador, compartir del sistema o descarga
  async function salida(blob, fn, modo, aviso) {
    if (window.AcuiApp && AcuiApp.guardar) { AcuiApp.guardar(await aDataUrl(blob), fn, blob.type || 'application/pdf'); return; }
    if (window.AndroidBridge && AndroidBridge.sharePdf) { var b64 = (await aDataUrl(blob)).split(',')[1]; if (modo === 'compartir') AndroidBridge.sharePdf(b64, fn); else AndroidBridge.savePdf(b64, fn); return; }
    if (modo === 'compartir') {
      try { var f = new File([blob], fn, { type: blob.type || 'application/pdf' });
        if (navigator.canShare && navigator.canShare({ files: [f] })) { await navigator.share({ files: [f], title: fn.replace(/\.pdf$/i, '') }); return; } }
      catch (e) { if (e && e.name === 'AbortError') return; }
      aviso('Este navegador no permite compartir archivos: se descargó para que lo envíes');
    }
    bajar(blob, fn); if (modo !== 'compartir') aviso('Descargado: ' + fn);
  }
  window.acuiSalida = salida;
  window.acuiVista = function (o) {
    o = o || {}; estilo();
    var fn = (o.nombre || 'Documento').replace(/[\\/:*?"<>|]+/g, ' ').trim(); if (!/\.pdf$/i.test(fn)) fn += '.pdf';
    var viejo = document.getElementById('acvP'); if (viejo) viejo.remove();
    var d = document.createElement('div'); d.id = 'acvP'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-modal', 'true');
    d.innerHTML = '<div class="acvC"><div class="acvH"><h2></h2><button class="acvZ" data-z="-1" aria-label="Alejar">−</button><button class="acvZ" data-z="1" aria-label="Acercar">+</button><button class="acvX" aria-label="Cerrar">×</button></div>'
      + '<div class="acvB"><div class="acvM">Preparando la vista previa…</div></div>'
      + '<div class="acvF"><button class="acvD" data-m="bajar">⬇ Descargar</button><button class="acvS" data-m="compartir">⇪ Compartir</button><button class="acvO" data-m="cerrar">Cerrar</button></div>'
      + '<div class="acvT"></div></div>';
    d.querySelector('h2').textContent = o.titulo || ('Vista previa · ' + fn.replace(/\.pdf$/i, ''));
    /* 1.5.104: si el formato no está completo se puede ver, pero no descargar ni compartir */
    var fa = o.falta || window.__acuiFalta || [], comp = o.completar || window.__acuiComp;
    if (fa.length) { var w = document.createElement('div'); w.className = 'acvW'; w.innerHTML = '<span><b>Faltan datos:</b> ' + fa.map(function (x) { return String(x).replace(/[&<>"]/g, ''); }).join(', ') + '. Para descargar o compartir, primero complete el formato.</span>' + (comp ? '<button type="button" data-comp>Completar ahora</button>' : '');
      d.querySelector('.acvC').insertBefore(w, d.querySelector('.acvB')); [].forEach.call(d.querySelectorAll('.acvD,.acvS'), function (b) { b.disabled = true; b.title = 'Complete el formato para poder descargar o compartir'; }); }
    document.body.appendChild(d);
    var prevOv = document.body.style.overflow; document.body.style.overflow = 'hidden';
    var t = d.querySelector('.acvT'), tt = null;
    function aviso(m) { t.textContent = m; t.classList.add('on'); clearTimeout(tt); tt = setTimeout(function () { t.classList.remove('on'); }, 3200); }
    var url = null, vivo = true, zoom = 1;
    function poner() { [].forEach.call(d.querySelectorAll('.acvB canvas'), function (c) { c.style.width = Math.round(c._w * zoom) + 'px'; c.style.maxWidth = zoom > 1 ? 'none' : '100%'; }); }
    function cerrar() { vivo = false; d.remove(); document.body.style.overflow = prevOv; document.removeEventListener('keydown', tecla); if (url) setTimeout(function () { URL.revokeObjectURL(url); }, 1000); }
    function tecla(e) { if (e.key === 'Escape') cerrar(); }
    document.addEventListener('keydown', tecla);
    d.addEventListener('click', function (e) {
      if (e.target === d || e.target.closest('.acvX')) return cerrar();
      if (e.target.closest('[data-comp]')) { cerrar(); var ex = document.getElementById('acvE'); if (ex && ex._cerrar) ex._cerrar(); if (comp) comp(); return; }
      var zb = e.target.closest('[data-z]'); if (zb) { zoom = Math.max(1, Math.min(3, zoom + (+zb.dataset.z) * 0.5)); poner(); return; }
      var b = e.target.closest('[data-m]'); if (!b) return;
      if (b.dataset.m === 'cerrar') return cerrar();
      if (o.alGuardar) try { o.alGuardar(b.dataset.m); } catch (er) {}
      salida(o.blob, fn, b.dataset.m, aviso);
    });
    var caja = d.querySelector('.acvB');
    cargarPdfjs().then(function (lib) {
      return o.blob.arrayBuffer().then(function (buf) { return lib.getDocument({ data: new Uint8Array(buf) }).promise; });
    }).then(async function (pdf) {
      if (!vivo) return;
      caja.innerHTML = '';
      var ancho = Math.max(280, caja.clientWidth - 28), dpr = Math.min(2.5, window.devicePixelRatio || 1);
      for (var p = 1; p <= pdf.numPages && vivo; p++) {
        var pg = await pdf.getPage(p), v0 = pg.getViewport({ scale: 1 });
        var esc = Math.min(ancho / v0.width, 1.6), vp = pg.getViewport({ scale: esc * Math.max(dpr, 2) });
        var cv = document.createElement('canvas'); cv.width = Math.floor(vp.width); cv.height = Math.floor(vp.height);
        cv._w = Math.floor(v0.width * esc); cv.style.width = Math.round(cv._w * zoom) + 'px'; if (zoom > 1) cv.style.maxWidth = 'none'; caja.appendChild(cv);
        await pg.render({ canvasContext: cv.getContext('2d'), viewport: vp }).promise;
      }
    }).catch(function () {
      if (!vivo) return;
      // sin visor (muy raro). En la app de Android no se puede mostrar el PDF del navegador: se ofrece abrirlo
      if (window.AcuiApp || window.AndroidBridge) { caja.innerHTML = '<div class="acvM">No se pudo mostrar la vista previa aquí. Toca <b>Descargar</b> para abrir el PDF.</div>'; return; }
      url = URL.createObjectURL(o.blob);
      caja.style.padding = '0';
      caja.innerHTML = '<iframe title="PDF"></iframe>'; caja.firstChild.src = url;
    });
    return { cerrar: cerrar };
  };
  /* ---------- Exportar: un solo botón en cada herramienta. Aquí se escoge el formato y si se ve, se descarga o se comparte ----------
     acuiExportar({titulo, nombre, aviso, formatos:[{id, n, s, tam:[[clave, texto]], tamSel, modos:['ver','compartir','bajar','copiar','imprimir'], texto, accion(modo, {nombre, tam})}]}) */
  var IE = { pdf: '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>', xls: '<rect x="3.5" y="4" width="17" height="16" rx="2"/><path d="M3.5 9.5h17M3.5 15h17M9.5 4v16"/>', txt: '<path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/><path d="M9 11h7M9 14h4"/>', imp: '<path d="M7 8V3h10v5M7 17H4v-7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7h-3"/><path d="M7 14h10v7H7z"/>', ver: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>', bajar: '<path d="M12 4v12M6 10l6 6 6-6M5 20h14"/>', compartir: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>', copiar: '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>' };
  var ico = function (k) { return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (IE[k] || IE.pdf) + '</svg>'; };
  var MOD = { ver: 'Vista previa', compartir: 'Compartir', bajar: 'Descargar', copiar: 'Copiar', imprimir: 'Imprimir', whatsapp: 'WhatsApp' };
  // el texto se puede compartir en todos: por el menú del equipo si lo hay, y siempre por WhatsApp (en la app de Android no existe el menú para textos)
  var modosTexto = function () { return ['copiar'].concat(window.AndroidShare || navigator.share ? ['compartir'] : [], ['whatsapp']); };
  var cssE = '#acvE{position:fixed;inset:0;z-index:2147482500;background:rgba(5,18,38,.62);display:grid;place-items:center;padding:14px;font-family:Nunito,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px}#acvE *{box-sizing:border-box}#acvE .c{background:#fff;color:#14284a;border-radius:18px;width:min(500px,100%);max-height:calc(100dvh - 28px);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 70px rgba(0,0,0,.4)}'
    + '#acvE .h{display:flex;align-items:center;gap:10px;padding:13px 18px;color:#fff;background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0)}#acvE .h div{flex:1;min-width:0}#acvE .h b{display:block;font-size:18px;font-weight:700}#acvE .h small{display:block;font-size:13px;font-weight:600;opacity:.92;overflow-wrap:anywhere}#acvE .h button{width:36px;height:36px;border-radius:50%;border:0;background:rgba(255,255,255,.2);color:#fff;font-size:20px;line-height:1;cursor:pointer}'
    + '#acvE .b{padding:15px 18px;overflow:auto}#acvE h4{margin:0 0 7px;font-size:13.5px;font-weight:700;color:#44586a}#acvE .fo{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-bottom:14px}#acvE .fo button{display:flex;align-items:center;gap:10px;text-align:left;border:2px solid #d0dce7;border-radius:13px;background:#fff;color:inherit;padding:11px 12px;font:inherit;font-weight:700;cursor:pointer;min-width:0}#acvE .fo button span{min-width:0}#acvE .fo button small{display:block;font-weight:600;font-size:12.5px;color:#5a6d7c}#acvE .fo button svg{flex:none;color:#0d58b0}#acvE .fo button[aria-pressed=true]{border-color:#0d58b0;background:#e8f1fb}'
    + '#acvE .ta{display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-bottom:14px}#acvE .ta button{border:1.5px solid #d0dce7;border-radius:10px;background:#fff;color:inherit;padding:9px 8px;font:inherit;font-size:14px;font-weight:700;cursor:pointer}#acvE .ta button[aria-pressed=true]{background:#0d58b0;border-color:#0d58b0;color:#fff}#acvE input{width:100%;border:1.5px solid #d0dce7;border-radius:10px;padding:10px 11px;font:inherit;font-size:16px;font-weight:600;background:#f7fafd;color:#14284a;margin-bottom:14px}#acvE pre{margin:0 0 4px;max-height:230px;overflow:auto;white-space:pre-wrap;overflow-wrap:anywhere;font:600 13.5px/1.45 system-ui,sans-serif;background:#f3f7fb;border:1px solid #d6e0ea;border-radius:11px;padding:11px;color:#14284a}#acvE .av{background:#fff3d6;color:#7a5200;border-radius:10px;padding:9px 12px;font-weight:700;font-size:14px}'
    + '#acvE .p{display:flex;gap:9px;padding:12px 18px;border-top:1px solid #d6e0ea}#acvE .p button{flex:1 1 0;display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1.5px solid #cfdce8;background:#fff;color:#0b2a5e;border-radius:12px;padding:11px 8px;font:inherit;font-weight:700;cursor:pointer;min-width:0}#acvE .p button.pr{background:linear-gradient(180deg,#1677d4,#0b4a98);border-color:#0b4a98;color:#fff}#acvE .p button:disabled{opacity:.55}#acvE button:focus-visible{outline:3px solid #22c6f4;outline-offset:1px}'
    + '@media(max-width:560px){#acvE{padding:0;place-items:end stretch}#acvE .c{width:100%;border-radius:18px 18px 0 0;max-height:94dvh}#acvE .p{padding-bottom:calc(12px + env(safe-area-inset-bottom))}#acvE .p button{flex-direction:column;gap:3px;font-size:13.5px;padding:9px 4px}}@media print{#acvE{display:none!important}}'
    + 'html.acuiOscuro #acvE .c,html[data-theme=dark] #acvE .c{background:#13202f;color:#e8eef6}html.acuiOscuro #acvE h4,html[data-theme=dark] #acvE h4,html.acuiOscuro #acvE .fo small,html[data-theme=dark] #acvE .fo small{color:#a9bacb}html.acuiOscuro #acvE :is(.fo button,.ta button,.p button:not(.pr),input,pre),html[data-theme=dark] #acvE :is(.fo button,.ta button,.p button:not(.pr),input,pre){background:#1a2a3c;color:#e8eef6;border-color:#33475d}html.acuiOscuro #acvE .fo button svg,html[data-theme=dark] #acvE .fo button svg{color:#6db6ff}html.acuiOscuro #acvE [aria-pressed=true],html[data-theme=dark] #acvE [aria-pressed=true]{background:#0d4f9f!important;border-color:#6db6ff!important;color:#fff!important}html.acuiOscuro #acvE .p,html[data-theme=dark] #acvE .p{border-color:#2a3c50}';
  cssE += '#acvE .fa{margin-top:12px;background:#fff1c9;color:#6b4a00;border:1px solid #f1d27a;border-radius:12px;padding:10px 12px;font-size:14px;line-height:1.4}#acvE .fa button{display:block;margin-top:8px;border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:700;background:#0d58b0;color:#fff;cursor:pointer}#acvE .p button:disabled{opacity:.45;cursor:not-allowed}';
  window.acuiExportar = function (o) {
    if (!document.getElementById('acvECss')) { var s = document.createElement('style'); s.id = 'acvECss'; s.textContent = cssE; document.head.appendChild(s); }
    var v = document.getElementById('acvE'); if (v) v.remove(); var e = function (t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var F = o.formatos, k = 0, d = document.createElement('div'), nombre = o.nombre || '', foco = document.activeElement; d.id = 'acvE'; document.body.appendChild(d); F.forEach(function (f) { if (f.tam) f.t = f.tamSel || f.tam[0][0]; });
    var falta = function () { var x = typeof o.falta === 'function' ? o.falta() : o.falta; return x && x.length ? x : []; };
    d._cerrar = function () { cerrar(); };
    function cerrar() { window.__acuiFalta = null; window.__acuiComp = null; d.remove(); document.removeEventListener('keydown', tecla, true); if (foco && foco.isConnected) try { foco.focus({ preventScroll: true }); } catch (x) {} }
    function tecla(x) { if (x.key === 'Escape' && !document.getElementById('acvP')) { x.stopPropagation(); cerrar(); } }
    document.addEventListener('keydown', tecla, true);
    function pinta() { var FA = falta(), f = F[k], M = f.modos || (f.texto ? modosTexto() : ['ver', 'compartir', 'bajar']);
      d.innerHTML = '<div class="c" role="dialog" aria-modal="true" aria-label="Exportar"><div class="h"><div><b>Exportar</b>' + (o.titulo ? '<small>' + e(o.titulo) + '</small>' : '') + '</div><button type="button" data-x aria-label="Cerrar">×</button></div><div class="b">'
        + (F.length > 1 ? '<h4>Formato</h4><div class="fo">' + F.map(function (q, i) { return '<button type="button" data-f="' + i + '" aria-pressed="' + (i === k) + '">' + ico(q.id) + '<span>' + e(q.n) + (q.s ? '<small>' + e(q.s) + '</small>' : '') + '</span></button>'; }).join('') + '</div>' : '')
        + (f.tam ? '<h4>Tamaño de la hoja</h4><div class="ta">' + f.tam.map(function (q) { return '<button type="button" data-t="' + q[0] + '" aria-pressed="' + (q[0] === f.t) + '">' + e(q[1]) + '</button>'; }).join('') + '</div>' : '')
        + (o.nombre && !f.texto ? '<h4>Nombre del archivo</h4><input data-n value="' + e(nombre) + '" aria-label="Nombre del archivo">' : '') + (f.texto ? '<pre>' + e(f.texto) + '</pre>' : '') + (o.aviso ? '<div class="av">' + e(o.aviso) + '</div>' : '')
        + (FA.length ? '<div class="fa"><b>Todavía no ha llenado todo el formato.</b> Faltan: ' + e(FA.join(', ')) + '.<br>' + (M.indexOf('ver') >= 0 ? 'Puede ver la vista previa, pero para descargar, imprimir o enviar primero complete los datos.' : 'Para copiar, imprimir o enviar primero complete los datos.') + (o.completar ? '<button type="button" data-comp>Completar ahora</button>' : '') + '</div>' : '')
        + '</div><div class="p">' + M.map(function (m, i) { return '<button type="button" data-m="' + m + '"' + (i === M.length - 1 ? ' class="pr"' : '') + (FA.length && m !== 'ver' ? ' disabled title="Complete el formato primero"' : '') + '>' + ico(m === 'imprimir' ? 'imp' : m === 'whatsapp' ? 'txt' : m) + MOD[m] + '</button>'; }).join('') + '</div></div>'; }
    pinta(); var pr = d.querySelector('.p .pr'); if (pr) pr.focus({ preventScroll: true });
    d.addEventListener('input', function (x) { if (x.target.hasAttribute('data-n')) nombre = x.target.value; });
    d.addEventListener('click', function (x) { if (x.target === d || x.target.closest('[data-x]')) return cerrar(); var b = x.target.closest('button'), f = F[k]; if (!b) return;
      if (b.hasAttribute('data-comp')) { cerrar(); o.completar(); return; }
      if (b.dataset.f) { k = +b.dataset.f; pinta(); d.querySelector('[data-f="' + k + '"]').focus(); return; } if (b.dataset.t) { f.t = b.dataset.t; pinta(); d.querySelector('[data-t="' + f.t + '"]').focus(); return; }
      var m = b.dataset.m; if (!m) return; if (m === 'copiar') { var ok = function () { b.lastChild.textContent = 'Copiado'; }; if (navigator.clipboard) navigator.clipboard.writeText(f.texto).then(ok, function () {}); return; }
      if (m === 'whatsapp') { var lk = 'https://wa.me/?text=' + encodeURIComponent(f.texto); cerrar(); if (window.AcuiApp) location.href = lk; else window.open(lk, '_blank', 'noopener'); return; }
      var op = { nombre: String(nombre).replace(/[\\/:*?"<>|]+/g, ' ').replace(/\.pdf$/i, '').trim() || o.nombre || '', tam: f.t }; if (m !== 'ver') { cerrar(); f.accion(m, op); return; }
      // la vista previa se abre encima; al cerrarla se vuelve aquí
      [].forEach.call(d.querySelectorAll('.p button'), function (q) { q.disabled = true; }); var t0 = b.lastChild.textContent; b.lastChild.textContent = 'Preparando…'; var fin = function () { if (!d.isConnected) return; [].forEach.call(d.querySelectorAll('.p button'), function (q) { q.disabled = false; }); if (b.isConnected) b.lastChild.textContent = t0; };
      window.__acuiFalta = falta(); window.__acuiComp = o.completar || null;
      Promise.resolve().then(function () { return f.accion('ver', op); }).then(fin, fin); });
    return { cerrar: cerrar };
  };
})();
