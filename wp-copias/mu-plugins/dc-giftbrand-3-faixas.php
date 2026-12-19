<?php
/**
 * Plugin Name: DC Giftbrand - so 3 faixas de preco
 * Description: Nas lojas Giftbrand (giftbrand.com.br e subdominios) a tabela de quantidade tem so 3 faixas (x1, x2, x5 do pedido minimo); acima da 3a vale o preco da 3a. O divulgarcriacoes.com.br nao muda.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcg3_host_giftbrand() {
	if ( empty( $_SERVER['HTTP_HOST'] ) ) { // phpcs:ignore
		return false;
	}
	$h = strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ); // phpcs:ignore
	return 'giftbrand.com.br' === $h || ( strlen( $h ) > 17 && '.giftbrand.com.br' === substr( $h, -17 ) );
}

add_filter(
	'dcprice_discount_curve',
	function ( $curve ) {
		if ( ! is_array( $curve ) || ! dcg3_host_giftbrand() ) {
			return $curve;
		}
		$out = array();
		foreach ( array( 1, 2, 5 ) as $m ) {
			if ( isset( $curve[ $m ] ) ) {
				$out[ $m ] = $curve[ $m ];
			}
		}
		return count( $out ) === 3 ? $out : $curve;
	},
	99
);
