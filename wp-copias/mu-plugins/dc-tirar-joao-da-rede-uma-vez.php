<?php
/* Uma vez (16/12/2026): tira a conta 341 (JOAO TESTE, tv@divulgarcriacoes.com.br) da lista Franquias da Franquear, sem apagar o usuário (tem pedido e conteúdos).
   Valores antigos ficam na opção dc_joao341_meta_antiga (para desfazer: gravar de volta omx_escola e omx_status). */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dc_joao341_removido' ) ) {
			return;
		}
		update_option( 'dc_joao341_removido', '1', false );
		$u = get_user_by( 'id', 341 );
		if ( ! $u || 'tv@divulgarcriacoes.com.br' !== $u->user_email || user_can( $u, 'manage_options' ) ) {
			return;
		}
		$antigo = array();
		foreach ( array( 'omx_escola', 'omx_status', 'omx_rede' ) as $k ) {
			$antigo[ $k ] = get_user_meta( 341, $k, true );
			delete_user_meta( 341, $k );
		}
		update_option( 'dc_joao341_meta_antiga', $antigo, false );
		delete_transient( 'omx_cfg_cache' );
	},
	99
);
