<?php
/* Uma vez (16/12/2026): cria a loja Pizzarazzo na rede Franquear (Padrão Alta Linha = Padrão das franquias, sem segmento).
   Logos na Mídia: 123764 colorido (laranja), 123765 branco. Login: pizzarazzo@giftbrand.com.br (senha pelo "esqueci a senha"). */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dc_pizzarazzo_criada' ) || ! function_exists( 'dcom_loja_garantir_cat' ) || ! taxonomy_exists( 'product_cat' ) ) {
			return;
		}
		update_option( 'dc_pizzarazzo_criada', '1', false ); // trava antes: duas aberturas de página ao mesmo tempo não rodam juntas
		$mail = 'pizzarazzo@giftbrand.com.br';
		$slug = 'pizzarazzo';
		if ( get_user_by( 'email', $mail ) || get_user_by( 'login', $mail ) ) {
			update_option( 'dc_pizzarazzo_resultado', 'ja_existia', false );
			return;
		}
		if ( get_page_by_path( $slug ) || get_users( array( 'meta_key' => 'omx_slug', 'meta_value' => $slug, 'fields' => 'ID', 'number' => 1 ) ) ) { // phpcs:ignore
			update_option( 'dc_pizzarazzo_resultado', 'endereco_em_uso', false );
			return;
		}
		$uid = wp_insert_user(
			array(
				'user_login'   => $mail,
				'user_email'   => $mail,
				'user_pass'    => wp_generate_password( 24 ),
				'display_name' => 'Pizzarazzo',
				'first_name'   => 'Pizzarazzo',
				'role'         => 'escola',
			)
		);
		if ( is_wp_error( $uid ) ) {
			update_option( 'dc_pizzarazzo_resultado', 'erro: ' . $uid->get_error_message(), false );
			return;
		}
		$meta = array(
			'omx_escola'      => 'Pizzarazzo',
			'omx_slug'        => $slug,
			'omx_status'      => 'aprovada',
			'omx_aprovada_em' => current_time( 'mysql' ),
			'omx_rede'        => 'franquear',
			'omx_origem'      => 'Criada pela Giftbrand',
			'omx_cor'         => '#E36942',
			'omx_logo'        => 123764,
			'omx_logo_branco' => 123765,
			'billing_email'   => $mail,
			'billing_company' => 'Pizzarazzo',
		);
		foreach ( $meta as $k => $v ) {
			update_user_meta( $uid, $k, $v );
		}
		$cat = dcom_loja_garantir_cat( $uid );
		update_option( 'dc_pizzarazzo_resultado', wp_json_encode( array( 'uid' => (int) $uid, 'cat' => (int) $cat ) ), false );
		delete_transient( 'omx_cfg_cache' );
	},
	99
);
