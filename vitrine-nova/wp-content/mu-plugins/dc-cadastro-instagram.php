<?php
/*
 * Cadastro da escola (/my-account-2/cadastro-escola/, shortcode [om_cadastro_escola]):
 * campo "Instagram da escola" logo depois do Cargo. Fica gravado em omx_instagram,
 * que é o @ usado na arte dos produtos (mouse pad, caneca, bolsa, mochila e kit), junto com o WhatsApp (omx_tel).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Deixa o Instagram sempre no formato @perfil (aceita link do Instagram, com ou sem @). */
function dcci_ig( $v ) {
	$v = trim( (string) $v );
	$v = preg_replace( '#^https?://(www\.)?instagram\.com/#i', '', $v );
	$v = trim( (string) preg_replace( '/[?#].*$/', '', $v ), " /@\t" );
	$v = preg_replace( '/[^A-Za-z0-9._]/', '', $v );
	return '' === $v ? '' : '@' . substr( $v, 0, 30 );
}

add_filter(
	'do_shortcode_tag',
	function ( $out, $tag ) {
		if ( 'om_cadastro_escola' !== $tag || false !== strpos( $out, 'name="instagram"' ) ) {
			return $out;
		}
		$val   = isset( $_POST['instagram'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['instagram'] ) ) ) : ''; // phpcs:ignore
		$campo = '<div class="f"><label>Instagram da escola</label><input type="text" name="instagram" placeholder="@suaescola" autocomplete="off" value="' . $val . '"></div>';
		$novo  = preg_replace( '#(<input[^>]*name="cargo"[^>]*>\s*</div>)#', '$1' . $campo, $out, 1 );
		return $novo ? $novo : $out;
	},
	10,
	2
);

/* Grava o Instagram quando a conta da escola é criada pelo cadastro (o cadastro já conferiu o nonce). */
add_action(
	'user_register',
	function ( $uid ) {
		if ( empty( $_POST['omx_cad'] ) || empty( $_POST['instagram'] ) ) { // phpcs:ignore
			return;
		}
		$ig = dcci_ig( sanitize_text_field( wp_unslash( $_POST['instagram'] ) ) ); // phpcs:ignore
		if ( '' !== $ig ) {
			update_user_meta( $uid, 'omx_instagram', $ig );
		}
	}
);
