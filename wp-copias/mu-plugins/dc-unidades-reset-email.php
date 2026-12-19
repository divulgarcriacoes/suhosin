<?php
/**
 * Unidades (contas filhas, omx_parent) tem login @giftbrand.com.br sem caixa de e-mail.
 * O e-mail de redefinicao de senha vai para o e-mail real da unidade (billing_email).
 * Para desligar: apague este arquivo.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
function dcur_destino( $to ) {
	$lista = is_array( $to ) ? $to : explode( ',', (string) $to );
	$novo  = array();
	$mudou = false;
	foreach ( $lista as $e ) {
		$e = trim( (string) $e );
		if ( preg_match( '/<([^>]+)>/', $e, $m ) ) {
			$e = $m[1];
		}
		$u = ( '' !== $e && is_email( $e ) ) ? get_user_by( 'email', $e ) : false;
		if ( $u && (int) get_user_meta( $u->ID, 'omx_parent', true ) > 0 ) {
			$r = sanitize_email( (string) get_user_meta( $u->ID, 'billing_email', true ) );
			if ( $r && is_email( $r ) && false === strpos( $r, '@giftbrand.' ) ) {
				$e     = $r;
				$mudou = true;
			}
		}
		$novo[] = $e;
	}
	return $mudou ? $novo : $to;
}
add_filter(
	'wp_mail',
	function ( $a ) {
		if ( empty( $a['to'] ) ) {
			return $a;
		}
		$txt = ( isset( $a['subject'] ) ? (string) $a['subject'] : '' ) . ' ' . ( isset( $a['message'] ) ? (string) $a['message'] : '' );
		if ( false === strpos( $txt, 'key=' ) || ( false === stripos( $txt, 'login=' ) && false === stripos( $txt, 'senha' ) && false === stripos( $txt, 'password' ) ) ) {
			return $a;
		}
		$a['to'] = dcur_destino( $a['to'] );
		return $a;
	},
	1
);
