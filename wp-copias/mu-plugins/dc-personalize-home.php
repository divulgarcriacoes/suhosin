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

/* Página do produto do montador (pasta, caneca, bolsa): produto do pedido (SKU ARTE-*), com ?prod= para a variação. */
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
		array( 'Kit escolar', 'Pasta em nylon, squeeze 500 ml e bloco com post-it', '/wp-content/uploads/2026/11/Kit-promocional-TECH-em-estudio-clean.jpg', '/personalize-novo/?prod=kit', 'Montar o meu kit' ),
		array( 'Bolsa escolar', 'Bolsa com o logo e as cores da escola', '/wp-content/uploads/2026/11/pastabolsa.jpg', '/personalize-novo/?prod=bolsa', 'Montar a minha bolsa' ),
		array( 'Mochila saco', 'Mochila saco em nylon 300 com a arte da escola', '/wp-content/uploads/2026/12/mochila-saco-nova.jpg', '/personalize-novo/?prod=mochila', 'Montar a minha mochila' ),
		array( 'Kit mochila saco + camiseta', 'Mochila saco em nylon e camiseta em algodão, com a arte da escola. A partir de 10 unidades', '/wp-content/uploads/2026/12/BOLSA-E-CAMISETA.jpg', '/personalize-novo/?prod=mochila&combo=1', 'Montar o meu kit' ),
		array( 'Camiseta', 'Camiseta 100% algodão na cor que você quiser, com a arte na frente e nas costas', ( function_exists( 'dcts_url' ) && dcts_url( 122211, 'large' ) ? dcts_url( 122211, 'large' ) : '/wp-content/uploads/2026/11/template-front-back-white-t-shirts.jpg' ), '/personalize-novo/?prod=camiseta', 'Montar a minha camiseta' ),
		array( 'Caneca', 'Caneca com a arte da escola', ( function_exists( 'dcts_url' ) && dcts_url( 123865, 'large' ) ? dcts_url( 123865, 'large' ) : '/wp-content/uploads/2026/11/imgi_67_caneca-live.jpg' ), '/personalize-novo/?prod=caneca', 'Montar a minha caneca' ),
	);
}

/* Itens do bloco do Turismo (2026-12-13): nome, frase, foto, link, botão. Para acrescentar um produto: uma linha aqui. */
function dcpers_turismo_itens() {
	$painel = function_exists( 'dcvx_url' ) ? dcvx_url( 'dcomp-artes' ) : '/minha-conta/dcomp-artes/';
	// Fotos no ambiente (as mesmas do personalizador novo): sacola 123694, estojo 123691, nécessaire 123703.
	$f = function ( $id, $fallback ) {
		$u = function_exists( 'dcts_url' ) ? dcts_url( $id, 'large' ) : '';
		return $u ? $u : $fallback;
	};
	return array(
		array( 'Sacola', 'Escolha a cor da alça e, no corpo, a cor, imagem, logo e selo.', $f( 123694, '/wp-content/uploads/2026/12/sacola-2.png' ), '/personalize-novo/?prod=sacola', 'Montar a minha sacola' ),
		array( 'Estojo com zíper', 'Escolha a cor do zíper e, no corpo, a cor, imagem, logo e selo.', $f( 123691, '/wp-content/uploads/2026/12/estojo-ziper.png' ), '/personalize-novo/?prod=estojo', 'Montar o meu estojo' ),
		array( 'Nécessaire', 'Escolha a cor do zíper e da alça e, no corpo, a cor, imagem, logo e selo.', $f( 123703, '/wp-content/uploads/2026/12/necessaire-final.png' ), '/personalize-novo/?prod=necessaire', 'Montar a minha nécessaire' ),
			array( 'Porta-moedas', 'Escolha a cor do cordão e, no corpo, a cor, imagem, logo e selo.', $f( 123709, '/wp-content/uploads/2026/12/Bolsa-Branca-e-Moedas-Internacionais.png' ), '/personalize-novo/?prod=bolsinha', 'Montar o meu porta-moedas' ),
	);
}

function dcpers_turismo_bloco() {
	$out = '<style id="dcpers-tur-css">.dcperst{background:#fff;color:#1B2433;border-radius:24px;padding:26px 28px 28px;margin:0 0 18px;box-shadow:0 6px 22px rgba(20,30,60,.08)}'
		. '.dcperst h2{font-size:30px;line-height:1.1;margin:0 0 6px;color:#1B2433}.dcperst .sub{margin:0 0 18px;color:#5B6478;font-size:15px}'
		. '.dcperst-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,260px));gap:16px}'
		. '.dcperst-c{background:#F7F8FB;border:1px solid #E6E9F0;border-radius:16px;overflow:hidden;display:flex;flex-direction:column;text-decoration:none!important;color:#1B2433!important}.dcperst-c:hover{box-shadow:0 8px 18px rgba(20,30,60,.12)}'
		. '.dcperst-c .im{aspect-ratio:1/1;background:#fff;display:block}.dcperst-c img{width:100%;height:100%;object-fit:contain;display:block}'
		. '.dcperst-c .tx{padding:12px 14px 14px;display:flex;flex-direction:column;gap:4px}.dcperst-c b{font-size:16px}.dcperst-c span.d{font-size:12.5px;color:#5B6478;line-height:1.3}'
		. '.dcperst-c .bt{margin-top:8px;background:var(--c,#FF00A8);color:var(--ct,#fff);font-weight:800;font-size:13.5px;border-radius:10px;padding:10px 12px;text-align:center}'
		. '@media(max-width:860px){.dcperst{padding:20px 16px}.dcperst h2{font-size:24px}}</style>'
		. '<section class="dcperst" id="dcpers"><h2>Personalize do seu jeito</h2><p class="sub">Escolha o produto, coloque o logo da sua empresa e veja como fica antes de pedir.</p><div class="dcperst-g">';
	foreach ( dcpers_turismo_itens() as $i ) {
		$out .= '<a class="dcperst-c" href="' . esc_url( $i[3] ) . '"><span class="im"><img src="' . esc_url( $i[2] ) . '" alt="' . esc_attr( $i[0] ) . '" loading="lazy" decoding="async"></span>'
			. '<span class="tx"><b>' . esc_html( $i[0] ) . '</b><span class="d">' . esc_html( $i[1] ) . '</span><span class="bt">' . esc_html( $i[4] ) . '</span></span></a>';
	}
	return $out . '</div></section>';
}

add_filter(
	'dckit_vitrine_extra',
	function ( $html, $lf ) {
			if ( ! empty( $GLOBALS['dcpc_sem_extra'] ) ) {
				return $html; // dentro da página do produto não repete a chamada "Personalize".
			}
		// Lojas do segmento Turismo (padrao-seg-turismo) não mostram os itens de escola; o bloco próprio do Turismo vem à parte.
		if ( function_exists( 'dcom_loja_seg' ) ) {
			foreach ( array( ! empty( $GLOBALS['dcom_fr_atual'] ) ? (int) $GLOBALS['dcom_fr_atual'] : 0, (int) $lf ) as $uid ) {
				if ( $uid > 0 && '1' === (string) get_user_meta( function_exists( 'omx_parent' ) ? (int) omx_parent( $uid ) : $uid, 'omx_bloco_turismo', true ) ) {
					return $html . dcpers_turismo_bloco(); // lojas com o bloco do Turismo (ex.: Pizzarazzo) sem mudar o segmento de produtos
				}
				$sg = $uid > 0 ? dcom_loja_seg( $uid ) : 0;
				$st = $sg ? get_term( $sg, 'product_cat' ) : null;
				if ( $st instanceof \WP_Term && 'padrao-seg-turismo' === $st->slug ) {
					return $html . dcpers_turismo_bloco();
				}
			}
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
		$out = '<style id="dcpers-css">.dcpers{background:#fff;color:#1B2433;border-radius:24px;padding:26px 28px 28px;margin:0 0 18px;box-shadow:0 6px 22px rgba(20,30,60,.08)}'
			. '.dcpers h2{font-size:30px;line-height:1.1;margin:0 0 6px;color:#1B2433}.dcpers .sub{margin:0 0 18px;color:#5B6478;font-size:15px}'
			. '.dcpers-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,260px));gap:16px}'
			. ( ( isset( $_SERVER['HTTP_HOST'] ) && 'ouromoderno.giftbrand.com.br' === strtolower( (string) $_SERVER['HTTP_HOST'] ) ) ? '@media(min-width:861px){.dcpers-g{grid-template-columns:repeat(3,minmax(0,1fr))}.dcpers-c .im{aspect-ratio:4/3}}' : '' )
			. '.dcpers-c{background:#F7F8FB;border:1px solid #E6E9F0;border-radius:16px;overflow:hidden;display:flex;flex-direction:column;text-decoration:none!important;color:#1B2433!important}.dcpers-c:hover{box-shadow:0 8px 18px rgba(20,30,60,.12)}'
			. '.dcpers-c[hidden]{display:none}'
			. '.dcpers-c .im{aspect-ratio:1/1;background:#fff;display:block}.dcpers-c img{width:100%;height:100%;object-fit:contain;display:block}'
			. '.dcpers-c .tx{padding:12px 14px 14px;display:flex;flex-direction:column;gap:4px;flex:1}.dcpers-c b{font-size:16px;color:#0B1F3F}.dcpers-c span.d{font-size:12.5px;color:#5B6478;line-height:1.3;flex:1}'
			. '.dcpers-c .bt{margin-top:8px;background:var(--c,#F5B400);color:var(--ct,#0B2A5B);font-weight:800;font-size:13.5px;border-radius:10px;padding:10px 12px;text-align:center}'
			. ( ( isset( $_SERVER['HTTP_HOST'] ) && 'ouromoderno.giftbrand.com.br' === strtolower( (string) $_SERVER['HTTP_HOST'] ) ) ? 'body .dcpers-c .bt{background:#0B2A5B!important;color:#fff!important}' : '' )
			. '.dcpers-m{display:block;margin:18px auto 0;background:#F7F8FB;border:1px solid #E6E9F0;color:#1B2433;font-weight:800;font-size:14px;border-radius:12px;padding:12px 22px;cursor:pointer}.dcpers-m:hover{background:#EEF1F6}'
			. 'body .dcpers{background:#fff!important;color:#1B2433!important;box-shadow:0 6px 22px rgba(20,30,60,.08)!important}body .dcpers h2{text-transform:none!important;color:#1B2433!important;font-weight:500!important}body .dcpers .sub{color:#5B6478!important}body .dcpers-c{background:#F7F8FB!important}'
			. '@media(max-width:860px){.dcpers{padding:22px 16px}.dcpers h2{font-size:26px}.dcpers-g{grid-template-columns:repeat(2,1fr)}}</style>'
			. '<section class="dcpers" id="dcpers" aria-labelledby="dcpers-t"><h2 id="dcpers-t">Personalize do seu jeito</h2>'
			. '<p class="sub">Escolha o produto, coloque o logo da sua escola onde quiser e veja como fica antes de pedir.</p><div class="dcpers-g">';
		$n = 0;
		foreach ( $itens as $i ) {
			++$n;
			$link = ( false !== strpos( $i[3], '/produto/' ) && $lf ) ? add_query_arg( 'lf', $lf, $i[3] ) : $i[3];
			if ( 0 === strpos( $i[3], '/personalize-novo' ) ) { // painel novo: leva o nome (slug) da escola para o logo e as cores dela
				$sl = $lf ? (string) get_user_meta( function_exists( 'omx_parent' ) ? (int) omx_parent( $lf ) : $lf, 'omx_slug', true ) : '';
				$link = $sl ? add_query_arg( 'lf', $sl, $i[3] ) : $i[3];
			}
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
