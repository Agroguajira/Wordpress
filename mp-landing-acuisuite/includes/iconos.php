<?php
/**
 * Íconos SVG del widget. Base: Tabler Icons (licencia MIT, https://tabler.io/icons) y dibujos propios.
 *
 * © mp Landing AcuiSuite · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

final class MPLAS_Iconos {

	/** clave => [ nombre, 'l' (línea) o 'f' (relleno), dibujo ] */
	private static function todos() {
		return [
			'publico' => [ 'Público (grupo de personas)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M8 21v-1a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v1" /><path d="M15 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M17 10h2a2 2 0 0 1 2 2v1" /><path d="M5 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M3 13v-1a2 2 0 0 1 2 -2h2" />' ],
			'enfoque' => [ 'Enfoque (diana)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M11 12a1 1 0 1 0 2 0a1 1 0 1 0 -2 0" /><path d="M12 7a5 5 0 1 0 5 5" /><path d="M13 3.055a9 9 0 1 0 7.941 7.945" /><path d="M15 6v3h3l3 -3h-3v-3l-3 3" /><path d="M15 9l-3 3" />' ],
			'uso' => [ 'Uso (pantalla)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M12 16h-8a1 1 0 0 1 -1 -1v-10a1 1 0 0 1 1 -1h16a1 1 0 0 1 1 1v8" /><path d="M15 19l2 2l4 -4" /><path d="M7 20h4" /><path d="M9 16v4" />' ],
			'alimentacion' => [ 'Alimentación (pez)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M16.69 7.44a6.973 6.973 0 0 0 -1.69 4.56c0 1.747 .64 3.345 1.699 4.571" /><path d="M2 9.504c7.715 8.647 14.75 10.265 20 2.498c-5.25 -7.761 -12.285 -6.142 -20 2.504" /><path d="M18 11v.01" /><path d="M11.5 10.5c-.667 1 -.667 2 0 3" />' ],
			'agua' => [ 'Agua (gota)', 'f', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M10.708 2.372a2.382 2.382 0 0 0 -.71 .686l-4.892 7.26c-1.981 3.314 -1.22 7.466 1.767 9.882c2.969 2.402 7.286 2.402 10.254 0c2.987 -2.416 3.748 -6.569 1.795 -9.836l-4.919 -7.306c-.722 -1.075 -2.192 -1.376 -3.295 -.686z" />' ],
			'finanzas' => [ 'Finanzas (dinero)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2" /><path d="M9 5a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2a2 2 0 0 1 -2 2h-2a2 2 0 0 1 -2 -2" /><path d="M14 11h-2.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3h-2.5" /><path d="M12 17v1m0 -8v1" />' ],
			'produccion' => [ 'Producción (registro)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2" /><path d="M9 5a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2a2 2 0 0 1 -2 2h-2a2 2 0 0 1 -2 -2" /><path d="M9 17v-4" /><path d="M12 17v-1" /><path d="M15 17v-2" /><path d="M12 17v-1" />' ],
			'productividad' => [ 'Productividad (barras)', 'l', '<path d="M3 21v-4h3v4zM9 21v-7h3v7zM15 21v-10h3v10z" fill="currentColor"/><path d="M3 12l5-4 4 2 8-7"/><path d="M15 3h5v5"/>' ],
			'costos' => [ 'Costos (monedas)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M9 14c0 1.657 2.686 3 6 3s6 -1.343 6 -3s-2.686 -3 -6 -3s-6 1.343 -6 3" /><path d="M9 14v4c0 1.656 2.686 3 6 3s6 -1.344 6 -3v-4" /><path d="M3 6c0 1.072 1.144 2.062 3 2.598s4.144 .536 6 0c1.856 -.536 3 -1.526 3 -2.598c0 -1.072 -1.144 -2.062 -3 -2.598s-4.144 -.536 -6 0c-1.856 .536 -3 1.526 -3 2.598" /><path d="M3 6v10c0 .888 .772 1.45 2 2" /><path d="M3 11c0 .888 .772 1.45 2 2" />' ],
			'hoja' => [ 'Hoja', 'f', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M3.055 14.328l-.018 -.168l-.004 -.043a11 11 0 0 1 -.047 -1.12c.018 -6.29 4.29 -9.997 13 -9.997h4.014a1 1 0 0 1 1 1l-.002 2.057c-.498 8.701 -4.74 12.943 -11.998 12.943h-2.631a16 16 0 0 0 -.375 2.11a1 1 0 1 1 -1.988 -.22q .174 -1.568 .58 -2.947l-.118 -.146l-.208 -.28l-.157 -.229l-.182 -.293l-.098 -.171l-.065 -.122a6 6 0 0 1 -.397 -.941l-.072 -.237l-.085 -.327l-.057 -.268l-.043 -.242zm8.539 -4.242c-2.845 1.265 -4.854 3.13 -6.108 5.583q .098 .2 .218 .4l.185 .281l.07 .097q .12 .164 .258 .329l.197 .224h.649c1.037 -2.271 2.777 -3.946 5.343 -5.086a1 1 0 0 0 -.812 -1.828" />' ],
			'engranaje' => [ 'Engranaje', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065" /><path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" />' ],
			'robot' => [ 'Robot', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M18 4a3 3 0 0 1 3 3v8a3 3 0 0 1 -3 3h-5l-5 3v-3h-2a3 3 0 0 1 -3 -3v-8a3 3 0 0 1 3 -3h12" /><path d="M9.5 9h.01" /><path d="M14.5 9h.01" /><path d="M9.5 13a3.5 3.5 0 0 0 5 0" />' ],
			'pollo' => [ 'Pollo', 'f', '<path d="M2.4 9.2l2.3-1.6A4.6 4.6 0 0 1 13.6 8c.3 1.200 1 1.900 2 2.200 2 .5 3.700-.5 5.100-2.400 .5-.6 1.300-.3 1.300 .5 0 6.200-3.700 10.700-8.800 11.200V21h1.300a.8.8 0 0 1 0 1.500H9a.8.8 0 0 1 0-1.500h2.500v-1.600C6.700 18.700 4.300 15.500 4.400 11.200z"/>' ],
			'cerdo' => [ 'Cerdo', 'f', '<path fill-rule="evenodd" d="M4.200 3.200c2-.2 3.600.3 4.700 1.300a10 10 0 0 1 6.200 0c1.100-1 2.700-1.500 4.700-1.300.5 0 .8.500.6 1-.4 1.500-.9 2.700-1.700 3.600A7.800 7.800 0 0 1 20.500 12.500c0 4.700-3.800 8-8.500 8s-8.500-3.300-8.500-8c0-1.700.6-3.300 1.800-4.700-.8-.9-1.300-2.100-1.700-3.600-.2-.5.100-1 .6-1zM8.300 9.300a1.100 1.100 0 1 0 0 2.200 1.100 1.100 0 0 0 0-2.200zM15.700 9.300a1.100 1.100 0 1 0 0 2.200 1.100 1.100 0 0 0 0-2.200zM12 12.300c-2.300 0-4.100 1.200-4.100 2.900s1.800 2.900 4.100 2.900 4.100-1.200 4.100-2.900-1.800-2.900-4.100-2.900zM10.500 14.200a.9.900 0 1 1 0 1.900.9.900 0 0 1 0-1.900zM13.500 14.200a.9.900 0 1 1 0 1.900.9.900 0 0 1 0-1.900z"/>' ],
			'asesor' => [ 'Asesor (casco)', 'l', '<path d="M6 8a6 6 0 0 1 12 0M4.800 8h14.400M10.300 2.300V5M13.700 2.300V5M7 8v2.500a5 5 0 0 0 10 0V8M3 22v-2a5.500 5.500 0 0 1 5.500-5.500h7A5.500 5.500 0 0 1 21 20v2zM8 14.500V22M16 14.500V22M8 18.500h8"/>' ],
			'productor' => [ 'Productor (sombrero)', 'l', '<path d="M8 6.500C8 3.800 9.600 2 12 2s4 1.800 4 4.500M3 7.300c2.600 1.300 5.600 1.900 9 1.900s6.400-.6 9-1.900c-2-1-3.300-1.200-5-1.400H8c-1.700.2-3 .4-5 1.400zM7.300 9v1.500a4.700 4.700 0 0 0 9.400 0V9M3 22v-2a5.500 5.500 0 0 1 5.500-5.500h7A5.500 5.500 0 0 1 21 20v2zM8.500 14.500v3.500h7v-3.500M7.500 22v-4h9v4"/>' ],
			'reloj' => [ 'Reloj', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" /><path d="M12 7v5l3 3" />' ],
			'escudo' => [ 'Escudo', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M11.46 20.846a12 12 0 0 1 -7.96 -14.846a12 12 0 0 0 8.5 -3a12 12 0 0 0 8.5 3a12 12 0 0 1 -.09 7.06" /><path d="M15 19l2 2l4 -4" />' ],
			'estrella' => [ 'Estrella', 'f', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M8.243 7.34l-6.38 .925l-.113 .023a1 1 0 0 0 -.44 1.684l4.622 4.499l-1.09 6.355l-.013 .11a1 1 0 0 0 1.464 .944l5.706 -3l5.693 3l.1 .046a1 1 0 0 0 1.352 -1.1l-1.091 -6.355l4.624 -4.5l.078 -.085a1 1 0 0 0 -.633 -1.62l-6.38 -.926l-2.852 -5.78a1 1 0 0 0 -1.794 0l-2.853 5.78z" />' ],
			'soporte' => [ 'Soporte (audífonos)', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M4 14v-3a8 8 0 1 1 16 0v3" /><path d="M18 19c0 1.657 -2.686 3 -6 3" /><path d="M4 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3" /><path d="M15 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3" />' ],
			'mundo' => [ 'Mundo', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" /><path d="M3.6 9h16.8" /><path d="M3.6 15h16.8" /><path d="M11.5 3a17 17 0 0 0 0 18" /><path d="M12.5 3a17 17 0 0 1 0 18" />' ],
			'tractor' => [ 'Tractor', 'l', '<path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M3 15a4 4 0 1 0 8 0a4 4 0 1 0 -8 0" /><path d="M7 15l0 .01" /><path d="M17 17a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M10.5 17l6.5 0" /><path d="M20 15.2v-4.2a1 1 0 0 0 -1 -1h-6l-2 -5h-6v6.5" /><path d="M18 5h-1a1 1 0 0 0 -1 1v4" />' ],
		];
	}

	public static function opciones() {
		return array_combine( array_keys( self::todos() ), array_column( self::todos(), 0 ) );
	}

	/** Devuelve el SVG del ícono, o vacío si no existe. */
	public static function svg( $clave ) {
		$t = self::todos();
		if ( ! is_string( $clave ) || ! isset( $t[ $clave ] ) ) {
			return '';
		}
		$pinta = 'l' === $t[ $clave ][1]
			? 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"'
			: 'fill="currentColor"';
		return '<svg class="mpas-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false" ' . $pinta . '>' . $t[ $clave ][2] . '</svg>';
	}
}
