/* AcuiSuite 1.5.60 · celular con bandera e indicativo en el mismo campo (cuentas de clientes, equipo de trabajo y Mi perfil).
   Uso: AcuiTel.html('whatsapp', '+57 3001234567')  →  texto HTML;  AcuiTel.activar(caja);  AcuiTel.leer(caja, 'whatsapp') → {iso, pais, cod, tel:'+57 3001234567'}
   Banderas: flag-icons (licencia MIT), en iconos/banderas.webp con el mismo orden de la lista. */
(function () {
  if (window.AcuiTel) return;
  var P = 'AF;Afganistán;93|AL;Albania;355|DE;Alemania;49|AD;Andorra;376|AO;Angola;244|AI;Anguila;1|AG;Antigua y Barbuda;1|SA;Arabia Saudí;966|DZ;Argelia;213|AR;Argentina;54|AM;Armenia;374|AW;Aruba;297|AU;Australia;61|AT;Austria;43|AZ;Azerbaiyán;994|BS;Bahamas;1|BD;Bangladés;880|BB;Barbados;1|BH;Baréin;973|BE;Bélgica;32|BZ;Belice;501|BJ;Benín;229|BM;Bermudas;1|BY;Bielorrusia;375|BO;Bolivia;591|BA;Bosnia y Herzegovina;387|BW;Botsuana;267|BR;Brasil;55|BN;Brunéi;673|BG;Bulgaria;359|BF;Burkina Faso;226|BI;Burundi;257|BT;Bután;975|CV;Cabo Verde;238|KH;Camboya;855|CM;Camerún;237|CA;Canadá;1|BQ;Caribe neerlandés;599|QA;Catar;974|TD;Chad;235|CZ;Chequia;420|CL;Chile;56|CN;China;86|CY;Chipre;357|VA;Ciudad del Vaticano;39|CO;Colombia;57|KM;Comoras;269|CG;Congo;242|KP;Corea del Norte;850|KR;Corea del Sur;82|CR;Costa Rica;506|CI;Côte d’Ivoire;225|HR;Croacia;385|CU;Cuba;53|CW;Curazao;599|DK;Dinamarca;45|DM;Dominica;1|EC;Ecuador;593|EG;Egipto;20|SV;El Salvador;503|AE;Emiratos Árabes Unidos;971|ER;Eritrea;291|SK;Eslovaquia;421|SI;Eslovenia;386|ES;España;34|US;Estados Unidos;1|EE;Estonia;372|SZ;Esuatini;268|ET;Etiopía;251|PH;Filipinas;63|FI;Finlandia;358|FJ;Fiyi;679|FR;Francia;33|GA;Gabón;241|GM;Gambia;220|GE;Georgia;995|GH;Ghana;233|GI;Gibraltar;350|GD;Granada;1|GR;Grecia;30|GL;Groenlandia;299|GP;Guadalupe;590|GU;Guam;1|GT;Guatemala;502|GF;Guayana Francesa;594|GG;Guernesey;44|GN;Guinea;224|GQ;Guinea Ecuatorial;240|GW;Guinea-Bisáu;245|GY;Guyana;592|HT;Haití;509|HN;Honduras;504|HU;Hungría;36|IN;India;91|ID;Indonesia;62|IQ;Irak;964|IR;Irán;98|IE;Irlanda;353|IM;Isla de Man;44|CX;Isla de Navidad;61|NF;Isla Norfolk;672|IS;Islandia;354|AX;Islas Aland;358|KY;Islas Caimán;1|CC;Islas Cocos;61|CK;Islas Cook;682|FO;Islas Feroe;298|FK;Islas Malvinas;500|MP;Islas Marianas del Norte;1|MH;Islas Marshall;692|SB;Islas Salomón;677|TC;Islas Turcas y Caicos;1|VG;Islas Vírgenes Británicas;1|VI;Islas Vírgenes de EE. UU.;1|IL;Israel;972|IT;Italia;39|JM;Jamaica;1|JP;Japón;81|JE;Jersey;44|JO;Jordania;962|KZ;Kazajistán;7|KE;Kenia;254|KG;Kirguistán;996|KI;Kiribati;686|XK;Kosovo;383|KW;Kuwait;965|LA;Laos;856|LS;Lesoto;266|LV;Letonia;371|LB;Líbano;961|LR;Liberia;231|LY;Libia;218|LI;Liechtenstein;423|LT;Lituania;370|LU;Luxemburgo;352|MK;Macedonia del Norte;389|MG;Madagascar;261|MY;Malasia;60|MW;Malaui;265|MV;Maldivas;960|ML;Mali;223|MT;Malta;356|MA;Marruecos;212|MQ;Martinica;596|MU;Mauricio;230|MR;Mauritania;222|YT;Mayotte;262|MX;México;52|FM;Micronesia;691|MD;Moldavia;373|MC;Mónaco;377|MN;Mongolia;976|ME;Montenegro;382|MS;Montserrat;1|MZ;Mozambique;258|MM;Myanmar (Birmania);95|NA;Namibia;264|NR;Nauru;674|NP;Nepal;977|NI;Nicaragua;505|NE;Níger;227|NG;Nigeria;234|NU;Niue;683|NO;Noruega;47|NC;Nueva Caledonia;687|NZ;Nueva Zelanda;64|OM;Omán;968|NL;Países Bajos;31|PK;Pakistán;92|PW;Palaos;680|PA;Panamá;507|PG;Papúa Nueva Guinea;675|PY;Paraguay;595|PE;Perú;51|PF;Polinesia Francesa;689|PL;Polonia;48|PT;Portugal;351|PR;Puerto Rico;1|HK;RAE de Hong Kong (China);852|MO;RAE de Macao (China);853|GB;Reino Unido;44|CF;República Centroafricana;236|CD;República Democrática del Congo;243|DO;República Dominicana;1|RE;Reunión;262|RW;Ruanda;250|RO;Rumanía;40|RU;Rusia;7|EH;Sáhara Occidental;212|WS;Samoa;685|AS;Samoa Americana;1|BL;San Bartolomé;590|KN;San Cristóbal y Nieves;1|SM;San Marino;378|MF;San Martín;590|PM;San Pedro y Miquelón;508|VC;San Vicente y las Granadinas;1|SH;Santa Elena;290|LC;Santa Lucía;1|ST;Santo Tomé y Príncipe;239|SN;Senegal;221|RS;Serbia;381|SC;Seychelles;248|SL;Sierra Leona;232|SG;Singapur;65|SX;Sint Maarten;1|SY;Siria;963|SO;Somalia;252|LK;Sri Lanka;94|ZA;Sudáfrica;27|SD;Sudán;249|SS;Sudán del Sur;211|SE;Suecia;46|CH;Suiza;41|SR;Surinam;597|SJ;Svalbard y Jan Mayen;47|TH;Tailandia;66|TW;Taiwán;886|TZ;Tanzania;255|TJ;Tayikistán;992|IO;Territorio Británico del Océano Índico;246|PS;Territorios Palestinos;970|TL;Timor-Leste;670|TG;Togo;228|TK;Tokelau;690|TO;Tonga;676|TT;Trinidad y Tobago;1|TN;Túnez;216|TM;Turkmenistán;993|TR;Turquía;90|TV;Tuvalu;688|UA;Ucrania;380|UG;Uganda;256|UY;Uruguay;598|UZ;Uzbekistán;998|VU;Vanuatu;678|VE;Venezuela;58|VN;Vietnam;84|WF;Wallis y Futuna;681|YE;Yemen;967|DJ;Yibuti;253|ZM;Zambia;260|ZW;Zimbabue;263'.split('|').map(function (x, i) { x = x.split(';'); return { iso: x[0], n: x[1], c: x[2], i: i }; });
  var IMG = new URL('../iconos/banderas.webp?v=1', (document.currentScript && document.currentScript.src) || location.href).href;
  // países que comparten el +1: se reconocen por el código de área
  var AREA = { DO: '809 829 849', PR: '787 939', JM: '876 658', BS: '242', BB: '246', TT: '868', BM: '441', KY: '345', GU: '671', VI: '340', CA: '204 226 236 249 250 263 289 306 343 354 365 367 368 403 416 418 431 437 438 450 468 474 506 514 519 548 579 581 584 587 604 613 639 647 672 683 705 709 742 753 778 780 782 807 819 825 867 873 879 902 905' };
  var de = function (iso) { return P.find(function (p) { return p.iso === iso; }) || P[0]; };
  var limpio = function (t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
  var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var band = function (p) { return '<i class="acB" style="background-position:-' + (p.i % 16) * 28 + 'px -' + Math.floor(p.i / 16) * 21 + 'px"></i>'; };
  // separa un número guardado en país y número; sin indicativo es de Colombia
  function partir(t) {
    t = String(t || '').trim(); var d = t.replace(/\D/g, ''), hay = t[0] === '+' || t.slice(0, 2) === '00' || (d.length === 12 && d.indexOf('573') === 0);
    if (t.slice(0, 2) === '00') d = d.slice(2);
    if (!hay) return { p: de('CO'), n: d };
    for (var k = 4; k > 0; k--) { var c = d.slice(0, k), L = P.filter(function (p) { return p.c === c; }); if (d.length >= k && L.length) return { p: cual(c, d.slice(k), L), n: d.slice(k) }; }
    return { p: de('CO'), n: d };
  }
  function cual(c, n, L) {
    if (c === '1') { for (var k in AREA) if (AREA[k].split(' ').indexOf(n.slice(0, 3)) >= 0) return de(k); return de('US'); }
    var pref = { 44: 'GB', 39: 'IT', 7: 'RU', 61: 'AU', 64: 'NZ', 47: 'NO', 212: 'MA', 262: 'RE', 590: 'GP', 599: 'CW', 358: 'FI' }[c]; return (pref && L.find(function (p) { return p.iso === pref; })) || L[0];
  }
  var forma = function (n) { return n.length === 10 ? n.slice(0, 3) + ' ' + n.slice(3, 6) + ' ' + n.slice(6) : n; };
  function html(nombre, valor, id) {
    var x = partir(valor);
    return '<div class="acTel" data-tel="' + esc(nombre) + '" data-iso="' + x.p.iso + '"><button type="button" class="acTb" aria-haspopup="listbox" aria-label="País: ' + esc(x.p.n) + '">' + band(x.p) + '<svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg><b>+' + x.p.c + '</b></button>' +
      '<input class="acTi" name="' + esc(nombre) + '"' + (id ? ' id="' + esc(id) + '"' : '') + ' type="tel" inputmode="tel" maxlength="24" autocomplete="off" aria-label="Número de celular" placeholder="300 123 4567" value="' + esc(forma(x.n)) + '"></div>';
  }
  function poner(w, p) { w.dataset.iso = p.iso; var b = w.querySelector('.acTb'); b.setAttribute('aria-label', 'País: ' + p.n); b.querySelector('.acB').outerHTML = band(p); b.querySelector('b').textContent = '+' + p.c; w.dispatchEvent(new CustomEvent('pais', { bubbles: true, detail: p })); }
  var abierta = null;
  function cerrar() { if (abierta) { abierta.remove(); abierta = null; document.removeEventListener('pointerdown', fuera, true); window.removeEventListener('resize', cerrar); } }
  function fuera(e) { if (abierta && !abierta.contains(e.target)) { var b = abierta._w.querySelector('.acTb'); if (!b.contains(e.target)) cerrar(); } }
  function lista(w) {
    if (abierta) { var m = abierta._w === w; cerrar(); if (m) return; }
    var d = document.createElement('div'); d.className = 'acTl'; d._w = w;
    d.innerHTML = '<div class="acTs"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg><input type="text" placeholder="Buscar país o indicativo" aria-label="Buscar país" autocomplete="off"></div><div class="acTo" role="listbox"></div>';
    document.body.appendChild(d); abierta = d;
    var q = d.querySelector('input'), o = d.querySelector('.acTo'), sel = 0, V = [];
    var pinta = function () {
      var t = limpio(q.value).replace(/^\+/, '').trim(), iso = w.dataset.iso;
      // sin buscar: primero el elegido y los más usados, después todos en orden
      V = t ? P.filter(function (p) { return limpio(p.n).indexOf(t) >= 0 || p.c.indexOf(t) === 0 || limpio(p.iso) === t; }).sort(function (a, b) { return (limpio(b.n).indexOf(t) === 0) - (limpio(a.n).indexOf(t) === 0); })
        : [iso].concat(['CO', 'VE', 'EC', 'PE', 'PA', 'MX', 'US', 'ES'].filter(function (x) { return x !== iso; })).map(de).concat(P);
      sel = 0; o.innerHTML = V.length ? V.map(function (p, k) { return '<button type="button" role="option" data-k="' + k + '" class="' + (k === 0 ? 'on' : '') + (!t && k === 9 ? ' sep' : '') + '">' + band(p) + '<span>' + esc(p.n) + '</span><b>+' + p.c + '</b></button>'; }).join('') : '<p>No hay países con ese nombre.</p>';
    };
    var elegir = function (k) { if (!V[k]) return; poner(w, V[k]); cerrar(); w.querySelector('.acTi').focus(); };
    q.oninput = pinta; pinta();
    o.onclick = function (e) { var b = e.target.closest('[data-k]'); if (b) elegir(+b.dataset.k); };
    q.onkeydown = function (e) {
      if (e.key === 'Escape') { e.stopPropagation(); cerrar(); w.querySelector('.acTb').focus(); } else if (e.key === 'Enter') { e.preventDefault(); elegir(sel); }
      else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(0, Math.min(V.length - 1, sel + (e.key === 'ArrowDown' ? 1 : -1))); o.querySelectorAll('button').forEach(function (b, k) { b.classList.toggle('on', k === sel); if (k === sel) b.scrollIntoView({ block: 'nearest' }); }); }
    };
    var r = w.getBoundingClientRect(), vw = document.documentElement.clientWidth, vh = window.innerHeight, an = Math.min(320, vw - 16), ab = vh - r.bottom - 12, ar = r.top - 12, al = Math.min(340, Math.max(ab, ar));
    d.style.width = an + 'px'; d.style.maxHeight = al + 'px'; d.style.left = Math.max(8, Math.min(vw - an - 8, r.left)) + 'px';
    if (ab >= al || ab >= ar) d.style.top = (r.bottom + 5) + 'px'; else d.style.bottom = (vh - r.top + 5) + 'px';
    setTimeout(function () { if (!/Mobi|Android|iPhone|iPad/i.test(navigator.userAgent)) q.focus(); document.addEventListener('pointerdown', fuera, true); window.addEventListener('resize', cerrar); }, 0);
  }
  function activar(caja) {
    estilo();
    (caja || document).querySelectorAll('.acTel').forEach(function (w) {
      if (w._ya) return; w._ya = 1;
      w.querySelector('.acTb').onclick = function (e) { e.preventDefault(); e.stopPropagation(); lista(w); };
      var t = w.querySelector('.acTi');
      var rev = function () { if (/^\s*(\+|00)/.test(t.value) && t.value.replace(/\D/g, '').length > 5) { var x = partir(t.value); if (x.p.iso !== w.dataset.iso) poner(w, x.p); t.value = forma(x.n); } };
      t.addEventListener('change', rev); t.addEventListener('paste', function () { setTimeout(rev, 0); });
    });
  }
  function leer(caja, nombre) {
    var w = caja.querySelector('.acTel[data-tel="' + nombre + '"]'); if (!w) return { iso: 'CO', pais: 'Colombia', cod: '57', tel: '' };
    var v = w.querySelector('.acTi').value, x = /^\s*(\+|00)/.test(v) ? partir(v) : { p: de(w.dataset.iso), n: v.replace(/\D/g, '') };
    return { iso: x.p.iso, pais: x.p.n, cod: x.p.c, tel: x.n ? '+' + x.p.c + ' ' + x.n : '' };
  }
  function estilo() {
    if (document.getElementById('acTelCss')) return; var s = document.createElement('style'); s.id = 'acTelCss';
    s.textContent = '.acB{display:inline-block;width:28px;height:21px;flex:none;border-radius:3px;background:url("' + IMG + '") 0 0/448px 336px no-repeat;box-shadow:0 0 0 1px rgba(13,38,80,.18)}' +
      '.acTel{display:flex;align-items:stretch;width:100%;min-width:0;border:1px solid var(--line,#c9d6e4);border-radius:11px;background:var(--card,#fff);overflow:hidden}.acTel:focus-within{outline:2px solid #0067FF;outline-offset:1px}' +
      '.acTel .acTb,#claveBox .acTel .acTb{display:flex;align-items:center;gap:5px;flex:none;border:0;border-radius:0;background:rgba(13,88,176,.09);color:inherit;font:inherit;font-size:14.5px;padding:0 8px 0 9px;cursor:pointer}.acTb svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round}.acTb b{font-weight:700}' +
      '.acTel .acTi,#claveBox .acTel .acTi{flex:1;min-width:0;width:100%;border:0;outline:0;background:none;color:inherit;font:inherit;padding:0 10px;min-height:40px;border-radius:0;box-shadow:none}' +
      '.acTl{position:fixed;z-index:2147483600;display:flex;flex-direction:column;background:#fff;color:#0d2650;border:1px solid #c9d6e4;border-radius:13px;box-shadow:0 16px 44px rgba(8,30,66,.32);overflow:hidden;font:600 14.5px Nunito,system-ui,sans-serif}' +
      '.acTs{display:flex;align-items:center;gap:8px;padding:9px 12px;border-bottom:1px solid #e1e9f1;flex:none}.acTs svg{width:18px;height:18px;fill:none;stroke:#5d7186;stroke-width:2;stroke-linecap:round;flex:none}.acTs input{flex:1;min-width:0;border:0;outline:0;background:none;font:inherit;font-size:16px;color:#0d2650}' +
      '.acTo{overflow:auto;padding:5px;min-height:0}.acTo button{display:flex;align-items:center;gap:10px;width:100%;border:0;background:none;color:inherit;font:inherit;text-align:left;padding:8px 9px;border-radius:9px;cursor:pointer}.acTo button:hover,.acTo button.on{background:#e8f1fc}.acTo button.sep{margin-top:9px}.acTo span{flex:1;min-width:0}.acTo b{color:#4b6078;font-weight:700}.acTo p{padding:14px;margin:0;color:#4b6078}';
    document.head.appendChild(s);
  }
  window.AcuiTel = { html: html, activar: activar, leer: leer, partir: partir };
})();
