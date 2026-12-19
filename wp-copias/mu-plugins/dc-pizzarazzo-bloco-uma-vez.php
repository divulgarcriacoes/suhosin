<?php
/* Uma vez (16/12/2026): a Pizzarazzo mostra na home o bloco "Personalize do seu jeito" do Turismo (sacola, estojo, nécessaire, porta-moedas). Meta omx_bloco_turismo na conta principal. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dc_pizzarazzo_bloco_v1' ) ) {
			return;
		}
		update_option( 'dc_pizzarazzo_bloco_v1', '1', false );
		$u = get_user_by( 'email', 'pizzarazzo@giftbrand.com.br' );
		if ( $u ) {
			update_user_meta( $u->ID, 'omx_bloco_turismo', '1' );
		}
	},
	99
);
