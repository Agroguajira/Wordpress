/* AcuiSuite 1.5.100 · Cuadro de cada parámetro (diseño del usuario): borde azul, franja del título,
   ícono a la izquierda, línea, estado → unidad → valor a la derecha, barra rojo-naranja-verde-naranja-rojo
   y leyenda Óptimo / Aceptable. Lo usan Monitoreo (Evaluar, Seguimiento) y Visita.
   © AcuiSuite 2026 · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados. */
(function(){
  if (window.acuiFicha) return;
  var base = (function(){ var s = document.currentScript && document.currentScript.src || ''; return s ? s.replace(/comun\/fichas\.js.*$/, '') : '../'; })();
  var V = ((document.currentScript && document.currentScript.src || '').match(/[?&]v=([^&#]+)/) || [0, '1'])[1];
  var ICO = {od:1, ph:1, temp:1, alc:1, amonio:1, nitrito:1, nitrato:1, tds:1, secchi:1, ce:1, sal:1, h2s:1};
  /* orden del usuario: OD, pH, Temperatura y después los demás */
  var ORDEN = ['od','ph','temp','alc','amonio','nitrito','nitrato','h2s','tds','floc','secchi','ce','sal'];
  function icono(k){ return ICO[k] ? base + 'iconos/parametros/' + k + '.webp?v=' + V : ''; }
  /* dibujos para los parámetros que aún no tienen ícono del usuario (los mismos de Monitoreo) */
  var DIB = {"sal": "<svg viewBox=\"0 0 90 90\"><defs><radialGradient id=\"agSa\" cx=\".5\" cy=\".55\" r=\".6\"><stop offset=\"0\" stop-color=\"#5fb4ea\"/><stop offset=\".7\" stop-color=\"#9fd3f3\"/><stop offset=\"1\" stop-color=\"#e9f6fe\" stop-opacity=\"0\"/></radialGradient><linearGradient id=\"agSm\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\"><stop offset=\"0\" stop-color=\"#ffffff\"/><stop offset=\".6\" stop-color=\"#f1f6fa\"/><stop offset=\"1\" stop-color=\"#c9d9e6\"/></linearGradient></defs><ellipse cx=\"45\" cy=\"70\" rx=\"45\" ry=\"22\" fill=\"url(#agSa)\"/><ellipse cx=\"45\" cy=\"77\" rx=\"32\" ry=\"6\" fill=\"#a9d4ef\" opacity=\".6\"/><path d=\"M14 76c6-10 12-16 18-24 5-7 9-14 13-18 4 4 8 11 13 18 6 8 12 14 18 24-10 4-52 4-62 0z\" fill=\"url(#agSm)\" stroke=\"#7fa6c4\" stroke-width=\"1.5\"/><path d=\"M45 34c4 4 8 11 13 18 6 8 12 14 18 24-6 2-14 3-20 3 2-12-3-30-11-45z\" fill=\"#bcd2e3\" opacity=\".8\"/><g fill=\"#9fbad0\"><circle cx=\"32.9\" cy=\"48.9\" r=\"1.3\"/><circle cx=\"64.2\" cy=\"68.4\" r=\"1.6\"/><circle cx=\"32.2\" cy=\"61.0\" r=\"1.1\"/><circle cx=\"64.7\" cy=\"69.2\" r=\"1.6\"/><circle cx=\"58.8\" cy=\"51.4\" r=\"1.2\"/><circle cx=\"50.8\" cy=\"66.5\" r=\"1.7\"/><circle cx=\"52.9\" cy=\"60.2\" r=\"1.1\"/><circle cx=\"43.8\" cy=\"48.5\" r=\"1.7\"/><circle cx=\"61.8\" cy=\"61.3\" r=\"1.2\"/><circle cx=\"63.8\" cy=\"62.0\" r=\"1.7\"/><circle cx=\"61.0\" cy=\"60.2\" r=\"1.3\"/><circle cx=\"49.5\" cy=\"58.1\" r=\"1.0\"/><circle cx=\"36.0\" cy=\"68.8\" r=\"0.9\"/><circle cx=\"24.1\" cy=\"63.5\" r=\"1.2\"/><circle cx=\"46.6\" cy=\"59.2\" r=\"1.2\"/><circle cx=\"31.3\" cy=\"63.7\" r=\"1.1\"/><circle cx=\"38.4\" cy=\"66.9\" r=\"1.2\"/><circle cx=\"47.7\" cy=\"71.3\" r=\"1.0\"/><circle cx=\"50.3\" cy=\"52.6\" r=\"1.2\"/><circle cx=\"30.2\" cy=\"58.9\" r=\"0.9\"/><circle cx=\"54.1\" cy=\"71.1\" r=\"1.8\"/></g><g fill=\"#fff\" stroke=\"#6f97b6\" stroke-width=\"1\"><path d=\"M12 72l3-2.5 3 2.5-3 2.5z\"/><path d=\"M18 78l3-2.5 3 2.5-3 2.5z\"/><path d=\"M70 74l3-2.5 3 2.5-3 2.5z\"/><path d=\"M76 68l3-2.5 3 2.5-3 2.5z\"/><path d=\"M8 80l3-2.5 3 2.5-3 2.5z\"/><path d=\"M80 79l3-2.5 3 2.5-3 2.5z\"/><path d=\"M26 82l3-2.5 3 2.5-3 2.5z\"/><path d=\"M62 82l3-2.5 3 2.5-3 2.5z\"/></g></svg>", "ce": "<svg viewBox=\"0 0 90 90\"><ellipse cx=\"45\" cy=\"80\" rx=\"30\" ry=\"6\" fill=\"#9fd3f3\"/><rect x=\"28\" y=\"6\" width=\"34\" height=\"42\" rx=\"7\" fill=\"#24577a\"/><rect x=\"33\" y=\"11\" width=\"24\" height=\"15\" rx=\"3\" fill=\"#ffe58a\"/><path d=\"M47 12l-6 8h5l-3 6 8-9h-5z\" fill=\"#e0a100\"/><rect x=\"40\" y=\"48\" width=\"4\" height=\"28\" fill=\"#5f6b75\"/><rect x=\"46\" y=\"48\" width=\"4\" height=\"28\" fill=\"#5f6b75\"/><circle cx=\"38\" cy=\"36\" r=\"3\" fill=\"#7fb0cf\"/><circle cx=\"52\" cy=\"36\" r=\"3\" fill=\"#7fb0cf\"/></svg>"};
  function img(k){ var u = icono(k); return u ? '<img src="' + u + '" alt="" loading="lazy" decoding="async">' : (DIB[k] || ''); }
  /* barra fundida: rojo, naranja, verde, naranja, rojo, según los rangos (en % de la escala) */
  function barra(aL, aR, oL, oR){
    var f = 3, R = '#e3211b', N = '#ff9d0a', G = '#16b21a', st = [];
    function c(col, p){ st.push(col + ' ' + Math.max(0, Math.min(100, p)).toFixed(1) + '%'); }
    c(R, 0);
    if (aL > 0.5){ c(R, aL - f); c(N, aL + f); } else c(N, 0);
    if (oL - aL > 0.5){ c(N, oL - f); c(G, oL + f); } else c(G, oL);
    if (aR - oR > 0.5){ c(G, oR - f); c(N, oR + f); } else c(G, oR);
    if (100 - aR > 0.5){ c(N, aR - f); c(R, aR + f); c(R, 100); } else c(N, 100);
    return 'linear-gradient(90deg,' + st.join(',') + ')';
  }
  var css = [
    '.pc.nv.fichaP{display:block;padding:0;overflow:hidden;background:var(--card,#fff);border:2.5px solid #3d91dc!important;border-radius:20px!important;box-shadow:0 6px 18px rgba(10,60,110,.10)}',
    '.pc.nv.fichaP .hd2{background:linear-gradient(180deg,#e3f1fc,#d3e9fa)!important;border-bottom:1.5px solid #c3def4!important;padding:8px 14px!important;color:#0b2650}',
    '.pc.nv.fichaP .hd2{text-align:left}',
    '.pc.nv.fichaP .hd2 b{font-size:16px!important;font-weight:700;color:#0b2650}',
    '.pc.nv.fichaP .bd2{display:grid!important;grid-template-columns:minmax(0,1fr) minmax(0,1fr)!important;gap:8px 0!important;align-items:center;padding:10px 14px!important}',
    '.pc.nv.fichaP .cl2{display:contents!important}',
    '.pc.nv.fichaP .il2{display:grid!important;place-items:center;justify-self:center;margin:0;width:104px!important;height:104px!important;background:none!important;border-radius:0}',
    '.pc.nv.fichaP .il2 img{width:100%;height:100%;object-fit:contain}',
    '.pc.nv.fichaP .il2 svg{width:84px!important;height:84px!important}',
    '.pc.nv.fichaP .r1{display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center;justify-self:start;gap:4px!important;width:150px;box-sizing:border-box;padding-left:14px!important;border-left:1.5px solid #b9d7f0;min-height:96px;flex-wrap:nowrap!important}',
    '.pc.nv.fichaP .r1 .bdg{margin:0;min-width:118px;justify-content:center;font-size:14px;padding:4px 14px;display:inline-flex;align-items:center;gap:5px;border-radius:999px;font-weight:700;white-space:nowrap}',
    '.pc.nv.fichaP .bdg svg{width:18px;height:18px}',
    '.pc.nv.fichaP .bdg.ok{background:#c9efd5;color:#0f6b31}.pc.nv.fichaP .bdg.ok svg{color:#1e9a4a}',
    '.pc.nv.fichaP .bdg.warn{background:#ffe27a;color:#6b4a00}.pc.nv.fichaP .bdg.warn svg{color:#e09b00}',
    '.pc.nv.fichaP .bdg.bad{background:#e3322b;color:#fff}.pc.nv.fichaP .bdg.bad svg{color:#fff;--mk:#e3322b}',
    '.pc.nv.fichaP .bdg.na{background:#e3e9ee;color:#3d4f5c}.pc.nv.fichaP .bdg.na svg{color:#6d7f8c}',
    '.pc.nv.fichaP .vb{display:flex!important;flex-direction:column-reverse!important;align-items:center!important;gap:2px!important}',
    '.pc.nv.fichaP .vb .un{font-size:14px!important;font-weight:700;color:#0b2650;min-width:0!important;text-align:center}',
    '.pc.nv.fichaP .spin{display:flex;align-items:stretch;height:42px!important;border:1.5px solid #7fb3e0!important;border-radius:10px!important;background:#f5f9fd;overflow:hidden;flex:none}',
    '.pc.nv.fichaP .spin:focus-within{box-shadow:0 0 0 3px rgba(0,166,201,.2)}',
    '.pc.nv.fichaP .spin input{width:84px!important;border:0;background:none;outline:none;text-align:center;font:inherit;font-size:20px!important;font-weight:700;color:#0a2a4a;padding:0 4px;font-variant-numeric:tabular-nums}',
    '.pc.nv.fichaP .spin .ar{display:flex;flex-direction:column;border-left:1.5px solid #d3dfe8;width:28px}',
    '.pc.nv.fichaP .spin .ar button{flex:1;border:0;background:none;color:#0a4c9a;cursor:pointer;display:grid;place-items:center;padding:0;touch-action:manipulation}',
    '.pc.nv.fichaP .spin .ar svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.6;stroke-linecap:round;stroke-linejoin:round}',
    '.pc.nv.fichaP .bar2{grid-column:1/-1!important;position:relative;height:14px!important;margin:4px 0 0!important;border-radius:999px!important}',
    '.pc.nv.fichaP .bar2 .za,.pc.nv.fichaP .bar2 .zo{display:none!important}',
    '.pc.nv.fichaP .bar2 .mk{position:absolute;top:50%;width:20px;height:20px;margin:-10px 0 0 -10px;border-radius:50%;background:#fff;border:4px solid var(--st,#1e9a4a);box-shadow:0 2px 6px rgba(0,0,0,.3);transition:left .4s cubic-bezier(.3,1.3,.5,1)}',
    '.pc.nv.fichaP .bar2 .mk[hidden]{display:none}',
    '.pc.nv.fichaP .tk{grid-column:1/-1!important;position:relative;height:16px;font-size:12px;color:#1d3445}',
    '.pc.nv.fichaP .tk span{position:absolute;transform:translateX(-50%);white-space:nowrap}.pc.nv.fichaP .tk span.l{transform:none}.pc.nv.fichaP .tk span.r{transform:translateX(-100%)}',
    '.pc.nv.fichaP .lg2{grid-column:1/-1!important;display:flex;flex-wrap:wrap;justify-content:space-between;gap:2px 10px;font-size:12.5px;color:#1d3445}',
    '.pc.nv.fichaP .lg2>span{white-space:nowrap}.pc.nv.fichaP .lg2 b{color:#0a2a4a}',
    '.pc.nv.fichaP .lg2 span::before{content:"";display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:5px;vertical-align:-1px}',
    '.pc.nv.fichaP .lg2 .o::before{background:#16b21a!important}.pc.nv.fichaP .lg2 .a::before{background:#ff9d0a!important}',
    '.pc.nv.fichaP .nt{grid-column:1/-1!important}',
    '[data-theme="dark"] .pc.nv.fichaP{background:var(--card,#132433)}',
    '[data-theme="dark"] .pc.nv.fichaP .hd2{background:#1b3550!important;border-color:#2a4e70!important}',
    '[data-theme="dark"] .pc.nv.fichaP .hd2 b,[data-theme="dark"] .pc.nv.fichaP .vb .un,[data-theme="dark"] .pc.nv.fichaP .lg2 b,[data-theme="dark"] .pc.nv.fichaP .spin input{color:#e8f2fb}',
    '[data-theme="dark"] .pc.nv.fichaP .tk,[data-theme="dark"] .pc.nv.fichaP .lg2{color:#b8c7d2}',
    '[data-theme="dark"] .pc.nv.fichaP .spin{background:#0f1d29;border-color:#3d6f99!important}',
    '[data-theme="dark"] .pc.nv.fichaP .spin .ar{border-color:#2a4e70}[data-theme="dark"] .pc.nv.fichaP .spin .ar button{color:#7cc0ff}',
    '[data-theme="dark"] .pc.nv.fichaP .bdg.na{background:#22333f;color:#b8c7d2}',
    '[data-theme="dark"] .pc.nv.fichaP .r1{border-color:#2a4e70}',
    '@media(max-width:480px){.pc.nv.fichaP .il2{width:84px!important;height:84px!important}.pc.nv.fichaP .r1{width:140px;padding-left:10px!important}}',
    '.pc.nv.fichaP{container-type:inline-size}',
    '@container (max-width:340px){.pc.nv.fichaP .bd2{padding:8px 10px!important}.pc.nv.fichaP .il2{width:86px!important;height:86px!important}.pc.nv.fichaP .il2 svg{width:64px!important;height:64px!important}.pc.nv.fichaP .r1{width:124px;padding-left:10px!important;min-height:84px}.pc.nv.fichaP .r1 .bdg{min-width:100px;font-size:13px;padding:3px 10px}.pc.nv.fichaP .bdg svg{width:16px;height:16px}.pc.nv.fichaP .spin{height:38px!important}.pc.nv.fichaP .spin input{width:62px!important;font-size:18px!important}.pc.nv.fichaP .spin .ar{width:24px}.pc.nv.fichaP .hd2{padding:7px 12px!important}.pc.nv.fichaP .hd2 b{font-size:15px!important}.pc.nv.fichaP .lg2{font-size:11.5px;flex-direction:column;align-items:flex-start}.pc.nv.fichaP .tk{font-size:11px}}',
    '@container (max-width:270px){.pc.nv.fichaP .il2{width:58px!important;height:58px!important}.pc.nv.fichaP .r1{width:112px;padding-left:8px!important}.pc.nv.fichaP .r1 .bdg{min-width:92px;font-size:12px;padding:3px 8px}.pc.nv.fichaP .spin input{width:54px!important}}',
    '@media print{.pc.nv.fichaP .il2{display:none!important}.pc.nv.fichaP .bd2{grid-template-columns:1fr!important}.pc.nv.fichaP .r1{justify-self:center;border:0}}',
    /* Seguimiento: ícono pequeño junto al nombre de cada medidor */
    '.nmP{display:inline-flex;align-items:center;min-width:0}',
    '.icoP{width:30px;height:30px;object-fit:contain;flex:none;vertical-align:middle;margin-right:6px}',
    /* Parámetros opcionales (Disco Secchi): botón para agregarlos y para quitarlos */
    '.fichaAdd{grid-column:1/-1;justify-self:start;display:inline-flex;align-items:center;gap:8px;border:2px dashed #3d91dc;background:#f3f9fe;color:#0b4f96;border-radius:14px;padding:9px 16px;font:inherit;font-size:14.5px;font-weight:700;cursor:pointer}',
    '.fichaAdd:hover{background:#e3f1fc}.fichaAdd b{font-size:19px;line-height:1}',
    '.pc.nv.fichaP .hd2{display:flex;align-items:center;justify-content:space-between;gap:8px}',
    '.fichaQuit{border:0;background:none;color:#0b4f96;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;padding:2px 4px;border-radius:6px;white-space:nowrap}.fichaQuit:hover{background:#cfe5f8}',
    '[data-theme="dark"] .fichaAdd{background:#132433;color:#7cc0ff;border-color:#3d6f99}[data-theme="dark"] .fichaQuit{color:#7cc0ff}',
    '@media print{.fichaAdd,.fichaQuit{display:none!important}}'
  ].join('\n');
  function ponCss(){ if (document.getElementById('acuiFichaCss')) return; var s = document.createElement('style'); s.id = 'acuiFichaCss'; s.textContent = css; (document.head || document.documentElement).appendChild(s); }
  ponCss();
  /* Opcionales: no salen en la fila salvo que el productor los agregue (se recuerda en este equipo)
     o que el registro ya tenga un valor guardado. */
  var EXTRA = {secchi: 'Disco Secchi', ce: 'Conductividad eléctrica', sal: 'Salinidad'};
  function llaveX(k){ return 'acuisuite:fichaExtra:' + k; }
  function pedido(k){ try { return localStorage.getItem(llaveX(k)) === '1'; } catch (e) { return false; } }
  function tiene(v){ return v != null && v !== '' && !(typeof v === 'number' && isNaN(v)); }
  function ver(k, v){ return !(k in EXTRA) || tiene(v) || pedido(k); }
  function quitar(k, v){ return (k in EXTRA) && !tiene(v) ? '<button type="button" class="fichaQuit" data-fquit="' + k + '" title="Quitar ' + EXTRA[k] + ' de la fila">✕ Quitar</button>' : ''; }
  function agregar(L){ return (L || []).map(function(k){ return '<button type="button" class="fichaAdd" data-fadd="' + k + '"><b>+</b> Agregar ' + EXTRA[k] + '</button>'; }).join(''); }
  document.addEventListener('click', function(e){
    var b = e.target.closest && e.target.closest('[data-fadd],[data-fquit]'); if (!b) return;
    var k = b.dataset.fadd || b.dataset.fquit;
    try { if (b.dataset.fadd) localStorage.setItem(llaveX(k), '1'); else localStorage.removeItem(llaveX(k)); } catch (x) {}
    document.dispatchEvent(new CustomEvent('acuiFichaExtra', {detail: {k: k, ver: !!b.dataset.fadd}}));
  });
  window.acuiFicha = {icono: icono, img: img, barra: barra, orden: ORDEN, ver: ver, quitar: quitar, agregar: agregar, extra: EXTRA};
})();
