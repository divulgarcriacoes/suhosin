<?php
/* Uma vez (16/12/2026): marca a conta 358 (Turismo Teste) com omx_fora_lista = 1: some da lista Franquias e das contagens do Painel da Matriz,
   mas continua na rede (loja, categoria e a sincronização de "tirar SKU" não mudam). Para desfazer: apagar o meta omx_fora_lista da conta. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dc_turismo_teste_fora_lista' ) ) {
			return;
		}
		update_option( 'dc_turismo_teste_fora_lista', '1', false );
		$u = get_user_by( 'id', 358 );
		if ( $u && 'turismo-teste' === $u->user_login ) {
			update_user_meta( 358, 'omx_fora_lista', '1' );
		}
	},
	99
);
