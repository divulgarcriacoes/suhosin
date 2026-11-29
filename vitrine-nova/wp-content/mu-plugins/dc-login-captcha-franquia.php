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
