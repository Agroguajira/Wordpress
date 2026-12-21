/* AcuiSuite · funciona sin internet: guarda una copia de la suite y de las herramientas en el equipo.
   Siempre intenta traer la versión más nueva; si no hay señal (o tarda mucho), usa la copia.
   Nunca guarda la carpeta api/ ni el instalador .apk. */
const VERSION = '1.5.109';
const CACHE = 'acuisuite-' + VERSION;
const FUENTES = 'acuisuite-fuentes';            // letras de Google que usan Volumen y Presupuesto
const BASE = new URL('./', self.location).href;
const PUBLICOS = ['./', 'index.html', 'manifest.webmanifest', 'inicio.js?v=' + VERSION, 'comun/chat.js?v=' + VERSION, 'respaldo.js?v=' + VERSION, 'vistaprevia.js?v=' + VERSION, 'novedades.json',
  'iconos/acuisuite4-192.png', 'iconos/acuisuite4-512.png', 'iconos/acuisuite4-180.png', 'iconos/acuisuite4-maskable-512.png', 'iconos/acuisuite4-32.png',
  'iconos/acuivisita.png', 'iconos/acuifeed.png', 'iconos/acuiagua.png', 'iconos/acuiform.png', 'iconos/acuivol.png', 'iconos/acuiproyeccion.png',
  'fuentes/nunito-normal.woff2', 'fuentes/nunito-italic.woff2', 'iconos/suite/acuisuite-logo.png', 'iconos/suite/acceso2.jpg',
  'iconos/suite/presupuesto.png', 'iconos/suite/visita.png', 'iconos/suite/feed.png', 'iconos/suite/volumen.png', 'iconos/suite/agua.png', 'iconos/suite/formula.png',
  'iconos/estanques/circ-geo.webp', 'iconos/estanques/circ-conc.webp', 'iconos/estanques/rect-geo.webp', 'iconos/estanques/rect-conc.webp', 'iconos/estanques/art-geo.webp', 'iconos/estanques/art-conc.webp', 'iconos/estanques/art-tierra.webp', 'comun/estanques.js?v=' + VERSION, 'comun/lugares.js?v=' + VERSION,
  'iconos/peces/roja.webp', 'iconos/peces/nilotica.webp', 'iconos/peces/cachama.webp', 'iconos/peces/basa.webp', 'iconos/suite/agroguajira.png', 'iconos/suite/agroguajira.png?v=3', 'iconos/suite/familia.png', 'iconos/suite/acuiboot.png?v=1', 'iconos/suite/acuiboot-cara.png?v=1', 'iconos/suite/silueta.png?v=2', 'iconos/suite/estanque-geomembrana.jpg', 'iconos/banderas.webp?v=1', 'iconos/aviso.png', 'comun/paises.js?v=' + VERSION];
// las herramientas solo se entregan a quien ya entró: se guardan cuando hay sesión
const HERRAMIENTAS = ['acuivisita/', 'acuifeed/', 'acuiagua/', 'acuiform/', 'acuivol/', 'acuipresupuesto/', 'acuiproyeccion/', 'panel/', 'acuipresupuesto/exceljs.min.js', 'acuipresupuesto/ayudas.js?v=' + VERSION, 'acuipresupuesto/importar.js?v=' + VERSION, 'acuipresupuesto/gantt.js?v=' + VERSION, 'acuipresupuesto/juntos.js?v=' + VERSION, 'comun/ocr/tabla.js?v=' + VERSION, 'comun/jspdf.js?v=' + VERSION, 'comun/encabezado.js?v=' + VERSION, 'comun/vistas.js?v=' + VERSION, 'comun/fichas.js?v=' + VERSION, ...['od','ph','temp','alc','amonio','nitrito','nitrato','tds','secchi'].map(k => 'iconos/parametros/' + k + '.webp?v=' + VERSION), 'comun/prospectos.js?v=' + VERSION, 'comun/registro.js?v=' + VERSION, 'comun/chatajustes.js?v=' + VERSION, 'comun/manual.js?v=' + VERSION, 'comun/manual/comun.js?v=' + VERSION, 'comun/manual/inicio.js?v=' + VERSION, 'comun/manual/presupuesto.js?v=' + VERSION, 'comun/manual/visita.js?v=' + VERSION, 'comun/manual/feed.js?v=' + VERSION, 'comun/manual/vol.js?v=' + VERSION, 'comun/manual/agua.js?v=' + VERSION, 'comun/manual/form.js?v=' + VERSION, 'comun/manual/panel.js?v=' + VERSION, 'comun/pdfjs/pdf.min.js', 'comun/pdfjs/pdf.worker.min.js'];

function bien(r) { return r && r.ok && !r.redirected && r.type === 'basic'; }
async function guardarLista(lista) {
  const c = await caches.open(CACHE);
  let n = 0;
  await Promise.all(lista.map(a => fetch(new Request(new URL(a, BASE).href, { credentials: 'same-origin', cache: 'no-store' }))
    .then(async r => { if (bien(r)) { await c.put(new URL(a, BASE).href, r); n++; } }).catch(() => {})));
  return n;
}
// busca la copia sin tener en cuenta ?v=… ni ?entrar=…
function copia(req) { return caches.match(req, { ignoreSearch: true, cacheName: CACHE }).then(r => r || caches.match(req, { ignoreSearch: true })); }
// si la red no responde en unos segundos (señal débil), usa la copia
function red(req, ms) {
  // siempre pregunta al servidor si el archivo cambió (sin usar la memoria del navegador), salvo los que llevan ?v= (cambian de nombre con cada versión)
  let r2 = req;
  try { if (!/[?&]v=/.test(req.url)) r2 = new Request(req, { cache: 'no-cache' }); } catch (e) {}
  return new Promise((ok, mal) => {
    const t = setTimeout(() => mal(new Error('lento')), ms);
    fetch(r2).then(r => { clearTimeout(t); ok(r); }, e => { clearTimeout(t); mal(e); });
  });
}
function sinCopia(u) {
  const html = `<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>AcuiSuite · Sin internet</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0b2554;color:#fff;font:16px system-ui,sans-serif;text-align:center;padding:24px;box-sizing:border-box}
div{max-width:420px}h1{font-size:22px;margin:0 0 10px}p{opacity:.85;line-height:1.5}a{display:inline-block;margin-top:14px;background:#1e88e5;color:#fff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:700}</style>
<div><h1>Esta herramienta aún no está lista sin internet</h1><p>Tus datos no se pierden. Para usarla sin señal: conéctate a internet, entra con tu usuario, toca la nube (arriba a la derecha) y espera que <b>Conectado al servidor</b> y <b>Modo sin internet</b> queden en verde.</p><a href="${BASE}">Volver a AcuiSuite</a></div></html>`;
  return new Response(html, { status: 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

self.addEventListener('install', e => {
  // la versión nueva entra de una vez: no espera a que se cierre la app ni a bajar todas las herramientas
  // (con señal débil eso tardaba minutos y la tablet seguía con la versión vieja); las herramientas se guardan después con el mensaje 'guardar'
  self.skipWaiting();
  e.waitUntil(guardarLista(PUBLICOS));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE && k !== FUENTES && k.startsWith('acuisuite')).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
// la pantalla de inicio avisa cuando hay sesión (guardar) o cuando la persona sale (borrar)
self.addEventListener('message', e => {
  const d = e.data || {}, si = a => !(Array.isArray(d.sin) && d.sin.some(x => a.startsWith(x)));   // d.sin: herramientas que el nivel de la persona no abre
  if (d.tipo === 'guardar') e.waitUntil(guardarLista(PUBLICOS.concat(HERRAMIENTAS.filter(si))).then(async () => {
    // lista para trabajar sin internet = la suite y las 6 herramientas están guardadas
    const c = await caches.open(CACHE);
    const L = ['./'].concat(HERRAMIENTAS.slice(0, 6).filter(si));
    let ok = await Promise.all(L.map(a => c.match(new URL(a, BASE).href).then(r => !!r)));
    // 1.5.105: lo que no bajó se intenta otra vez (señal débil) y se avisa qué falta, para que la nube muestre el % real
    if (ok.some(x => !x)) { await guardarLista(L.filter((a, k) => !ok[k])); ok = await Promise.all(L.map(a => c.match(new URL(a, BASE).href).then(r => !!r))); }
    const faltan = L.filter((a, k) => !ok[k]);
    if (e.source) e.source.postMessage({ tipo: 'guardado', listo: faltan.length === 0, total: L.length, faltan: faltan });
  }));
  if (d.tipo === 'estado') e.waitUntil(caches.open(CACHE).then(async c => {
    const L = ['./'].concat(HERRAMIENTAS.slice(0, 6).filter(si));
    const ok = await Promise.all(L.map(a => c.match(new URL(a, BASE).href).then(r => !!r)));
    if (e.source) e.source.postMessage({ tipo: 'estado', version: VERSION, total: L.length, faltan: L.filter((a, k) => !ok[k]) });
  }));
  if (d.tipo === 'borrar') e.waitUntil(caches.open(CACHE).then(c => Promise.all(HERRAMIENTAS.map(a => c.delete(new URL(a, BASE).href)))));
});
/* ---------- avisos (notificaciones) aunque AcuiSuite esté cerrada ---------- */
self.addEventListener('push', e => {
  let m = {}; try { m = e.data ? e.data.json() : {}; } catch (x) {}
  const chat = m.k === 'chat', fin = m.k === 'chatOk';   // un interesado escribe en el chat: suena más y queda en la pantalla hasta que alguien lo atienda
  e.waitUntil(self.registration.showNotification(m.t || 'AcuiSuite', {
    body: m.c || 'Tienes un mensaje nuevo.', icon: new URL('iconos/acuisuite4-192.png', BASE).href, badge: new URL('iconos/aviso.png', BASE).href,
    tag: 'acuisuite-' + (m.id || 'mensaje'), renotify: !fin, silent: fin, requireInteraction: chat, lang: 'es', ...(fin ? {} : { vibrate: chat ? [600, 150, 600, 150, 600, 150, 600, 150, 1000] : [180, 90, 180] }),
    ...(chat ? { actions: [{ action: 'abrir', title: 'Responder' }] } : {}), data: { u: m.u || '' }
  }).then(() => self.clients.matchAll({ type: 'window', includeUncontrolled: true })).then(L => { const v = L.find(c => c.focused) || L.find(c => c.visibilityState === 'visible') || L[0]; L.forEach(c => c.postMessage({ tipo: chat || fin ? 'avisoChat' : 'avisoNuevo', timbra: chat && c === v, para: fin })); }));
});
self.addEventListener('notificationclick', e => {
  e.notification.close();
  const u = (e.notification.data || {}).u || '';
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async L => {
    if (/^panel\/\?t=prospectos/.test(u)) {   // chat: si el Panel está abierto se muestra ahí; si no, se abre
      const pz = L.find(x => new URL(x.url).pathname.endsWith('/panel/'));
      if (pz) { try { await pz.focus(); } catch (x) {} pz.postMessage({ tipo: 'verChat', id: +(/chat=(\d+)/.exec(u) || [])[1] || 0 }); return; }
      const id = +(/chat=(\d+)/.exec(u) || [])[1] || 0, ba = new URL(BASE).pathname, ini = L.find(x => { const r = new URL(x.url).pathname; return r === ba || r === ba + 'index.html'; });
      if (ini) { try { await ini.focus(); } catch (x) {} ini.postMessage({ tipo: 'verChat', id }); return; }
      // en otra herramienta: el chat se muestra encima, en la misma ventana, sin recargar lo que se esté haciendo
      const ot = L.find(x => x.focused) || L.find(x => x.visibilityState === 'visible') || L[0];
      if (ot && ot.url.startsWith(BASE)) { try { await ot.focus(); } catch (x) {} ot.postMessage({ tipo: 'verChat', id }); return; }
      return self.clients.openWindow(new URL('./?chat=' + id, BASE).href);   // se contesta desde la página de inicio, sin entrar al Panel
    }
    const c = L.find(x => x.visibilityState === 'visible') || L[0];
    // con AcuiSuite abierta se muestra el mensaje ahí mismo, sin recargar lo que se esté haciendo
    if (c) { try { await c.focus(); } catch (x) {} if (u) c.postMessage({ tipo: 'verMensajes' }); return; }
    return self.clients.openWindow(new URL(u || './', BASE).href);
  }));
});
self.addEventListener('fetch', e => {
  const req = e.request, u = new URL(req.url);
  if (req.method !== 'GET') return;
  // letras de Google: primero la copia
  if (u.hostname === 'fonts.googleapis.com' || u.hostname === 'fonts.gstatic.com') {
    e.respondWith(caches.open(FUENTES).then(c => c.match(req).then(r => r || fetch(req).then(n => { if (n.ok || n.type === 'opaque') c.put(req, n.clone()); return n; }))).catch(() => new Response('', { status: 503 })));
    return;
  }
  if (u.origin !== location.origin || u.pathname.includes('/api/') || u.pathname.endsWith('.apk') || u.pathname.endsWith('/app.json')) return;
  const pagina = req.mode === 'navigate';
  e.respondWith((async () => {
    // sin internet: la copia guardada se entrega de una vez (antes esperaba a que la red fallara y se veía la pantalla vacía)
    if (self.navigator && self.navigator.onLine === false) {
      const r0 = (await copia(req)) || (pagina && (u.href.split(/[?#]/)[0] === BASE || u.pathname.endsWith('/index.html')) ? await copia(BASE) : null);
      if (r0) return r0;
    }
    // con copia guardada no se espera tanto a una red lenta
    const hay = pagina ? !!(await copia(req)) : false;
    return red(req, pagina ? (hay ? 3000 : 6000) : 8000).then(r => {
      if (bien(r)) { const c2 = r.clone(); caches.open(CACHE).then(c => c.put(req, c2)); }
      return r;
    }).catch(async () => {
      const r = await copia(req);
      if (r) return r;
      if (!pagina) return new Response('', { status: 503, statusText: 'Sin conexión' });
      if (u.href.split(/[?#]/)[0] === BASE || u.pathname.endsWith('/index.html')) return (await copia(BASE)) || sinCopia(u);
      return sinCopia(u);
    });
  })());
});
