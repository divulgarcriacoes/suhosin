<?php
/* Uma vez (16/12/2026): remove a conta 407 (agaxtur@giftbrand.com.br), criada por engano como unidade da Franquear. Agaxtur não é da Franquear. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dc_agaxtur407_removida' ) ) {
			return;
		}
		update_option( 'dc_agaxtur407_removida', '1', false );
		$u = get_user_by( 'id', 407 );
		if ( ! $u || 'agaxtur@giftbrand.com.br' !== $u->user_login || user_can( $u, 'manage_options' ) ) {
			update_option( 'dc_agaxtur407_resultado', 'nao_removida', false );
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		update_option( 'dc_agaxtur407_resultado', wp_delete_user( 407 ) ? 'removida' : 'falhou', false );
		delete_transient( 'omx_cfg_cache' );
	},
	99
);
