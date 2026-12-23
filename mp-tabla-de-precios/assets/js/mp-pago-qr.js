/* MP tabla de precios — pago con QR Bre-B */
(function () {
	'use strict';

	var MAX = 5 * 1048576;
	var DE = { estandar: 'AcuiSoft Fish, hasta 6 estanques', premium: 'AcuiSoft Fish, hasta 12 estanques', profesional: 'Solo AcuiSuite, completa' };
	var pedido = {}; // precios por dirección de AcuiSuite
	var din = function (n) { return '$ ' + String(n).replace(/\B(?=(\d{3})+$)/g, '.'); };

	function llama(suite, datos, tope) {
		var c = window.AbortController ? new AbortController() : null;
		var t = c && setTimeout(function () { c.abort(); }, tope);
		return fetch(suite + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, body: JSON.stringify(datos), signal: c ? c.signal : undefined })
			.then(function (r) { return r.json(); })
			.finally(function () { clearTimeout(t); });
	}

	/** Precios de AcuiSuite. Se piden una vez; si falla, se vuelve a intentar en el siguiente toque. */
	function precios(suite) {
		if (!pedido[suite]) {
			pedido[suite] = llama(suite, { action: 'qrPlanes' }, 7000).then(function (j) {
				if (!j || !j.ok || !j.planes || !j.planes.length) { throw new Error('sin precios'); }
				return j.planes;
			});
			pedido[suite].catch(function () { delete pedido[suite]; });
		}
		return pedido[suite];
	}

	function ventana(btn) {
		var w = btn.closest('.mpt-wrap');
		return w && w.querySelector('.mpq');
	}

	function muestra(d, parte) {
		['form', 'listo', 'falla'].forEach(function (k) { d.querySelector('.mpq-' + k).hidden = k !== parte; });
		if (!d.open) { if (d.showModal) { d.showModal(); } else { d.setAttribute('open', ''); } }
		d.querySelector('.mpq-caja').scrollTop = 0;
	}
	function cierra(d) { if (d.close) { d.close(); } else { d.removeAttribute('open'); } }

	/* campos: los que faltan. Se marcan todos y el cursor queda en el primero */
	function error(d, texto, campos) {
		var e = d.querySelector('.mpq-error');
		e.textContent = texto || '';
		e.hidden = !texto;
		d.querySelectorAll('.mpq-mal').forEach(function (x) { x.classList.remove('mpq-mal'); x.removeAttribute('aria-invalid'); });
		(campos || []).forEach(function (x) { x.classList.add('mpq-mal'); if (x.matches('input')) { x.setAttribute('aria-invalid', 'true'); } });
		if (campos && campos[0]) { campos[0].focus(); campos[0].scrollIntoView({ block: 'center' }); }
		else if (texto) { e.scrollIntoView({ block: 'nearest' }); }
	}

	/* ---------- Plan, duración y valor ---------- */
	function opcion(grupo, valor, titulo, texto, on) {
		var l = document.createElement('label'), i = document.createElement('input'), s = document.createElement('span'), b = document.createElement('b'), m = document.createElement('small');
		l.className = 'mpq-op';
		i.type = 'radio'; i.name = grupo; i.value = valor; i.checked = on;
		b.textContent = titulo; m.textContent = texto;
		s.append(b, m); l.append(i, s);
		return l;
	}
	function elegido(d) {
		var f = d.querySelector('form'), p = (f.querySelector('[name=plan]:checked') || {}).value, m = +(f.querySelector('[name=meses]:checked') || {}).value;
		return d.mpqPlanes.filter(function (x) { return x.plan === p && x.meses === m; })[0];
	}
	function pintaMeses(d, plan, meses) {
		var L = d.mpqPlanes.filter(function (x) { return x.plan === plan; }), c = d.querySelector('[data-mpq-meses]');
		var hay = L.some(function (x) { return x.meses === meses; });
		c.textContent = '';
		L.forEach(function (x, i) { c.append(opcion('meses', x.meses, x.tiempo, din(x.valor), hay ? x.meses === meses : i === 0)); });
		pintaValor(d);
	}
	function pintaPlanes(d, plan, meses) {
		var c = d.querySelector('[data-mpq-planes]'), ya = {};
		if (!d.mpqPlanes.some(function (x) { return x.plan === plan; })) { plan = d.mpqPlanes[0].plan; }
		c.textContent = '';
		d.mpqPlanes.forEach(function (x) {
			if (ya[x.plan]) { return; }
			ya[x.plan] = 1;
			c.append(opcion('plan', x.plan, x.nombre, DE[x.plan] || '', x.plan === plan));
		});
		pintaMeses(d, plan, meses);
	}
	/* el enlace de Wompi del mismo plan y duración: el de la tabla o el que está guardado en AcuiSuite */
	function wompi(x) {
		var b = [].slice.call(document.querySelectorAll('[data-mpt-qr="' + x.plan + '"][data-mpt-meses="' + x.meses + '"]')).filter(function (y) { return /^https:\/\/([a-z0-9-]+\.)*wompi\.co\//.test(y.href); })[0];
		return b ? b.href : x.wompi;
	}
	function pintaValor(d) {
		var x = elegido(d), w = x && wompi(x), o = d.querySelector('[data-mpq-otra]');
		if (!x) { return; }
		d.querySelector('[data-mpq-valor]').textContent = din(x.valor);
		d.querySelector('[data-mpq-num]').setAttribute('data-mpq-copiar', x.valor);
		o.hidden = !w;
		if (w) { o.querySelector('a').href = w; }
	}

	function abre(btn) {
		var d = ventana(btn), href = btn.getAttribute('href') || '#';
		if (!d || btn.getAttribute('aria-busy')) { return; }
		btn.setAttribute('aria-busy', 'true');
		precios(d.getAttribute('data-suite')).then(function (L) {
			d.mpqPlanes = L;
			error(d, '');
			pintaPlanes(d, btn.getAttribute('data-mpt-qr'), +btn.getAttribute('data-mpt-meses'));
			muestra(d, 'form');
		}).catch(function () {
			if (/^https?:/.test(href)) { location.href = href; } else { muestra(d, 'falla'); }
		}).then(function () { btn.removeAttribute('aria-busy'); });
	}

	/* ---------- Copiar ---------- */
	function copia(b) {
		var t = b.getAttribute('data-mpq-copiar'), s = b.querySelector('span'), antes = b.mpqTx || (b.mpqTx = s.textContent);
		var listo = function (ok) { s.textContent = ok ? '✓ Copiado' : t; clearTimeout(b.mpqT); b.mpqT = setTimeout(function () { s.textContent = antes; }, 2500); };
		var viejo = function () {
			var a = document.createElement('textarea'), ok = false;
			a.value = t; a.style.cssText = 'position:fixed;opacity:0';
			b.parentNode.appendChild(a); a.select();
			try { ok = document.execCommand('copy'); } catch (e) {}
			a.remove(); b.focus(); listo(ok);
		};
		if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(t).then(function () { listo(true); }, viejo); } else { viejo(); }
	}

	/* ---------- Comprobante ---------- */
	function leeUrl(f) { return new Promise(function (ok, mal) { var r = new FileReader(); r.onload = function () { ok(r.result); }; r.onerror = mal; r.readAsDataURL(f); }); }
	/* la foto del celular puede pesar mucho: se achica aquí, así se envía rápido con mala señal */
	function achica(f) {
		return new Promise(function (ok, mal) {
			var u = URL.createObjectURL(f), i = new Image();
			i.onload = function () {
				var z = Math.min(1, 2000 / Math.max(i.naturalWidth, i.naturalHeight)), c = document.createElement('canvas'), x = c.getContext('2d');
				c.width = Math.round(i.naturalWidth * z); c.height = Math.round(i.naturalHeight * z);
				x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(i, 0, 0, c.width, c.height);
				URL.revokeObjectURL(u); ok(c.toDataURL('image/jpeg', .85));
			};
			i.onerror = function () { URL.revokeObjectURL(u); mal(); };
			i.src = u;
		});
	}
	function puesto(d, u, pdf, nombre) {
		var l = d.querySelector('.mpq-lleno'), i = l.querySelector('img');
		d.mpqComp = u;
		error(d, '');
		d.querySelector('.mpq-vacio').hidden = true; l.hidden = false; d.querySelector('[data-mpq-cel]').hidden = true;
		i.hidden = pdf; if (!pdf) { i.src = u; }
		l.querySelector('span').textContent = '✓ ' + nombre;
	}
	function pon(d, f) {
		if (!f) { return; }
		var pdf = f.type === 'application/pdf' || /\.pdf$/i.test(f.name || '');
		error(d, '');
		if (!pdf && !/^image\//.test(f.type)) { error(d, 'El comprobante debe ser una imagen JPG o PNG, o un PDF.'); return; }
		if (pdf && f.size > MAX) { error(d, 'El PDF pesa más de 5 MB. Envía una captura de pantalla.'); return; }
		var turno = d.mpqTurno = (d.mpqTurno || 0) + 1;
		(pdf ? leeUrl(f).then(function (u) { return u.replace(/^data:[^;,]*/, 'data:application/pdf'); }) : achica(f)).then(function (u) {
			if (turno !== d.mpqTurno) { return; }
			puesto(d, u, pdf, f.name || 'Imagen pegada');
		}, function () { error(d, 'No se pudo leer esa imagen. Toma una captura de pantalla del pago y súbela.'); });
	}
	function quita(d) {
		d.mpqComp = ''; d.mpqTurno = (d.mpqTurno || 0) + 1;
		d.querySelector('.mpq-vacio').hidden = false; d.querySelector('.mpq-lleno').hidden = true; d.querySelector('[data-mpq-cel]').hidden = false;
		d.querySelectorAll('input[type=file]').forEach(function (x) { x.value = ''; });
	}
	function pega(d) {
		var no = function () { error(d, 'No encontramos una imagen copiada. Copia la captura e inténtalo otra vez, o selecciona el archivo.'); };
		if (!navigator.clipboard || !navigator.clipboard.read) { error(d, 'Este navegador no deja pegar con el botón. Usa Ctrl + V o selecciona el archivo.'); return; }
		navigator.clipboard.read().then(function (L) {
			for (var i = 0; i < L.length; i++) {
				var t = L[i].types.filter(function (x) { return /^image\//.test(x); })[0];
				if (t) { return L[i].getType(t).then(function (b) { pon(d, b); }); }
			}
			no();
		}).catch(no);
	}

	/* ---------- Subir la captura desde el celular, con un segundo QR ---------- */
	function conQr(d) {
		return window.qrcode ? Promise.resolve() : new Promise(function (ok, mal) { var s = document.createElement('script'); s.src = d.getAttribute('data-qr'); s.onload = ok; s.onerror = mal; document.head.appendChild(s); });
	}
	function celFalla(c, texto) {
		c.querySelector('[data-mpq-celq]').hidden = true;
		var f = c.querySelector('[data-mpq-celf]');
		f.hidden = false; f.querySelector('p').textContent = texto;
	}
	function celCierra(d) { clearTimeout(d.mpqEspera); var c = d.querySelector('.mpq-dos'); if (c.open) { c.close(); } }
	function celAbre(d, nuevo) {
		var c = d.querySelector('.mpq-dos'), suite = d.getAttribute('data-suite'), cod = c.querySelector('[data-mpq-cod]');
		c.querySelector('[data-mpq-celq]').hidden = false; c.querySelector('[data-mpq-celf]').hidden = true;
		if (!c.open) { c.showModal(); }
		clearTimeout(d.mpqEspera);
		// si cerró la ventana sin querer, el mismo código sigue sirviendo
		if (!nuevo && d.mpqPase && d.mpqPase.fin > Date.now()) { celEspera(d, d.mpqPase); return; }
		cod.textContent = 'Creando el código…'; d.mpqPase = null;
		Promise.all([llama(suite, { action: 'qrAbre' }, 15000), conQr(d)]).then(function (R) {
			var j = R[0], q;
			if (!j.ok) { throw { m: j.error }; }
			q = window.qrcode(0, 'M'); q.addData(j.url); q.make();
			cod.innerHTML = q.createSvgTag({ cellSize: 4, margin: 16, scalable: true });
			var t = 'Abre este enlace en tu celular para subir la captura del pago: ' + j.url;
			c.querySelector('[data-mpq-wa]').href = 'https://wa.me/?text=' + encodeURIComponent(t);
			c.querySelector('[data-mpq-ma]').href = 'mailto:?subject=' + encodeURIComponent('Subir la captura del pago') + '&body=' + encodeURIComponent(t);
			c.querySelector('[data-mpq-en]').setAttribute('data-mpq-copiar', j.url);
			d.mpqPase = { t: j.t, s: j.s, fin: Date.now() + j.minutos * 60000 };
			if (c.open) { celEspera(d, d.mpqPase); }
		}).catch(function (e) { celFalla(c, (e && e.m) || 'No se pudo crear el código. Revisa tu conexión o selecciona el archivo en este equipo.'); });
	}
	function celEspera(d, p) {
		var c = d.querySelector('.mpq-dos'), suite = d.getAttribute('data-suite');
		clearTimeout(d.mpqEspera);
		d.mpqEspera = setTimeout(function () {
			llama(suite, { action: 'qrLlega', t: p.t, s: p.s }, 20000).then(function (j) {
				if (d.mpqPase !== p || !c.open) { return; }
				if (j.estado === 'llego') {
					d.mpqPase = null;
					llama(suite, { action: 'qrLlega', t: p.t, s: p.s, listo: 1 }, 15000).catch(function () {});
					puesto(d, j.data, /^data:application\/pdf/.test(j.data), 'Captura recibida del celular');
					celCierra(d);
					d.querySelector('.mpq-lleno').scrollIntoView({ block: 'center' });
				} else if (j.estado === 'espera') { celEspera(d, p); }
				else { d.mpqPase = null; celFalla(c, 'El código se venció. Crea otro para subir la captura.'); }
			}).catch(function () { if (d.mpqPase === p && c.open) { celEspera(d, p); } });
		}, 2500);
	}

	/* ---------- Enviar ---------- */
	function envia(d) {
		var f = d.querySelector('form'), b = f.querySelector('.mpq-enviar'), s = b.querySelector('span'), x = elegido(d);
		var c = function (n) { return f.querySelector('[name=' + n + ']'); }, v = function (n) { return c(n).value.trim(); };
		if (b.disabled || !x) { return; }
		// sin captura o con datos faltantes no sigue: se dice y se marca todo lo que falta, de una vez
		var falta = [], campos = [], no = function (mal, texto, campo) { if (mal) { falta.push(texto); campos.push(campo); } };
		no(!v('nombre'), 'tus nombres', c('nombre'));
		no(!v('correo') || !c('correo').checkValidity(), v('correo') ? 'un correo válido' : 'el correo', c('correo'));
		no(v('tel').replace(/\D/g, '').length < 7, v('tel') ? 'el celular completo' : 'el celular', c('tel'));
		no(!v('granja'), 'la granja o empresa', c('granja'));
		no(!d.mpqComp, 'la captura del pago', d.querySelector('[data-mpq-suelta]'));
		no(!c('permiso').checked, 'autorizar el uso de tus datos', c('permiso'));
		if (falta.length) { return error(d, 'Para continuar falta: ' + falta.join(', ') + '.', campos); }
		var antes = s.textContent, tel = v('tel'), pais = v('pais');
		b.disabled = true; s.textContent = 'Enviando…'; error(d, '');
		llama(d.getAttribute('data-suite'), { action: 'qrPide', plan: x.plan, meses: x.meses, valor: x.valor, nombre: v('nombre'), correo: v('correo'), tel: pais && tel.charAt(0) !== '+' ? '+' + pais + ' ' + tel : tel, granja: v('granja'), sitio: v('sitio'), permiso: 1, comprobante: d.mpqComp }, 90000).then(function (j) {
			if (!j || !j.ok) { throw { m: (j && j.error) || '' }; }
			d.querySelector('[data-mpq-correo]').textContent = v('correo');
			d.querySelector('[data-mpq-ref]').textContent = j.ref;
			f.reset(); quita(d);
			muestra(d, 'listo');
			d.querySelector('.mpq-listo').focus();
		}).catch(function (e) {
			delete pedido[d.getAttribute('data-suite')];
			error(d, (e && e.m) || 'No se pudo enviar. Revisa tu conexión y toca otra vez el botón. Tus datos siguen aquí.');
		}).then(function () { b.disabled = false; s.textContent = antes; });
	}

	/* ---------- Eventos ---------- */
	document.addEventListener('click', function (e) {
		if (!e.target.closest) { return; }
		var b = e.target.closest('[data-mpt-qr]');
		if (b) { if (e.ctrlKey || e.metaKey || e.shiftKey) { return; } e.preventDefault(); abre(b); return; }
		var d = e.target.closest('.mpq');
		if (!d) { return; }
		var q = function (k) { return e.target.closest('[data-mpq-' + k + ']'); };
		if (q('celx')) { celCierra(d); }
		else if (q('cel')) { celAbre(d); }
		else if (q('otro')) { celAbre(d, true); }
		else if (q('cerrar')) { cierra(d); }
		else if (q('copiar')) { copia(q('copiar')); }
		else if (q('quitar')) { quita(d); }
		else if (q('pegar')) { pega(d); }
		else if (q('arch')) { d.querySelector('[data-mpq-' + q('arch').getAttribute('data-mpq-arch') + ']').click(); }
		else if (q('ver')) { var on = d.classList.toggle('mpq-abre'); q('ver').setAttribute('aria-expanded', on); q('ver').textContent = on ? 'Ocultar el código QR' : 'Ver el código QR'; }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === ' ' && e.target.matches && e.target.matches('[data-mpt-qr]')) { e.preventDefault(); abre(e.target); }
	});
	['pointerover', 'focusin'].forEach(function (n) {
		document.addEventListener(n, function (e) {
			var b = e.target.closest && e.target.closest('[data-mpt-qr]'), d = b && ventana(b);
			if (d) { precios(d.getAttribute('data-suite')).catch(function () {}); }
		}, { passive: true });
	});
	document.addEventListener('change', function (e) {
		var d = e.target.closest && e.target.closest('.mpq');
		if (!d) { return; }
		if (e.target.name === 'plan') { pintaMeses(d, e.target.value, +(d.querySelector('[name=meses]:checked') || {}).value); }
		else if (e.target.name === 'meses') { pintaValor(d); }
		else if (e.target.type === 'file') { pon(d, e.target.files[0]); e.target.value = ''; }
	});
	document.addEventListener('submit', function (e) {
		if (e.target.matches && e.target.matches('.mpq-form')) { e.preventDefault(); envia(e.target.closest('.mpq')); }
	});
	document.addEventListener('paste', function (e) {
		var d = document.querySelector('.mpq[open]'), f = d && !d.querySelector('.mpq-dos').open && e.clipboardData && e.clipboardData.files[0];
		if (f && !d.querySelector('.mpq-form').hidden) { e.preventDefault(); pon(d, f); }
	});
	['dragover', 'drop', 'dragleave'].forEach(function (n) {
		document.addEventListener(n, function (e) {
			var d = e.target.closest && e.target.closest('.mpq');
			if (!d) { return; }
			e.preventDefault(); // un archivo soltado por fuera del cuadro no debe reemplazar la página
			var z = d.querySelector('[data-mpq-suelta]');
			z.classList.toggle('mpq-sobre', n === 'dragover' && z.contains(e.target));
			if (n === 'drop' && e.dataTransfer.files[0]) { pon(d, e.dataTransfer.files[0]); }
		});
	});
})();
