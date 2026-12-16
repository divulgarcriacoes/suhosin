<?php
/**
 * A loja da Tripin (cliente da rede Franquear) também abre em giftbrand.com.br/tripin-viagens/ (pedido do Walter, 16/12).
 * Só esse caminho: a requisição é tratada por dentro como franquear.giftbrand.com.br (marca, cores, vitrine do Turismo, painel da Franquear),
 * o resto de giftbrand.com.br não muda, e franquear.giftbrand.com.br/tripin-viagens/ continua abrindo. Carrinho, entrar e painel seguem
 * no endereço da Franquear. Para desligar: apague este arquivo. Fica antes de dc-franquear.php (que lê o host ao carregar) por causa do "0" no nome.
 *
 * Pizzarazzo (16/12): TUDO em giftbrand.com.br (nunca "franquear" no endereço): home /pizzarazzo/, produtos com ?lf=pizzarazzo, carrinho, checkout,
 * Minha conta e login. franquear.giftbrand.com.br/pizzarazzo/ redireciona (301). Por dentro a requisição é tratada como franquear.giftbrand.com.br
 * (marca, regras e painel da Franquear) e a saída (HTML, JSON, redirecionamentos) troca o domínio por giftbrand.com.br. Ao abrir a home ou um produto
 * da Pizzarazzo grava o cookie de sessão dcpz=1; com ele, carrinho, checkout, minha conta, login e ajax também seguem a Franquear. O painel da matriz
 * continua em franquear.giftbrand.com.br. Para desligar: apague este arquivo.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
( function () {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
	$u = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore
	$p = (string) wp_parse_url( $u, PHP_URL_PATH );
	$m = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET';
	// Loja de cada unidade da Pizzarazzo: giftbrand.com.br/pizzarazzo/<unidade>/ abre a mesma loja (barra com o nome da unidade, feita em dc-pizzarazzo-unidade.php).
	if ( ( 'giftbrand.com.br' === $h || 'www.giftbrand.com.br' === $h ) && 'GET' === $m && preg_match( '#^/pizzarazzo/(rio-preto|cuiaba|severinia|olimpia|franchising)/?$#', $p, $mu ) ) {
		if ( ! headers_sent() ) {
			setcookie( 'dcpu', $mu[1], 0, '/', '', true, false );
		}
		$_SERVER['REQUEST_URI'] = '/pizzarazzo/' . ( isset( $_SERVER['QUERY_STRING'] ) && '' !== $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '' ); // phpcs:ignore
		$u = $_SERVER['REQUEST_URI']; // phpcs:ignore
		$p = '/pizzarazzo/';
	}
	// Franquear -> giftbrand.com.br (301) só para a home da Pizzarazzo.
	if ( 'franquear.giftbrand.com.br' === $h && 'GET' === $m && preg_match( '#^/pizzarazzo/?$#', $p ) ) {
		$q = isset( $_SERVER['QUERY_STRING'] ) && '' !== $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''; // phpcs:ignore
		header( 'Location: https://giftbrand.com.br/pizzarazzo/' . $q, true, 301 );
		exit;
	}
	if ( 'giftbrand.com.br' !== $h && 'www.giftbrand.com.br' !== $h ) {
		return;
	}
	$entrada = ( 'GET' === $m && isset( $_GET['lf'] ) && 'pizzarazzo' === $_GET['lf'] && 0 === strpos( $p, '/produto/' ) ) || ( 'GET' === $m && preg_match( '#^/pizzarazzo/?$#', $p ) ); // phpcs:ignore
	$tem     = ( isset( $_COOKIE['dcpz'] ) && '1' === $_COOKIE['dcpz'] ) || ( isset( $_GET['lf'] ) && 'pizzarazzo' === $_GET['lf'] ); // phpcs:ignore
	$fluxo   = $tem && ( preg_match( '#^/(cart|checkout|my-account-2|my-account|carrinho)(/|$)#', $p ) || 0 === strpos( $p, '/produto/' ) || 0 === strpos( $p, '/personalize-novo' ) || 0 === strpos( $p, '/wp-login.php' ) || 0 === strpos( $p, '/wp-admin/admin-ajax.php' ) || isset( $_GET['wc-ajax'] ) || isset( $_REQUEST['add-to-cart'] ) ); // phpcs:ignore
	$tripin  = 'GET' === $m && preg_match( '#^/tripin-viagens/?$#', $p );
	// Entrada das unidades da Pizzarazzo: giftbrand.com.br/pizzarazzo/painel/ grava o cookie e abre o login/painel (Minha conta) em giftbrand.com.br.
	if ( 'GET' === $m && preg_match( '#^/pizzarazzo/(painel|entrar)/?$#', $p ) && ! headers_sent() ) {
		setcookie( 'dcpz', '1', 0, '/', '', true, true );
		header( 'Location: https://giftbrand.com.br/my-account-2/', true, 302 );
		exit;
	}
	if ( ! ( $entrada || $fluxo || $tripin ) ) {
		return;
	}
	if ( $fluxo && ! $tripin ) {
		// Endereços do painel sem "escola" (como na Franquear): traduz antes do dc-franquear.php, para ele não redirecionar para o domínio da Franquear.
		$ru = (string) $_SERVER['REQUEST_URI']; // phpcs:ignore
		$ru = (string) preg_replace( '#(my-account-2/)escola-([a-z]+)#', '${1}empresa-${2}', $ru );
		$_SERVER['REQUEST_URI'] = (string) preg_replace( '#(my-account-2/)([a-z]+)-escola(?=[/?&\#]|$)#', '${1}${2}-empresa', $ru ); // phpcs:ignore
	}
	$_SERVER['HTTP_HOST']      = 'franquear.giftbrand.com.br';
	$GLOBALS['dc_tripin_apex'] = $h;
	if ( $tripin ) {
		return;
	}
	if ( $entrada && ! headers_sent() ) {
		setcookie( 'dcpz', '1', 0, '/', '', true, true );
	}
	$GLOBALS['dc_pz_apex'] = $h;
	// Redirecionamentos de volta para o endereço giftbrand.com.br.
	add_filter(
		'wp_redirect',
		function ( $l ) {
			return is_string( $l ) ? str_replace( '//franquear.giftbrand.com.br', '//giftbrand.com.br', $l ) : $l;
		},
		99
	);
	add_filter(
		'allowed_redirect_hosts',
		function ( $hs ) {
			$hs[] = 'giftbrand.com.br';
			return $hs;
		}
	);
	ob_start(
		function ( $html ) {
			if ( ! is_string( $html ) || '' === $html ) {
				return $html;
			}
			$html = preg_replace_callback(
				'#<title>[^<]*</title>#',
				function ( $t ) {
					return str_replace( 'Franquear', 'Giftbrand', $t[0] );
				},
				$html,
				1
			);
			$html = str_replace( 'franquear.giftbrand.com.br', 'giftbrand.com.br', $html );
			$html = str_replace( array( 'da rede Franquear', 'rede Franquear', 'Valores especiais Franquear', 'Franquear &mdash; Desenvolvido' ), array( 'da Pizzarazzo', 'Pizzarazzo', 'Valores especiais Pizzarazzo', 'Pizzarazzo &mdash; Desenvolvido' ), $html );
			if ( false !== strpos( $html, '</body>' ) ) {
				// Página em cache não roda PHP: o cookie que liga carrinho/checkout à Franquear é gravado pelo navegador.
				$html = str_replace( '</body>', '<script>document.cookie="dcpz=1;path=/;secure";</script></body>', $html );
			}
			return $html;
		}
	);
} )();
