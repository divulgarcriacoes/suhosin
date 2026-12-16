<?php
/**
 * Entrar como unidade (16/12/2026): quem JA esta logado como administrador ou da Matriz/Diretoria (capacidade dcmx_config) abre o painel de uma
 * unidade sem digitar senha, pelo botao "Painel" do card da unidade (Painel da Matriz, lista Franquias).
 * Seguranca: so com sessao de administrador/matriz, nonce por unidade e permissao checada; o clique gera um codigo de uso unico (2 minutos)
 * que o endereco da loja troca pelo login da unidade. Nao existe link publico sem senha. Alvo so conta "escola" que nao e administradora.
 * Faixa no topo "Voltar para a Matriz" enquanto o acesso esta ativo (cookie dcec). Para desligar: apagar este arquivo.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcec_hosts_ok() {
	return array( 'divulgarcriacoes.com.br', 'franquear.giftbrand.com.br', 'giftbrand.com.br' );
}

function dcec_pode() {
	return is_user_logged_in() && ( current_user_can( 'manage_options' ) || current_user_can( 'dcmx_config' ) );
}

/* Link do botao Painel do card (so e montado para quem ja esta logado como matriz/admin). */
function dcec_link( $uid ) {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/[^a-z0-9.\-]/i', '', (string) $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
	if ( ! in_array( $h, dcec_hosts_ok(), true ) ) {
		$h = 'divulgarcriacoes.com.br';
	}
	return add_query_arg( array( 'dcec' => (int) $uid, '_wpnonce' => wp_create_nonce( 'dcec_' . (int) $uid ) ), 'https://' . $h . '/' );
}

/* 1) Clique do admin/matriz: valida e gera o codigo de uso unico. */
add_action(
	'init',
	function () {
		if ( ! isset( $_GET['dcec'] ) || is_admin() || wp_doing_ajax() ) { // phpcs:ignore
			return;
		}
		$uid = absint( $_GET['dcec'] ); // phpcs:ignore
		if ( ! dcec_pode() || ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'dcec_' . $uid ) ) { // phpcs:ignore
			wp_die( 'Acesso negado. Entre como administrador ou Matriz e use o bot&atilde;o Painel da lista Franquias.', 'Acesso negado', array( 'response' => 403 ) );
		}
		$alvo = get_userdata( $uid );
		if ( ! $alvo || ! in_array( 'escola', (array) $alvo->roles, true ) || user_can( $alvo, 'manage_options' ) || user_can( $alvo, 'dcmx_config' ) ) {
			wp_die( 'Conta n&atilde;o dispon&iacute;vel para acesso da Matriz.', 'Acesso negado', array( 'response' => 403 ) );
		}
		$pai  = (int) get_user_meta( $uid, 'omx_parent', true );
		$pai  = $pai > 0 ? $pai : $uid;
		$pz   = 'pizzarazzo' === (string) get_user_meta( $pai, 'omx_slug', true );
		$h    = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/[^a-z0-9.\-]/i', '', (string) $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
		$back = in_array( $h, dcec_hosts_ok(), true ) ? 'https://' . $h . '/painel-matriz/' : 'https://divulgarcriacoes.com.br/painel-matriz/';
		$tok  = wp_generate_password( 40, false, false );
		set_transient( 'dcec_' . hash( 'sha256', $tok ), array( 'u' => $uid, 'a' => get_current_user_id(), 'b' => $back ), 120 );
		$dest = $pz ? 'https://giftbrand.com.br/pizzarazzo/' : 'https://franquear.giftbrand.com.br/';
		wp_redirect( add_query_arg( 'dcec_t', $tok, $dest ) ); // phpcs:ignore
		exit;
	},
	1
);

/* 2) Endereco da unidade: troca o codigo (uso unico, 2 minutos) pelo login da unidade. */
add_action(
	'init',
	function () {
		if ( ! isset( $_GET['dcec_t'] ) || is_admin() || wp_doing_ajax() ) { // phpcs:ignore
			return;
		}
		$tok = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['dcec_t'] ) ); // phpcs:ignore
		$k   = 'dcec_' . hash( 'sha256', $tok );
		$d   = '' !== $tok ? get_transient( $k ) : false;
		delete_transient( $k );
		if ( ! is_array( $d ) || empty( $d['u'] ) ) {
			wp_die( 'Link expirado. Volte ao Painel da Matriz e clique em Painel de novo.', 'Link expirado', array( 'response' => 403 ) );
		}
		$u = get_userdata( (int) $d['u'] );
		if ( ! $u || user_can( $u, 'manage_options' ) || user_can( $u, 'dcmx_config' ) ) {
			wp_die( 'Conta n&atilde;o dispon&iacute;vel.', 'Acesso negado', array( 'response' => 403 ) );
		}
		wp_clear_auth_cookie();
		wp_set_current_user( $u->ID );
		wp_set_auth_cookie( $u->ID, false, true );
		setcookie( 'dcec', rawurlencode( (string) $d['b'] ), 0, '/', '', true, true );
		$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : ''; // phpcs:ignore
		if ( 'giftbrand.com.br' === $h || 'www.giftbrand.com.br' === $h ) {
			setcookie( 'dcpz', '1', 0, '/', '', true, true );
		}
		wp_redirect( home_url( '/my-account-2/' ) ); // phpcs:ignore
		exit;
	},
	1
);

/* 3) Faixa "Voltar para a Matriz" enquanto o acesso da Matriz esta ativo. */
add_action(
	'wp_footer',
	function () {
		if ( empty( $_COOKIE['dcec'] ) || ! is_user_logged_in() ) {
			return;
		}
		$b = esc_url_raw( rawurldecode( (string) wp_unslash( $_COOKIE['dcec'] ) ) ); // phpcs:ignore
		$bh = (string) wp_parse_url( $b, PHP_URL_HOST );
		if ( ! in_array( $bh, dcec_hosts_ok(), true ) ) {
			$b = 'https://divulgarcriacoes.com.br/painel-matriz/';
		}
		$u = wp_get_current_user();
		echo '<div style="position:fixed;left:0;right:0;bottom:0;z-index:99999;background:#0B1F3F;color:#fff;padding:10px 16px;font:600 14px/1.3 sans-serif;display:flex;gap:14px;align-items:center;justify-content:center;flex-wrap:wrap">Acesso da Matriz como ' . esc_html( $u->display_name ) . '<a style="background:#E36942;color:#fff;padding:6px 14px;border-radius:8px;text-decoration:none" href="' . esc_url( $b ) . '">Voltar para a Matriz</a><a style="color:#fff;text-decoration:underline" href="' . esc_url( wp_logout_url( $b ) ) . '">Sair</a></div>'; // phpcs:ignore
	},
	99
);
