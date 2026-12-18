/* Bloque «AcuiBoot» para el editor de WordPress */
(function (B, el, E, K) {
  var D = window.mpchatB || {}, c = el.createElement;
  B.registerBlockType('mp-chat/acuiboot', {
    title: 'AcuiBoot', description: 'El chat de AcuiBoot o un botón que lo abre.', category: 'widgets', keywords: ['chat', 'acuiboot', 'acuisoft', 'ayuda'],
    icon: c('img', { src: D.cara, width: 24, height: 24, alt: '' }),
    attributes: { modo: { type: 'string', default: 'caja' }, alto: { type: 'number', default: 560 }, programa: { type: 'string', default: '' }, texto: { type: 'string', default: '' } },
    edit: function (p) {
      var a = p.attributes, s = function (k) { return function (v) { var o = {}; o[k] = v; p.setAttributes(o); }; }, pr = E.useBlockProps ? E.useBlockProps() : {};
      return c('div', pr, c(E.InspectorControls, null, c(K.PanelBody, { title: 'AcuiBoot' },
        c(K.SelectControl, { label: 'Cómo se ve', value: a.modo, options: [{ label: 'Chat abierto en la página', value: 'caja' }, { label: 'Botón que abre el chat', value: 'boton' }], onChange: s('modo') }),
        a.modo === 'caja' ? c(K.RangeControl, { label: 'Alto (px)', value: a.alto, min: 380, max: 900, step: 10, onChange: s('alto') }) : c(K.TextControl, { label: 'Texto del botón', value: a.texto, placeholder: 'Chatea con nosotros', onChange: s('texto') }),
        c(K.SelectControl, { label: 'Programa', value: a.programa, options: [{ label: 'Que el visitante escoja', value: '' }, { label: 'AcuiSoft Fish', value: 'fish' }, { label: 'AcuiSuite', value: 'suite' }], onChange: s('programa') }))),
        a.modo === 'boton' ? c('span', { style: { display: 'inline-flex', alignItems: 'center', gap: 10, background: '#0d58b0', color: '#fff', fontWeight: 700, padding: '9px 22px 9px 10px', borderRadius: 99 } }, c('img', { src: D.cara, width: 36, height: 36, alt: '', style: { background: '#fff', borderRadius: '50%', padding: 2 } }), a.texto || 'Chatea con nosotros')
          : c('div', { style: { border: '2px dashed #9cc3ea', borderRadius: 16, padding: 22, textAlign: 'center', fontWeight: 700, color: '#0a2a5e', background: '#f3f8fd' } }, c('img', { src: D.img, height: 90, alt: '', style: { display: 'block', margin: '0 auto 8px' } }), 'El chat de AcuiBoot sale aquí en la página publicada'));
    },
    save: function () { return null; }
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components);
