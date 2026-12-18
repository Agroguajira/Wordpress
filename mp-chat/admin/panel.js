/* mp-Chat AcuiSoft · panel */
jQuery(function ($) {
  'use strict';
  var C = $('#mpchat'), F = $('#mp-f')[0], P = window.mpchatP, V = P.vista, antes, tv = 0, saliendo = false;
  /* pestañas: la dirección recuerda en cuál vas */
  function ir(p) { if (!C.find('[data-pag="' + p + '"]').length) p = 'inicio'; C.find('[data-pag]').each(function () { this.hidden = this.dataset.pag !== p; }); C.find('.mp-tab button').each(function () { this.setAttribute('aria-selected', this.dataset.p === p); }); F.elements.pestana.value = p; C.find('.mp-gua')[0].hidden = p === 'insertar' || p === 'ayuda' || p === 'actualizaciones'; }
  C.on('click', '.mp-tab button', function () { history.replaceState(null, '', '#' + this.dataset.p); ir(this.dataset.p); window.scrollTo({ top: 0, behavior: 'smooth' }); });
  $(window).on('hashchange', function () { ir(location.hash.slice(1)); }); ir(location.hash.slice(1) || 'inicio');
  /* lo que está en pantalla */
  function datos() { var o = { dias: [], paginas: [] }; $(F).serializeArray().forEach(function (x) { var m = /^mpchat\[(\w+)\](\[\])?$/.exec(x.name); if (!m) return; if (m[2]) o[m[1]].push(x.value); else o[m[1]] = x.value; }); return o; }
  function texto() { return JSON.stringify(datos()); }
  function condiciones() { var o = datos(); C.find('[data-si]').each(function () { var s = this.dataset.si, i = s.indexOf('='); this.hidden = i < 0 ? !o[s] : s.slice(i + 1).split('|').indexOf(o[s.slice(0, i)] || '') < 0; }); C.find('.mp-pal button').each(function () { this.setAttribute('aria-pressed', (o.color || '') === this.dataset.c && (o.acento || '') === this.dataset.a); }); }
  function vista() {
    /* Celular: Xiaomi 17 Ultra, 6,9 pulgadas, 1200 × 2608 a densidad 3 = 400 × 869 para las páginas */
    var f = $('#mp-if')[0], m = $('.mp-mar')[0], t = $('.mp-tel')[0], cel = V.eq === 'cel', an = cel ? 424 : 500, al = cel ? 893 : 690, w = m.parentNode.clientWidth, k = cel ? Math.min(w / an, Math.max(.62, (window.innerHeight - m.getBoundingClientRect().top - window.pageYOffset - 44) / al), 1) : Math.min(w, 430) / an;
    m.className = 'mp-mar' + (cel ? ' cel' : ''); m.style.width = an * k + 'px'; m.style.height = al * k + 'px'; t.style.width = an + 'px'; t.style.height = al + 'px'; t.style.transform = 'scale(' + k + ')';
    $('#mp-mod').text((cel ? 'Pantalla del Xiaomi 17 Ultra (6,9″). ' : '') + 'No envía mensajes. Se actualiza con cada cambio.');
    var o = datos(); delete o.paginas; var b = btoa(unescape(encodeURIComponent(JSON.stringify(o)))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    f.src = P.ajax + '?action=mpchat_vista&_ajax_nonce=' + P.nonce + '&abierto=' + (V.ab === '1' ? 1 : '') + '&o=' + b;
  }
  function cambio() { condiciones(); $('#mp-sin')[0].hidden = texto() === antes; clearTimeout(tv); tv = setTimeout(vista, 450); }
  C.find('.mp-col').wpColorPicker({ change: function (e, u) { e.target.value = u.color.toString(); cambio(); }, clear: function () { setTimeout(cambio, 0); } });
  $(F).on('input change', function (e) { var t = e.target; if (t.type === 'range') $(t).closest('label').find('output').text(t.value + t.dataset.u); cambio(); });
  C.on('click', '.mp-pal button', function () { var b = this; [['color', b.dataset.c], ['acento', b.dataset.a]].forEach(function (x) { var i = $(F.elements['mpchat[' + x[0] + ']']); if (x[1]) i.wpColorPicker('color', x[1]); else { i.val(''); i.closest('.wp-picker-container').find('.wp-color-result').css('background-color', ''); } }); cambio(); });
  C.on('click', '.mp-seg button', function () { var g = this.parentNode; V[g.dataset.v] = this.dataset.x; marca(); vista(); $.post(P.ajax, { action: 'mpchat_mivista', _ajax_nonce: P.nonce, eq: V.eq, ab: V.ab }); });
  /* la vista queda como la dejaste la última vez */
  function marca() { C.find('.mp-seg').each(function () { var g = this; $(g).find('button').each(function () { this.setAttribute('aria-pressed', V[g.dataset.v] === this.dataset.x); }); }); } marca();
  antes = texto(); condiciones(); vista(); var tr = 0; $(window).on('resize', function () { clearTimeout(tr); tr = setTimeout(vista, 300); });
  $(F).on('submit', function () { saliendo = true; }); window.addEventListener('beforeunload', function (e) { if (!saliendo && texto() !== antes) { e.preventDefault(); e.returnValue = ''; } });
  /* páginas */
  C.on('input', '.mp-bus', function () { var l = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }, q = l(this.value); C.find('.mp-lis label').each(function () { this.hidden = l(this.textContent).indexOf(q) < 0; }); });
  C.find('.mp-bus').on('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); }).attr('form', 'ninguno');
  /* conexión */
  function probar() {
    var c = $('#mp-con').removeClass('ok no'), e = $('#mp-est').removeClass('ok no').text('Revisando la conexión…'), pon = function (ok, t, v) { c.addClass(ok ? 'ok' : 'no').find('.dashicons').attr('class', 'dashicons dashicons-' + (ok ? 'yes' : 'warning')); c.find('small').text(t); c.find('b').text(ok ? 'Conectado con AcuiSuite ' + v : 'Falta algo en la conexión'); e.addClass(ok ? 'ok' : 'no').text(ok ? '✓ Conectado' : 'Revisa la conexión'); var i = $('#mp-inf'); i.val(i.val().replace(/AcuiSuite: .*/, 'AcuiSuite: ' + (v || 'sin respuesta') + (ok ? '' : ' · ' + t))); };
    c.find('.dashicons').attr('class', 'dashicons dashicons-update'); c.find('small').text('Revisando…');
    $.post(P.ajax, { action: 'mpchat_probar', _ajax_nonce: P.nonce }).done(function (j) { pon(j.ok, j.tx, j.ver); }).fail(function () { pon(false, 'WordPress no pudo hacer la prueba. Recarga esta página.', ''); });
  }
  $('#mp-pru').on('click', probar); probar();
  /* copiar y armar códigos */
  function copia(t, b) { var ya = function () { var a = b.textContent; b.textContent = '✓ Copiado'; setTimeout(function () { b.textContent = a; }, 1500); }, viejo = function () { var x = $('<textarea>').val(t).appendTo('body').select(); document.execCommand('copy'); x.remove(); ya(); }; if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(t).then(ya, viejo); else viejo(); }
  C.on('click', '[data-copia]', function () { copia($(this).prev().text(), this); }); $('#mp-cinf').on('click', function () { copia($('#mp-inf').val(), this); });
  $('#mp-gm,#mp-gp,#mp-ga,#mp-gt').on('input change', function () { var m = $('#mp-gm').val(), p = $('#mp-gp').val(), a = Math.max(380, Math.min(900, +$('#mp-ga').val() || 560)), t = $('#mp-gt').val().replace(/["\[\]]/g, ''); C.find('[data-g]').each(function () { this.hidden = this.dataset.g !== m; }); $('#mp-gen code').text(m === 'boton' ? '[acuiboot_boton texto="' + t + '"' + (p ? ' programa="' + p + '"' : '') + ']' : '[mp_chat' + (a !== 560 ? ' alto="' + a + '"' : '') + (p ? ' programa="' + p + '"' : '') + ']'); });
  /* subir una actualización: primero se revisa, después se instala */
  var Z = $('#mp-zip'), ocupado = false;
  function dice(t, c) { $('#mp-msa').attr('class', 'mp-msa ' + (c || '')).text(t || '')[0].hidden = !t; }
  function llano(x) { var j = x && x.responseJSON; return (j && j.tx) || 'No se pudo completar. Recarga la página e inténtalo otra vez.'; }
  function manda(f) {
    if (ocupado || !f) return; $('#mp-nue')[0].hidden = true; if (!/\.zip$/i.test(f.name)) return dice('Este archivo no es una actualización de AcuiBoot. Tiene que ser un zip.', 'no');
    ocupado = true; $('#mp-sue').addClass('oc'); dice('Revisando ' + f.name + '…'); var d = new FormData(); d.append('action', 'mpchat_subir'); d.append('_ajax_nonce', P.nonce); d.append('zip', f);
    $.ajax({ url: P.ajax, type: 'POST', data: d, processData: false, contentType: false, dataType: 'json' }).done(function (j) { if (!j.ok) return dice(j.tx, 'no'); dice(''); $('#mp-va').text(j.tienes); $('#mp-vn').text(j.ver); var u = $('#mp-not').empty(); j.notas.forEach(function (t) { $('<li>').text(t).appendTo(u); }); $('#mp-sue')[0].hidden = true; $('#mp-nue')[0].hidden = false; }).fail(function (x) { dice(llano(x), 'no'); }).always(function () { ocupado = false; Z.val(''); $('#mp-sue').removeClass('oc'); });
  }
  Z.on('change', function () { manda(this.files[0]); });
  $('#mp-sue').on('dragover dragenter', function (e) { e.preventDefault(); $(this).addClass('en'); }).on('dragleave drop', function (e) { e.preventDefault(); $(this).removeClass('en'); if (e.type === 'drop') manda(e.originalEvent.dataTransfer.files[0]); });
  function otra() { $('#mp-nue')[0].hidden = true; $('#mp-sue')[0].hidden = false; }
  $('#mp-can').on('click', function () { otra(); dice(''); $.post(P.ajax, { action: 'mpchat_soltar', _ajax_nonce: P.nonce }); });
  $('#mp-ins').on('click', function () {
    if (texto() !== antes && !window.confirm('Tienes cambios sin guardar y se van a perder. ¿Actualizar de todos modos?')) return;
    var b = $('#mp-ins,#mp-can').prop('disabled', true); dice('Actualizando… No cierres esta página.');
    $.ajax({ url: P.ajax, type: 'POST', data: { action: 'mpchat_instalar', _ajax_nonce: P.nonce }, dataType: 'json' }).done(function (j) { if (j.ok) { saliendo = true; dice('Listo. Abriendo la versión ' + j.ver + '…', 'ok'); location.href = j.url; return; } b.prop('disabled', false); otra(); dice(j.tx, 'no'); }).fail(function (x) { b.prop('disabled', false); otra(); dice(llano(x), 'no'); });
  });
});
