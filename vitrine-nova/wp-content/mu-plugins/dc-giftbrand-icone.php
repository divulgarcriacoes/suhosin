<?php
/*
 * Ícone da aba (favicon) nos endereços GiftBrand (*.giftbrand.com.br, ex.: ouromoderno.giftbrand.com.br):
 * mostra o símbolo da GiftBrand (presente verde) no lugar do ícone da Divulgar.
 * O ícone quadrado (512 px, fundo transparente) é recortado uma vez do logo vertical da GiftBrand
 * (uploads/2026/10/logo-gift-brand-vertical.png) e fica em uploads/2026/11/giftbrand-icone-512.png.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcgbi_host_gift() {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	return (bool) preg_match( '/(^|\.)giftbrand\.com\.br$/', $h );
}

function dcgbi_url() {
	$up  = wp_upload_dir();
	$dst = trailingslashit( $up['basedir'] ) . '2026/11/giftbrand-icone-512.png';
	if ( ! file_exists( $dst ) && function_exists( 'imagecreatefrompng' ) ) {
		$src = trailingslashit( $up['basedir'] ) . '2026/10/logo-gift-brand-vertical.png';
		$im  = file_exists( $src ) ? @imagecreatefrompng( $src ) : false; // phpcs:ignore
		if ( $im ) {
			$o = imagecreatetruecolor( 512, 512 );
			imagealphablending( $o, false );
			imagesavealpha( $o, true );
			imagefill( $o, 0, 0, imagecolorallocatealpha( $o, 0, 0, 0, 127 ) );
			imagealphablending( $o, true );
			/* símbolo do presente: x 440 a 1060 e y 0 a 610 no logo vertical (1501 x 997) */
			imagecopyresampled( $o, $im, 0, 8, 440, 0, 512, 504, 620, 610 );
			imagealphablending( $o, false );
			imagepng( $o, $dst );
			imagedestroy( $o );
			imagedestroy( $im );
		}
	}
	return file_exists( $dst ) ? trailingslashit( $up['baseurl'] ) . '2026/11/giftbrand-icone-512.png' : '';
}

add_filter(
	'get_site_icon_url',
	function ( $url, $size ) {
		if ( ! dcgbi_host_gift() ) {
			return $url;
		}
		$u = dcgbi_url();
		return '' !== $u ? $u : $url;
	},
	1000,
	2
);

/* Se o tema/snippet não usar o ícone do site, coloca o da GiftBrand direto no <head>. */
add_action(
	'wp_head',
	function () {
		if ( ! dcgbi_host_gift() || has_site_icon() ) {
			return;
		}
		$u = dcgbi_url();
		if ( '' !== $u ) {
			echo '<link rel="icon" href="' . esc_url( $u ) . '" sizes="512x512">' . "\n"; // phpcs:ignore
		}
	},
	100
);
