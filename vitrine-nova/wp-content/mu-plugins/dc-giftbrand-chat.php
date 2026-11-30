<?php
/*
 * Chat Tawk.to das lojas Ouro Moderno (enderecos *.giftbrand.com.br):
 * o plugin do Tawk.to continua o mesmo, mas nesses enderecos ele usa o chat da Ouro Moderno
 * (6b0dcdaa69e4113cb72c374a / 1k8mumoo7) no lugar do chat da Divulgar. No divulgarcriacoes.com.br nada muda.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcgbc_host_gift() {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	return (bool) preg_match( '/(^|\.)giftbrand\.com\.br$/', $h );
}

add_filter(
	'pre_option_tawkto-embed-widget-page-id',
	function ( $v ) {
		return ( dcgbc_host_gift() && ! is_admin() ) ? '6b0dcdaa69e4113cb72c374a' : $v;
	}
);
add_filter(
	'pre_option_tawkto-embed-widget-widget-id',
	function ( $v ) {
		return ( dcgbc_host_gift() && ! is_admin() ) ? '1k8mumoo7' : $v;
	}
);
