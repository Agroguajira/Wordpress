=== mp Slider ===
Contributors: agroguajira
Tags: slider, elementor, carousel, slides, efectos
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.9.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Slider para Elementor con múltiples efectos de transición y panel de configuración global.

== Description ==

mp Slider añade el widget «mp Slider» a Elementor (categoría «mp Plugins»).

Efectos de transición:

* Desvanecer (Fade)
* Deslizar horizontal y vertical
* Parallax
* Zoom de entrada y de salida
* Voltear (Flip 3D)
* Cubo 3D
* Cortina
* Círculo revelador
* Desenfoque
* Ken Burns
* Aleatorio

Además:

* Panel de configuración global en el menú «mp Slider» con vista previa en vivo.
* Cada widget puede usar la configuración global o sobrescribirla, y cada diapositiva puede tener su propio efecto.
* Animaciones del texto (aparecer hacia arriba, abajo, izquierda, derecha o zoom).
* Reproducción automática, pausa al pasar el ratón, bucle, flechas, puntos, barra de progreso, teclado y deslizamiento táctil.
* Estilos de Elementor: altura responsive, colores, tipografías, alineación y botón.
* Sin dependencias externas (JavaScript propio, sin jQuery en el sitio público).
* Respeta «prefers-reduced-motion».

== Installation ==

1. Sube la carpeta `mp-slider` a `/wp-content/plugins/` o instala el .zip desde Plugins › Añadir nuevo › Subir plugin.
2. Activa el plugin. Elementor debe estar activo.
3. Ajusta los valores globales en el menú «mp Slider».
4. En Elementor, arrastra el widget «mp Slider» y añade tus diapositivas.

== Changelog ==

= 1.9.7 =
* Los logos del panel llevan la versión en su dirección, así el navegador muestra siempre el logo nuevo y no una copia guardada de antes.

= 1.9.6 =
* Menú agrupado: el plugin aparece dentro del elemento «Plugins AG» de la barra lateral, junto a los demás plugins de Agroindustriales de la Guajira. «Plugins AG» muestra el globo con el total de actualizaciones y una página Inicio con todos los plugins instalados.
* Ícono de la barra lateral nuevo: el logo AG completo, en blanco y sin borde.
* La dirección del panel no cambia (admin.php?page=mp-slider).

= 1.9.5 =
* Ícono nuevo del plugin en la cabecera del panel y en la pantalla de actualizaciones de WordPress.

= 1.9.4 =
* Logo nuevo de mp Slider (el diseñado por Agroindustriales de la Guajira) en la cabecera del panel y en la pantalla de actualizaciones de WordPress.

= 1.9.3 =
* Nueva identidad de la familia de plugins de Agroindustriales de la Guajira.
* Barra lateral de WordPress: ícono con la silueta AG (WordPress lo colorea solo: normal, al pasar el ratón y activo).
* Cabecera del panel y pantalla de actualizaciones: logo propio de mp Slider (pieza de plugin con pantalla, flechas y puntos).
* Créditos (panel, editor y sitio): nuevo logo de la familia (AG + WordPress).

= 1.9.2 =
* Actualizaciones más robustas: si GitHub no entrega el paquete por la API, se descarga desde raw.githubusercontent.com; si el aviso de actualización era antiguo, se vuelve a consultar y se descarga la última versión publicada.
* El repositorio conserva los paquetes de las últimas versiones, para que un aviso antiguo nunca apunte a un archivo inexistente.

= 1.9.1 =
* El menú «mp Slider» del escritorio muestra el globo naranja de WordPress con un «1» cuando hay una versión nueva, igual que «Plugins».

= 1.9.0 =
* Nuevo: «Ubicación del texto» (Contenido › Contenido visible): sobre la imagen o en una franja debajo de la imagen, para que el título, la descripción y el botón no la tapen.
* Nuevo: sección Estilo › Franja inferior con alto (por dispositivo), color de fondo, borde superior e inferior (grosor y color) y relleno.
* Nuevo: posición de paginación «En la franja inferior (debajo del texto)».

= 1.8.0 =
* Todas las opciones de flechas, paginación, barra de progreso y botón pausa / reproducir están ahora juntas en la pestaña Estilo, cada una en su sección.
* Paginación: mover libremente en horizontal y vertical (X / Y, por dispositivo), escala general, opacidad general, de inactivos y del activo en %.
* Paginación: efectos del activo (se llena con el tiempo, pulso, brillo, rombo, rebote, anillo exterior), efecto al pasar el ratón (crecer, elevar, resaltar) y velocidad de la animación.
* Flechas: mover en vertical (Y) y opacidad en % (normal y al pasar el ratón).
* Nuevo botón pausa / reproducir con posición, forma, tamaños, X / Y, colores, opacidad en %, mostrar al pasar el ratón y visibilidad por dispositivo.
* Barra de progreso: opacidad en %.
* «Pausar con el cursor encima» explicado en el widget y en el panel: con «No» el banner sigue pasando aunque el cursor esté encima.

= 1.7.1 =
* Corregido: los avisos de WordPress y de otros plugins aparecían dentro de la cabecera oscura del panel con el texto casi ilegible. Ahora se muestran encima, con su estilo normal.
* El aviso «se actualizó correctamente» ya no se repite al recargar la página.

= 1.7.0 =
* Nuevo: cada diapositiva admite dos imágenes: horizontal (PC y tablet horizontal) y vertical (celular y tablet vertical). La vertical es opcional; si falta se usa la horizontal. La altura automática sigue a la imagen que se muestra.
* Nuevo: sección «Diseño de la navegación» con 6 iconos de flecha, 4 formas, 6 posiciones, mostrar al pasar el ratón y visibilidad por dispositivo.
* Nuevo: paginación de 5 tipos (puntos, líneas, números, fracción y miniaturas), 5 estilos de puntos, 9 posiciones (incluida debajo del slider) y visibilidad por dispositivo.
* Nuevo: pestañas de estilo «Flechas», «Paginación» y «Barra de progreso» con tamaños, distancias, separación, bordes y colores normal / al pasar el ratón / activo.
* Barra de progreso arriba o abajo, con grosor y colores.

= 1.6.0 =
* Las versiones nuevas se detectan solas al abrir el escritorio, Plugins, Actualizaciones o el panel de mp Slider (como máximo cada 15 minutos), sin pulsar «Buscar actualizaciones ahora».
* Aviso en el escritorio cuando hay una versión nueva.
* Nuevo interruptor «Actualizar automáticamente» en la pestaña Actualizaciones (usa las actualizaciones automáticas de WordPress).

= 1.5.0 =
* La actualización se hace dentro del panel de mp Slider, con barra de progreso, sin salir a otras pantallas de WordPress. Al terminar recarga la pestaña Actualizaciones.

= 1.4.0 =
* Panel de configuración organizado en pestañas: Transiciones, Reproducción, Navegación, Apariencia y Actualizaciones.

= 1.3.0 =
* Corregido: «Altura», «Color de acento» y «Color de la capa» del widget no se aplicaban porque los valores globales tenían prioridad. Ahora la altura responsive funciona en ordenador, tablet y móvil.
* Nuevo: Estilo › Slider › Altura › «Automática según la imagen». El slider toma la proporción de la imagen y no deja franjas en ningún dispositivo.
* La altura fija ahora admite valores desde 10 px.

= 1.2.0 =
* Nuevo: actualizaciones automáticas desde GitHub. WordPress avisa cuando hay una versión nueva y la instala con un clic desde Plugins o desde el panel de mp Slider.
* Nuevo: sección «Actualizaciones» en el panel con botón «Buscar actualizaciones ahora» y token opcional para repositorios privados.

= 1.1.0 =
* Nuevo: interruptores «Mostrar título», «Mostrar descripción» y «Mostrar botón» (Contenido › Contenido visible).
* Nuevo: opción «Capa oscura sobre la imagen» en el widget (Estilo › Slider) y en el panel global.
* Nuevo: opción «Toda la diapositiva es enlace».

= 1.0.0 =
* Primera versión.

== Créditos ==

© mp Slider · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
