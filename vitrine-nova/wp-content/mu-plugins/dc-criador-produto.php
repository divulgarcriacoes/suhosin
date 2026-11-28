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
		if ( in_array( $prod, array( 'caneca', 'caneca2', 'bolsa' ), true ) && function_exists( 'dcmpa_artes' ) ) {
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
		$js[] = 'window.DCPC_ESC=' . wp_json_encode( array( 'tel' => isset( $esc['tel'] ) ? $esc['tel'] : '', 'ig' => isset( $esc['ig'] ) ? $esc['ig'] : '' ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		$js[] = 'window.DCPC_FUNDOS=' . wp_json_encode( $fundos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		// A caneca 2 pede pelo mesmo produto da caneca (a ação do pedido troca caneca2 por caneca).
		$js[] = 'window.DCVX_PEDIR_CANECA2=(window.D&&window.D.pedir)||{};';
		$js[] = 'window.DCVX_PROD=' . wp_json_encode( $prod ) . ';';
	// Diagnóstico temporário: a página manda ao servidor as medidas da arte desenhada (lidas em wp_options dcpc_dbg).
	$js[] = 'window.__dcpcDbg=(function(){var t=0;return function(AD,I){var now=Date.now();if(now-t<2500){return;}t=now;var N=I.N,c=[],x=440,y;for(y=380;y<=810;y+=15){var q=(y*N+x)*4;c.push(y+":"+AD[q]+","+AD[q+1]+","+AD[q+2]);}I.col=c.join(" ");I.ua=navigator.userAgent.slice(0,80);I.w=window.innerWidth;var f=new FormData();f.append("action","dcpc_dbg");f.append("i",JSON.stringify(I).slice(0,3000));if(navigator.sendBeacon){navigator.sendBeacon(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',f);}};})();';
		$o    = dcvx_css()
			. '<style id="dcpc-css">.dcvx-pagina .dcvx-pr{display:none!important}.dcvx-pagina .dcvx-w{max-width:none}</style>'
			. '<div class="dcvx">' . dcpc_cabecalho( $prod );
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
		. dcpc_layout_produto();
		return $o;
}

/* Cabeçalho igual ao do mouse pad: etiqueta, título, frase e as características do produto. */
function dcpc_cabecalho( $prod ) {
	if ( ! dcpc_prod_da_pagina() ) {
		return '';
	}
	$d = array(
		'caneca'  => array( 'Caneca personalizada', 'Monte a arte da sua caneca', array( 'Tamanho' => '325 ml', 'Material' => 'Cerâmica branca AAA', 'Gravação' => 'Sublimação, colorido', 'Arte' => '21 x 9,5 cm (300 dpi)' ) ),
		'caneca2' => array( 'Caneca personalizada', 'Monte a arte da sua caneca', array( 'Modelo' => 'Caneca empilhável', 'Material' => 'Cerâmica', 'Gravação' => 'Sublimação, colorido', 'Arte' => '19,8 x 12,9 cm (300 dpi)' ) ),
		'bolsa'   => array( 'Bolsa personalizada', 'Monte a arte da sua bolsa', array( 'Tamanho' => '40 x 33 cm', 'Material' => 'Nylon', 'Gravação' => 'Sublimação, colorido', 'Arte' => '40 x 33 cm (120 dpi)' ) ),
	);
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
		. 'body.dcvx-produto .dcvx .dcpc-ts{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}@media(max-width:600px){body.dcvx-produto .dcvx .dcpc-ts{grid-template-columns:repeat(3,1fr)}}'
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
			echo '<style>#dcv-kit .dcpc-kh{cursor:pointer;background:rgba(255,255,255,.07);border-radius:14px;padding:12px 14px;margin:12px 0 0!important}#dcv-kit .dcpc-kh:after{content:"\\25B4";margin-left:auto;font-size:12px;color:#fff}#dcv-kit .dcpc-kh.fecha:after{content:"\\25BE"}#dcv-kit .dcpc-kb{padding:12px 2px 2px}#dcpc-kf .dcpc-kq,#dcpc-kf .dcpc-kvz{display:none!important}#dcpc-kf .dcpc-kq{width:100%;border:0;border-radius:12px;padding:12px 14px;font-size:15px;margin:0 0 10px;background:#fff;color:#101828}#dcpc-kf .dcpc-kts{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin:0 0 12px}@media(max-width:600px){#dcpc-kf .dcpc-kts{grid-template-columns:repeat(3,1fr)}}'
				. '#dcpc-kf .dcpc-kt{padding:0!important;border:2px solid transparent!important;border-radius:12px!important;overflow:hidden;background:rgba(255,255,255,.08)!important;display:flex;flex-direction:column;cursor:pointer;color:#fff!important;text-transform:none!important;letter-spacing:normal!important}'
				. '#dcpc-kf .dcpc-kt img{width:100%;aspect-ratio:1;object-fit:cover;display:block}#dcpc-kf .dcpc-kt span{font-size:11.5px;font-weight:700;padding:6px 4px;line-height:1.2;text-align:center;white-space:normal!important;overflow-wrap:anywhere}#dcpc-kf .dcpc-kt.on{border-color:#C9A24A!important}#dcpc-kf .dcpc-kt[disabled]{opacity:.6;cursor:wait}#dcpc-kf .dcpc-kvz{font-size:13px;color:#C9D3E8;margin:0 0 10px}</style>'
				. '<script>window.DCPC_FUNDOS_KIT=' . wp_json_encode( $kf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';(function(){function sa(t){return (t||"").toLowerCase().normalize("NFD").replace(/[\\u0300-\\u036f]/g,"");}'
				. 'function kf(){var s=document.getElementById("dcv-kit"),F=window.DCPC_FUNDOS_KIT||[];if(!s||!F.length||document.getElementById("dcpc-kf")){return;}var ed=s.querySelector(".dckv-ed"),lb=ed&&ed.querySelector(".dckv-fd"),inp=lb&&(lb.querySelector("input[type=file]")||(lb.htmlFor&&document.getElementById(lb.htmlFor))||ed.querySelector("input[type=file]"));if(!inp){return;}'
				. '[].forEach.call(lb.querySelectorAll("b,strong,span,div"),function(e){if(e.children.length===0&&/fundo da bolsa/i.test(e.textContent)){e.textContent="Ou envie a sua imagem";}});'
				. 'var bx=document.createElement("div");bx.id="dcpc-kf";bx.innerHTML="<input type=\\"search\\" class=\\"dcpc-kq\\" placeholder=\\"Buscar arte (ex.: tecnologia, roxo, abstrato)\\"><div class=\\"dcpc-kts\\"></div><p class=\\"dcpc-kvz\\" hidden>Nenhuma arte com essa palavra. Tente outra, ou envie a sua imagem.</p>";lb.parentNode.insertBefore(bx,lb);var ts=bx.querySelector(".dcpc-kts");'
				. 'F.forEach(function(f){var b=document.createElement("button");b.type="button";b.className="dcpc-kt";b.setAttribute("data-k",sa(f.n+" "+f.k));var im=document.createElement("img");im.src=f.c;im.alt="";im.loading="lazy";var sp=document.createElement("span");sp.textContent=f.n;b.appendChild(im);b.appendChild(sp);'
				. 'b.addEventListener("click",function(){if(!window.DataTransfer){return;}b.disabled=true;fetch(f.u,{credentials:"same-origin"}).then(function(r){return r.blob();}).then(function(bl){var d=new DataTransfer();d.items.add(new File([bl],"fundo.jpg",{type:bl.type||"image/jpeg"}));inp.files=d.files;inp.dispatchEvent(new Event("change",{bubbles:true}));[].forEach.call(ts.children,function(x){x.classList.toggle("on",x===b);});b.disabled=false;}).catch(function(){b.disabled=false;});});ts.appendChild(b);});'
				. 'var q=bx.querySelector(".dcpc-kq"),vz=bx.querySelector(".dcpc-kvz");q.addEventListener("input",function(){var p=sa(q.value).trim().split(/\\s+/).filter(Boolean),n=0;[].forEach.call(ts.children,function(b){var ok=p.every(function(w){return b.getAttribute("data-k").indexOf(w)>-1;});b.style.display=ok?"":"none";if(ok){n++;}});vz.hidden=n>0;});}'
				. 'function sf(){var s=document.getElementById("dcv-kit"),ed=s&&s.querySelector(".dckv-ed");if(!ed||ed.getAttribute("data-sf")){return;}var hs=[].slice.call(ed.querySelectorAll(":scope>h3"));if(hs.length<4){return;}ed.setAttribute("data-sf","1");var K=[];'
				. 'hs.slice(0,3).forEach(function(h){var b=document.createElement("div");b.className="dcpc-kb";var x=h.nextSibling;while(x&&!(x.nodeType===1&&x.tagName==="H3")){var y=x.nextSibling;b.appendChild(x);x=y;}h.parentNode.insertBefore(b,h.nextSibling);h.classList.add("dcpc-kh");K.push([h,b]);});'
				. 'function abre(i){K.forEach(function(p,j){var on=(j===i);p[1].style.display=on?"":"none";p[0].classList.toggle("fecha",!on);});}K.forEach(function(p,j){p[0].addEventListener("click",function(){abre(p[1].style.display==="none"?j:-1);});});abre(0);}'
				. 'kf();sf();var kn=0,ki=setInterval(function(){kf();sf();if((document.getElementById("dcpc-kf")&&document.querySelector(".dckv-ed[data-sf]"))||++kn>40){clearInterval(ki);}},500);})();</script>'; // phpcs:ignore
			unset( $GLOBALS['dcpc_sem_extra'] );
			return;
		}
		echo dcpc_render( $prod ); // phpcs:ignore
	},
	5
);

/* Diagnóstico temporário da caneca: guarda as 5 últimas medidas enviadas pela página (só usuário logado). */
add_action(
	'wp_ajax_dcpc_dbg',
	function () {
		$i = isset( $_POST['i'] ) ? substr( sanitize_textarea_field( wp_unslash( $_POST['i'] ) ), 0, 3000 ) : ''; // phpcs:ignore
		$l = (array) get_option( 'dcpc_dbg', array() );
		array_unshift( $l, gmdate( 'H:i:s' ) . ' ' . $i );
		update_option( 'dcpc_dbg', array_slice( $l, 0, 5 ), false );
		wp_die( '1' );
	}
);
