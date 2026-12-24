# mp Landing: traspaso

Estado al 23/12/2026: aprobado y autorizado por la persona («Programa»). **No hay código del plugin escrito.** Esta carpeta es material de trabajo: no va en el plugin ni en `main`.

## Qué pidió la persona

Un plugin de WordPress para Elementor que haga la página como se ve en el HTML que envió, **sin el menú principal ni el banner**. El HTML trae toda la página como una sola imagen de 1024 x 1536 (`diseno-del-html.webp`), así que se rehace por secciones, con texto real.

## Nombre y criterios aprobados

| Dato | Valor |
|---|---|
| Nombre | mp Landing |
| Carpeta y archivo principal | `mp-landing/mp-landing.php` |
| Paquete | `dist/mp-landing-1.0.0.zip` |
| Página del panel | `mp-landing` |
| Widget | «MP Landing», id `mp_landing`, categoría `mp-widgets` |
| Prefijo de clases y constantes | `MPLAND` |
| Clases CSS (propuesta) | `mpl-` |
| Versión inicial | 1.0.0 |

- Va dentro de «Plugins AG», con las pestañas Inicio y Actualizaciones, los créditos y el logo de la familia, y un logo propio en `marca/mp-landing-logo-128.png` y `-256.png`.
- Agregar `'mp-landing': 'MPLAND'` a `PLUGINS` en `herramientas/familia/aplicar.py` y ejecutarlo con `mp-landing`.
- Empaquetar con `python3 herramientas/empaquetar-plugin.py mp-landing mp-landing`. Agregar la fila en el README. Todo en el mismo commit en `main`.
- La primera instalación es a mano, en Plugins > Añadir nuevo. Después se actualiza desde el repositorio.
- `mp-imagen-descripcion` sirve de modelo para el archivo principal y el panel.

## Secciones, en orden

Los textos exactos se leen en `diseno-del-html.webp`.

1. «Conoce nuestras soluciones principales»: tarjetas de AcuiSuite y AcuiSoft Fish, cada una con logo, lema, portátil con su pantalla, 6 características y botón.
2. «¿Cuál es la diferencia?»: texto y tabla de 7 filas (Público objetivo, Enfoque, Uso, Alimentación, Agua, Finanzas, Producción).
3. «¿Para quién es cada solución?»: dos listas de 5 puntos. Al lado, la tarjeta de AcuiBoot.
4. «El Ecosistema AcuiSoft»: tarjetas de Fish, Chicken y Pig (estas dos con «Próximamente») y AcuiBoot.
5. «Beneficios de nuestro ecosistema»: franja azul con olas, 5 beneficios y botón «Solicita una demostración».

El diseño dice «granjas piscíciolas» en la tarjeta de Fish: escribir «piscícolas».

## Plan sugerido (sin confirmar con la persona)

- Un solo widget, con un interruptor por sección y con textos, imágenes, colores y enlaces editables.
- Íconos en SVG, portátil en CSS y letra Noto Sans incluida en el plugin (licencia OFL; en npm, `@fontsource-variable/noto-sans`).
- «Conocer AcuiSuite» a `https://acuisoft.com/herramientas/` y «Conocer AcuiSoft Fish» a `#planes`.
- «Solicita una demostración» a `/#prueba-gratis`. mp Tabla de Precios abre su formulario con ese enlace solo si su tabla está en la misma página; si no, el enlace lleva al inicio.

## Imágenes

- Logos de AcuiSuite y Fish: `mp-tabla-de-precios/assets/img/`. AcuiBoot: `marca/acuiboot-logo.png` (512 px).
- Tilapia roja: `https://www.acuisoft.com/wp-content/uploads/2021/07/Tilapia-Roja22.png` (800 x 600).
- `gallo-ampliado-4x.png`: ampliado con ESRGAN; le falta quitar el fondo. Un primer recorte automático se comió la parte de atrás de la cabeza, y abajo se ve la insignia «Próximamente».
- `gallo-original.png` y `cerdo-original.png`: recortes del diseño, en baja resolución. El cerdo no se alcanzó a ampliar.
- Pantallas de los portátiles: no hay versión nítida; en el diseño se leen mal. Sirven capturas reales o rehacerlas. Los íconos de los tableros no están aquí porque este repositorio es público: pedirlos a la persona.

## Falta

1. Terminar gallo y cerdo, y hacer las dos pantallas.
2. Logo propio de mp Landing.
3. Programar el plugin.
4. Probarlo en computador, tablet y celular.
5. Publicarlo en `main` con su paquete.
