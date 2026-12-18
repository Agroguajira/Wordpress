/* AcuiSuite · Presupuesto: reconocer textos parecidos (categorías repetidas, letras mal leídas en una imagen, alimento por su proteína y productos que ya tienen link). */
(function () {
  'use strict';
  var norm = function (s) { return String(s == null ? '' : s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim(); };
  /* palabras de los presupuestos del campo: las primeras ganan cuando hay empate */
  var PAL = ('para peces de del con por la el los las y en un una kg proteína bulto bultos alimento balanceado concentrado alevinos alevino tilapia roja nilótica plateada cachama basa bocachico camarón ciclo ciclos estanque estanques siembra cosecha inicio levante engorde preengorde ' +
    'materia prima insumos infraestructura adecuaciones adecuación equipos equipo oficina maquinaria otros transporte transferencia conocimiento construcción instalación instalaciones herramientas servicios personal mano obra gastos costos administración asistencia técnica técnico capacitación capacitaciones ' +
    'geotanque geotanques geomembrana malla mallas gallinera antipájaros polisombra alambre acerado galvanizado púas calibre perfil perfiles acero hierro cerramiento poste postes concreto cemento arena grava gravilla ladrillo bloque varilla teja tejas zinc madera tabla tablas puntilla tornillo tornillos pintura amarre ' +
    'aireador aireadores splash paletas inyector blower difusor manguera mangueras motor motobomba bomba bombas sumergible eléctrica eléctrico planta diésel gasolina solar panel paneles batería inversor tablero control cable breaker tubería tubo tubos codo codos unión válvula válvulas llave registro pegante filtro tanque tanques tapa ' +
    'medidor multiparámetro oxígeno disuelto amonio nitrito nitrato alcalinidad termómetro kit análisis agua calidad balanza gramera báscula red redes atarraya chinchorro nasa canasta canastas canastilla canastillas nevera cava congelador hielo carretilla pala machete guadaña balde ' +
    'cal sal melaza probiótico bicarbonato fertilizante urea abono harina pescado maíz soya aceite vitamina premezcla medicamento desinfectante ' +
    'computador impresora escritorio silla sillas archivador papelería jornal jornales flete fletes viaje acarreo excavación nivelación terreno lote retroexcavadora profesional ingeniero zootecnista operario vigilante auxiliar contador taller talleres material didáctico ' +
    'alta densidad diámetro altura largo ancho metro metros unidad unidades rollo rollos global mes meses grande pequeño doble tipo marca incluye sexado sexados calidad nuevo producto productos mortalidad comercial frontal trasera lateral nacional total general').split(' ');
  var DIC = {}; PAL.forEach(function (p, i) { var k = norm(p); if (!(k in DIC)) DIC[k] = { p: p, i: i }; });
  function dist(a, b, mx) { if (Math.abs(a.length - b.length) > mx) return mx + 1; var p = [], i, j; for (j = 0; j <= b.length; j++) p[j] = j; for (i = 1; i <= a.length; i++) { var d = p[0], m = p[0] = i; for (j = 1; j <= b.length; j++) { var t = p[j]; p[j] = Math.min(p[j] + 1, p[j - 1] + 1, d + (a[i - 1] === b[j - 1] ? 0 : 1)); d = t; if (p[j] < m) m = p[j]; } if (m > mx) return mx + 1; } return p[b.length]; }
  function conocida(w) { w = norm(w); return w in DIC || (/s$/.test(w) && w.slice(0, -1) in DIC) || (/es$/.test(w) && w.slice(0, -2) in DIC); }
  function palabra(w) { var k = norm(w); if (k.length < 4 || conocida(k)) return w; var mx = k.length >= 8 ? 2 : 1, mj = null; for (var q in DIC) { if (q.length < 4 || Math.abs(q.length - k.length) > mx) continue; var d = dist(k, q, mx); if (d <= mx && (!mj || d < mj.d || (d === mj.d && DIC[q].i < mj.i))) mj = { d: d, i: DIC[q].i, p: DIC[q].p }; } if (!mj) return w;
    return w === w.toUpperCase() ? mj.p.toUpperCase() : w.charAt(0) === w.charAt(0).toUpperCase() ? mj.p.charAt(0).toUpperCase() + mj.p.slice(1) : mj.p; }
  /* solo para textos leídos de una imagen */
  function corrige(t) { return String(t).replace(/(\d)\s*[Kk][aqg96](?![a-zñáéíóú])/g, '$1 Kg').replace(/[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+/g, function (w) { return palabra(w); }).replace(/\b(de|para|con|la|el) \1\b/gi, '$1').replace(/\s+/g, ' ').replace(/ \)/g, ')').trim(); }
  function cuentaPar(t) { return (t.match(/\(/g) || []).length === (t.match(/\)/g) || []).length; }

  /* dos nombres son la misma categoría si son iguales, o si se parecen mucho y uno tiene una palabra que no existe (mal leída) */
  function parecido(a, b) { a = norm(a).replace(/[^a-z0-9]/g, ''); b = norm(b).replace(/[^a-z0-9]/g, ''); if (!a || !b) return 0; return 1 - dist(a, b, 99) / Math.max(a.length, b.length); }
  function rara(n) { return norm(n).split(/[^a-z0-9]+/).some(function (w) { return w.length > 2 && !/^\d+$/.test(w) && !conocida(w); }); }
  function mismaCat(a, b) { var pl = function (s) { return norm(s).replace(/([a-z]{3})s\b/g, '$1').replace(/[^a-z0-9]/g, ''); }; if (pl(a) === pl(b)) return !!pl(a); var nu = function (s) { return (norm(s).match(/\d+/g) || []).join(); }; return nu(a) === nu(b) && norm(a).length > 5 && parecido(a, b) >= .72 && (rara(a) !== rara(b)); }

  /* etapa del alimento: por su nombre o por su proteína (45 % inicio, 34 % levante, 30 % pre-engorde, 24 % engorde) */
  var esAlim = function (t) { return /aliment(o|aci)|concentrad|balancead/.test(t); };
  function porNombre(d) { var t = norm(d); return /alevin/.test(t) ? 'alev' : !esAlim(t) ? '' : /pre.?engorde/.test(t) ? 'b2' : /engorde/.test(t) ? 'b3' : /levante/.test(t) ? 'b1' : /inicio|inicia/.test(t) ? 'b0' : ''; }
  function proteina(d) { var t = norm(d); if (!esAlim(t)) return 0; var m = /(\d{2})(?:[.,]\d)?\s*%/.exec(t) || /(?:proteina|pc|pb)\D{0,6}(\d{2})\b/.exec(t) || /\b(\d{2})\s*(?:de )?(?:proteina|pc|pb)\b/.exec(t); m = m ? +m[1] : 0; return m >= 18 && m <= 55 ? m : 0; }
  /* L: descripciones de una misma categoría → etapa de cada una ('' si no se sabe) */
  function etapas(L) { var R = L.map(porNombre), P = L.map(function (d, i) { return R[i] ? 0 : proteina(d); }), V = P.filter(function (p, i) { return p && P.indexOf(p) === i; }).sort(function (a, b) { return b - a; }), us = {}; R.forEach(function (r) { if (r) us[r] = 1; });
    var fija = function (p) { return p >= 40 ? 0 : p >= 31 ? 1 : p >= 27 ? 2 : 3; }, M = {}, solo = !/b/.test(Object.keys(us).join()); if (V.length === 4 && solo) V.forEach(function (p, i) { M[p] = 'b' + i; }); else { var u = -1; V.forEach(function (p) { var e = Math.max(fija(p), u + 1); if (e > 3 || us['b' + e]) return; M[p] = 'b' + e; u = e; }); }
    var ya = {}; return R.map(function (r, i) { if (r) return r; var e = M[P[i]]; if (!e || ya[e]) return ''; ya[e] = 1; return e; }); }

  /* ---------- el mismo producto en otro presupuesto: mismas palabras y mismos números (2 hp no es 1 hp) ---------- */
  var VAC = {}; 'de del la el los las para por con sin y en un una al x a o kg und unidad tipo marca ref referencia bulto incluye'.split(' ').forEach(function (w) { VAC[w] = 1; });
  function clave(d) { var t = norm(d).replace(/(\d)[.,](\d)/g, '$1p$2').replace(/(\d)([a-z])/g, function (m, a, b, i, s) { return b === 'p' && /\d/.test(s.charAt(i + 2)) ? m : a + ' ' + b; }).replace(/([a-z])(\d)/g, function (m, a, b, i, s) { return a === 'p' && i > 0 && /\d/.test(s.charAt(i - 1)) ? m : a + ' ' + b; }).replace(/["”″]/g, ' pulg '), N = [], P = [];
    t.split(/[^a-z0-9]+/).forEach(function (w) { if (!w) return; if (/^\d/.test(w)) N.push(w); else if (!VAC[w] && w.length > 1) { w = w.length > 4 ? w.replace(/(es|s)$/, '') : w; if (P.indexOf(w) < 0) P.push(w); } }); return { n: N.sort().join(' '), p: P }; }
  function igual(a, b) { if (a.n !== b.n || !a.p.length || !b.p.length) return 0; var k = 0, B = b.p.slice(); a.p.forEach(function (w) { var i = B.findIndex(function (q) { return q === w || (w.length > 5 && q.length > 5 && dist(w, q, 1) <= 1); }); if (i >= 0) { k++; B.splice(i, 1); } }); return 2 * k / (a.p.length + b.p.length); }
  /* docs: presupuestos guardados, del más reciente al más viejo */
  function indice(docs) { var I = []; docs.forEach(function (d) { ((d.pres || {}).cats || []).forEach(function (c) { (c.it || []).forEach(function (x) { if (x.url && x.d) I.push({ k: clave(x.d), url: x.url, img: x.img, num: d.num, n: (d.pres || {}).nombre || '' }); }); }); }); return I; }
  function buscar(I, d) { var k = clave(d), mj = null, v = 0; if (!k.p.length || k.p.join('').length < 4) return null; I.forEach(function (x) { var s = igual(k, x.k); if (s >= .75 && s > v) { v = s; mj = x; } }); return mj; }
  window.acuiAyudas = { corrige: corrige, parejo: cuentaPar, conocida: conocida, mismaCat: mismaCat, rara: rara, etapas: etapas, proteina: proteina, clave: clave, igual: function (a, b) { return igual(clave(a), clave(b)); }, indice: indice, buscar: buscar, norm: norm };
})();
