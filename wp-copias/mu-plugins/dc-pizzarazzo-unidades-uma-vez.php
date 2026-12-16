<?php
/* Uma vez (16/12/2026): cria as 5 unidades da Pizzarazzo como contas filhas (omx_parent = conta da Pizzarazzo), logins pizzarazzo-<slug>@giftbrand.com.br.
   IDs na opcao dc_pizzarazzo_unidades_ids. Dados passados pelo Walter (CNPJ, e-mail e telefone de cada unidade). */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dc_pizzarazzo_unidades_v1' ) ) {
			return;
		}
		update_option( 'dc_pizzarazzo_unidades_v1', '1', false ); // trava antes de criar
		$pai = get_user_by( 'email', 'pizzarazzo@giftbrand.com.br' );
		if ( ! $pai ) {
			update_option( 'dc_pizzarazzo_unidades_v1', '0', false );
			return;
		}
		$pid = (int) $pai->ID;
		$un  = array(
			array( 'rio-preto', 'Rio Preto', 'São José do Rio Preto', 'SP', '64.092.306/0001-06', 'riopreto@pizzarazzo.com.br', '' ),
			array( 'cuiaba', 'Cuiabá', 'Cuiabá', 'MT', '65.081.756/0001-58', 'cuiaba@pizzarazzo.com.br', '65 98161-9797' ),
			array( 'severinia', 'Severinía', 'Severinía', 'SP', '45.910.179/0001-52', 'pizzarazzoseverinia@gmail.com', '17 99610-2029' ),
			array( 'olimpia', 'Olimpía', 'Olimpía', 'SP', '39.270.838/0001-30', 'pizzarazzoolimpia@gmail.com', '17 99268-4433' ),
			array( 'franchising', 'Franchising', '', '', '54.187.517/0001-60', 'pizzarazzofranquias@gmail.com', '17 98199-0195' ),
		);
		$ids = array();
		foreach ( $un as $d ) {
			$mail = 'pizzarazzo-' . $d[0] . '@giftbrand.com.br';
			$nome = 'Pizzarazzo ' . $d[1];
			if ( get_user_by( 'login', $mail ) ) {
				continue;
			}
			$uid = wp_insert_user(
				array(
					'user_login'   => $mail,
					'user_email'   => $mail,
					'user_pass'    => wp_generate_password( 24 ),
					'display_name' => $nome,
					'first_name'   => $d[1],
					'last_name'    => 'Pizzarazzo',
					'role'         => 'escola',
				)
			);
			if ( is_wp_error( $uid ) ) {
				continue;
			}
			$meta = array(
				'omx_escola'      => $nome,
				'omx_parent'      => $pid,
				'omx_status'      => 'aprovada',
				'omx_aprovada_em' => current_time( 'mysql' ),
				'omx_rede'        => 'franquear',
				'omx_origem'      => 'Criada pela Giftbrand (unidades da Pizzarazzo)',
				'omx_cidade'      => $d[2],
				'omx_cnpj'        => $d[4],
				'billing_cnpj'    => preg_replace( '/\D/', '', $d[4] ),
				'billing_company' => $nome,
				'billing_city'    => $d[2],
				'billing_state'   => $d[3],
				'billing_email'   => $d[5],
				'billing_phone'   => $d[6],
				'omx_tel'         => $d[6],
				'omx_instagram'   => '',
			);
			foreach ( $meta as $k => $v ) {
				update_user_meta( $uid, $k, $v );
			}
			$ids[ $d[0] ] = (int) $uid;
		}
		update_option( 'dc_pizzarazzo_unidades_ids', $ids, false );
		delete_transient( 'omx_cfg_cache' );
	},
	99
);
