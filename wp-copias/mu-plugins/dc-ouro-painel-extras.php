<?php
/* Escolas do Ouro Moderno (19/12): fundos do montador antigo no bloco Fundo do personalizador novo e cor de destaque azul-marinho. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
function dcoe_ouro() {
	$L = function_exists( 'dcalp_loja' ) ? dcalp_loja() : array();
	return ! empty( $L['k'] ) && 'ouro' === $L['k'];
}

/* Os 12 fundos do "Escolha o fundo" do montador antigo. */
add_filter(
	'dcts_config',
	function ( $c ) {
		if ( ! dcoe_ouro() || ! function_exists( 'dcts_url' ) ) {
			return $c;
		}
		$lista = array(
			122047 => 'Tecnologia azul brilhante',
			122180 => 'Azulejos vermelhos 3D',
			122049 => 'Placa-mãe azul',
			122051 => 'Rede de conexões',
			122179 => 'Vermelho com linhas',
			122165 => 'Tecnológico azul',
			122161 => 'Tecnologia moderna',
			122166 => 'Laranja pontilhado',
			122163 => 'Hexágonos brilhantes',
			122164 => 'Cyberpunk roxo',
			122187 => 'Tecnologia verde',
			122188 => 'Circuitos verdes',
		);
		$f = array();
		foreach ( $lista as $id => $n ) {
			$u = dcts_url( $id, 'large' );
			if ( $u ) {
				$t   = dcts_url( $id, 'thumbnail' );
				$f[] = array( 'n' => $n, 'u' => $u, 't' => $t ? $t : $u );
			}
		}
		if ( $f ) {
			$c['fundos'] = $f;
		}
		return $c;
	},
	120
);

/* Destaque e ícones em azul-marinho (antes amarelo/dourado). */
add_action(
	'init',
	function () {
		if ( false === strpos( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '', 'personalize-novo' ) ) { // phpcs:ignore
			return;
		}
		ob_start(
			function ( $h ) {
				if ( false === strpos( $h, '</head>' ) ) {
					return $h;
				}
				if ( ! dcoe_ouro() ) {
					return $h;
				}
				$h = str_replace( array( '%23F5B400', '#F5B400', '#f5b400', '#c99400', '#FEF9EB', '#FDF0CC', '#FCE9B3' ), array( '%230B2A5B', '#0B2A5B', '#0B2A5B', '#07142b', '#EAF0FA', '#D6E0F2', '#D6E0F2' ), $h );
				$h   = str_replace( '%23FF7800', '%230B2A5B', $h );
				$css = '<style>.nv h2[data-k=lateraldabolsa]{--ic:url("data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%230B2A5B\' stroke-width=\'1.8\' stroke-linejoin=\'round\'><rect x=\'7\' y=\'3\' width=\'10\' height=\'18\' rx=\'2\'/><path d=\'M7 8h10\'/></svg>")}.nvh{border-bottom:3px solid #fff!important}.nvh-v{background:#fff!important;color:#0B2A5B!important;border-color:#fff!important}.nvh-v:hover{background:#EAF0FA!important;color:#0B2A5B!important}.dcalp-par b{color:#fff!important}</style>';
				return str_replace( '</head>', $css . '</head>', $h );
			}
		);
	},
	10
);
