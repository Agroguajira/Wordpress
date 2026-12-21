/* AcuiSuite · encabezado común de todas las ventanas:
   nube (sesión y guardado) · cuadritos (volver a la suite) · modo claro/oscuro · ajustes (mi contraseña, panel, salir) */
(function () {
  if (!/^https?:$/.test(location.protocol) || document.getElementById('acuiBarra')) return;
  // dentro de otra herramienta (p. ej. la Proyección en Presupuesto y Proyección) no se repiten la barra ni los botones
  try { if (window.self !== window.top) return; } catch (e) { return; }
  var raiz = document.documentElement;
  var enInicio = !!document.getElementById('suiteInicio');      // pantalla de inicio de la suite
  var base = enInicio ? './' : '../';
  var ses = null;
  try { ses = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); } catch (e) {}
  var u = ses && ses.user ? ses.user : null;
  var NIV = { super: 'Super usuario', admin: 'Administrador', operador: 'Operador', tecnico: 'Técnico', empleado: 'Empleado',ventas: 'Asesor de ventas' };
  /* en las cuentas de clientes, el nivel más alto se llama Administrador; solo él borra */
  /* el plan y sus fechas pueden cambiar mientras la persona está adentro: se refrescan con cada consulta */
  /* 1.5.95: globo rojo de actualización (como «Plugins 1» de WordPress) para el dueño cuando el servidor sabe de una versión nueva */
  function actNueva() { try { var s = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); return s && s.user && s.user.dueno ? (localStorage.getItem('acuisuite:actNueva') || '') : ''; } catch (e) { return ''; } }
  function actGlobo(j) {
    try { if (j && j.ok && typeof j.actNueva === 'string') { if (j.actNueva) localStorage.setItem('acuisuite:actNueva', j.actNueva); else localStorage.removeItem('acuisuite:actNueva'); } } catch (e) {}
    var c = document.getElementById('acuiYo'); if (!c) return; var g = c.querySelector('.acuiGlobo'), v = actNueva();
    if (!v) { if (g) g.remove(); return; }
    if (!g) { g = document.createElement('b'); g.className = 'acuiGlobo'; g.textContent = '1'; c.appendChild(g); }
    g.title = 'Hay una versión nueva de AcuiSuite: ' + v;
  }
  window.acuiActGlobo = actGlobo;
  function ponCta(j) { actGlobo(j); try { if (!j || !j.ok || !j.cuenta || !j.cuenta.id) return; var s = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); if (!s || !s.user || JSON.stringify(s.cuenta) === JSON.stringify(j.cuenta)) return; s.cuenta = j.cuenta; localStorage.setItem('acuisuite:sesion', JSON.stringify(s)); if (window.acuiPlanAviso) window.acuiPlanAviso(); if (window.acuiDemoAviso) window.acuiDemoAviso(); } catch (e) {} }
  function esVen(x) { return !!x && x.rol === 'ventas' && (+x.cuenta || 1) === 1; }
  function nivelDe(u, cu) { return (+(cu || u.cuenta) || 1) > 1 && u.rol === 'super' ? 'Administrador' : NIV[u.rol] || ''; }
  function soloCrea() { try { var s = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null') || {}, u = s.user || {}; return (+((s.cuenta || {}).id || u.cuenta) || 1) > 1 && u.rol !== 'super' && u.rol !== 'admin'; } catch (e) { return false; } }
  function idCta() { try { return ((JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null') || {}).cuenta || {}).id; } catch (e) { return 0; } }
  window.acuiSoloCrea = soloCrea;
  /* 1.5.71: herramientas de cada nivel en las cuentas de clientes (el servidor también lo revisa) */
  function sinHerr(s0) { try { var s = s0 || JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null') || {}, u = s.user || {}; var t = ['acuivisita/', 'acuifeed/', 'acuiagua/', 'acuiform/', 'acuivol/', 'acuipresupuesto/', 'acuiproyeccion/']; if (esVen(u)) return t; if ((+((s.cuenta || {}).id || u.cuenta) || 1) === 1) return [];
    return u.rol === 'empleado' ? t.filter(function (x) { return x !== 'acuiagua/'; }) : u.rol === 'tecnico' ? ['acuipresupuesto/', 'acuiproyeccion/'] : []; } catch (e) { return []; } }
  window.acuiSinHerr = sinHerr;
  if (soloCrea()) { var stS = document.createElement('style'); stS.textContent = '#ek-add{display:none!important}'; document.head.appendChild(stS); }

  /* ---------- modo claro / oscuro, según cada herramienta ---------- */
  function temaActual() {
    var t = raiz.getAttribute('data-theme');
    var ek = document.querySelector('.ek');
    if (ek) t = ek.getAttribute('data-theme') || 'light';
    if (document.getElementById('acuiInvert')) t = 'dark';
    if (t === 'dark' || t === 'oscuro') return 'dark';
    if (t === 'light' || t === 'claro') return 'light';
    return matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  function ponerTema(t) {
    var propio = document.querySelector('#theme, #goTheme');
    var ek = document.querySelector('.ek');
    if (propio && propio.id === 'goTheme') {            // AcuiVisita
      if (temaActual() !== t) propio.click();
    } else if (propio) {                                 // AcuiFeed, AcuiMonitoreo, AcuiForm
      if (temaActual() !== t) propio.click();
    } else if (ek) {                                     // AcuiVol
      if (t === 'dark') ek.setAttribute('data-theme', 'dark'); else ek.removeAttribute('data-theme');
      document.body.style.background = t === 'dark' ? '#0e161c' : '';
      raiz.style.background = t === 'dark' ? '#0e161c' : '';
    } else if (enInicio || document.getElementById('panelApp')) {   // inicio y panel
      raiz.setAttribute('data-theme', t);
    } else {                                             // herramientas sin modo oscuro (AcuiProyección)
      // AcuiProyección se ve siempre en modo claro, aunque el resto de la suite esté en oscuro
      var s = document.getElementById('acuiInvert'); if (s) s.remove();
    }
    try { localStorage.setItem('acuisuite:tema', t); } catch (e) {}
    pintarTema();
  }

  /* ---------- barra ---------- */
  var IC = {
    nube: '<path d="M7 18a5 5 0 1 1 .9-9.9A6 6 0 0 1 19 10.5a4 4 0 0 1-1 7.5z"/><path d="M9 13l3-3 3 3M12 10v7"/>',
    apps: '<rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.6"/>',
    sol: '<circle cx="12" cy="12" r="4.2"/><path d="M12 2v2.2M12 19.8V22M4.9 4.9l1.5 1.5M17.6 17.6l1.5 1.5M2 12h2.2M19.8 12H22M4.9 19.1l1.5-1.5M17.6 6.4l1.5-1.5"/>',
    libro: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/><path d="M8 7.5h8M8 11h5"/>',
    idea: '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.6 10.8c.6.5 1 1.2 1 2V16h5.2v-.2c0-.8.4-1.5 1-2A6 6 0 0 0 12 3z"/>',
    refresca: '<path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/>',
    buzon: '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M13.7 20a2 2 0 0 1-3.4 0"/>',
    mas: '<circle cx="12" cy="5" r="1.6" fill="currentColor"/><circle cx="12" cy="12" r="1.6" fill="currentColor"/><circle cx="12" cy="19" r="1.6" fill="currentColor"/>',
    luna: '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    ajustes: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>'
  };
  function svg(p) { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + p + '</svg>'; }
  function boton(id, titulo, icono) { return '<button type="button" class="ab" id="' + id + '" title="' + titulo + '" aria-label="' + titulo + '">' + svg(icono) + '</button>'; }
  /* botones que van entre la nube y el modo claro/oscuro: Refrescar, Mensajes y Sugerencias */
  function medioHtml() { return boton('acuiRefTop', 'Refrescar', IC.refresca) + boton('acuiMsjBt', 'Mensajes', IC.buzon) + boton('acuiSugTop', 'Sugerencias', IC.idea); }
  var VER = ((document.querySelector('script[src*="inicio.js"]') || {}).src || '').replace(/.*[?&]v=([\d.]+).*/, '$1');
  if (!/^[\d.]+$/.test(VER)) VER = '';
  var enPanel = /\/panel\//.test(location.pathname);
  var visita = !!document.getElementById('goTheme');     // AcuiVisita ya trae sus propios botones
  var css = document.createElement('style');
  css.textContent =
    '.acuiBts{display:flex;gap:10px;z-index:30}' +
    '.acuiBts.flota{position:absolute;top:calc(10px + env(safe-area-inset-top));right:16px}' +
    'header.acuiCab .bub,header.acuiCab .bubbles{pointer-events:none}header.acuiCab{position:relative}header.acuiCab~main{position:relative;z-index:1}' +
    '.ab{width:40px;height:40px;border-radius:11px;border:1.5px solid rgba(255,255,255,.5);background:rgba(255,255,255,.12);color:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;padding:0;transition:background .15s;-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px)}' +
    '.ab:hover{background:rgba(255,255,255,.24)}.ab svg{width:21px;height:21px}' +
    '#acuiNube{position:relative}#acuiNube::after{content:"";position:absolute;right:5px;top:5px;width:9px;height:9px;border-radius:50%;border:1.5px solid #fff;display:none}' +
    '#acuiNube.ok::after{display:block;background:#2fd47a}#acuiNube.mal::after{display:block;background:#ff5a4e}#acuiNube.off::after{display:block;background:#9aa7b4}' +
    '#acuiNube.falta::after{background:#f59e0b!important}#acuiNube.off.falta::after{background:#d23a2f!important}' +
    '#acuiNube .acuiPc{position:absolute;right:-8px;bottom:-8px;min-width:22px;box-sizing:border-box;padding:0 4px;border-radius:99px;background:#f59e0b;color:#fff;font:800 10px/15px Nunito,system-ui,sans-serif;text-align:center;border:1.5px solid #fff;pointer-events:none}#acuiNube.off .acuiPc{background:#d23a2f}' +
    '#acuiOffBar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 14px;padding:10px 14px;border-radius:14px;background:#fff4d6;color:#5a4100;border:1.5px solid #f2c14b;font:600 14px/1.4 Nunito,system-ui,sans-serif}#acuiOffBar.ok{background:#e3f7ea;color:#14532d;border-color:#7fd19c}#acuiOffBar.mal{background:#fde8e6;color:#7a1d15;border-color:#f19a90}' +
    '#acuiOffBar .tx{flex:1 1 260px}#acuiOffBar .br{flex:0 0 140px;height:9px;border-radius:99px;background:rgba(0,0,0,.1);overflow:hidden}#acuiOffBar .br i{display:block;height:100%;background:#f59e0b;border-radius:99px;transition:width .4s}#acuiOffBar.ok .br i{background:#16a34a}' +
    '#acuiOffBar button{background:#0067FF;color:#fff;border:0;border-radius:10px;padding:7px 12px;font:700 13px Nunito,system-ui,sans-serif;cursor:pointer}#acuiOffBar button:disabled{opacity:.6;cursor:default}' +
    '#acuiNube.appVieja::before{content:"!";position:absolute;left:-5px;top:-5px;width:16px;height:16px;border-radius:50%;background:#f59e0b;color:#fff;font:700 11px/16px Nunito,system-ui,sans-serif;text-align:center;border:1.5px solid #fff}' +
    '#acuiMsjBt{position:relative}#acuiMsjBt[data-n]::after{content:attr(data-n);position:absolute;right:-6px;top:-6px;min-width:19px;height:19px;box-sizing:border-box;padding:0 4px;border-radius:99px;background:#ff3b30;color:#fff;font:700 11px/16px Nunito,system-ui,sans-serif;text-align:center;border:1.5px solid #fff}' +
    '#acuiNube.gira svg{animation:acuiGira 1s linear infinite}@keyframes acuiGira{to{transform:rotate(360deg)}}' +
    '#acuiBarra{position:relative;z-index:2147483000;display:flex;align-items:center;gap:12px;padding:calc(12px + env(safe-area-inset-top)) 16px 12px;' +
    'background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0);color:#fff;font:700 20px/1.2 Nunito,"Segoe UI",Roboto,Arial,sans-serif}' +
    '#acuiBarra .marca{display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none;min-width:0;flex:0 1 auto}#acuiBarra .nm{display:flex;flex-direction:column;min-width:0}' +
    '#acuiBarra .nm small{font:600 12.5px/1.25 Nunito,"Segoe UI",Roboto,Arial,sans-serif;opacity:.85;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}' +
    '#acuiBarra .dv{width:1px;align-self:stretch;margin:4px 8px;background:rgba(255,255,255,.45);flex:none}' +
    '#acuiBarra .ds{flex:1;min-width:0;display:flex;flex-direction:column;font:600 14.5px/1.35 Nunito,"Segoe UI",Roboto,Arial,sans-serif}#acuiBarra .ds span,#acuiBarra .ds b{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}#acuiBarra .ds b{color:#ffd34d;font-weight:700}' +
    '#acuiBarra .marca img{width:44px;height:auto;flex:none}' +
    '#acuiBarra .marca .t{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-style:italic;font-weight:700;font-size:22px}#acuiBarra .marca .t b{color:#22c6f4}' +
    '@media (max-width:900px){#acuiBarra .dv,#acuiBarra .ds span,#acuiBarra .ds b{display:none}}' +
    '#acuiBarra .dv,#acuiBarra .ds>*{display:none!important}' +
    '@media (max-width:640px){#acuiBarra{flex-wrap:wrap;row-gap:8px}#acuiBarra .marca{flex:1 1 100%}#acuiBarra .ds{display:none}#acuiBarra .acuiBts{flex:1 1 100%;justify-content:flex-end}}' +
    '#acuiMenu{position:fixed;z-index:2147483001;right:12px;top:calc(62px + env(safe-area-inset-top));width:min(320px,calc(100vw - 24px));background:#fff;color:#13283a;border-radius:16px;' +
    'box-shadow:0 12px 40px rgba(0,0,0,.28);padding:14px;font:14px/1.45 "Segoe UI",Roboto,Arial,sans-serif}' +
    '#acuiMenu b.acuiTit{display:block;font-size:16px;margin-bottom:4px}#acuiMenu p{color:#4f6370;margin:4px 0}' +
    '#acuiMenu a,#acuiMenu button.it{display:flex;align-items:center;gap:10px;width:100%;text-align:left;padding:10px 12px;margin-top:6px;border-radius:11px;border:1px solid #d5e1ea;background:#f6f9fc;color:#13283a;text-decoration:none;font:inherit;font-weight:600;cursor:pointer}' +
    '#acuiAct{position:fixed;left:50%;transform:translateX(-50%);top:calc(12px + env(safe-area-inset-top));z-index:2147483601;display:flex;gap:12px;align-items:center;background:#fff;color:#0b2554;border:2px solid #22c6f4;box-shadow:0 12px 34px rgba(0,0,0,.3);border-radius:14px;padding:10px 12px 10px 16px;font:600 14px Nunito,system-ui,sans-serif;max-width:calc(100vw - 24px)}' +
    '#acuiAct button{font:inherit;font-weight:700;border:0;border-radius:10px;padding:9px 16px;background:#0d58b0;color:#fff;cursor:pointer;flex:none}' +
    '#acuiPrep{font:inherit;font-weight:700;padding:7px 12px;border-radius:9px;border:0;background:#0d58b0;color:#fff;cursor:pointer}#acuiDiag{border-top:1px solid #e3ebf2;margin-top:8px;padding-top:6px}#acuiDiag .acuiInd{display:flex;gap:12px;align-items:center;margin:4px 0 6px;padding:10px;border:1.5px solid #e3eaf2;border-radius:12px;line-height:1.4}' +
    '#acuiMenu a:hover,#acuiMenu button.it:hover{border-color:#0d58b0}#acuiMenu a svg{width:20px;height:20px}' +
    '.acuiAnillo{position:relative;display:inline-grid;place-items:center;flex:none;vertical-align:middle}.acuiAnillo svg{position:absolute;inset:0;width:100%!important;height:100%!important;stroke:none!important;vertical-align:0!important}.acuiAnillo b{position:relative;font-weight:700;font-family:Nunito,system-ui,sans-serif}.acuiAnillo i{position:absolute;right:-3px;bottom:-3px;width:22px;height:22px;border-radius:50%;background:#16a34a;color:#fff;display:grid;place-items:center;font:700 14px/1 system-ui,sans-serif;border:2px solid #fff}#acuiMenu .ok{color:#1e9a4a;font-weight:700}#acuiMenu .mal{color:#d23a2f;font-weight:700}' +
    (visita ? '@media (max-width:520px){header .hd .sub{display:none}header .hd h1 small{display:none}header .hd .tt{min-width:0;flex:1;overflow:hidden}header .hd h1{font-size:19px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}header .hd .lg{padding:3px 5px}header .hd .lg img{height:34px}header .hd .ib{flex:none}}' : '') +
    '@media (max-width:700px){.acuiBts.flota.fila{position:relative;top:auto;right:auto;justify-content:flex-end;margin:0 0 8px;padding-top:env(safe-area-inset-top)}.ab{width:42px;height:42px}.acuiBts{gap:8px}#acuiBarra .marca .t{font-size:18px}#acuiBarra .nm small{font-size:11px}}' +
    '@media (max-width:380px){.ab{width:38px;height:38px}.acuiBts{gap:6px}}' +
    '@media screen and (min-width:1001px){#acuiBarra{padding-left:max(calc(var(--acuiW,100vw)*.05),calc((var(--acuiW,100vw) - 1500px)/2));padding-right:max(calc(var(--acuiW,100vw)*.05),calc((var(--acuiW,100vw) - 1500px)/2))}}' +
    '@media screen and (min-width:1001px){#acuiMenu{right:max(calc(var(--acuiW,100vw)*.05),calc((var(--acuiW,100vw) - 1500px)/2))!important}}#acuiMenu *,#acuiNov,#acuiNov *,#acuiMsj *,#acuiConf *,#acuiSug *,#acuiAyuda *{box-sizing:border-box}' +
    '.acuiBts{position:relative;align-items:center}' +
    '#acuiRefTop.gira svg{animation:acuiGira 1s linear infinite}@keyframes acuiGira{to{transform:rotate(360deg)}}' +
    '.acuiYo{display:flex;align-items:center;gap:8px;height:40px;padding:0 12px 0 4px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.28);color:#fff;font:700 13.5px/1 Nunito,system-ui,sans-serif;cursor:pointer;max-width:230px;flex:none}' +
    '.acuiYo i{font-style:normal;width:32px;height:32px;border-radius:50%;background:#22c6f4;color:#0b2554;display:grid;place-items:center;font-weight:700;font-size:13px;flex:none}' +
    '.acuiYo span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' +
    '.acuiYo .fl{width:16px!important;height:16px!important;flex:none;opacity:.85}' +
    '@media (max-width:700px){.acuiYo{padding:0;background:none;border:0}.acuiYo span,.acuiYo .fl{display:none}.acuiYo i{width:40px;height:40px;border:2px solid rgba(255,255,255,.75);box-sizing:border-box}}' +
    '#acuiYo{position:relative}.acuiGlobo{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;padding:0 5px;box-sizing:border-box;border-radius:9px;background:#d63638;color:#fff;font:700 11px/18px system-ui,sans-serif;text-align:center;box-shadow:0 0 0 2px #fff;pointer-events:none}.acuiGlobo.en{position:static;display:inline-block;margin-left:6px;vertical-align:1px;box-shadow:none}' +
    '#acuiMenu.perfil{padding:10px;max-height:calc(100vh - 84px);overflow:auto;box-sizing:border-box;font-family:Nunito,"Segoe UI",system-ui,sans-serif}#acuiMenu.perfil .pfC{display:flex;gap:12px;align-items:center;padding:12px;border-radius:13px;background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0);color:#fff;margin-bottom:6px}#acuiMenu.perfil .pfC i{font-style:normal;width:48px;height:48px;border-radius:50%;background:#fff;color:#0b3d9c;display:grid;place-items:center;font-weight:700;font-size:16px;flex:none}#acuiMenu.perfil .pfC b{display:block;font-size:16px;font-weight:700}#acuiMenu.perfil .pfC small{font-size:13px;font-weight:600}' +
    '#acuiMenu.perfil a{border:0;background:none;margin:0;padding:10px 12px;min-height:44px;box-sizing:border-box;font-weight:700;font-size:15px}#acuiMenu.perfil a:hover,#acuiMenu.perfil a:focus-visible{background:#eaf3fd}#acuiMenu.perfil a svg{flex:none}#acuiMenu.perfil a small{display:block;font-weight:600;font-size:12.5px;color:#4f6370}#acuiMenu.perfil a.sal{color:#a8261c}#acuiMenu.perfil hr{border:0;border-top:1px solid #d5e1ea;margin:6px 8px}#acuiMenu.perfil .vr{font-size:12px;text-align:center;margin:8px 0 2px}' +
    'html.acuiOscuro #acuiMenu{background:#14202f;color:#eef3f9}html.acuiOscuro #acuiMenu p,html.acuiOscuro #acuiMenu.perfil a small{color:#a9bccb}html.acuiOscuro #acuiMenu a{background:#1c2b3d;color:#eef3f9;border-color:#2f4157}html.acuiOscuro #acuiMenu.perfil a{background:none}html.acuiOscuro #acuiMenu.perfil a:hover{background:#1f3247}html.acuiOscuro #acuiMenu.perfil a.sal{color:#ff9d94}html.acuiOscuro #acuiMenu.perfil hr{border-color:#2f4157}' +
    /* listas de selección: las opciones siguen el color del campo (claro u oscuro; lo mira selLista, abajo), y la escogida siempre se lee */
    'select,input[type=date],input[type=time],input[type=month]{color-scheme:light}select option,select optgroup{background:#fff;color:#13283a}select option:checked{background:#d6e6fb linear-gradient(#d6e6fb,#d6e6fb);color:#0b2554;font-weight:700}select option:disabled{color:#6b7a88}' +
    'select.acuiSelO{color-scheme:dark}select.acuiSelO option,select.acuiSelO optgroup{background:#14202f;color:#eef3f9}select.acuiSelO option:checked{background:#1d4f8f linear-gradient(#1d4f8f,#1d4f8f);color:#fff}select.acuiSelO option:disabled{color:#9fb1c1}' +
    'html.acuiOscuro #acuiLista,[data-theme="dark"] #acuiLista{background:#14202f;color:#eef3f9;border-color:#3a5068}' +
    'html.acuiOscuro input[type=date]::-webkit-calendar-picker-indicator,html.acuiOscuro input[type=time]::-webkit-calendar-picker-indicator{filter:invert(1)}' +
    '#acuiLista{position:fixed;z-index:2147483642;background:#fff;color:#13283a;border:1px solid #9fb3c2;border-radius:10px;box-shadow:0 14px 34px rgba(5,25,60,.28);padding:5px;overflow:auto;max-height:280px;box-sizing:border-box;font:600 15px/1.3 Nunito,"Segoe UI",system-ui,sans-serif}#acuiLista div{padding:9px 12px;border-radius:7px;cursor:pointer}#acuiLista div:hover,#acuiLista div.on{background:#1565d8;color:#fff}' +
    'input[list]::-webkit-calendar-picker-indicator{display:none!important}' +
    'html.acuiOscuro .acuiVer,html.acuiOscuro body>footer,html.acuiOscuro body>footer span{color:#fff!important;opacity:1!important}html.acuiOscuro .acuiVer{opacity:.92!important}' +
    '.acuiPie{display:flex!important;align-items:center;justify-content:center;gap:10px;text-align:center!important;font:600 12px/1.5 Nunito,system-ui,sans-serif!important;color:var(--muted,#6b7a90);padding:14px 12px 18px!important;margin:0!important;background:none!important;position:relative;z-index:1}' +
    '.acuiPie img{width:36px;height:36px;flex:none;object-fit:contain}.acuiPie .acuiV{opacity:.8}.acuiPie .tx{flex:0 1 auto!important}' +
    '@media (max-width:520px){.acuiPie{font-size:11px!important}}' +
    'html.acuiOscuro .acuiPie,html.acuiOscuro .acuiPie span{color:#fff!important}' +
    '#acuiAviso{position:fixed;left:50%;bottom:calc(84px + env(safe-area-inset-bottom));transform:translate(-50%,20px);opacity:0;z-index:2147483600;background:#0b2554;color:#fff;border:1px solid rgba(255,255,255,.25);box-shadow:0 10px 30px rgba(0,0,0,.35);border-radius:14px;padding:11px 16px;font:700 14px Nunito,system-ui,sans-serif;display:flex;gap:9px;align-items:center;transition:.3s;pointer-events:none;max-width:calc(100vw - 32px)}' +
    '#acuiAviso.si{opacity:1;transform:translate(-50%,0)}#acuiAviso b{width:10px;height:10px;border-radius:50%;flex:none}#acuiAviso.ok b{background:#2bd46a}#acuiAviso.off b{background:#9aa7b8}';
  /* app instalada en PC con la barra del navegador oculta (window-controls-overlay): franja azul arrastrable arriba, solo minimizar/maximizar/cerrar */
  css.textContent += '#acuiTitulo{display:none}' +
    '@media (display-mode: window-controls-overlay){html{padding-top:env(titlebar-area-height,32px)}#acuiTitulo{display:flex;align-items:center;gap:8px;position:fixed;top:0;left:0;right:0;height:env(titlebar-area-height,32px);padding-left:calc(env(titlebar-area-x,0px) + 12px);background:#0b3d9c;color:#fff;font:700 13px/1 Nunito,system-ui,sans-serif;z-index:2147483646;-webkit-app-region:drag;app-region:drag;user-select:none}#acuiTitulo img{width:18px;height:18px;border-radius:5px;background:#fff}#acuiTitulo i{font-style:normal;color:#22c6f4}}';
  document.head.appendChild(css);
  /* antes de abrirse una lista se mira el color real de su campo: así sus opciones nunca quedan oscuro sobre oscuro ni claro sobre claro */
  function selLista(e) {
    var s = e.target && e.target.closest && e.target.closest('select'); if (!s) return; var n = s, c = null;
    for (; n && n.nodeType === 1; n = n.parentElement) { var m = getComputedStyle(n).backgroundColor.match(/[\d.]+/g); if (m && (m[3] === undefined || +m[3] > .5)) { c = m; break; } }
    s.classList.toggle('acuiSelO', !!c && (c[0] * .299 + c[1] * .587 + c[2] * .114) < 128);
  }
  ['pointerdown', 'mousedown', 'touchstart', 'focusin', 'mouseover'].forEach(function (k) { document.addEventListener(k, selLista, { capture: true, passive: true }); });
  (function () {
    var t = document.createElement('div'); t.id = 'acuiTitulo';
    t.innerHTML = '<img src="' + base + 'iconos/acuisuite4-192.png?v=4" alt="">Acui<i>Suite</i>';
    document.body.appendChild(t);
  })();

  function grupo(extra) {
    var g = document.createElement('div');
    g.className = 'acuiBts' + (extra ? ' ' + extra : '');
    /* orden: Herramientas · Nube · Refrescar · Mensajes · Sugerencias · Modo claro/oscuro · Perfil (lo agrega chip()) */
    g.innerHTML = boton('acuiApps', 'Herramientas de AcuiSuite', IC.apps) + boton('acuiNube', 'Sesión y guardado', IC.nube) + medioHtml() + boton('acuiTema', 'Modo claro / oscuro', IC.sol);
    return g;
  }
  /* ---------- encabezado único: logo, nombre y descripción de la herramienta, usuario y botones ---------- */
  function sacar(cab) {
    var r = { sub: '', d1: '', d2: '' };
    var t = document.title.split('·'); if (t[1]) r.sub = t.slice(1).join('·').trim();
    if (!cab) return r;
    var s = cab.querySelector('.sub'); if (s) r.sub = s.textContent.replace(/\s+/g, ' ').trim();
    var p = cab.querySelector('.sp p');
    if (p) { var b = p.querySelector('b'); r.d2 = b ? b.textContent.trim() : ''; r.d1 = p.textContent.replace(r.d2, '').replace(/\s+/g, ' ').trim(); }
    else if (cab.querySelector('.brand')) { var h = cab.querySelector('h1'), pp = cab.querySelector('p'); r.d1 = h ? (h.innerText || h.textContent).replace(/\s+/g, ' ').trim() : ''; r.d2 = pp ? pp.textContent.trim() : ''; }
    return r;
  }
  if (enInicio) {
    var sitio = document.getElementById('acuiSitio'), g0 = grupo();
    while (g0.firstChild) sitio.appendChild(g0.firstChild);
  } else {
    var cab = document.querySelector('body > header, header.hero, body > div > header');
    var info = sacar(cab);
    var bar = document.createElement('div');
    bar.id = 'acuiBarra';
    var nombre = (document.title.split('·')[0] || 'AcuiSuite').trim().replace(/\s+v?\d[\d.]*$/, '');
    if (enPanel) { nombre = 'AcuiPanel'; info.sub = 'Panel de administración'; }
    var m = nombre.match(/^Acui(.*)$/), k = nombre.lastIndexOf(' ');
    bar.innerHTML = '<a class="marca" href="' + base + '" title="AcuiSuite"><img src="' + base + 'iconos/suite/acuisuite-logo.png?v=5" alt=""><span class="nm"><span class="t">' +
      (m ? 'Acui<b>' + m[1] + '</b>' : k > 0 ? nombre.slice(0, k + 1) + '<b>' + nombre.slice(k + 1) + '</b>' : nombre) + '</span>' +
      (info.sub ? '<small>' + esc(info.sub) + '</small>' : '') + '</span></a>' +
      (info.d1 || info.d2 ? '<span class="dv"></span><div class="ds"><span>' + esc(info.d1) + '</span><b>' + esc(info.d2) + '</b></div>' : '<div class="ds"></div>');
    if (visita) {
      // AcuiVisita: sus botones (sincronizar, tema y ajustes) pasan a la franja con su misma función
      var g = document.createElement('div'); g.className = 'acuiBts';
      var ap = document.createElement('div'); ap.innerHTML = boton('acuiApps', 'Herramientas de AcuiSuite', IC.apps); g.appendChild(ap.firstChild);
      var sy = document.getElementById('goSync'); if (sy) { sy.classList.add('ab'); g.appendChild(sy); }
      var gm = document.createElement('div'); gm.innerHTML = medioHtml(); while (gm.firstChild) g.appendChild(gm.firstChild);
      var th = document.getElementById('goTheme'); if (th) { th.classList.add('ab'); g.appendChild(th); }
      bar.appendChild(g);
      var gs = document.getElementById('goSync');
      if (gs) { gs.classList.remove('hide'); new MutationObserver(function () { if (gs.classList.contains('hide')) gs.classList.remove('hide'); }).observe(gs, { attributes: true, attributeFilter: ['class'] }); }
    } else bar.appendChild(grupo());
    if (cab) {
      // lo que venía montado sobre el encabezado viejo (margen negativo) baja para no quedar debajo de la franja
      var nx = cab.nextElementSibling;
      while (nx && /^(SCRIPT|STYLE|svg)$/i.test(nx.tagName)) nx = nx.nextElementSibling;
      cab.style.display = 'none';
      [nx, nx && nx.firstElementChild].forEach(function (x) { if (x && parseFloat(getComputedStyle(x).marginTop) < 0) x.style.marginTop = '16px'; });
    }
    document.body.insertBefore(bar, document.body.firstChild);
    // ocupa todo el ancho aunque la herramienta limite el ancho de la página
    var cs = getComputedStyle(document.body);
    /* ancho real de la página, sin la barra de desplazamiento vertical (100vw la cuenta y hacía salir la barra horizontal) */
    var anchoR = function () { raiz.style.setProperty('--acuiW', raiz.clientWidth + 'px'); };
    anchoR(); window.addEventListener('resize', anchoR); try { new ResizeObserver(anchoR).observe(raiz); new ResizeObserver(anchoR).observe(document.body); } catch (e) {}
    bar.style.width = 'var(--acuiW, 100vw)'; bar.style.boxSizing = 'border-box';
    bar.style.marginLeft = 'calc(50% - var(--acuiW, 100vw) / 2)';
    bar.style.marginTop = '-' + cs.paddingTop;
    bar.style.marginBottom = cs.paddingTop === '0px' ? '0' : cs.paddingTop;
    var propio = document.getElementById('theme');
    if (propio) propio.style.display = 'none';
  }

  /* ---------- nombre del usuario conectado, junto a los botones ---------- */
  function iniciales(t) { return String(t || '').trim().split(/\s+/).slice(0, 2).map(function (x) { return x.charAt(0); }).join('').toUpperCase() || '?'; }
  function chip() {
    var s0 = null; try { s0 = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); } catch (e) {}
    var us = s0 && s0.user, c = document.getElementById('acuiYo');
    var nom = us ? (us.nombre || (us.usuario === 'admin' ? 'Administrador' : us.usuario)) : 'Entrar';
    if (!c) {
      var caja = document.querySelector('#acuiSitio, #acuiBarra .acuiBts'); if (!caja) return;
      c = document.createElement('button'); c.type = 'button'; c.id = 'acuiYo'; c.className = 'acuiYo'; c.setAttribute('aria-haspopup', 'true');
      caja.appendChild(c);
      c.addEventListener('click', function (e) { e.stopPropagation(); if (document.querySelector('#acuiMenu.perfil')) cerrarMenu(); else ajustes(); });
    }
    c.title = us ? 'Perfil de ' + nom + (us.rol ? ' · ' + nivelDe(us, idCta()) : '') : 'Entrar a AcuiSuite'; c.setAttribute('aria-label', c.title);
    c.innerHTML = fotoYo(us, nom) + '<span>' + esc(nom) + '</span>' + svg('<path d="m6 9 6 6 6-6"/>').replace('width="22" height="22"', 'width="16" height="16" class="fl"');
    actGlobo();
  }
  function fotoYo(us, nom) { return us && us.foto ? '<i style="background:#fff url(\'' + String(us.foto).replace(/['"\\()]/g, '') + '\') center/cover no-repeat"></i>' : '<i>' + esc(iniciales(nom)) + '</i>'; }
  window.acuiUsuario = function () { chip(); if (window.acuiMensajes) { botonMensajes(); if (enInicio && ses && ses.token && msjN < 0) comprobar(); } };
  /* ---------- versión abajo en cada herramienta ---------- */
  if (!enInicio && !enPanel && VER) {
    var pie = document.createElement('footer'); pie.className = 'acuiPie';
    pie.innerHTML = '<img src="' + base + 'iconos/suite/agroguajira.png?v=3" alt="Agroindustriales de la Guajira" width="36" height="36"><span class="tx">© AcuiSuite 2026 · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados<br><span class="acuiV">Versión ' + esc(VER) + '</span></span>';
    document.body.appendChild(pie);
    if (visita) pie.style.paddingBottom = 'calc(96px + env(safe-area-inset-bottom))';
  }
  /* en modo oscuro los créditos de abajo van en blanco (se revisa cada vez que cambia el tema) */
  function pieTema() {
    var osc = temaActual() === 'dark';
    /* se mira el color real del fondo: una herramienta sin modo oscuro sigue clara aunque el equipo esté en oscuro */
    var f = fondoOscuro(); if (f !== null) osc = f;
    if (raiz.classList.contains('acuiOscuro') !== osc) raiz.classList.toggle('acuiOscuro', osc);
  }
  function fondoOscuro() {
    var els = [document.body, raiz];
    for (var i = 0; i < els.length; i++) {
      if (!els[i]) continue;
      var m = getComputedStyle(els[i]).backgroundColor.match(/rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?/);
      if (!m || (m[4] !== undefined && +m[4] < 0.5)) continue;
      return (0.2126 * m[1] + 0.7152 * m[2] + 0.0722 * m[3]) < 128;
    }
    return null;
  }
  var pieT = 0;
  function pieTarde() { pieTema(); clearTimeout(pieT); pieT = setTimeout(pieTema, 450); }
  try {
    pieTema(); setTimeout(pieTema, 600);
    new MutationObserver(pieTarde).observe(document.documentElement, { attributes: true, subtree: true, childList: true, attributeFilter: ['data-theme', 'class'] });
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', pieTarde);
  } catch (e) {}
  /* ---------- avisos: listo sin internet / navegando sin internet ---------- */
  var tAviso = null;
  function aviso(txt, tipo) {
    var a = document.getElementById('acuiAviso');
    if (!a) { a = document.createElement('div'); a.id = 'acuiAviso'; document.body.appendChild(a); }
    a.className = tipo || ''; a.innerHTML = '<b></b><span>' + esc(txt) + '</span>';
    requestAnimationFrame(function () { a.classList.add('si'); });
    clearTimeout(tAviso); tAviso = setTimeout(function () { a.classList.remove('si'); }, 4200);
  }
  window.addEventListener('offline', function () { aviso('Navegando sin internet', 'off'); });
  window.addEventListener('online', function () { aviso('Conexión restablecida', 'ok'); });
  if (!navigator.onLine) setTimeout(function () { aviso('Navegando sin internet', 'off'); }, 600);
  if ('serviceWorker' in navigator) navigator.serviceWorker.addEventListener('message', function (e) {
    var d = e.data || {};
    if (d.tipo !== 'guardado' || !d.listo) return;
    if (!visita) nubeEstado('ok');
    var ya = ''; try { ya = localStorage.getItem('acuisuite:listo') || ''; } catch (x) {}
    if (ya !== VER) { aviso('✓ Listo para trabajar sin internet', 'ok'); try { localStorage.setItem('acuisuite:listo', VER); } catch (x) {} }
  });

  /* ---------- la nube muestra el estado: gira al conectar, verde si todo bien, roja si falla, gris sin internet ---------- */
  var NUBE_TIT = { ok: 'Conectado al servidor', mal: 'Sin conexión con el servidor o la sesión se cerró', off: 'Sin internet', gira: 'Conectando…' };
  function nubeEstado(e) {
    var b = document.getElementById('acuiNube'); if (!b) return;
    b.classList.remove('ok', 'mal', 'off', 'gira'); b.classList.add(e);
    b.title = NUBE_TIT[e] || 'Sesión y guardado';
    pintaOff();
  }
  /* ---------- 1.5.105: la nube también dice cuánto está guardado para trabajar sin internet ----------
     verde solo si hay conexión Y el modo sin internet está al 100 %; si falta, punto naranja con el % encima (rojo sin internet) */
  var OFF = { pc: null, f: [], guardando: false, intentos: 0, error: false, visto: false };
  window.acuiOff = OFF;
  function pedirEstado() {
    if (!('serviceWorker' in navigator)) return;
    navigator.serviceWorker.getRegistration(base).then(function (r) { var w = r && (r.active || r.waiting || r.installing); if (w) w.postMessage({ tipo: 'estado', sin: sinHerr() }); }).catch(function () {});
  }
  window.acuiPedirEstado = pedirEstado;
  function guardarYa() {
    if (!navigator.onLine || !window.acuiGuardar) return;
    OFF.guardando = true; OFF.error = false; pintaOff();
    window.acuiGuardar(true);
    clearTimeout(guardarYa.t); guardarYa.t = setTimeout(function () { if (OFF.guardando) { OFF.guardando = false; OFF.error = true; pintaOff(); } }, 90000);
  }
  window.acuiGuardarYa = guardarYa;
  function pintaOff() {
    var b = document.getElementById('acuiNube'), sinU = !u && !(function () { releer(); return u; })();
    var falta = OFF.pc != null && OFF.pc < 100 && !sinU;
    if (b) {
      b.classList.toggle('falta', falta);
      var s = b.querySelector('.acuiPc');
      if (falta) { if (!s) { s = document.createElement('span'); s.className = 'acuiPc'; b.appendChild(s); } s.textContent = OFF.pc + '%'; b.title = (navigator.onLine ? 'Conectado. ' : 'Sin internet. ') + 'Modo sin internet al ' + OFF.pc + ' %: falta guardar ' + OFF.f.join(', '); }
      else if (s) s.remove();
    }
    if (!enInicio) return;
    var cont = document.querySelector('#suiteInicio .grid'), bar = document.getElementById('acuiOffBar');
    if (!cont || sinU || OFF.pc == null) { if (bar) bar.remove(); return; }
    if (!falta) {
      if (bar && OFF.visto && !bar.classList.contains('ok')) { bar.className = 'ok'; bar.innerHTML = '<span class="tx">✓ <b>Listo:</b> ya puedes trabajar sin internet. Todas tus herramientas quedaron guardadas en este equipo.</span><span class="br"><i style="width:100%"></i></span>'; setTimeout(function () { var x = document.getElementById('acuiOffBar'); if (x) x.remove(); }, 6000); }
      else if (bar && !bar.classList.contains('ok')) bar.remove();
      return;
    }
    if (!bar) { bar = document.createElement('div'); bar.id = 'acuiOffBar'; cont.parentNode.insertBefore(bar, cont); }
    OFF.visto = true;
    var n = OFF.f.length, on = navigator.onLine;
    bar.className = on && !OFF.error ? '' : 'mal';
    bar.innerHTML = '<span class="tx">' + (!on ? '<b>Sin internet.</b> Solo puedes abrir lo que ya está guardado (' + OFF.pc + ' %). Falta: ' + esc(OFF.f.join(', ')) + '.'
      : OFF.error ? '<b>No se pudo guardar todo para usar sin internet (' + OFF.pc + ' %).</b> Revisa la señal y toca Reintentar.'
      : '<b>' + (OFF.guardando ? 'Guardando para usar sin internet: ' : 'Todavía no puedes trabajar sin internet: ') + OFF.pc + ' %.</b> ' + (n === 1 ? 'Falta 1 herramienta' : 'Faltan ' + n + ' herramientas') + '. Deja AcuiSuite abierto con internet hasta que llegue a 100 %.') + '</span>' +
      '<span class="br"><i style="width:' + OFF.pc + '%"></i></span>' + (on ? '<button type="button"' + (OFF.guardando ? ' disabled>Guardando…' : '>' + (OFF.error ? 'Reintentar' : 'Guardar ahora')) + '</button>' : '');
    var bt = bar.querySelector('button'); if (bt) bt.onclick = function () { guardarYa(); };
  }
  window.acuiPintaOff = pintaOff;
  if ('serviceWorker' in navigator) navigator.serviceWorker.addEventListener('message', function (e) {
    var m = e.data || {};
    if (m.tipo === 'estado' || m.tipo === 'guardado') {
      if (m.total) { var f = m.faltan || []; OFF.pc = Math.max(0, Math.round(100 * (m.total - f.length) / m.total)); OFF.f = f.map(function (a) { return NOMBRES[a] || a; }); }
      if (m.tipo === 'guardado') {
        OFF.guardando = false; clearTimeout(guardarYa.t);
        if (!m.listo) { OFF.intentos++; if (OFF.intentos >= 3) OFF.error = true; else if (navigator.onLine) setTimeout(guardarYa, 45000); }
        else { OFF.intentos = 0; OFF.error = false; }
        if (!m.total) pedirEstado();
      }
      pintaOff();
    }
  });
  setTimeout(pedirEstado, 2500);
  window.addEventListener('online', function () { OFF.error = false; OFF.intentos = 0; setTimeout(pedirEstado, 1500); });
  window.addEventListener('offline', function () { pintaOff(); });
  function comprobar(cb) {
    releer();
    if (!navigator.onLine) { nubeEstado('off'); cb && cb('off'); return; }
    if (!ses || !ses.token) { nubeEstado('mal'); cb && cb('sinses'); return; }
    nubeEstado('gira');
    var t0 = Date.now();
    fetch(base + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, credentials: 'same-origin', body: JSON.stringify({ action: 'ping', token: ses.token }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { ponCta(j); if (j && j.ok && j.user) { try { var s2 = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); if (s2 && s2.user && (s2.user.foto || '') !== (j.user.foto || '')) { s2.user.foto = j.user.foto || ''; localStorage.setItem('acuisuite:sesion', JSON.stringify(s2)); chip(); } } catch (e) {} } if (j && j.ok && typeof j.semanal === 'string') recordarCopia(j.semanal); if (j && j.ok && typeof j.mensajes === 'number') hayMensajes(j.mensajes); if (j && j.error === 'DEMO') demoFin(j); if (j && j.ok && j.cuenta) { try { var s1 = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); if (s1 && JSON.stringify(s1.cuenta) !== JSON.stringify(j.cuenta)) { s1.cuenta = j.cuenta; localStorage.setItem('acuisuite:sesion', JSON.stringify(s1)); demoAviso(); } } catch (e) {} } setTimeout(function () { nubeEstado(j.ok ? 'ok' : 'mal'); cb && cb(j.ok ? 'ok' : 'ses'); }, Math.max(0, 700 - (Date.now() - t0))); })
      .catch(function () { nubeEstado('mal'); cb && cb('red'); });
  }

  /* recordatorio semanal (solo el dueño, en la pantalla de inicio): descargar la copia del sitio */
  function recordarCopia(f) {
    if (!enInicio || document.getElementById('acuiSemanal')) return;
    var t = f ? Date.parse(f) : 0;
    if (t && Date.now() - t < 7 * 864e5) return;
    try { if (sessionStorage.getItem('acuisuite:semanal')) return; } catch (e) {}
    var d = document.createElement('div'); d.id = 'acuiSemanal';
    d.style.cssText = 'position:fixed;left:50%;top:calc(84px + env(safe-area-inset-top));transform:translateX(-50%);z-index:2147482000;width:min(560px,calc(100% - 24px));box-sizing:border-box;background:#fff4d6;color:#5a4100;border:1.5px solid #f2c14b;border-radius:14px;padding:12px 14px;box-shadow:0 8px 24px rgba(0,0,0,.18);font:600 14px/1.4 system-ui,sans-serif;display:flex;gap:10px;align-items:center;flex-wrap:wrap';
    d.innerHTML = '<span style="flex:1 1 240px">📦 <b>Recordatorio semanal:</b> descarga la copia de seguridad del sitio y guárdala en tu computador o en Drive.' + (t ? ' La última fue el ' + esc(new Date(t).toLocaleDateString('es-CO', { day: 'numeric', month: 'short' })) + '.' : '') + '</span>' +
      '<a href="' + base + 'panel/?t=copias" style="background:#0067FF;color:#fff;text-decoration:none;font-weight:700;padding:8px 12px;border-radius:10px">Descargar copia</a><button type="button" style="background:none;border:0;color:#5a4100;font:inherit;font-weight:700;cursor:pointer">Más tarde</button>';
    d.querySelector('button').onclick = function () { try { sessionStorage.setItem('acuisuite:semanal', '1'); } catch (e) {} d.remove(); };
    document.body.appendChild(d);
  }
  function pintarTema() {
    var b = document.getElementById('acuiTema');
    if (b) b.innerHTML = svg(temaActual() === 'dark' ? IC.luna : IC.sol);
  }

  /* ---------- menús ---------- */
  function cerrarMenu() { var x = document.getElementById('acuiMenu'); if (x) x.remove(); }
  function menu(html, cls) {
    cerrarMenu();
    var d = document.createElement('div'); d.id = 'acuiMenu'; d.className = cls || ''; d.innerHTML = html;
    document.body.appendChild(d);
    setTimeout(function () { document.addEventListener('click', function f(e) { if (!d.contains(e.target)) { cerrarMenu(); document.removeEventListener('click', f); } }); }, 0);
    return d;
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function releer() { try { ses = JSON.parse(localStorage.getItem('acuisuite:sesion') || 'null'); } catch (e) { ses = null; } u = ses && ses.user ? ses.user : null; }
  function quien() {
    releer();
    if (!u) return '<p>No has entrado con tu usuario.</p>';
    return '<p><b>' + esc(u.nombre || u.usuario) + '</b><br>' + esc((ses.cuenta && ses.cuenta.nombre ? ses.cuenta.nombre + ' · ' : '') + nivelDe(u, idCta())) + '</p>';
  }
  /* ---------- estado del modo sin internet (para revisar en cualquier equipo) ---------- */
  var NOMBRES = { './': 'Inicio', 'acuivisita/': 'Visita', 'acuifeed/': 'Feed', 'acuiagua/': 'Monitoreo', 'acuiform/': 'Fórmula', 'acuivol/': 'Volumen', 'acuipresupuesto/': 'Presupuesto y Proyección', 'acuiproyeccion/': 'Proyección' };
  /* círculo de avance del modo sin internet: % guardado en el equipo; al 100 % verde con chulito */
  function anillo(p, t) {
    var r = 26, c = 2 * Math.PI * r, col = p >= 100 ? '#16a34a' : p >= 50 ? '#f59e0b' : '#d23a2f', ch = p >= 100, g = t < 50;
    return '<span class="acuiAnillo" style="width:' + t + 'px;height:' + t + 'px" role="img" aria-label="' + p + ' % listo para trabajar sin internet"><svg viewBox="0 0 64 64" width="' + t + '" height="' + t + '"><circle cx="32" cy="32" r="' + r + '" fill="none" stroke="#e3eaf2" stroke-width="7"/><circle cx="32" cy="32" r="' + r + '" fill="none" stroke="' + col + '" stroke-width="7" stroke-linecap="round" stroke-dasharray="' + (c * p / 100).toFixed(1) + ' ' + c.toFixed(1) + '" transform="rotate(-90 32 32)"/></svg><b style="color:' + col + ';font-size:' + (g ? 8 : 15) + 'px">' + p + '%</b>' + (ch ? '<i style="' + (g ? 'width:14px;height:14px;font-size:9px;right:-4px;bottom:-4px' : '') + '">✓</i>' : '') + '</span>';
  }
  function diag(d) {
    var el = document.createElement('div'); el.id = 'acuiDiag';
    el.innerHTML = '<p><b>Modo sin internet</b><br><span id="acuiDiagTx">Revisando…</span></p>';
    d.appendChild(el);
    var tx = el.querySelector('#acuiDiagTx');
    function poner(h) { tx.innerHTML = h; }
    if (!('serviceWorker' in navigator)) return poner('<span class="mal">Este navegador no permite trabajar sin internet. Usa Chrome o la app.</span>');
    if (!window.isSecureContext) return poner('<span class="mal">Abre la suite con https:// para usarla sin internet.</span>');
    if (window.acuiSWerr) return poner('<span class="mal">No se pudo activar: ' + esc(window.acuiSWerr) + '</span>');
    var listo = false;
    function oir(e) {
      var m = e.data || {}; if (m.tipo !== 'estado') return; listo = true;
      navigator.serviceWorker.removeEventListener('message', oir);
      var ctl = !!navigator.serviceWorker.controller;
      var f = (m.faltan || []).map(function (a) { return NOMBRES[a] || a; });
      var tot = m.total || 7, pc = Math.max(0, Math.round(100 * (tot - f.length) / tot));
      var p0 = el.querySelector('p'); p0.innerHTML = '<span id="acuiDiagTx"></span>'; tx = p0.firstChild;
      var ind = el.querySelector('.acuiInd'); if (!ind) { ind = document.createElement('div'); ind.className = 'acuiInd'; el.insertBefore(ind, el.firstChild); }
      ind.innerHTML = anillo(pc, 64) + '<div><b>Modo sin internet</b><br>' + (f.length ? '<span class="mal"><b>Todavía no puedes trabajar sin internet.</b><br>Falta guardar: ' + esc(f.join(', ')) + '</span>' : '<span class="ok">Listo para trabajar sin internet</span><br><small style="opacity:.75">' + (tot === 7 ? 'Inicio y 6 herramientas guardadas' : 'Inicio y tus herramientas guardadas') + ' en el equipo</small>') + (f.length && navigator.onLine ? '<br><button type="button" id="acuiPrep" style="margin-top:6px">Guardar ahora</button>' : '') + '</div>';
      poner(
        (ctl ? '' : '<span class="mal">Esta pestaña aún no lo usa: recárgala una vez.</span><br>') +
        '<small style="opacity:.7">Página ' + esc(VER) + ' · copia ' + esc(m.version) + '</small>' + appVer());
      var bt = el.querySelector('#acuiPrep');
      if (bt) bt.onclick = function (ev) { ev.stopPropagation(); bt.disabled = true; bt.textContent = 'Guardando…'; guardarYa();
        /* espera la respuesta del guardado (antes esperaba 4 s fijos y podía quedarse en «Guardando…») */
        var fin = function (e2) { var m2 = e2.data || {}; if (m2.tipo !== 'guardado') return; navigator.serviceWorker.removeEventListener('message', fin); clearTimeout(tf); if (document.body.contains(el)) { el.remove(); diag(d); } };
        navigator.serviceWorker.addEventListener('message', fin);
        var tf = setTimeout(function () { navigator.serviceWorker.removeEventListener('message', fin); if (document.body.contains(el)) { bt.disabled = false; bt.textContent = 'Reintentar'; var nn = document.createElement('div'); nn.className = 'mal'; nn.style.marginTop = '4px'; nn.textContent = 'No se pudo guardar todo. Revisa la señal y vuelve a intentar.'; bt.parentNode.appendChild(nn); } }, 90000); };
    }
    navigator.serviceWorker.addEventListener('message', oir);
    navigator.serviceWorker.getRegistration(base).then(function (r) {
      var w = r && (r.active || r.waiting || r.installing);
      if (!w) return poner('<span class="mal">Aún no está activo. Recarga la página con internet.</span>');
      w.postMessage({ tipo: 'estado', sin: sinHerr() });
      setTimeout(function () { if (!listo) poner('<span class="mal">Instalándose… vuelve a abrir este menú en unos segundos.</span>'); }, 2500);
    }).catch(function (e) { poner('<span class="mal">' + esc(e.message || e) + '</span>'); });
  }
  /* versión de la app de Android (desde la 1.6 viene en el navegador de la app; antes decía 1.0) */
  function verApp() {
    try { if (window.AcuiApp && typeof AcuiApp.version === 'function') { var x = AcuiApp.version(); if (x) return x; } } catch (e) {}
    var m = /AcuiSuiteApp\/([\d.]+)/.exec(navigator.userAgent); if (!m) return '';
    return m[1] === '1.0' ? '1.5' : m[1];
  }
  /* desde la 1.5.41 la app lleva la versión del sitio (1.5.41…); las de antes se numeraban 1.0–1.7 (dos números) y siempre son más viejas */
  function claveVer(v) { var p = String(v).split('.').map(Number); return p.length < 3 ? [0].concat(p) : p; }
  function menorVer(a, b) { a = claveVer(a); b = claveVer(b); for (var i = 0; i < Math.max(a.length, b.length); i++) { var x = a[i] || 0, y = b[i] || 0; if (x !== y) return x < y; } return false; }
  var appNueva = null;
  function appVer() {
    var v = verApp(); if (!v) return '';
    var m = /AcuiSuiteApp\/([\d.]+)/.exec(navigator.userAgent), vieja = m && m[1] === '1.0';
    if (!appNueva) return '';   // un solo número de versión: el del sitio. El de la app solo sale si hay que actualizarla
    return '<br><small style="opacity:.85">App de Android: <b>' + (vieja ? '1.5 o anterior' : esc(v)) + '</b>' + (appNueva ? ' · <a href="#" onclick="window.acuiAppActualizar&&acuiAppActualizar(true);return false" style="color:#079ee6;font-weight:700">Actualizar a la ' + esc(appNueva.v) + '</a>' : '') + '</small>';
  }
  /* aviso para actualizar la APP de Android (aparte de la actualización de la página, que es automática) */
  function appActualizar(forzar) {
    var v = verApp(); if (!v || !appNueva) return;
    /* no se muestra encima de las novedades ni de la barra de "versión nueva": sale cuando se cierran (antes se tapaban y el aviso se perdía 12 h) */
    if (document.getElementById('acuiNov') || document.getElementById('acuiSplash') || document.getElementById('abriendo')) { clearTimeout(appActualizar.t); appActualizar.t = setTimeout(function () { appActualizar(forzar); }, 1500); return; }
    if (!forzar && posponeApp()) return;
    if (document.getElementById('acuiApp')) return;
    var url = new URL(appNueva.apk, new URL(base, location.href)).href, directo = !!(window.AcuiApp && typeof AcuiApp.instalar === 'function');
    var w = document.createElement('div'); w.id = 'acuiApp';
    w.innerHTML = '<style>#acuiApp{position:fixed;inset:0;z-index:2147483060;background:rgba(5,20,45,.6);display:grid;place-items:center;padding:16px;font-family:Nunito,system-ui,sans-serif}#acuiApp .cj{background:#fff;color:#14304f;border-radius:18px;max-width:480px;width:100%;padding:20px 22px;box-shadow:0 20px 60px rgba(0,0,0,.35);font-size:15px;line-height:1.5}#acuiApp h2{margin:0 0 6px;font-size:20px;color:#0a2a5e;font-weight:700}#acuiApp ol{padding-left:20px;margin:8px 0}#acuiApp .bt{display:flex;gap:10px;justify-content:flex-end;margin-top:12px}#acuiApp button{font:inherit;font-weight:700;font-size:15px;border-radius:11px;padding:10px 16px;cursor:pointer;border:1.5px solid #cdd9e6;background:#fff;color:#14304f}#acuiApp button.pri{background:linear-gradient(180deg,#25c3ff,#079ee6);border-color:transparent;color:#fff}</style>' +
      '<div class="cj"><h2>Nueva versión de la app: ' + esc(appNueva.v) + '</h2><p>Tienes ' + (/AcuiSuiteApp\/1\.0\b/.test(navigator.userAgent) ? 'una versión <b>anterior</b> de la app de Android' : 'la app de Android <b>' + esc(v) + '</b>') + '. La página de AcuiSuite se actualiza sola, pero <b>la app</b> hay que instalarla. ' + (appNueva.aparte && menorVer(v, appNueva.aparte) ? 'Esta vez se instala <b>aparte</b> de la que tienes: abre la nueva, entra con tu usuario y, cuando veas tus datos, desinstala la anterior. Antes revisa que la <b>nube</b> de arriba esté en verde. Las próximas se instalan encima.</p>' : 'Se instala encima: <b>no desinstales</b> y no pierdes tus datos. Al abrirla de nuevo verás las novedades.</p>') +
      (directo ? '<ol><li>Toca <b>Actualizar la app</b>.</li><li>Si Android lo pide, permite <b>instalar apps</b> de AcuiSuite y vuelve a tocar el botón.</li><li>Toca <b>Instalar</b> (o <b>Actualizar</b>).</li></ol>'
        : '<ol><li>Toca <b>Descargar la app</b>.</li><li>Cuando termine, toca la notificación de la descarga (o abre <b>Archivos › Descargas</b>) y abre <b>' + esc(appNueva.apk.split('/').pop()) + '</b>.</li><li>Si Android lo pide, permite instalar apps desconocidas y toca <b>Instalar</b> (o <b>Actualizar</b>).</li></ol>') +
      '<div class="bt"><button type="button" data-x>Más tarde</button><button type="button" class="pri" data-ok>' + (directo ? 'Actualizar la app' : 'Descargar la app') + '</button></div></div>';
    document.body.appendChild(w);
    w.querySelector('[data-x]').onclick = function () { try { sessionStorage.setItem('acuisuite:appAviso:' + appNueva.v, String(Date.now())); } catch (e) {} w.remove(); if (window.acuiNovedades) acuiNovedades(); };
    w.querySelector('[data-ok]').onclick = function () { if (directo) AcuiApp.instalar(url); else location.href = url; w.remove(); };
  }
  /* "Más tarde" pospone solo esa versión de la app (antes una clave general podía esconder el aviso de una app más nueva) */
  /* "Más tarde" solo vale mientras la app siga abierta: la próxima vez que se abra AcuiSuite el aviso vuelve a salir (pedido del usuario: que se vea) */
  function posponeApp() { try { return appNueva ? +sessionStorage.getItem('acuisuite:appAviso:' + appNueva.v) || 0 : 0; } catch (e) { return 0; } }
  /* versión de la app junto a la versión de la página, con enlace para actualizarla si hay una más nueva */
  function pieApp() {
    var v = verApp(); if (!v) return;
    document.querySelectorAll('.acuiV').forEach(function (el) {
      if (!/Versión/.test(el.textContent)) return;
      var a = el.querySelector('.acuiPieApp'); if (!a) { a = document.createElement('span'); a.className = 'acuiPieApp'; el.appendChild(a); }
      a.innerHTML = (appNueva ? ' · <a href="#" style="color:#f0b400;font-weight:700">Actualizar app a la ' + esc(appNueva.v) + '</a>' : '');
      var l = a.querySelector('a'); if (l) l.onclick = function (e) { e.preventDefault(); appActualizar(true); };
    });
    /* botón naranja fijo abajo (junto a Ayuda) mientras la app esté desactualizada: no depende de abrir la nube */
    var bt = document.getElementById('acuiAppBt');
    if (!appNueva) { if (bt) bt.remove(); return; }
    if (!bt) {
      var st = document.createElement('style');
      st.textContent = '#acuiAppBt{position:fixed;bottom:calc(12px + env(safe-area-inset-bottom));z-index:2147482001;height:44px;border-radius:22px;border:2px solid #fff;background:#f59e0b;color:#fff;display:flex;align-items:center;gap:8px;padding:0 16px 0 12px;font:700 15px Nunito,system-ui,sans-serif;box-shadow:0 4px 16px rgba(0,0,0,.35);cursor:pointer;animation:acuiLat 1.6s ease-in-out infinite;-webkit-tap-highlight-color:transparent}#acuiAppBt svg{width:20px;height:20px}@keyframes acuiLat{0%,100%{box-shadow:0 4px 16px rgba(0,0,0,.35),0 0 0 0 rgba(245,158,11,.6)}50%{box-shadow:0 4px 16px rgba(0,0,0,.35),0 0 0 10px rgba(245,158,11,0)}}@media print{#acuiAppBt{display:none}}' +
        '.acuiPieApp a{display:inline-block;background:#f59e0b;color:#fff!important;border-radius:99px;padding:1px 10px;text-decoration:none}';
      document.head.appendChild(st);
      bt = document.createElement('button'); bt.type = 'button'; bt.id = 'acuiAppBt';
      bt.innerHTML = svg('<path d="M12 3v12M7 10l5 5 5-5"/><path d="M5 21h14"/>') + '<span>Actualizar app</span>';
      bt.onclick = function () { appActualizar(true); };
      pieBar().appendChild(bt);
    }
    var nb = document.getElementById('acuiNube'); if (nb) nb.classList.add('appVieja');
    bt.title = 'Hay una app de Android nueva: ' + appNueva.v + ' (tienes la ' + verApp() + ')';
    var ay = document.getElementById('acuiAyudaBt');
    bt.style.left = ((ay ? ay.getBoundingClientRect().left : 12) + 52) + 'px';
  }
  window.acuiAppActualizar = appActualizar;
  /* revisa si hay app de Android nueva; listo(hayNueva) se llama siempre (máx. 4 s) */
  function revisarApp(listo) {
    var hecho = false, fin = function (x) { if (!hecho) { hecho = true; listo && listo(x); } };
    if (!verApp() || !navigator.onLine) return fin(false);
    setTimeout(function () { fin(false); }, 9000);
    fetch(base + 'descargas/app.json?t=' + Date.now(), { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      if (j && j.v && j.apk) {
        var cod = 0; try { if (window.AcuiApp && typeof AcuiApp.codigo === 'function') cod = +AcuiApp.codigo() || 0; } catch (e) {}
        appNueva = (cod && j.code ? cod < +j.code : menorVer(verApp(), j.v)) ? j : null;
      }
      fin(!!appNueva);
    }).catch(function () { fin(false); });
  }
  function nube() {
    var d = menu('<b class="acuiTit">Sesión y guardado</b>' + quien() + '<p id="acuiEst">Comprobando conexión…</p>' +
      '<p>Lo que haces en esta herramienta se guarda solo en este equipo y sigue funcionando sin internet.</p>' +
      '<p style="font-size:13px">Para trabajar sin conexión, los dos indicadores deben estar <b style="color:#1b7a3a">en verde</b>: <b>Conectado al servidor</b> y <b>Modo sin internet al 100 %</b>.</p><a href="#" id="acuiAyudaLnk">? Cómo trabajar sin internet</a>');
    var est = d.querySelector('#acuiEst');
    d.querySelector('#acuiAyudaLnk').onclick = function (e) { e.preventDefault(); cerrarMenu(); ayuda(); };
    diag(d);
    comprobar(function (r) {
      est.innerHTML = r === 'ok' ? '<span class="ok">✓ Conectado al servidor</span>' : r === 'off' ? '<span class="mal">Sin internet</span>' : r === 'sinses' ? '<span class="mal">Sin sesión</span>' : r === 'ses' ? '<span class="mal">Tu sesión se cerró. Vuelve a entrar.</span>' : '<span class="mal">No se pudo conectar con el servidor</span>';
    });
  }
  function ajustes() {
    releer();
    var panel = u && (u.rol === 'super' || u.rol === 'admin'), nom = u ? (u.nombre || (u.usuario === 'admin' ? 'Administrador' : u.usuario)) : '';
    var op = function (attr, icono, t, s, cls) { return '<a ' + attr + (cls ? ' class="' + cls + '"' : '') + '>' + svg(icono) + '<span>' + t + (s ? '<small>' + s + '</small>' : '') + '</span></a>'; };
    var dA = menu((u ? '<div class="pfC">' + fotoYo(u, nom) + '<div><b>' + esc(nom) + '</b><small>' + esc((ses.cuenta && ses.cuenta.nombre ? ses.cuenta.nombre + ' · ' : '') + nivelDe(u, idCta())) + '</small></div></div>' : '<b class="acuiTit">AcuiSuite</b><p>No has entrado con tu usuario.</p>') +
      (u ? op('href="' + base + '?clave=1"', '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>', 'Mi perfil', 'Foto, nombre, correo y WhatsApp') + op('href="' + base + '?clave=2"', '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', 'Cambiar contraseña') : '') +
      op('href="#" id="acuiManBt"', IC.libro, 'Manual y ayuda', 'Cómo funciona cada botón') +
      (visita ? op('href="#/ajustes" id="acuiVisAj"', IC.ajustes, 'Ajustes de Visita', 'Firma, pie del informe y rangos') : '') + '<hr>' +
      (panel ? op('href="' + base + 'panel/"', '<path d="M3 21h18M5 21V7l7-4 7 4v14"/><path d="M9 10h1M14 10h1M9 14h1M14 14h1"/>', 'Panel de administración', u.dueno ? 'Clientes, equipo y mensajes' : 'Usuarios y mensajes') : '') +
      (u && (u.dueno || (u.rol === 'super' && (+u.cuenta || 1) === 1)) ? op('href="' + base + 'panel/?t=versiones"', '<path d="M12 7v5l3 2"/><path d="M3.5 9a9 9 0 1 1-.3 5"/><path d="M3 4v5h5"/>', 'Actualizaciones' + (actNueva() ? ' <b class="acuiGlobo en">1</b>' : ''), actNueva() ? 'Versión ' + esc(actNueva()) + ' lista para instalar' : 'Qué cambió en cada versión') : '') +
      (esVen(u) ? op('href="' + base + 'panel/?t=prospectos"', '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>', 'Chats de AcuiBoot', 'Atiende a los interesados') : op('href="#" id="acuiCopiaBtn"', '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M5 21h14"/>', 'Copia de seguridad')) +
      (u && !esVen(u) ? op('href="#" id="acuiAutoBtn"', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 'Copias automáticas') : '') + '<hr>' +
      (u ? op('href="' + base + '?salir=1"', '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>', 'Cerrar sesión', '', 'sal') : op('href="' + base + '?entrar=1"', '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>', 'Entrar')) +
      (VER ? '<p class="vr">AcuiSuite · Versión ' + VER + '</p>' : ''), 'perfil');
    var rY = document.getElementById('acuiYo'); if (rY && !enInicio) { dA.style.top = (rY.getBoundingClientRect().bottom + 8) + 'px'; dA.style.maxHeight = 'calc(100vh - ' + (rY.getBoundingClientRect().bottom + 20) + 'px)'; }
    dA.querySelector('#acuiManBt').onclick = function (e) { e.preventDefault(); cerrarMenu(); abrirManual(); };
    var va = dA.querySelector('#acuiVisAj'); if (va) va.onclick = function () { cerrarMenu(); if (window.acuiManualCerrar && document.getElementById('acuiMan')) window.acuiManualCerrar(); };
    if (enInicio) { var mp = dA.querySelector('a[href$="?clave=1"]'), bc = document.getElementById('miClave'); if (mp && bc) mp.onclick = function (e) { e.preventDefault(); cerrarMenu(); bc.click(); }; var mk = dA.querySelector('a[href$="?clave=2"]'); if (mk && window.dlgClave) mk.onclick = function (e) { e.preventDefault(); cerrarMenu(); window.dlgClave(); }; }
    var cb = dA.querySelector('#acuiCopiaBtn');
    if (cb) cb.onclick = function (e) { e.preventDefault(); cerrarMenu(); copia(); };
    var ab = dA.querySelector('#acuiAutoBtn');
    if (ab) ab.onclick = function (e) { e.preventDefault(); cerrarMenu(); copia('auto'); };
  }
  /* copia de seguridad: se carga solo cuando se necesita */
  function copia(que) {
    var ab = function () { var R = window.AcuiRespaldo; if (!R) return; if (que === 'auto' && R.auto) R.auto(VER); else R.abrir(VER); };
    if (window.AcuiRespaldo) { ab(); return; }
    var sc = document.createElement('script'); sc.src = base + 'respaldo.js?v=' + VER;
    sc.onload = ab;
    sc.onerror = function () { aviso('No se pudo abrir la copia de seguridad', 'off'); };
    document.head.appendChild(sc);
  }
  window.acuiCopia = copia;
  /* copia automática diaria de este equipo en la nube: los datos de las herramientas que solo viven aquí (Feed, Monitoreo, Volumen, Fórmula, Proyección…) */
  function copiaEquipo() {
    releer();
    if (!ses || !ses.token || !u || !navigator.onLine) return;
    var hoy = new Date().toISOString().slice(0, 10);
    if (localStorage.getItem('acuisuite:copiaEquipo') === hoy + ':' + u.usuario) return;
    var eq = localStorage.getItem('acuisuite:equipo');
    if (!eq) { eq = Date.now().toString(36) + Math.random().toString(36).slice(2, 6); try { localStorage.setItem('acuisuite:equipo', eq); } catch (e) {} }
    var ls = {};
    for (var i = 0; i < localStorage.length; i++) { var k = localStorage.key(i); if (k && !/^acuisuite:(sesion|copiaEquipo|equipo|guardado|listo)$/.test(k)) ls[k] = localStorage.getItem(k); }
    var nav = navigator.userAgent, nombre = /Android/i.test(nav) ? 'Android' : /iPhone|iPad/i.test(nav) ? 'iPhone/iPad' : /Windows/i.test(nav) ? 'Windows' : /Mac/i.test(nav) ? 'Mac' : 'Equipo';
    var json = JSON.stringify({ usuario: u.usuario, equipo: eq, nombre: nombre, fecha: new Date().toISOString(), version: VER, ls: ls });
    if (json.length > 3500000) return;
    fetch(base + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, credentials: 'same-origin',
      body: JSON.stringify({ action: 'push', token: ses.token, items: [{ id: 'equipo:' + u.usuario + ':' + eq, tipo: 'equipo', upd: Date.now(), json: json }] }) })
      .then(function (r) { return r.json(); }).then(function (j) { if (j.ok) try { localStorage.setItem('acuisuite:copiaEquipo', hoy + ':' + u.usuario); } catch (e) {} }).catch(function () {});
  }
  setTimeout(copiaEquipo, 8000);
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('#acuiApps, #acuiNube, #acuiTema');
    if (!b) return;
    e.stopPropagation();
    if (b.id === 'acuiApps') { if (enInicio) window.scrollTo({ top: 0, behavior: 'smooth' }); else location.href = base; }
    if (b.id === 'acuiNube') nube();
    if (b.id === 'acuiTema') ponerTema(temaActual() === 'dark' ? 'light' : 'dark');
  }, true);

  /* aplica el último modo escogido en cualquier ventana de la suite (AcuiVisita guarda el suyo) */
  var guardado = null;
  try { guardado = localStorage.getItem('acuisuite:tema'); } catch (e) {}
  if (guardado) setTimeout(function () { if (temaActual() !== guardado) ponerTema(guardado); else pintarTema(); }, 60);
  pintarTema();
  if (visita) document.getElementById('goTheme').addEventListener('click', function () { setTimeout(function () { try { localStorage.setItem('acuisuite:tema', temaActual()); } catch (e) {} }, 50); });

  /* ---------- actualizaciones: si en el servidor hay una versión nueva, se avisa y se actualiza con un toque ---------- */
  function mayor(a, b) { a = String(a).split('.').map(Number); b = String(b).split('.').map(Number); for (var i = 0; i < 4; i++) { if ((a[i] || 0) !== (b[i] || 0)) return (a[i] || 0) > (b[i] || 0); } return false; }
  function actualizar() {
    var bt = document.getElementById('acuiActBt'); if (bt) { bt.disabled = true; bt.textContent = 'Actualizando…'; }
    /* pantalla azul con el logo mientras se actualiza, para que no parezca congelada */
    if (!document.getElementById('acuiSplash')) {
      var sp = document.createElement('div'); sp.id = 'acuiSplash';
      sp.innerHTML = '<style>#acuiSplash{position:fixed;inset:0;z-index:2147483646;background:#0b3d9c;color:#fff;display:grid;place-items:center;font-family:Nunito,system-ui,sans-serif}#acuiSplash .in{display:flex;flex-direction:column;align-items:center;gap:2vmin}#acuiSplash img{width:min(32vmin,250px);height:auto}#acuiSplash .spNm{position:relative;font-style:italic;font-weight:700;font-size:min(9vmin,72px);letter-spacing:-.02em;line-height:1;padding-bottom:.22em}#acuiSplash .spNm span{color:#22c6f4}#acuiSplash .spNm svg{position:absolute;left:2%;bottom:0;width:96%;height:.3em}#acuiSplash .spTx{font-weight:700;font-size:16px;opacity:.9;margin-top:2vmin}#acuiSplash .spBar{width:min(22vmin,160px);height:4px;border-radius:4px;background:rgba(255,255,255,.22);overflow:hidden;margin-top:1vmin}#acuiSplash .spBar i{display:block;width:40%;height:100%;background:#fff;border-radius:4px;animation:acuiSpC 1.2s ease-in-out infinite}@keyframes acuiSpC{0%{transform:translateX(-100%)}100%{transform:translateX(250%)}}</style>' +
        '<div class="in"><img src="' + base + 'iconos/acuisuite4-512.png?v=4" alt=""><div class="spNm">Acui<span>Suite</span><svg viewBox="0 0 340 22" aria-hidden="true"><path d="M2 16 C 90 2 220 2 336 12" stroke="#2bc9f6" stroke-width="5" fill="none" stroke-linecap="round"/></svg></div><div class="spTx">Actualizando… tus datos no se borran</div><div class="spBar"><i></i></div></div>';
      document.body.appendChild(sp);
    }
    var ido = false, fin = function () { if (ido) return; ido = true; location.replace(location.pathname + '?act=' + Date.now() + location.hash); };
    /* como Ctrl+F5: se quita el service worker y la copia sin internet (se vuelven a guardar solos al abrir), y en la app de Android también la memoria del navegador.
       Los datos (presupuestos, visitas, fotos, sesión) NO se tocan: están en localStorage e IndexedDB. */
    try { if (window.AcuiApp && typeof AcuiApp.limpiarCache === 'function') AcuiApp.limpiarCache(); } catch (e) {}
    var p1 = ('serviceWorker' in navigator) ? navigator.serviceWorker.getRegistrations().then(function (rs) { return Promise.all(rs.map(function (r) { return r.unregister().catch(function () {}); })); }) : Promise.resolve();
    var p2 = window.caches ? caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return /^acuisuite-\d/.test(k); }).map(function (k) { return caches.delete(k); })); }) : Promise.resolve();
    try { localStorage.removeItem('acuisuite:guardado'); } catch (e) {}
    Promise.all([p1, p2]).then(fin, fin); setTimeout(fin, 6000);
  }

  /* ---------- barra de pie de página (baja, 40 px): Refrescar, Sugerencias, Ayuda, Actualizar app y aviso de demo.
     Antes eran botones sueltos que en Android se montaban sobre los botones de las herramientas. ---------- */
  function pieBar() {
    var b = document.getElementById('acuiPieBar');
    if (b) return b;
    var st = document.createElement('style');
    st.textContent = '#acuiPieBar{position:fixed;left:0;right:0;bottom:0;z-index:2147482000;height:calc(40px + env(safe-area-inset-bottom));padding:0 10px env(safe-area-inset-bottom);box-sizing:border-box;display:flex;align-items:center;gap:8px;background:rgba(7,30,68,.95);border-top:1px solid rgba(255,255,255,.14);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);font-family:Nunito,system-ui,sans-serif}' +
      '#acuiPieBar>#acuiRefrescar,#acuiPieBar>#acuiSugBt,#acuiPieBar>#acuiAyudaBt{position:static!important;left:auto!important;bottom:auto!important;width:30px!important;height:30px!important;box-shadow:none!important;border-width:1px!important;flex:none}' +
      '#acuiPieBar>#acuiRefrescar svg,#acuiPieBar>#acuiSugBt svg{width:17px!important;height:17px!important}#acuiPieBar>#acuiAyudaBt{font-size:16px!important}' +
      '#acuiPieBar>#acuiAppBt{position:static!important;left:auto!important;bottom:auto!important;height:30px!important;border-width:1.5px!important;font-size:13.5px!important;padding:0 12px 0 9px!important;flex:none}#acuiPieBar>#acuiAppBt svg{width:16px!important;height:16px!important}' +
      '#acuiPieBar>#acuiDemo{position:static!important;transform:none!important;left:auto!important;bottom:auto!important;margin-left:auto;box-shadow:none!important;padding:3px 10px!important;font-size:12px!important;overflow:hidden;text-overflow:ellipsis;min-width:0}' +
      '#acuiRefrescar{order:1}#acuiSugBt{order:2}#acuiAyudaBt{order:3}#acuiAppBt{order:4}#acuiDemo{order:9}' +
      'html.acuiConPie body{padding-bottom:calc(44px + env(safe-area-inset-bottom))!important}html.acuiConPie .fab{bottom:calc(54px + env(safe-area-inset-bottom))!important}' +
      '@media(max-width:520px){#acuiPieBar>#acuiAppBt span{display:none}#acuiPieBar>#acuiAppBt{padding:0 8px!important}}@media print{#acuiPieBar{display:none!important}html.acuiConPie body{padding-bottom:0!important}}';
    // Visita tiene su propia barra de botones abajo: queda justo encima de esta
    if (visita) st.textContent += 'html.acuiConPie .bar{bottom:calc(40px + env(safe-area-inset-bottom))!important;padding-bottom:6px!important}';
    document.head.appendChild(st);
    b = document.createElement('div'); b.id = 'acuiPieBar';
    document.body.appendChild(b);
    document.documentElement.classList.add('acuiConPie');
    return b;
  }
  /* botón de refrescar forzado (como Ctrl+F5) en tablets y celulares, abajo a la izquierda. No borra datos. */
  (function () {
    var tactil = (window.matchMedia && matchMedia('(pointer: coarse)').matches) || /AcuiSuiteApp/.test(navigator.userAgent);
    if (document.getElementById('acuiRefrescar')) return;
    var st = document.createElement('style');
    st.textContent = '#acuiRefrescar{position:fixed;left:12px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:2147482000;width:44px;height:44px;border-radius:50%;border:1.5px solid rgba(255,255,255,.7);background:rgba(10,42,94,.82);color:#fff;display:grid;place-items:center;box-shadow:0 4px 14px rgba(0,0,0,.3);cursor:pointer;padding:0;-webkit-tap-highlight-color:transparent}' +
      '#acuiRefrescar svg{width:22px;height:22px}#acuiRefrescar.gira svg{animation:acuiGira 1s linear infinite}@keyframes acuiGira{to{transform:rotate(360deg)}}@media print{#acuiRefrescar{display:none}}';
    document.head.appendChild(st);
    var b = document.createElement('button');
    b.type = 'button'; b.id = 'acuiRefrescar'; b.title = 'Refrescar (traer la versión más nueva)'; b.setAttribute('aria-label', 'Refrescar');
    b.innerHTML = svg('<path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/>');
    b.onclick = function () {
      if (!navigator.onLine) { aviso('Necesitas internet para refrescar', 'off'); return; }
      b.classList.add('gira'); var rt = document.getElementById('acuiRefTop'); if (rt) rt.classList.add('gira'); aviso('Refrescando…', 'ok'); actualizar();
    };
    window.acuiRefrescar = b.onclick;
  })();
  /* botón de ayuda (manual corto): para qué sirve la nube y cómo trabajar sin internet. Abajo a la izquierda, al lado de Refrescar y Sugerencias */
  function ayuda() {
    if (document.getElementById('acuiAyuda')) return;
    var w = document.createElement('div'); w.id = 'acuiAyuda';
    var c = function (col, t) { return '<span class="pt" style="background:' + col + '"></span>' + t; };
    w.innerHTML = '<div class="cj" role="dialog" aria-modal="true"><h2>Cómo trabajar sin internet</h2>' +
      '<p>AcuiSuite funciona sin conexión, pero <b>primero</b> hay que sincronizarla con internet. Esto se controla desde la <b>nube</b> (arriba a la derecha).</p>' +
      '<ol><li>Abre AcuiSuite <b>con internet</b> e inicia sesión con tu usuario.</li>' +
      '<li>Toca la <b>nube</b> ' + svg(IC.nube || '<path d="M7 18h10a4 4 0 0 0 .6-7.96A6 6 0 0 0 6.1 9.2 4.5 4.5 0 0 0 7 18z"/>') + ' y verifica que los <b>dos indicadores</b> estén en verde:<br>' +
      '<span class="ok">✓ Conectado al servidor</span><br>' + anillo(100, 34) + ' <span class="ok">Modo sin internet al 100 %</span> (inicio y 6 herramientas guardadas en el equipo).</li>' +
      '<li>Si el indicador está por debajo de 100 % y dice <span class="mal">Falta guardar</span>, toca <b>Guardar ahora</b> y espera unos segundos hasta que llegue a 100 %.</li>' +
      '<li>Con los dos indicadores en verde ya puedes trabajar sin conexión. Los registros se guardan en el equipo y se sincronizan con la nube automáticamente cuando vuelve el internet.</li></ol>' +
      '<p class="ley"><b>Color de la nube:</b><br>' + c('#22c55e', 'Verde: conectado, todo se guarda en la nube.') + '<br>' + c('#9aa5b1', 'Gris: sin internet. Sigues trabajando y se guarda en el equipo.') + '<br>' + c('#ef4444', 'Roja: no hay conexión con el servidor o tu sesión se cerró. Vuelve a entrar con internet.') + '</p>' +
      '<p class="ley">En la app de Android, si al abrir sin internet tarda un momento, espera: se abre sola con lo guardado en el equipo. Tus datos no se pierden.</p>' +
      '<div class="bt"><button type="button" class="pri">Entendido</button></div></div>';
    document.body.appendChild(w);
    var cerrar = function () { w.remove(); };
    w.querySelector('button.pri').onclick = cerrar;
    w.addEventListener('click', function (e) { if (e.target === w) cerrar(); });
  }
  window.acuiAyuda = ayuda;
  /* botones Refrescar y Sugerencias del encabezado */
  function enlazarMas() {
    var x = document.getElementById('acuiSugTop'); if (x) x.onclick = function () { if (window.acuiSugerir) window.acuiSugerir(); };
    x = document.getElementById('acuiRefTop'); if (x) x.onclick = function () { if (window.acuiRefrescar) window.acuiRefrescar(); };
  }
  function abrirManual(art) {
    if (window.acuiManualAbrir) { window.acuiManualAbrir(art); return; }
    var s2 = document.createElement('script'); s2.src = base + 'comun/manual.js?v=' + (VER || '1');
    s2.onload = function () { if (window.acuiManualAbrir) window.acuiManualAbrir(art); };
    s2.onerror = function () { aviso('No se pudo abrir el manual. Revisa la conexión.', 'off'); };
    document.head.appendChild(s2);
  }
  window.acuiManual = abrirManual;
  /* listas de sugerencias (<input list>): el navegador las pinta oscuras con el equipo en modo oscuro; aquí se muestran claras, iguales a las demás listas */
  (function () {
    var inp = null, L = null;
    function cerrarL() { if (L) L.remove(); L = null; inp = null; }
    function abrir(i, todas) {
      var dl = document.getElementById(i.dataset.lista); if (!dl) return;
      var q = i.value.trim().toLowerCase(), O = [].map.call(dl.querySelectorAll('option'), function (o) { return o.value || o.textContent; }).filter(Boolean);
      var V = todas ? O : O.filter(function (o) { return o.toLowerCase().indexOf(q) >= 0; });
      cerrarL(); if (!V.length) return; inp = i;
      L = document.createElement('div'); L.id = 'acuiLista'; L.setAttribute('role', 'listbox');
      V.forEach(function (o) { var d = document.createElement('div'); d.setAttribute('role', 'option'); d.textContent = o; if (o.toLowerCase() === q) d.className = 'on'; L.appendChild(d); });
      document.body.appendChild(L);
      var r = i.getBoundingClientRect(), al = Math.min(280, L.scrollHeight + 12), ab = window.innerHeight - r.bottom - 8;
      L.style.width = Math.max(180, r.width) + 'px'; L.style.left = Math.max(8, Math.min(r.left, window.innerWidth - Math.max(180, r.width) - 8)) + 'px';
      if (ab < Math.min(al, 160) && r.top > ab) { L.style.bottom = (window.innerHeight - r.top + 4) + 'px'; L.style.maxHeight = Math.min(280, r.top - 12) + 'px'; }
      else { L.style.top = (r.bottom + 4) + 'px'; L.style.maxHeight = Math.max(120, Math.min(280, ab)) + 'px'; }
      L.addEventListener('mousedown', function (e) { e.preventDefault(); });
      L.addEventListener('click', function (e) { var d = e.target.closest('[role=option]'); if (d) poner(d.textContent); });
      var on = L.querySelector('.on'); if (on) on.scrollIntoView({ block: 'nearest' });
    }
    function poner(v) { var i = inp; cerrarL(); if (!i) return; i.value = v; i.dispatchEvent(new Event('input', { bubbles: true })); cerrarL(); i.dispatchEvent(new Event('change', { bubbles: true })); }
    function es(t) { if (!t || t.tagName !== 'INPUT') return false; if (t.getAttribute('list')) { t.dataset.lista = t.getAttribute('list'); t.removeAttribute('list'); t.setAttribute('autocomplete', 'off'); } return !!t.dataset.lista; }
    document.addEventListener('focusin', function (e) { if (es(e.target)) abrir(e.target, true); else if (L) cerrarL(); });
    document.addEventListener('click', function (e) { if (es(e.target)) { if (!L || inp !== e.target) abrir(e.target, true); } else if (L && !L.contains(e.target)) { if (!(inp && inp.closest('label') && inp.closest('label').contains(e.target))) cerrarL(); } });
    document.addEventListener('input', function (e) { if (es(e.target) && e.isTrusted) abrir(e.target, false); });
    document.addEventListener('focusout', function () { setTimeout(function () { if (L && document.activeElement !== inp) cerrarL(); }, 120); });
    document.addEventListener('keydown', function (e) {
      if (!L) return;
      var D = [].slice.call(L.children), k = D.findIndex(function (d) { return d.classList.contains('on'); });
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); D.forEach(function (d) { d.classList.remove('on'); }); k = e.key === 'ArrowDown' ? (k + 1) % D.length : (k <= 0 ? D.length : k) - 1; D[k].classList.add('on'); D[k].scrollIntoView({ block: 'nearest' }); }
      else if (e.key === 'Enter' && k >= 0) { e.preventDefault(); poner(D[k].textContent); }
      else if (e.key === 'Escape') { e.stopPropagation(); cerrarL(); }
    }, true);
    window.addEventListener('scroll', function (e) { if (L && !L.contains(e.target)) cerrarL(); }, true);
    window.addEventListener('resize', cerrarL);
  })();
  /* con el manual abierto, las pestañas de la herramienta quedan a la vista: al tocar una se cierra el manual y se abre esa */
  function tabsManual() {
    var nav = document.querySelector('nav.tabs.acuiManQueda'); if (!nav || nav.dataset.man) return; nav.dataset.man = '1';
    var previa = null;
    nav.addEventListener('click', function (e) { if (e.target.closest('button') && document.getElementById('acuiMan') && window.acuiManualCerrar) { previa = null; window.acuiManualCerrar(); } }, true);
    window.addEventListener('acuiManual', function (e) {
      if (e.detail.abierto) { previa = nav.querySelector('button[aria-selected="true"]') || previa; nav.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-selected', 'false'); }); }
      else if (previa) { previa.setAttribute('aria-selected', 'true'); previa = null; }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tabsManual); else tabsManual();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enlazarMas); else enlazarMas();
  setTimeout(enlazarMas, 800);
  if (/^#manual/.test(location.hash)) setTimeout(function () { abrirManual(decodeURIComponent(location.hash.slice(8))); }, 300);
  /* ---------- advertencia antes de borrar (para toda la suite) ----------
     acuiConfirmar({titulo, texto, que, boton, escribir}) → Promise<true|false>
     "escribir": para borrados grandes hay que escribir BORRAR. Cancelar queda enfocado (Enter no borra por error). */
  window.acuiConfirmar = function (o) {
    o = o || {};
    if (soloCrea() && /^\s*(borrar (todos|presupuesto)|eliminar (muestreo|informe|cliente|granja|visita)|quitar granja)/i.test(String(o.titulo || ''))) {
      var a0 = document.createElement('div'); a0.setAttribute('role', 'alert'); a0.textContent = 'Solo el administrador de tu cuenta puede borrar. Pídele que lo haga.';
      a0.style.cssText = 'position:fixed;left:50%;bottom:26px;transform:translateX(-50%);z-index:2147483640;background:#0b2a5e;color:#fff;font:700 15px Nunito,system-ui,sans-serif;padding:13px 18px;border-radius:13px;box-shadow:0 12px 34px rgba(0,0,0,.4);max-width:calc(100vw - 24px);width:max-content';
      document.body.appendChild(a0); setTimeout(function () { a0.remove(); }, 4500); return Promise.resolve(false); }
    return new Promise(function (ok) {
      if (!document.getElementById('acuiConfCss')) {
        var st = document.createElement('style'); st.id = 'acuiConfCss';
        st.textContent = '#acuiConf{position:fixed;inset:0;z-index:2147483640;background:rgba(5,15,35,.62);display:grid;place-items:center;padding:16px;font-family:Nunito,system-ui,sans-serif}' +
          '#acuiConf .cj{background:#fff;color:#14233a;border-radius:18px;max-width:430px;width:100%;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.45);animation:acuiConfIn .18s ease-out}' +
          '@keyframes acuiConfIn{from{transform:scale(.94);opacity:0}to{transform:none;opacity:1}}' +
          '#acuiConf .cb{background:#c62828;color:#fff;padding:16px 18px;display:flex;gap:12px;align-items:center}#acuiConf .cb svg{width:30px;height:30px;flex:none}#acuiConf .cb h2{font-size:18px;margin:0;line-height:1.25}' +
          '#acuiConf .cc{padding:16px 18px 6px;font-size:14.5px;line-height:1.5}#acuiConf .cc p{margin:0 0 10px}' +
          '#acuiConf .que{background:#fdecea;border:1.5px solid #f3b4ae;border-radius:12px;padding:10px 12px;font-weight:700;color:#8e1c14;margin-bottom:10px}' +
          '#acuiConf .nd{display:flex;gap:8px;align-items:flex-start;background:#fff6dc;border-radius:10px;padding:8px 10px;font-weight:700;color:#7a5200;font-size:13.5px}' +
          '#acuiConf label{display:block;font-weight:700;font-size:13px;margin:10px 0 4px}#acuiConf input{width:100%;border:2px solid #c9d3e0;border-radius:10px;padding:10px;font:700 16px Nunito,system-ui,sans-serif;letter-spacing:.08em;text-transform:uppercase}' +
          '#acuiConf .bt{display:flex;gap:8px;justify-content:flex-end;padding:12px 18px 16px;flex-wrap:wrap}#acuiConf .bt button{border:1.5px solid #c9d3e0;background:#fff;color:#14233a;border-radius:11px;padding:11px 16px;font:700 15px Nunito,system-ui,sans-serif;cursor:pointer}' +
          '#acuiConf .bt .si{background:#c62828;border-color:#c62828;color:#fff}#acuiConf .bt .si:disabled{opacity:.4;cursor:not-allowed}' +
          'html.acuiOscuro #acuiConf .cj{background:#14202f;color:#eef3f9}html.acuiOscuro #acuiConf .que{background:#3d1a18;border-color:#7a2a22;color:#ffb3ab}html.acuiOscuro #acuiConf .nd{background:#3a2f10;color:#f2c14b}html.acuiOscuro #acuiConf .bt button:not(.si){background:#1c2b3d;color:#eef3f9;border-color:#2f4157}html.acuiOscuro #acuiConf input{background:#0f1925;color:#fff;border-color:#2f4157}';
        document.head.appendChild(st);
      }
      var w = document.createElement('div'); w.id = 'acuiConf';
      w.innerHTML = '<div class="cj" role="alertdialog" aria-modal="true"><div class="cb">' + svg('<path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17v.01"/>') + '<h2>' + esc(o.titulo || '¿Eliminar?') + '</h2></div>' +
        '<div class="cc">' + (o.que ? '<div class="que">' + o.que + '</div>' : '') + (o.texto ? '<p>' + o.texto + '</p>' : '') +
        '<div class="nd">' + svg('<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16v.01"/>').replace('width="22" height="22"', 'width="18" height="18"') + '<span>' + esc(o.aviso || 'Esta acción no se puede deshacer.') + '</span></div>' +
        (o.escribir ? '<label>Para confirmar, escriba BORRAR</label><input autocomplete="off" autocapitalize="characters" spellcheck="false">' : '') + '</div>' +
        '<div class="bt"><button type="button" class="no">' + esc(o.no || 'Cancelar') + '</button><button type="button" class="si"' + (o.escribir ? ' disabled' : '') + '>' + esc(o.boton || 'Eliminar') + '</button></div></div>';
      document.body.appendChild(w);
      var si = w.querySelector('.si'), no = w.querySelector('.no'), inp = w.querySelector('input');
      var fin = function (v) { document.removeEventListener('keydown', tecla, true); w.remove(); ok(v); };
      var tecla = function (e) { if (e.key === 'Escape') { e.preventDefault(); fin(false); } };
      document.addEventListener('keydown', tecla, true);
      if (inp) inp.addEventListener('input', function () { si.disabled = inp.value.trim().toUpperCase() !== 'BORRAR'; });
      si.onclick = function () { if (!si.disabled) fin(true); }; no.onclick = function () { fin(false); };
      w.addEventListener('click', function (e) { if (e.target === w) fin(false); });
      setTimeout(function () { (inp || no).focus(); }, 30);
    });
  };
  (function () {
    if (document.getElementById('acuiAyudaBt')) return;
    releer();
    var tactil = (window.matchMedia && matchMedia('(pointer: coarse)').matches) || /AcuiSuiteApp/.test(navigator.userAgent);
    var izq = 12 + 52 * ((tactil ? 1 : 0) + (ses && ses.token ? 1 : 0));
    var st = document.createElement('style');
    st.textContent = '#acuiAyudaBt{position:fixed;left:' + izq + 'px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:2147482000;width:44px;height:44px;border-radius:50%;border:1.5px solid rgba(255,255,255,.7);background:rgba(10,42,94,.82);color:#fff;display:grid;place-items:center;box-shadow:0 4px 14px rgba(0,0,0,.3);cursor:pointer;padding:0;font:700 22px/1 Nunito,system-ui,sans-serif;-webkit-tap-highlight-color:transparent}@media print{#acuiAyudaBt{display:none}}' +
      '#acuiAyuda{position:fixed;inset:0;z-index:2147483050;background:rgba(5,20,45,.6);display:grid;place-items:center;padding:16px;font-family:Nunito,system-ui,sans-serif}' +
      '#acuiAyuda .cj{background:#fff;color:#14304f;border-radius:18px;max-width:560px;width:100%;max-height:92vh;overflow:auto;padding:20px 22px;box-shadow:0 20px 60px rgba(0,0,0,.35);font-size:15px;line-height:1.5}' +
      '#acuiAyuda h2{margin:0 0 6px;font-size:20px;color:#0a2a5e;font-weight:700}#acuiAyuda ol{padding-left:20px;margin:8px 0}#acuiAyuda li{margin:6px 0}#acuiAyuda svg{width:18px;height:18px;vertical-align:-3px;stroke:#0a2a5e}' +
      '.acuiAnillo{position:relative;display:inline-grid;place-items:center;flex:none;vertical-align:middle}.acuiAnillo svg{position:absolute;inset:0;width:100%!important;height:100%!important;stroke:none!important;vertical-align:0!important}.acuiAnillo b{position:relative;font-weight:700;font-family:Nunito,system-ui,sans-serif}.acuiAnillo i{position:absolute;right:-3px;bottom:-3px;width:22px;height:22px;border-radius:50%;background:#16a34a;color:#fff;display:grid;place-items:center;font:700 14px/1 system-ui,sans-serif;border:2px solid #fff}#acuiAyuda .ok{color:#1b7a3a;font-weight:700}#acuiAyuda .mal{color:#c62828;font-weight:700}#acuiAyuda .ley{background:#f3f6fa;border-radius:12px;padding:10px 12px;font-size:14px;margin:10px 0}#acuiAyuda .pt{display:inline-block;width:11px;height:11px;border-radius:50%;margin-right:6px;vertical-align:0}' +
      '#acuiAyuda .bt{display:flex;justify-content:flex-end;margin-top:10px}#acuiAyuda button{font:inherit;font-weight:700;font-size:15px;border-radius:11px;padding:10px 18px;cursor:pointer;border:0;background:linear-gradient(180deg,#25c3ff,#079ee6);color:#fff}';
    document.head.appendChild(st);
    var b = document.createElement('button');
    b.type = 'button'; b.id = 'acuiAyudaBt'; b.title = 'Ayuda: cómo trabajar sin internet'; b.setAttribute('aria-label', 'Ayuda'); b.textContent = '?';
    b.onclick = ayuda;
  })();
  /* botón de sugerencias (mejoras o errores), abajo a la izquierda junto a Refrescar; llegan al buzón del Panel */
  (function () {
    releer();
    if (document.getElementById('acuiSugBt')) return;
    var tactil = (window.matchMedia && matchMedia('(pointer: coarse)').matches) || /AcuiSuiteApp/.test(navigator.userAgent);
    var st = document.createElement('style');
    st.textContent = '#acuiSugBt{position:fixed;left:' + (tactil ? 64 : 12) + 'px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:2147482000;width:44px;height:44px;border-radius:50%;border:1.5px solid rgba(255,255,255,.7);background:rgba(10,42,94,.82);color:#fff;display:grid;place-items:center;box-shadow:0 4px 14px rgba(0,0,0,.3);cursor:pointer;padding:0;-webkit-tap-highlight-color:transparent}#acuiSugBt svg{width:22px;height:22px}@media print{#acuiSugBt{display:none}}' +
      '#acuiSug{position:fixed;inset:0;z-index:2147483050;background:rgba(5,20,45,.6);display:grid;place-items:center;padding:16px;font-family:Nunito,system-ui,sans-serif}' +
      '#acuiSug .cj{background:#fff;color:#14304f;border-radius:18px;max-width:500px;width:100%;max-height:92vh;overflow:auto;padding:0;box-shadow:0 20px 60px rgba(0,0,0,.35)}#acuiSug .sgCuerpo{padding:14px 18px 16px}' +
      '#acuiSug h2{display:flex;align-items:center;gap:10px;margin:0;padding:13px 18px;font-size:18px;line-height:1.2;color:#fff;font-weight:700;background:linear-gradient(135deg,#0d58b0,#0b3d9c)}#acuiSug h2 svg{width:24px;height:24px;flex:none}#acuiSug .sgAv{background:#eef6ff;border:1px solid #cfe2f7;border-radius:12px;padding:10px 12px;font-size:13.5px;line-height:1.5;color:#29435f;margin:0 0 12px}html.acuiOscuro #acuiSug .cj{background:#14202f;color:#eef3f9}html.acuiOscuro #acuiSug .sgAv{background:#14304a;border-color:#2f4f70;color:#dbe8f5}html.acuiOscuro #acuiSug textarea,html.acuiOscuro #acuiSug .sgTp label,html.acuiOscuro #acuiSug button:not(.pri){background:#1c2b3d;border-color:#34485f;color:#eef3f9}html.acuiOscuro #acuiSug .sgTp label:has(input:checked){background:#0d3c63;border-color:#22a6ee;color:#fff}' +
      '#acuiSug .sgTp{display:flex;gap:8px;margin-bottom:10px}#acuiSug .sgTp label{flex:1;border:1.5px solid #cdd9e6;border-radius:12px;padding:9px;text-align:center;font-weight:700;cursor:pointer;font-size:14.5px}#acuiSug .sgTp input{display:none}#acuiSug .sgTp label:has(input:checked){border-color:#079ee6;background:#e6f6ff;color:#06598a}' +
      '#acuiSug textarea{width:100%;box-sizing:border-box;min-height:120px;border:1.5px solid #cdd9e6;border-radius:12px;padding:10px;font:inherit;font-size:15px;resize:vertical}' +
      '#acuiSug .bt{display:flex;gap:10px;justify-content:flex-end;margin-top:12px}#acuiSug button{font:inherit;font-weight:700;font-size:15px;border-radius:11px;padding:10px 16px;cursor:pointer;border:1.5px solid #cdd9e6;background:#fff;color:#14304f}#acuiSug button.pri{background:linear-gradient(180deg,#25c3ff,#079ee6);border-color:transparent;color:#fff}#acuiSug button:disabled{opacity:.55}' +
      '#acuiSug .ms{margin-top:8px;font-weight:700;font-size:14px}#acuiSug .ok{color:#1b7a3a}#acuiSug .mal{color:#c62828}';
    document.head.appendChild(st);
    var b = document.createElement('button');
    b.type = 'button'; b.id = 'acuiSugBt'; b.title = 'Enviar una sugerencia o reportar un error'; b.setAttribute('aria-label', 'Sugerencias');
    b.innerHTML = svg('<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.6 10.8c.6.5 1 1.2 1 2V16h5.2v-.2c0-.8.4-1.5 1-2A6 6 0 0 0 12 3z"/>');
    b.onclick = function () {
      releer();
      var herr = (NOMBRES[(location.pathname.match(/(acui[a-z]+\/|panel\/)$/) || location.pathname.match(/(acui[a-z]+\/)/) || [])[1]] || (enInicio ? 'Inicio' : ''));
      var d = document.createElement('div'); d.id = 'acuiSug';
      d.innerHTML = '<div class="cj" role="dialog" aria-modal="true" aria-label="Sugerencias y reportes"><h2>' + svg(IC.bombillo || '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.6 10.8c.6.5 1 1.2 1 2V16h5.2v-.2c0-.8.4-1.5 1-2A6 6 0 0 0 12 3z"/>') + 'Sugerencias y reportes</h2><div class="sgCuerpo">' +
        '<div class="sgAv">Gracias por ayudarnos a mejorar AcuiSuite. Revisamos cada sugerencia, y las aprobadas salen en una próxima actualización.</div>' +
        '<div class="sgTp"><label><input type="radio" name="sgT" value="mejora" checked>Sugerir una mejora</label><label><input type="radio" name="sgT" value="error">Reportar un error</label></div>' +
        '<textarea id="sgTx" maxlength="4000" placeholder="Cuéntanos qué te gustaría mejorar o qué pasó' + (herr ? ' en ' + esc(herr) : '') + '…"></textarea>' +
        '<div class="ms"></div><div class="bt"><button type="button" id="sgNo">Cancelar</button><button type="button" class="pri" id="sgSi">Enviar</button></div></div></div>';
      document.body.appendChild(d);
      var cerrar = function () { d.remove(); };
      d.addEventListener('click', function (e) { if (e.target === d) cerrar(); });
      d.querySelector('#sgNo').onclick = cerrar;
      setTimeout(function () { d.querySelector('#sgTx').focus(); }, 50);
      d.querySelector('#sgSi').onclick = function () {
        var t = d.querySelector('#sgTx').value.trim(), ms = d.querySelector('.ms'), bt = this;
        if (t.length < 5) { ms.innerHTML = '<span class="mal">Escribe tu sugerencia.</span>'; return; }
        if (!navigator.onLine) { ms.innerHTML = '<span class="mal">Necesitas internet para enviarla.</span>'; return; }
        bt.disabled = true; ms.textContent = 'Enviando…';
        fetch(base + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, credentials: 'same-origin',
          body: JSON.stringify({ action: 'sugerir', token: ses && ses.token, tipo: d.querySelector('input[name=sgT]:checked').value, texto: t, herramienta: herr, version: VER }) })
          .then(function (r) { return r.json(); }).then(function (j) {
            if (!j.ok) throw new Error(j.error === 'SESION' ? 'Tu sesión se cerró. Vuelve a entrar.' : (j.error || 'No se pudo enviar'));
            d.querySelector('.cj').innerHTML = '<h2>✓ ¡Gracias!</h2><div class="sgCuerpo"><div class="sgAv">Recibimos tu mensaje. Te avisamos aquí cuando lo revisemos.</div><div class="bt"><button type="button" class="pri" id="sgOk">Entendido</button></div></div>';
            d.querySelector('#sgOk').onclick = cerrar;
          }).catch(function (e) { bt.disabled = false; ms.innerHTML = '<span class="mal">' + esc(e.message || e) + '</span>'; });
      };
    };
    window.acuiSugerir = function () { b.onclick(); };
  })();
  /* respuesta a mis sugerencias: cuando el administrador cambia el estado, se avisa al entrar */
  function avisosSugerencias() {
    releer();
    if (!ses || !ses.token || !navigator.onLine || document.getElementById('acuiNov') || document.getElementById('acuiSug')) return;
    var post = function (o) { return fetch(base + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, credentials: 'same-origin', body: JSON.stringify(Object.assign({ token: ses.token }, o)) }).then(function (r) { return r.json(); }); };
    post({ action: 'misAvisos' }).then(function (j) {
      var L = (j && j.avisos) || []; if (!L.length) return;
      var T = { evaluacion: ['🔎', 'está en evaluación'], aprobada: ['✅', 'fue aprobada'], hecha: ['🎉', 'ya está incluida en AcuiSuite'], descartada: ['📝', 'fue revisada y por ahora no se incluirá'] };
      var d = document.createElement('div'); d.id = 'acuiSug';
      d.innerHTML = '<div class="cj"><h2>Respuesta a ' + (L.length > 1 ? 'tus sugerencias' : 'tu sugerencia') + '</h2><div class="sgCuerpo">' + L.map(function (x) {
        var t = T[x.estado] || ['💡', 'cambió de estado'];
        return '<div class="sgAv"><b>' + t[0] + ' ' + (x.tipo === 'error' ? 'Tu reporte' : 'Tu sugerencia') + ' ' + t[1] + '.</b><br><span style="color:#5a6f86">"' + esc(String(x.texto || '').slice(0, 220)) + (String(x.texto || '').length > 220 ? '…' : '') + '"</span>' + (x.nota ? '<br><b>Respuesta:</b> ' + esc(x.nota) : '') + '</div>';
      }).join('') + '<p style="font-size:13.5px;opacity:.8;margin:0">Gracias por ayudarnos a mejorar AcuiSuite.</p><div class="bt"><button type="button" class="pri" id="sgOk">Entendido</button></div></div></div>';
      document.body.appendChild(d);
      d.querySelector('#sgOk').onclick = function () { d.remove(); post({ action: 'avisosVistos', ids: L.map(function (x) { return x.id; }) }).catch(function () {}); };
    }).catch(function () {});
  }
  setTimeout(avisosSugerencias, 4000);

  /* ---------- mensajes dentro de la aplicación: botón de la campana con el número de mensajes sin leer.
     Al entrar con mensajes nuevos se abren solos una vez; si llegan mientras se trabaja, solo sale el número y un aviso corto. ---------- */
  var msjN = -1;
  function postMsj(o) {
    releer();
    return fetch(base + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, credentials: 'same-origin', body: JSON.stringify(Object.assign({ token: ses && ses.token }, o)) })
      .then(function (r) { return r.json(); }).then(function (j) { if (!j.ok) throw new Error(j.error === 'SESION' ? 'Tu sesión se cerró. Vuelve a entrar.' : (j.error || 'No se pudo conectar')); return j; });
  }
  function botonMensajes() {
    var b = document.getElementById('acuiMsjBt');
    releer(); if (!b) return null;
    if (!ses || !ses.token) { b.removeAttribute('data-n'); cerrarMensajes(); msjN = -1; return null; }
    if (!b.onclick) b.onclick = function (e) { e.stopPropagation(); cerrarMenu(); abrirMensajes(); };
    return b;
  }
  function hayMensajes(n) {
    var b = botonMensajes(); if (!b) return; appAvisos();
    if (n > 0) b.setAttribute('data-n', n > 99 ? '99+' : n); else b.removeAttribute('data-n');
    b.title = n > 0 ? 'Mensajes (' + n + ' sin leer)' : 'Mensajes'; b.setAttribute('aria-label', b.title);
    var antes = msjN; msjN = n;
    if (!(n > 0) || n <= antes) return;
    var k = 'acuisuite:msjVisto:' + (u ? u.usuario : ''), visto = false;
    try { visto = !!sessionStorage.getItem(k); sessionStorage.setItem(k, '1'); } catch (e) { visto = true; }
    if (antes < 0 && !visto) entradaMensajes(0);
    if (antes >= 0 && /AcuiSuitePC/.test(navigator.userAgent) && !document.hasFocus()) try { var nt = new Notification('AcuiSuite', { body: n - antes > 1 ? 'Tienes mensajes nuevos.' : 'Tienes un mensaje nuevo.', icon: base + 'iconos/acuisuite4-192.png' }); nt.onclick = function () { window.focus(); abrirMensajes(); }; } catch (e) {}
    if (antes < 0) return;
    aviso(n - antes > 1 ? 'Tienes mensajes nuevos: toca la campana' : 'Tienes un mensaje nuevo: toca la campana', 'ok');
  }
  /* espera a que se cierren los demás cuadros (novedades, app nueva, respuesta a sugerencias, perfil) para no montarse encima */
  function entradaMensajes(i) {
    if (!(msjN > 0) || document.getElementById('acuiMsj')) return;
    if (document.hidden || document.querySelector('#acuiNov,#acuiApp,#acuiSug,#acuiAyuda,#acuiConf,#acuiMan,#claveBox,#acuiSplash,#acuiDemoFin,#modal .box') || i < 3) { if (i < 600) setTimeout(function () { entradaMensajes(i + 1); }, 1000); return; }
    /* si la persona ya está escribiendo, no se le interrumpe: queda el número en la campana */
    if (/^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement || {}).tagName || '')) { aviso('Tienes mensajes sin leer: toca la campana', 'ok'); return; }
    abrirMensajes();
  }
  function cerrarMensajes() { var d = document.getElementById('acuiMsj'); if (d) d.remove(); }
  function fechaMsj(f) { try { return new Date(String(f).replace(' ', 'T') + 'Z').toLocaleString('es-CO', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' }); } catch (e) { return f; } }
  /* los enlaces https:// del mensaje quedan para tocar */
  function textoMsj(t) { return esc(t).replace(/https?:\/\/[^\s<]+/g, function (x) { var m = x.match(/^(.*?)((?:&(?:quot|#39|gt|lt);|[.,;:!?)])*)$/); return '<a href="' + m[1] + '" target="_blank" rel="noopener noreferrer">' + m[1] + '</a>' + m[2]; }); }
  function abrirMensajes() {
    if (document.getElementById('acuiMsj')) return;
    if (!document.getElementById('acuiMsjCss')) {
      var st = document.createElement('style'); st.id = 'acuiMsjCss';
      st.textContent = '#acuiMsj{position:fixed;inset:0;z-index:2147483050;background:rgba(5,20,45,.6);display:grid;place-items:center;padding:16px;font-family:Nunito,system-ui,sans-serif}' +
        '#acuiMsj .cj{background:#fff;color:#14304f;border-radius:18px;max-width:560px;width:100%;max-height:88vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.35)}' +
        '#acuiMsj .cb{display:flex;align-items:center;gap:10px;padding:14px 18px;background:linear-gradient(135deg,#0d58b0,#0b3d9c);color:#fff}#acuiMsj .cb h2{margin:0;font-size:19px;font-weight:700;flex:1;color:#fff}' +
        '#acuiMsj .ls{overflow:auto;padding:14px 16px;display:flex;flex-direction:column;gap:10px}' +
        '#acuiMsj .m{border:1.5px solid #d5e1ea;border-radius:14px;padding:12px 14px}#acuiMsj .m.nv{border-color:#1677d4;background:#eef6ff}' +
        '#acuiMsj .m .q{display:flex;gap:8px;align-items:baseline;flex-wrap:wrap;font-size:12.5px;color:#4f6370;font-weight:700}#acuiMsj .m .q b{color:inherit}#acuiMsj .m .q i{font-style:normal;background:#ff3b30;color:#fff;border-radius:99px;padding:1px 8px;font-size:11.5px;font-weight:700}' +
        '#acuiMsj .m h3{margin:4px 0 0;font-size:16px;font-weight:700}#acuiMsj .m p{margin:6px 0 0;font-size:15px;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}#acuiMsj .m a{color:#0d58b0;font-weight:700}' +
        '#acuiMsj .acAv{padding:10px 16px;border-bottom:1px solid #e3ebf2;background:#f3f8fd;font-size:13.5px;line-height:1.4;font-weight:600;display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap}#acuiMsj .acAv:empty{display:none}#acuiMsj .acAv span{flex:1;min-width:190px}#acuiMsj .acAv button{border:0;border-radius:10px;background:#0d58b0;color:#fff;font:inherit;font-weight:700;padding:8px 14px;cursor:pointer}#acuiMsj .acAv button:disabled{opacity:.6}html.acuiOscuro #acuiMsj .acAv{background:#0f1b2a;border-color:#2f4157}' +
        '#acuiMsj .vc.nt{padding:2px;font-size:12.5px}#acuiMsj .qt{margin-left:auto;border:0;background:none;color:#b3261e;font:inherit;font-weight:700;padding:2px 4px;cursor:pointer}html.acuiOscuro #acuiMsj .qt{color:#ff9a92}#acuiMsj .bt{gap:8px}#acuiMsj .bt .tod{background:none;color:#b3261e;border:1px solid #e2b5b1;margin-right:auto;font-size:14px}html.acuiOscuro #acuiMsj .bt .tod{color:#ff9a92;border-color:#6b3a38}' +
        '#acuiMsj .vc{color:#4f6370;text-align:center;padding:24px 10px;margin:0;font-size:15px}' +
        '#acuiMsj .bt{display:flex;justify-content:flex-end;padding:10px 16px 14px;border-top:1px solid #e3ebf2}#acuiMsj .bt button{font:inherit;font-weight:700;font-size:15px;border-radius:11px;padding:10px 20px;border:0;background:#0d58b0;color:#fff;cursor:pointer}' +
        'html.acuiOscuro #acuiMsj .cj{background:#14202f;color:#eef3f9}html.acuiOscuro #acuiMsj .m{border-color:#2f4157}html.acuiOscuro #acuiMsj .m.nv{background:#14304a;border-color:#5ab4f5}html.acuiOscuro #acuiMsj .m .q,html.acuiOscuro #acuiMsj .vc{color:#a9bccb}html.acuiOscuro #acuiMsj .m a{color:#8cc4ff}html.acuiOscuro #acuiMsj .bt{border-color:#2f4157}@media print{#acuiMsj{display:none}}';
      document.head.appendChild(st);
    }
    var d = document.createElement('div'); d.id = 'acuiMsj';
    d.innerHTML = '<div class="cj" role="dialog" aria-modal="true" aria-label="Mensajes"><div class="cb">' + svg(IC.buzon) + '<h2>Mensajes</h2></div><div class="acAv" id="acuiAvFila"></div><div class="ls"><p class="vc">Cargando…</p></div><div class="bt"><button type="button">Entendido</button></div></div>';
    document.body.appendChild(d);
    filaAvisos(d.querySelector('#acuiAvFila'));
    var ls = d.querySelector('.ls'), bt = d.querySelector('.bt button:last-child');
    var tecla = function (e) { if (e.key === 'Escape') cerrar(); };
    var cerrar = function () { document.removeEventListener('keydown', tecla); d.remove(); };
    document.addEventListener('keydown', tecla);
    bt.onclick = cerrar; d.addEventListener('click', function (e) { if (e.target === d) cerrar(); });
    setTimeout(function () { bt.focus(); }, 30);
    if (!navigator.onLine) { ls.innerHTML = '<p class="vc">Necesitas internet para ver tus mensajes.</p>'; return; }
    postMsj({ action: 'misMensajes' }).then(function (j) {
      var L = j.mensajes || [], nuevos = L.filter(function (m) { return !m.leido; }).map(function (m) { return m.id; });
      ls.innerHTML = L.length ? L.map(function (m) {
        return '<div class="m' + (m.leido ? '' : ' nv') + '" data-id="' + (+m.id) + '"><div class="q">' + (m.leido ? '' : '<i>Nuevo</i>') + '<b>' + esc(m.de) + '</b><span>' + esc(fechaMsj(m.creado)) + '</span><button type="button" class="qt" data-q="' + (+m.id) + '" title="Quitar este mensaje de mi campana">Borrar</button></div>' + (m.asunto ? '<h3>' + esc(m.asunto) + '</h3>' : '') + '<p>' + textoMsj(m.texto || '') + '</p></div>';
      }).join('') + '<p class="vc nt">Los mensajes leídos se borran solos a los 7 días.</p>' : '<p class="vc">No tienes mensajes.</p>';
      var nBt = d.querySelector('.bt'); if (L.length > 1 && !nBt.querySelector('.tod')) { var tb = document.createElement('button'); tb.type = 'button'; tb.className = 'tod'; tb.textContent = 'Borrar todos'; nBt.insertBefore(tb, nBt.firstChild);
        tb.onclick = function () { if (tb.dataset.s !== '1') { tb.dataset.s = '1'; tb.textContent = '¿Borrar los ' + ls.querySelectorAll('.m').length + '? Toca otra vez'; setTimeout(function () { tb.dataset.s = ''; tb.textContent = 'Borrar todos'; }, 5000); return; } quitarMsj(0); }; }
      var quitarMsj = function (id) { postMsj({ action: 'mensajeQuitar', id: id }).then(function (r) {
        if (id) { var x = ls.querySelector('.m[data-id="' + id + '"]'); if (x) x.remove(); } else ls.innerHTML = '';
        if (!ls.querySelector('.m')) { ls.innerHTML = '<p class="vc">No tienes mensajes.</p>'; var t = d.querySelector('.tod'); if (t) t.remove(); } hayMensajes(r.sinLeer || 0);
      }).catch(function (e) { aviso(/fetch/i.test(e.message) ? 'Sin conexión: no se borró' : e.message); }); };
      ls.onclick = function (e) { var b = e.target.closest('[data-q]'); if (b) { b.disabled = true; quitarMsj(+b.dataset.q); } };
      if (nuevos.length) return postMsj({ action: 'mensajesLeidos', ids: nuevos }).then(function (r) { hayMensajes(r.sinLeer || 0); });
      hayMensajes(0);
    }).catch(function (e) { ls.innerHTML = '<p class="vc">' + esc(/fetch/i.test(e.message) ? 'No se pudo conectar con el servidor.' : e.message) + '</p>'; });
  }
  window.acuiMensajes = abrirMensajes;
  /* ---------- 1.5.60: avisos (notificaciones) en este equipo aunque AcuiSuite esté cerrada ---------- */
  var enApk = /AcuiSuiteApp/.test(navigator.userAgent), ios = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var instalada = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
  var enPC = /AcuiSuitePC/.test(navigator.userAgent);
  var puedeAv = !enApk && !enPC && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  function claveAv(s) { var r = atob(s.replace(/-/g, '+').replace(/_/g, '/') + '==='.slice((s.length + 3) % 4)), a = new Uint8Array(r.length); for (var i = 0; i < r.length; i++) a[i] = r.charCodeAt(i); return a; }
  var b64 = function (b) { return btoa(String.fromCharCode.apply(null, new Uint8Array(b))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); };
  function nombreEq() { var a = navigator.userAgent; return (/Android/.test(a) ? 'Android' : ios ? 'iPhone o iPad' : /Windows/.test(a) ? 'Windows' : /Mac/.test(a) ? 'Mac' : 'Equipo') + ' · ' + (navigator.brave ? 'Brave' : /Edg\//.test(a) ? 'Edge' : /Firefox/.test(a) ? 'Firefox' : /Chrome/.test(a) ? 'Chrome' : 'Safari'); }
  /* deja este equipo inscrito para la persona que tiene la sesión abierta */
  function inscribir() {
    return postMsj({ action: 'avisosClave' }).then(function (k) {
      return Promise.race([navigator.serviceWorker.ready, new Promise(function (ok, mal) { setTimeout(function () { mal(new Error('cierra y vuelve a abrir AcuiSuite e inténtalo otra vez')); }, 12000); })]).then(function (w) {
        return w.pushManager.getSubscription().then(function (s) {
          var otra = s && s.options && s.options.applicationServerKey && b64(s.options.applicationServerKey) !== k.clave;
          return (otra ? s.unsubscribe().then(function () { return null; }) : Promise.resolve(s)).then(function (s) { return s || w.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: claveAv(k.clave) }); });
        });
      });
    }).then(function (s) { return postMsj({ action: 'avisosActivar', equipo: { endpoint: s.endpoint, p256dh: b64(s.getKey('p256dh')), auth: b64(s.getKey('auth')), nombre: nombreEq() } }).then(function () { try { localStorage.setItem('acuisuite:avisos', (u ? u.usuario : '') + '|' + Date.now() + '|' + s.endpoint); } catch (e) {} return s; }); });
  }
  function errorAv(e) {
    if (Notification.permission === 'denied') return 'Los avisos están bloqueados para esta página. Toca el candado (o los ajustes) junto a la dirección, cambia <b>Notificaciones</b> a <b>Permitir</b> y vuelve a intentarlo.';
    if (navigator.brave) return 'Brave tiene apagados los avisos. Abre <b>brave://settings/privacy</b>, activa <b>Usar los servicios de Google para la mensajería push</b>, cierra Brave y vuelve a intentarlo.';
    return 'No se pudo activar: ' + esc(/fetch/i.test(e.message) ? 'revisa tu internet' : e.message) + '.';
  }
  function activarAv() { return Promise.resolve(Notification.requestPermission()).then(function (p) { if (p !== 'granted') throw new Error('falta el permiso'); return inscribir(); }); }
  /* renglón de los avisos dentro de Mensajes */
  function filaAvisos(f) {
    if (!f || !ses || !ses.token) return;
    var pon = function (t, b, fn) { f.innerHTML = '<span>' + t + '</span>' + (b ? '<button type="button">' + b + '</button>' : ''); if (b) f.querySelector('button').onclick = function () { this.disabled = true; fn(); }; };
    if (enApk) { var ok = window.AcuiApp && typeof AcuiApp.avisos === 'function'; return pon(ok ? '🔔 Esta app te avisa cuando llega un mensaje, aunque esté cerrada (puede tardar unos minutos).' : '🔔 En esta app los mensajes salen aquí, en la campana. Para que te lleguen como notificación, abre AcuiSuite en Chrome o Brave de este equipo y activa los avisos en la campana.'); }
    if (enPC) return pon('🔔 Este programa te avisa cuando llega un mensaje mientras esté abierto o junto al reloj de Windows.');
    if (ios && !instalada) return pon('🔔 Para recibir avisos en el iPhone o iPad: toca <b>Compartir</b> en Safari, luego <b>Agregar a inicio</b>, y abre AcuiSuite desde ese ícono.');
    if (!puedeAv) return pon('🔔 Este navegador no permite avisos. Usa Chrome, Edge, Firefox o Brave actualizados.');
    if (Notification.permission === 'denied') return pon('🔕 ' + errorAv({}));
    var act = function () { pon('🔔 <b>Avisos activados</b> en este equipo.', 'Probar', function () { postMsj({ action: 'avisosProbar' }).then(function (j) { pon(j.equipos ? '✓ Aviso enviado a ' + (j.equipos === 1 ? 'tu equipo' : 'tus ' + j.equipos + ' equipos') + '. Debe salir en unos segundos.' : 'No se pudo entregar el aviso. Cierra y abre el navegador y vuelve a probar.'); }).catch(function (e) { pon(errorAv(e)); }); }); };
    if (Notification.permission === 'granted') { pon('🔔 Revisando los avisos de este equipo…'); return inscribir().then(act, function (e) { pon('🔕 ' + errorAv(e)); }); }
    pon('🔔 Recibe los mensajes en este equipo aunque AcuiSuite esté cerrada.', 'Activar avisos', function () { activarAv().then(act, function (e) { pon('🔕 ' + errorAv(e)); }); });
  }
  window.acuiFilaAvisos = function (f) {
    releer(); if (!enApk || (window.AcuiApp && typeof AcuiApp.avisos === 'function')) return filaAvisos(f);
    // la app instalada por APK no recibe avisos al momento: se explica cómo dejarlo con Chrome, y se puede cerrar
    var no = ''; try { no = localStorage.getItem('acuisuite:avApk'); } catch (e) {} if (no) { f.parentNode.hidden = true; return; }
    var u = new URL(base, location.href).href.replace(/[?#].*$/, ''); f.innerHTML = '<span style="flex:1 0 100%">🔔 <b>Esta app no suena cuando está cerrada.</b> Para recibir los avisos:<br>1️⃣ Abre <b>' + esc(u.replace(/^https?:\/\//, '').replace(/\/$/, '')) + '</b> en <b>Chrome</b> y entra con tu usuario.<br>2️⃣ Toca a AcuiBoot y luego <b>Activar avisos</b>.<br>3️⃣ En el menú ⋮ de Chrome toca <b>Instalar app</b>: queda con su ícono, y esa sí te avisa.</span><button type="button" data-cp>Copiar dirección</button><button type="button" data-ce>Entendido</button>';
    f.querySelector('[data-ce]').onclick = function () { try { localStorage.setItem('acuisuite:avApk', '1'); } catch (e) {} f.parentNode.hidden = true; };
    f.querySelector('[data-cp]').onclick = function () { var b = this, ok = function () { b.textContent = '✓ Copiada'; }; var t = document.createElement('textarea'); t.value = u; t.style.cssText = 'position:fixed;opacity:0'; var d = f.ownerDocument; d.body.appendChild(t); t.select(); try { d.execCommand('copy'); ok(); } catch (e) { b.textContent = u; } t.remove(); };
  };
  /* la app de Android guarda la sesión para preguntar ella misma si hay mensajes */
  function appAvisos() { try { if (window.AcuiApp && typeof AcuiApp.avisos === 'function') AcuiApp.avisos(ses && ses.token || ''); } catch (e) {} }
  /* invitación corta en la pantalla de inicio (una vez; con «Ahora no» vuelve a los 7 días) */
  function invitarAv(i) {
    if (!enInicio || !ses || !ses.token || !puedeAv || (ios && !instalada) || Notification.permission !== 'default' || document.getElementById('acuiAvI')) return;
    try { if (Date.now() - (+localStorage.getItem('acuisuite:avisosNo') || 0) < 7 * 864e5) return; } catch (e) {}
    if (document.hidden || document.querySelector('#acuiNov,#acuiApp,#acuiSug,#acuiAyuda,#acuiConf,#acuiMan,#claveBox,#acuiSplash,#acuiDemoFin,#acuiMsj')) { if (i < 200) setTimeout(function () { invitarAv(i + 1); }, 3000); return; }
    var d = document.createElement('div'); d.id = 'acuiAvI'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-label', 'Activar avisos');
    d.innerHTML = '<style>#acuiAvI{position:fixed;right:14px;left:auto;bottom:calc(62px + env(safe-area-inset-bottom));z-index:2147482002;width:min(370px,calc(100vw - 28px));box-sizing:border-box;background:#fff;color:#14304f;border-radius:16px;padding:14px 16px;box-shadow:0 14px 44px rgba(5,20,45,.38);font:600 14.5px/1.4 Nunito,system-ui,sans-serif}#acuiAvI b{display:block;font-size:16px;font-weight:700;margin-bottom:2px}#acuiAvI .avB{display:flex;justify-content:flex-end;gap:8px;margin-top:10px}#acuiAvI button{font:inherit;font-weight:700;border-radius:10px;padding:8px 14px;border:1px solid #c9d6e4;background:#fff;color:#14304f;cursor:pointer}#acuiAvI button.p{background:#0d58b0;border-color:#0d58b0;color:#fff}</style><div class="avT"><b>🔔 Activa los avisos</b>Así te llegan los mensajes a este equipo aunque AcuiSuite esté cerrada.</div><div class="avB"><button type="button" data-n>Ahora no</button><button type="button" class="p" data-s>Activar</button></div>';
    document.body.appendChild(d);
    var no = function () { try { localStorage.setItem('acuisuite:avisosNo', Date.now()); } catch (e) {} d.remove(); };
    d.querySelector('[data-n]').onclick = no;
    d.querySelector('[data-s]').onclick = function () { this.disabled = true; activarAv().then(function () { d.remove(); aviso('Avisos activados en este equipo', 'ok'); }, function (e) { d.querySelector('.avT').innerHTML = errorAv(e); d.querySelector('.avB').innerHTML = '<button type="button">Cerrar</button>'; d.querySelector('button').onclick = no; }); };
  }
  if (puedeAv) {
    /* se vuelve a inscribir solo: una vez al día, o si entró otra persona en el mismo equipo, o después de actualizar */
    setTimeout(function () { releer(); if (!ses || !ses.token || !navigator.onLine) return; if (Notification.permission !== 'granted') return invitarAv(0);
      navigator.serviceWorker.ready.then(function (w) { return w.pushManager.getSubscription(); }).then(function (s) { var g = ''; try { g = localStorage.getItem('acuisuite:avisos') || ''; } catch (e) {} g = g.split('|'); if (!s || g[0] !== (u ? u.usuario : '') || Date.now() - g[1] > 864e5) return inscribir(); }).catch(function () {});
    }, 6000);
    navigator.serviceWorker.addEventListener('message', function (e) { var t = (e.data || {}).tipo; if (t === 'verMensajes') { cerrarMensajes(); abrirMensajes(); } else if (t === 'avisoNuevo') postMsj({ action: 'ping' }).then(function (j) { ponCta(j); if (typeof j.mensajes === 'number') hayMensajes(j.mensajes); }).catch(function () {}); });
  }
  appAvisos();
  /* al tocar la notificación se abre AcuiSuite en los mensajes */
  /* 1.5.109: anota qué herramienta abrió cada quien, para el Registro de actividades del Panel (una vez cada 30 minutos) */
  (function () {
    var m = { acuivisita: 'visita', acuiagua: 'monitoreo', acuifeed: 'feed', acuivol: 'volumen', acuiform: 'formula', acuipresupuesto: 'presupuesto', panel: 'panel' }, k = m[(location.pathname.match(/\/(acui[a-z]+|panel)\/[^/]*$/) || [])[1]];
    if (!k || !navigator.onLine || window.top !== window) return; releer(); if (!ses || !ses.token) return;
    var c = 'acuisuite:abrio:' + k; try { if (Date.now() - (+sessionStorage.getItem(c) || 0) < 18e5) return; sessionStorage.setItem(c, String(Date.now())); } catch (e) {}
    setTimeout(function () { postMsj({ action: 'abrio', herramienta: k }).catch(function () {}); }, 1500);
  })();
  if (/[?&]mensajes=1/.test(location.search)) { try { history.replaceState(null, '', location.pathname + location.hash); } catch (e) {} if (ses && ses.token) setTimeout(abrirMensajes, 600); }
  botonMensajes();
  /* Visita usa su propia sincronización: aquí se consulta aparte si hay mensajes */
  function revisarMensajes() { releer(); if (!ses || !ses.token || !navigator.onLine || document.hidden) return; postMsj({ action: 'ping' }).then(function (j) { ponCta(j); if (typeof j.mensajes === 'number') hayMensajes(j.mensajes); }).catch(function () {}); }
  if (visita) { setTimeout(revisarMensajes, 1500); setInterval(revisarMensajes, 60000); }
  window.acuiActualizar = actualizar;
  /* novedades: al entrar con una versión nueva se muestra qué cambió; si hay que reinstalar la app, también los pasos */
  function novedades() {
    if (!VER) return;
    /* en la pantalla de entrada, o con la ventana de contraseña abierta, esperan */
    if (document.getElementById('claveBox') || document.body.classList.contains('entrar')) { setTimeout(novedades, 1500); return; }
    var visto = localStorage.getItem('acuisuite:visto');
    /* la app de Android cambió de versión desde la última vez: se avisa que ya quedó instalada */
    var av = verApp(), avAnt = ''; try { avAnt = localStorage.getItem('acuisuite:appVer') || ''; if (av) localStorage.setItem('acuisuite:appVer', av); } catch (e) {}
    var appInst = av && avAnt && avAnt !== av && menorVer(avAnt, av) ? av : '';
    if (visto === VER && !appInst) return;
    fetch(base + 'novedades.json?v=' + VER, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (L) {
      var nuevas = (L || []).filter(function (x) { return visto ? mayor(x.v, visto) && !mayor(x.v, VER) : x.v === VER; }).slice(0, 6);
      try { localStorage.setItem('acuisuite:visto', VER); } catch (e) {}
      if ((!nuevas.length && !appInst) || document.getElementById('acuiNov')) return;
      var rein = nuevas.some(function (x) { return x.reinstalar; });
      var app = /AcuiSuiteApp/.test(navigator.userAgent), android = /Android/i.test(navigator.userAgent);
      var pasos = !rein ? '' : '<div class="rei"><b>⚠ Esta actualización cambia el ícono: vuelve a instalar la app</b><ol>' +
        (app || android ? '<li>Toca <b>Instalar</b> en la pantalla de inicio de AcuiSuite y descarga la app de Android nueva.</li><li>Ábrela e instálala encima de la que tienes. Tus datos se conservan.</li>' :
          '<li>Desinstala AcuiSuite (Windows › Aplicaciones instaladas). En Brave también quítala en <code>brave://apps</code>.</li><li>Abre la página de AcuiSuite, presiona <b>Ctrl+F5</b> y toca <b>Instalar</b>.</li><li>Tus datos se conservan.</li>') + '</ol></div>';
      var st = document.createElement('style');
      st.textContent = '#acuiNov{position:fixed;inset:0;z-index:2147483100;background:rgba(5,20,45,.6);display:grid;place-items:center;padding:16px;font-family:Nunito,system-ui,sans-serif}' +
        '#acuiNov .cj{background:#fff;color:#14304f;border-radius:18px;max-width:480px;width:100%;max-height:90vh;overflow:auto;padding:20px 22px;box-shadow:0 20px 60px rgba(0,0,0,.35)}' +
        '#acuiNov h2{margin:0 0 4px;font-size:20px;color:#0a2a5e;font-weight:700}#acuiNov h3{margin:12px 0 2px;font-size:14px;color:#0a6fb0}#acuiNov ul,#acuiNov ol{margin:4px 0 0;padding-left:20px;font-size:14.5px;line-height:1.45}' +
        'html.acuiOscuro #acuiNov .cj{background:#14202c;color:#e8f0f7}html.acuiOscuro #acuiNov h2{color:#fff}html.acuiOscuro #acuiNov h3{color:#6cc4f5}html.acuiOscuro #acuiNov code{background:#22333f}html.acuiOscuro #acuiNov .rei{color:#4a3800}' +
        '#acuiNov .inst{background:#e8f7ee;border:1.5px solid #1e9a4a;color:#14632f;border-radius:12px;padding:10px 12px;font-weight:700;font-size:15px;margin-bottom:12px}#acuiNov .rei{margin-top:14px;background:#fff6d6;border:1.5px solid #f0b400;border-radius:12px;padding:10px 12px;font-size:14px}#acuiNov code{background:#fff;padding:0 4px;border-radius:4px}' +
        '#acuiNov button{margin-top:16px;width:100%;font:inherit;font-weight:700;font-size:16px;color:#fff;border:0;border-radius:12px;padding:11px;background:linear-gradient(180deg,#25c3ff,#079ee6);cursor:pointer}';
      document.head.appendChild(st);
      var d = document.createElement('div'); d.id = 'acuiNov';
      d.innerHTML = '<div class="cj">' + (appInst ? '<div class="inst">✓ La app de Android quedó instalada: versión <b>' + esc(appInst) + '</b></div>' : '') + '<h2>✨ AcuiSuite se actualizó a la versión ' + esc(VER) + '</h2>' +
        nuevas.map(function (x) { return '<h3>Versión ' + esc(x.v) + '</h3><ul>' + (x.notas || []).map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('') + '</ul>'; }).join('') +
        pasos + '<button type="button">Entendido</button></div>';
      document.body.appendChild(d);
      d.querySelector('button').onclick = function () { d.remove(); };
    }).catch(function () {});
  }
  window.acuiNovedades = novedades;
  /* un aviso a la vez: primero la app nueva (si la hay); las novedades salen después de instalarla (o al tocar Más tarde) */
  setTimeout(function () {
    revisarApp(function (hay) {
      pieApp();
      if (hay && !posponeApp()) appActualizar(false); else novedades();
    });
  }, 1200);
  function botonAct(v) {
    var b = document.getElementById('acuiActPag'); if (b) { b.querySelector('b').textContent = v; return; }
    b = document.createElement('button'); b.type = 'button'; b.id = 'acuiActPag';
    b.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:calc(58px + env(safe-area-inset-bottom));z-index:2147482001;height:44px;border-radius:22px;border:2px solid #fff;background:#0067FF;color:#fff;padding:0 18px;font:700 15px Nunito,system-ui,sans-serif;box-shadow:0 4px 16px rgba(0,0,0,.35);cursor:pointer;white-space:nowrap';
    b.innerHTML = 'Actualizar AcuiSuite a la <b></b>'; b.querySelector('b').textContent = v; b.onclick = function () { b.disabled = true; actualizar(); };
    document.body.appendChild(b);
  }
  function revisarVersion() {
    if (!VER || !navigator.onLine || document.getElementById('acuiAct') || document.getElementById('acuiApp')) return;
    fetch(base + 'api/', { method: 'POST', cache: 'no-store', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, body: JSON.stringify({ action: 'version' }) })
      .then(function (r) { return r.json(); }).then(function (j) {
        if (!j || !j.version || !mayor(j.version, VER)) return;
        /* sin barra de "versión nueva" (se quedaba pegada en la tablet): en la pantalla de inicio la suite se actualiza sola,
           con la pantalla azul de "Actualizando…". En las herramientas no se recarga (para no cortar un trabajo a medias): se actualiza al volver al inicio.
           Un solo intento por versión en cada sesión, para que nunca quede recargando en bucle. */
        var clave = 'acuisuite:autoAct:' + j.version;
        if (enInicio && !document.getElementById('acuiApp') && !document.getElementById('acuiNov')) {
          try { if (!sessionStorage.getItem(clave)) { sessionStorage.setItem(clave, '1'); actualizar(); return; } } catch (e) {}
        }
        /* 1.5.60: si no se pudo actualizar sola (está en una herramienta o ya lo intentó), queda un botón abajo para hacerlo con un toque */
        botonAct(j.version);
        return;
        var a = document.createElement('div'); a.id = 'acuiAct';
        a.innerHTML = '<span>Hay una versión nueva de AcuiSuite (<b>' + esc(j.version) + '</b>).</span><button type="button" id="acuiActBt">Actualizar</button>';
        document.body.appendChild(a);
        fetch(base + 'novedades.json?v=' + j.version, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (L) {
          var x = (L || []).filter(function (n) { return n.v === j.version; })[0];
          if (x && x.notas && x.notas[0]) a.querySelector('span').insertAdjacentHTML('beforeend', '<small style="display:block;opacity:.9;font-weight:600">' + esc(x.notas[0]) + (x.reinstalar ? ' · Después hay que reinstalar la app.' : '') + '</small>');
        }).catch(function () {});
        document.getElementById('acuiActBt').onclick = actualizar;
      }).catch(function () {});
  }
  setTimeout(revisarVersion, 2500);
  setInterval(function () { if (!document.hidden) revisarVersion(); }, 300000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) revisarVersion(); });
  window.addEventListener('online', revisarVersion);
  // quitar el ?act=… de la dirección después de actualizar
  if (/[?&]act=\d+/.test(location.search)) try { history.replaceState(null, '', location.pathname + location.search.replace(/[?&]act=\d+/, '').replace(/^&/, '?') + location.hash); } catch (e) {}


  /* ---------- accesos de demostración ---------- */
  function fechaVence(v) { try { return new Date(String(v).replace(' ', 'T') + 'Z').toLocaleString('es-CO', { day: 'numeric', month: 'long', year: 'numeric', hour: 'numeric', minute: '2-digit' }); } catch (e) { return v; } }
  function demoFin(j) {
    j = j || {}; if (document.getElementById('acuiDemoFin')) return;
    var k = j.contacto || {}, v = j.vence || (ses && ses.cuenta && ses.cuenta.vence) || '';
    try { localStorage.removeItem('acuisuite:sesion'); } catch (e) {}
    var w = document.createElement('div'); w.id = 'acuiDemoFin';
    w.innerHTML = '<style>#acuiDemoFin{position:fixed;inset:0;z-index:2147483647;background:#0b3d9c;color:#fff;display:grid;place-items:center;padding:20px;font-family:Nunito,system-ui,sans-serif;text-align:center;overflow:auto}#acuiDemoFin .in{max-width:520px;display:flex;flex-direction:column;align-items:center;gap:12px}#acuiDemoFin img{width:min(30vmin,220px);height:auto}#acuiDemoFin .nm{position:relative;font-style:italic;font-weight:700;font-size:40px;letter-spacing:-.02em;line-height:1;padding-bottom:.22em}#acuiDemoFin .nm span{color:#22c6f4}#acuiDemoFin .nm svg{position:absolute;left:2%;bottom:0;width:96%;height:.3em}#acuiDemoFin h2{margin:10px 0 0;font-size:24px;font-weight:700}#acuiDemoFin p{margin:0;font-size:16px;line-height:1.5;opacity:.95}#acuiDemoFin .bt{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:8px}#acuiDemoFin a{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:16px;border-radius:12px;padding:12px 20px;text-decoration:none;color:#0b3d9c;background:#fff}#acuiDemoFin a.wa{background:#25d366;color:#fff}#acuiDemoFin a.ot{background:transparent;color:#fff;border:1.5px solid rgba(255,255,255,.6);font-size:14px;padding:9px 16px}</style>' +
      '<div class="in"><img src="' + base + 'iconos/acuisuite4-512.png?v=4" alt=""><div class="nm">Acui<span>Suite</span><svg viewBox="0 0 340 22" aria-hidden="true"><path d="M2 16 C 90 2 220 2 336 12" stroke="#2bc9f6" stroke-width="5" fill="none" stroke-linecap="round"/></svg></div>' +
      '<h2>Tu demostración terminó</h2>' + (v ? '<p style="opacity:.8;font-size:14px">Venció el ' + esc(fechaVence(v)) + '</p>' : '') +
      '<p>' + esc(k.mensaje || 'Esperamos que te haya gustado. Para seguir usando AcuiSuite y conservar lo que hiciste en la demostración, adquiere tu suscripción.') + '</p>' +
      '<div class="bt">' + '<a class="wa" href="' + base + '?entrar=1#escribenos">Escríbenos por el chat</a>' + (k.correo ? '<a href="mailto:' + esc(k.correo) + '?subject=' + encodeURIComponent('Suscripción a AcuiSuite') + '">Escribir a ' + esc(k.correo) + '</a>' : '') + '</div>' +
      '<div class="bt"><a class="ot" href="' + base + '?entrar=1">Entrar con otro usuario</a></div></div>';
    (document.body || document.documentElement).appendChild(w);
  }
  window.acuiDemoFin = demoFin;
  function demoAviso() {
    releer();
    var c = ses && ses.cuenta, x = document.getElementById('acuiDemo');
    if (!c || !c.vence) { if (x) x.remove(); return; }
    var ms = new Date(String(c.vence).replace(' ', 'T') + 'Z') - Date.now();
    if (ms <= 0) return demoFin({ vence: c.vence });
    var hs = Math.ceil(ms / 36e5), d = Math.ceil(ms / 864e5);
    var t = hs < 24 ? 'queda' + (hs === 1 ? '' : 'n') + ' ' + hs + ' hora' + (hs === 1 ? '' : 's') : 'queda' + (d === 1 ? '' : 'n') + ' ' + d + ' día' + (d === 1 ? '' : 's');
    var yoC = document.getElementById('yoC');
    if (!x) {
      x = document.createElement('div'); x.id = 'acuiDemo';
      if (yoC) { x.style.cssText = 'display:inline-block;margin-left:8px;background:#fff6d6;color:#6b4e00;border:1.5px solid #f0b400;border-radius:99px;padding:2px 10px;font:700 12.5px Nunito,system-ui,sans-serif;vertical-align:1px'; yoC.parentNode.insertBefore(x, yoC.nextSibling); }
      else {
      x.style.cssText = 'background:#fff6d6;color:#6b4e00;border:1.5px solid #f0b400;border-radius:99px;font:700 12px Nunito,system-ui,sans-serif;white-space:nowrap;pointer-events:none';
      pieBar().appendChild(x);
      }
    }
    x.textContent = yoC ? 'Demo · ' + t : 'Demostración · ' + t + ' · hasta el ' + fechaVence(c.vence);
    x.title = 'Acceso de demostración hasta el ' + fechaVence(c.vence);
    x.style.whiteSpace = 'nowrap';
  }
  demoAviso(); setInterval(demoAviso, 60000);
  window.addEventListener('storage', function (e) { if (e.key === 'acuisuite:sesion') demoAviso(); });
  window.acuiDemoAviso = demoAviso;
  /* ---------- 1.5.81 / 1.5.106: plan vencido. 48 horas con todo, 5 días de solo ver (no se cambia nada) y después la cuenta se cierra ---------- */
  function planDe() { releer(); var c = ses && ses.cuenta; if (!c || !c.hasta || (+c.id || 1) === 1) return null; var f = new Date(String(c.hasta).replace(' ', 'T') + 'Z').getTime(), k = f + 48 * 36e5, z = k + 5 * 864e5, t = Date.now(); return { c: c, f: f, k: k, z: z, e: t < f - 7 * 864e5 ? 'ok' : t < f ? 'pronto' : t < k ? 'gracia' : 'obs' }; }
  function esObs() { var p = planDe(); return !!p && p.e === 'obs'; }
  function escribenos() { if (window.acuiChat && enInicio) acuiChat.abrir({ interes: 'Renovar el plan', asesor: '🛒 Quiero renovar mi plan', pregunta: '🔄 ¿Quieres renovar tu plan? Le aviso a un asesor para que te ayude.' }); else location.href = base + '#escribenos'; }
  function planAviso() {
    var p = planDe(), x = document.getElementById('acuiPlan'); if (!p || p.e === 'ok') { if (x) x.remove(); document.documentElement.classList.remove('acuiObs'); return; }
    /* 1.5.106: advertencias antes del cierre: 7 días antes, 48 horas, 5 días de solo ver con la fecha de cierre, último día */
    var dia = function (ms) { var d = new Date(ms); return ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear(); },
        hora = function (ms) { try { return new Date(ms).toLocaleTimeString('es-CO', { hour: 'numeric', minute: '2-digit' }); } catch (e) { return ''; } },
        hs = Math.max(1, Math.ceil((p.k - Date.now()) / 36e5)), dv = Math.max(1, Math.ceil((p.f - Date.now()) / 864e5)), dz = Math.max(1, Math.ceil((p.z - Date.now()) / 864e5)), ult = p.z - Date.now() < 864e5,
        t = p.e === 'pronto' ? '<b>Tu plan vence el ' + dia(p.f) + '</b> (' + (dv === 1 ? 'falta 1 día' : 'faltan ' + dv + ' días') + '). Renuévalo para no perder el uso.'
          : p.e === 'gracia' ? '<b>Tu plan se venció.</b> Puedes seguir usando todo durante ' + hs + (hs === 1 ? ' hora' : ' horas') + ' más. Después solo podrás ver tu granja durante 5 días.'
          : ult ? '<b>Último día: tu cuenta se cierra pronto.</b> Solo puedes ver y exportar. Se cierra el ' + dia(p.z) + ' a las ' + hora(p.z) + ' y tus datos no se borran.'
          : '<b>Solo puedes ver y exportar.</b> Tu cuenta se cierra el ' + dia(p.z) + ' a las ' + hora(p.z) + ' (' + (dz === 1 ? 'queda 1 día' : 'quedan ' + dz + ' días') + '). Tus datos no se borran.';
    document.documentElement.classList.toggle('acuiObs', p.e === 'obs');
    if (!x) { x = document.createElement('div'); x.id = 'acuiPlan'; x.setAttribute('role', 'status'); x.style.cssText = 'position:relative;z-index:30;display:flex;gap:8px 14px;align-items:center;justify-content:center;flex-wrap:wrap;padding:9px 14px;font:600 14px/1.35 Nunito,system-ui,sans-serif;text-align:center'; var hd = document.querySelector('header'); if (hd && hd.parentNode && !enInicio) hd.parentNode.insertBefore(x, hd.nextSibling); else document.body.insertBefore(x, document.body.firstChild); }
    x.style.background = p.e === 'obs' ? (ult ? '#f9c9c3' : '#fde3e0') : '#fff0c4'; x.style.color = p.e === 'obs' ? '#8a1c13' : '#5d4200';
    if (x.dataset.t !== t) { x.dataset.t = t; x.innerHTML = '<span>' + t + '</span><button type="button" style="border:0;border-radius:99px;background:#0d58b0;color:#fff;font:inherit;font-weight:700;padding:8px 16px;cursor:pointer">Escríbenos para renovar</button>'; x.querySelector('button').onclick = escribenos; }
  }
  var obsT = 0;
  function frenoObs(e) {
    if (!esObs()) return; var t = e.target; if (!t || !t.closest || t.closest('#acuiPlan,.acuiboot,#claveBox,#acuiConf,#acvE,.acvE,#accesoCaja')) return;
    var campo = t.closest('input,textarea,[contenteditable=true]'), b = t.closest('button,a,[role=button],select,input[type=checkbox],input[type=radio],input[type=file]'), para = false;
    if (e.type === 'beforeinput') para = campo && !(campo.type === 'search' || /busc|bus$|filtr|^q|search/i.test((campo.id || '') + ' ' + (campo.className || '') + ' ' + (campo.placeholder || '')));
    else if (b) { var tx = ((b.textContent || '') + ' ' + (b.getAttribute('aria-label') || '') + ' ' + (b.title || '')).trim(); para = tx.length < 90 && /^[^a-záéíóúñ]*(guardar|nuev[oa]|agregar|añadir|crear|borrar|eliminar|quitar|sembrar|finalizar|cosecha parcial|cosechar|corregir|editar|configurar|trasladar|reabrir|traer|importar|unir|llenar|duplicar|guardar como|firmar|tomar foto|subir|bajar categor|restaurar|iniciar visita|pasar al)/i.test(tx) && !/(exportar|compartir|descargar|copia de seguridad)/i.test(tx); }
    if (!para) return; e.preventDefault(); e.stopPropagation(); if (e.stopImmediatePropagation) e.stopImmediatePropagation();
    if (Date.now() - obsT < 2500) return; obsT = Date.now(); var d = document.createElement('div'); d.setAttribute('role', 'alert'); d.textContent = 'Estás como observador: puedes ver todo, pero no hacer cambios.'; d.style.cssText = 'position:fixed;left:50%;bottom:90px;transform:translateX(-50%);z-index:2147482000;background:#8a1c13;color:#fff;font:700 15px Nunito,system-ui,sans-serif;padding:12px 18px;border-radius:14px;max-width:90vw;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,.35)'; document.body.appendChild(d); setTimeout(function () { d.remove(); }, 2800);
  }
  document.addEventListener('click', frenoObs, true); document.addEventListener('beforeinput', frenoObs, true);
  planAviso(); setInterval(planAviso, 30000); window.addEventListener('storage', function (e) { if (e.key === 'acuisuite:sesion') planAviso(); }); window.acuiPlanAviso = planAviso;
  /* el chat de la página de inicio: los visitantes y los clientes escriben; el dueño contesta ahí mismo (también está en el Panel) */
  /* quién atiende el chat: el dueño, los socios y el asesor de ventas */
  function esDueno() { return !!(ses && ses.token && ses.user && (ses.user.dueno || esVen(ses.user))); }
  function chatInicio() {
    if (!enInicio || !window.acuiChat) return; releer(); var eq = ses && ses.token && ses.user && (+((ses.cuenta || {}).id || ses.user.cuenta) || 1) === 1, du = esDueno();
    acuiChat.equipo(du ? function () { chatEquipo(0); } : null); acuiChat.muestra(!eq || du); if (!du) { acuiChat.aviso(0); cierraEquipo(); } else chatsHay();
    if (location.hash === '#escribenos') { history.replaceState(null, '', location.pathname + location.search); escribenos(); }
    var q = /[?&]chat=(\d+)/.exec(location.search); if (q && du) { history.replaceState(null, '', location.pathname); chatEquipo(+q[1]); }
  }
  /* ---------- timbre fuerte: la notificación del sistema suena con el tono del equipo; con AcuiSuite abierta suena además este, hasta que se abra el chat ---------- */
  var tmb = null, tmbT = 0, tmbN = 0, tmbC = null;
  function timbrazo() {
    try { var C = tmbC = tmbC || new (window.AudioContext || window.webkitAudioContext)(); if (C.state === 'suspended') C.resume(); var t0 = C.currentTime + .05, co = C.createDynamicsCompressor(), g = C.createGain(); co.threshold.value = -18; co.ratio.value = 12; co.attack.value = .002; g.gain.value = .95; co.connect(g); g.connect(C.destination);
      [[880, 0], [1175, .16], [1568, .32], [880, .62], [1175, .78], [1568, .94], [1568, 1.26], [1568, 1.5]].forEach(function (n) { [['square', 1, .5], ['triangle', 2, .55], ['sine', 1, .6]].forEach(function (w) { var o = C.createOscillator(), e = C.createGain(); o.type = w[0]; o.frequency.value = n[0] * w[1]; e.gain.setValueAtTime(.0001, t0 + n[1]); e.gain.exponentialRampToValueAtTime(w[2], t0 + n[1] + .012); e.gain.setValueAtTime(w[2], t0 + n[1] + .1); e.gain.exponentialRampToValueAtTime(.001, t0 + n[1] + .2); o.connect(e); e.connect(co); o.start(t0 + n[1]); o.stop(t0 + n[1] + .22); }); }); } catch (e) {}
    if (navigator.vibrate) try { navigator.vibrate([500, 120, 500, 120, 800]); } catch (e) {}
  }
  function callaTimbre() { clearInterval(tmbT); tmbT = 0; tmbN = 0; if (tmb) { tmb.remove(); tmb = null; } }
  function timbra(t) {
    if (tmbT || (cEq && !document.hidden)) return; timbrazo(); tmbN = 1; tmbT = setInterval(function () { if (++tmbN > 20) return callaTimbre(); timbrazo(); }, 4000);
    tmb = document.createElement('div'); tmb.id = 'acuiTimbre'; tmb.setAttribute('role', 'alert'); tmb.style.cssText = 'position:fixed;left:50%;top:calc(14px + env(safe-area-inset-top));transform:translateX(-50%);z-index:2147483600;display:flex;align-items:center;gap:12px;background:#0a2a5e;color:#fff;border:2px solid #38c8ff;border-radius:18px;padding:10px 12px;font:700 15.5px/1.25 Nunito,system-ui,sans-serif;box-shadow:0 14px 40px rgba(0,0,0,.45);width:min(430px,calc(100vw - 20px));box-sizing:border-box';
    tmb.innerHTML = '<img src="' + base + 'iconos/suite/acuiboot-cara.png?v=1" width="48" height="48" alt="" style="background:#fff;border-radius:50%;padding:2px;flex:none"><span style="flex:1">' + esc(t || 'Un cliente pide un asesor') + '</span><button type="button" data-v style="border:0;border-radius:12px;background:#1fa64a;color:#fff;font:inherit;padding:11px 15px;cursor:pointer">Atender</button><button type="button" data-c aria-label="Silenciar" style="border:0;border-radius:12px;background:rgba(255,255,255,.18);color:#fff;font:inherit;padding:11px 13px;cursor:pointer">✕</button>';
    tmb.querySelector('[data-c]').onclick = callaTimbre; tmb.querySelector('[data-v]').onclick = function () { callaTimbre(); verChats(0); }; document.body.appendChild(tmb);
  }
  window.acuiTimbre = { prueba: timbrazo, suena: timbra, calla: callaTimbre };
  // el navegador solo deja sonar si la persona ya tocó la página: se prepara con el primer toque
  document.addEventListener('pointerdown', function pr() { document.removeEventListener('pointerdown', pr, true); if (esDueno()) try { tmbC = tmbC || new (window.AudioContext || window.webkitAudioContext)(); if (tmbC.state === 'suspended') tmbC.resume(); } catch (e) {} }, true);
  if (navigator.serviceWorker) navigator.serviceWorker.addEventListener('message', function (e) { var d = e.data || {}; releer(); if (!esDueno() || d.tipo !== 'avisoChat') return; if (d.para) callaTimbre(); else if (d.timbra) timbra(); });
  var cEq = null, enPanel = /\/panel\//.test(location.pathname), nCh = enInicio ? 0 : -1;
  /* los chats se abren en la misma ventana: en el Panel, en su pestaña; en las demás herramientas, encima de lo que se esté haciendo */
  function verChats(id) { if (enPanel) window.postMessage({ tipo: 'verChat', id: id || 0 }, location.origin); else chatEquipo(id || 0); }
  function ponChats(n) { if (typeof n !== 'number') return; if (nCh < 0) { nCh = n; return; } var ab = cEq && !cEq.hidden; if (window.acuiChat && acuiChat.aviso) acuiChat.aviso(ab ? 0 : n, n > nCh ? (n === 1 ? 'Te escribieron: 1 chat sin leer' : n + ' chats sin leer') : ''); if (n > nCh && (!ab || !document.hasFocus())) { timbra(); avisaPC(n); } if (!n) callaTimbre(); nCh = n; }
  /* programa de PC: consulta también minimizado o junto al reloj, y en cualquier herramienta */
  function avisaPC(n) { if (!enPC || document.hasFocus()) return; try { var nt = new Notification('🙋 AcuiBoot: te esperan en el chat', { body: n === 1 ? 'Un cliente espera respuesta. Toca aquí para atenderlo.' : n + ' mensajes sin leer. Toca aquí para atenderlos.', icon: base + 'iconos/acuisuite4-192.png', tag: 'acuibootChat', requireInteraction: true }); nt.onclick = function () { window.focus(); nt.close(); verChats(0); }; } catch (e) {} }
  function chatsHay() { if (!(enInicio || enPC) || !esDueno() || (document.hidden && !enPC) || (enPanel && document.hasFocus()) || !navigator.onLine) return; postMsj({ action: 'ping' }).then(function (j) { ponCta(j); ponChats(j.chats); }).catch(function () {}); }
  function cierraEquipo() { if (!cEq) return; cEq.remove(); cEq = null; document.documentElement.style.overflow = ''; if (window.acuiChat && esDueno()) acuiChat.muestra(true); }
  function chatEquipo(id) {
    callaTimbre();
    if (cEq) { var f = cEq.querySelector('iframe'); if (id && f.contentWindow) f.contentWindow.postMessage({ tipo: 'verChat', id: id }, location.origin); return; }
    if (!document.getElementById('cEqCss')) { var st = document.createElement('style'); st.id = 'cEqCss'; st.textContent = '#cEq{position:fixed;right:18px;bottom:18px;width:min(440px,calc(100vw - 36px));height:min(720px,calc(100dvh - 36px));z-index:2147483100;background:#eef3fa;border-radius:20px;overflow:hidden;box-shadow:0 18px 50px rgba(4,20,50,.5);display:flex;flex-direction:column}#cEq.v2{right:0;bottom:0;width:max(50vw,600px);height:100dvh;border-radius:20px 0 0 20px}#cEq.v3{inset:0;width:100%;height:100%;border-radius:0}#cEq .k .vs{display:flex;gap:3px;background:rgba(255,255,255,.13);border-radius:13px;padding:3px}#cEq .k .vs button{width:36px;height:36px;border-radius:10px;background:none}#cEq .k .vs button:hover{background:rgba(255,255,255,.16)}#cEq .k .vs button[aria-pressed=true]{background:#fff;color:#0d4fa8}#cEq .k .vs svg{stroke-width:2}#cEq .k .vs .re{fill:currentColor}#cEq .k{display:flex;align-items:center;gap:8px;padding:10px 12px;color:#fff;background:linear-gradient(135deg,#0a2a5e,#0d4fa8 60%,#0a7ec0);flex:none}#cEq .k b{flex:1;font:700 17px/1.2 Nunito,system-ui,sans-serif}#cEq .k b small{display:block;font-size:13px;font-weight:600}#cEq .k button{width:42px;height:42px;border:0;border-radius:12px;background:rgba(255,255,255,.17);color:#fff;cursor:pointer;display:grid;place-items:center}#cEq .k svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2.3;stroke-linecap:round;stroke-linejoin:round}#cEq iframe{flex:1;border:0;width:100%;min-height:0}@media(max-width:900px){#cEq .k .vs [data-v="2"]{display:none}}@media(max-width:600px){#cEq .k .vs{display:none}#cEq,#cEq.v2,#cEq.v3{inset:0;width:100%;height:100%;border-radius:0}#cEq .k{padding-top:calc(10px + env(safe-area-inset-top))}}'; document.head.appendChild(st); }
    cEq = document.createElement('div'); cEq.id = 'cEq'; cEq.setAttribute('role', 'dialog'); cEq.setAttribute('aria-label', 'Chats de AcuiBoot');
    cEq.innerHTML = '<div class="k"><img src="' + base + 'iconos/suite/acuiboot-cara.png?v=1" width="46" height="46" alt="" style="background:#fff;border-radius:50%;padding:2px"><b>AcuiBoot<small>Contesta a los interesados</small></b><span class="vs" role="group" aria-label="Tamaño de la ventana">' + [['Normal', '<rect x="3" y="4" width="18" height="16" rx="2"/><path class="re" d="M13 11h6v7h-6z"/>'], ['Mitad de la pantalla', '<rect x="3" y="4" width="18" height="16" rx="2"/><path class="re" d="M12 4h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7z"/>'], ['Pantalla completa', '<rect class="re" x="3" y="4" width="18" height="16" rx="2"/>']].map(function (x, i) { return '<button type="button" data-v="' + (i + 1) + '" title="' + x[0] + '" aria-label="' + x[0] + '"><svg viewBox="0 0 24 24">' + x[1] + '</svg></button>'; }).join('') + '</span><button type="button" class="ce" aria-label="Cerrar"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div><iframe title="Chats" src="' + base + 'panel/?t=prospectos&solo=1' + (id ? '&chat=' + id : '') + '"></iframe>';
    document.body.appendChild(cEq); if (window.acuiChat) { acuiChat.aviso(0); acuiChat.muestra(false); } if (innerWidth <= 600) document.documentElement.style.overflow = 'hidden';
    try { var zo = +getComputedStyle(document.body).zoom || 1; if (zo !== 1) cEq.style.zoom = 1 / zo; } catch (e) {} cEq.querySelector('.ce').onclick = cierraEquipo; var vis = function (v) { try { if (v) localStorage.setItem('acuisuite:chatVista', v); v = +localStorage.getItem('acuisuite:chatVista') || 1; } catch (e) { v = v || 1; } if (v === 2 && innerWidth <= 900) v = 1; cEq.classList.toggle('v2', v === 2); cEq.classList.toggle('v3', v === 3); cEq.querySelectorAll('[data-v]').forEach(function (b) { b.setAttribute('aria-pressed', +b.dataset.v === v); }); }; vis(); cEq.querySelector('.vs').onclick = function (e) { var b = e.target.closest('[data-v]'); if (b) vis(+b.dataset.v); };
  }
  if (!enPanel && window.top === window) {
    if (enInicio || enPC) setInterval(chatsHay, 8000); document.addEventListener('visibilitychange', chatsHay);
    window.addEventListener('message', function (e) { if (e.origin === location.origin && (e.data || {}).tipo === 'chatsN') nCh = e.data.n; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && cEq) cierraEquipo(); });
    if (navigator.serviceWorker) navigator.serviceWorker.addEventListener('message', function (e) { var d = e.data || {}; releer(); if (!esDueno()) return; if (d.tipo === 'verChat') chatEquipo(d.id || 0); else if (d.tipo === 'avisoChat' && enInicio) chatsHay(); });
  } else if (enPC && window.top === window) setInterval(chatsHay, 8000);
  if (enPC && !enInicio && window.top === window) setTimeout(chatsHay, 1200);   // la primera consulta solo toma la cuenta: lo nuevo, desde ahí, avisa
  setTimeout(chatInicio, 300); window.addEventListener('storage', function (e) { if (e.key === 'acuisuite:sesion') chatInicio(); }); window.acuiChatInicio = chatInicio;
  chip();
  window.addEventListener('storage', function (e) { if (e.key === 'acuisuite:sesion') chip(); });
  if (!visita) {
    setTimeout(comprobar, 300);
    setInterval(function () { if (!document.hidden) comprobar(); }, 60000);
    window.addEventListener('online', function () { comprobar(); });
    window.addEventListener('offline', function () { nubeEstado('off'); });
  }
  if ('serviceWorker' in navigator && location.protocol === 'https:') {
    navigator.serviceWorker.register(base + 'sw.js' + (VER ? '?v=' + VER : ''), { scope: base }).catch(function (e) { window.acuiSWerr = (e && e.message) || String(e); });
    // con sesión y con internet, deja guardadas todas las herramientas para usarlas sin señal (cada 10 min como mucho)
    window.acuiGuardar = function (ya) {
      var hay = false; try { hay = !!localStorage.getItem('acuisuite:sesion'); } catch (e) {}
      if (!hay || !navigator.onLine) return;
      var t = ''; try { t = localStorage.getItem('acuisuite:guardado') || ''; } catch (e) {}
      var pt = t.split('|'); if (!ya && pt[0] === VER && Date.now() - (+pt[1] || 0) < 600000) return;
      navigator.serviceWorker.ready.then(function (r) {
        if (!r.active) return;
        r.active.postMessage({ tipo: 'guardar', sin: sinHerr() });
        try { localStorage.setItem('acuisuite:guardado', VER + '|' + Date.now()); } catch (e) {}
      }).catch(function () {});
    };
    setTimeout(function () { window.acuiGuardar(false); }, 1500);
    window.addEventListener('online', function () { window.acuiGuardar(true); });
  }
})();
