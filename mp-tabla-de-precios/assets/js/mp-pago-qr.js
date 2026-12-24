/* MP tabla de precios — pago con QR Bre-B y prueba gratis */
(function () {
	'use strict';

	var MAX = 5 * 1048576;
	var pedido = {}; // precios por dirección de AcuiSuite
	var din = function (n) { return '$ ' + String(n).replace(/\B(?=(\d{3})+$)/g, '.'); };

	function llama(suite, datos, tope) {
		var c = window.AbortController ? new AbortController() : null;
		var t = c && setTimeout(function () { c.abort(); }, tope);
		return fetch(suite + 'api/', { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, body: JSON.stringify(datos), signal: c ? c.signal : undefined })
			.then(function (r) {
				return r.text().then(function (t) {
					try { return JSON.parse(t); } catch (e) { throw { srv: 1, m: 'El servidor no pudo recibirlo (código ' + r.status + '). Tus datos siguen aquí. Inténtalo en unos minutos o escríbenos por el chat.' }; }
				});
			})
			.finally(function () { clearTimeout(t); });
	}

	/* por qué no se pudo enviar: lo que dijo el servidor, que tardó mucho o que no hay conexión */
	function porque(e) {
		if (e && e.m) { return e.m; }
		if (e && e.name === 'AbortError') { return 'El envío tardó demasiado. Tus datos siguen aquí: toca otra vez el botón.'; }
		return 'No hay conexión con el servidor. Revisa tu internet y toca otra vez el botón. Tus datos siguen aquí.';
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
		return w && w.querySelector('.mpq:not(.mpq-demo)');
	}

	/* ---------- Color de la ventana: el del plan que se tocó, el azul original u otro elegido en Elementor ---------- */
	/* cualquier color de CSS a [r, g, b]; nada si es transparente o no se entiende */
	function rgb(c) {
		var x = document.createElement('canvas'); x.width = x.height = 1; x = x.getContext('2d');
		c = String(c || '').trim(); if (!c || !x || (window.CSS && CSS.supports && !CSS.supports('color', c))) { return null; }
		x.fillStyle = c; x.fillRect(0, 0, 1, 1);
		var p = x.getImageData(0, 0, 1, 1).data; return p[3] > 200 ? [p[0], p[1], p[2]] : null;
	}
	function vivo(p) { return p && Math.max(p[0], p[1], p[2]) - Math.min(p[0], p[1], p[2]) > 50; } // gris, blanco y negro no cuentan como color del plan
	function luz(p) { var l = p.map(function (v) { v /= 255; return v <= .04045 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }); return .2126 * l[0] + .7152 * l[1] + .0722 * l[2]; }
	function delPlan(b) {
		var p = b.closest('.mpt-plan'), L = [], css = function (s, k) { var e = s ? p.querySelector(s) : p; if (e) { L.push(getComputedStyle(e)[k]); } };
		if (!p) { return null; }
		css('.mpt-name', 'color'); if (getComputedStyle(p).borderTopStyle !== 'none') { css('', 'borderTopColor'); }
		css('.mpt-badge', 'backgroundColor'); css('.mpt-btn', 'backgroundColor'); css('', 'backgroundColor');
		return L.map(rgb).filter(vivo)[0] || null;
	}
	function colorea(d, btn) {
		var w = btn.closest('.mpt-wrap') || d.closest('.mpt-wrap'), g = w && w.querySelector('.mpt-grid'), modo = g && g.getAttribute('data-mpt-ventana'), p = null;
		try {
			if (modo === 'otro') { p = rgb(getComputedStyle(w).getPropertyValue('--mpt-ventana')); }
			else if (modo === 'plan') { p = delPlan(btn.closest('.mpt-plan') ? btn : w.querySelector('[data-mpt-prueba]') || btn); }
		} catch (e) { p = null; }
		// la letra blanca se tiene que leer encima: se oscurece hasta llegar a un contraste de 4,5
		for (var i = 0; p && i < 60 && 1.05 / (luz(p) + .05) < 4.6; i++) { p = p.map(function (v) { return Math.round(v * .97); }); }
		var claro = function (n) { return 'rgb(' + p.map(function (v) { return Math.round(255 - (255 - v) * n); }).join(',') + ')'; };
		var V = p ? { az: claro(1), 'az-o': 'rgb(' + p.map(function (v) { return Math.round(v * .82); }).join(',') + ')', 'az-1': claro(.04), 'az-2': claro(.11), 'az-3': claro(.17) } : {};
		['az', 'az-o', 'az-1', 'az-2', 'az-3'].forEach(function (k) { if (V[k]) { d.style.setProperty('--' + k, V[k]); } else { d.style.removeProperty('--' + k); } });
	}

	function muestra(d, parte) {
		['form', 'listo', 'falla'].forEach(function (k) { var x = d.querySelector('.mpq-' + k); if (x) { x.hidden = k !== parte; } });
		if (!d.open) { if (d.showModal) { d.showModal(); } else { d.setAttribute('open', ''); } }
		d.querySelector('.mpq-caja').scrollTop = 0; d.querySelector('.mpq-cred').hidden = parte !== 'form';
	}
	function cierra(d) { if (d.close) { d.close(); } else { d.removeAttribute('open'); } }

	/* campos: los que faltan. Se marcan todos y el cursor queda en el primero */
	function error(d, texto, campos) {
		var e = d.querySelector('.mpq-error');
		e.textContent = texto || '';
		e.hidden = !texto;
		d.querySelectorAll('.mpq-mal').forEach(function (x) { x.classList.remove('mpq-mal'); x.removeAttribute('aria-invalid'); });
		(campos || []).forEach(function (x) { x.classList.add('mpq-mal'); if (x.matches('[data-mpq-arch]')) { x.parentNode.classList.add('mpq-mal'); } if (x.matches('input')) { x.setAttribute('aria-invalid', 'true'); } });
		if (campos && campos[0]) { campos[0].focus(); campos[0].scrollIntoView({ block: 'nearest' }); }
	}

	/* ---------- Plan y valor: salen del botón que se tocó y no se cambian aquí ---------- */
	function pinta(d, x) {
		var n = x.estanques !== undefined ? x.estanques : ({ estandar: 6, premium: 12 })[x.plan] || 0;
		var g = x.regalo !== undefined ? x.regalo : n && x.meses !== 1 ? (x.meses === 12 ? 'Completa' : 'Esencial') : '';
		var q = function (k) { return d.querySelector('[data-mpq-' + k + ']'); }, num = q('num'), o = q('otra');
		d.mpqX = x;
		q('plan').textContent = 'Plan ' + x.nombre + ' · ' + x.tiempo;
		q('est').textContent = n ? n + ' estanques' : 'AcuiSuite Completa';
		q('regalo').hidden = !g; q('regalo').textContent = '🎁 AcuiSuite ' + g + ' de regalo';
		q('valor').textContent = num.textContent = din(x.valor);
		num.closest('div').querySelector('button').setAttribute('data-mpq-copiar', x.valor);
		// una AcuiSuite anterior a la 1.5.128 siempre manda el enlace de Wompi: solo se ofrece si ella ya sabe esconderlo
		var w = x.estanques !== undefined && x.wompi;
		o.hidden = !w;
		if (w) { o.querySelector('a').href = w; }
	}

	/* del país solo se ve el indicativo; la lista completa sale al tocarlo */
	function pais(d) { var v = d.querySelector('[name=pais]').value; d.querySelector('.mpq-pais i').textContent = v ? '+' + v : 'Otro'; }

	function abre(btn) {
		var d = ventana(btn), href = btn.getAttribute('href') || '#';
		if (!d || btn.getAttribute('aria-busy')) { return; }
		btn.setAttribute('aria-busy', 'true');
		precios(d.getAttribute('data-suite')).then(function (L) {
			var x = L.filter(function (y) { return y.plan === btn.getAttribute('data-mpt-qr') && y.meses === +btn.getAttribute('data-mpt-meses'); })[0];
			if (!x) { throw new Error('sin precio'); }
			error(d, '');
			colorea(d, btn); pinta(d, x); pais(d);
			muestra(d, 'form');
		}).catch(function () {
			if (/^https?:/.test(href)) { location.href = href; } else { colorea(d, btn); muestra(d, 'falla'); }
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
					d.querySelector('.mpq-lleno').scrollIntoView({ block: 'nearest' });
				} else if (j.estado === 'espera') { celEspera(d, p); }
				else { d.mpqPase = null; celFalla(c, 'El código se venció. Crea otro para subir la captura.'); }
			}).catch(function () { if (d.mpqPase === p && c.open) { celEspera(d, p); } });
		}, 2500);
	}

	/* ---------- Enviar ---------- */
	/* cuántos números lleva el celular en cada país, sin el indicativo */
	var LARGO = { 57: [10], 54: [10, 11], 591: [8], 55: [10, 11], 56: [9], 506: [8], 53: [8], 593: [9], 503: [8], 34: [9], 1: [10], 502: [8], 504: [8], 52: [10], 505: [8], 507: [8], 595: [9], 51: [9], 598: [8], 58: [10] };
	/* el número solo: sin el 0 de adelante ni el indicativo, si lo repitieron */
	function numero(t, p) {
		var n = t.replace(/\D/g, ''), L = LARGO[p];
		if (!L || L.indexOf(n.length) > -1) { return n; }
		n = n.replace(/^00/, '');
		if (n.indexOf(p) === 0 && L.indexOf(n.length - p.length) > -1) { n = n.slice(p.length); }
		return L.indexOf(n.length) < 0 && n.charAt(0) === '0' ? n.slice(1) : n;
	}
	/* qué está mal en el celular, o '' */
	function malTel(t, p) {
		var L = LARGO[p], n = numero(t, p);
		if (!L || (t.charAt(0) === '+' && t.replace(/\D/g, '').indexOf(p) !== 0)) { n = t.replace(/\D/g, ''); return n.length < 9 || n.length > 15 ? 'Escribe el celular completo, con el indicativo del país.' : ''; }
		return L.indexOf(n.length) > -1 ? '' : 'El celular debe tener ' + L.join(' u ') + ' números. Escribiste ' + n.length + '.';
	}
	/* qué está mal en el correo, o '' */
	function malCorreo(c) {
		if (c.indexOf('@') < 0) { return 'Al correo le falta la @. Ejemplo: tu@correo.com'; }
		return /^[^\s@,;:<>()"]+@([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i.test(c) && !/^\.|\.\.|\.@/.test(c) ? '' : 'Ese correo no está completo. Ejemplo: tu@correo.com';
	}
	/* errores comunes al escribir: solo se sugiere, no se bloquea */
	function sugiere(c) {
		var p = c.split('@'), d = (p[1] || '').toLowerCase(), b = d;
		if (/^(gmial|gmai|gmal|gamil|gnail|gmaul|gmil|gmaill|gemail)\.(com|con|co|cm)$/.test(d) || /^gmail\.(con|co|cm|comm|om)$/.test(d)) { b = 'gmail.com'; }
		else if (/^(hotmial|hotmal|hotmai|hormail|hotmil|homail|hotmaill)\.(com|con|co|cm)$/.test(d) || /^hotmail\.(con|co|cm|om)$/.test(d)) { b = 'hotmail.com'; }
		else if (/^(outlok|outloo|outlock|oulook|outllook)\.(com|con|co|cm)$/.test(d) || /^outlook\.(con|co|cm|om)$/.test(d)) { b = 'outlook.com'; }
		else if (/^(yaho|yahooo|yhoo|yahho)\.(com|con|co|cm)$/.test(d) || /^yahoo\.(con|cm|om)$/.test(d)) { b = 'yahoo.com'; }
		else { b = d.replace(/\.con$/, '.com'); }
		return b !== d ? p[0] + '@' + b : '';
	}
	/* mensaje debajo del campo */
	function nota(x, texto, arreglo) {
		var w = x.closest('.mpq-campo'), n = w.querySelector('.mpq-nota');
		if (!n && (texto || arreglo)) { n = document.createElement('span'); n.className = 'mpq-nota'; n.setAttribute('role', 'status'); w.appendChild(n); }
		if (n) {
			n.textContent = arreglo ? '¿Es ' : texto; n.hidden = !texto && !arreglo;
			if (arreglo) { var b = document.createElement('button'); b.type = 'button'; b.textContent = arreglo; b.setAttribute('data-mpq-arregla', arreglo); n.appendChild(b); n.appendChild(document.createTextNode('?')); }
		}
		x.classList.toggle('mpq-mal', !!texto);
		if (texto) { x.setAttribute('aria-invalid', 'true'); } else { x.removeAttribute('aria-invalid'); }
	}
	/* revisa el correo o el celular al salir del campo; vacío no se marca hasta enviar */
	function revisa(x) {
		var t = x.value.trim(), f = x.form;
		if (x.name === 'correo') { var m = t && malCorreo(t); nota(x, m, !m && t ? sugiere(t) : ''); return !m; }
		if (x.name === 'tel') { var y = t && malTel(t, f.querySelector('[name=pais]').value); nota(x, y); return !y; }
		return true;
	}
	/* sin captura o con datos faltantes no sigue: se dice y se marca todo lo que falta, de una vez */
	function datosBien(d, f) {
		var c = function (n) { return f.querySelector('[name=' + n + ']'); }, v = function (n) { return c(n).value.trim(); };
		var falta = [], campos = [], arch = d.querySelector('[data-mpq-arch]'), no = function (mal, texto, campo) { if (mal) { falta.push(texto); campos.push(campo); } };
		no(!v('nombre'), 'tus nombres', c('nombre'));
		no(!v('correo') || malCorreo(v('correo')), v('correo') ? 'un correo válido' : 'el correo', c('correo'));
		no(!v('tel') || malTel(v('tel'), v('pais')), v('tel') ? 'el celular completo' : 'el celular', c('tel'));
		no(!v('granja'), 'la granja o empresa', c('granja'));
		no(arch && !d.mpqComp, 'la captura del pago', arch);
		no(!c('permiso').checked, 'autorizar el uso de tus datos', c('permiso'));
		if (!v('nombre') && !v('correo') && !v('tel') && !v('granja')) { falta.splice(0, 4, 'tus datos'); }
		revisa(c('correo')); revisa(c('tel'));
		if (falta.length) { error(d, 'Falta: ' + falta.join(', ') + '.', campos); }
		return !falta.length;
	}
	function limpia(d, f) { f.reset(); pais(d); nota(f.querySelector('[name=correo]'), ''); nota(f.querySelector('[name=tel]'), ''); }
	/* el celular con el indicativo del país */
	function celular(v) { var t = v('tel'), p = v('pais'); return p && (t.charAt(0) !== '+' || t.replace(/\D/g, '').indexOf(p) === 0) ? '+' + p + ' ' + numero(t, p) : t; }
	function envia(d) {
		var f = d.querySelector('form'), b = f.querySelector('.mpq-enviar'), s = b.querySelector('span'), x = d.mpqX;
		var v = function (n) { return f.querySelector('[name=' + n + ']').value.trim(); };
		if (b.disabled || !x) { return; }
		if (!datosBien(d, f)) { return; }
		var antes = s.textContent;
		b.disabled = true; s.textContent = 'Enviando…'; error(d, '');
		llama(d.getAttribute('data-suite'), { action: 'qrPide', plan: x.plan, meses: x.meses, valor: x.valor, nombre: v('nombre'), correo: v('correo'), tel: celular(v), granja: v('granja'), sitio: v('sitio'), permiso: 1, comprobante: d.mpqComp }, 90000).then(function (j) {
			if (!j || !j.ok) { throw { m: (j && j.error) || 'El servidor no aceptó el envío. Inténtalo otra vez o escríbenos por el chat.' }; }
			return j;
		}).then(function (j) { // ya quedó guardado: de aquí en adelante nada puede decir que no se envió
			d.querySelector('[data-mpq-correo]').textContent = v('correo');
			d.querySelector('[data-mpq-ref]').textContent = j.ref;
			limpia(d, f); quita(d);
			muestra(d, 'listo');
			d.querySelector('.mpq-listo').focus();
		}, function (e) {
			delete pedido[d.getAttribute('data-suite')];
			error(d, porque(e));
		}).then(function () { b.disabled = false; s.textContent = antes; });
	}

	/* ---------- Prueba gratis: llega al Panel de AcuiSuite y espera a que la activen ---------- */
	function demo(btn) {
		var w = btn.closest('.mpt-wrap'), d = (w && w.querySelector('.mpq-demo')) || document.querySelector('.mpq-demo');
		if (!d) { return false; }
		d.mpqPlan = btn.getAttribute('data-mpt-prueba') || ''; d.mpqRef = btn.getAttribute('data-mpt-ref') || '';
		error(d, ''); colorea(d, btn); pais(d); muestra(d, 'form');
		return true;
	}
	/* copia en WordPress: guarda la solicitud y la envía a los correos configurados */
	function copiaWp(d, x, panel) {
		var f = new FormData();
		[['action', 'mptp_prueba'], ['plan', d.mpqPlan], ['ref', d.mpqRef], ['nombre', x.nombre], ['correo', x.correo], ['telefono', x.whatsapp], ['empresa', x.granja], ['permiso', 1], ['panel', panel]].forEach(function (y) { f.append(y[0], y[1]); });
		return fetch(d.getAttribute('data-ajax'), { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}
	function enviaDemo(d) {
		var f = d.querySelector('form'), b = f.querySelector('.mpq-enviar'), s = b.querySelector('span'), v = function (n) { return f.querySelector('[name=' + n + ']').value.trim(); };
		if (b.disabled || !datosBien(d, f)) { return; }
		var antes = s.textContent, x = { nombre: v('nombre'), correo: v('correo'), whatsapp: celular(v), granja: v('granja') };
		var listo = function () { d.querySelector('[data-mpq-correo]').textContent = x.correo; limpia(d, f); muestra(d, 'listo'); d.querySelector('.mpq-listo').focus(); };
		if (v('sitio')) { listo(); return; } // robot
		b.disabled = true; s.textContent = 'Enviando…'; error(d, '');
		llama(d.getAttribute('data-suite'), { action: 'demoPide', nombre: x.nombre, correo: x.correo, whatsapp: x.whatsapp, granja: x.granja }, 20000).then(function (j) {
			if (!j || !j.ok) { throw { m: (j && j.error) || 'No se pudo enviar. Inténtalo otra vez.' }; }
			return j;
		}).then(function () {
			copiaWp(d, x, 'si').catch(function () {});
			listo();
		}, function (e) {
			if (e && e.m && !e.srv) { error(d, e.m); return; }
			// AcuiSuite no respondió: la solicitud no se pierde, queda en WordPress y en el correo
			return copiaWp(d, x, 'no').then(function (j) { if (j && j.success) { listo(); } else { error(d, (j && j.data && j.data.mensaje) || 'No se pudo enviar. Inténtalo otra vez.'); } }, function () { error(d, 'No se pudo enviar. Revisa tu conexión y toca otra vez el botón. Tus datos siguen aquí.'); });
		}).then(function () { b.disabled = false; s.textContent = antes; });
	}

	/* ---------- Eventos ---------- */
	document.addEventListener('click', function (e) {
		if (!e.target.closest) { return; }
		var g = e.target.closest('[data-mpt-prueba],a[href$="#prueba-gratis"],a[href*="/pago/prueba.html"]');
		if (g && !e.ctrlKey && !e.metaKey && !e.shiftKey && demo(g)) { e.preventDefault(); return; }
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
		else if (q('arregla')) { var y = d.querySelector('[name=correo]'); y.value = q('arregla').getAttribute('data-mpq-arregla'); nota(y, ''); y.focus(); }
		else if (q('quitar')) { quita(d); }
		else if (q('pdf')) { d.querySelector('[data-mpq-fp]').click(); }
		// en el celular se piden solo imágenes: si se piden también PDF, Android abre los archivos y no la galería
		else if (q('arch')) { d.querySelector(window.matchMedia('(pointer: coarse)').matches ? '[data-mpq-fi]' : '[data-mpq-ft]').click(); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== ' ' || !e.target.matches) { return; }
		if (e.target.matches('[data-mpt-qr]')) { e.preventDefault(); abre(e.target); }
		else if (e.target.matches('[data-mpt-prueba]')) { e.preventDefault(); demo(e.target); }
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
		if (e.target.name === 'pais') { pais(d); revisa(d.querySelector('[name=tel]')); }
		else if (e.target.type === 'file') { pon(d, e.target.files[0]); e.target.value = ''; }
	});
	document.addEventListener('focusout', function (e) { if (e.target.matches && e.target.matches('.mpq-campo input')) { revisa(e.target); } });
	// mientras corrige, la marca roja se quita apenas queda bien
	document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('.mpq-campo input.mpq-mal') && e.target.value.trim()) { if (e.target.name === 'correo' ? !malCorreo(e.target.value.trim()) : e.target.name !== 'tel' || !malTel(e.target.value.trim(), e.target.form.querySelector('[name=pais]').value)) { nota(e.target, ''); } } });
	document.addEventListener('submit', function (e) {
		if (e.target.matches && e.target.matches('.mpq-form')) { e.preventDefault(); var d = e.target.closest('.mpq'); (d.matches('.mpq-demo') ? enviaDemo : envia)(d); }
	});
	document.addEventListener('paste', function (e) {
		var d = document.querySelector('.mpq[open]:not(.mpq-demo)'), f = d && !d.querySelector('.mpq-dos').open && e.clipboardData && e.clipboardData.files[0];
		if (f && !d.querySelector('.mpq-form').hidden) { e.preventDefault(); pon(d, f); }
	});
	['dragover', 'drop', 'dragleave'].forEach(function (n) {
		document.addEventListener(n, function (e) {
			var d = e.target.closest && e.target.closest('.mpq:not(.mpq-demo)');
			if (!d) { return; }
			e.preventDefault(); // un archivo soltado por fuera del cuadro no debe reemplazar la página
			var z = d.querySelector('[data-mpq-suelta]');
			z.classList.toggle('mpq-sobre', n === 'dragover' && z.contains(e.target));
			if (n === 'drop' && e.dataTransfer.files[0]) { pon(d, e.dataTransfer.files[0]); }
		});
	});
})();
