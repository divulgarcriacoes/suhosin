<?php
/*
 * Telefone/WhatsApp exclusivo da GiftBrand nos enderecos *.giftbrand.com.br: (11) 98186-3363.
 * Troca so os contatos do site (botoes e links de WhatsApp, telefone do rodape e dos dados para o Google).
 * O telefone que cada escola cadastrou para sair na arte nao muda.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcgbt_host_gift() {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	return (bool) preg_match( '/(^|\.)giftbrand\.com\.br$/', $h );
}

function dcgbt_troca( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$de = array(
		'wa.me/5515981543186',
		'api.whatsapp.com/send?phone=5515981543186',
		'api.whatsapp.com/send/?phone=5515981543186',
		'tel:+5515981543186',
		'tel:5515981543186',
		'tel:15981543186',
		'"telephone":"+55-15-98154-3186"',
		'>(15) 98154-3186</a>',
		'>(15) 98154-3186<',
		'site%20da%20Divulgar%20Cria%C3%A7%C3%B5es',
	);
	$para = array(
		'wa.me/5511981863363',
		'api.whatsapp.com/send?phone=5511981863363',
		'api.whatsapp.com/send/?phone=5511981863363',
		'tel:+5511981863363',
		'tel:5511981863363',
		'tel:11981863363',
		'"telephone":"+55-11-98186-3363"',
		'>(11) 98186-3363</a>',
		'>(11) 98186-3363<',
		'site%20da%20GiftBrand',
	);
	return str_replace( $de, $para, $html );
}

add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() || ! dcgbt_host_gift() ) {
			return;
		}
		ob_start( 'dcgbt_troca' );
	},
	0
);
