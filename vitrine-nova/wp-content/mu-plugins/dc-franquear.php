<?php
/*
 * Franquear (franquear.giftbrand.com.br): loja parceira no mesmo modelo da Ouro Moderno.
 * Etapa 1: endereco proprio com a pagina inicial da Franquear (opcao dc_fq_page), logo e cores da marca
 * e o mesmo catalogo da Ouro Moderno (categoria ouro-moderno e as imagens de loja _dc_ouro_moderno).
 * Logos na Midia: 122256 vertical branco, 122257 vertical p/ fundo escuro, 122258 vertical colorido,
 * 122259 horizontal branco, 122260 horizontal p/ fundo escuro, 122261 horizontal colorido.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'dcpt_cfg',
	function ( $cfg ) {
		$pg = (int) get_option( 'dc_fq_page' );
		if ( ! $pg ) {
			return $cfg;
		}
		$cfg['franquear.giftbrand.com.br'] = array(
			'nome'   => 'Franquear',
			'meta'   => '_dc_ouro_moderno',
			'cat'    => 'ouro-moderno',
			'page'   => $pg,
			'logo'   => 122259,
			'logo_h' => 46,
			'bg'     => 122264, // fundonn.jpg: foto das telas Entrar/Cadastro
			'icon'   => 0,
			'cor'    => '#8480EC',
			'fundo'  => '#373B3E',
			'cta'    => 'Acessar Área da Rede',
			'nav'    => array(
				array( 'Início', '/' ),
				array( 'Soluções', '/#solucoes' ),
				array( 'Catálogo', '/#catalogo' ),
				array( 'Minha Loja', 'ep:escola-loja' ),
				array( 'Pedidos', 'ep:orders' ),
				array( 'Suporte', 'ep:escola-suporte' ),
			),
		);
		return $cfg;
	}
);

/* Telas cheias Entrar / Cadastro / Parabens (includes/entrar.php do Ouro Moderno) no endereco da Franquear:
 * troca logo, cores (amarelo/azul -> roxo/grafite), fundo e os textos "escola" -> "rede" e "Ouro Moderno" -> "Franquear". */
function dcfq_host() {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	return 'franquear.giftbrand.com.br' === $h;
}

function dcfq_telas( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$html = str_replace( 'color:#0B2A5B;font:700 17px', 'color:#fff;font:700 17px', $html );
	$html = str_replace( 'url(https://divulgarcriacoes.com.br/wp-content/uploads/2026/11/FUNDON.jpg) center/cover no-repeat fixed', 'linear-gradient(120deg,#26282B,#373B3E 55%,#4E4A9E) fixed', $html );
	$html = str_replace(
		array( 'uploads/2026/11/original-1.webp', 'https://ouromoderno.giftbrand.com.br/', '#F5B400', '#FFC933', 'rgba(245,180,0', '#0B2A5B', '#0A3F8F', '#07193a', 'rgba(7,25,58', 'rgba(5,18,44', '#FFF6DB', '#FFEBB0' ),
		array( 'uploads/2026/11/4.png', 'https://franquear.giftbrand.com.br/', '#8480EC', '#9D9AF2', 'rgba(132,128,236', '#373B3E', '#4E4A9E', '#26282B', 'rgba(38,40,43', 'rgba(30,32,35', '#ECEBFD', '#DCDAFB' ),
		$html
	);
	$html = str_replace( 'linear-gradient(rgba(30,32,35,.72),rgba(30,32,35,.80))', 'linear-gradient(rgba(16,14,44,.55),rgba(16,14,44,.72))', $html );
	$html = str_replace( 'alt="Ouro Moderno" width="1013" height="171"', 'alt="Franquear" width="1013" height="250"', $html );
	// Textos visiveis (fora de script/style e de atributos).
	$parts = preg_split( '#(<script\b.*?</script>|<style\b.*?</style>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $p ) {
		if ( preg_match( '#^<(script|style)\b#i', $p ) ) {
			continue;
		}
		$parts[ $i ] = preg_replace_callback(
			'#>([^<]+)<#',
			function ( $m ) {
				$t = str_replace( array( 'Ouro Moderno', 'Programa de Escolas', 'programa de escolas' ), array( 'Franquear', 'Programa de Redes', 'programa de redes' ), $m[1] );
				// escola -> rede so a palavra inteira (escolar, escolas de material etc. nao mudam).
				$t = preg_replace( array( '/\\bESCOLAS?\\b/u', '/\\bEscolas\\b/u', '/\\bescolas\\b/u', '/\\bEscola\\b/u', '/\\bescola\\b/u' ), array( 'REDE', 'Redes', 'redes', 'Rede', 'rede' ), $t );
				return '>' . $t . '<';
			},
			$p
		);
	}
	$html = implode( '', $parts );
	$html = preg_replace( '#<div class="dcl[ep]-om"><span>em parceria com</span><img[^>]*></div>#', '', $html );
	$html = str_replace( array( 'linear-gradient(100deg,#07142b,#373B3E 70%)', 'linear-gradient(120deg,#0F2547,#0B1830)', 'color:#C9D3E8', '</style></head><body class="dcle">' ), array( 'linear-gradient(100deg,#26282B,#373B3E 60%,#4E4A9E)', 'linear-gradient(120deg,#26282B,#373B3E 60%,#4E4A9E)', 'color:#D9D8F5', '.dcle-pn{margin-left:auto}</style></head><body class="dcle">' ), $html );
	// Logo do topo da pagina do produto: o da Franquear e mais largo, entao mantem a proporcao (sem esticar).
	$html = str_replace( '.dclp-lg img{height:100px;width:auto;max-width:340px;', '.dclp-lg img{height:auto;max-height:100px;width:auto;max-width:340px;object-fit:contain;', $html );
	$html = str_replace( array( 'placeholder="@suaescola"', 'voce@escola.com.br' ), array( 'placeholder="@suarede"', 'voce@suarede.com.br' ), $html );
	return str_replace( array( 'Indicação do Franquear', 'Como conheceu o Franquear' ), array( 'Indicação da Franquear', 'Como conheceu a Franquear' ), $html );
}

add_action(
	'init',
	function () {
		if ( is_admin() || wp_doing_ajax() || ! dcfq_host() ) {
			return;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore
		// Telas Entrar/Cadastro/Parabens e a loja de demonstracao da Franquear (loja-franquear: vitrine, produto ?lf= e carrinho).
		if ( preg_match( '#/(entrar-escola|cadastro-escola)/?($|\?)#', $uri ) || false !== strpos( $uri, 'omx_msg=ok-cadastro' ) || false !== strpos( $uri, 'loja-franquear' ) ) {
			ob_start( 'dcfq_telas' );
		}
	},
	2
);
