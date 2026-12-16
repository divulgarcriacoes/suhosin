<?php
/* Uma vez (16/12/2026): versões do logo da Pizzarazzo por cor de fundo (omx_logo_p_*), na conta principal. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dc_pizzarazzo_paleta_v1' ) ) {
			return;
		}
		update_option( 'dc_pizzarazzo_paleta_v1', '1', false );
		$pai = get_user_by( 'email', 'pizzarazzo@giftbrand.com.br' );
		if ( ! $pai ) {
			return;
		}
		foreach ( array( 'laranja' => 123764, 'verde' => 123766, 'vermelho' => 123767, 'bordo' => 123768, 'creme' => 123769, 'preto' => 123770, 'branco' => 123765 ) as $k => $id ) {
			update_user_meta( $pai->ID, 'omx_logo_p_' . $k, $id );
		}
		delete_transient( 'omx_cfg_cache' );
	},
	99
);
