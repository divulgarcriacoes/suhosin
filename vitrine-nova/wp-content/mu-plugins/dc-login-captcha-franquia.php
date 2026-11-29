<?php
/*
 * Login nos dominios das franquias (ex.: ouromoderno.giftbrand.com.br):
 * a chave do reCAPTCHA do Wordfence so vale para divulgarcriacoes.com.br e dava
 * "ERRO para o proprietario do site: dominio invalido para a chave do site".
 * Fora do dominio principal o login fica sem o reCAPTCHA (o resto da protecao do Wordfence continua).
 */
add_filter(
	'wordfence_ls_require_captcha',
	function ( $req ) {
		$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
		if ( '' !== $host && 'divulgarcriacoes.com.br' !== $host && 'www.divulgarcriacoes.com.br' !== $host ) {
			return false;
		}
		return $req;
	}
);

/* Na tela de login da franquia: nao carrega o script do reCAPTCHA e avisa o JS do Wordfence que nao ha CAPTCHA. */
function dclcf_fora() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	return '' !== $host && 'divulgarcriacoes.com.br' !== $host && 'www.divulgarcriacoes.com.br' !== $host;
}
foreach ( array( 'login_enqueue_scripts', 'wp_enqueue_scripts' ) as $dclcf_h ) {
	add_action(
		$dclcf_h,
		function () {
			if ( ! dclcf_fora() ) {
				return;
			}
			wp_dequeue_script( 'wordfence-ls-recaptcha' );
			$ws = wp_scripts();
			foreach ( $ws->registered as $h => $s ) {
				$d = $ws->get_data( $h, 'data' );
				if ( is_string( $d ) && false !== strpos( $d, '"useCAPTCHA":"1"' ) ) {
					$ws->add_data( $h, 'data', str_replace( '"useCAPTCHA":"1"', '"useCAPTCHA":""', $d ) );
				}
			}
		},
		9999
	);
}
