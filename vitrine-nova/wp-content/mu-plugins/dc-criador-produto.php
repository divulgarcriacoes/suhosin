<?php
/**
 * Paginas de produto do Criador de Artes (28/11/2026): pasta, bolsa, caneca e caneca 2, no mesmo estilo do mouse pad.
 * Nas paginas dos produtos do pedido (SKU ARTE-PASTA, ARTE-CANECA, ARTE-BOLSA) o montador do painel "Personalize seu produto"
 * (snippet 120768, JS em wp-content/uploads/dcvx-criador.js) entra no lugar da galeria e do formulario padrao, ja travado no produto
 * (?prod=pasta|bolsa|caneca|caneca2). O pedido usa a acao dcvx_pedir (snippet 120780). So franqueado logado ve o montador.
 * Tambem vale como shortcode [dcvx_produto prod="pasta"].
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcpc_prods() {
	return array( 'pasta', 'bolsa', 'caneca', 'caneca2' );
}

function dcpc_tem() {
	$p = get_post();
	return $p && is_singular() && has_shortcode( (string) $p->post_content, 'dcvx_produto' );
}

add_filter(
	'wp_robots',
	function ( $r ) {
		if ( dcpc_tem() ) {
			$r['noindex']  = true;
			$r['nofollow'] = true;
		}
		return $r;
	}
);

function dcpc_render( $prod ) {
		if ( ! in_array( $prod, dcpc_prods(), true ) ) {
			return '';
		}
		if ( ! function_exists( 'dcvx_css' ) || ! function_exists( 'dcvx_cursos' ) ) {
			return '<p style="background:#F4F5F8;border-radius:12px;padding:14px">O montador está em manutenção. Tente de novo em alguns minutos.</p>';
		}
		if ( ! is_user_logged_in() || ! function_exists( 'dcomp_fr' ) || ! dcomp_fr() ) {
			return '<div style="background:#0F2547;color:#fff;border-radius:20px;padding:28px;text-align:center"><h2 style="color:#fff;margin:0 0 8px">Entre na sua conta para montar a arte</h2><p style="margin:0 0 16px;color:#C9D3E8">O montador usa o logo e os cursos da sua escola.</p><a href="' . esc_url( wp_login_url( get_permalink() ) ) . '" style="display:inline-block;background:#F5B400;color:#0B2A5B;font-weight:800;border-radius:12px;padding:13px 22px;text-decoration:none">Entrar</a></div>';
		}
		$up  = wp_upload_dir();
		$arq = trailingslashit( $up['basedir'] ) . 'dcvx-criador.js';
		if ( ! file_exists( $arq ) ) {
			return '<p style="background:#F4F5F8;border-radius:12px;padding:14px">O montador está em manutenção. Tente de novo em alguns minutos.</p>';
		}
		$cursos = dcvx_cursos();
		$cats   = array();
		foreach ( $cursos as $c ) {
			$cats[ $c['k'] ] = 1;
		}
		$dados = array(
			'cursos'  => $cursos,
			'escola'  => dcvx_escola(),
			'foto'    => dcvx_rel( (string) wp_get_attachment_url( 120770 ) ),
			'mascara' => dcvx_rel( (string) wp_get_attachment_url( 120769 ) ),
			'pedir'   => dcvx_pedir_dados(),
		);
		$js = array();
		if ( function_exists( 'dcvx_skus' ) && function_exists( 'wc_get_product_id_by_sku' ) ) {
			$skus = dcvx_skus();
			foreach ( array( 'pasta' => 'DCVX_PEDIR_PASTA', 'bolsa' => 'DCVX_PEDIR_BOLSA' ) as $k => $var ) {
				$pid = (int) wc_get_product_id_by_sku( $skus[ $k ] );
				$pr  = $pid ? wc_get_product( $pid ) : null;
				$out = array( 'ok' => false );
				if ( $pr && $pr->is_purchasable() ) {
					$out = array(
						'ok'     => true,
						'url'    => admin_url( 'admin-ajax.php' ),
						'nonce'  => wp_create_nonce( 'dcvx_pedir' ),
						'preco'  => (float) $pr->get_price(),
						'min'    => max( 1, (int) $pr->get_meta( '_dcvx_min_qty' ) ),
						'faixas' => function_exists( 'dcvx_faixas' ) ? dcvx_faixas( $pid ) : array(),
					);
				}
				$js[] = 'window.' . $var . '=' . wp_json_encode( $out, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
			}
		}
		// A caneca 2 pede pelo mesmo produto da caneca (a ação do pedido troca caneca2 por caneca).
		$js[] = 'window.DCVX_PEDIR_CANECA2=(window.D&&window.D.pedir)||{};';
		$js[] = 'window.DCVX_PROD=' . wp_json_encode( $prod ) . ';';
		$o    = dcvx_css()
			. '<style id="dcpc-css">.dcvx-pagina .dcvx-pr{display:none!important}.dcvx-pagina .dcvx-w{max-width:none}</style>'
			. '<div class="dcvx">';
		$o   .= '<div class="dcvx-w"><div class="dcvx-p"><canvas id="dcvx-cv" aria-label="Prévia da arte no produto" role="img"></canvas><button type="button" class="dcvx-dl" id="dcvx-dl">Baixar arte (PNG)</button>';
		$o   .= '<div class="dcvx-buy" id="dcvx-buybox"><label>Quantidade<input type="number" id="dcvx-qtd" min="1" max="5000" value="1"></label><span id="dcvx-tot"></span><button type="button" class="dcvx-dl dcvx-ped" id="dcvx-buy">Pedir</button></div>';
		$o   .= '<div class="dcvx-ctl"><label class="dcvx-b">Trocar logo<input type="file" id="dcvx-lgin" accept="image/*" hidden></label><label class="dcvx-b">Importar sticker<input type="file" id="dcvx-imp" accept="image/*" hidden></label></div>';
		$o   .= '<div class="dcvx-ctl"><input type="text" id="dcvx-tx" placeholder="Digite um texto" maxlength="40" aria-label="Texto"><input type="color" id="dcvx-tc" value="#FFFFFF" aria-label="Cor do texto"><button type="button" class="dcvx-b" id="dcvx-tb">Inserir texto</button></div>';
		$o   .= '<div class="dcvx-ctl"><span>Tamanho</span><input type="range" id="dcvx-sz" min="30" max="300" value="100" disabled><button type="button" class="dcvx-b" id="dcvx-del">Apagar</button><button type="button" class="dcvx-b" id="dcvx-rst">Restaurar</button></div>';
		$o   .= '<div class="dcvx-sc" id="dcvx-stc"></div><div class="dcvx-sg" id="dcvx-st"></div></div><div>';
		$o   .= '<div class="dcvx-bar"><input type="search" id="dcvx-q" placeholder="Buscar curso" aria-label="Buscar curso"><button type="button" class="on" data-k="">Todos</button>';
		foreach ( array_keys( $cats ) as $k ) {
			$o .= '<button type="button" data-k="' . esc_attr( $k ) . '">' . esc_html( $k ) . '</button>';
		}
		$o .= '</div><div class="dcvx-g" id="dcvx-g">';
		foreach ( $cursos as $i => $c ) {
			$o .= '<button type="button" class="dcvx-t" data-i="' . (int) $i . '" data-k="' . esc_attr( $c['k'] ) . '" data-n="' . esc_attr( function_exists( 'mb_strtolower' ) ? mb_strtolower( $c['n'] ) : strtolower( $c['n'] ) ) . '">'
				. ( $c['c'] ? '<img src="' . esc_url( $c['c'] ) . '" alt="" loading="lazy">' : '' )
				. '<b>' . esc_html( $c['n'] ) . '</b><small>' . esc_html( $c['k'] ) . '</small></button>';
		}
		$o .= '</div></div></div></div>';
		$o .= '<script>window.D=' . wp_json_encode( $dados, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';' . implode( '', $js ) . '</script>'
			. '<script src="' . esc_url( trailingslashit( $up['baseurl'] ) . 'dcvx-criador.js?v=' . (int) filemtime( $arq ) ) . '"></script>';
		return $o;
}

add_shortcode(
	'dcvx_produto',
	function ( $a ) {
		$a = shortcode_atts( array( 'prod' => 'pasta' ), $a );
		return dcpc_render( sanitize_key( $a['prod'] ) );
	}
);

/* SKU do produto do pedido -> produto do montador. A pagina do produto mostra o montador no lugar da galeria e do formulario padrao. */
function dcpc_prod_da_pagina() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return '';
	}
	$p = wc_get_product( get_the_ID() );
	if ( ! $p ) {
		return '';
	}
	$mapa = array(
		'ARTE-PASTA'  => 'pasta',
		'ARTE-BOLSA'  => 'bolsa',
		'ARTE-CANECA' => 'caneca',
	);
	$base = isset( $mapa[ $p->get_sku() ] ) ? $mapa[ $p->get_sku() ] : '';
	if ( ! $base ) {
		return '';
	}
	$q = isset( $_GET['prod'] ) ? sanitize_key( wp_unslash( $_GET['prod'] ) ) : ''; // phpcs:ignore
	// A caneca 2 abre na pagina da caneca; a bolsa, enquanto o produto dela nao esta publicado, na da pasta.
	if ( in_array( $q, dcpc_prods(), true ) && ( $q === $base || ( 'caneca2' === $q && 'caneca' === $base ) || ( 'bolsa' === $q && 'pasta' === $base ) ) ) {
		return $q;
	}
	return $base;
}

add_filter(
	'body_class',
	function ( $c ) {
		if ( dcpc_prod_da_pagina() ) {
			$c[] = 'dcvx-pagina';
			$c[] = 'dcvx-produto';
		}
		return $c;
	}
);

add_action(
	'woocommerce_before_add_to_cart_form',
	function () {
		$prod = dcpc_prod_da_pagina();
		if ( ! $prod ) {
			return;
		}
		echo '<style>.elementor-column:has(.elementor-widget-woocommerce-product-images){display:none!important}.elementor-column:has(.dcvx),.elementor-column:has(.dckv){width:100%!important;max-width:100%!important}'
			. '.dcvx-produto form.cart,.dcvx-produto .dcprice-box{display:none!important}.dcvx-produto #dcv-kit,.dcvx-produto #dcv-kit *{font-family:Poppins,system-ui,-apple-system,"Segoe UI",Arial,sans-serif}.dcvx-produto #dcv-kit button,.dcvx-produto #dcv-kit input,.dcvx-produto #dcv-kit label,.dcvx-produto #dcv-kit a{text-transform:none!important;letter-spacing:normal!important}.dcvx-produto #dcv-kit .dckv-go,.dcvx-produto #dcv-kit .dckv-go:hover,.dcvx-produto #dcv-kit .dckv-go:focus{background:var(--c,#F5B400)!important;color:var(--ct,#0B2A5B)!important;font-size:18px!important;font-weight:900!important;border:0!important}.dcvx-produto #dcv-kit .dckv-qt button,.dcvx-produto #dcv-kit .dckv-qt button:hover,.dcvx-produto #dcv-kit .dckv-qt button:focus{background:rgba(255,255,255,.1)!important;color:#fff!important;border:2px solid rgba(255,255,255,.25)!important;font-weight:400!important;font-size:13px!important}.dcvx-produto #dcv-kit .dckv-qt button.on,.dcvx-produto #dcv-kit .dckv-qt button.on:hover{background:#fff!important;color:#0B2A5B!important;border-color:var(--c,#F5B400)!important}.dcvx-produto #dcv-kit .dckv-qt button b{font-weight:800!important;font-size:15px!important}.dcvx-produto #dcv-kit .dckv-bt2,.dcvx-produto #dcv-kit .dckv-bt2:hover{background:#fff!important;color:#0B2A5B!important;border:0!important}</style>'; // phpcs:ignore
		// Pasta: o montador do kit (mesmo da tela inicial: fundo, WhatsApp e Instagram, logo, quantidade de kits).
		if ( 'pasta' === $prod && function_exists( 'dckit_vitrine_destaque' ) ) {
			$lf                        = isset( $_GET['lf'] ) ? sanitize_text_field( wp_unslash( $_GET['lf'] ) ) : ''; // phpcs:ignore
			$GLOBALS['dcpc_sem_extra'] = true;
			echo dckit_vitrine_destaque( $lf, '' ); // phpcs:ignore
			unset( $GLOBALS['dcpc_sem_extra'] );
			return;
		}
		echo dcpc_render( $prod ); // phpcs:ignore
	},
	5
);
