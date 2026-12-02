<?php
/*
 * Zoom da foto do produto (passar o mouse): 2,5x o tamanho da foto (antes 1x).
 * O logo das lojas (mockup dc-ouro-logo-mockup.php) acompanha, porque se posiciona em cima da foto ampliada (zoomImg).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_filter(
	'woocommerce_single_product_zoom_options',
	function ( $o ) {
		$o            = is_array( $o ) ? $o : array();
		$o['magnify'] = 2.5;
		return $o;
	}
);
