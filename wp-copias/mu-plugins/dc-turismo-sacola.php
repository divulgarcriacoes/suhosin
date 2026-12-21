<?php
/**
 * Página própria "Personalize sua sacola" (Turismo) em /personalize-sacola/ (2026-12-13).
 * Página limpa, fora do painel do franqueado. Montador em canvas 1000x1000: tecido (Oxford fosco / Nylon 300 brilho),
 * cor do corpo, fundo, imagem, logo, selo, cor da alça, valor e quantidade.
 * Arquivos (Mídia): foto 123677, máscara do corpo 123675 (canto 215,399), máscara da alça 123676 (canto 349,55),
 * selos 123678 (n) e 123679 (a), fundos 123683, 123680, 123681, 123682.
 * Valores por faixa de quantidade: preencher $precos em dcts_config() (vazio = "sob consulta").
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcts_url( $id, $size = 'full' ) {
	$u = function_exists( 'wp_get_attachment_image_url' ) ? wp_get_attachment_image_url( (int) $id, $size ) : '';
	if ( ! $u ) {
		$u = wp_get_attachment_url( (int) $id );
	}
	return $u ? wp_make_link_relative( (string) $u ) : '';
}

/* Logos da conta (os mesmos do painel): cor, branco, colorido p/ escuro e verticais. Vazio se não houver conta/logo. */
function dcts_logos() {
	$fr = is_user_logged_in() ? get_current_user_id() : ( isset( $_COOKIE['dcom_fr'] ) ? absint( $_COOKIE['dcom_fr'] ) : 0 ); // phpcs:ignore
	$out = array();
	if ( $fr > 0 && function_exists( 'dcmk_logos' ) ) {
		$L = dcmk_logos( $fr );
		$n = array( 'cor' => 'Colorido', 'branco' => 'Branco', 'ce' => 'Colorido para fundo escuro', 'v' => 'Vertical', 'vb' => 'Vertical branco', 've' => 'Vertical para fundo escuro' );
		foreach ( $n as $k => $rot ) {
			if ( ! empty( $L[ $k ] ) ) {
				$u     = function_exists( 'dcmpa_proxy' ) ? dcmpa_proxy( $L[ $k ] ) : $L[ $k ];
				$out[] = array( 'k' => $k, 'n' => $rot, 'u' => $u );
			}
		}
	}
	return $out;
}

function dcts_config() {
	$e  = ! empty( $GLOBALS['dcts_prod'] ) && 'estojo' === $GLOBALS['dcts_prod'];
	$en = $e && ! empty( $GLOBALS['dcts_layout'] ) && 'novo' === $GLOBALS['dcts_layout']; // estojo com a foto clean nova (layout novo de teste)
	$nc = ! empty( $GLOBALS['dcts_prod'] ) && 'necessaire' === $GLOBALS['dcts_prod']; // nécessaire (só no layout novo)
	$bs = ! empty( $GLOBALS['dcts_prod'] ) && 'bolsinha' === $GLOBALS['dcts_prod']; // porta-moedas (só no layout novo)
	$sn = ! $e && ! $nc && ! $bs && ! empty( $GLOBALS['dcts_layout'] ) && 'novo' === $GLOBALS['dcts_layout']; // sacola com a foto clean nova (layout novo de teste)
	$c  = array(
		'tit'     => $e ? 'Personalize seu estojo' : 'Personalize sua sacola',
		'rotAlca' => $e ? 'Cor do zíper' : 'Cor da alça',
		'rot'     => ( $e && ! $en ) ? -3.3 : 0,
		'viva'    => $en ? 0.8 : ( $sn ? 0.45 : 0 ),
		'brilho'  => ( $en || $sn ) ? 0.25 : 0.55,
		'lx'      => $sn ? 516 : ( $e ? 535 : 482 ),
		'ly'      => $en ? 610 : ( $e ? 560 : ( $sn ? 660 : 650 ) ),
		'sx'      => $e ? 720 : 660,
		'sy'      => $en ? 500 : ( $e ? 420 : 520 ),
		'foto'    => $en ? dcts_url( 123691 ) : ( $e ? dcts_url( 123688 ) : ( $sn ? dcts_url( 123694 ) : dcts_url( 123677 ) ) ),
		'corpo'   => $en ? array( 'm' => dcts_url( 123690 ), 'x' => 155, 'y' => 372 ) : ( $e ? array( 'm' => dcts_url( 123687 ), 'x' => 140, 'y' => 203 ) : ( $sn ? array( 'm' => dcts_url( 123692 ), 'x' => 222, 'y' => 388 ) : array( 'm' => dcts_url( 123685 ), 'x' => 218, 'y' => 398 ) ) ),
		'alca'    => $en ? array( 'm' => dcts_url( 123689 ), 'x' => 184, 'y' => 373 ) : ( $e ? array( 'm' => dcts_url( 123686 ), 'x' => 165, 'y' => 204 ) : ( $sn ? array( 'm' => dcts_url( 123693 ), 'x' => 366, 'y' => 36 ) : array( 'm' => dcts_url( 123676 ), 'x' => 349, 'y' => 55 ) ) ),
		'selos'   => array(
			array( 'n' => 'Selo colorido', 'u' => dcts_url( 123679, 'large' ) ),
			array( 'n' => 'Selo branco', 'u' => dcts_url( 123678, 'large' ) ),
		),
		'fundos'  => array(
			array( 'n' => 'Mapa', 'u' => dcts_url( 123683, 'large' ), 't' => dcts_url( 123683, 'thumbnail' ) ),
			array( 'n' => 'Aquarela rosa', 'u' => dcts_url( 123680, 'large' ), 't' => dcts_url( 123680, 'thumbnail' ) ),
			array( 'n' => 'França', 'u' => dcts_url( 123681, 'large' ), 't' => dcts_url( 123681, 'thumbnail' ) ),
			array( 'n' => 'Torre Eiffel', 'u' => dcts_url( 123682, 'large' ), 't' => dcts_url( 123682, 'thumbnail' ) ),
		),
		// Valor por unidade por faixa de quantidade: array( quantidade_minima => valor ). Vazio = sob consulta.
		'precos'  => array(
			'oxford' => array(),
			'nylon'  => array(),
		),
		'pedir'   => '/meu-orcamento/',
		'logos'   => dcts_logos(),
		'unidades' => function_exists( 'dctd_unidades' ) ? dctd_unidades() : array(),
		'layout'  => ! empty( $GLOBALS['dcts_layout'] ) ? $GLOBALS['dcts_layout'] : 'classico',
		'prod'    => $e ? 'estojo' : ( $nc ? 'necessaire' : ( $bs ? 'bolsinha' : 'sacola' ) ),
	);
	if ( $bs ) {
		// Porta-moedas: foto 123709 (1254 px, desenhada em 1000) e máscaras em coordenadas do quadro de 1000 (Corel: corpo X 507,79 Y 415,45; cordão X 238,39 Y 674,82).
		$c['tit']     = 'Personalize seu porta-moedas';
		$c['rotAlca'] = 'Cor do cordão';
		$c['rot']     = -27; // horizontais da face (bordas de baixo -27°, de cima -19°)
		$c['sk']      = 0.19; // perspectiva: o eixo vertical da face inclina ~38° (bordas laterais), 11° além da rotação
		$c['viva']    = 0.45;
		$c['brilho']  = 0.25;
		$c['ls']      = 260;
		$c['lx']      = 510;
		$c['ly']      = 600;
		$c['sx']      = 400;
		$c['sy']      = 480;
		$c['urot']    = -27;
		$c['uw']      = 270;
		$c['ux']      = 600;
		$c['uy']      = 755;
		$c['foto']    = dcts_url( 123709 );
		$c['corpo']   = array( 'm' => dcts_url( 123708 ), 'x' => 101, 'y' => 224 );
		$c['alca']    = array( 'm' => dcts_url( 123707 ), 'x' => 23, 'y' => 160 );
	}
	if ( $en ) {
		$c['urot'] = -1.3; // a base do estojo novo sobe 1,3° para a direita
	}
	if ( $nc ) {
		// Nécessaire: posições do Corel (corpo = frente e tampa; detalhe = vivo, zíper, alça e lateral).
		$c['tit']     = 'Personalize sua nécessaire';
		$c['rotAlca'] = 'Cor do zíper';
		$c['rot']     = -5; // inclinação da frente na foto (topo -3°, base -7°)
		$c['viva']    = 0.8;
		$c['brilho']  = 0.25;
		$c['lx']      = 687;
		$c['ly']      = 570;
		$c['urot']    = -7; // o bloco da unidade fica junto da base da frente, que inclina mais que o topo
		$c['uw']      = 430;
		$c['ux']      = 675;
		$c['uy']      = 740; // largura máxima do bloco da unidade (face da frente)
		$c['sx']      = 687;
		$c['sy']      = 735;
		// Foto final sem vivo (123703). Corpo = máscara total (123702); detalhes = alça (123701) + cursor/zíper (123700); sombras extras por peça: corpo 1 (123704), superior zíper (123706), lateral m (123705).
		$c['foto']    = dcts_url( 123703 );
		$c['corpo']   = array( 'm' => dcts_url( 123702 ), 'x' => 214, 'y' => 348 );
		$c['alca']    = array( 'm' => dcts_url( 123700 ), 'x' => 258, 'y' => 355 ); // cursor/zíper (6 cores)
		$c['alca2']   = array( 'm' => dcts_url( 123701 ), 'x' => 21, 'y' => 547 ); // alça (cor livre)
		$c['sombras'] = array(
			array( 'm' => dcts_url( 123705 ), 'x' => 214, 'y' => 541, 'a' => 0.25, 'g' => array( 0.25, 1 ), 'ft' => 90 ), // 25%, em degradê: mais escura junto à frente
			array( 'm' => dcts_url( 123706 ), 'x' => 217, 'y' => 348, 'a' => 0.10 ),
		);
		// Lateral com a mesma cor do corpo: puxa a cor para tirar o tom escuro nativo da foto (a sombra vem das máscaras acima).
		$c['mix'] = array( array( 'm' => dcts_url( 123705 ), 'x' => 214, 'y' => 541, 'a' => 0.5 ) );
		// Linhas de divisão entre as peças (tampa, frente e lateral): faixa escura na borda da peça que fica por cima.
		$c['bordas'] = array(
			array( 'm' => dcts_url( 123704 ), 'x' => 396, 'y' => 405, 'dx' => 0, 'dy' => 10, 'a' => 0.16, 'b' => 4 ), // esfumado leve
			array( 'm' => dcts_url( 123704 ), 'x' => 396, 'y' => 405, 'dx' => 0, 'dy' => 3, 'a' => 1, 'b' => 0.8 ), // linha fina e forte
			array( 'm' => dcts_url( 123705 ), 'x' => 214, 'y' => 541, 'dx' => -10, 'dy' => 0, 'a' => 0.14, 'b' => 4 ),
			array( 'm' => dcts_url( 123705 ), 'x' => 214, 'y' => 541, 'dx' => -3, 'dy' => 0, 'a' => 1, 'b' => 0.8 ),
		);
	}
	if ( ! empty( $GLOBALS['dcts_prod'] ) && in_array( $GLOBALS['dcts_prod'], array( 'camiseta', 'caneca' ), true ) ) {
		// Camiseta e caneca (mesmas fotos e mascaras do montador do Ouro Moderno), sem cor de alca nem tecido. As mascaras vem no tamanho original e sao ajustadas ao quadro de 1000 px (w e h).
		$cm = 'camiseta' === $GLOBALS['dcts_prod'];
		$c['prod']    = $GLOBALS['dcts_prod'];
		$c['tit']     = $cm ? 'Personalize sua camiseta' : 'Personalize sua caneca';
		$c['sem']     = 1;
		$c['rot']     = 0;
		$c['sk']      = 0;
		$c['viva']    = $cm ? 0.3 : 0.15;
		$c['brilho']  = 0.2;
		$c['lx']      = $cm ? 275 : 406;
		$c['ly']      = $cm ? 370 : 540;
		$c['ls']      = $cm ? 150 : 230;
		$c['sx']      = $cm ? 291 : 469;
		$c['sy']      = $cm ? 520 : 700;
		$c['urot']    = 0;
		$c['uw']      = $cm ? 220 : 250;
		$c['ux']      = $cm ? 258 : 406;
		$c['uy']      = $cm ? 650 : 740;
		$c['foto']    = $cm ? dcts_url( 122211 ) : dcts_url( 123819 );
		$c['corpo']   = $cm ? array( 'm' => dcts_url( 122210 ), 'x' => 58.4, 'y' => 237, 'w' => 885.2, 'h' => 540, 'partes' => array( array( 'm' => dcts_url( 122210 ), 'x' => 58.4, 'y' => 239.5, 'w' => 885.2, 'h' => 540 ) ) ) : array( 'm' => 'data:image/svg+xml;charset=utf-8,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" width="529" height="723" viewBox="0 0 529 723"><mask id="h"><rect width="529" height="723" fill="#fff"/><ellipse cx="264.5" cy="69" rx="240" ry="42" fill="#000"/></mask><g mask="url(#h)" fill="#000"><rect x="3" y="63" width="523" height="602"/><ellipse cx="264.5" cy="63" rx="262" ry="60"/><ellipse cx="264.5" cy="665" rx="262" ry="55"/></g></svg>' ), 'x' => 143, 'y' => 169, 'w' => 529, 'h' => 723 );
		if ( ! $cm ) { // foto e mascara novas da caneca (19/12), medidas do Walter no Corel (quadro 1000 x 1000)
			$c['foto']  = dcts_url( 123865 );
			$c['corpo'] = array( 'm' => '/wp-content/uploads/2026/12/masca-caneca-1-255.png?v=' . (int) @filemtime( WP_CONTENT_DIR . '/uploads/2026/12/masca-caneca-1-255.png' ), 'x' => 373.59, 'y' => 284.51, 'w' => 394.98, 'h' => 489.96 );
			$c['brilho'] = 0.06;
			$c['lx']    = 566;
			$c['ly']    = 500;
			$c['ls']    = 200;
			$c['sx']    = 566;
			$c['sy']    = 640;
			$c['ux']    = 566;
			$c['uy']    = 720;
		}
		$c['alca']    = array( 'm' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', 'x' => 0, 'y' => 0 );
		// Pedido minimo e faixas de preco vem do proprio produto (_dcvx_min_qty e _dcvx_faixas).
		$pid          = $cm ? 122212 : 120774;
		$fx           = json_decode( (string) get_post_meta( $pid, '_dcvx_faixas', true ), true );
		$esc          = array();
		if ( is_array( $fx ) ) {
			foreach ( $fx as $f ) {
				if ( ! empty( $f['q'] ) && ! empty( $f['p'] ) ) {
					$esc[ (int) $f['q'] ] = (float) $f['p'];
				}
			}
		}
		$mq           = (int) get_post_meta( $pid, '_dcvx_min_qty', true );
		$c['min']     = $mq > 0 ? $mq : 1;
		$c['precos']  = $esc ? array( 'oxford' => $esc, 'nylon' => $esc ) : array( 'oxford' => array(), 'nylon' => array() );
		$c['info']    = array( 'tam' => $cm ? 'Unissex, 100% algodão' : 'Cerâmica branca 325 ml', 'det' => $cm ? 'Arte na frente e nas costas' : 'Estampa em volta da caneca' );
		if ( $cm ) { // camiseta: escolhe o modelo Spot (gramatura e tecido) e a cor com estoque
			$ps = dcts_camiseta_prods();
			if ( $ps ) {
				$sel = isset( $GLOBALS['dcts_sku'] ) ? (string) $GLOBALS['dcts_sku'] : '';
				$ix  = 0;
				foreach ( $ps as $i => $q ) {
					if ( $q['sku'] === $sel ) {
						$ix = $i;
					}
				}
				$c['prods']  = $ps;
				$c['pSel']   = $ix;
				$c['min']    = $ps[ $ix ]['min'];
				$c['precos'] = array( 'oxford' => $ps[ $ix ]['precos'], 'nylon' => $ps[ $ix ]['precos'] );
				$c['info']   = array( 'tam' => $ps[ $ix ]['nome'], 'det' => 'Arte na frente e nas costas' );
			}
		}
	}
	if ( ! empty( $GLOBALS['dcts_prod'] ) && in_array( $GLOBALS['dcts_prod'], array( 'kit', 'bolsa', 'mochila' ), true ) ) {
		// Kit (pasta), bolsa e mochila saco das escolas Ouro Moderno: mesmas fotos e máscaras do montador antigo (dcvx-criador.js), convertidas do quadro de 1600 px para o de 1000 px (x 0,625). Sem tecido nem cor de alça.
		$gk = $GLOBALS['dcts_prod'];
		$pk = array(
			'kit'     => array( 'Personalize seu kit escolar', '/wp-content/uploads/2026/11/pasta-escolar-3.jpg', '/wp-content/uploads/2026/11/MARCARA-PASTA-3.png', 87.8, 276.1, 799.2, 544, 487, 631, 335, 487, 740, 420, 'ARTE-PASTA', 'Pasta 46 x 31 cm', 'Pasta em nylon, squeeze e bloco' ),
			'bolsa'   => array( 'Personalize sua bolsa', '/wp-content/uploads/2026/11/bolsa-escolar.jpg', '/wp-content/uploads/2026/11/MARCARA-bolsa-escolar.png', 155, 268, 744, 611, 603, 568.5, 322, 603, 640, 330, 'ARTE-BOLSA', '45 x 30 x 12 cm', 'Nylon 600 e 300, 100% personalizada' ),
			'mochila' => array( 'Personalize sua mochila', '/wp-content/uploads/2026/12/BOLSA-E-CAMISETA.jpg', '/wp-content/uploads/2026/12/mochila-kit-bolsa-255.png', 145.1, 413.8, 469.21, 520.92, 380, 600, 200, 380, 830, 260, 'ARTE-MOCHILA', '46 x 30 cm', 'Nylon 300, 100% personalizada' ),
		);
		$v            = $pk[ $gk ];
		$c['prod']    = $gk;
		$c['tit']     = $v[0];
		$c['sem']     = 1;
		$c['rot']     = ( 'bolsa' === $gk ) ? -3.917 : 0; // medida do Walter (Corel): 3,917 graus, fixa
		$c['sk']      = 0;
		$c['viva']    = 0.3;
		$c['brilho']  = 0.2;
		$c['lx']      = $v[7];
		$c['ly']      = $v[8];
		$c['ls']      = $v[9];
		$c['sx']      = $v[7];
		$c['sy']      = $v[8] + 120;
		$c['urot']    = ( 'bolsa' === $gk ) ? -3.917 : 0;
		$c['ux']      = $v[10];
		$c['uy']      = $v[11];
		$c['uw']      = $v[12];
		$c['foto']    = $v[1];
		$c['corpo']   = array( 'm' => $v[2], 'x' => $v[3], 'y' => $v[4], 'w' => $v[5], 'h' => $v[6] );
		if ( 'kit' === $gk && empty( $GLOBALS['dcts_pasta'] ) ) { // kit escolar: foto KIT-MATRICULA (pasta + squeeze + bloco); logo vai nas 3 pecas
			$u26 = '/wp-content/uploads/2026/11/';
			$c['foto']  = $u26 . 'KIT-MATRICULA-1024x1024.jpg';
			$c['corpo'] = array( 'm' => '/wp-content/uploads/2026/12/mascara-pasta-nova.png', 'x' => 62, 'y' => 327, 'w' => 690, 'h' => 454 );
			$c['rotAlca'] = 'Cor da tampa do squeeze';
			$tp = array(); // tampa do squeeze: so as cores com estoque (squeeze plastico 500 ml, SKU 09072, corpo branco)
			$sq = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( '09072' ) : 0;
			$rw = $sq ? json_decode( (string) get_post_meta( $sq, '_dc_color_stock_table', true ), true ) : array();
			if ( is_array( $rw ) ) {
				foreach ( $rw as $x ) {
					$lb = strtoupper( trim( (string) ( $x['label'] ?? '' ) ) );
					if ( ! preg_match( '/^BRANCO(?:\s*\/\s*([A-Z ]+))?$/', $lb, $mm ) || (int) ( $x['stock'] ?? 0 ) < 15 ) {
						continue;
					}
					$nm = isset( $mm[1] ) && '' !== trim( $mm[1] ) ? trim( $mm[1] ) : 'BRANCO';
					if ( 'COLORIDO' === $nm ) {
						continue;
					}
					$tp[ dcts_cor_hex( $nm ) ] = array( 'n' => $nm, 'h' => dcts_cor_hex( $nm ), 'st' => (int) $x['stock'] );
				}
			}
			$c['tampas'] = array_values( $tp );
			$c['tampa']  = array( 'm' => '/wp-content/uploads/2026/12/mascara-tampa.png', 'x' => 785, 'y' => 357, 'w' => 94, 'h' => 87 );
			$c['lx'] = 409; $c['ly'] = 555; $c['ls'] = 300; $c['sx'] = 409; $c['sy'] = 675; $c['ux'] = 409; $c['uy'] = 722; $c['uw'] = 420;
			$c['kitx'] = array(
				array( 'k' => 'sq', 'm' => $u26 . 'MASCARA-SQUEEZE2.png', 'x' => 771.25, 'y' => 556.75, 'w' => 119.17, 'h' => 132.17, 'modo' => 'cor', 'fit' => 0.92 ),
				array( 'k' => 'bl', 'm' => $u26 . 'mascara-bloco11.png', 'x' => 613.58, 'y' => 800, 'w' => 150.58, 'h' => 87.92, 'modo' => 'esc', 'fit' => 0.85, 'rot' => 2 ),
			);
		}
		if ( 'mochila' === $gk ) { // mochila saco; com ?combo=1 vira o KIT MOCHILA SACO NYLON + CAMISETA EM ALGODAO (camiseta tingida, logo no peito, tamanhos)
			$combo = ! empty( $GLOBALS['dcts_cam'] ) || ( isset( $_GET['combo'] ) && '1' === $_GET['combo'] ); // phpcs:ignore
			$ar0   = array( 'cx' => 381.65, 'cy' => 717.76, 'w' => 276.38, 'h' => 173.36, 'r' => 0 );
			if ( $combo ) {
				$c['combo'] = 1;
				$c['tit']   = 'Personalize seu kit: mochila + camiseta';
				$c['tams']  = array( 'IP', 'IM', 'IG', 'IGG', 'P', 'M', 'G', 'GG' );
				$c['cor2']  = array( 'm' => '/wp-content/uploads/2026/12/mochila-kit-camiseta-255.png?v=' . (int) @filemtime( WP_CONTENT_DIR . '/uploads/2026/12/mochila-kit-camiseta-255.png' ), 'x' => 462.58, 'y' => 418.53, 'w' => 537.42, 'h' => 581.47 );
				$c['ar']    = array( $ar0, array( 'cx' => 747.41, 'cy' => 666, 'w' => 117.78, 'h' => 113.89, 'r' => 3.677 ) ); // so onde tem a marcacao do produto (Corel do Walter)
			} else { // mochila saco sozinha: foto nova + mascaras do corpo e do cordao (posicoes do Corel do Walter, 20/12)
				$c['ar']   = array( array( 'cx' => 518, 'cy' => 580, 'w' => 440, 'h' => 420, 'r' => 0 ) );
				$c['foto'] = '/wp-content/uploads/2026/12/mochila-saco-nova.jpg';
				$c['rotAlca'] = 'Cor do cordão';
				$c['corpo'] = array( 'm' => '/wp-content/uploads/2026/12/nova-mascara-1.png', 'x' => 201.365, 'y' => 148.915, 'w' => 631.75, 'h' => 772.58 );
				$cord_nova = array( 'm' => '/wp-content/uploads/2026/12/cordao-mascara-2.png', 'x' => 179.78, 'y' => 156.895 );
			}
			$c['lx'] = 381.65; $c['ly'] = 700; $c['ls'] = 240; $c['ux'] = 381.65; $c['uy'] = 782; $c['uw'] = 260;
			if ( ! $combo ) {
				$c['lx'] = 518; $c['ly'] = 560; $c['ls'] = 300; $c['ux'] = 518; $c['uy'] = 760; $c['uw'] = 320;
			}
		}
		$c['alca']    = ! empty( $cord_nova ) ? $cord_nova : array( 'm' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', 'x' => 0, 'y' => 0 );
		$pid          = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $v[13] ) : 0;
		$fx           = $pid ? json_decode( (string) get_post_meta( $pid, '_dcvx_faixas', true ), true ) : array();
		$esc          = array();
		if ( is_array( $fx ) ) {
			foreach ( $fx as $f ) {
				if ( ! empty( $f['q'] ) && ! empty( $f['p'] ) ) {
					$esc[ (int) $f['q'] ] = (float) $f['p'];
				}
			}
		}
		$mq           = $pid ? (int) get_post_meta( $pid, '_dcvx_min_qty', true ) : 0;
		$c['min']     = $mq > 0 ? $mq : 1;
		if ( 'bolsa' === $gk && $esc ) { // 5 un (20/12): preco de 5 un da bolsa, minimo 5
			$esc[5] = 34.9;
			ksort( $esc );
			$esc = array_slice( $esc, 0, 4, true ); // so 4 faixas: 5, 15, 25 e 50+
			$c['min'] = 5;
		}
		$c['precos']  = $esc ? array( 'oxford' => $esc, 'nylon' => $esc ) : array( 'oxford' => array(), 'nylon' => array() );
		$c['info']    = array( 'tam' => $v[14], 'det' => $v[15] );
		if ( 'kit' === $gk && empty( $GLOBALS['dcts_pasta'] ) ) { // kit = pasta + squeeze + bloco: 3 faixas fixas (Walter, 20/12)
			$kp = array( 5 => 39.9, 15 => 32.0, 25 => 28.0, 50 => 25.0 );
			$c['precos'] = array( 'oxford' => $kp, 'nylon' => $kp );
			$c['min']    = 5;
		}
		if ( 'kit' === $gk && ! empty( $GLOBALS['dcts_pasta'] ) ) { // pasta escolar: mesmo produto do kit, so a pasta
			$c['pasta']  = 1;
			$c['tit']    = 'Personalize sua pasta';
			$c['info']   = array( 'tam' => 'Pasta escolar 45 x 31 cm', 'det' => 'Nylon 310' );
			$c['min']    = 25;
			foreach ( array( 'oxford', 'nylon' ) as $tk ) {
				if ( ! empty( $c['precos'][ $tk ] ) ) {
					$nv = array();
					foreach ( $c['precos'][ $tk ] as $qm => $pv ) {
						if ( (int) $qm >= 25 ) {
							$nv[ $qm ] = $pv;
						}
					}
					$c['precos'][ $tk ] = $nv;
				}
			}
		}
		if ( 'mochila' === $gk ) { // produtos reais da loja: preco, minimo e cores com estoque mudam conforme o produto escolhido
			$ps = dcts_mochila_prods( ! empty( $c['combo'] ) );
			if ( ! empty( $c['combo'] ) ) { // o kit usa so as cores do 92910
				/* kit: 92910 (Spot) + BP0001 (XBZ) */
			}
			if ( $ps ) {
				$sel = isset( $GLOBALS['dcts_sku'] ) ? (string) $GLOBALS['dcts_sku'] : '';
				$ix  = 0;
				foreach ( $ps as $i => $q ) {
					if ( $q['sku'] === $sel ) {
						$ix = $i;
					}
				}
				$c['prods']  = $ps;
				$c['pSel']   = $ix;
				$cm0 = array(); // o kit tem preco proprio (R$ 26,00 na faixa de 50 un)
				if ( $cm0 && ! empty( $c['combo'] ) ) {
					$c['cam'] = array( 'sku' => $cm0['sku'], 'nome' => $cm0['nome'], 'img' => $cm0['img'], 'p' => end( $cm0['faixas'] ), 'q' => (int) key( $cm0['faixas'] ) );
				}
				$c['min']    = $ps[ $ix ]['min'];
				$pc = ( ! empty( $c['combo'] ) ) ? $ps[ $ix ]['precosC'] : $ps[ $ix ]['precos'];
				$c['precos'] = array( 'oxford' => $pc, 'nylon' => $pc );
				$c['info']   = array( 'tam' => $ps[ $ix ]['nome'], 'det' => 'Em estoque: ' . number_format( $ps[ $ix ]['est'], 0, ',', '.' ) . ' un.' );
			}
		}
	}
	// Tamanho, valor unitário (coluna "valor terceira linha" da planilha de 14/12), quantidade mínima e detalhe de cada produto.
	$d = array(
		'sacola'     => array( '32 x 32 cm', 22.00, 15, 'Alça de 30 cm' ),
		'estojo'     => array( '28 x 16 cm', 9.00, 15, '100% personalizado' ),
		'necessaire' => array( '28 x 16 x 8 cm', 29.90, 15, 'Estrutura em Nylon 600; estampa em Oxford ou Nylon 300' ),
		'bolsinha'   => array( '8 x 12 cm', 4.20, 100, '100% personalizado' ),
	);
	$k = $c['prod'];
	if ( isset( $d[ $k ] ) ) {
		$c['info']   = array( 'tam' => $d[ $k ][0], 'det' => $d[ $k ][3] );
		$c['min']    = $d[ $k ][2];
		// Escala de compras igual à do Ouro Moderno / dc-price-engine (dcprice_discount_curve): múltiplos x1, x2, x5, x7, x10 e x20 do pedido mínimo, com desconto de 0%, 10%, 14,5%, 17,07%, 19,55% e 21,97% sobre o preço da quantidade mínima.
		$curva = array( 1 => 0.0, 2 => 0.1000, 5 => 0.1450, 7 => 0.1707, 10 => 0.1955, 20 => 0.2197 );
		$esc   = array();
		foreach ( $curva as $m => $desc ) {
			// "Valor terceira linha" da planilha = preço da 3ª faixa (x5 do mínimo); as demais saem da mesma curva.
			$esc[ $d[ $k ][2] * $m ] = round( $d[ $k ][1] / ( 1 - $curva[5] ) * ( 1 - $desc ), 2 );
		}
		$c['precos'] = array(
			'oxford' => $esc,
			'nylon'  => $esc,
		);
	}
	// 5 un em todos os personalizados (20/12): preco de 5 un = primeira faixa x 1,1695 (mesma razao de 5 para 15 un da camiseta), minimo 5.
	if ( empty( $c['prods'] ) && empty( $c['pasta'] ) && empty( $GLOBALS['dcts_pasta'] ) && ! empty( $c['precos'] ) && is_array( $c['precos'] ) ) {
		foreach ( $c['precos'] as $tk => $tb ) {
			if ( is_array( $tb ) && $tb ) {
				ksort( $tb );
				$fq = (int) key( $tb );
				if ( $fq > 5 ) {
					$tb[5] = round( (float) reset( $tb ) * 1.1695, 2 );
					ksort( $tb );
					$c['precos'][ $tk ] = $tb;
					$c['min']           = 5;
				}
			}
		}
	}
	return apply_filters( 'dcts_config', $c );
}

/* Mochila saco: produtos reais da loja (preco, minimo, cores com estoque). */
function dcts_cor_hex( $l ) {
	$k = strtolower( remove_accents( (string) $l ) );
	if ( 'vermelho' === $k ) {
		return '#FF0000'; // vermelho puro (pedido do Walter)
	}
	if ( false !== strpos( $k, 'marron' ) ) {
		return '#B58B5E';
	}
	if ( function_exists( 'dccf_swatch_style' ) && preg_match( '/#[0-9A-Fa-f]{6}\b/', (string) dccf_swatch_style( $l ), $m ) ) {
		return strtoupper( $m[0] );
	}
	return '#BBBBBB';
}

/* Camiseta que acompanha a mochila saco: faixas de preco do produto ARTE-CAMISETA (soma com a mochila). */
function dcts_camiseta() {
	$id = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( 'ARTE-CAMISETA' ) : 0;
	$p  = $id ? wc_get_product( $id ) : null;
	if ( ! $p ) {
		return array();
	}
	$fx = json_decode( (string) get_post_meta( $id, '_dcvx_faixas', true ), true );
	$f  = array();
	if ( is_array( $fx ) ) {
		foreach ( $fx as $x ) {
			if ( ! empty( $x['q'] ) && ! empty( $x['p'] ) ) {
				$f[ (int) $x['q'] ] = (float) $x['p'];
			}
		}
	}
	if ( ! $f ) {
		return array();
	}
	ksort( $f );
	return array( 'sku' => 'ARTE-CAMISETA', 'nome' => $p->get_name(), 'img' => $p->get_image_id() ? (string) wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : '', 'faixas' => $f );
}

function dcts_cam_preco( $f, $q ) {
	$v = reset( $f );
	foreach ( $f as $m => $val ) {
		if ( $q >= (int) $m ) {
			$v = (float) $val;
		}
	}
	return (float) $v;
}
function dcts_mochila_prods( $combo = false ) {
	static $rr = array();
	$kk = $combo ? 1 : 0;
	if ( isset( $rr[ $kk ] ) ) {
		return $rr[ $kk ];
	}
	$r = array();
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return $r;
	}
	if ( ! $combo ) { // mochila saco sozinha = producao propria (SKU ARTE-MOCHILA): um produto so, preco e minimo do cadastro, cor livre em hexadecimal
		$mo = (int) wc_get_product_id_by_sku( 'ARTE-MOCHILA' );
		$po = $mo ? wc_get_product( $mo ) : null;
		$fx = $mo ? json_decode( (string) get_post_meta( $mo, '_dcvx_faixas', true ), true ) : array();
		$pp = array();
		if ( is_array( $fx ) ) {
			foreach ( $fx as $f ) {
				if ( ! empty( $f['q'] ) && ! empty( $f['p'] ) ) {
					$pp[ (int) $f['q'] ] = (float) $f['p'];
				}
			}
		}
		if ( $po && 'publish' === $po->get_status() && $pp ) {
			$pp[5] = 26.94; // 5 un (20/12)
			ksort( $pp );
			$pp = array_slice( $pp, 0, 4, true ); // so 4 faixas: 5, 15, 25 e 50+
			$p1  = (float) reset( $pp );
			$im  = $po->get_image_id() ? wp_get_attachment_image_url( $po->get_image_id(), 'thumbnail' ) : '';
			$r[] = array( 'sku' => 'ARTEMOCHILA', 'nome' => $po->get_name(), 'img' => (string) $im, 'est' => 0, 'min' => (int) key( $pp ), 'p1' => $p1, 'bag1' => $p1, 'cam1' => 0.0, 'precos' => $pp, 'precosC' => $pp, 'cores' => array(), 'livre' => 1, 'ficha' => array( '46 x 30 cm', 'Nylon 300', '100% personalizada', 'Super resistente' ) );
			$rr[ $kk ] = $r;
			return $r;
		}
	}
	$fichas = array( // medidas e material do cadastro de cada produto: Tamanho, Material, Gravacao, Destaque
		'92582' => array( '25 x 32 cm', 'Non-woven 60 g/m²', '100% personalizada', 'Alças para fechar no topo' ),
		'22901' => array( '33 x 40 cm', 'Non-woven 80 g/m²', '100% personalizada', 'Ilhós de metal e cordão' ),
		'BP0001' => array( '40 x 35 cm', 'Poliéster 210D', '100% personalizada', 'Sacola e mochila' ),
		'92581' => array( '14 x 22 cm', 'Non-woven 60 g/m²', '100% personalizada', 'Alças para fechar no topo' ),
		'92910' => array( '35 x 41 cm', 'Poliéster 210D', '100% personalizada', 'Cordões em preto' ),
	);
	$pad = array( 1 => 0.0, 2 => 0.1, 5 => 0.145, 7 => 0.1707, 10 => 0.1955, 20 => 0.2197 );
	foreach ( $combo ? array( '92910', 'BP0001' ) : array( '92582', '22901', 'BP0001', '92581', '92910' ) as $sku ) {
		$id = (int) wc_get_product_id_by_sku( $sku );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( ! $p || 'publish' !== $p->get_status() ) {
			continue;
		}
		$min = class_exists( 'DC_Min_Order_Qty' ) ? (int) DC_Min_Order_Qty::min_qty_for_product( $id ) : 0;
		$min = $min > 0 ? $min : 1;
		if ( $combo ) {
			$min = 5; // KIT MOCHILA SACO + CAMISETA: pedido minimo 5 un (Walter, 20/12; antes 10)
		}
		$p1  = function_exists( 'dcom_vitrine_preco_1a_linha' ) ? (float) dcom_vitrine_preco_1a_linha( $id ) : 0.0;
		if ( $p1 <= 0 ) {
			$p1 = (float) $p->get_price();
		}
		if ( $p1 <= 0 ) {
			continue;
		}
		$cv = function_exists( 'dcprice_discount_curve' ) ? (array) dcprice_discount_curve( $id ) : $pad;
		if ( ! isset( $cv[1] ) ) {
			$cv = $pad;
		}
		$d1  = (float) $cv[1];
		$esc = array();
		foreach ( $cv as $m => $d ) {
			$esc[ (int) $m * $min ] = round( $p1 * ( 1 - (float) $d ) / ( 1 - $d1 ), 2 );
		}
		if ( $combo ) { // preco proprio do kit: faixas de 10, 25 e 50 un; a de 50 (3a linha) = R$ 26,00; as outras saem da curva da loja (x1 e x2)
			$d5  = (float) ( $cv[5] ?? 0.145 );
			$esc = array(
				5  => 33.79,
				10 => round( 26 / ( 1 - $d5 ) * ( 1 - (float) ( $cv[1] ?? 0 ) ), 2 ),
				25 => round( 26 / ( 1 - $d5 ) * ( 1 - (float) ( $cv[2] ?? 0.1 ) ), 2 ),
				50 => 26.0,
			);
		}
		$cam  = $combo ? array() : dcts_camiseta();
		$bag1 = isset( $esc[ $min ] ) ? $esc[ $min ] : round( $p1, 2 );
		$cam1 = $cam ? dcts_cam_preco( $cam['faixas'], $min ) : 0.0;
		$escC = $esc;
		if ( $cam ) {
			foreach ( $esc as $q => $v ) {
				$escC[ $q ] = round( $v + dcts_cam_preco( $cam['faixas'], (int) $q ), 2 );
			}
		}
		$raw   = get_post_meta( $id, '_dc_color_stock_table', true );
		$rows  = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		$cores = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $x ) {
				if ( empty( $x['label'] ) || (int) ( $x['stock'] ?? 0 ) < $min ) { // so o que da para comprar: estoque da cor >= pedido minimo
					continue;
				}
				$cores[] = array( 'n' => (string) $x['label'], 'h' => dcts_cor_hex( $x['label'] ), 'st' => (int) $x['stock'] );
			}
		}
		if ( ! $cores ) {
			continue;
		}
		$img = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : '';
		$r[] = array( 'sku' => $sku, 'nome' => $p->get_name(), 'img' => (string) $img, 'est' => (int) $p->get_stock_quantity(), 'min' => $min, 'p1' => $bag1, 'bag1' => $bag1, 'cam1' => round( $cam1, 2 ), 'precos' => $esc, 'precosC' => $escC, 'cores' => $cores, 'ficha' => isset( $fichas[ $sku ] ) ? $fichas[ $sku ] : array() );
	}
	if ( $combo && $r ) { // kit: UM produto so; as cores das duas mochilas viram uma lista (fornecedor guardado em 'f')
		$cm   = array();
		$base = $r[0];
		foreach ( $r as $x ) {
			foreach ( $x['cores'] as $c ) {
				$k = strtoupper( $c['h'] );
				$c['f'] = $x['sku'];
				if ( ! isset( $cm[ $k ] ) ) { // cor repetida (mesmo hex) vira uma so: soma o estoque; o fornecedor com mais estoque fica por tras
					$cm[ $k ] = $c;
				} else {
					if ( $c['st'] > $cm[ $k ]['st'] ) {
						$cm[ $k ]['f'] = $c['f'];
					}
					$cm[ $k ]['st'] += $c['st'];
				}
			}
		}
		$im = wp_get_attachment_image_url( 123869, 'thumbnail' );
		$base['sku']   = 'KITMOCHILA';
		$base['nome']  = 'KIT MOCHILA SACO NYLON + CAMISETA EM ALGODÃO';
		$base['img']   = $im ? (string) $im : $base['img'];
		$base['cores'] = array_values( $cm );
		$base['est']   = array_sum( array_column( $base['cores'], 'st' ) );
		$r = array( $base );
	}
	$rr[ $kk ] = $r;
	return $r;
}

/* Camiseta: modelos Spot (30500-30515). Cada modelo junta o colorido e o branco (WH). Cores = as que tem estoque (tabela do sync Spot); preco e minimo = produto ARTE-CAMISETA. */
function dcts_camiseta_prods_old() {
	static $rr = null;
	if ( null !== $rr ) {
		return $rr;
	}
	$rr = array();
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return $rr;
	}
	$pid = 122212;
	$fx  = json_decode( (string) get_post_meta( $pid, '_dcvx_faixas', true ), true );
	$esc = array();
	if ( is_array( $fx ) ) {
		foreach ( $fx as $f ) {
			if ( ! empty( $f['q'] ) && ! empty( $f['p'] ) ) {
				$esc[ (int) $f['q'] ] = (float) $f['p'];
			}
		}
	}
	if ( ! $esc ) {
		return $rr;
	}
	ksort( $esc );
	$p1  = (float) reset( $esc );
	$mq  = (int) get_post_meta( $pid, '_dcvx_min_qty', true );
	$min = $mq > 0 ? $mq : 1;
	$hx  = array( '102' => '#E5007D', '103' => '#111111', '104' => '#1F3A78', '105' => '#FF0000', '106' => '#FFFFFF', '108' => '#FFE033', '109' => '#4CA83C', '112' => '#EE82AE', '113' => '#9A9A9A', '114' => '#3A52A4', '115' => '#7A1B14', '119' => '#BBDD00', '128' => '#F29A1F', '132' => '#7B1C8F', '148' => '#F0E868', '149' => '#4E7A2E', '154' => '#1A8FA8', '164' => '#8FAAC4', '168' => '#F6AE92', '183' => '#B5B5B5', '196' => '#F0F0F0' );
	$mods = array(
		array( '30500', '30501', 'Pitanga', 'Unissex', '170 g/m²', '100% algodão, fio 30/1 penteado' ),
		array( '30502', '30503', 'Pitanga Women', 'Feminina', '170 g/m²', '100% algodão, fio 30/1 penteado' ),
		array( '30504', '30505', 'Papaya', 'Unissex', '165 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30506', '30507', 'Papaya Women', 'Feminina', '165 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30508', '30509', 'Goiaba', 'Unissex', '135 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30510', '30511', 'Goiaba Women', 'Feminina', '135 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30512', '30513', 'Amora', 'Unissex', '135 g/m²', '100% poliéster fiado, fio 30/1' ),
		array( '30514', '30515', 'Amora Women', 'Feminina', '135 g/m²', '100% poliéster fiado, fio 30/1' ),
	);
	foreach ( $mods as $m ) {
		$cores = array();
		$tem   = array();
		$img   = '';
		foreach ( array( $m[0], $m[1] ) as $sku ) {
			$id = (int) wc_get_product_id_by_sku( $sku );
			if ( ! $id ) {
				continue;
			}
			if ( '' === $img && get_post_thumbnail_id( $id ) ) {
				$img = (string) wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'thumbnail' );
			}
			$raw  = get_post_meta( $id, '_dc_color_stock_table', true );
			$rows = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			if ( ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $x ) {
				$lb = isset( $x['label'] ) ? (string) $x['label'] : '';
				$lb = preg_replace_callback( '/u00([0-9a-f]{2})/i', function ( $mm ) { // acento gravado sem a barra (u00e3 = ã)
					return html_entity_decode( '&#' . hexdec( $mm[1] ) . ';', ENT_QUOTES, 'UTF-8' );
				}, $lb );
				$st = (int) ( $x['stock'] ?? 0 );
				if ( '' === $lb || $st < $min ) { // so o que da para comprar: estoque da cor >= pedido minimo
					continue;
				}
				$cod = isset( $x['sku'] ) && false !== strrchr( (string) $x['sku'], '-' ) ? substr( strrchr( (string) $x['sku'], '-' ), 1 ) : '';
				if ( isset( $tem[ $cod . $lb ] ) ) {
					continue;
				}
				$tem[ $cod . $lb ] = 1;
				$cores[] = array( 'n' => $lb . ( $cod ? ' · ' . $cod : '' ), 'h' => isset( $hx[ $cod ] ) ? $hx[ $cod ] : dcts_cor_hex( $lb ), 'st' => $st );
			}
		}
		if ( ! $cores ) {
			continue;
		}
		$rr[] = array( 'sku' => $m[0], 'nome' => $m[2] . ' · ' . $m[3] . ' · ' . $m[4] . ' · ' . $m[5], 'img' => $img, 'est' => array_sum( array_column( $cores, 'st' ) ), 'min' => $min, 'p1' => $p1, 'bag1' => $p1, 'cam1' => 0, 'precos' => $esc, 'precosC' => $esc, 'cores' => $cores, 'ficha' => array( explode( ',', $m[5] )[0] . ', ' . $m[4], 'Unissex' === $m[3] ? 'Unissex, corte regular' : 'Feminina, corte cinturado', 'Ribana com fita de reforço', 'Unissex' === $m[3] ? 'P ao XGG' : 'P ao GG' ) );
	}
	return $rr;
}

/* Camiseta: 16 produtos Spot (30500-30515), cada um com o proprio preco (motor de precos do site, no pedido minimo) e as cores com estoque (tabela do sync Spot). */
function dcts_camiseta_prods() {
	static $rr = null;
	if ( null !== $rr ) {
		return $rr;
	}
	$rr = array();
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return $rr;
	}
	$pad = array( 1 => 0.0, 2 => 0.1, 5 => 0.145, 7 => 0.1707, 10 => 0.1955, 20 => 0.2197 );
	$hx  = array( '102' => '#E5007D', '103' => '#111111', '104' => '#1F3A78', '105' => '#FF0000', '106' => '#FFFFFF', '108' => '#FFE033', '109' => '#4CA83C', '112' => '#EE82AE', '113' => '#9A9A9A', '114' => '#3A52A4', '115' => '#7A1B14', '119' => '#BBDD00', '128' => '#F29A1F', '132' => '#7B1C8F', '148' => '#F0E868', '149' => '#4E7A2E', '154' => '#1A8FA8', '164' => '#8FAAC4', '168' => '#F6AE92', '183' => '#B5B5B5', '196' => '#F0F0F0' );
	$mods = array(
		array( '30500', 'Pitanga', 'Unissex', '170 g/m²', '100% algodão, fio 30/1 penteado' ),
		array( '30501', 'Pitanga WH (branca)', 'Unissex', '170 g/m²', '100% algodão, fio 30/1 penteado' ),
		array( '30502', 'Pitanga Women', 'Feminina', '170 g/m²', '100% algodão, fio 30/1 penteado' ),
		array( '30503', 'Pitanga Women WH (branca)', 'Feminina', '170 g/m²', '100% algodão, fio 30/1 penteado' ),
		array( '30504', 'Papaya', 'Unissex', '165 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30505', 'Papaya WH (branca)', 'Unissex', '165 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30506', 'Papaya Women', 'Feminina', '165 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30507', 'Papaya Women WH (branca)', 'Feminina', '165 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30508', 'Goiaba', 'Unissex', '135 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30509', 'Goiaba WH (branca)', 'Unissex', '135 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30510', 'Goiaba Women', 'Feminina', '135 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30511', 'Goiaba Women WH (branca)', 'Feminina', '135 g/m²', '100% algodão, fio 30/1 misto' ),
		array( '30512', 'Amora', 'Unissex', '135 g/m²', '100% poliéster fiado, fio 30/1' ),
		array( '30513', 'Amora WH (branca)', 'Unissex', '135 g/m²', '100% poliéster fiado, fio 30/1' ),
		array( '30514', 'Amora Women', 'Feminina', '135 g/m²', '100% poliéster fiado, fio 30/1' ),
		array( '30515', 'Amora Women WH (branca)', 'Feminina', '135 g/m²', '100% poliéster fiado, fio 30/1' ),
	);
	foreach ( $mods as $m ) {
		$id = (int) wc_get_product_id_by_sku( $m[0] );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( ! $p ) {
			continue;
		}
		$min = class_exists( 'DC_Min_Order_Qty' ) ? (int) DC_Min_Order_Qty::min_qty_for_product( $id ) : 0;
		$min = $min > 0 ? $min : 1;
		$p1  = function_exists( 'dcom_vitrine_preco_1a_linha' ) ? (float) dcom_vitrine_preco_1a_linha( $id ) : 0.0;
		if ( $p1 <= 0 && function_exists( 'dcprice_calculate_for_product' ) ) { // preco proprio de cada camiseta (custo Spot + gravacao), no pedido minimo
			$cc = dcprice_calculate_for_product( $id, $min );
			if ( is_array( $cc ) && ! empty( $cc['unit_price'] ) ) {
				$p1 = (float) $cc['unit_price'];
			}
		}
		if ( $p1 <= 0 ) {
			$p1 = (float) $p->get_price();
		}
		if ( $p1 <= 0 ) {
			continue;
		}
		$cv = function_exists( 'dcprice_discount_curve' ) ? (array) dcprice_discount_curve( $id ) : $pad;
		if ( ! isset( $cv[1] ) ) {
			$cv = $pad;
		}
		$d1  = (float) $cv[1];
		$esc = array();
		foreach ( $cv as $q => $d ) {
			$esc[ (int) $q * $min ] = round( $p1 * ( 1 - (float) $d ) / ( 1 - $d1 ), 2 );
		}
		if ( $min > 5 ) { // 5 un (20/12): primeira faixa x 1,1695, minimo 5
			$esc[5] = round( (float) reset( $esc ) * 1.1695, 2 );
			ksort( $esc );
			$min = 5;
		}
		if ( '30500' === $m[0] && isset( $esc[5] ) && $esc[5] > 0 ) { // 21/12: Pitanga 5 un = R$ 59,90; demais faixas na mesma proporcao
			$fk = 59.90 / $esc[5];
			foreach ( $esc as $q => $v ) {
				$esc[ $q ] = round( $v * $fk, 2 );
			}
		}
		$raw   = get_post_meta( $id, '_dc_color_stock_table', true );
		$rows  = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		$cores = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $x ) {
				$lb = isset( $x['label'] ) ? (string) $x['label'] : '';
				$lb = preg_replace_callback( '/u00([0-9a-f]{2})/i', function ( $mm ) { // acento gravado sem a barra (u00e3 = ã)
					return html_entity_decode( '&#' . hexdec( $mm[1] ) . ';', ENT_QUOTES, 'UTF-8' );
				}, $lb );
				$st = (int) ( $x['stock'] ?? 0 );
				if ( '' === $lb || $st < $min ) { // so o que da para comprar: estoque da cor >= pedido minimo
					continue;
				}
				$cod     = isset( $x['sku'] ) && false !== strrchr( (string) $x['sku'], '-' ) ? substr( strrchr( (string) $x['sku'], '-' ), 1 ) : '';
				$cores[] = array( 'n' => $lb . ( $cod ? ' · ' . $cod : '' ), 'h' => isset( $hx[ $cod ] ) ? $hx[ $cod ] : dcts_cor_hex( $lb ), 'st' => $st );
			}
		}
		if ( ! $cores ) {
			continue;
		}
		$img = $p->get_image_id() ? (string) wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : '';
		$rr[] = array(
			'sku'    => $m[0],
			'nome'   => $m[1] . ' · ' . $m[2] . ' · ' . $m[3] . ' · ' . $m[4],
			'img'    => $img,
			'est'    => array_sum( array_column( $cores, 'st' ) ),
			'min'    => $min,
			'p1'     => round( $p1, 2 ),
			'bag1'   => round( $p1, 2 ),
			'cam1'   => 0,
			'precos' => $esc,
			'precosC' => $esc,
			'cores'  => $cores,
			'ficha'  => array( explode( ',', $m[4] )[0] . ', ' . $m[3], 'Unissex' === $m[2] ? 'Unissex, corte regular' : 'Feminina, corte cinturado', 'Ribana com fita de reforço', 'Unissex' === $m[2] ? 'P ao XGG' : 'P ao GG' ),
		);
	}
	return $rr;
}

function dcts_html( $cfg ) {
	$json = wp_json_encode( $cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES );
	ob_start();
	?><!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title><?php echo esc_html( $cfg['tit'] ); ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#fff;color:#1B2433;font:15px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.w{max-width:1180px;margin:0 auto;padding:28px 20px 60px}
h1{font-size:30px;line-height:1.1;margin:0 0 6px}.sub{margin:0 0 26px;color:#5B6478}
.g{display:grid;grid-template-columns:minmax(0,1fr) 400px;gap:34px;align-items:start}
.pv{background:#F4F5F8;border-radius:24px;padding:18px;position:sticky;top:16px}
#cv{width:100%;height:auto;display:block;border-radius:16px;background:#fff;touch-action:none;cursor:grab}
.dica{margin:10px 4px 0;color:#7A8296;font-size:13px}
.bl{border-top:1px solid #ECEEF3;padding:16px 0}.bl:first-child{border-top:0;padding-top:0}
.bl h2{font-size:13px;letter-spacing:.06em;text-transform:uppercase;color:#7A8296;margin:0 0 10px}
.op{display:flex;gap:8px;flex-wrap:wrap}
.tc{flex:1;min-width:150px;border:2px solid #E3E6EE;border-radius:14px;padding:11px 14px;background:#fff;cursor:pointer;text-align:left;font:inherit;color:inherit}
.tc b{display:block}.tc small{color:#7A8296}.tc.on{border-color:#FF00A8;background:#FFF2FB}
.sw{width:34px;height:34px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px #D5D9E3;cursor:pointer;padding:0}.sw.on{box-shadow:0 0 0 3px #FF00A8}
input[type=color]{width:34px;height:34px;border:0;padding:0;background:none;cursor:pointer}
.th{width:62px;height:62px;border-radius:12px;border:2px solid #E3E6EE;background:#fff center/cover no-repeat;cursor:pointer;padding:0}.th.on{border-color:#FF00A8}
.th.nada{display:flex;align-items:center;justify-content:center;font-size:11px;color:#7A8296}
.ths{background-size:contain!important}
.bt{display:inline-block;border:0;border-radius:12px;padding:11px 16px;font:inherit;font-weight:700;cursor:pointer;background:#EEF0F5;color:#1B2433;text-decoration:none}
.bt.p{background:#FF00A8;color:#fff}.bt.b{width:100%;text-align:center;padding:14px}
input[type=range]{width:100%;accent-color:#FF00A8}
.lin{display:flex;align-items:center;gap:10px;margin-top:8px}.lin span{font-size:13px;color:#7A8296;min-width:62px}
.q{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.q input{width:110px;padding:10px 12px;border:2px solid #E3E6EE;border-radius:12px;font:inherit}
#vl{font-size:22px;font-weight:800}
.bl.ac{border:1px solid #ECEEF3;border-radius:16px;padding:0;margin:0 0 10px;background:#fff;box-shadow:0 1px 2px rgba(27,36,51,.04);overflow:hidden}
.bl.ac:first-child{padding-top:0}
.bl.ac>h2{margin:0;padding:15px 18px;cursor:pointer;display:flex;align-items:center;justify-content:space-between;user-select:none;color:#1B2433}
.bl.ac>h2:after{content:'';width:9px;height:9px;border-right:2px solid #7A8296;border-bottom:2px solid #7A8296;transform:rotate(45deg);transition:transform .2s;margin-top:-4px}
.bl.ac.aberto>h2:after{transform:rotate(-135deg);margin-top:4px}
.bl.ac.aberto>h2{color:#FF00A8}
.bl.ac>.cor{display:none;padding:2px 18px 18px}.bl.ac.aberto>.cor{display:block}
@media(max-width:900px){.g{grid-template-columns:1fr}.pv{position:static}}
textarea.tx,select.tx{width:100%;padding:10px 12px;border:2px solid #E3E6EE;border-radius:12px;font:inherit;background:#fff}
.ck{display:flex;gap:14px;flex-wrap:wrap;margin-top:10px;font-size:14px}.ck label{display:flex;align-items:center;gap:6px;cursor:pointer}.ck input{accent-color:#FF00A8}
.nv{background:linear-gradient(180deg,#FFF3FA 0,#fff 420px)}
.nv .w{max-width:1500px;padding-top:18px}.nv .w>h1,.nv .w>.sub{display:none}
.nvh{position:relative;display:flex;align-items:center;height:118px;padding:0 5vw;border-bottom:2px solid #E6007E;background:#fff;overflow:hidden}
.nvh:before{content:'';position:absolute;left:-90px;top:-110px;width:330px;height:260px;border-radius:50%;background:linear-gradient(135deg,#FF4FB8,#FFB6DF);opacity:.85}
.nvh-l{position:relative;z-index:1;margin-left:min(8vw,120px)}.nvh-l img{height:78px;width:auto;display:block}.nvh-l b{font-size:26px;color:#E6007E}
.nvh-d{position:absolute;right:150px;top:8px;width:min(48vw,560px);height:auto}
.nvh-g{position:absolute;right:-60px;top:-40px;width:230px;height:230px;border-radius:50%;background:radial-gradient(circle at 40% 40%,#FFC6E6,#FF9AD0);opacity:.7}
.nv .g{grid-template-columns:128px minmax(0,1fr) 440px;gap:26px;align-items:start}
.nvl{background:#fff;border-radius:22px;padding:12px;box-shadow:0 8px 24px rgba(230,0,126,.08);display:flex;flex-direction:column;gap:12px;position:sticky;top:16px}
.nvp{display:block;text-decoration:none;color:#1B2433;border:2px solid transparent;border-radius:16px;padding:6px;background:#F7F8FB;text-align:center;font-size:12px;font-weight:700}
.nvp img{width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:12px;display:block;margin-bottom:4px}.nvp.on{border-color:#E6007E;background:#FFF2FB}
.nv .pv{background:#fff;border-radius:28px;padding:14px;box-shadow:0 10px 30px rgba(230,0,126,.10)}
.nv #cv{border-radius:20px}
.nv .bl.ac{border-radius:14px;border:1px solid #F0D5E6;box-shadow:0 6px 16px rgba(230,0,126,.06)}
.nv .bl.ac>h2{font-size:10.5px;padding:11px 16px;text-transform:uppercase;letter-spacing:.05em;color:#1B2433;justify-content:flex-start;gap:11px}
.nv .bl.ac{margin-bottom:8px}
.nv .bl.ac>h2:before{content:'';width:20px;height:20px;flex:none;background:var(--ic) center/contain no-repeat}
.nv .bl.ac>h2:after{margin-left:auto}
.nv .bl.ac.aberto>h2{color:#E6007E}
.nv .bt.p{background:linear-gradient(90deg,#F0148C,#E6007E);border-radius:999px;display:flex;align-items:center;justify-content:center;gap:10px;font-size:16px;padding:16px}
.nv .bt.p:before{content:'';width:26px;height:26px;background:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'><circle cx='9' cy='20' r='1.5'/><circle cx='18' cy='20' r='1.5'/><path d='M2 3h3l2.5 12h11l2-8H6'/></svg>") center/contain no-repeat}
.nv .bt.b:not(.p){background:#fff;border:2px solid #E6007E;color:#E6007E;border-radius:999px}
.nv h2[data-k=texto]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linecap='round'><path d='M5 5h14M12 5v14M9 19h6'/></svg>")}
.nv h2[data-k=tecido]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linejoin='round'><path d='M12 3l9 5-9 5-9-5z'/><path d='M3 13l9 5 9-5'/></svg>")}
.nv h2[data-k=cordocorpo]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linecap='round'><path d='M12 3a9 9 0 100 18c1.5 0 2-1 1.5-2s0-2.500 1.500-2.500H18a3 3 0 003-3C21 7 17 3 12 3z'/><circle cx='8' cy='11' r='1'/><circle cx='12' cy='7.500' r='1'/><circle cx='16' cy='10' r='1'/></svg>")}
.nv h2[data-k=fundo]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8'><rect x='4' y='4' width='16' height='16' rx='3'/></svg>")}
.nv h2[data-k=logo]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linejoin='round'><rect x='3' y='4' width='18' height='16' rx='2'/><circle cx='9' cy='10' r='1.800'/><path d='M21 17l-5-5-9 8'/></svg>")}
.nv h2[data-k=unidade]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linejoin='round'><path d='M12 21s7-6 7-11a7 7 0 10-14 0c0 5 7 11 7 11z'/><circle cx='12' cy='10' r='2.500'/></svg>")}
.nv h2[data-k=selo]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linecap='round'><path d='M4 7h16M4 12h16M4 17h16'/><circle cx='9' cy='7' r='2' fill='white'/><circle cx='15' cy='12' r='2' fill='white'/><circle cx='8' cy='17' r='2' fill='white'/></svg>")}
.nv h2[data-k=cordozper],.nv h2[data-k=cordaala],.nv h2[data-k=cordosdetalhes]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linecap='round'><path d='M12 3v18M9 6h6M9 10h6M9 14h6'/><rect x='9' y='17' width='6' height='4' rx='2'/></svg>")}
.nv h2[data-k=valorequantidade]{--ic:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23E6007E' stroke-width='1.8' stroke-linecap='round'><path d='M5 20V10M12 20V4M19 20v-7M3 20h18'/></svg>")}
@media(max-width:1100px){.nv .g{grid-template-columns:1fr}.nvl{flex-direction:row;position:static}.nvp{flex:1}.nvh-d{display:none}}.lin:has(#fcc){display:none!important}</style></head><body class="<?php echo 'novo' === $cfg['layout'] ? 'nv' : 'cl'; ?>"><?php echo function_exists( 'dcts_topo' ) ? dcts_topo( $cfg ) : ''; // phpcs:ignore ?><div class="w">
<h1><?php echo esc_html( $cfg['tit'] ); ?></h1><p class="sub">Escolha o tecido, as cores e coloque o logo da sua empresa. Veja como fica antes de pedir.</p>
<div class="g"><?php echo function_exists( 'dcts_lateral' ) ? dcts_lateral( $cfg ) : ''; // phpcs:ignore ?><div class="pv"><canvas id="cv" width="1000" height="1000" aria-label="Prévia da sacola"></canvas><p class="dica">Arraste o logo e o selo para onde quiser.</p></div>
<div>
<div class="bl"><h2>Tecido</h2><div class="op" id="tec">
<button type="button" class="tc" data-t="oxford"><b>Oxford</b><small>Estampa fosca</small></button>
<button type="button" class="tc on" data-t="nylon"><b>Nylon 300</b><small>Estampa com brilho</small></button></div></div>
<div class="bl"><h2>Texto</h2><textarea class="tx" id="tx" rows="2" maxlength="80" placeholder="Escreva aqui (opcional)"></textarea><div class="lin"><span>Fonte</span><select class="tx" id="txf"><option value="Arial Black,Arial,sans-serif">Moderna</option><option value="Georgia,serif">Clássica</option><option value="Brush Script MT,Segoe Script,cursive">Manuscrita</option></select></div><div class="lin"><span>Cor</span><input type="color" id="txc" value="#FF00A8"></div><div class="lin"><span>Tamanho</span><input type="range" id="txs" min="20" max="140" value="64"></div></div>
<?php if ( ! empty( $cfg['prods'] ) ) { ?><div class="bl"><h2>Produto</h2><div class="op" id="pdl" style="display:flex;flex-direction:column;gap:8px"></div></div><?php } ?>
<div class="bl"><h2><?php echo ! empty( $cfg['prods'] ) ? ( ( isset( $cfg['prod'] ) && 'camiseta' === $cfg['prod'] ) ? 'Cor da camiseta' : 'Cor da mochila' ) : 'Cor do corpo'; ?></h2><div class="op" id="cc"></div></div>
<?php if ( ! empty( $cfg['cor2'] ) ) { ?><div class="bl"><h2>Cor da camiseta</h2><div class="op" id="cc2"></div></div><?php } ?>
<div class="bl"><h2><?php echo esc_html( $cfg['rotAlca'] ); ?></h2><div class="op" id="ca"></div></div>
<?php if ( ! empty( $cfg['alca2'] ) ) { ?><div class="bl"><h2>Cor da alça</h2><div class="op" id="ch"></div></div><?php } ?>
<?php if ( ! empty( $cfg['prods'] ) && ! ( isset( $cfg['prod'] ) && 'mochila' === $cfg['prod'] && empty( $cfg['combo'] ) ) ) { ?><style>.bl:has(#fu){display:none!important}</style><?php } ?>
<div class="bl"><h2>Fundo</h2><div class="op" id="fu"></div>
<div class="lin"><label class="bt" for="imf">Enviar minha imagem</label><input id="imf" type="file" accept="image/*" hidden></div>
<div class="lin"><span>Ou use só uma cor</span><input type="color" id="fcc" value="#FFFFFF"><input class="tx" id="fch" maxlength="7" placeholder="#FFFFFF" spellcheck="false" style="width:110px;text-transform:uppercase"><button type="button" class="bt" id="fcn" style="padding:6px 10px">Sem cor</button></div></div>
<div class="bl"><h2>Logo</h2><div class="op" id="lg" style="margin-bottom:10px"></div><label class="bt" for="lgf">Enviar logo</label><input id="lgf" type="file" accept="image/*" hidden>
<div class="lin"><span>Tamanho</span><input type="range" id="lgs" min="40" max="520" value="260"></div></div>
<?php if ( ! empty( $cfg['cor2'] ) ) { ?><div class="bl"><h2>Logo no peito da camiseta</h2><div class="op" id="pl2" style="margin-bottom:10px"></div><label class="bt" for="pl2f">Enviar logo</label><input id="pl2f" type="file" accept="image/*" hidden><div class="lin"><span>Tamanho</span><input type="range" id="pls2" min="20" max="120" value="100"></div></div><?php } ?>
<div class="bl" id="blun"><h2>Unidade</h2><select class="tx" id="un"></select><div class="ck" id="unc"><label><input type="checkbox" data-c="ig" checked> Instagram</label><label><input type="checkbox" data-c="cid" checked> Cidade</label><label><input type="checkbox" data-c="tel" checked> Telefone</label></div><div class="lin"><span>Cor da letra</span><input type="color" id="unco" value="#1B2433"><button type="button" class="bt" id="unca" style="padding:6px 10px">Automática</button></div><p class="dica" style="margin:8px 0 0">Instagram em cima, cidade e telefone na linha de baixo. Arraste o bloco na arte para onde quiser.</p></div>
<div class="bl"><h2>Selo</h2><div class="op" id="se"></div>
<div class="lin"><span>Tamanho</span><input type="range" id="ses" min="40" max="400" value="150"></div></div>
<div class="bl"><h2>Valor e quantidade</h2><p id="inf" style="margin:0 0 12px;color:#5B6478;font-size:14px"></p><div class="q"><label>Quantidade <input type="number" id="qt" min="1" max="100000" value="100"></label><div><div id="vl">Sob consulta</div><small id="vt" style="color:#7A8296"></small></div></div></div>
<div class="bl"><?php if ( function_exists( 'dcprazo_html' ) ) { echo dcprazo_html( 0, 'margin:0 0 12px;' ); } ?><a class="bt p b" id="pd" href="#">Comprar</a><p style="margin:10px 0 0"><button type="button" class="bt b" id="dl">Baixar a arte (PNG)</button></p></div>
</div></div></div>
<script>
(function(){
var C=<?php echo $json; // phpcs:ignore ?>;
var cv=document.getElementById('cv'),ctx=cv.getContext('2d'),W=1000;
var S={c2:'#FFFFFF',lg2:null,tec:'nylon',cc:'#FFFFFF',ca:'#FFFFFF',ch:'#FFFFFF',fundo:null,logo:null,selo:null};
var photo,mb,ma,seloImgs=[],fundoImgs=[];
function L(u,cb){var i=new Image();i.crossOrigin='anonymous';i.onload=function(){cb(i);};var t=0;i.onerror=function(){if(t++<2){setTimeout(function(){i.src=u+(u.indexOf('?')>-1?'&':'?')+'r='+t;},500*t);}else{cb(null);}};i.src=u;return i;}
var off=document.createElement('canvas');off.width=off.height=W;var oc=off.getContext('2d');
function layer(mask,mx,my,paint){oc.globalCompositeOperation='source-over';oc.clearRect(0,0,W,W);paint(oc);oc.globalCompositeOperation='destination-in';oc.drawImage(mask,mx,my);oc.globalCompositeOperation='source-over';}
function cover(c,img,x,y,w,h){var r=Math.max(w/img.width,h/img.height),dw=img.width*r,dh=img.height*r;c.drawImage(img,x+(w-dw)/2,y+(h-dh)/2,dw,dh);}
function item(c,o){if(!o||!o.img){return;}var _a=C.ar&&(o===S.logo?C.ar[0]:(o===S.lg2?C.ar[1]:null));if(_a){var _ah=_a.h,_cy=_a.cy;if(o===S.logo&&C.prod==='mochila'&&typeof unitTxt==='function'&&unitTxt()){_ah=_a.h-50;_cy=_a.cy-25;}var _t=(_a.r||0)*Math.PI/180,_co=Math.cos(_t),_si=Math.sin(_t),_r=o.img.height/o.img.width;if(o.w>_a.w){o.w=_a.w;}if(o.w*_r>_ah){o.w=_ah/_r;}var _dx=o.x-_a.cx,_dy=o.y-_cy,_lx=_dx*_co+_dy*_si,_ly=-_dx*_si+_dy*_co,_mx=(_a.w-o.w)/2,_my=(_ah-o.w*_r)/2;_lx=Math.max(-_mx,Math.min(_mx,_lx));_ly=Math.max(-_my,Math.min(_my,_ly));o.x=_a.cx+_lx*_co-_ly*_si;o.y=_cy+_lx*_si+_ly*_co;}var r=o.w/o.img.width,a=(C.rot||0)*Math.PI/180;if(_a){a=(_a.r||0)*Math.PI/180;}c.save();c.translate(o.x,o.y);c.rotate(a);if(C.sk){c.transform(1,0,C.sk,1,0,0);}c.drawImage(o.img,-o.w/2,-o.img.height*r/2,o.w,o.img.height*r);c.restore();}
function suave(h){if(C.prod==='caneca'){return h;}var m=/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(h);if(!m){return h;}var v=[1,2,3].map(function(i){return parseInt(m[i],16);});if(Math.max.apply(null,v)>90){return h;}return 'rgb('+v.map(function(x){return Math.round(x+(255-x)*0.2);}).join(',')+')';}
S.txt=null;S.uni=null;S.uc={ig:true,cid:true,tel:true};S.ub={x:C.ux||C.lx,y:C.uy||C.ly+150,c:null,w:0,h:0};
function lum(h){var m=/^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(h||'');if(!m){return 1;}return (0.299*parseInt(m[1],16)+0.587*parseInt(m[2],16)+0.114*parseInt(m[3],16))/255;}
function unitTxt(){var u=S.uni;if(!u){return '';}var p=[];if(S.uc.nome&&u.nome){p.push(u.nome);}if(S.uc.ig&&u.ig){p.push(u.ig);}if(S.uc.tel&&u.tel){p.push(u.tel);}if(S.uc.end&&u.end){p.push(u.end);}return p.join('  •  ');}
function rotc(c,x,y,fn,ang){c.save();c.translate(x,y);c.rotate((ang===undefined?(C.rot||0):ang)*Math.PI/180);if(C.sk){c.transform(1,0,C.sk,1,0,0);}fn();c.restore();}
function txt(c,o){if(!o||!o.t){return;}rotc(c,o.x,o.y,function(){var s=o.s,ls=o.t.split('\n'),mx=0;c.font='800 '+s+'px '+o.f;ls.forEach(function(l){mx=Math.max(mx,c.measureText(l).width);});if(mx>mb.width*0.85){s=s*mb.width*0.85/mx;}c.font='800 '+s+'px '+o.f;c.textAlign='center';c.textBaseline='middle';c.fillStyle=o.c;var lh=s*1.15;o.w=0;ls.forEach(function(l,i){o.w=Math.max(o.w,c.measureText(l).width);c.fillText(l,0,(i-(ls.length-1)/2)*lh);});o.h=lh*ls.length;});}
function imgLum(im){if(im._al!==undefined){return im._al;}var k=document.createElement('canvas');k.width=k.height=16;var x=k.getContext('2d');try{x.drawImage(im,0,0,16,16);var d=x.getImageData(0,0,16,16).data,s=0;for(var i=0;i<d.length;i+=4){s+=(0.299*d[i]+0.587*d[i+1]+0.114*d[i+2])/255;}im._al=s/(d.length/4);}catch(e){im._al=0.6;}return im._al;}
function baseLum(){var l=lum(S.cc);if(S.fundo){l=l*imgLum(S.fundo);}return l;}
function fmtTel(t){var d=String(t||'').replace(/\D/g,'');if(d.length>11&&d.indexOf('55')===0){d=d.slice(2);}if(d.length===11){return d.slice(0,2)+' - '+d.slice(2,7)+'-'+d.slice(7);}if(d.length===10){return d.slice(0,2)+' - '+d.slice(2,6)+'-'+d.slice(6);}return String(t||'');}
function linha(c){var u=S.uni;S.ub.w=0;if(!u){return;}var ig=S.uc.ig&&u.ig,cid=S.uc.cid&&u.cid,tel=S.uc.tel&&u.tel?fmtTel(u.tel):'';if(!ig&&!cid&&!tel){return;}
 var s=C.us||36,s2=s*0.58,cor=S.ub.c||(baseLum()>0.55?'#1B2433':'#FFFFFF'),F='system-ui,Arial,sans-serif';
 rotc(c,S.ub.x,S.ub.y,function(){c.fillStyle=cor;c.strokeStyle=cor;c.textBaseline='middle';
  var ic=s*1.05,gap=s*0.28;c.font='500 '+s+'px '+F;var w1=ig?ic+gap+c.measureText(ig).width:0;
  c.font='700 '+s2+'px '+F;var wl=cid?c.measureText(cid).width:0,wr=tel?c.measureText(tel).width:0,both=cid&&tel,gp=s2*0.7,w2=both?wl+wr+gp:Math.max(wl,wr);if(ig&&w1>0&&(cid||tel)){var f0=w1/(both?(wl+wr+gp):Math.max(wl,wr)),s3=Math.min(s*0.8,s2*f0),r3=s3/s2;s2=s3;wl*=r3;wr*=r3;gp*=r3;w2=w1;}var WW=Math.max(w1,w2);
  var mw=C.uw||mb.width*0.85,k=Math.min(1,mw/Math.max(w1,w2,1));S.ub.w=Math.max(w1,w2)*k+20;S.ub.h=((ig?s*1.2:0)+s*1.1)*k+16;c.scale(k,k);
  if(ig){var x0=-WW/2,y1=-ic/2,lw=Math.max(2,s*0.09),r=ic*0.3;c.lineWidth=lw;c.beginPath();c.moveTo(x0+r,y1+lw/2);c.lineTo(x0+ic-r,y1+lw/2);c.quadraticCurveTo(x0+ic-lw/2,y1+lw/2,x0+ic-lw/2,y1+r);c.lineTo(x0+ic-lw/2,y1+ic-r);c.quadraticCurveTo(x0+ic-lw/2,y1+ic-lw/2,x0+ic-r,y1+ic-lw/2);c.lineTo(x0+r,y1+ic-lw/2);c.quadraticCurveTo(x0+lw/2,y1+ic-lw/2,x0+lw/2,y1+ic-r);c.lineTo(x0+lw/2,y1+r);c.quadraticCurveTo(x0+lw/2,y1+lw/2,x0+r,y1+lw/2);c.stroke();c.beginPath();c.arc(x0+ic/2,y1+ic/2,ic*0.22,0,Math.PI*2);c.stroke();c.beginPath();c.arc(x0+ic*0.76,y1+ic*0.24,lw*0.7,0,Math.PI*2);c.fill();c.font='500 '+s+'px '+F;c.textAlign='left';c.fillText(ig,x0+ic+gap,0);}
  if(cid||tel){var y2=ig?s*0.98:0;c.font='700 '+s2+'px '+F;if(both){c.textAlign='left';c.fillText(cid,-WW/2,y2);c.textAlign='right';c.fillText(tel,WW/2,y2);}else{c.textAlign='left';c.fillText(cid||tel,-WW/2,y2);}}
 },C.urot);}
function linhaOld(c){var t=unitTxt();if(!t){return;}var lg=S.logo,x=lg?lg.x:C.lx,y=lg?lg.y+lg.img.height*lg.w/lg.img.width/2+34:C.ly+70,s=Math.max(16,Math.min(30,(lg?lg.w:260)*0.085)),cor=lum(S.cc)>0.55?'#1B2433':'#FFFFFF';rotc(c,x,y,function(){c.font='700 '+s+'px system-ui,Arial,sans-serif';c.textAlign='center';c.textBaseline='middle';c.fillStyle=cor;var mw=mb.width*0.85,w=c.measureText(t).width;if(w>mw){s=s*mw/w;c.font='700 '+s+'px system-ui,Arial,sans-serif';}c.fillText(t,0,0);});}
/* Zíper do estojo: efeito "Subtrair" do Corel com transparência 23 (77% de força): tira da foto o complemento da cor e a textura dos dentes continua aparecendo. */
function cd(h){if(C.prod!=='bolsinha'||['#111111','#FF00A8','#1F3A6E'].indexOf(String(h).toUpperCase())<0){return h;}var m=/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(h),v=[1,2,3].map(function(i){return parseInt(m[i],16);});return '#'+v.map(function(x){return ('0'+Math.round(x+(255-x)*0.3).toString(16)).slice(-2);}).join('');} /* cordão do porta-moedas: preto, pink e azul-marinho 30% mais suaves */
function pk(h){return String(h).toUpperCase()==='#FF00A8'?'#FF73CF':h;} /* pink 45% mais suave no zíper e na alça */
function inv(h){var m=/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(h);if(!m){return '#000000';}var v=[1,2,3].map(function(i){return parseInt(m[i],16);});if(Math.max.apply(null,v)<=90){v=v.map(function(x){return Math.round(x+(255-x)*0.2);});}return 'rgb('+v.map(function(x){return 255-x;}).join(',')+')';}
function subtrai(A,M,kk,fl){M=M||ma;var x=A.x,y=A.y,w=M.width,h=M.height,k=kk||0.9;var b=ctx.getImageData(x,y,w,h),l=oc.getImageData(x,y,w,h),d=b.data,s=l.data;for(var i=0;i<d.length;i+=4){var a=s[i+3]/255*k;if(a>0){if(true){var g=0.299*d[i]+0.587*d[i+1]+0.114*d[i+2];d[i]=g+(d[i]-g)*0.25;d[i+1]=g+(d[i+1]-g)*0.25;d[i+2]=g+(d[i+2]-g)*0.25;}if(fl){var fa=fl*s[i+3]/255;d[i]+=(255-d[i])*fa;d[i+1]+=(255-d[i+1])*fa;d[i+2]+=(255-d[i+2])*fa;}d[i]=Math.max(0,d[i]-s[i]*a);d[i+1]=Math.max(0,d[i+1]-s[i+1]*a);d[i+2]=Math.max(0,d[i+2]-s[i+2]*a);}}ctx.putImageData(b,x,y);}
function draw(){
 ctx.clearRect(0,0,W,W);ctx.drawImage(photo,0,0,W,W);
 var B=C.corpo,A=C.alca;
 var pb=function(c){c.fillStyle=suave(S.cc);c.fillRect(0,0,W,W);if(S.fundo){if(C.rot){var gx=B.x+mb.width/2,gy=B.y+mb.height/2;c.save();c.translate(gx,gy);c.rotate(C.rot*Math.PI/180);c.translate(-gx,-gy);cover(c,S.fundo,B.x-mb.width*.08,B.y-mb.height*.08,mb.width*1.16,mb.height*1.16);c.restore();}else{cover(c,S.fundo,B.x,B.y,mb.width,mb.height);}}if(S.fundoCor&&!S.fundo){c.fillStyle=S.fundoCor;c.fillRect(0,0,W,W);}item(c,S.selo);item(c,S.logo);linha(c);txt(c,S.txt);};var wk=(C.prod==='necessaire')?Math.max(0,(lum(S.cc)-0.8)/0.2):0;
 if(wk>0){layer(mb,B.x,B.y,function(c){c.fillStyle='#808080';c.fillRect(0,0,W,W);});ctx.globalCompositeOperation='saturation';ctx.globalAlpha=wk;ctx.drawImage(off,0,0);layer(mb,B.x,B.y,function(c){c.fillStyle='#FFFFFF';c.fillRect(0,0,W,W);});ctx.globalCompositeOperation='source-over';ctx.globalAlpha=0.3*wk;ctx.drawImage(off,0,0);ctx.globalAlpha=1;}
 layer(mb,B.x,B.y,pb);
 ctx.globalCompositeOperation='multiply';ctx.drawImage(off,0,0);
 if(C.viva){ctx.globalAlpha=C.viva;ctx.drawImage(off,0,0);ctx.globalAlpha=1;}
  mx.forEach(function(e){layer(e.img,e.x,e.y,pb);ctx.globalCompositeOperation='source-over';ctx.globalAlpha=e.a+(1-e.a)*0.65*wk;ctx.drawImage(off,0,0);ctx.globalAlpha=1;ctx.globalCompositeOperation='multiply';});
 bd.forEach(function(e){oc.globalCompositeOperation='source-over';oc.clearRect(0,0,W,W);oc.drawImage(e.img,e.x,e.y);oc.globalCompositeOperation='destination-out';oc.drawImage(e.img,e.x+e.dx,e.y+e.dy);oc.globalCompositeOperation='source-in';oc.fillStyle='#000';oc.fillRect(0,0,W,W);oc.globalCompositeOperation='source-over';ctx.save();try{ctx.filter='blur('+(e.b||1.2)+'px)';}catch(x){}ctx.globalAlpha=e.a;ctx.drawImage(off,0,0);ctx.restore();ctx.globalCompositeOperation='multiply';});
 sh.forEach(function(e){layer(e.img,e.x,e.y,function(c){var f='#000';if(e.g){f=c.createLinearGradient(e.x,0,e.x+e.img.width,0);f.addColorStop(0,'rgba(0,0,0,'+e.g[0]+')');f.addColorStop(1,'rgba(0,0,0,'+e.g[1]+')');}c.fillStyle=f;c.fillRect(0,0,W,W);if(e.ft){var d=c.createLinearGradient(0,e.y,0,e.y+e.ft);d.addColorStop(0,'rgba(0,0,0,1)');d.addColorStop(1,'rgba(0,0,0,0)');c.globalCompositeOperation='destination-out';c.fillStyle=d;c.fillRect(0,e.y,W,e.ft);c.globalCompositeOperation='source-over';}});ctx.globalAlpha=e.a*(1-0.5*wk);ctx.drawImage(off,0,0);ctx.globalAlpha=1;});
 var SUB=((C.prod==='estojo'||C.prod==='necessaire')&&C.layout==='novo');
 if(m2){ctx.globalCompositeOperation='source-over';layer(m2,C.alca2.x,C.alca2.y,function(c){c.drawImage(photo,0,0,W,W);});ctx.drawImage(off,0,0);layer(m2,C.alca2.x,C.alca2.y,function(c){c.fillStyle=inv(pk(S.ch));c.fillRect(0,0,W,W);});ctx.globalCompositeOperation='source-over';subtrai(C.alca2,m2,0.9,0.7);}
 layer(ma,A.x,A.y,function(c){c.fillStyle=SUB?inv(String(S.ca).toUpperCase()==='#1F3A6E'?'#6B7D9F':(C.prod==='necessaire'&&String(S.ca).toUpperCase()==='#111111'?'#353535':pk(S.ca))):(C.viva?suave(cd(S.ca)):S.ca);c.fillRect(0,0,W,W);});
 if(C.viva&&C.prod!=='estojo'){for(var k=0;k<3;k++){oc.drawImage(off,0,0);}}
 if(SUB){ctx.globalCompositeOperation='source-over';subtrai(A);}else{
 ctx.drawImage(off,0,0);ctx.globalAlpha=C.viva?Math.min(1,C.viva):.3;ctx.drawImage(off,0,0);ctx.globalAlpha=1;ctx.globalCompositeOperation='source-over';}
 if(S.tec==='oxford'){
  layer(mb,B.x,B.y,function(c){var g=c.createLinearGradient(B.x,B.y,B.x+mb.width,B.y+mb.height);g.addColorStop(0,'rgba(255,255,255,0)');g.addColorStop(.35,'rgba(255,255,255,.55)');g.addColorStop(.5,'rgba(255,255,255,0)');g.addColorStop(.75,'rgba(255,255,255,.3)');g.addColorStop(1,'rgba(255,255,255,0)');c.fillStyle=g;c.fillRect(B.x,B.y,mb.width,mb.height);});
  ctx.globalCompositeOperation='screen';ctx.globalAlpha=(C.brilho||.55);ctx.drawImage(off,0,0);ctx.globalAlpha=1;ctx.globalCompositeOperation='source-over';
 }
 if(C.cor2){/* camiseta da foto da mochila: so a cor do corpo, presa na mascara */
  if(!window._c2){if(!window._c2l){window._c2l=1;var i2=new Image();i2.onload=function(){var k2=document.createElement('canvas');k2.width=C.cor2.w;k2.height=C.cor2.h;k2.getContext('2d').drawImage(i2,0,0,C.cor2.w,C.cor2.h);window._c2=k2;draw();};i2.src=C.cor2.m;}}
  else{layer(window._c2,C.cor2.x,C.cor2.y,function(c){c.fillStyle=S.c2;c.fillRect(0,0,W,W);});ctx.globalCompositeOperation='multiply';ctx.globalAlpha=1;ctx.drawImage(off,0,0);ctx.globalAlpha=0.35;ctx.drawImage(off,0,0);ctx.globalAlpha=1;ctx.globalCompositeOperation='source-over';if(S.lg2){layer(window._c2,C.cor2.x,C.cor2.y,function(c){item(c,S.lg2);});ctx.globalAlpha=0.94;ctx.drawImage(off,0,0);ctx.globalAlpha=1;}}
 }
 if(C.prod==='mochila'&&(C.combo||!S.fundo)&&(!C.cor2||window._c2)){(function(){var X0=140,Y0=(C.combo?400:100),WW=W-X0,HH=W-Y0;if(!window._pl){var pc=document.createElement('canvas');pc.width=W;pc.height=W;var px=pc.getContext('2d');px.drawImage(photo,0,0,W,W);var pd=px.getImageData(0,0,W,W).data,pl0=new Float32Array(W*W);for(var i=0;i<W*W;i++){pl0[i]=(0.299*pd[i*4]+0.587*pd[i*4+1]+0.114*pd[i*4+2])/255;}window._pl=pl0;}var pl=window._pl,base=ctx.getImageData(X0,Y0,WW,HH),bd=base.data;window._lr=window._lr||[];(C.cor2?[0,1]:[0]).forEach(function(k){ctx.globalCompositeOperation='source-over';ctx.globalAlpha=1;if(k===0){layer(mb,B.x,B.y,pb);}else{layer(window._c2,C.cor2.x,C.cor2.y,function(c){c.fillStyle=S.c2;c.fillRect(0,0,W,W);item(c,S.lg2);});}var od=oc.getImageData(X0,Y0,WW,HH).data,lr=window._lr;if(!lr[k]){var hs=new Uint32Array(257),n=0,x,y,j;for(y=0;y<HH;y++){for(x=0;x<WW;x++){j=(y*WW+x)*4;if(od[j+3]>240){hs[Math.min(256,Math.round(pl[(y+Y0)*W+x+X0]*255))]++;n++;}}}var acc=0,t=n*0.92,v=255;for(var q=0;q<257;q++){acc+=hs[q];if(acc>=t){v=q;break;}}lr[k]=Math.max(0.3,v/255);}var L=lr[k];for(var y2=0;y2<HH;y2++){for(var x2=0;x2<WW;x2++){var j2=(y2*WW+x2)*4,a=C.combo?od[j2+3]/255:Math.min(1,od[j2+3]/255*2.2);if(a<=0){continue;}var s=pl[(y2+Y0)*W+x2+X0]/L;var ed=0,dd=[8,12,20];for(var q=0;q<3&&!C.combo;q++){var o1=dd[q],o2=dd[q]*WW;if(od[j2-o1+3]<128||od[j2+o1+3]<128||od[j2-o2+3]<128||od[j2+o2+3]<128){ed=1;break;}}if(ed){s=Math.max(s,0.92);}var sh=0.22+0.78*Math.pow(Math.min(1.12,s),1.5),hl=Math.max(0,s-0.9)*255*0.5;for(var c2=0;c2<3;c2++){var ar=od[j2+c2],vv=ar*sh+hl*(1-0.6*ar/255);bd[j2+c2]=bd[j2+c2]*(1-a)+Math.min(255,vv)*a;}}}});ctx.putImageData(base,X0,Y0);ctx.globalCompositeOperation='source-over';ctx.globalAlpha=1;})();}
if(C.prod==='caneca'){/* Subtrair 7 do Corel (opacidade 93%): foto menos o inverso da arte, so o brilho e a sombra da ceramica passam */
  if(!window._mbs){var bc=document.createElement('canvas');bc.width=bc.height=W;var bx=bc.getContext('2d');try{bx.filter='blur(1.6px)';}catch(x){}bx.drawImage(mb,B.x,B.y);window._mbs=bc;} /* borda lisa: mascara com antialias e desfoque leve */
  layer(window._mbs,0,0,function(c){c.drawImage(photo,0,0,W,W);});ctx.globalCompositeOperation='source-over';ctx.globalAlpha=1;ctx.drawImage(off,0,0);layer(window._mbs,0,0,pb);
  var X0=Math.max(0,Math.floor(B.x)),Y0=Math.max(0,Math.floor(B.y)),WW=Math.min(W-X0,mb.width+2),HH=Math.min(W-Y0,mb.height+2),bi=ctx.getImageData(X0,Y0,WW,HH),ai=oc.getImageData(X0,Y0,WW,HH),dd=bi.data,ss=ai.data;
  if(!window._cpd||window._cpd.length!==dd.length){var kc=document.createElement('canvas');kc.width=kc.height=W;var kk=kc.getContext('2d');kk.drawImage(photo,0,0,W,W);window._cpd=kk.getImageData(X0,Y0,WW,HH).data;}var pd=window._cpd;
  for(var q=0;q<dd.length;q+=4){var aa=ss[q+3]/255;if(aa>0){var LL=(0.299*pd[q]+0.587*pd[q+1]+0.114*pd[q+2])/255,SH=0.3+0.7*Math.min(1,LL/0.94),AL=(0.299*ss[q]+0.587*ss[q+1]+0.114*ss[q+2])/255,px=((q/4)%WW)+X0-B.x,DK=Math.max(0,1-AL/0.4),ST=(Math.exp(-Math.pow((px-mb.width*0.8)/(mb.width*0.05),2))*(0.16+0.129*DK)+Math.exp(-Math.pow((px-mb.width*0.24)/(mb.width*0.035),2))*0.255*DK)*255,SP=(Math.max(0,LL-0.84)/0.16*(0.2+0.3*DK)*255+ST)*(1-0.8*AL);for(var z=0;z<3;z++){var v=Math.min(255,ss[q+z]*SH+SP);dd[q+z]=dd[q+z]*(1-aa)+v*aa;}}}
  ctx.putImageData(bi,X0,Y0);ctx.globalCompositeOperation='source-over';}
 if(C.tampas&&C.tampa&&S.ca){(function(){var T=C.tampa;if(!window._kt){if(!T._l){T._l=1;var im=new Image();im.onload=function(){window._kt=im;draw();};im.src=T.m;}return;}
  var w=T.w,h=T.h,k=(photo.naturalWidth||W)/W,pc=document.createElement('canvas');pc.width=w;pc.height=h;var pg=pc.getContext('2d',{willReadFrequently:true});pg.drawImage(photo,T.x*k,T.y*k,w*k,h*k,0,0,w,h);var pd=pg.getImageData(0,0,w,h),d=pd.data,mc=document.createElement('canvas');mc.width=w;mc.height=h;var mg=mc.getContext('2d',{willReadFrequently:true});mg.drawImage(window._kt,0,0,w,h);var md=mg.getImageData(0,0,w,h).data,hs=[],i;
  for(i=0;i<d.length;i+=4){if(md[i+3]>128){hs.push(.299*d[i]+.587*d[i+1]+.114*d[i+2]);}}hs.sort(function(a,b){return a-b;});var p95=Math.max(40,hs[Math.floor(hs.length*.95)]||40),m=/^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(S.ca);if(!m){return;}var tr=parseInt(m[1],16),tg=parseInt(m[2],16),tb=parseInt(m[3],16);if(String(S.ca).toUpperCase()==='#111111'){tr=tg=tb=Math.round(17+(255-17)*0.15);}/* preto da tampa 15% mais suave */
  for(i=0;i<d.length;i+=4){var a=md[i+3]/255;if(a<=0){d[i+3]=0;continue;}var L=.299*d[i]+.587*d[i+1]+.114*d[i+2],f=.5+.5*Math.min(1,L/p95);d[i]=Math.max(10*f,tr*f);d[i+1]=Math.max(10*f,tg*f);d[i+2]=Math.max(10*f,tb*f);d[i+3]=Math.round(255*a);}
  pg.putImageData(pd,0,0);ctx.save();ctx.globalCompositeOperation='source-over';ctx.drawImage(pc,T.x,T.y);ctx.restore();})();}
 if(C.kitx&&((S.logo&&S.logo.img)||S.kxl)){(function(){var KX=window._kx=window._kx||[];C.kitx.forEach(function(E,i){if(!KX[i]){if(!E._l){E._l=1;var im=new Image();im.onload=function(){KX[i]=im;draw();};im.src=E.m;}return;}
  var L=S.kxl?S.kxl[E.k]:(S.logo&&S.logo.img);if(!L){return;}
  if(E.lk!==L){E.lk=L;E.lum=.5;try{var c1=document.createElement('canvas');c1.width=c1.height=48;var g1=c1.getContext('2d');g1.drawImage(L,0,0,48,48);var d1=g1.getImageData(0,0,48,48).data,s1=0,n1=0;for(var j=0;j<d1.length;j+=4){if(d1[j+3]>100){s1+=.299*d1[j]+.587*d1[j+1]+.114*d1[j+2];n1++;}}if(n1){E.lum=s1/n1/255;}}catch(e){}}
  var w=Math.round(E.w),h=Math.round(E.h),o2=document.createElement('canvas');o2.width=w;o2.height=h;var g=o2.getContext('2d');g.imageSmoothingQuality='high';var lw=L.naturalWidth||L.width,lh=L.naturalHeight||L.height,r=Math.min(w*E.fit/lw,h*E.fit/lh);g.save();g.translate(w/2,h/2);g.rotate((E.rot||0)*Math.PI/180);g.drawImage(L,-lw*r/2,-lh*r/2,lw*r,lh*r);g.restore();
  var tom=(E.modo!=='esc'&&E.lum>.72)?'#0B2A5B':((E.modo==='esc'&&E.lum<.22)?'#F2F4F8':'');if(tom){g.globalCompositeOperation='source-in';g.fillStyle=tom;g.fillRect(0,0,w,h);}
  g.globalCompositeOperation='destination-in';g.drawImage(KX[i],0,0,w,h);ctx.save();if(E.modo==='esc'){ctx.globalAlpha=.95;}else{ctx.globalCompositeOperation='multiply';}ctx.drawImage(o2,E.x,E.y);ctx.restore();});})();}
 if(window.dcSelTxt){window.dcSelTxt();}
}
/* ---- controles ---- */
var CORES=['#FFFFFF','#F1E6D2','#111111','#1F3A6E','#C62828','#FF00A8','#2E7D32','#F5B400','#00A3E0'];
function sw(box,key,lista,livre){(lista||CORES).forEach(function(c){var b=document.createElement('button');b.type='button';b.className='sw'+(S[key]===c?' on':'');b.style.background=c;b.setAttribute('aria-label',c);b.onclick=function(){S[key]=c;t.value=c.toUpperCase();i.value=c.toLowerCase();mark(box,b);draw();};box.appendChild(b);});
 var i=document.createElement('input');i.type='color';i.value='#FFFFFF';var t=document.createElement('input');t.type='text';t.maxLength=7;t.value='#FFFFFF';t.placeholder='#000000';t.setAttribute('aria-label','Cor em hexadecimal');t.style.cssText='width:92px;padding:8px 10px;border:2px solid #E3E6EE;border-radius:10px;font:inherit;text-transform:uppercase';
 i.oninput=function(){S[key]=i.value;t.value=i.value.toUpperCase();mark(box,null);draw();};
 t.oninput=function(){var v=t.value.trim();if(v.charAt(0)!=='#'){v='#'+v;}if(/^#[0-9a-fA-F]{6}$/.test(v)){S[key]=v;i.value=v.toLowerCase();mark(box,null);draw();}};
 if(livre!==false){box.appendChild(i);box.appendChild(t);}}
function mark(box,b){[].forEach.call(box.querySelectorAll('.sw'),function(x){x.classList.toggle('on',x===b);});}
sw(document.getElementById('cc'),'cc');if(C.cor2){sw(document.getElementById('cc2'),'c2',CORES.map(function(c){return c==='#F1E6D2'?'#FFC72C':(c==='#C62828'?'#FF0000':c);}));}if(C.alca2){sw(document.getElementById('ch'),'ch');}
if(C.prod==='sacola'){sw(document.getElementById('ca'),'ca');}else if(C.kitx){S.ca=null;sw(document.getElementById('ca'),'ca',(C.tampas||[]).map(function(t){return t.h;}),false);}else if(C.prod==='mochila'&&!C.combo){S.ca='#FFFFFF';sw(document.getElementById('ca'),'ca');}else{S.ca='#111111';sw(document.getElementById('ca'),'ca',['#111111','#1F3A6E','#F8A5C2','#FF00A8','#F5B400','#FF8A00'],false);}
[].forEach.call(document.querySelectorAll('#tec .tc'),function(b){b.onclick=function(){S.tec=b.getAttribute('data-t');[].forEach.call(document.querySelectorAll('#tec .tc'),function(x){x.classList.toggle('on',x===b);});draw();preco();};});
function nada(box,fn){var b=document.createElement('button');b.type='button';b.className='th nada on';b.textContent='Nenhum';b.onclick=function(){fn();mk(box,b);};box.appendChild(b);return b;}
function mk(box,b){[].forEach.call(box.querySelectorAll('.th'),function(x){x.classList.toggle('on',x===b);});}
var fu=document.getElementById('fu');nada(fu,function(){S.fundo=null;draw();});
C.fundos.forEach(function(f,i){var b=document.createElement('button');b.type='button';b.className='th';b.title=f.n;b.style.backgroundImage='url('+f.t+')';b.onclick=function(){if(fundoImgs[i]){S.fundo=fundoImgs[i];mk(fu,b);draw();}else{L(f.u,function(im){fundoImgs[i]=im;if(im){S.fundo=im;mk(fu,b);draw();}});}};fu.appendChild(b);});
document.getElementById('imf').onchange=function(e){file(e,function(im){S.fundo=im;mk(fu,null);draw();});};
var fcc=document.getElementById('fcc'),fch=document.getElementById('fch');function setFc(v){v=String(v).trim();if(v&&v.charAt(0)!=='#'){v='#'+v;}if(/^#[0-9a-fA-F]{6}$/.test(v)){S.fundoCor=v;S.fundo=null;mk(fu,null);fcc.value=v.toLowerCase();fch.value=v.toUpperCase();draw();}}fcc.oninput=function(){setFc(fcc.value);};fch.oninput=function(){setFc(fch.value);};document.getElementById('fcn').onclick=function(){S.fundoCor=null;fch.value='';draw();};var se=document.getElementById('se');nada(se,function(){S.selo=null;draw();});
C.selos.forEach(function(s,i){var b=document.createElement('button');b.type='button';b.className='th ths';b.title=s.n;b.style.backgroundImage='url('+s.u+')';b.onclick=function(){var go=function(im){var w=+document.getElementById('ses').value;S.selo={img:im,x:S.selo?S.selo.x:C.sx,y:S.selo?S.selo.y:C.sy,w:w};mk(se,b);draw();};if(seloImgs[i]){go(seloImgs[i]);}else{L(s.u,function(im){seloImgs[i]=im;if(im){go(im);}});}};se.appendChild(b);});
function file(e,cb){var f=e.target.files&&e.target.files[0];if(!f){return;}var r=new FileReader();r.onload=function(){var i=new Image();i.onload=function(){cb(i);};i.src=r.result;};r.readAsDataURL(f);}
document.getElementById('lgf').onchange=function(e){file(e,function(im){S.logo={img:im,x:C.lx,y:C.ly,w:+document.getElementById('lgs').value};draw();});};
var lg=document.getElementById('lg');
(C.logos||[]).forEach(function(l){var b=document.createElement('button');b.type='button';b.className='th ths';b.title=l.n;b.style.backgroundImage='url('+l.u+')';if(l.k==='branco'||l.k==='vb'){b.style.backgroundColor='#8A90A0';}if(l.k==='ce'||l.k==='ve'){b.style.backgroundColor='#2B3345';}
 b.onclick=function(){L(l.u,function(im){if(!im){return;}S.logo={img:im,x:S.logo?S.logo.x:C.lx,y:S.logo?S.logo.y:C.ly,w:+document.getElementById('lgs').value};[].forEach.call(lg.querySelectorAll('.th'),function(x){x.classList.toggle('on',x===b);});draw();});};lg.appendChild(b);});
if(!(C.logos||[]).length){lg.style.display='none';}
if(C.ls){document.getElementById('lgs').value=C.ls;}
if(C.kitx&&(C.logos||[]).length){(function(){var PC='pasta',SEL={pasta:-1,sq:-1,bl:-1},nm={pasta:'Pasta',sq:'Garrafa',bl:'Bloco'},bar=document.createElement('div'),st=document.createElement('style');st.textContent='.kxt{display:flex;gap:8px;margin:0 0 10px}.kxt button{border:2px solid #E1E4EA;background:#fff;color:#344054;border-radius:999px;padding:7px 16px;font-size:13px;font-weight:800;cursor:pointer}.kxt button.on{background:#0B2A5B;color:#fff;border-color:#0B2A5B}';document.head.appendChild(st);bar.className='kxt';S.kxl={};
 ['pasta','sq','bl'].forEach(function(k){var b=document.createElement('button');b.type='button';b.textContent=nm[k];if(k==='pasta'){b.className='on';}b.onclick=function(){PC=k;[].forEach.call(bar.children,function(x){x.classList.toggle('on',x===b);});mark();};bar.appendChild(b);});
 lg.parentNode.insertBefore(bar,lg);function mark(){[].forEach.call(lg.children,function(x,i){x.classList.toggle('on',i===SEL[PC]);});}
 lg.addEventListener('click',function(e){var b=e.target.closest?e.target.closest('.th'):null;if(!b||b.parentNode!==lg){return;}var i=[].indexOf.call(lg.children,b),k=PC;if(k==='pasta'){SEL.pasta=i;return;}e.stopImmediatePropagation();e.preventDefault();var l=C.logos[i];if(!l){return;}if(SEL[k]===i){SEL[k]=-1;S.kxl[k]=null;mark();draw();return;}SEL[k]=i;L(l.u,function(im){if(im&&PC===k){S.kxl[k]=im;mark();draw();}else if(im){S.kxl[k]=im;draw();}});mark();},true);})();}
document.getElementById('lgs').oninput=function(){if(S.logo){S.logo.w=+this.value;draw();}};
if(C.cor2){var pls2=document.getElementById('pls2'),pl2=document.getElementById('pl2');pls2.value=100;var ar1=C.ar[1],c2c=function(im){S.lg2={img:im,x:S.lg2?S.lg2.x:ar1.cx,y:S.lg2?S.lg2.y:ar1.cy,w:+pls2.value};draw();};document.getElementById('pl2f').onchange=function(e){file(e,c2c);};pls2.oninput=function(){if(S.lg2){S.lg2.w=+this.value;draw();}};(C.logos||[]).forEach(function(l){var b=document.createElement('button');b.type='button';b.className='th ths';b.title=l.n;b.style.backgroundImage='url('+l.u+')';if(l.k==='branco'||l.k==='vb'){b.style.backgroundColor='#8A90A0';}if(l.k==='ce'||l.k==='ve'){b.style.backgroundColor='#2B3345';}b.onclick=function(){L(l.u,function(im){if(im){c2c(im);[].forEach.call(pl2.querySelectorAll('.th'),function(x){x.classList.toggle('on',x===b);});}});};pl2.appendChild(b);});if(!(C.logos||[]).length){pl2.style.display='none';}}
document.getElementById('ses').oninput=function(){if(S.selo){S.selo.w=+this.value;draw();}};
document.getElementById('unco').oninput=function(){S.ub.c=this.value;draw();};document.getElementById('unca').onclick=function(){S.ub.c=null;draw();};
/* arrastar logo, selo, texto e dados da unidade */
var drag=null;
function pos(e){var r=cv.getBoundingClientRect();return{x:(e.clientX-r.left)*W/r.width,y:(e.clientY-r.top)*W/r.height};}
function hit(o,p){if(!o){return false;}var h=o.img?o.img.height*o.w/o.img.width:(o.h||0);return Math.abs(p.x-o.x)<=o.w/2&&Math.abs(p.y-o.y)<=h/2;}
cv.addEventListener('pointerdown',function(e){var p=pos(e),o=hit(S.txt,p)?S.txt:(hit(S.ub,p)?S.ub:hit(S.logo,p)?S.logo:(hit(S.lg2,p)?S.lg2:(hit(S.selo,p)?S.selo:null)));if(o){drag={o:o,dx:o.x-p.x,dy:o.y-p.y};cv.setPointerCapture(e.pointerId);cv.style.cursor='grabbing';}});
cv.addEventListener('pointermove',function(e){if(!drag){return;}var p=pos(e);drag.o.x=p.x+drag.dx;drag.o.y=p.y+drag.dy;draw();});
function fim(){drag=null;cv.style.cursor='grab';}cv.addEventListener('pointerup',fim);cv.addEventListener('pointercancel',fim);
/* valor */
function preco(){var q=Math.max(C.min||1,+document.getElementById('qt').value||1),t=C.precos[S.tec]||{},k=Object.keys(t).map(Number).sort(function(a,b){return a-b;}),v=null;
 var at=0;k.forEach(function(m){if(q>=m){v=t[m];at=m;}});[].forEach.call(document.querySelectorAll('.esq'),function(b){var on=+b.getAttribute('data-q')===at;b.style.borderColor=on?'#E6007E':'#F0D5E6';b.style.background=on?'#FFF2FB':'#fff';});
 var vl=document.getElementById('vl'),vt=document.getElementById('vt'),kv=document.getElementById('kitv');if(kv&&v!==null){kv.textContent=v.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});}
 if(v===null){vl.textContent='Sob consulta';vt.textContent='';}else{vl.textContent=(v*q).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});vt.textContent=v.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})+' por unidade';}}
var qt=document.getElementById('qt'),mn=C.min||1;qt.min=mn;qt.value=mn;qt.oninput=preco;qt.onchange=function(){if(!(+qt.value>=mn)){qt.value=mn;}preco();ped();};
if(C.info){var inf=document.getElementById('inf');inf.innerHTML='<b>Tamanho:</b> '+C.info.tam+'<br>'+C.info.det+'<br><b>Pedido mínimo:</b> '+mn+((C.kitx&&!C.pasta)?' kits ('+(mn*3)+' produtos personalizados)':' unidades');var tb=C.precos[S.tec]||{},ks=Object.keys(tb).map(Number).sort(function(a,b){return a-b;});if(ks.length>1){var es=document.createElement('div');es.id='esc';es.style.cssText='display:flex;flex-wrap:wrap;gap:6px;margin:10px 0 0';ks.forEach(function(q,i){var d=document.createElement('button');d.type='button';d.className='esq';d.setAttribute('data-q',q);d.style.cssText='border:2px solid #F0D5E6;background:#fff;color:#1B2433;border-radius:10px;padding:6px 10px;font:inherit;font-size:12px;line-height:1.3;text-align:center;cursor:pointer';d.onclick=function(){qt.value=q;preco();ped();};var ik=C.kitx&&!C.pasta;d.innerHTML='<b>'+q+(i===ks.length-1?'+':'')+(ik?' kits':' un')+'</b>'+(ik?'<br><small style="font-size:10px;color:#5B6478">'+(q*3)+' produtos personalizados</small>':'')+'<br>'+tb[q].toLocaleString('pt-BR',{style:'currency',currency:'BRL'});es.appendChild(d);});inf.appendChild(es);}}
function ped(){var q=['produto='+encodeURIComponent(C.prod),'tecido='+encodeURIComponent(S.tec),'qtd='+encodeURIComponent(document.getElementById('qt').value)];if(S.uni){q.push('unidade='+encodeURIComponent(S.uni.nome));}document.getElementById('pd').href=C.pedir+(C.pedir.indexOf('?')<0?'?':'&')+q.join('&');}
ped();
if(C.prods){(function(){var pl=document.getElementById('pdl'),cc=document.getElementById('cc'),inf=document.getElementById('inf'),camOp=null,on=!!C.combo,brl=function(v){return v.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});};function blk(id){var e=document.getElementById(id);return e?e.closest('.bl'):null;}
function show(){var b1=blk('cc2'),b2=blk('pl2');if(b1){b1.style.display=on?'':'none';}if(b2){b2.style.display=on?'':'none';}if(!on){S.c2='#FFFFFF';S.lg2=null;}C.camOn=on?1:0;}
function refresh(){var P=C.prods[C.pSel||0],tb=(on&&P.precosC)?P.precosC:P.precos,ks=Object.keys(tb).map(Number).sort(function(a,b){return a-b;});C.precos={oxford:tb,nylon:tb};inf.innerHTML='<b>'+P.nome+'</b>'+(P.livre?'':'<br>Em estoque: '+P.est.toLocaleString('pt-BR')+' un.')+'<br>'+(C.combo?'Kit completo':(C.prod==='camiseta'?'Camiseta':'Mochila'))+': <b id=kitv>'+brl(P.bag1)+'</b>/un'+(on&&C.cam?'<br>Camiseta: <b>'+brl(P.cam1)+'</b>/un<br>Total: <b>'+brl(P.bag1+P.cam1)+'</b>/un':'')+'<br><b>Pedido m\u00ednimo:</b> '+P.min+' unidades';if(ks.length>1){var es=document.createElement('div');es.id='esc';es.style.cssText='display:flex;flex-wrap:wrap;gap:6px;margin:10px 0 0';ks.forEach(function(q,k){var d=document.createElement('button');d.type='button';d.className='esq';d.setAttribute('data-q',q);d.style.cssText='border:2px solid #F0D5E6;background:#fff;color:#1B2433;border-radius:10px;padding:6px 10px;font:inherit;font-size:12px;line-height:1.3;text-align:center;cursor:pointer';d.onclick=function(){if(C.combo&&window.dcTamSt){window.dcAlvo=q;window.dcTamSt();preco();ped();return;}qt.value=q;preco();ped();};d.innerHTML='<b>'+q+(k===ks.length-1?'+':'')+' un</b><br>'+brl(tb[q]);es.appendChild(d);});inf.appendChild(es);}show();try{draw();}catch(e){}preco();ped();}
function pick(i){var P=C.prods[i];C.pSel=i;try{var ch=document.querySelectorAll('.dcalp-ch>div');if(!C.combo&&P.ficha&&P.ficha.length&&ch.length>3){for(var q=0;q<4;q++){if(P.ficha[q]){ch[q].lastChild.textContent=P.ficha[q];}}}}catch(e){}C.sku=P.sku;C.min=P.min;qt.min=P.min;qt.value=P.min;mn=P.min;var hx=P.cores.map(function(c){return c.h;});if(!P.livre&&hx.indexOf(S.cc)<0){S.cc='#FFFFFF';}cc.innerHTML='';sw(cc,'cc',P.livre?null:hx,P.livre?true:false);[].forEach.call(cc.querySelectorAll('.sw'),function(b,k){var c=P.cores[k];if(c){b.title=c.n+' \u00b7 '+c.st.toLocaleString('pt-BR')+' un';}});[].forEach.call(pl.children,function(b,k){b.style.borderColor=k===i?'#0B2A5B':'#E3E6EE';b.style.background=k===i?'#EAF0FA':'#fff';});refresh();}
C.prods.forEach(function(P,i){var b=document.createElement('button');b.type='button';b.style.cssText='display:flex;align-items:center;gap:10px;text-align:left;border:2px solid #E3E6EE;background:#fff;border-radius:12px;padding:8px 10px;cursor:pointer;font:inherit;color:#1B2433';b.innerHTML=(P.img?'<img src="'+P.img+'" alt="" width="52" height="52" style="border-radius:8px;object-fit:cover;flex:none">':'')+'<span style="display:block;font-size:13px;line-height:1.3"><b>SKU '+P.sku+'</b><br>'+P.nome+'<br><small style="color:#5B6478">a partir de '+brl(P.p1)+'/un \u00b7 m\u00edn. '+P.min+' un.</small></span>';b.onclick=function(){pick(i);if(window.dcPdl){window.dcPdl(false);}};pl.appendChild(b);});
if(C.cam&&camOp){[['S\u00f3 a mochila',false],['Mochila + camiseta',true]].forEach(function(o){var b=document.createElement('button');b.type='button';b.setAttribute('data-on',o[1]?'1':'0');b.style.cssText='text-align:left;border:2px solid #E3E6EE;background:#fff;border-radius:12px;padding:8px 10px;cursor:pointer;font:inherit;color:#1B2433;font-size:13px;line-height:1.3';b.innerHTML='<b>'+o[0]+'</b>'+(o[1]?'<br><small style="color:#5B6478">'+C.cam.nome+' \u00b7 a partir de '+brl(C.cam.p)+'/un (acima de '+C.cam.q+' un)</small>':'');b.onclick=function(){on=o[1];[].forEach.call(camOp.children,function(x){var s=x===b;x.style.borderColor=s?'#0B2A5B':'#E3E6EE';x.style.background=s?'#EAF0FA':'#fff';});refresh();};camOp.appendChild(b);});camOp.children[0].style.borderColor='#0B2A5B';camOp.children[0].style.background='#EAF0FA';}
if(C.prods.length<2&&!C.combo){var bp=blk('pdl');if(bp){bp.style.display='none';}}
if(C.combo&&C.tams){var q0=document.querySelector('.q');if(q0&&q0.parentNode){var gd=document.createElement('div');gd.id='tmk';gd.style.cssText='margin:0 0 12px';var mk=function(tt,arr){return '<b style="display:block;margin:8px 0 4px;font-size:13px">'+tt+'</b><div style="display:flex;flex-wrap:wrap;gap:8px">'+arr.map(function(tp){var t=tp[0],lb=tp[1];return '<label style="display:flex;flex-direction:column;align-items:center;font-size:12px;font-weight:700;gap:4px">'+lb+'<input type="number" min="0" max="100000" value="0" data-t="'+t+'" style="width:64px;padding:6px;border:2px solid #E3E6EE;border-radius:8px;font:inherit;text-align:center"></label>';}).join('')+'</div>';};gd.innerHTML='<b>Quantidade por tamanho</b><div id=tmst style=margin:6px 0;padding:8px 12px;border-radius:10px;background:#FEF3F2;color:#B42318;font-size:13px>Faltam <b>'+(C.min||10)+'</b> camisetas para o mínimo de '+(C.min||10)+'. Escolhidas: <b>0</b>.</div>'+mk('Infantil',[['IP','P'],['IM','M'],['IG','G'],['IGG','GG']])+mk('Adulto',[['P','P'],['M','M'],['G','G'],['GG','GG']])+'<table border=1 cellpadding=4 style=font-size:12px;border-collapse:collapse;margin-top:10px;width:100%><caption style=text-align:left;font-weight:700;padding-bottom:4px>Medidas da camiseta (cm)</caption><tr><th>Tamanho<th>Largura<th>Altura<th>Idade</tr><tr><td>Infantil P<td>31<td>47<td>2 a 4 anos</tr><tr><td>Infantil M<td>33<td>49<td>4 a 6 anos</tr><tr><td>Infantil G<td>35<td>52<td>6 a 8 anos</tr><tr><td>Infantil GG<td>36<td>54<td>8 a 12 anos</tr><tr><td>Adulto P<td>50<td>69<td>-</tr><tr><td>Adulto M<td>53<td>72<td>-</tr><tr><td>Adulto G<td>56<td>74<td>-</tr><tr><td>Adulto GG<td>59<td>76<td>-</tr></table><small style=color:#5B6478>Podem existir desvios de 5% em relação às medidas indicadas.</small>';q0.parentNode.insertBefore(gd,q0);var is=[].slice.call(gd.querySelectorAll('input'));var sm=function(){var n=0;is.forEach(function(i){n+=Math.max(0,parseInt(i.value,10)||0);});window.dcTamSt();preco();ped();};qt.addEventListener('input',function(){window.dcTamSt();});qt.addEventListener('change',function(){window.dcTamSt();});window.dcTamSt=function(){var n=0;is.forEach(function(i){n+=Math.max(0,parseInt(i.value,10)||0);});var st=document.getElementById('tmst'),m0=C.min||10,tb=C.precos[S.tec]||{},al=window.dcAlvo||0,f=function(v){return v.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});};qt.readOnly=true;qt.value=n>0?Math.max(n,m0):m0;if(al&&n>=al){window.dcAlvo=0;al=0;}if(st){if(al&&n<al){st.innerHTML='Faltam <b>'+(al-n)+'</b> camiseta'+((al-n)>1?'s':'')+' para as '+al+' un'+(tb[al]?' (kit a '+f(tb[al])+' cada)':'')+'. Escolhidas: <b>'+n+'</b>.';st.style.background='#FEF3F2';st.style.color='#B42318';}else if(n<m0){st.innerHTML='Faltam <b>'+(m0-n)+'</b> camiseta'+((m0-n)>1?'s':'')+' para o mínimo de '+m0+'. Escolhidas: <b>'+n+'</b>.';st.style.background='#FEF3F2';st.style.color='#B42318';}else{st.innerHTML='<b>'+n+'</b> camisetas escolhidas. O valor do kit se ajusta sozinho pela quantidade.';st.style.background='#ECFDF3';st.style.color='#1B7F3A';}}return n;};is.forEach(function(i){i.addEventListener('input',sm);});window.dcTamsK=function(){var o={};is.forEach(function(i){o[i.getAttribute('data-t')]=Math.max(0,parseInt(i.value,10)||0);});return o;};}}
window.dcCorNome=function(){var P=C.prods[C.pSel||0],r='';P.cores.forEach(function(c){if(!r&&c.h===S.cc){r=c.n;}});if(P.livre){r=String(S.cc||'').toUpperCase()+(C.combo?'':' / cordão '+String(S.ca||'').toUpperCase());}return r;};window.dcPdl=function(abrir){var pl=document.getElementById('pdl');if(!pl||C.prod!=='camiseta'){return;}var sel=C.pSel||0,t=document.getElementById('pdtr');if(!t){t=document.createElement('button');t.id='pdtr';t.type='button';t.textContent='Trocar modelo';t.style.cssText='align-self:flex-start;border:2px solid #0B2A5B;background:#fff;color:#0B2A5B;border-radius:999px;padding:7px 16px;font:inherit;font-size:13px;font-weight:800;cursor:pointer';t.onclick=function(){window.dcPdl(true);};pl.appendChild(t);}[].forEach.call(pl.children,function(b,k){if(b===t){b.style.display=abrir?'none':'';return;}b.style.display=(abrir||k===sel)?'':'none';});};window.dcSelTxt=function(){var P=C.prods&&C.prods[C.pSel||0];if(!P||C.prod!=='camiseta'){return;}var e=document.getElementById('dcsel');if(!e){var d=document.querySelector('.dica');if(!d){return;}e=document.createElement('div');e.id='dcsel';e.style.cssText='margin:12px 4px 0;padding:10px 14px;border-radius:12px;background:#EAF0FA;border:2px solid #0B2A5B;color:#0B2A5B;font-size:14px;line-height:1.45';d.parentNode.insertBefore(e,d);}var nm=window.dcCorNome?window.dcCorNome():'';e.innerHTML='<b>Modelo escolhido:</b> '+P.nome+' <small>(SKU '+P.sku+')</small><br><b>Cor:</b> '+(nm||'\u2014')+' <span style="display:inline-block;width:14px;height:14px;border-radius:4px;vertical-align:-2px;border:1px solid #999;background:'+(S.cc||'#fff')+'"></span>';};pick(C.pSel||0);})();}
document.getElementById('pd').addEventListener('click',function(e){e.preventDefault();if(C.combo&&window.dcTamSt){var ns=window.dcTamSt(),qq=+document.getElementById('qt').value||0;if(ns<(C.min||10)){alert('Escolha pelo menos '+(C.min||10)+' camisetas nos tamanhos. Escolhidas: '+ns+'.');return;}}var bt=this,q=Math.max(C.min||1,+document.getElementById('qt').value||1);if(bt.getAttribute('data-ocup')){return;}bt.setAttribute('data-ocup','1');var tx0=bt.textContent;bt.textContent='Enviando a arte...';draw();var f=new FormData();f.append('action','dcts_comprar');f.append('prod',C.pasta?'pasta':C.prod);f.append('tecido',S.tec);f.append('qtd',q);f.append('unidade',S.uni?S.uni.nome:'');f.append('sku',C.sku||'');f.append('cor',window.dcCorNome?window.dcCorNome():'');f.append('tams',C.combo&&window.dcTamsK?JSON.stringify(window.dcTamsK()):'');f.append('cam',C.camOn?'1':'0');f.append('corc',C.camOn?String(S.c2||'').toUpperCase():'');f.append('arte',cv.toDataURL('image/jpeg',0.9));
 var pg=document.getElementById('pgb');if(!pg){pg=document.createElement('div');pg.id='pgb';pg.style.cssText='height:10px;border-radius:99px;background:#F6DDEC;margin:12px 0 0;overflow:hidden';pg.innerHTML='<div style="height:100%;width:0;border-radius:99px;background:linear-gradient(90deg,#F0148C,#E6007E);transition:width .35s ease"></div><small style="display:block;margin-top:8px;color:#5B6478;text-align:center"></small>';pg.style.height='auto';pg.firstChild.style.height='10px';bt.parentNode.appendChild(pg);}
 var bar=pg.firstChild,tg=pg.lastChild,cr=null;function sp(p,t){bar.style.width=p+'%';tg.textContent=t;}
 sp(12,'Gerando a arte...');pg.style.display='block';
 function falha(m){clearInterval(cr);bt.removeAttribute('data-ocup');bt.textContent=tx0;pg.style.display='none';alert(m||'Não foi possível comprar agora. Tente de novo.');}
 var x=new XMLHttpRequest();x.open('POST','/wp-admin/admin-ajax.php');x.upload.onprogress=function(ev){if(ev.lengthComputable){sp(12+Math.round(ev.loaded/ev.total*58),'Enviando a arte...');}};
 x.upload.onload=function(){sp(75,'Colocando no carrinho...');var p=75;cr=setInterval(function(){p=Math.min(95,p+2);sp(p,'Colocando no carrinho...');},300);};
 x.onload=function(){clearInterval(cr);var j=null;try{j=JSON.parse(x.responseText);}catch(e){}if(j&&j.success&&j.data&&j.data.url){sp(100,'Pronto! Abrindo o carrinho...');window.location.href=j.data.url;}else{falha(j&&j.data&&j.data.m);}};
 x.onerror=function(){falha();};x.send(f);});
/* texto livre */
var tx=document.getElementById('tx'),txf=document.getElementById('txf'),txc=document.getElementById('txc'),txs=document.getElementById('txs');
function txu(){var v=tx.value;if(!v.trim()){S.txt=null;}else{S.txt={t:v,x:S.txt?S.txt.x:C.lx,y:S.txt?S.txt.y:C.ly-150,s:+txs.value,f:txf.value,c:txc.value,w:0,h:0};}draw();}
tx.oninput=txu;txf.onchange=txu;txc.oninput=txu;txs.oninput=txu;
/* unidade */
var un=document.getElementById('un'),us=C.unidades||[];
if(!us.length){document.getElementById('blun').style.display='none';}else{var o0=document.createElement('option');o0.value='-1';o0.textContent='Nenhuma';un.appendChild(o0);us.forEach(function(u,i){var o=document.createElement('option');o.value=i;o.textContent=u.nome;un.appendChild(o);});
 un.onchange=function(){S.uni=us[+un.value]||null;ped();draw();};
 [].forEach.call(document.querySelectorAll('#unc input'),function(i){i.checked=!!S.uc[i.getAttribute('data-c')];i.onchange=function(){S.uc[i.getAttribute('data-c')]=i.checked;draw();};});}
document.getElementById('dl').onclick=function(){draw();cv.toBlob(function(b){var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download='sacola.png';a.click();setTimeout(function(){URL.revokeObjectURL(a.href);},2000);});};
if(C.sem){['tec'].concat((C.prod==='mochila'&&!C.combo)||C.kitx?[]:['ca']).forEach(function(i){var e=document.getElementById(i);if(e&&e.closest('.bl')){e.closest('.bl').remove();}});}
/* sanfona */
[].forEach.call(document.querySelectorAll('.g > div:last-child > .bl'),function(bl,idx){var h=bl.querySelector('h2');if(!h){return;}var w=document.createElement('div');w.className='cor';while(h.nextSibling){w.appendChild(h.nextSibling);}bl.appendChild(w);bl.classList.add('ac');h.setAttribute('data-k',h.textContent.toLowerCase().replace(/[^a-z]/g,''));h.setAttribute('role','button');h.tabIndex=0;var tg=function(){bl.classList.toggle('aberto');};h.onclick=tg;h.onkeydown=function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();tg();}};});
/* início */
var ex=C.alca.extra||[],sh=C.sombras||[],bd=C.bordas||[],mx=C.mix||[],n=3+ex.length+sh.length+bd.length+mx.length+(C.alca2?1:0),m2=null;
var ok=function(){if(--n===0){if(ex.length){var P=[{img:ma,x:C.alca.x,y:C.alca.y}].concat(ex),x0=1e4,y0=1e4,x1=0,y1=0;P.forEach(function(p){x0=Math.min(x0,p.x);y0=Math.min(y0,p.y);x1=Math.max(x1,p.x+p.img.width);y1=Math.max(y1,p.y+p.img.height);});var cm=document.createElement('canvas');cm.width=x1-x0;cm.height=y1-y0;var cx=cm.getContext('2d');P.forEach(function(p){cx.drawImage(p.img,p.x-x0,p.y-y0);});ma=cm;C.alca.x=x0;C.alca.y=y0;}draw();}};
L(C.foto,function(i){photo=i;ok();});L(C.corpo.m,function(i){if(i&&C.corpo.w){var k=document.createElement('canvas');k.width=C.corpo.w;k.height=C.corpo.h;k.getContext('2d').drawImage(i,0,0,C.corpo.w,C.corpo.h);i=k;}var P=C.corpo.partes;if(i&&P&&P.length){var big=document.createElement('canvas');big.width=big.height=W;var bx=big.getContext('2d');bx.drawImage(i,C.corpo.x,C.corpo.y);var left=P.length;P.forEach(function(p){L(p.m,function(j){if(j){bx.drawImage(j,p.x,p.y,p.w,p.h);}if(--left===0){C.corpo.x=0;C.corpo.y=0;mb=big;ok();}});});return;}if(C.prod==='mochila'&&i){try{i=(function(m,r){var w=m.naturalWidth||m.width,h=m.naturalHeight||m.height,c1=document.createElement('canvas');c1.width=w;c1.height=h;var g1=c1.getContext('2d');g1.drawImage(m,0,0);var im=g1.getImageData(0,0,w,h),d=im.data;for(var q=3;q<d.length;q+=4){d[q]=d[q]>128?255:0;}g1.putImageData(im,0,0);var c2=document.createElement('canvas');c2.width=w;c2.height=h;var g2=c2.getContext('2d');g2.drawImage(c1,0,0);g2.globalCompositeOperation='destination-in';for(var a=0;a<8;a++){g2.drawImage(c1,Math.round(Math.cos(a*Math.PI/4)*r),Math.round(Math.sin(a*Math.PI/4)*r));}var c3=document.createElement('canvas');c3.width=w;c3.height=h;var g3=c3.getContext('2d');g3.drawImage(m,0,0);g3.globalCompositeOperation='destination-in';g3.drawImage(c2,0,0);return c3;})(i,2);}catch(e){}}mb=i;ok();});L(C.alca.m,function(i){ma=i;ok();});
if(C.alca2){L(C.alca2.m,function(i){m2=i;ok();});}
ex.forEach(function(e){L(e.m,function(i){e.img=i;ok();});});sh.forEach(function(e){L(e.m,function(i){e.img=i;ok();});});bd.forEach(function(e){L(e.m,function(i){e.img=i;ok();});});mx.forEach(function(e){L(e.m,function(i){e.img=i;ok();});});
preco();
})();
</script></body></html><?php
	return ob_get_clean();
}

add_action(
	'template_redirect',
	function () {
		$p = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore
		$q = untrailingslashit( $p );
		if ( '/personalize-sacola' !== $q && '/personalize-estojo' !== $q && '/personalize-novo' !== $q ) {
			return;
		}
		$novo = ( '/personalize-novo' === $q );
		$gp   = $novo && isset( $_GET['prod'] ) ? sanitize_key( wp_unslash( $_GET['prod'] ) ) : ''; // phpcs:ignore
		$est  = $novo ? ( 'estojo' === $gp ) : ( '/personalize-estojo' === $q );
		$GLOBALS['dcts_pasta']  = ( $novo && 'pasta' === $gp ) ? 1 : 0;
		if ( 'pasta' === $gp ) {
			$gp = 'kit';
		}
		$GLOBALS['dcts_prod']   = $est ? 'estojo' : ( 'necessaire' === $gp ? 'necessaire' : ( 'bolsinha' === $gp ? 'bolsinha' : ( in_array( $gp, array( 'camiseta', 'caneca', 'kit', 'bolsa', 'mochila' ), true ) ? $gp : 'sacola' ) ) );
		$GLOBALS['dcts_layout'] = $novo ? 'novo' : 'classico';
		status_header( 200 );
		header( 'Content-Type: text/html; charset=utf-8' );
		$h = dcts_html( dcts_config() );
		if ( function_exists( 'dcalt_tema_painel' ) ) {
			$h = dcalt_tema_painel( $h ); // lojas do padrao Alta Linha (Bambi...): cores, logo e produtos da loja
		}
		echo $h; // phpcs:ignore
		exit;
	},
	1
);
