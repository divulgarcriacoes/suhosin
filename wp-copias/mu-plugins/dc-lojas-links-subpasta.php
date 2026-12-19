<?php
/**
 * Lojas em subdomínio cuja pasta ainda é public_html/<sub> (agaxtur, schunk, rvr, cvc): a Hostinger dá 404 em /produto/..., /cart/ etc.
 * antes de o PHP rodar (a pasta só tem o index.php e não pode ter .htaccess pelo conector). Enquanto for assim, os links internos
 * da página trocam o endereço bonito pelo endereço em "pergunta" (/?product=slug, /?pagename=cart), que o index.php da pasta atende.
 * QUANDO A PASTA DO SUBDOMÍNIO VIRAR public_html (hPanel): apague este arquivo.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dclsp_hosts() {
	return array( 'agaxtur.giftbrand.com.br', 'schunk.giftbrand.com.br', 'cvc.giftbrand.com.br' ); // rvr saiu em 16/12: a pasta dela já é public_html
}

/* /?dcpn=1&prod=sacola vira /personalize-novo/?prod=sacola para o personalizador do Turismo (dc-turismo-sacola.php olha o caminho). */
add_action(
	'plugins_loaded',
	function () {
		$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
		if ( isset( $_GET['dcpn'] ) && in_array( $h, dclsp_hosts(), true ) ) { // phpcs:ignore
			$p = isset( $_GET['prod'] ) ? sanitize_key( wp_unslash( $_GET['prod'] ) ) : ''; // phpcs:ignore
			$_SERVER['REQUEST_URI'] = '/personalize-novo/' . ( '' !== $p ? '?prod=' . $p : '' );
		}
	},
	0
);

add_action(
	'init',
	function () {
		$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
		if ( ! in_array( $h, dclsp_hosts(), true ) || is_admin() ) {
			return;
		}
		ob_start(
			function ( $html ) use ( $h ) {
				$re  = '#(href|action)=(["\'])(?:https?:)?(?://' . preg_quote( $h, '#' ) . ')?/(produto|cart|checkout|my-account-2|loja|personalize-novo)/([^"\'\#?]*)(\?[^"\'\#]*)?(\#[^"\']*)?\2#';
				$out = preg_replace_callback(
					$re,
					function ( $m ) {
						$tipo = $m[3];
						$rest = trim( $m[4], '/' );
						$q    = isset( $m[5] ) ? ltrim( $m[5], '?' ) : '';
						$fr   = isset( $m[6] ) ? $m[6] : '';
						if ( 'produto' === $tipo ) {
							if ( '' === $rest || false !== strpos( $rest, '/' ) ) {
								return $m[0];
							}
							$u = '/?product=' . $rest;
						} else {
							if ( '' !== $rest ) {
								return $m[0];
							}
							$u = 'personalize-novo' === $tipo ? '/?dcpn=1' : '/?pagename=' . $tipo;
						}
						return $m[1] . '=' . $m[2] . $u . ( '' !== $q ? '&amp;' . $q : '' ) . $fr . $m[2];
					},
					$html
				);
				$out = null === $out ? $html : $out;
				// Arquivos (fotos, máscaras) pelo site principal: a pasta do subdomínio não serve /wp-content.
				$raiz = 'https://divulgarcriacoes.com.br/wp-content/';
				return str_replace(
					array( 'https://' . $h . '/wp-content/', 'https:\/\/' . $h . '\/wp-content\/', '"/wp-content/', "'/wp-content/", '(/wp-content/', '"\/wp-content\/' ),
					array( $raiz, 'https:\/\/divulgarcriacoes.com.br\/wp-content\/', '"' . $raiz, "'" . $raiz, '(' . $raiz, '"https:\/\/divulgarcriacoes.com.br\/wp-content\/' ),
					$out
				);
			}
		);
	},
	0
);
