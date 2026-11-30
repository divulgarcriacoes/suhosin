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
	return array( 'pasta', 'bolsa', 'caneca', 'caneca2', 'mochila', 'camiseta' );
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
		if ( ! is_user_logged_in() || ! ( ( function_exists( 'dcomp_fr' ) && dcomp_fr() ) || ( function_exists( 'dcom_fr_atual' ) && (int) dcom_fr_atual() > 0 ) ) ) {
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
			'foto'    => dcvx_rel( (string) wp_get_attachment_url( 122139 ) ),
			'mascara' => dcvx_rel( (string) wp_get_attachment_url( 122138 ) ),
			'pedir'   => dcvx_pedir_dados(),
		);
		// Caneca: pedido minimo e preco por faixa de quantidade (metas _dcvx_min_qty e _dcvx_faixas do produto ARTE-CANECA).
		if ( ! empty( $dados['pedir']['ok'] ) && function_exists( 'dcvx_faixas' ) && function_exists( 'wc_get_product_id_by_sku' ) ) {
			$cpid                     = (int) wc_get_product_id_by_sku( 'ARTE-CANECA' );
			$dados['pedir']['min']    = max( 1, (int) get_post_meta( $cpid, '_dcvx_min_qty', true ) );
			$dados['pedir']['faixas'] = dcvx_faixas( $cpid );
		}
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
		// Estampas da rede (snippet 120791) e, na caneca, as 10 artes do mouse pad como fundo inteiro (o curso e o logo ficam por cima).
		$est = array();
		if ( function_exists( 'dcvx_estampas' ) ) {
			foreach ( dcvx_estampas( true ) as $e ) {
				$u = wp_get_attachment_image_url( (int) $e['att'], 'large' );
				$c = wp_get_attachment_image_url( (int) $e['att'], 'medium' );
				if ( $u ) {
					$est[] = array( 'n' => (string) $e['titulo'], 'k' => (string) $e['cat'], 'c' => wp_make_link_relative( $c ? $c : $u ), 'u' => wp_make_link_relative( $u ), 'nome' => ! empty( $e['nome'] ), 'tex' => ! empty( $e['tex'] ) );
				}
			}
		}
		$fundos = array();
		if ( in_array( $prod, array( 'caneca', 'caneca2', 'bolsa', 'mochila', 'camiseta' ), true ) && function_exists( 'dcmpa_artes' ) ) {
			foreach ( dcmpa_artes() as $a ) {
				$u = wp_get_attachment_url( (int) $a[0] );
				$c = wp_get_attachment_image_url( (int) $a[0], 'medium' );
				if ( $u ) {
					$est[] = array( 'n' => (string) $a[1], 'k' => 'Mouse pad', 'c' => wp_make_link_relative( $c ? $c : $u ), 'u' => wp_make_link_relative( $u ), 'nome' => true, 'tex' => true );
					$fundos[] = array( 'n' => (string) $a[1], 'k' => (string) $a[2], 'c' => wp_make_link_relative( $c ? $c : $u ) );
				}
			}
		}
		$js[] = 'window.DCVX_EST=' . wp_json_encode( $est, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		$esc  = function_exists( 'dcmpa_escola' ) ? dcmpa_escola() : array();
		$js[] = 'window.DCPC_ESC=' . wp_json_encode( array( 'tel' => isset( $esc['tel'] ) ? $esc['tel'] : '', 'ig' => isset( $esc['ig'] ) ? $esc['ig'] : '', 'logos' => (object) ( isset( $esc['logos'] ) ? $esc['logos'] : array() ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		$js[] = 'window.DCPC_FUNDOS=' . wp_json_encode( $fundos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		// A caneca 2 pede pelo mesmo produto da caneca (a ação do pedido troca caneca2 por caneca).
		$js[] = 'window.DCVX_PEDIR_CANECA2=(window.D&&window.D.pedir)||{};';
		// Mochila saco: pedido pela acao dcpc_pedir (deste arquivo), com preco por faixa e minimo do produto ARTE-MOCHILA.
		$js[] = 'window.DCVX_PEDIR_MOCHILA=' . wp_json_encode( dcpc_pedir_dados( 'ARTE-MOCHILA' ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		$js[] = 'window.DCVX_PEDIR_CAMISETA=' . wp_json_encode( dcpc_pedir_dados( 'ARTE-CAMISETA' ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		$js[] = 'window.DCVX_PROD=' . wp_json_encode( $prod ) . ';';
		// Caneca e bolsa na pagina do produto: tela padrao (igual ao mouse pad). O montador antigo fica escondido e so desenha a previa.
		$std = in_array( $prod, array( 'caneca', 'bolsa', 'mochila', 'camiseta' ), true ) && dcpc_prod_da_pagina();
		$o   = dcvx_css()
			. '<style id="dcpc-css">.dcvx-pagina .dcvx-pr{display:none!important}.dcvx-pagina .dcvx-w{max-width:none}</style>'
			. ( $std ? dcpc_std_html( $prod ) . '<div class="dcvx" style="display:none!important">' : '<div class="dcvx">' . dcpc_cabecalho( $prod ) );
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
			. '<script src="' . esc_url( trailingslashit( $up['baseurl'] ) . 'dcvx-criador.js?v=' . (int) filemtime( $arq ) ) . '"></script>'
		. ( $std ? dcpc_std_js() : dcpc_layout_produto() );
		return $o;
}

/* Cabeçalho igual ao do mouse pad: etiqueta, título, frase e as características do produto. */
function dcpc_cab_dados() {
	return array(
		'caneca'  => array( 'Caneca personalizada', 'Monte a arte da sua caneca', array( 'Tamanho' => '325 ml', 'Material' => 'Cerâmica branca AAA', 'Gravação' => 'Sublimação, colorido', 'Arte' => '21 x 9,5 cm (300 dpi)' ) ),
		'caneca2' => array( 'Caneca personalizada', 'Monte a arte da sua caneca', array( 'Modelo' => 'Caneca empilhável', 'Material' => 'Cerâmica', 'Gravação' => 'Sublimação, colorido', 'Arte' => '19,8 x 12,9 cm (300 dpi)' ) ),
		'mochila' => array( 'Mochila saco personalizada', 'Monte a arte da sua mochila', array( 'Tamanho' => '46 x 30 cm', 'Material' => 'Nylon 300', 'Gravação' => '100% personalizada', 'Destaque' => 'Super resistente' ) ),
		'camiseta' => array( 'Camiseta 100% algodão personalizada', 'Monte a sua camiseta', array( 'Malha' => '100% algodão, 170 g/m²', 'Modelo' => 'Unissex, corte regular', 'Gola' => 'Ribana com fita de reforço', 'Tamanhos' => 'P ao XGG' ) ),
		'bolsa'   => array( 'Bolsa personalizada', 'Monte a arte da sua bolsa', array( 'Tamanho' => '45 x 30 x 12 cm', 'Material' => 'Nylon 600 (estrutura) e 300 (estampa)', 'Gravação' => 'Sublimação, colorido', 'Estampa' => '100% personalizada' ) ),
	);
}

function dcpc_cabecalho( $prod ) {
	if ( ! dcpc_prod_da_pagina() ) {
		return '';
	}
	$d = dcpc_cab_dados();
	if ( ! isset( $d[ $prod ] ) ) {
		return '';
	}
	$h = '<div class="dcpc-head"><span class="dcpc-tag">' . esc_html( $d[ $prod ][0] ) . '</span><h2>' . esc_html( $d[ $prod ][1] ) . '</h2>'
		. '<p class="dcpc-sub">Escolha o fundo, coloque o logo onde quiser e veja o resultado na hora.</p><ul class="dcpc-car" aria-label="Características do produto">';
	foreach ( $d[ $prod ][2] as $k => $v ) {
		$h .= '<li><b>' . esc_html( $k ) . '</b>' . esc_html( $v ) . '</li>';
	}
	return $h . '</ul></div>';
}

/* Na pagina do produto: duas colunas (previa grande a esquerda, passos a direita) e os estilos do montador
   com prioridade sobre os do tema (o tema pinta todo botao de roxo e em maiusculas). */
function dcpc_layout_produto() {
	$css = '<style id="dcpc-lay">body.dcvx-produto .dcvx .dcvx-w{grid-template-columns:minmax(0,1.15fr) minmax(0,1fr)!important;gap:24px!important;align-items:start}'
		. 'body.dcvx-produto .dcvx .dcvx-w>.dcvx-p{grid-column:1;grid-row:1 / span 2;position:sticky;top:16px;max-width:none!important;width:auto!important}'
		. 'body.dcvx-produto .dcvx .dcvx-w>.dcvx-L{grid-column:2;grid-row:1}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R{grid-column:2;grid-row:2}body.dcvx-produto .dcvx .dcvx-w>#dcvx-buyslot{grid-column:1;grid-row:3}body.dcvx-produto .dcvx .dcvx-w>#dcvx-buyslot:empty{display:none}'
		. 'body.dcvx-produto .dcvx .dcvx-w .dcvx-p canvas{max-width:100%!important}'
		. '@media(max-width:900px){body.dcvx-produto .dcvx .dcvx-w{grid-template-columns:1fr!important}body.dcvx-produto .dcvx .dcvx-w>*{grid-column:1!important;grid-row:auto!important;position:static!important}}'
		. '.dcvx-produto .dcvx button,.dcvx-produto .dcvx label,.dcvx-produto .dcvx input{text-transform:none;letter-spacing:normal;font-family:Poppins,system-ui,-apple-system,"Segoe UI",Arial,sans-serif}'
		. '.dcvx-produto .dcvx button{background-color:#fff;color:#101828;border:1px solid #D0D5DD;border-radius:999px;font-weight:700}'
		. 'body.dcvx-produto .dcvx.dcvx{background:linear-gradient(160deg,#0B1F3F,#102C57)!important;border-radius:18px!important;padding:22px!important;color:#fff;margin:0 0 22px}'
		. 'body.dcvx-produto .dcvx .dcpc-head .dcpc-tag{display:inline-block;background:#1E6FD9;color:#fff;font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;padding:4px 10px;border-radius:99px;margin-bottom:8px}'
		. 'body.dcvx-produto .dcvx .dcpc-head h2{margin:0 0 4px!important;font-size:26px!important;color:#fff!important;line-height:1.15}body.dcvx-produto .dcvx .dcpc-head .dcpc-sub{margin:0 0 16px;color:#C9D4EA;font-size:14px}'
		. 'body.dcvx-produto .dcvx .dcpc-car{list-style:none;margin:0 0 16px;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:10px}body.dcvx-produto .dcvx .dcpc-car li{background:rgba(255,255,255,.1);border-radius:12px;padding:10px 12px;font-size:14px;color:#fff}'
		. 'body.dcvx-produto .dcvx .dcpc-car b{display:block;font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;color:#FFD98A;margin-bottom:2px}@media(max-width:700px){body.dcvx-produto .dcvx .dcpc-car{grid-template-columns:repeat(2,1fr)}}'
		. 'body.dcvx-produto .dcvx .dcvx-w>.dcvx-p{background:#fff!important;border-radius:16px!important;color:#101828}'
		. 'body.dcvx-produto .dcvx .dcvx-w .dcvx-card{border-radius:16px!important}'
		. 'body.dcvx-produto .dcvx #dcvx-buy.dcvx-ped,body.dcvx-produto .dcvx #dcvx-buy.dcvx-ped:hover,body.dcvx-produto .dcvx #dcvx-buy.dcvx-ped:focus{background:#F5B400!important;color:#0B1F3F!important;border:3px solid #fff!important;border-radius:14px!important;font-weight:900!important;font-size:18px!important;text-transform:uppercase!important;letter-spacing:.02em!important;padding:16px 14px!important;width:100%;box-shadow:0 0 0 2px #F5B400}'
		. 'body.dcvx-produto .dcvx .dcpc-q{width:100%;border:1px solid #D0D5DD;border-radius:12px;padding:12px 14px;font-size:15px;margin:0 0 10px;background:#fff;color:#101828}'
		. 'body.dcvx-produto .dcvx .dcpc-ts{display:grid;grid-template-columns:repeat(6,1fr);gap:8px}@media(max-width:600px){body.dcvx-produto .dcvx .dcpc-ts{grid-template-columns:repeat(3,1fr)}}'
		. 'body.dcvx-produto .dcvx .dcpc-ts .dcpc-t{padding:0!important;border:2px solid #E7E9F0!important;border-radius:12px!important;overflow:hidden;background:#fff!important;display:flex;flex-direction:column;cursor:pointer;color:#0B1F3F!important}'
		. 'body.dcvx-produto .dcvx .dcpc-t img{width:100%;aspect-ratio:1;object-fit:cover;display:block}body.dcvx-produto .dcvx .dcpc-t span{font-size:11.5px;font-weight:700;padding:5px 4px;line-height:1.2;text-align:center;white-space:normal!important;overflow-wrap:anywhere}'
		. 'body.dcvx-produto .dcvx .dcpc-ts .dcpc-t.on{border-color:#C9A24A!important;box-shadow:0 0 0 3px rgba(201,162,74,.35)}body.dcvx-produto .dcvx .dcpc-vz{font-size:13px;color:#667085;margin:8px 0 0}'
		. 'body.dcvx-produto .dcvx .dcpc-lin{display:flex;align-items:center;gap:10px;margin-top:12px;flex-wrap:wrap;color:#667085;font-size:13px}'
		. 'body.dcvx-produto .dcvx .dcpc-lin .dcpc-up{background:#0B1F3F!important;color:#fff!important;border:0!important;border-radius:12px!important;padding:11px 16px!important}body.dcvx-produto .dcvx .dcpc-hex{width:110px;border:1px solid #D0D5DD;border-radius:10px;padding:9px 10px;font-size:14px;font-family:ui-monospace,Menlo,Consolas,monospace;text-transform:uppercase;color:#101828;background:#fff}body.dcvx-produto .dcvx .dcpc-cor{width:46px;height:38px;border:1px solid #D0D5DD;border-radius:8px;padding:2px;background:#fff}'
				. 'body.dcvx-produto .dcvx .dcvx-w>.dcvx-R>*{background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.08)!important;border-radius:14px!important;box-shadow:none!important;color:#fff}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcvx-hd3,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcvx-hd3 *{color:#fff!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcvx-hd3>i{background:#1E6FD9!important;color:#fff!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R :is(p,small,label,span,em,b,strong,h4,h5,div):not(button):not(button *):not(.dcpc-t *):not(.dcvx-hd3 *){color:#C9D4EA!important}'
		. 'body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-ts .dcpc-t{background:rgba(255,255,255,.08)!important;border:2px solid transparent!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-t span{color:#fff!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-ts .dcpc-t.on{border-color:#C9A24A!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-q{border:0!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-lin .dcpc-up{background:rgba(255,255,255,.1)!important;border:1px solid rgba(255,255,255,.25)!important;color:#fff!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-hex,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-cor{border:0!important}'
		. 'body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcvx-hd3{cursor:pointer;font-size:17px!important;font-weight:800!important;margin:0!important;display:flex;align-items:center;gap:10px}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcvx-hd3>i{width:28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:14px}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-bd{margin-top:14px}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-2{display:grid;grid-template-columns:1fr 1fr;gap:10px}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-2 label{display:flex;flex-direction:column;gap:6px;font-size:13px;font-weight:700}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-2 input{border:0;border-radius:10px;padding:11px 12px;font-size:15px;background:#fff!important;color:#101828!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcpc-ctb{margin-top:12px}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-dica{font-size:12.5px;margin:8px 0 0}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R>.dcpc-av{background:transparent!important;border:0!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R .dcpc-av{text-align:center;font-size:14px;margin:6px 0 0;color:#FFE3A3!important}body.dcvx-produto .dcvx .dcpc-q,body.dcvx-produto .dcvx .dcpc-vz{display:none!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R>.dcpc-sv,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R>.dcpc-sv:hover,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R>.dcpc-sv:focus{display:block;width:100%;margin:12px 0 0;background:#F5B400!important;color:#0B1F3F!important;border:3px solid #fff!important;border-radius:16px!important;padding:18px 14px!important;font-size:18px!important;line-height:1.25!important;white-space:normal!important;overflow-wrap:anywhere;font-weight:900!important;letter-spacing:.02em!important;text-transform:uppercase!important;cursor:pointer;box-shadow:0 0 0 10px rgba(255,255,255,.14)!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R>.dcpc-sv.ok{background:#2EAA5E!important;color:#fff!important;font-size:16px!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-buybox{justify-content:flex-start!important;gap:10px!important;flex-wrap:wrap!important;flex-direction:row!important;align-items:center!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-buybox>#dcvx-comprar,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-buybox>#dcvx-qch,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-buybox>#dcvx-tot,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-buybox>.dcvx-ped,body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-buybox>#dcvx-faixas{flex:1 1 100%!important;width:100%!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-qch button{flex:0 0 auto}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-comprar{color:#fff!important;text-align:left!important;font-size:17px!important;margin:10px 0 2px!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-qch{justify-content:flex-start!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-qch button{background:rgba(255,255,255,.1)!important;border:2px solid rgba(255,255,255,.25)!important;color:#fff!important;border-radius:12px!important;box-shadow:none!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-qch button b{color:#fff!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-qch button.on{background:#fff!important;color:#0B2A5B!important;border-color:#F5B400!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-qch button.on b{color:#0B2A5B!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-tot{text-align:left!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-tot b{color:#fff!important;font-size:24px!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R #dcvx-buybox label input{width:90px;border:0!important;border-radius:10px!important;padding:8px 10px!important;background:#fff!important;color:#101828!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-R>#dcvx-buybox{background:transparent!important;border:0!important;padding:0!important}body.dcvx-produto .dcvx .dcvx-w>.dcvx-p .dcvx-hd3>i{display:none}'
. '.dcvx-produto .dcvx h2,.dcvx-produto .dcvx h3{font-family:Poppins,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;text-transform:none;letter-spacing:normal}</style>';
	// Copia cada regra dos estilos do montador com "body.dcvx-produto" na frente: assim elas vencem as regras do tema.
	$js = '<script>(function(){function cv(r){if(r.selectorText){return r.selectorText.split(",").map(function(x){return "body.dcvx-produto "+x.trim();}).join(",")+"{"+r.style.cssText+"}";}'
		. 'if(r.media&&r.cssRules){var t="";[].forEach.call(r.cssRules,function(x){t+=cv(x);});return "@media "+r.media.mediaText+"{"+t+"}";}return r.cssText;}'
		. 'function pf(){var l=document.getElementById("dcpc-lay");if(l&&l.parentNode!==document.head){document.head.appendChild(l);}[].forEach.call(document.querySelectorAll("style"),function(s){if(s.getAttribute("data-dcpc")||s.id==="dcpc-lay"||s.textContent.indexOf("dcvx")<0){return;}s.setAttribute("data-dcpc","1");var o=[];try{[].forEach.call(s.sheet.cssRules,function(r){o.push(cv(r));});}catch(e){return;}'
		. 'var n=document.createElement("style");n.setAttribute("data-dcpc","1");n.textContent=o.join("");document.head.appendChild(n);});}'
		. 'function cols(){var w=document.querySelector(".dcvx .dcvx-w");if(!w){return;}var L=w.querySelector(":scope>.dcvx-L"),P=w.querySelector(":scope>.dcvx-p"),R=w.querySelector(":scope>.dcvx-R");if(!L||!P||!R){return;}'
		. 'L.style.setProperty("display","none","important");[].forEach.call(R.children,function(k){var h=k.querySelector(".dcvx-hd3"),t=h?h.textContent:"";if(/Estampas prontas|Pode enviar/i.test(t)){k.style.setProperty("display","none","important");}if(h&&/Personalize e gere/i.test(t)){[].forEach.call(h.childNodes,function(x){if(x.nodeType===3&&/Personalize/.test(x.nodeValue)){x.nodeValue="Logo, texto e stickers";}});}});'
		. 'var n=1;[].forEach.call(R.children,function(k){if(k.style.display==="none"){return;}var i=k.querySelector(".dcvx-hd3>i");if(i){i.textContent=n++;}});'
		. 'if(window.innerWidth>900){w.style.setProperty("grid-template-columns","minmax(0,1.15fr) minmax(0,1fr)","important");w.style.removeProperty("grid-template-rows");P.style.gridArea="1 / 1";R.style.gridArea="1 / 2";}'
		. 'else{w.style.setProperty("grid-template-columns","1fr","important");P.style.gridArea="";R.style.gridArea="";}}'
		. 'function sa(t){return (t||"").toLowerCase().normalize("NFD").replace(/[\\u0300-\\u036f]/g,"");}'
		. 'function fundo(){var R=document.querySelector(".dcvx .dcvx-w>.dcvx-R"),F=window.DCPC_FUNDOS;if(!R||!F||!F.length||document.getElementById("dcpc-fd")){return;}'
		. 'var c=document.createElement("div");c.className="dcvx-card";c.id="dcpc-fd";c.innerHTML="<h3 class=\"dcvx-hd3\"><i>2</i>Escolha o fundo</h3><input type=\"search\" class=\"dcpc-q\" placeholder=\"Buscar arte (ex.: tecnologia, roxo, abstrato)\"><div class=\"dcpc-ts\"></div><p class=\"dcpc-vz\" hidden>Nenhuma arte com essa palavra. Tente outra, ou envie a sua imagem.</p><div class=\"dcpc-lin\"><button type=\"button\" class=\"dcpc-up\">Enviar minha imagem</button><span>ou cor lisa</span><input type=\"color\" class=\"dcpc-cor\" value=\"#0B2A5B\" aria-label=\"Cor lisa\"><input type=\"text\" class=\"dcpc-hex\" value=\"#0B2A5B\" maxlength=\"7\" spellcheck=\"false\" placeholder=\"#0B2A5B\" aria-label=\"Código da cor (hexadecimal)\"></div>";'
		. 'R.insertBefore(c,R.firstChild);var ts=c.querySelector(".dcpc-ts");'
		. 'F.forEach(function(f){var b=document.createElement("button");b.type="button";b.className="dcpc-t";b.setAttribute("data-k",sa(f.n+" "+f.k));var im=document.createElement("img");im.src=f.c;im.alt="";im.loading="lazy";var sp=document.createElement("span");sp.textContent=f.n;b.appendChild(im);b.appendChild(sp);'
		. 'b.addEventListener("click",function(){var t=null;[].forEach.call(document.querySelectorAll("#dcvx-txg button"),function(x){if(x.title===f.n){t=x;}});if(!t){return;}var era=b.classList.contains("on");t.click();[].forEach.call(ts.children,function(x){x.classList.toggle("on",x===b&&!era);});});ts.appendChild(b);});'
		. 'var q=c.querySelector(".dcpc-q"),vz=c.querySelector(".dcpc-vz");q.addEventListener("input",function(){var p=sa(q.value).trim().split(/\\s+/).filter(Boolean),n=0;[].forEach.call(ts.children,function(b){var ok=p.every(function(w){return b.getAttribute("data-k").indexOf(w)>-1;});b.style.display=ok?"":"none";if(ok){n++;}});vz.hidden=n>0;});'
		. 'var tf=function(){return document.getElementById("dcvx-txf");};c.querySelector(".dcpc-up").addEventListener("click",function(){var x=tf();if(x){x.click();}});'
		. 'c.querySelector(".dcpc-cor").addEventListener("change",function(){var x=tf(),v=this.value;if(!x||!window.DataTransfer){return;}var k=document.createElement("canvas");k.width=1200;k.height=1200;var g=k.getContext("2d");g.fillStyle=v;g.fillRect(0,0,1200,1200);'
		. 'k.toBlob(function(bl){var d=new DataTransfer();d.items.add(new File([bl],"cor-lisa.png",{type:"image/png"}));x.files=d.files;x.dispatchEvent(new Event("change",{bubbles:true}));[].forEach.call(ts.children,function(y){y.classList.remove("on");});});});var hx=c.querySelector(".dcpc-hex"),co=c.querySelector(".dcpc-cor");co.addEventListener("input",function(){hx.value=co.value.toUpperCase();});hx.addEventListener("input",function(){var v=hx.value.trim();if(v&&v.charAt(0)!=="#"){v="#"+v;}if(!/^#[0-9a-fA-F]{6}$/.test(v)){return;}co.value=v.toLowerCase();co.dispatchEvent(new Event("change",{bubbles:true}));});}'
				. 'function padrao(){var R=document.querySelector(".dcvx .dcvx-w>.dcvx-R");if(!R||R.getAttribute("data-pad")){return;}var fd=document.getElementById("dcpc-fd"),s3=R.querySelector(".dcvx-s3");if(!fd||!s3){return;}R.setAttribute("data-pad","1");'
		. 'var h=fd.querySelector(".dcvx-hd3");h.classList.add("dcvx-ac");var bd=document.createElement("div");bd.className="dcpc-bd";while(h.nextSibling){bd.appendChild(h.nextSibling);}fd.appendChild(bd);'
		. 'var h3=s3.querySelector(":scope>.dcvx-hd3");if(h3){[].forEach.call(h3.childNodes,function(x){if(x.nodeType===3){x.nodeValue="";}});h3.appendChild(document.createTextNode("Logo"));}'
		. '[].forEach.call(s3.querySelectorAll(".dcvx-sub"),function(sb){var sh=sb.querySelector(".dcvx-hd3"),t=sh?sh.textContent:"";if(/Texto|Stickers|Background/.test(t)){sb.style.setProperty("display","none","important");}else{if(sh){sh.style.setProperty("display","none","important");}var sbd=sb.querySelector(".dcvx-bd");if(sbd){sbd.style.setProperty("display","block","important");}}});'
		. 'var c3=document.createElement("div");c3.className="dcvx-card";c3.id="dcpc-ct";c3.innerHTML="<h3 class=\\"dcvx-hd3 dcvx-ac\\"><i>3</i>Telefone e Instagram</h3><div class=\\"dcpc-bd\\"><div class=\\"dcpc-2\\"><label>WhatsApp<input type=\\"text\\" id=\\"dcpc-tel\\" placeholder=\\"(11) 91234-5678\\"></label><label>Instagram<input type=\\"text\\" id=\\"dcpc-ig\\" placeholder=\\"@suaescola\\"></label></div><div class=\\"dcpc-lin\\"><button type=\\"button\\" class=\\"dcpc-up\\" id=\\"dcpc-ctb\\">Colocar na arte</button></div><p class=\\"dcpc-dica\\">Entram na arte como texto. Depois é só arrastar para onde quiser.</p></div>";s3.parentNode.insertBefore(c3,s3.nextSibling);'
		. 'var E=window.DCPC_ESC||{};c3.querySelector("#dcpc-tel").value=E.tel||"";c3.querySelector("#dcpc-ig").value=E.ig||"";c3.querySelector("#dcpc-ctb").addEventListener("click",function(){var t=[c3.querySelector("#dcpc-tel").value.trim(),c3.querySelector("#dcpc-ig").value.trim()].filter(Boolean).join("   "),tx=document.getElementById("dcvx-tx"),tb=document.getElementById("dcvx-tb");if(!t||!tx||!tb){return;}tx.value=t;tb.click();});'
		. 'var bx=document.getElementById("dcvx-buybox");if(bx){var av=document.createElement("p");av.className="dcpc-av";av.textContent="Quando a arte estiver do seu jeito, salve para liberar o botão de compra.";var sv=document.createElement("button");sv.type="button";sv.className="dcpc-sv";sv.textContent="Salvar a arte para avançar a compra";R.appendChild(av);R.appendChild(sv);R.appendChild(bx);bx.style.setProperty("display","none","important");'
		. 'sv.addEventListener("click",function(){sv.classList.add("ok");var cm=document.getElementById("dcvx-comprar");if(cm){cm.textContent="Quantas unidades?";}sv.textContent="Arte salva ✓ escolha a quantidade e peça";av.style.display="none";bx.style.setProperty("display","flex","important");if(bx.scrollIntoView){bx.scrollIntoView({behavior:"smooth",block:"center"});}});}'
		. 'var K=[fd,s3,c3];function corpo(k){return k.querySelector(":scope>.dcvx-bd")||k.querySelector(":scope>.dcpc-bd");}function abre(card){K.forEach(function(k){var hh=k.querySelector(":scope>.dcvx-hd3"),b=corpo(k),on=(k===card);if(b){b.style.setProperty("display",on?"block":"none","important");}if(hh){hh.classList.toggle("fecha",!on);}});}'
		. 'K.forEach(function(k){var hh=k.querySelector(":scope>.dcvx-hd3");if(!hh){return;}hh.addEventListener("click",function(ev){ev.stopImmediatePropagation();ev.preventDefault();var b=corpo(k);abre(b&&b.style.display==="none"?k:null);},true);});abre(fd);}'
		. 'pf();cols();setTimeout(function(){fundo();padrao();cols();pf();},600);setTimeout(function(){fundo();padrao();cols();pf();},2000);window.addEventListener("resize",function(){setTimeout(cols,0);});'
		. 'document.addEventListener("click",function(){setTimeout(pf,50);},true);})();</script>';
	return $css . $js;
}

/* Tela padrao (copia exata do mouse pad): 1 fundo, 2 logo, 3 telefone e Instagram, 4 quantas unidades e o botao Pedir. */
/* Camiseta de algodao: as cores da malha (tabela do fornecedor) e as areas de arte (frente e costas). */
function dcpc_cam_cores() {
	return array(
		array( '101', 'Branca', '#FFFFFF' ),
		array( '103', 'Preta', '#303030' ),
		array( '104', 'Azul marinho', '#1F3C75' ),
		array( '114', 'Azul royal', '#3C53A0' ),
		array( '154', 'Azul turquesa', '#5CBFD3' ),
		array( '105', 'Vermelha', '#DD2A34' ),
		array( '115', 'Vinho', '#801710' ),
		array( '102', 'Rosa pink', '#DE3A8A' ),
		array( '112', 'Rosa bebê', '#EC86A8' ),
		array( '128', 'Laranja', '#EF941B' ),
		array( '108', 'Amarela', '#F4E745' ),
		array( '119', 'Verde limão', '#C0E000' ),
		array( '109', 'Verde bandeira', '#51A637' ),
		array( '113', 'Cinza mescla', '#999999' ),
	);
}

function dcpc_cam_cores_html() {
	$h = '<div class="dcpc-cores" id="dcstd-cores" role="radiogroup" aria-label="Cor da camiseta">';
	foreach ( dcpc_cam_cores() as $c ) {
		$h .= '<button type="button" role="radio" aria-checked="false" data-h="' . esc_attr( $c[2] ) . '" data-n="' . esc_attr( $c[1] ) . '" data-c="' . esc_attr( $c[0] ) . '" title="' . esc_attr( $c[1] ) . '"><i style="background:' . esc_attr( $c[2] ) . '"></i><span>' . esc_html( $c[1] ) . '</span></button>';
	}
	return $h . '</div><p class="dcpc-fsub" id="dcstd-cornm" style="margin-top:8px">Cor escolhida: Branca</p>';
}

function dcpc_cam_areas_html() {
	$h = '';
	foreach ( array( array( 'f', 2, 'Arte da frente', '46 x 25 cm' ), array( 'c', 3, 'Arte das costas', '46 x 31 cm' ) ) as $a ) {
		$h .= '<div class="dcmpa-sec" data-k="a' . $a[0] . '"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>' . $a[1] . '</i>' . $a[2] . '<b class="seta">&#9662;</b></button><div class="dcmpa-sb">'
			. '<div class="dcmpa-lin"><button type="button" class="dcmpa-btn" data-aa="' . $a[0] . '" data-src="logo">Logo da escola</button><label class="dcmpa-btn" data-aa="' . $a[0] . '" data-src="file">Enviar imagem<input type="file" data-aaf="' . $a[0] . '" accept="image/png,image/jpeg,image/webp"></label><button type="button" class="dcmpa-btn" data-aa="' . $a[0] . '" data-src="x">Sem arte</button></div><div class="dcmpa-lvs" data-alv="' . $a[0] . '"></div>'
			. '<p style="font-size:12px;color:#C9D4EA;margin:8px 0 0">Área da arte: até ' . $a[3] . '. Arraste para posicionar. O que passar da área não sai na camiseta. Para não sair um quadrado em volta, use PNG com fundo transparente.</p>'
			. '<div class="dcmpa-r"><span style="width:62px">Tamanho</span><input type="range" data-as="' . $a[0] . '" min="20" max="150" value="100"></div>'
			. '<div class="dcmpa-r"><span style="width:62px">Giro</span><input type="range" data-ar="' . $a[0] . '" min="-180" max="180" value="0"><button type="button" class="dcmpa-btn" data-ac="' . $a[0] . '">Centralizar</button></div></div></div>';
	}
	return $h;
}

function dcpc_std_html( $prod ) {
	$d = dcpc_cab_dados();
	$d = isset( $d[ $prod ] ) ? $d[ $prod ] : $d['caneca'];
	$fdtams = array( 'caneca' => 'A arte da caneca tem 21 x 9,5 cm: use imagem deitada e de boa qualidade.', 'bolsa' => 'A bolsa tem 45 x 30 cm: use imagem deitada e de boa qualidade.', 'mochila' => 'A mochila tem 30 x 46 cm: use imagem em pé e de boa qualidade.', 'camiseta' => 'A imagem cobre a frente e as costas da camiseta: use imagem deitada e de boa qualidade.' );
	$fdtam  = isset( $fdtams[ $prod ] ) ? $fdtams[ $prod ] : 'Use imagem de boa qualidade.';
	$css = <<<'DCSTDCSS'
<style id="dcstd-css">
#dcstd{background:linear-gradient(160deg,#0B1F3F,#102C57);border-radius:18px;padding:22px;margin:0 0 22px;color:#fff;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;container-type:inline-size}
#dcstd *{box-sizing:border-box}
#dcstd button,#dcstd input,#dcstd label,#dcstd span,#dcstd h2,#dcstd h3{text-transform:none;letter-spacing:0;font-family:inherit}
#dcstd .dcmpa-top{letter-spacing:.06em;text-transform:uppercase}
@container (max-width:760px){#dcstd .dcmpa-grid{grid-template-columns:1fr}#dcstd .dcmpa-ts{grid-template-columns:repeat(6,1fr)}}
@container (max-width:480px){#dcstd .dcmpa-ts{grid-template-columns:repeat(3,1fr)}#dcstd .dcmpa-2{grid-template-columns:1fr}}
#dcstd .dcmpa-top{display:inline-block;background:#1E6FD9;font-size:11px;font-weight:800;letter-spacing:.06em;padding:4px 10px;border-radius:99px;margin-bottom:8px}
#dcstd h2{margin:0 0 4px;font-size:26px;color:#fff;line-height:1.15}
#dcstd .dcmpa-sub{margin:0 0 16px;color:#C9D4EA;font-size:14px}
#dcstd .dcmpa-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);gap:22px;align-items:start}
@media(max-width:860px){#dcstd .dcmpa-grid{grid-template-columns:1fr}}
#dcstd .dcmpa-prev{background:#fff;border-radius:14px;padding:8px}
#dcstd canvas{width:100%;height:auto;display:block;border-radius:10px;touch-action:none;cursor:grab}
#dcstd .dcmpa-dica{color:#5B6478;font-size:12.5px;margin:6px 4px 2px;text-align:center}
#dcstd h3{margin:16px 0 8px;font-size:15px;color:#fff;display:flex;align-items:center;gap:8px}
#dcstd h3 i{background:#1E6FD9;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:13px}
#dcstd .dcmpa-sec{background:rgba(255,255,255,.05);border-radius:12px;margin-top:10px;overflow:hidden}
#dcstd .dcmpa-sh{width:100%;display:flex;align-items:center;gap:8px;background:none;border:0;color:#fff;font-weight:700;font-size:15px;padding:12px 14px;cursor:pointer;text-align:left}
#dcstd .dcmpa-sh i{background:#1E6FD9;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:13px;flex:none}
#dcstd .dcmpa-sh .seta{margin-left:auto;transition:transform .2s;font-size:14px}
#dcstd .dcmpa-sec .dcmpa-sb{display:none;padding:0 14px 14px}
#dcstd .dcmpa-sec.on .dcmpa-sb{display:block}
#dcstd .dcmpa-sec.on .seta{transform:rotate(180deg)}
#dcstd .dcmpa-ts{display:grid;grid-template-columns:repeat(6,1fr);gap:7px}
@media(max-width:520px){#dcstd .dcmpa-ts{grid-template-columns:repeat(3,1fr)}}
#dcstd .dcmpa-t{border:2px solid transparent;border-radius:9px;overflow:hidden;cursor:pointer;background:rgba(255,255,255,.06);padding:0;display:flex;flex-direction:column}
#dcstd .dcmpa-t img{width:100%;aspect-ratio:1/1;object-fit:cover;display:block}
#dcstd .dcmpa-t.on{border-color:#C9A24A;background:rgba(201,162,74,.18)}
#dcstd .dcmpa-t span{display:block;font-size:11px;font-weight:600;padding:5px 4px 6px;color:#fff;text-align:center;line-height:1.2;white-space:normal}
#dcstd .dcmpa-lvs{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
#dcstd .dcmpa-lv{width:104px;border:2px solid transparent;border-radius:10px;background:rgba(255,255,255,.08);padding:0;cursor:pointer;overflow:hidden;text-align:center}
#dcstd .dcmpa-lv.on{border-color:#C9A24A;background:rgba(201,162,74,.18)}
#dcstd .dcmpa-lv .pv{height:56px;background:repeating-conic-gradient(#9aa6bd 0 25%,#c9d1e0 0 50%) 0 0/12px 12px;display:flex;align-items:center;justify-content:center}
#dcstd .dcmpa-lv .pv i{font-weight:800;color:#0B1F3F;font-size:15px}
#dcstd .dcmpa-lv img{max-width:92%;max-height:46px;object-fit:contain;display:block}
#dcstd .dcmpa-lv span{display:block;font-size:11px;font-weight:600;color:#fff;padding:4px 3px 5px;line-height:1.15}
#dcstd .dcmpa-lin{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:8px}
#dcstd .dcmpa-btn{background:#27406b;color:#fff;border:1px solid #3b5a8f;border-radius:9px;padding:9px 13px;font-size:13px;font-weight:700;cursor:pointer;display:inline-block}
#dcstd .dcmpa-btn.on{background:#fff;color:#0B1F3F;border-color:#C9A24A}
#dcstd input[type=file]{display:none}
#dcstd input[type=color]{width:44px;height:38px;padding:0;border:0;border-radius:8px;background:none}
#dcstd .dcmpa-r{display:flex;align-items:center;gap:10px;margin-top:8px;font-size:13px;color:#C9D4EA}
#dcstd .dcmpa-r input[type=range]{flex:1}
#dcstd .dcmpa-tx{width:100%;padding:10px 12px;border-radius:10px;border:0;font-size:14px;color:#111}
#dcstd .dcmpa-2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
#dcstd .dcmpa-ok{display:block;width:100%;margin-top:14px;background:#F5B400;color:#0B2A5B;font-weight:900;font-size:18px;border:0;border-radius:6px;padding:16px;cursor:pointer;text-transform:none;letter-spacing:normal}
#dcstd .dcmpa-ok:hover{filter:brightness(1.07)}
#dcstd .dcpc-vt{margin-top:10px;text-align:center;color:#fff;font-size:15px}#dcstd .dcpc-vt b{color:#fff;font-size:20px;font-weight:800}
#dcstd .dcmpa-ok:disabled{opacity:.6;animation:none}
#dcstd .dcmpa-ok.salva{background:#2EAA5E;color:#fff;animation:none;box-shadow:none}
@keyframes dcstd-pulsa{0%{box-shadow:0 0 0 0 rgba(245,180,0,.7)}70%{box-shadow:0 0 0 14px rgba(245,180,0,0)}100%{box-shadow:0 0 0 0 rgba(245,180,0,0)}}
#dcstd .dcmpa-car{list-style:none;margin:0 0 16px;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
#dcstd .dcmpa-car li{background:rgba(255,255,255,.1);border-radius:12px;padding:10px 12px;font-size:14px;color:#fff}
#dcstd .dcmpa-car b{display:block;font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;color:#FFD98A;margin-bottom:2px}
@media(max-width:700px){#dcstd .dcmpa-car{grid-template-columns:repeat(2,1fr)}}
#dcstd .dcmpa-hex{width:110px;border:0;border-radius:10px;padding:9px 10px;font-size:14px;font-family:ui-monospace,Menlo,Consolas,monospace;text-transform:uppercase;color:#101828;background:#fff}
#dcstd .dcpc-csw{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0 4px}#dcstd .dcpc-csw button{width:30px;height:30px;border-radius:50%!important;border:2px solid rgba(255,255,255,.7)!important;padding:0!important;min-height:0!important;cursor:pointer}#dcstd .dcpc-csw button.on{outline:3px solid #F5B400;outline-offset:1px}
#dcstd .dcmpa-qch{display:flex;flex-wrap:wrap;gap:8px}
#dcstd.dcpc-cam #dcstd-ts,#dcstd.dcpc-cam .dcpc-fd,#dcstd.dcpc-cam .dcpc-fd+.dcpc-fsub,#dcstd.dcpc-cam .dcpc-fd+.dcpc-fsub+.dcmpa-lin,#dcstd.dcpc-cam [data-k=logo]{display:none!important}
#dcstd .dcpc-cores{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}
#dcstd .dcpc-cores button{background:rgba(255,255,255,.06)!important;border:2px solid rgba(255,255,255,.18)!important;border-radius:12px!important;padding:6px 2px!important;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:4px;color:#fff!important;font-size:10.5px!important;line-height:1.15;text-transform:none!important;font-weight:600!important;min-height:0}
#dcstd .dcpc-cores button i{width:30px;height:30px;border-radius:50%;border:2px solid rgba(255,255,255,.7);display:block}
#dcstd .dcpc-cores button.on{border-color:#F5B400!important;background:rgba(255,255,255,.16)!important}
@media(max-width:640px){#dcstd .dcpc-cores{grid-template-columns:repeat(5,1fr)}}
#dcstd .dcmpa-qch[hidden]{display:none!important}
#dcstd .dcpc-grade{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}
#dcstd .dcpc-grade label{display:flex;flex-direction:column;align-items:center;gap:4px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.2);border-radius:12px;padding:8px 6px;color:#fff}
#dcstd .dcpc-grade label b{font-size:14px;font-weight:800}
#dcstd .dcpc-grade input{width:100%;max-width:80px;text-align:center;font-size:16px;font-weight:700;border-radius:8px;border:1px solid rgba(255,255,255,.35);background:#fff;color:#0B2A5B;padding:6px 4px}
#dcstd .dcpc-fx{margin-top:12px;color:#fff}#dcstd .dcpc-fx>b{display:block;font-size:13px;color:#C9D4EA;margin-bottom:6px}#dcstd .dcpc-fx div{display:grid;grid-template-columns:repeat(5,1fr);gap:6px}#dcstd .dcpc-fx button{background:rgba(255,255,255,.1)!important;border:2px solid rgba(255,255,255,.25)!important;border-radius:12px!important;padding:8px 4px!important;text-align:center;font-size:12px!important;color:#fff!important;cursor:pointer;text-transform:none!important;font-weight:600!important;line-height:1.25}#dcstd .dcpc-fx button b{display:block;font-size:15px;font-weight:800}#dcstd .dcpc-fx button.on{background:#fff!important;color:#0B2A5B!important;border-color:#F5B400!important}#dcstd .dcpc-fx{margin:0 0 12px}
#dcstd .dcpc-gtot{margin:10px 0 0;color:#fff;font-size:15px}#dcstd .dcpc-gtot b{font-size:18px}
#dcstd .dcpc-med{margin-top:12px;background:rgba(255,255,255,.06);border-radius:12px;padding:10px 12px;color:#fff;overflow-x:auto}
#dcstd .dcpc-med small{color:#C9D4EA;font-size:11.5px}
#dcstd .dcpc-med table{border-collapse:collapse;margin:8px 0 4px;width:100%;font-size:13px}
#dcstd .dcpc-med th,#dcstd .dcpc-med td{padding:4px 5px;text-align:center;color:#fff}
#dcstd .dcpc-med tr:first-child th{font-weight:800}
#dcstd .dcmpa-qch button{background:rgba(255,255,255,.1)!important;border:2px solid rgba(255,255,255,.25)!important;color:#fff!important;border-radius:12px!important;padding:8px 12px!important;font-size:12.5px!important;cursor:pointer;line-height:1.25!important;text-align:left!important;text-transform:none!important;letter-spacing:normal!important;font-weight:400!important}
#dcstd .dcmpa-qch button b{display:block;font-size:15px;font-weight:800}
#dcstd .dcmpa-qch button.on{background:#fff!important;color:#0B2A5B!important;border-color:#F5B400!important}
#dcstd .dcmpa-tot{margin-top:10px;color:#C9D3E8;font-size:15px}
#dcstd .dcmpa-tot b{color:#fff;font-size:24px;font-weight:800}
#dcstd .dcmpa-msg{margin-top:10px;font-size:14px;color:#FFD9A8;min-height:20px}
#dcstd .dcmpa-msg.ok{color:#9CF0B8}
#dcstd .dcpc-fd{display:flex;align-items:center;gap:14px;border:2px dashed rgba(255,255,255,.55);border-radius:16px;padding:14px 16px;cursor:pointer;background:rgba(255,255,255,.06);color:#fff;margin-top:10px}#dcstd .dcpc-fd:hover{border-color:#F5B400;background:rgba(255,255,255,.12)}#dcstd .dcpc-fd i{flex:0 0 64px;height:44px;border-radius:8px;background:rgba(255,255,255,.15) center/cover no-repeat;display:flex;align-items:center;justify-content:center;font-style:normal}#dcstd .dcpc-fd b{display:block;font-size:16px;color:#fff!important}#dcstd .dcpc-fd small{display:block;color:#C9D3E8!important;font-size:12.5px;margin-top:2px;line-height:1.4}#dcstd .dcpc-fsub{margin:12px 0 0;font-size:13px;font-weight:700;color:#C9D4EA}
</style>
DCSTDCSS;
	$h  = $css . '<section id="dcstd"' . ( 'camiseta' === $prod ? ' class="dcpc-cam"' : '' ) . ' aria-label="' . esc_attr( $d[1] ) . '"><span class="dcmpa-top">' . esc_html( $d[0] ) . '</span><h2>' . esc_html( $d[1] ) . '</h2>';
	$h .= '<p class="dcmpa-sub">' . ( 'camiseta' === $prod ? 'Escolha a cor, coloque a arte na frente e nas costas e veja o resultado na hora.' : 'Escolha o fundo, coloque o logo onde quiser e veja o resultado na hora.' ) . '</p><ul class="dcmpa-car" aria-label="Características do produto">';
	foreach ( $d[2] as $k => $v ) {
		$h .= '<li><b>' . esc_html( $k ) . '</b>' . esc_html( $v ) . '</li>';
	}
	$h .= '</ul><div class="dcmpa-grid"><div><div class="dcmpa-prev"><p class="dcmpa-dica">Arraste o logo e o telefone/Instagram, cada um para onde quiser. O tamanho e o giro ficam dentro de cada passo.</p></div></div><div>';
	$h .= '<div class="dcmpa-sec on"><button type="button" class="dcmpa-sh" aria-expanded="true"><i>1</i>' . ( 'camiseta' === $prod ? 'Cor da camiseta' : 'Escolha o fundo' ) . '<b class="seta">&#9662;</b></button><div class="dcmpa-sb">' . ( 'camiseta' === $prod ? dcpc_cam_cores_html() : '' ) . '<div class="dcmpa-ts" id="dcstd-ts"></div>'
		. '<label class="dcpc-fd"><i id="dcstd-upi"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></i><span><b id="dcstd-upt">Ou envie a sua imagem</b><small>Uma imagem do seu computador ou celular. ' . esc_html( $fdtam ) . '</small></span><input type="file" id="dcstd-up" accept="image/png,image/jpeg,image/webp"></label><p class="dcpc-fsub">Ou use só uma cor (digite o código ou clique no quadrado)</p><div class="dcmpa-lin"><input type="color" id="dcstd-cor" value="#0B2A5B" aria-label="Cor lisa"><input type="text" id="dcstd-hex" class="dcmpa-hex" value="#0B2A5B" maxlength="7" spellcheck="false" aria-label="Código da cor (hexadecimal)" placeholder="#0B2A5B"></div>' . ( 'bolsa' === $prod ? '<p class="dcpc-fsub">Lateral da bolsa (opcional)</p><div class="dcmpa-lin"><label class="dcmpa-btn">Colocar arte na lateral<input type="file" id="dcstd-lart" accept="image/png,image/jpeg,image/webp"></label><button type="button" class="dcmpa-btn" id="dcstd-lart-x" hidden>Tirar a arte da lateral</button></div><div id="dcstd-lart-ctl" hidden><div class="dcmpa-r"><span style="width:62px">Tamanho</span><input type="range" id="dcstd-size-lart" min="30" max="200" value="100"></div><div class="dcmpa-r"><span style="width:62px">Giro</span><input type="range" id="dcstd-rot-lart" min="-180" max="180" value="0"><button type="button" class="dcmpa-btn" id="dcstd-center-lart">Encaixar na lateral</button></div></div><p style="font-size:12px;color:#C9D4EA;margin:6px 0 0">Opcional: uma imagem só para a lateral. A arte da lateral tem 8 x 18 cm, na vertical: use imagem em pé e de boa qualidade. Depois arraste a arte para onde quiser e use o Tamanho para aumentar ou diminuir.</p>' : '' ) . '</div></div>';
	$h .= ( 'camiseta' === $prod ? dcpc_cam_areas_html() : '' );
	$h .= '<div class="dcmpa-sec" data-k="logo"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>2</i>Logo<b class="seta">&#9662;</b></button><div class="dcmpa-sb"><div class="dcmpa-lvs" id="dcstd-lv"></div>'
		. '<div class="dcmpa-lin"><label class="dcmpa-btn">Enviar outro logo<input type="file" id="dcstd-lgup" accept="image/png,image/jpeg,image/webp"></label></div>'
		. '<div class="dcmpa-r"><span style="width:62px">Tamanho</span><input type="range" id="dcstd-size-logo" min="8" max="90" value="34"></div>'
		. '<div class="dcmpa-r"><span style="width:62px">Giro</span><input type="range" id="dcstd-rot-logo" min="-180" max="180" value="0"><button type="button" class="dcmpa-btn" id="dcstd-center-logo">Centralizar</button></div></div></div>';
	$h .= '<div class="dcmpa-sec" data-k="cont"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>' . ( 'camiseta' === $prod ? 4 : 3 ) . '</i>Telefone e Instagram<b class="seta">&#9662;</b></button><div class="dcmpa-sb">'
		. '<div class="dcmpa-2"><input type="text" id="dcstd-tel" class="dcmpa-tx" placeholder="WhatsApp (ex.: (15) 99999-9999)" maxlength="40"><input type="text" id="dcstd-ig" class="dcmpa-tx" placeholder="@suaescola" maxlength="40"></div>'
		. '<p style="font-size:12px;color:#C9D4EA;margin:6px 0 0">Saem impressos onde você colocar, separados do logo. Deixe em branco o que não quiser.</p>' . '<p class="dcpc-fsub">Cor da letra e do ícone</p><div class="dcpc-csw" id="dcstd-csw" aria-label="Cores do logo"></div><div class="dcmpa-lin"><input type="color" id="dcstd-ccor" value="#ffffff" aria-label="Cor da letra e do ícone"><input type="text" id="dcstd-chex" class="dcmpa-hex" value="" maxlength="7" spellcheck="false" placeholder="Automática" aria-label="Código da cor da letra (hexadecimal)"><button type="button" class="dcmpa-btn on" id="dcstd-cauto">Automática</button></div>'
		. ( 'bolsa' === $prod ? '<input type="text" id="dcstd-lat" class="dcmpa-tx" style="margin-top:10px" placeholder="Escrito na lateral (opcional). Ex.: Jesus nossa torre forte" maxlength="40" aria-label="Escrito na lateral da bolsa"><p style="font-size:12px;color:#C9D4EA;margin:6px 0 0">Sai em pé na lateral da bolsa, de baixo para cima. Deixe em branco se não quiser.</p>' : '' )
		. '<div class="dcmpa-r"><span style="width:62px">Tamanho</span><input type="range" id="dcstd-size-cont" min="8" max="90" value="34"></div>'
		. '<div class="dcmpa-r"><span style="width:62px">Giro</span><input type="range" id="dcstd-rot-cont" min="-180" max="180" value="0"><button type="button" class="dcmpa-btn" id="dcstd-center-cont">Centralizar</button></div></div></div>';
	$h .= '<div class="dcmpa-sec dcmpa-q4"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>' . ( 'camiseta' === $prod ? 5 : 4 ) . '</i>Quantas unidades?<b class="seta">&#9662;</b></button><div class="dcmpa-sb">' . ( 'camiseta' === $prod ? '<p class="dcpc-fsub" style="margin-top:0">Quantas camisetas de cada tamanho? (mínimo 5 no total)</p><div class="dcpc-grade" id="dcstd-grade">' . implode( '', array_map( function ( $t ) { return '<label><b>' . $t . '</b><input type="number" min="0" max="999" step="1" inputmode="numeric" value="" placeholder="0" data-t="' . $t . '" aria-label="Quantidade no tamanho ' . $t . '"></label>'; }, array( 'P', 'M', 'G', 'GG', 'XGG' ) ) ) . '</div><p class="dcpc-gtot" id="dcstd-gtot">Total: 0 camisetas</p>' . '<div class="dcpc-med"><b>Medidas (cm)</b><table><tr><th>Tamanho</th><th>P</th><th>M</th><th>G</th><th>GG</th><th>XGG</th></tr><tr><th>A</th><td>69</td><td>72</td><td>74</td><td>76</td><td>78</td></tr><tr><th>B</th><td>50</td><td>53</td><td>56</td><td>59</td><td>63</td></tr></table><small>A = altura (comprimento) · B = largura. Nos artigos de têxtil podem existir desvios de 5% em relação às medidas indicadas.</small></div>' : '' ) . '<div class="dcmpa-qch" id="dcstd-qch"' . ( 'camiseta' === $prod ? ' hidden' : '' ) . '></div><div class="dcmpa-tot" id="dcstd-tot"></div></div></div>';
	$skus = array( 'caneca' => 'ARTE-CANECA', 'bolsa' => 'ARTE-BOLSA', 'mochila' => 'ARTE-MOCHILA', 'camiseta' => 'ARTE-CAMISETA' );
	if ( isset( $skus[ $prod ] ) && function_exists( 'wc_get_product_id_by_sku' ) ) {
		$h .= dcpc_artes_anteriores( (int) wc_get_product_id_by_sku( $skus[ $prod ] ), 'camiseta' === $prod ? 6 : 5 );
	}
	$h .= '<button type="button" class="dcmpa-ok" id="dcstd-ok">Pedir</button><div class="dcpc-vt" id="dcstd-vt"></div><div class="dcmpa-msg" id="dcstd-msg" role="status"></div></div></div></section>';
	return $h;
}

function dcpc_std_js() {
	$js = <<<'DCSTDJS'
(function(){
var R=document.getElementById('dcstd'),A=window.__dcvx;if(!R||!A){return;}window.__dcvxSemAlca=1;
var $=function(i){return document.getElementById(i);},E=window.DCPC_ESC||{},LG=E.logos||{},F=window.DCPC_FUNDOS||[],escuro=true,lv='auto';
var cv=$('dcvx-cv');if(cv){R.querySelector('.dcmpa-prev').insertBefore(cv,R.querySelector('.dcmpa-dica'));}
function abre(sec){[].forEach.call(R.querySelectorAll('.dcmpa-sec'),function(x){x.classList.toggle('on',x===sec);x.querySelector('.dcmpa-sh').setAttribute('aria-expanded',x===sec?'true':'false');});}
[].forEach.call(R.querySelectorAll('.dcmpa-sh'),function(h){h.addEventListener('click',function(){var s=h.parentNode;abre(s.classList.contains('on')?null:s);var k=s.getAttribute('data-k');if(k==='logo'){A.lset({});}else if(k==='cont'){A.cset({});}});});
function luz(img){try{var c=document.createElement('canvas');c.width=c.height=16;var g=c.getContext('2d');g.drawImage(img,0,0,16,16);var d=g.getImageData(0,0,16,16).data,t=0,i;for(i=0;i<d.length;i+=4){t+=0.299*d[i]+0.587*d[i+1]+0.114*d[i+2];}return t/(d.length/4);}catch(e){return 0;}}
function fundoMudou(l){escuro=l<150;if(lv==='auto'){poeLogo();}poeCont();if(window.__dcstdLat){window.__dcstdLat();}}
/* 1 fundo */
var ts=$('dcstd-ts'),txf=function(){return $('dcvx-txf');},atual=null;
F.forEach(function(f){var b=document.createElement('button');b.type='button';b.className='dcmpa-t';b.title=f.n;var im=document.createElement('img');im.src=f.c;im.alt=f.n;im.loading='lazy';var sp=document.createElement('span');sp.textContent=f.n;b.appendChild(im);b.appendChild(sp);
b.addEventListener('click',function(){if(atual===b){return;}var t=null;[].forEach.call(document.querySelectorAll('#dcvx-txg button'),function(x){if(x.title===f.n){t=x;}});if(!t){return;}t.click();atual=b;[].forEach.call(ts.children,function(x){x.classList.toggle('on',x===b);});if(im.complete&&im.naturalWidth){fundoMudou(luz(im));}else{im.onload=function(){fundoMudou(luz(im));};}});ts.appendChild(b);});
function manda(file){var x=txf();if(!x||!window.DataTransfer){return;}var d=new DataTransfer();d.items.add(file);x.files=d.files;x.dispatchEvent(new Event('change',{bubbles:true}));atual=null;[].forEach.call(ts.children,function(y){y.classList.remove('on');});}
$('dcstd-up').addEventListener('change',function(){var f=this.files&&this.files[0];if(!f){return;}manda(f);var u=URL.createObjectURL(f),i=new Image();i.onload=function(){fundoMudou(luz(i));var ui=$('dcstd-upi'),ut=$('dcstd-upt');if(ui){ui.style.backgroundImage='url('+u+')';ui.innerHTML='';}if(ut){ut.textContent='Imagem escolhida. Clique para trocar';}};i.src=u;this.value='';});
var co=$('dcstd-cor'),hx=$('dcstd-hex');
function cor(v){var k=document.createElement('canvas');k.width=k.height=1200;var g=k.getContext('2d');g.fillStyle=v;g.fillRect(0,0,1200,1200);k.toBlob(function(bl){manda(new File([bl],'cor-lisa.png',{type:'image/png'}));var r=parseInt(v.substr(1,2),16),gg=parseInt(v.substr(3,2),16),bb=parseInt(v.substr(5,2),16);fundoMudou(0.299*r+0.587*gg+0.114*bb);});}
co.addEventListener('input',function(){hx.value=co.value.toUpperCase();});co.addEventListener('change',function(){hx.value=co.value.toUpperCase();cor(co.value);});
hx.addEventListener('input',function(){var v=hx.value.trim();if(v&&v.charAt(0)!=='#'){v='#'+v;}if(!/^#[0-9a-fA-F]{6}$/.test(v)){return;}co.value=v.toLowerCase();cor(co.value);});
/* 2 logo */
var ROT={cor:'Colorido',branco:'Branco',ce:'Colorido p/ fundo escuro',v:'Vertical colorido',vb:'Vertical branco',ve:'Vertical colorido p/ fundo escuro'},lvb=$('dcstd-lv'),ks=['cor','branco','ce','v','vb','ve'].filter(function(k){return LG[k];});
function urlLogo(){if(lv!=='auto'){return LG[lv];}var u=escuro?(LG.ce||LG.branco||LG.cor||LG.vb||LG.v):(LG.cor||LG.branco||LG.v||LG.vb);return u||((window.D&&D.escola&&D.escola.logo)||'');}
function poeLogo(){if(lv==='file'||$('dcstd-cores')){return;}var u=urlLogo();if(u){A.lgu(u);}}
function tile(k,nome,inner){var b=document.createElement('button');b.type='button';b.className='dcmpa-lv'+(k==='auto'?' on':'');b.innerHTML='<div class="pv">'+inner+'</div><span>'+nome+'</span>';b.addEventListener('click',function(){lv=k;[].forEach.call(lvb.children,function(x){x.classList.toggle('on',x===b);});poeLogo();});lvb.appendChild(b);}
if(ks.length){tile('auto','Automático','<i>Auto</i>');ks.forEach(function(k){tile(k,ROT[k],'<img src="'+LG[k]+'" alt="">');});}else{lvb.style.display='none';}
$('dcstd-lgup').addEventListener('change',function(){var f=this.files&&this.files[0],x=$('dcvx-lgin');if(!f||!x||!window.DataTransfer){return;}var d=new DataTransfer();d.items.add(f);x.files=d.files;x.dispatchEvent(new Event('change',{bubbles:true}));lv='file';[].forEach.call(lvb.children,function(y){y.classList.remove('on');});this.value='';});
$('dcstd-size-logo').addEventListener('input',function(){A.lset({k:(+this.value)/34});});
$('dcstd-rot-logo').addEventListener('input',function(){A.lset({r:(+this.value)*Math.PI/180});});
/* area de impressao do logo (bolsa: mascara MASCARA-LOGO + medidas do Corel): o logo abre encaixado nela, com a perspectiva da frente */
var QL={bolsa:[[432.7,454.0],[993.7,463.0],[1001.2,798.3],[435.7,841.0]]}[window.DCVX_PROD]||null;
function encaixa(){if(QL&&A.lquad&&A.lquad(QL)){$('dcstd-size-logo').value=Math.round(A.k()*34);$('dcstd-rot-logo').value=0;}}
window.__dcvxLogoOk=encaixa;
$('dcstd-center-logo').addEventListener('click',function(){if(QL){encaixa();return;}A.lset({c:1});$('dcstd-rot-logo').value=0;});
/* 3 telefone e instagram: icone + texto, numa linha (icone do WhatsApp igual ao da pasta do kit) */
function icWa(g,x,y,s,c){g.save();g.translate(x,y);var u=s/100;g.strokeStyle=c;g.fillStyle=c;/* balao: circulo com o rabinho embaixo a esquerda */g.lineWidth=8*u;g.lineJoin='round';g.beginPath();g.arc(0,0,40*u,Math.PI*0.80,Math.PI*0.66+Math.PI*2,false);g.lineTo(-43*u,44*u);g.closePath();g.stroke();/* telefone */g.beginPath();g.moveTo(-17*u,-23*u);g.bezierCurveTo(-23*u,-22*u,-27*u,-15*u,-25*u,-7*u);g.bezierCurveTo(-21*u,9*u,-9*u,21*u,7*u,25*u);g.bezierCurveTo(15*u,27*u,22*u,23*u,23*u,17*u);g.lineTo(24*u,12*u);g.bezierCurveTo(24*u,10*u,23*u,8*u,21*u,7*u);g.lineTo(12*u,3*u);g.bezierCurveTo(10*u,2*u,8*u,3*u,7*u,4*u);g.lineTo(3*u,9*u);g.bezierCurveTo(-5*u,5*u,-11*u,-1*u,-15*u,-9*u);g.lineTo(-10*u,-13*u);g.bezierCurveTo(-9*u,-14*u,-8*u,-16*u,-9*u,-18*u);g.lineTo(-13*u,-27*u);g.bezierCurveTo(-14*u,-28*u,-15*u,-29*u,-17*u,-23*u);g.closePath();g.fill();g.restore();}
function ico(c2,k,x,y,s,cr){var cx=x+s/2,r;c2.save();c2.strokeStyle=cr;c2.fillStyle=cr;c2.lineWidth=s*0.1;c2.lineCap='round';c2.lineJoin='round';
if(k==='wa'){c2.restore();icWa(c2,cx,y,s,cr);return;}
else{var q=s*0.84,x0=x+(s-q)/2,y0=y-q/2,rr=q*0.28;c2.beginPath();c2.moveTo(x0+rr,y0);c2.lineTo(x0+q-rr,y0);c2.arcTo(x0+q,y0,x0+q,y0+rr,rr);c2.lineTo(x0+q,y0+q-rr);c2.arcTo(x0+q,y0+q,x0+q-rr,y0+q,rr);c2.lineTo(x0+rr,y0+q);c2.arcTo(x0,y0+q,x0,y0+q-rr,rr);c2.lineTo(x0,y0+rr);c2.arcTo(x0,y0,x0+rr,y0,rr);c2.closePath();c2.stroke();c2.beginPath();c2.arc(cx,y,q*0.2,0,Math.PI*2);c2.stroke();c2.beginPath();c2.arc(x0+q*0.78,y0+q*0.22,q*0.05,0,Math.PI*2);c2.fill();}
c2.restore();}
var tel=$('dcstd-tel'),ig=$('dcstd-ig');tel.value=E.tel||'';ig.value=E.ig||'';
function poeCont(){var t=tel.value.trim(),g=ig.value.trim(),it=[];if(t){it.push({k:'wa',t:t});}if(g){it.push({k:'ig',t:g.charAt(0)==='@'?g:'@'+g});}if(!it.length){A.ct(null);return;}
var fs=80,ic=fs*1.05,gi=fs*0.35,gp=fs*1.4,tw=0,i,c=document.createElement('canvas'),g2=c.getContext('2d');g2.font='700 '+fs+'px Arial, Helvetica, sans-serif';for(i=0;i<it.length;i++){it[i].w=ic+gi+g2.measureText(it[i].t).width;tw+=it[i].w+(i?gp:0);}
/* camiseta: telefone e Instagram um em cada linha */var col=!!$('dcstd-cores'),lh=fs*1.45,mw=0;for(i=0;i<it.length;i++){mw=Math.max(mw,it[i].w);}
c.width=Math.ceil((col?mw:tw)+20);c.height=Math.ceil(col?(it.length-1)*lh+fs*1.9:fs*1.9);g2=c.getContext('2d');var cr=window.__dcpcCC||(escuro?'#FFFFFF':'#111111'),x=10,y=Math.round(fs*0.85);g2.font='700 '+fs+'px Arial, Helvetica, sans-serif';g2.textAlign='left';g2.textBaseline='middle';g2.fillStyle=cr;
for(i=0;i<it.length;i++){if(col){x=10+(mw-it[i].w)/2;}ico(g2,it[i].k,x,y,ic,cr);g2.fillText(it[i].t,x+ic+gi,y+fs*0.04);if(col){y+=lh;}else{x+=it[i].w+gp;}}A.ct(c,tamCont());if(QC&&A.iquad){A.iquad('ct',QC,fitCont());}}
/* areas de impressao do telefone/Instagram e da frase da lateral (bolsa: mascaras enviadas sobre a foto) */
var QC={bolsa:[[437.2,906.5],[1009.5,842.0],[1007.2,920.0],[437.2,1014.5]]}[window.DCVX_PROD]||null,QT={bolsa:[[210.2,436.7],[339.2,445.0],[330.2,1011.2],[201.9,970.7]]}[window.DCVX_PROD]||null;
function fitCont(){return Math.max(0.3,Math.min(1,(+$('dcstd-size-cont').value)/34*0.92));}
function tamCont(){var L=A.lay();return (+$('dcstd-size-cont').value)/34*L.wrap*0.62;}
tel.addEventListener('input',poeCont);ig.addEventListener('input',poeCont);
(function(){var cc=$('dcstd-ccor'),ch=$('dcstd-chex'),ca=$('dcstd-cauto');if(!cc||!ch||!ca){return;}function usa(v){window.__dcpcCC=v;ca.classList.toggle('on',!v);poeCont();}cc.addEventListener('input',function(){ch.value=cc.value.toUpperCase();usa(ch.value);});ch.addEventListener('input',function(){var v=ch.value.trim();if(v&&v.charAt(0)!=='#'){v='#'+v;}if(/^#[0-9a-fA-F]{6}$/.test(v)){cc.value=v.toLowerCase();usa(v.toUpperCase());}});ca.addEventListener('click',function(){ch.value='';usa(null);var sw=$('dcstd-csw');if(sw){[].forEach.call(sw.children,function(x){x.classList.remove('on');});}});
function coresDoLogo(src,cb){/* cores principais do logo da escola (sem o branco e o preto de fundo), para a cor da letra */var im=new Image();im.onload=function(){try{var c=document.createElement('canvas'),n=64;c.width=n;c.height=n;var g=c.getContext('2d');g.drawImage(im,0,0,n,n);var d=g.getImageData(0,0,n,n).data,h={},i,k,r,gg,b;for(i=0;i<d.length;i+=4){if(d[i+3]<160){continue;}r=d[i];gg=d[i+1];b=d[i+2];if(Math.min(r,gg,b)>232||Math.max(r,gg,b)<28){continue;}k=(r>>4)+','+(gg>>4)+','+(b>>4);if(!h[k]){h[k]={n:0,r:0,g:0,b:0};}h[k].n++;h[k].r+=r;h[k].g+=gg;h[k].b+=b;}var L=Object.keys(h).map(function(k){var o=h[k];return [o.n,Math.round(o.r/o.n),Math.round(o.g/o.n),Math.round(o.b/o.n)];}).sort(function(a,b){return b[0]-a[0];}),out=[];L.forEach(function(x){if(out.length>=4||x[0]<6){return;}for(var j=0;j<out.length;j++){var y=out[j];if(Math.abs(x[1]-y[1])+Math.abs(x[2]-y[2])+Math.abs(x[3]-y[3])<90){return;}}out.push(x);});cb(out.map(function(x){return '#'+[x[1],x[2],x[3]].map(function(v){return ('0'+v.toString(16)).slice(-2);}).join('').toUpperCase();}));}catch(e){cb([]);}};im.onerror=function(){cb([]);};im.src=src;}
function mostraSw(L){var sw=$('dcstd-csw');if(!sw){return;}L=L.concat(['#FFFFFF','#000000']);sw.innerHTML='';L.forEach(function(h){var b=document.createElement('button');b.type='button';b.title=h;b.setAttribute('aria-label','Cor '+h);b.style.background=h;b.addEventListener('click',function(){var t=ch;t.value=h;t.dispatchEvent(new Event('input',{bubbles:true}));[].forEach.call(sw.children,function(x){x.classList.toggle('on',x===b);});});sw.appendChild(b);});}
var u0=(typeof LG!=='undefined'&&(LG.cor||LG.v||LG.ce))||urlLogo();if(u0){coresDoLogo(u0,mostraSw);}else{mostraSw([]);}})();
/* bolsa: frase opcional na lateral (em pe, de baixo para cima) */
var lat=$('dcstd-lat');if(lat&&A.lat){var poeLat=function(){var t=lat.value.trim();if(!t){A.lat(null);return;}var fs=90,c=document.createElement('canvas'),g=c.getContext('2d');g.font='700 '+fs+'px Arial, Helvetica, sans-serif';c.width=Math.ceil(g.measureText(t).width+24);c.height=Math.ceil(fs*1.35);g=c.getContext('2d');g.font='700 '+fs+'px Arial, Helvetica, sans-serif';g.textAlign='center';g.textBaseline='middle';g.fillStyle=escuro?'#FFFFFF':'#111111';g.fillText(t,c.width/2,c.height/2+fs*0.04);var rc=document.createElement('canvas');rc.width=c.height;rc.height=c.width;var rg=rc.getContext('2d');rg.translate(0,rc.height);rg.rotate(-Math.PI/2);rg.drawImage(c,0,0);A.lat(rc,{x:274,y:724,w:100,h:560,r:0});if(QT&&A.iquad){A.iquad('lt',QT,0.92);}};lat.addEventListener('input',poeLat);window.__dcstdLat=poeLat;}
/* bolsa: arte opcional so da lateral (cobre a area da lateral, recortada no formato dela) */
var lart=$('dcstd-lart'),lartx=$('dcstd-lart-x'),lctl=$('dcstd-lart-ctl');if(lart&&A.lart&&QT){lart.addEventListener('change',function(){var f=this.files&&this.files[0];if(!f){return;}var u=URL.createObjectURL(f),im=new Image();im.onload=function(){function d(a,b){return Math.hypot(a[0]-b[0],a[1]-b[1]);}var ar=((d(QT[0],QT[1])+d(QT[3],QT[2]))/2)/((d(QT[0],QT[3])+d(QT[1],QT[2]))/2),H=1600,W=Math.round(H*ar),c=document.createElement('canvas');c.width=W;c.height=H;var g=c.getContext('2d'),k=Math.max(W/im.naturalWidth,H/im.naturalHeight),dw=im.naturalWidth*k,dh=im.naturalHeight*k;g.imageSmoothingQuality='high';g.drawImage(im,(W-dw)/2,(H-dh)/2,dw,dh);URL.revokeObjectURL(u);A.lart(c);A.iquad('la',QT,1);lartx.hidden=false;lctl.hidden=false;$('dcstd-size-lart').value=100;$('dcstd-rot-lart').value=0;};im.src=u;this.value='';});lartx.addEventListener('click',function(){A.lart(null);lartx.hidden=true;lctl.hidden=true;});$('dcstd-size-lart').addEventListener('input',function(){if(A.laset){A.laset({k:(+this.value)/100});}});$('dcstd-rot-lart').addEventListener('input',function(){if(A.laset){A.laset({r:(+this.value)*Math.PI/180});}});$('dcstd-center-lart').addEventListener('click',function(){A.iquad('la',QT,1);$('dcstd-size-lart').value=100;$('dcstd-rot-lart').value=0;});}
$('dcstd-size-cont').addEventListener('input',function(){if(QC&&A.iquad){A.iquad('ct',QC,fitCont());return;}A.cset({w:tamCont()});});
$('dcstd-rot-cont').addEventListener('input',function(){A.cset({r:(+this.value)*Math.PI/180});});
$('dcstd-center-cont').addEventListener('click',function(){$('dcstd-rot-cont').value=0;if(QC&&A.iquad){A.iquad('ct',QC,fitCont());return;}A.cset({c:1});});
/* 4 quantas unidades + pedir: usam o pedido do montador (salva a arte e coloca no carrinho) */
var ch=$('dcstd-qch'),tot=$('dcstd-tot'),ok=$('dcstd-ok');
function sinc(){var oq=$('dcvx-qch'),ot=$('dcvx-tot'),ob=$('dcvx-buy');if(!oq||!ob){return;}
if(ch.children.length!==oq.children.length){ch.innerHTML='';[].forEach.call(oq.children,function(o){var b=document.createElement('button');b.type='button';b.addEventListener('click',function(){o.click();sinc();});ch.appendChild(b);});}
[].forEach.call(oq.children,function(o,i){var b=ch.children[i];if(b.innerHTML!==o.innerHTML){b.innerHTML=o.innerHTML;}b.classList.toggle('on',o.classList.contains('on'));});
var h=ot?ot.innerHTML.replace(/^(\d+) x /,'$1 unid. × '):'';if(tot.innerHTML!==h){tot.innerHTML=h;}var vt=$('dcstd-vt');if(vt&&vt.innerHTML!==h){vt.innerHTML=h;}if(ok.textContent!==ob.textContent){ok.textContent=ob.textContent;}ok.disabled=ob.disabled;if(typeof barra==='function'){barra(ob.disabled);}if(window.__dcpcGradeChk){window.__dcpcGradeChk();}}
/* camiseta de algodao: 1 cor da camiseta (pinta a malha pela mascara), 2 arte da frente, 3 arte das costas (cada uma no seu quadro) */
(function(){var CC=$('dcstd-cores');if(!CC||!A.aart){return;}
var fonte={f:'logo',c:'x'},ult={},lvA={f:'auto',c:'auto'};
function urlA(k){return lvA[k]==='auto'?urlLogo():(LG[lvA[k]]||urlLogo());}
function aplicaCor(b){var h=b.getAttribute('data-h');hx.value=h;co.value=h.toLowerCase();cor(h);[].forEach.call(CC.children,function(x){x.classList.toggle('on',x===b);x.setAttribute('aria-checked',x===b?'true':'false');});var nm=$('dcstd-cornm');if(nm){nm.textContent='Cor escolhida: '+b.getAttribute('data-n')+' ('+b.getAttribute('data-c')+')';}window.__dcpcCor=b.getAttribute('data-n')+' ('+b.getAttribute('data-c')+')';setTimeout(refazLogo,350);}
[].forEach.call(CC.children,function(b){b.addEventListener('click',function(){aplicaCor(b);});});
function imgCv(src,cb){var im=new Image();im.onload=function(){var mx=1800,k=Math.min(1,mx/Math.max(im.naturalWidth,im.naturalHeight)),c=document.createElement('canvas');c.width=Math.max(1,Math.round(im.naturalWidth*k));c.height=Math.max(1,Math.round(im.naturalHeight*k));c.getContext('2d').drawImage(im,0,0,c.width,c.height);cb(c);};im.src=src;}
function marca(k){[].forEach.call(R.querySelectorAll('[data-aa="'+k+'"]'),function(b){b.classList.toggle('on',b.getAttribute('data-src')===fonte[k]);});var bx=R.querySelector('[data-alv="'+k+'"]');if(bx&&ks.length){bx.style.display=fonte[k]==='logo'?'':'none';}}
/* versoes do logo da escola (as mesmas do passo Logo dos outros produtos), uma escolha para a frente e outra para as costas */
[].forEach.call(R.querySelectorAll('[data-alv]'),function(box){var k=box.getAttribute('data-alv');function t(v,nome,inner){var b=document.createElement('button');b.type='button';b.className='dcmpa-lv'+(v==='auto'?' on':'');b.innerHTML='<div class="pv">'+inner+'</div><span>'+nome+'</span>';b.addEventListener('click',function(){lvA[k]=v;fonte[k]='logo';ult[k]=null;marca(k);[].forEach.call(box.children,function(x){x.classList.toggle('on',x===b);});refazLogo();});box.appendChild(b);}if(ks.length){t('auto','Automático','<i>Auto</i>');ks.forEach(function(v){t(v,ROT[v],'<img src="'+LG[v]+'" alt="">');});}else{box.style.display='none';}});
function poe(k,src){var s=R.querySelector('[data-as="'+k+'"]'),r=R.querySelector('[data-ar="'+k+'"]');if(s){s.value=100;}if(r){r.value=0;}if(!src){A.aart(k,null);return;}imgCv(src,function(c){A.aart(k,c,0.9);});}
function refazLogo(){['f','c'].forEach(function(k){if(fonte[k]==='logo'){var u=urlA(k);if(u&&u!==ult[k]){ult[k]=u;poe(k,u);}}});}
[].forEach.call(R.querySelectorAll('button[data-aa]'),function(b){b.addEventListener('click',function(){var k=b.getAttribute('data-aa'),s=b.getAttribute('data-src');fonte[k]=s;ult[k]=null;marca(k);if(s==='logo'){refazLogo();}else{poe(k,null);}});});
[].forEach.call(R.querySelectorAll('input[data-aaf]'),function(inp){inp.addEventListener('change',function(){var f=this.files&&this.files[0],k=inp.getAttribute('data-aaf');if(!f){return;}fonte[k]='file';ult[k]=null;marca(k);poe(k,URL.createObjectURL(f));this.value='';});});
[].forEach.call(R.querySelectorAll('input[data-as]'),function(s){s.addEventListener('input',function(){A.aset(s.getAttribute('data-as'),{k:(+s.value)/100});});});
[].forEach.call(R.querySelectorAll('input[data-ar]'),function(s){s.addEventListener('input',function(){A.aset(s.getAttribute('data-ar'),{r:(+s.value)*Math.PI/180});});});
[].forEach.call(R.querySelectorAll('button[data-ac]'),function(b){b.addEventListener('click',function(){var k=b.getAttribute('data-ac'),r=R.querySelector('[data-ar="'+k+'"]');if(r){r.value=0;}A.aset(k,{c:1});});});
var t2=0;(function ini2(){if(txf()&&document.querySelector('#dcvx-txg button')){A.lgu('');aplicaCor(CC.firstChild);marca('f');marca('c');return;}if(++t2<60){setTimeout(ini2,250);}})();
})();
/* camiseta: quantas de cada tamanho; a soma vira a quantidade do pedido e os tamanhos vao junto */
(function(){var gd=$('dcstd-grade');if(!gd){return;}var ins=gd.querySelectorAll('input'),gt=$('dcstd-gtot');
/* botoes de quantidade com o preco de cada faixa: o cliente escolhe o total e distribui nos tamanhos */var PF=(window.DCVX_PEDIR_CAMISETA||{}).faixas||[],META=0,fx=document.createElement('div');fx.className='dcpc-fx';gd.parentNode.insertBefore(fx,gd.previousSibling);function fmtR(v){return 'R$ '+(+v).toFixed(2).replace('.',',');}function pinta(s){if(!PF.length){fx.style.display='none';return;}var q=META||s,ix=-1;PF.forEach(function(r,i){if(q>=r.q){ix=i;}});fx.innerHTML='<b>Quantas camisetas?</b><div>'+PF.map(function(r,i){return '<button type="button" data-q="'+r.q+'"'+(i===ix?' class="on"':'')+'><b>'+r.q+' un.</b>'+fmtR(r.p)+'/un.</button>';}).join('')+'</div>';[].forEach.call(fx.querySelectorAll('button'),function(b){b.addEventListener('click',function(){META=+b.getAttribute('data-q');muda();});});}function soma(){var s=0;[].forEach.call(ins,function(i){s+=Math.max(0,parseInt(i.value,10)||0);});return s;}
window.__dcvxExtra=function(){var o={};[].forEach.call(ins,function(i){var n=Math.max(0,parseInt(i.value,10)||0);if(n){o[i.getAttribute('data-t')]=n;}});return {tamanhos:JSON.stringify(o),cor_camiseta:window.__dcpcCor||''};};
window.__dcpcGradeChk=function(){var s=soma(),ob=$('dcvx-buy');var env=ob&&/Enviando|Colocando/i.test(ob.textContent);if(s<5&&!env){ok.disabled=true;ok.textContent=s?'Faltam '+(5-s)+' para o mínimo de 5':'Escolha os tamanhos';}else if(META&&s<META&&!env){ok.disabled=true;ok.textContent='Distribua mais '+(META-s)+' nos tamanhos';}};
function muda(){var s=soma();if(META&&s>META){META=0;}pinta(s);gt.innerHTML='Total: <b>'+s+'</b> '+(s===1?'camiseta':'camisetas')+(META&&s<META?' · faltam '+(META-s)+' para '+META:(s&&s<5?' · mínimo 5':''));var bq=$('dcvx-qtd');if(bq&&s>=5){bq.value=s;bq.dispatchEvent(new Event('input',{bubbles:true}));bq.dispatchEvent(new Event('change',{bubbles:true}));}sinc();window.__dcpcGradeChk();}
[].forEach.call(ins,function(i){i.addEventListener('input',muda);});setTimeout(muda,0);})();
var bx=$('dcvx-buybox');if(bx&&window.MutationObserver){new MutationObserver(sinc).observe(bx,{subtree:true,childList:true,characterData:true,attributes:true});}
ok.addEventListener('click',function(){var ob=$('dcvx-buy');if(ob&&!ob.disabled){ob.click();}});
/* barra de carregamento enquanto o pedido sobe (arte + previa) */
var br=document.createElement('div');br.id='dcstd-bar';br.innerHTML='<div class="tr"><i></i></div><p></p>';ok.parentNode.insertBefore(br,ok.nextSibling);var bst=document.createElement('style');bst.textContent='#dcstd-bar{display:none;margin-top:10px}#dcstd-bar.on{display:block}#dcstd-bar .tr{height:10px;border-radius:99px;background:rgba(255,255,255,.15);overflow:hidden}#dcstd-bar i{display:block;height:100%;width:0;background:#F5B400;border-radius:99px;transition:width .4s}#dcstd-bar p{margin:6px 0 0;font-size:13px;color:#C9D4EA;text-align:center}';document.head.appendChild(bst);
var bt0=0,btm=null;function barra(on){var i=br.querySelector('i'),t=br.querySelector('p');if(on&&!btm){bt0=Date.now();br.classList.add('on');btm=setInterval(function(){var s=(Date.now()-bt0)/1000,pc=Math.min(95,100*(1-Math.exp(-s/8)));i.style.width=pc.toFixed(0)+'%';t.textContent=(s<3?'Preparando a arte…':(s<12?'Enviando a arte e a prévia…':'Colocando no carrinho…'))+' '+pc.toFixed(0)+'%';},300);}else if(!on&&btm){clearInterval(btm);btm=null;i.style.width='100%';setTimeout(function(){br.classList.remove('on');i.style.width='0';},600);}}
window.addEventListener('pagehide',function(){if(btm){br.querySelector('i').style.width='100%';}});
/* comeca igual ao mouse pad: primeira arte, logo automatico e o contato da escola */
sinc();setTimeout(sinc,500);poeLogo();poeCont();var tn=0;(function ini(){if($('dcstd-cores')){return;}var t0=ts.firstChild;if(t0&&document.querySelector('#dcvx-txg button')){t0.click();return;}if(++tn<40){setTimeout(ini,250);}})();
})();
DCSTDJS;
	return '<script>' . $js . '</script>';
}

/* Pedido do Criador (caneca, pasta, bolsa): a arte e a previa sobem sem gerar miniaturas (o upload fica rapido). */
add_filter(
	'intermediate_image_sizes_advanced',
	function ( $s ) {
		if ( wp_doing_ajax() && isset( $_POST['action'] ) && in_array( $_POST['action'], array( 'dcvx_pedir', 'dcpc_pedir' ), true ) ) { // phpcs:ignore
			return array();
		}
		return $s;
	}
);

/* Carrinho: item do Criador abaixo do minimo do produto sobe sozinho para o minimo (nao trava o checkout). */
add_action(
	'woocommerce_check_cart_items',
	function () {
		if ( null === WC()->cart ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $key => $it ) {
			if ( empty( $it['dcvx'] ) ) {
				continue;
			}
			$m = (int) get_post_meta( (int) $it['product_id'], '_dcvx_min_qty', true );
			if ( $m > 1 && (int) $it['quantity'] < $m ) {
				WC()->cart->set_quantity( $key, $m, true );
			}
		}
	},
	5
);

/* Pedido: grava a arte e a previa do item do Criador (caneca, caneca 2, bolsa, pasta) para a producao, as telas de Pedidos de Arte e o "Comprar de novo". O kit grava pelo dc-kit-matricula. */
add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $oi, $key, $v ) {
		if ( empty( $v['dcvx'] ) || ! is_array( $v['dcvx'] ) ) {
			return;
		}
		if ( function_exists( 'dckit_eh_kit' ) && dckit_eh_kit( $v['product_id'] ) ) {
			return;
		}
		$d  = $v['dcvx'];
		$k  = isset( $d['prod'] ) ? (string) $d['prod'] : 'caneca';
		$nm = array( 'caneca' => 'da caneca', 'caneca2' => 'da caneca', 'pasta' => 'da pasta', 'bolsa' => 'da bolsa', 'mochila' => 'da mochila', 'camiseta' => 'da frente' );
		$nm = isset( $nm[ $k ] ) ? $nm[ $k ] : '';
		if ( ! empty( $d['arte'] ) ) {
			$oi->add_meta_data( '_dcvx_arte', (int) $d['arte'], true );
			$u = wp_get_attachment_url( (int) $d['arte'] );
			if ( $u ) {
				$oi->add_meta_data( 'Arte ' . $nm, $u, true );
			}
		}
		if ( ! empty( $d['previa'] ) ) {
			$oi->add_meta_data( '_dcvx_previa', (int) $d['previa'], true );
			$u = wp_get_attachment_url( (int) $d['previa'] );
			if ( $u ) {
				$oi->add_meta_data( 'Prévia ' . $nm, $u, true );
			}
		}
		$oi->add_meta_data( '_dcvx_curso', isset( $d['curso'] ) ? (string) $d['curso'] : '', true );
		$oi->add_meta_data( '_dcvx_prod', $k, true );
		if ( ! empty( $d['tam'] ) ) {
			$oi->add_meta_data( 'Tamanhos', (string) $d['tam'], true );
		}
		if ( ! empty( $d['cor'] ) ) {
			$oi->add_meta_data( 'Cor da camiseta', (string) $d['cor'], true );
		}
		if ( ! empty( $d['arte2'] ) ) {
			$oi->add_meta_data( '_dcvx_arte2', (int) $d['arte2'], true );
			$u2 = wp_get_attachment_url( (int) $d['arte2'] );
			if ( $u2 ) {
				$oi->add_meta_data( 'Arte das costas', $u2, true );
			}
		}
	},
	30,
	3
);

/* "Comprar de novo" (Minha conta > Pedidos): o botao aparece tambem em pedido em andamento, e o item volta para o carrinho com a MESMA arte. */
add_filter(
	'woocommerce_valid_order_statuses_for_order_again',
	function ( $s ) {
		return array_values( array_unique( array_merge( (array) $s, array( 'completed', 'processing', 'on-hold' ) ) ) );
	}
);
/* Dados do carrinho para repetir um item ja pedido com a MESMA arte (mouse pad, kit, caneca, bolsa, pasta). null = item sem arte. */
function dcpc_dados_item( $item ) {
	$arte = (int) $item->get_meta( '_dcvx_arte' );
	if ( ! $arte || ! wp_get_attachment_url( $arte ) ) {
		return null;
	}
	$pid    = (int) $item->get_product_id();
	$previa = (int) $item->get_meta( '_dcvx_previa' );
	if ( defined( 'DCMPA_PID' ) && DCMPA_PID === $pid ) {
		return array(
			'dcmpa'     => array(
				'arte'     => $arte,
				'previa'   => $previa,
				'fundo'    => (int) $item->get_meta( '_dcvx_fundo' ),
				'logo'     => (int) $item->get_meta( '_dcvx_logo' ),
				'contatos' => (string) $item->get_meta( 'Contatos no mouse pad' ),
			),
			'dcmpa_uid' => md5( uniqid( 'dcmpa', true ) ),
		);
	}
	$kit = function_exists( 'dckit_eh_kit' ) && dckit_eh_kit( $pid );
	$d   = array(
		'arte'   => $arte,
		'previa' => $previa,
		'curso'  => (string) $item->get_meta( '_dcvx_curso' ),
		'prod'   => $kit ? 'kit' : ( $item->get_meta( '_dcvx_prod' ) ? (string) $item->get_meta( '_dcvx_prod' ) : 'caneca' ),
	);
	if ( $kit ) {
		$d['fundo'] = (int) $item->get_meta( '_dckit_fundo' );
		$d['logo']  = (int) $item->get_meta( '_dckit_logo' );
	}
	return array( 'dcvx' => $d );
}

add_filter(
	'woocommerce_order_again_cart_item_data',
	function ( $data, $item ) {
		$x = dcpc_dados_item( $item );
		return $x ? array_merge( (array) $data, $x ) : $data;
	},
	10,
	2
);

/* "Meus pedidos anteriores" na pagina do produto: o cliente (que nao ve Minha conta > Pedidos) repete um pedido com a mesma arte. */
function dcpc_artes_anteriores( $pid, $n = 5 ) {
	$pid = (int) $pid;
	if ( ! $pid || ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) ) {
		return '';
	}
	$ords = wc_get_orders(
		array(
			'customer_id' => get_current_user_id(),
			'limit'       => 40,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'status'      => array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed' ),
		)
	);
	$vis = array();
	$out = '';
	foreach ( $ords as $o ) {
		foreach ( $o->get_items() as $iid => $it ) {
			if ( (int) $it->get_product_id() !== $pid ) {
				continue;
			}
			$arte = (int) $it->get_meta( '_dcvx_arte' );
			$pv   = (int) $it->get_meta( '_dcvx_previa' );
			if ( ! $arte || isset( $vis[ $arte ] ) || ! $pv || ! wp_get_attachment_url( $pv ) || ! wp_get_attachment_url( $arte ) ) {
				continue;
			}
			$vis[ $arte ] = 1;
			$url          = wp_nonce_url( add_query_arg( 'dcpc_de_novo', (int) $iid, home_url( '/' ) ), 'dcpc_de_novo_' . (int) $iid );
			$out         .= '<div class="dcpc-an-i"><img src="' . esc_url( wp_get_attachment_url( $pv ) ) . '" alt="Arte do pedido ' . esc_attr( $o->get_order_number() ) . '" loading="lazy"><span>Pedido ' . esc_html( $o->get_order_number() ) . ' · ' . (int) $it->get_quantity() . ' unid.<br>' . esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'd/m/Y' ) : '' ) . '</span><a class="dcpc-an-b" href="' . esc_url( $url ) . '">Pedir de novo</a></div>';
			if ( count( $vis ) >= 8 ) {
				break 2;
			}
		}
	}
	if ( '' === $out ) {
		return '';
	}
	return '<style>.dcpc-an p{margin:0 0 10px;font-size:13px;color:#C9D4EA}.dcpc-an-l{display:flex;gap:10px;overflow-x:auto;padding-bottom:4px}.dcpc-an-i{flex:0 0 150px;background:rgba(255,255,255,.08);border-radius:10px;padding:8px;display:flex;flex-direction:column;gap:6px}.dcpc-an-i img{width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px;background:#fff;display:block}.dcpc-an-i span{font-size:11.5px;color:#C9D4EA;line-height:1.35}.dcpc-an .dcpc-an-b{display:block;text-align:center;background:#F5B400;color:#0B2A5B!important;font-weight:800;font-size:13px;border-radius:8px;padding:8px;text-decoration:none}</style>'
		. '<div class="dcmpa-sec dcpc-an" data-k="anteriores"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>' . (int) $n . '</i>Meus pedidos anteriores<b class="seta">&#9662;</b></button><div class="dcmpa-sb"><p>Quer repetir? Clique em "Pedir de novo" e o produto vai para o carrinho com a mesma arte.</p><div class="dcpc-an-l">' . $out . '</div></div></div>';
}

/* Mouse pad: "Meus pedidos anteriores" entra como passo 5 do painel (antes do botao Pedir). */
add_action(
	'woocommerce_before_add_to_cart_form',
	function () {
		if ( ! function_exists( 'dcmpa_ativo' ) || ! dcmpa_ativo() || ! defined( 'DCMPA_PID' ) ) {
			return;
		}
		$b = dcpc_artes_anteriores( DCMPA_PID, 5 );
		if ( ! $b ) {
			return;
		}
		echo '<template id="dcpc-an-mp">' . $b . '</template>'; // phpcs:ignore
		echo '<script>(function(){var t=document.getElementById("dcpc-an-mp"),ok=document.getElementById("dcmpa-done"),R=document.getElementById("dcmpa");if(!t||!ok||!R){return;}var f=t.content.cloneNode(true);var st=f.querySelector("style");if(st){document.head.appendChild(st);}var sec=f.querySelector(".dcmpa-sec");ok.parentNode.insertBefore(sec,ok);sec.querySelector(".dcmpa-sh").addEventListener("click",function(){var ab=!sec.classList.contains("on");[].forEach.call(R.querySelectorAll(".dcmpa-sec"),function(x){x.classList.remove("on");x.querySelector(".dcmpa-sh").setAttribute("aria-expanded","false");});if(ab){sec.classList.add("on");this.setAttribute("aria-expanded","true");}});})();</script>';
	},
	5
);

/* Clique em "Pedir de novo": confere que o pedido e do cliente, poe no carrinho com a mesma arte e abre o carrinho. */
add_action(
	'wp_loaded',
	function () {
		if ( empty( $_GET['dcpc_de_novo'] ) ) { // phpcs:ignore
			return;
		}
		$iid = absint( $_GET['dcpc_de_novo'] ); // phpcs:ignore
		if ( ! is_user_logged_in() || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'dcpc_de_novo_' . $iid ) || ! function_exists( 'wc_get_order_id_by_order_item_id' ) ) { // phpcs:ignore
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		$oid = (int) wc_get_order_id_by_order_item_id( $iid );
		$o   = $oid ? wc_get_order( $oid ) : null;
		$it  = $o ? $o->get_item( $iid ) : null;
		$x   = $it ? dcpc_dados_item( $it ) : null;
		if ( ! $o || ! $it || ! $x || (int) $o->get_customer_id() !== get_current_user_id() ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		if ( null === WC()->cart ) {
			wc_load_cart();
		}
		WC()->cart->add_to_cart( (int) $it->get_product_id(), max( 1, (int) $it->get_quantity() ), 0, array(), $x );
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	},
	30
);

/* Checkout ("Seu pedido"): o snippet do checkout rapido poe a foto do produto; nos itens com arte (Criador e mouse pad) troca pela previa. */
add_filter(
	'woocommerce_cart_item_name',
	function ( $name, $it, $key = '' ) {
		if ( false === strpos( (string) $name, 'dc-cr-item' ) ) {
			return $name;
		}
		$pv = 0;
		if ( ! empty( $it['dcvx']['previa'] ) ) {
			$pv = (int) $it['dcvx']['previa'];
		} elseif ( ! empty( $it['dcmpa']['previa'] ) ) {
			$pv = (int) $it['dcmpa']['previa'];
		}
		if ( ! $pv || ! wp_attachment_is_image( $pv ) ) {
			return $name;
		}
		$img = wp_get_attachment_image( $pv, array( 112, 112 ) );
		return $img ? preg_replace( '/<img\b[^>]*>/i', $img, (string) $name, 1 ) : $name;
	},
	120,
	3
);

/* Carrinho e checkout: a miniatura do item do Criador e a previa da arte (igual ao mouse pad). */
add_filter(
	'woocommerce_cart_item_thumbnail',
	function ( $thumb, $it ) {
		if ( ! empty( $it['dcvx']['previa'] ) && wp_attachment_is_image( (int) $it['dcvx']['previa'] ) ) {
			return wp_get_attachment_image( (int) $it['dcvx']['previa'], 'woocommerce_thumbnail' );
		}
		return $thumb;
	},
	99,
	2
);

/* Carrinho: mostra a arte e a previa do item do Criador, igual ao mouse pad. */
add_filter(
	'woocommerce_get_item_data',
	function ( $d, $it ) {
		if ( empty( $it['dcvx'] ) || ! is_array( $it['dcvx'] ) ) {
			return $d;
		}
		$nm = array( 'caneca' => 'da caneca', 'caneca2' => 'da caneca', 'pasta' => 'da pasta', 'bolsa' => 'da bolsa', 'mochila' => 'da mochila', 'camiseta' => 'da frente' );
		$k  = isset( $it['dcvx']['prod'] ) ? (string) $it['dcvx']['prod'] : 'caneca';
		$a  = ! empty( $it['dcvx']['arte'] ) ? wp_get_attachment_url( (int) $it['dcvx']['arte'] ) : '';
		$p  = ! empty( $it['dcvx']['previa'] ) ? wp_get_attachment_url( (int) $it['dcvx']['previa'] ) : '';
		if ( $a ) {
			$d[] = array( 'key' => 'Arte ' . ( isset( $nm[ $k ] ) ? $nm[ $k ] : '' ), 'display' => '<a href="' . esc_url( $a ) . '" target="_blank" rel="noopener"><b>ver arte</b></a>' );
		}
		if ( $p ) {
			$d[] = array( 'key' => 'Prévia', 'display' => '<a href="' . esc_url( $p ) . '" target="_blank" rel="noopener"><b>ver prévia</b></a>' );
		}
		if ( ! empty( $it['dcvx']['tam'] ) ) {
			$d[] = array( 'key' => 'Tamanhos', 'display' => esc_html( (string) $it['dcvx']['tam'] ) );
		}
		if ( ! empty( $it['dcvx']['cor'] ) ) {
			$d[] = array( 'key' => 'Cor da camiseta', 'display' => esc_html( (string) $it['dcvx']['cor'] ) );
		}
		if ( ! empty( $it['dcvx']['arte2'] ) && wp_get_attachment_url( (int) $it['dcvx']['arte2'] ) ) {
			$d[] = array( 'key' => 'Arte das costas', 'display' => '<a href="' . esc_url( wp_get_attachment_url( (int) $it['dcvx']['arte2'] ) ) . '" target="_blank" rel="noopener"><b>ver arte</b></a>' );
		}
		return $d;
	},
	10,
	2
);

/* Dados do pedido de um produto do Criador pela acao dcpc_pedir (hoje: mochila saco). */
function dcpc_pedir_dados( $sku ) {
	$pid = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $sku ) : 0;
	$pr  = $pid ? wc_get_product( $pid ) : null;
	if ( ! $pr || ! $pr->is_purchasable() || ! is_user_logged_in() ) {
		return array( 'ok' => false );
	}
	return array(
		'ok'     => true,
		'url'    => admin_url( 'admin-ajax.php' ),
		'action' => 'dcpc_pedir',
		'nonce'  => wp_create_nonce( 'dcpc_pedir' ),
		'preco'  => (float) $pr->get_price(),
		'min'    => max( 1, (int) $pr->get_meta( '_dcvx_min_qty' ) ),
		'faixas' => function_exists( 'dcvx_faixas' ) ? dcvx_faixas( $pid ) : array(),
	);
}

/* Pedido dos produtos novos do Criador (mochila saco): guarda a arte e a previa e coloca no carrinho, igual ao dcvx_pedir. */
add_action(
	'wp_ajax_dcpc_pedir',
	function () {
		if ( ! isset( $_POST['n'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['n'] ) ), 'dcpc_pedir' ) ) { // phpcs:ignore
			wp_send_json_error( array( 'msg' => 'Sessão expirada. Recarregue a página e tente de novo.' ), 403 );
		}
		if ( ! function_exists( 'dcvx_png_salvar' ) ) {
			wp_send_json_error( array( 'msg' => 'O pedido está em manutenção. Tente de novo em instantes.' ), 400 );
		}
		$uid = get_current_user_id();
		if ( get_transient( 'dcvx_p_' . $uid ) ) {
			wp_send_json_error( array( 'msg' => 'Aguarde alguns segundos e tente de novo.' ), 429 );
		}
		set_transient( 'dcvx_p_' . $uid, 1, 5 );
		$mapa = array( 'mochila' => 'ARTE-MOCHILA', 'camiseta' => 'ARTE-CAMISETA' );
		$prod = isset( $_POST['prod'] ) ? sanitize_key( wp_unslash( $_POST['prod'] ) ) : ''; // phpcs:ignore
		if ( ! isset( $mapa[ $prod ] ) ) {
			wp_send_json_error( array( 'msg' => 'Produto inválido.' ), 400 );
		}
		$pid = (int) wc_get_product_id_by_sku( $mapa[ $prod ] );
		$pr  = $pid ? wc_get_product( $pid ) : null;
		if ( ! $pr || ! $pr->is_purchasable() ) {
			wp_send_json_error( array( 'msg' => 'Este produto ainda não está disponível para pedido.' ), 400 );
		}
		$qtd = isset( $_POST['qtd'] ) ? max( 1, min( 5000, absint( $_POST['qtd'] ) ) ) : 1; // phpcs:ignore
		$min = max( 1, (int) get_post_meta( $pid, '_dcvx_min_qty', true ) );
		if ( $qtd < $min ) {
			wp_send_json_error( array( 'msg' => 'A quantidade mínima deste produto é de ' . $min . ' unidades.' ), 400 );
		}
		$curso = isset( $_POST['curso'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['curso'] ) ), 0, 120 ) : ''; // phpcs:ignore
		// Camiseta: quantas de cada tamanho (a soma tem que bater com a quantidade do pedido).
		$grade = '';
		if ( 'camiseta' === $prod ) {
			$g  = isset( $_POST['tamanhos'] ) ? json_decode( wp_unslash( $_POST['tamanhos'] ), true ) : null; // phpcs:ignore
			$pt = array();
			$sm = 0;
			foreach ( array( 'P', 'M', 'G', 'GG', 'XGG', 'XL1', 'XL2', 'XL3', 'XL4' ) as $t ) {
				$n = is_array( $g ) && isset( $g[ $t ] ) ? absint( $g[ $t ] ) : 0;
				if ( $n > 0 ) {
					$pt[] = $t . ': ' . $n;
					$sm  += $n;
				}
			}
			if ( $sm !== $qtd ) {
				wp_send_json_error( array( 'msg' => 'Confira os tamanhos: a soma deles tem que dar ' . $qtd . ' camisetas.' ), 400 );
			}
			$grade = implode( ' · ', $pt );
		}
		$arte  = dcvx_png_salvar( 'arte', 'arte-impressao' );
		if ( is_wp_error( $arte ) ) {
			wp_send_json_error( array( 'msg' => $arte->get_error_message() ), 400 );
		}
		// Camiseta: a arte das costas vem em outro arquivo, e a cor da malha junto.
		$arte2 = 0;
		$corc  = '';
		if ( 'camiseta' === $prod ) {
			$corc = isset( $_POST['cor_camiseta'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['cor_camiseta'] ) ), 0, 60 ) : ''; // phpcs:ignore
			if ( ! empty( $_FILES['arte_costas']['tmp_name'] ) ) { // phpcs:ignore
				$a2 = dcvx_png_salvar( 'arte_costas', 'arte-costas' );
				if ( ! is_wp_error( $a2 ) ) {
					$arte2 = (int) $a2;
				}
			}
		}
		$previa = dcvx_png_salvar( 'previa', 'previa-' . $prod );
		if ( is_wp_error( $previa ) ) {
			wp_delete_attachment( $arte, true );
			wp_send_json_error( array( 'msg' => $previa->get_error_message() ), 400 );
		}
		if ( null === WC()->cart ) {
			wc_load_cart();
		}
		$key = WC()->cart->add_to_cart( $pid, $qtd, 0, array(), array( 'dcvx' => array( 'arte' => $arte, 'previa' => $previa, 'curso' => $curso, 'prod' => $prod, 'tam' => $grade, 'arte2' => $arte2, 'cor' => $corc ) ) );
		if ( ! $key ) {
			wp_delete_attachment( $arte, true );
			wp_delete_attachment( $previa, true );
			wp_send_json_error( array( 'msg' => 'Não foi possível colocar o produto no carrinho.' ), 400 );
		}
		wp_send_json_success( array( 'url' => wc_get_cart_url() ) );
	}
);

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
		'ARTE-MOCHILA' => 'mochila',
		'ARTE-CAMISETA' => 'camiseta',
		'ARTE-CANECA' => 'caneca',
	);
	$base = isset( $mapa[ $p->get_sku() ] ) ? $mapa[ $p->get_sku() ] : '';
	if ( ! $base ) {
		return '';
	}
	$q = isset( $_GET['prod'] ) ? sanitize_key( wp_unslash( $_GET['prod'] ) ) : ''; // phpcs:ignore
	// A caneca 2 saiu do site (?prod=caneca2 abre a caneca); a bolsa, enquanto o produto dela nao esta publicado, na da pasta.
	if ( in_array( $q, dcpc_prods(), true ) && ( $q === $base || ( 'bolsa' === $q && 'pasta' === $base ) ) ) {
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
			// Kit escolar: etiqueta e características no topo do quadro (igual ao mouse pad).
			echo '<style>#dcv-kit .dcpc-kcar{list-style:none;margin:14px 0 4px;padding:0;display:grid;grid-template-columns:repeat(2,1fr);gap:8px}#dcv-kit .dcpc-kcar li{background:rgba(255,255,255,.1);border-radius:12px;padding:10px 12px;font-size:14px;color:#fff;margin:0}#dcv-kit .dcpc-kcar li:before{content:none!important}#dcv-kit .dcpc-kcar b{display:block;font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;color:#FFD98A;margin-bottom:2px}</style>'
				. '<script>(function(){function f(){var s=document.getElementById("dcv-kit");if(!s){return;}[].forEach.call(s.querySelectorAll("small,span,b,i,em,div"),function(e){if(e.children.length===0&&/^kit matr.{1,3}cula$/i.test(e.textContent.replace(/\\s+/g," ").trim())){e.textContent="Kit escolar";}});'
				. 'if(!document.getElementById("dcpc-kcar")){var u=document.createElement("ul");u.id="dcpc-kcar";u.className="dcpc-kcar";u.setAttribute("aria-label","Características do kit");u.innerHTML="<li><b>Pasta</b>Nylon, 45 x 30 cm</li><li><b>Squeeze</b>Plástico, 500 ml</li><li><b>Bloco</b>Anotações com post-it</li><li><b>Gravação</b>Pasta sublimada, colorida</li>";var ed=s.querySelector(".dckv-ed");if(!ed){return;}var pp=ed.querySelector(":scope>p");ed.insertBefore(u,pp?pp.nextSibling:ed.firstChild);}}'
				. 'f();setTimeout(f,800);setTimeout(f,2000);var ks=document.getElementById("dcv-kit");if(ks&&window.MutationObserver){new MutationObserver(function(){f();}).observe(ks,{childList:true,subtree:true});}})();</script>'; // phpcs:ignore
			// Pasta: as 10 artes do mouse pad no passo 1 (busca + miniaturas), como no mouse pad. A arte escolhida entra pelo campo de imagem do próprio montador.
			$kf = array();
			if ( function_exists( 'dcmpa_artes' ) ) {
				foreach ( dcmpa_artes() as $a ) {
					$u = wp_get_attachment_url( (int) $a[0] );
					$c = wp_get_attachment_image_url( (int) $a[0], 'medium' );
					if ( $u ) {
						$kf[] = array( 'n' => (string) $a[1], 'k' => (string) $a[2], 'c' => wp_make_link_relative( $c ? $c : $u ), 'u' => wp_make_link_relative( $u ) );
					}
				}
			}
			if ( function_exists( 'dckit_pid' ) ) {
				$an = dcpc_artes_anteriores( dckit_pid(), 5 );
				if ( $an ) {
					echo '<template id="dcpc-an-kit">' . $an . '</template>'; // phpcs:ignore
				}
			}
			echo '<style>#dcv-kit .dcpc-kh{cursor:pointer;background:rgba(255,255,255,.07);border-radius:14px;padding:12px 14px;margin:12px 0 0!important}#dcv-kit .dcpc-kh:after{content:"\\25B4";margin-left:auto;font-size:12px;color:#fff}#dcv-kit .dcpc-kh.fecha:after{content:"\\25BE"}#dcv-kit .dcpc-kb{padding:12px 2px 2px}#dcv-kit .dcpc-kh i,#dcv-kit .dcpc-an .dcmpa-sh i{background:#1E6FD9!important;color:#fff!important}#dcv-kit .dcpc-an{margin:12px 0 0}#dcv-kit .dcpc-an .dcmpa-sh{width:100%;display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.07)!important;border:0!important;border-radius:14px!important;color:#fff!important;font-weight:700;font-size:17px;padding:12px 14px!important;cursor:pointer;text-align:left;text-transform:none!important;letter-spacing:0!important}#dcv-kit .dcpc-an .dcmpa-sh i{border-radius:50%;width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:14px;flex:none}#dcv-kit .dcpc-an .seta{margin-left:auto;font-size:12px}#dcv-kit .dcpc-an .dcmpa-sb{display:none;padding:12px 2px 2px}#dcv-kit .dcpc-an.on .dcmpa-sb{display:block}#dcv-kit .dckv-fd b,#dcv-kit .dckv-fd .fdt{color:#fff!important}#dcv-kit .dckv-fd .fds{color:#C9D3E8!important}#dcv-kit .dckv-fd i.fdi:not([style*="url"]){font-size:0!important;background:rgba(255,255,255,.15) url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2726%27 height=%2726%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%23fff%27 stroke-width=%272%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27%3E%3Crect x=%273%27 y=%273%27 width=%2718%27 height=%2718%27 rx=%272%27/%3E%3Ccircle cx=%278.5%27 cy=%278.5%27 r=%271.5%27/%3E%3Cpath d=%27M21 15l-5-5L5 21%27/%3E%3C/svg%3E") center/26px no-repeat!important}#dcv-kit .dckv-ed p.sub{color:#C9D4EA!important}#dcpc-kbar{display:none;margin-top:10px}#dcpc-kbar.on{display:block}#dcpc-kbar .tr{height:10px;border-radius:99px;background:rgba(255,255,255,.15);overflow:hidden}#dcpc-kbar i{display:block;height:100%;width:0;background:#F5B400;border-radius:99px;transition:width .4s}#dcpc-kbar p{margin:6px 0 0;font-size:13px;color:#C9D4EA;text-align:center}#dcv-kit.dcpc-kpad{grid-template-columns:minmax(0,1.05fr) minmax(0,1fr)!important;align-items:start!important}#dcv-kit .dcpc-khd{grid-column:1/-1}#dcv-kit .dcpc-khd small{background:#1E6FD9!important;color:#fff!important}#dcv-kit .dcpc-khd #dcpc-kcar{grid-template-columns:repeat(4,1fr);margin:14px 0 0}#dcv-kit .dcpc-kpv{align-self:start}#dcv-kit .dcpc-kb .dckv-lv{margin:0 0 10px}#dcv-kit .dcpc-kb .dckv-lv>p{color:#C9D3E8!important}@media(max-width:860px){#dcv-kit.dcpc-kpad{grid-template-columns:1fr!important}#dcv-kit .dcpc-khd #dcpc-kcar{grid-template-columns:repeat(2,1fr)}}#dcpc-kf .dcpc-kq,#dcpc-kf .dcpc-kvz{display:none!important}#dcpc-kf .dcpc-kq{width:100%;border:0;border-radius:12px;padding:12px 14px;font-size:15px;margin:0 0 10px;background:#fff;color:#101828}#dcpc-kf .dcpc-kts{display:grid;grid-template-columns:repeat(6,1fr);gap:8px;margin:0 0 12px}@media(max-width:600px){#dcpc-kf .dcpc-kts{grid-template-columns:repeat(3,1fr)}}'
				. '#dcpc-kf .dcpc-kt{padding:0!important;border:2px solid transparent!important;border-radius:12px!important;overflow:hidden;background:rgba(255,255,255,.08)!important;display:flex;flex-direction:column;cursor:pointer;color:#fff!important;text-transform:none!important;letter-spacing:normal!important}'
				. '#dcpc-kf .dcpc-kt img{width:100%;aspect-ratio:1;object-fit:cover;display:block}#dcpc-kf .dcpc-kt span{font-size:11.5px;font-weight:700;padding:6px 4px;line-height:1.2;text-align:center;white-space:normal!important;overflow-wrap:anywhere}#dcpc-kf .dcpc-kt.on{border-color:#C9A24A!important}#dcpc-kf .dcpc-kt[disabled]{opacity:.6;cursor:wait}#dcpc-kf .dcpc-kvz{font-size:13px;color:#C9D3E8;margin:0 0 10px}</style>'
				. '<script>window.DCPC_FUNDOS_KIT=' . wp_json_encode( $kf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';(function(){function sa(t){return (t||"").toLowerCase().normalize("NFD").replace(/[\\u0300-\\u036f]/g,"");}'
				. 'function kf(){var s=document.getElementById("dcv-kit"),F=window.DCPC_FUNDOS_KIT||[];if(!s||!F.length||document.getElementById("dcpc-kf")){return;}var ed=s.querySelector(".dckv-ed"),lb=ed&&ed.querySelector(".dckv-fd"),inp=lb&&(lb.querySelector("input[type=file]")||(lb.htmlFor&&document.getElementById(lb.htmlFor))||ed.querySelector("input[type=file]"));if(!inp){return;}'
				. '[].forEach.call(lb.querySelectorAll("b,strong,span,div"),function(e){if(e.children.length===0&&/fundo da bolsa/i.test(e.textContent)){e.textContent="Ou envie a sua imagem";}});'
				. 'var bx=document.createElement("div");bx.id="dcpc-kf";bx.innerHTML="<input type=\\"search\\" class=\\"dcpc-kq\\" placeholder=\\"Buscar arte (ex.: tecnologia, roxo, abstrato)\\"><div class=\\"dcpc-kts\\"></div><p class=\\"dcpc-kvz\\" hidden>Nenhuma arte com essa palavra. Tente outra, ou envie a sua imagem.</p>";lb.parentNode.insertBefore(bx,lb);var ts=bx.querySelector(".dcpc-kts");'
				. 'F.forEach(function(f){var b=document.createElement("button");b.type="button";b.className="dcpc-kt";b.setAttribute("data-k",sa(f.n+" "+f.k));var im=document.createElement("img");im.src=f.c;im.alt="";im.loading="lazy";var sp=document.createElement("span");sp.textContent=f.n;b.appendChild(im);b.appendChild(sp);'
				. 'b.addEventListener("click",function(){if(!window.DataTransfer){return;}b.disabled=true;fetch(f.u,{credentials:"same-origin"}).then(function(r){return r.blob();}).then(function(bl){var d=new DataTransfer();d.items.add(new File([bl],"fundo.jpg",{type:bl.type||"image/jpeg"}));inp.files=d.files;inp.dispatchEvent(new Event("change",{bubbles:true}));[].forEach.call(ts.children,function(x){x.classList.toggle("on",x===b);});b.disabled=false;}).catch(function(){b.disabled=false;});});ts.appendChild(b);});'
				. 'var q=bx.querySelector(".dcpc-kq"),vz=bx.querySelector(".dcpc-kvz");q.addEventListener("input",function(){var p=sa(q.value).trim().split(/\\s+/).filter(Boolean),n=0;[].forEach.call(ts.children,function(b){var ok=p.every(function(w){return b.getAttribute("data-k").indexOf(w)>-1;});b.style.display=ok?"":"none";if(ok){n++;}});vz.hidden=n>0;});}'
				. 'function sf(){var s=document.getElementById("dcv-kit"),ed=s&&s.querySelector(".dckv-ed");if(!ed||ed.getAttribute("data-sf")){return;}var hs=[].slice.call(ed.querySelectorAll(":scope>h3"));var lv=s.querySelector(".dckv-lv");if(hs.length<4||!lv){return;}ed.setAttribute("data-sf","1");var go=ed.querySelector(".dckv-go"),K=[];'
				. 'hs.slice(0,4).forEach(function(h){var b=document.createElement("div");b.className="dcpc-kb";var x=h.nextSibling;while(x&&!(x.nodeType===1&&(x.tagName==="H3"||x===go))){var y=x.nextSibling;b.appendChild(x);x=y;}h.parentNode.insertBefore(b,h.nextSibling);h.classList.add("dcpc-kh");K.push([h,b]);});'
				/* padrao: 1 fundo, 2 logo (com o logo de cada peca e o enviar logo), 3 telefone e Instagram, 4 quantos kits; previa a esquerda e cabecalho em cima */
				. 'var lg=ed.querySelector(".dckv-lg");K[2][1].insertBefore(lv,K[2][1].firstChild);if(lg){K[2][1].appendChild(lg);}ed.insertBefore(K[2][0],K[1][0]);ed.insertBefore(K[2][1],K[1][0]);K=[K[0],K[2],K[1],K[3]];'
				. 'var fds=ed.querySelector(".dckv-fd .fds");if(fds){fds.textContent=fds.textContent.replace("45 x 25","45 x 30");}var T=["Escolha o fundo","Logo","Telefone e Instagram","Quantos kits?"];K.forEach(function(p,j){p[0].innerHTML="";var ii=document.createElement("i");ii.textContent=j+1;p[0].appendChild(ii);p[0].appendChild(document.createTextNode(T[j]));});'
				. 'var hd=document.createElement("div");hd.className="dcpc-khd";[":scope>small",":scope>h2",":scope>p","#dcpc-kcar"].forEach(function(q){var e=ed.querySelector(q);if(e){hd.appendChild(e);}});s.insertBefore(hd,s.firstChild);var bx=lv.closest?null:null;[].forEach.call(s.children,function(c){if(c!==ed&&c!==hd&&c.querySelector&&c.querySelector("canvas")){bx=c;}});if(bx){s.insertBefore(bx,ed);bx.classList.add("dcpc-kpv");}s.classList.add("dcpc-kpad");'
				. 'function abre(i){K.forEach(function(p,j){var on=(j===i);p[1].style.display=on?"":"none";p[0].classList.toggle("fecha",!on);});}var tp=document.getElementById("dcpc-an-kit"),s5=null;if(tp&&go){var fr=tp.content.cloneNode(true),st5=fr.querySelector("style");if(st5){document.head.appendChild(st5);}s5=fr.querySelector(".dcmpa-sec");go.parentNode.insertBefore(s5,go);s5.querySelector(".dcmpa-sh").addEventListener("click",function(){var ab=!s5.classList.contains("on");abre(-1);s5.classList.toggle("on",ab);});}'
				. 'K.forEach(function(p,j){p[0].addEventListener("click",function(){if(s5){s5.classList.remove("on");}abre(p[1].style.display==="none"?j:-1);});});abre(0);'
				/* barra de carregamento enquanto o pedido do kit sobe (igual a da bolsa) */
				. 'if(go){var br=document.createElement("div");br.id="dcpc-kbar";br.innerHTML="<div class=\\"tr\\"><i></i></div><p></p>";go.parentNode.insertBefore(br,go.nextSibling);var vt=document.createElement("div");vt.className="dcpc-vt";vt.style.cssText="margin-top:10px;text-align:center;color:#fff;font-size:15px";br.parentNode.insertBefore(vt,br.nextSibling);var kt=document.querySelector("#dcv-kit .dckv-tot");function vtc(){var h2=kt?kt.innerHTML:"";if(vt.innerHTML!==h2){vt.innerHTML=h2;}}vtc();if(kt){new MutationObserver(vtc).observe(kt,{childList:true,characterData:true,subtree:true});}var t0=0,tm=null;function bar(on){var i=br.querySelector("i"),t=br.querySelector("p");if(on&&!tm){t0=Date.now();br.classList.add("on");tm=setInterval(function(){var sg=(Date.now()-t0)/1000,pc=Math.min(95,100*(1-Math.exp(-sg/8)));i.style.width=pc.toFixed(0)+"%";t.textContent=(sg<3?"Preparando a arte…":(sg<12?"Enviando a arte e a prévia…":"Colocando no carrinho…"))+" "+pc.toFixed(0)+"%";},300);}else if(!on&&tm){clearInterval(tm);tm=null;i.style.width="100%";setTimeout(function(){br.classList.remove("on");i.style.width="0";},600);}}function ve(){bar(go.disabled||/Enviando|Colocando/i.test(go.textContent));}new MutationObserver(ve).observe(go,{attributes:true,childList:true,characterData:true,subtree:true});}}'
				. 'kf();sf();var kn=0,ki=setInterval(function(){kf();sf();if((document.getElementById("dcpc-kf")&&document.querySelector(".dckv-ed[data-sf]"))||++kn>40){clearInterval(ki);}},500);})();</script>'; // phpcs:ignore
			unset( $GLOBALS['dcpc_sem_extra'] );
			return;
		}
		echo dcpc_render( $prod ); // phpcs:ignore
	},
	5
);
