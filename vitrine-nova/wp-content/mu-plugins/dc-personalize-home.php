<?php
/**
 * "PERSONALIZE DO SEU JEITO" na página inicial das lojas Ouro (28/11/2026), logo abaixo do destaque do Kit Matrícula.
 * Cartões dos produtos que a escola personaliza no painel (Criador de Artes): pasta, bolsa, caneca, caneca 2 e mouse pad.
 * Mostra todos a vista, 5 por linha (o "Ver mais produtos" so entra acima de 20) (fotos com loading=lazy: as escondidas só carregam quando abrem).
 * Cada cartão abre o painel já no produto (?prod=...); o mouse pad abre a página do produto, onde está o montador.
 * Entra pelo filtro dckit_vitrine_extra (fim de dckit_vitrine_destaque, em dc-kit-matricula.php).
 * Para acrescentar um produto: uma linha em dcpers_itens().
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Página do produto do montador (pasta, caneca, bolsa): produto do pedido (SKU ARTE-*), com ?prod= para a variação. Cai no painel se não existir. */
function dcpers_pagina( $sku, $prod, $fallback_sku = '' ) {
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return '';
	}
	foreach ( array_filter( array( $sku, $fallback_sku ) ) as $s ) {
		$id = (int) wc_get_product_id_by_sku( $s );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return add_query_arg( 'prod', $prod, get_permalink( $id ) );
		}
	}
	return '';
}

function dcpers_itens() {
	$painel = function_exists( 'dcvx_url' ) ? dcvx_url( 'dcomp-artes' ) : '/minha-conta/dcomp-artes/';
	$mp     = function_exists( 'wc_get_product' ) ? wc_get_product( 60350 ) : null;
	$mpi    = $mp ? wp_make_link_relative( (string) wp_get_attachment_url( (int) $mp->get_image_id() ) ) : '';
	$pg     = function ( $sku, $prod, $fb = '' ) use ( $painel ) {
		$u = dcpers_pagina( $sku, $prod, $fb );
		return $u ? $u : add_query_arg( 'prod', $prod, $painel );
	};
	return array(
		array( 'Kit escolar', 'Pasta em nylon, squeeze 500 ml e bloco com post-it', '/wp-content/uploads/2026/11/Kit-promocional-TECH-em-estudio-clean.jpg', $pg( 'ARTE-PASTA', 'pasta' ), 'Montar o meu kit' ),
		array( 'Bolsa escolar', 'Bolsa com o logo e as cores da escola', '/wp-content/uploads/2026/11/pastabolsa.jpg', $pg( 'ARTE-BOLSA', 'bolsa', 'ARTE-PASTA' ), 'Montar a minha bolsa' ),
		array( 'Mochila saco', 'Mochila saco em nylon 300 com a arte da escola', '/wp-content/uploads/2026/11/mochila-saco-1.jpg', $pg( 'ARTE-MOCHILA', 'mochila' ), 'Montar a minha mochila' ),
		array( 'Camiseta', 'Camiseta 100% algodão na cor que você quiser, com a arte na frente e nas costas', '/wp-content/uploads/2026/11/template-front-back-white-t-shirts.jpg', $pg( 'ARTE-CAMISETA', 'camiseta' ), 'Montar a minha camiseta' ),
		array( 'Caneca', 'Caneca com a arte da escola', '/wp-content/uploads/2026/11/imgi_67_caneca-live.jpg', $pg( 'ARTE-CANECA', 'caneca' ), 'Montar a minha caneca' ),
		array( 'Mouse pad', 'Fundo à escolha, logo onde você quiser', $mpi, $mp ? get_permalink( 60350 ) : '', 'Montar o meu mouse pad' ),
	);
}

add_filter(
	'dckit_vitrine_extra',
	function ( $html, $lf ) {
			if ( ! empty( $GLOBALS['dcpc_sem_extra'] ) ) {
				return $html; // dentro da página do produto não repete a chamada "Personalize".
			}
		$itens = array_filter(
			dcpers_itens(),
			function ( $i ) {
				return '' !== $i[3];
			}
		);
		if ( ! $itens ) {
			return $html;
		}
		$lf  = (int) $lf;
		$out = '<style id="dcpers-css">.dcpers{background:linear-gradient(120deg,#0F2547,#0B1830);color:#fff;border-radius:24px;padding:28px 30px 30px;margin:0 0 18px}'
			. '.dcpers h2{font-size:34px;line-height:1.1;margin:0 0 6px;color:#fff;letter-spacing:.01em;text-transform:uppercase}.dcpers .sub{margin:0 0 20px;color:#C9D3E8;font-size:15px}'
			. '.dcpers-g{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}@media(max-width:1200px){.dcpers-g{grid-template-columns:repeat(3,1fr)}}'
			. '.dcpers-c{background:#fff;border-radius:16px;overflow:hidden;display:flex;flex-direction:column;text-decoration:none!important;color:#0B1F3F!important;transition:transform .15s,box-shadow .15s}.dcpers-c:hover{transform:translateY(-3px);box-shadow:0 10px 22px rgba(0,0,0,.28)}'
			. '.dcpers-c[hidden]{display:none}'
			. '.dcpers-c .im{aspect-ratio:1/1;background:#F2F4F8;display:block}.dcpers-c img{width:100%;height:100%;object-fit:cover;display:block}'
			. '.dcpers-c .tx{padding:12px 14px 14px;display:flex;flex-direction:column;gap:4px;flex:1}.dcpers-c b{font-size:16px;color:#0B1F3F}.dcpers-c span.d{font-size:12.5px;color:#5B6478;line-height:1.3;flex:1}'
			. '.dcpers-c .bt{margin-top:8px;background:var(--c,#F5B400);color:var(--ct,#0B2A5B);font-weight:800;font-size:13.5px;border-radius:10px;padding:10px 12px;text-align:center}'
			. '.dcpers-m{display:block;margin:18px auto 0;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.3);color:#fff;font-weight:800;font-size:14px;border-radius:12px;padding:12px 22px;cursor:pointer}.dcpers-m:hover{background:rgba(255,255,255,.2)}'
			. '@media(max-width:860px){.dcpers{padding:22px 16px}.dcpers h2{font-size:26px}.dcpers-g{grid-template-columns:repeat(2,1fr)}}</style>'
			. '<section class="dcpers" id="dcpers" aria-labelledby="dcpers-t"><h2 id="dcpers-t">Personalize do seu jeito</h2>'
			. '<p class="sub">Escolha o produto, coloque o logo da sua escola onde quiser e veja como fica antes de pedir.</p><div class="dcpers-g">';
		$n = 0;
		foreach ( $itens as $i ) {
			++$n;
			$link = ( false !== strpos( $i[3], '/produto/' ) && $lf ) ? add_query_arg( 'lf', $lf, $i[3] ) : $i[3];
			$out .= '<a class="dcpers-c" href="' . esc_url( $link ) . '"' . ( $n > 20 ? ' hidden data-mais="1"' : '' ) . '>'
				. '<span class="im">' . ( $i[2] ? '<img src="' . esc_url( $i[2] ) . '" alt="' . esc_attr( $i[0] ) . '" loading="lazy" decoding="async">' : '' ) . '</span>'
				. '<span class="tx"><b>' . esc_html( $i[0] ) . '</b><span class="d">' . esc_html( $i[1] ) . '</span><span class="bt">' . esc_html( $i[4] ) . '</span></span></a>';
		}
		$out .= '</div>';
		if ( $n > 20 ) {
			$out .= '<button type="button" class="dcpers-m" id="dcpers-m" aria-expanded="false">Ver mais produtos</button>'
				. '<script>(function(){var b=document.getElementById("dcpers-m");if(!b){return;}b.addEventListener("click",function(){[].forEach.call(document.querySelectorAll("#dcpers [data-mais]"),function(c){c.hidden=false;});b.style.display="none";b.setAttribute("aria-expanded","true");});})();</script>';
		}
		$out .= '</section>';
		return $html . $out;
	},
	10,
	2
);
