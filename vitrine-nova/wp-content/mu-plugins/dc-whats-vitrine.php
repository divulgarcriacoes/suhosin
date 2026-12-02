<?php
/*
 * WhatsApp das lojas (PAINEIS > WhatsApp das lojas): toda semana manda para o dono de cada loja parceira
 * (escola Ouro Moderno, rede Franquear...) a foto de produtos ja com a marca DELE, pelo WhatsApp oficial (Meta Cloud API).
 *  - Foto: montada no servidor (Imagick) com a mesma regra do mockup da vitrine (molde do Corel, giro, versao do logo, laser...).
 *    Fica em uploads/dcwv/ (link publico, a Meta busca a imagem por ele).
 *  - Mensagem: modelo aprovado na Meta, com cabecalho de IMAGEM e 3 variaveis no texto: {{1}} nome da loja, {{2}} produto, {{3}} link.
 *  - Semanal: no dia/hora escolhidos, escolhe sozinho os produtos (com molde, do padrao das franquias, novos primeiro,
 *    sem repetir nas ultimas 8 semanas) e poe na fila; a fila manda aos poucos (25 por vez).
 *  - Quem responde SAIR para de receber (webhook /wp-json/dc/v1/whats-webhook). Tambem da para tirar a loja na tela.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DCWV_VER', 'v1' );

function dcwv_cfg() {
	$c = get_option( 'dcwv_cfg', array() );
	return array_merge(
		array(
			'ativo'   => 0,
			'phone'   => '',
			'token'   => '',
			'modelo'  => 'produto_com_sua_marca',
			'lingua'  => 'pt_BR',
			'dia'     => 1,
			'hora'    => 10,
			'qtd'     => 1,
			'teste'   => '',
			'verify'  => '',
		),
		is_array( $c ) ? $c : array()
	);
}

/* ---------- Lojas ---------- */

/* Lojas aprovadas (unidade principal) com WhatsApp: id => dados. */
function dcwv_lojas() {
	$ids = get_users( array( 'role' => 'escola', 'meta_key' => 'omx_status', 'meta_value' => 'aprovada', 'fields' => 'ID', 'number' => -1 ) ); // phpcs:ignore
	$out = array();
	foreach ( (array) $ids as $id ) {
		$id = (int) $id;
		if ( (int) get_user_meta( $id, 'omx_parent', true ) > 0 ) {
			continue;
		}
		// Rede Franquear ainda fora do envio (liga com a opcao dcwv_franquear = 1). Loja de demonstracao nunca recebe.
		if ( '1' === (string) get_user_meta( $id, 'omx_demo', true ) || ( 'franquear' === (string) get_user_meta( $id, 'omx_rede', true ) && '1' !== (string) get_option( 'dcwv_franquear', '0' ) ) ) {
			continue;
		}
		$slug = (string) get_user_meta( $id, 'omx_slug', true );
		$out[ $id ] = array(
			'nome' => trim( (string) get_user_meta( $id, 'omx_escola', true ) ),
			'tel'  => dcwv_tel( (string) get_user_meta( $id, 'omx_tel', true ) ),
			'slug' => $slug,
			'rede' => (string) get_user_meta( $id, 'omx_rede', true ),
			'off'  => '1' === (string) get_user_meta( $id, 'omx_wa_off', true ),
		);
	}
	return $out;
}

/* Telefone em formato internacional (5511999999999) ou '' se nao der. */
function dcwv_tel( $t ) {
	$d = preg_replace( '/\D/', '', (string) $t );
	if ( strlen( $d ) >= 12 && 0 === strpos( $d, '55' ) ) {
		return $d;
	}
	return ( strlen( $d ) === 10 || strlen( $d ) === 11 ) ? '55' . $d : '';
}

function dcwv_host_loja( $loja ) {
	return 'franquear' === $loja['rede'] ? 'https://franquear.giftbrand.com.br' : 'https://ouromoderno.giftbrand.com.br';
}

/* Link do produto dentro da loja (abre com o topo e o logo da loja). */
function dcwv_link( $loja, $pid ) {
	return dcwv_host_loja( $loja ) . '/produto/' . get_post_field( 'post_name', $pid ) . '/?lf=' . rawurlencode( $loja['slug'] );
}

/* ---------- Foto com a marca ---------- */

function dcwv_url_path( $u ) {
	$up = wp_upload_dir();
	$u  = preg_replace( '#\?.*$#', '', (string) $u );
	if ( 0 === strpos( $u, $up['baseurl'] ) ) {
		return $up['basedir'] . substr( $u, strlen( $up['baseurl'] ) );
	}
	if ( 0 === strpos( $u, content_url() ) ) {
		return WP_CONTENT_DIR . substr( $u, strlen( content_url() ) );
	}
	return '';
}

function dcwv_hom( $s, $d ) {
	$A = array();
	$B = array();
	for ( $i = 0; $i < 4; $i++ ) {
		list( $x, $y ) = $s[ $i ];
		list( $u, $v ) = $d[ $i ];
		$A[] = array( $x, $y, 1, 0, 0, 0, -$u * $x, -$u * $y );
		$B[] = $u;
		$A[] = array( 0, 0, 0, $x, $y, 1, -$v * $x, -$v * $y );
		$B[] = $v;
	}
	for ( $c = 0; $c < 8; $c++ ) {
		$p = $c;
		for ( $r = $c + 1; $r < 8; $r++ ) {
			if ( abs( $A[ $r ][ $c ] ) > abs( $A[ $p ][ $c ] ) ) {
				$p = $r;
			}
		}
		list( $A[ $c ], $A[ $p ] ) = array( $A[ $p ], $A[ $c ] );
		list( $B[ $c ], $B[ $p ] ) = array( $B[ $p ], $B[ $c ] );
		for ( $r = 0; $r < 8; $r++ ) {
			if ( $r === $c || 0.0 === (float) $A[ $c ][ $c ] ) {
				continue;
			}
			$f = $A[ $r ][ $c ] / $A[ $c ][ $c ];
			for ( $k = $c; $k < 8; $k++ ) {
				$A[ $r ][ $k ] -= $f * $A[ $c ][ $k ];
			}
			$B[ $r ] -= $f * $B[ $c ];
		}
	}
	$h = array();
	for ( $c = 0; $c < 8; $c++ ) {
		$h[] = $A[ $c ][ $c ] ? $B[ $c ] / $A[ $c ][ $c ] : 0;
	}
	return $h;
}

function dcwv_ap( $h, $x, $y ) {
	$w = $h[6] * $x + $h[7] * $y + 1;
	return array( ( $h[0] * $x + $h[1] * $y + $h[2] ) / $w, ( $h[3] * $x + $h[4] * $y + $h[5] ) / $w );
}

/* Qual arquivo de logo e qual efeito (mesma regra do mockup da vitrine, dcmkLogo). */
function dcwv_logo_escolha( $R, $L, $lum, $tall ) {
	if ( 'nada' === $R['m'] ) {
		return null;
	}
	$vert = ( isset( $R['l'] ) && 'v' === $R['l'] ) || ( ( ! isset( $R['l'] ) || 'h' !== $R['l'] ) && $tall );
	if ( $vert && ! empty( $L['v'] ) ) {
		$L = array( 'cor' => $L['v'], 'branco' => isset( $L['vb'] ) ? $L['vb'] : '', 'ce' => isset( $L['ve'] ) ? $L['ve'] : '', 'png' => true );
	}
	$m = $R['m'];
	if ( 'branco' === $m && ! empty( $R['cn'] ) && null !== $lum && $lum > 185 ) {
		$m = 'cor';
	}
	$u = isset( $L['cor'] ) ? $L['cor'] : '';
	if ( 'cor' === $m && ! empty( $L['ce'] ) && ( ( isset( $R['t'] ) && 'escuro' === $R['t'] ) || ( ( ! isset( $R['t'] ) || 'claro' !== $R['t'] ) && null !== $lum && $lum < 120 ) ) ) {
		$u = $L['ce'];
	}
	if ( in_array( $m, array( 'branco', 'laser', 'escuro', 'queimado' ), true ) && ! empty( $L['branco'] ) ) {
		$u = $L['branco'];
	}
	return '' !== $u ? array( 'arq' => dcwv_url_path( $u ), 'm' => $m ) : null;
}

/* Gera (ou reaproveita) a foto do produto com o logo da loja. Devolve a URL publica ou WP_Error. */
function dcwv_foto( $fr, $pid ) {
	if ( ! class_exists( 'Imagick' ) || ! function_exists( 'dcmk_regra' ) || ! function_exists( 'dcmk_logos' ) ) {
		return new WP_Error( 'dcwv', 'Falta o Imagick ou o mockup do logo.' );
	}
	$R = dcmk_regra( $pid );
	if ( empty( $R['q'] ) || 8 !== count( (array) $R['q'] ) ) {
		return new WP_Error( 'dcwv', 'Produto sem molde do Corel.' );
	}
	if ( 'branco' === $R['m'] && function_exists( 'dcmk_eh_caneta' ) && dcmk_eh_caneta( $pid ) ) {
		$R['cn'] = 1;
	}
	$fid = function_exists( 'dcmk_foto_unica' ) ? (int) dcmk_foto_unica( $pid ) : 0;
	$fid = $fid ? $fid : (int) get_post_thumbnail_id( $pid );
	$fot = $fid ? get_attached_file( $fid ) : '';
	if ( ! $fot || ! file_exists( $fot ) ) {
		return new WP_Error( 'dcwv', 'Produto sem foto.' );
	}
	$L   = dcmk_logos( (int) $fr );
	$up  = wp_upload_dir();
	$dir = $up['basedir'] . '/dcwv';
	$key = (int) $fr . '-' . (int) $pid . '-' . substr( md5( wp_json_encode( array( $R, $L, $fid, filemtime( $fot ), DCWV_VER ) ) ), 0, 10 );
	$arq = $dir . '/' . $key . '.jpg';
	$url = $up['baseurl'] . '/dcwv/' . $key . '.jpg';
	if ( file_exists( $arq ) ) {
		return $url;
	}
	wp_mkdir_p( $dir );
	try {
		$N  = 1000;
		$ph = new Imagick( $fot );
		$ph->setImageColorspace( Imagick::COLORSPACE_SRGB );
		$W  = $ph->getImageWidth();
		$H  = $ph->getImageHeight();
		$S  = max( $W, $H );
		$cv = new Imagick();
		$cv->newImage( $S, $S, new ImagickPixel( 'white' ) );
		$cv->setImageFormat( 'png' );
		$cv->compositeImage( $ph, Imagick::COMPOSITE_OVER, (int) ( ( $S - $W ) / 2 ), (int) ( ( $S - $H ) / 2 ) );
		$cv->resizeImage( $N, $N, Imagick::FILTER_LANCZOS, 1 );
		$q = array_map( 'floatval', $R['q'] );
		$P = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$P[] = array( $q[ $i * 2 ] * $N / 100, $q[ $i * 2 + 1 ] * $N / 100 );
		}
		$k = ( ( (int) round( ( isset( $R['r'] ) ? (float) $R['r'] : 0 ) / 90 ) % 4 ) + 4 ) % 4;
		$Q = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$Q[] = $P[ ( $i + $k ) % 4 ];
		}
		$dst = function ( $a, $b ) {
			return sqrt( pow( $a[0] - $b[0], 2 ) + pow( $a[1] - $b[1], 2 ) );
		};
		$Wa = ( $dst( $Q[0], $Q[1] ) + $dst( $Q[3], $Q[2] ) ) / 2;
		$Ha = ( $dst( $Q[0], $Q[3] ) + $dst( $Q[1], $Q[2] ) ) / 2;
		// Claridade do meio da area (escolhe versao do logo).
		$lum = function_exists( 'dcmk_lum' ) ? dcmk_lum( $fid, $q ) : null;
		$esc = dcwv_logo_escolha( $R, $L, $lum, $Ha > $Wa * 1.2 );
		if ( ! $esc || ! $esc['arq'] || ! file_exists( $esc['arq'] ) ) {
			return new WP_Error( 'dcwv', 'A loja nao tem logo para este produto.' );
		}
		$lg = new Imagick( $esc['arq'] );
		$lg->setImageFormat( 'png' );
		$lg->setImageAlphaChannel( Imagick::ALPHACHANNEL_SET );
		if ( $lg->getImageWidth() > 1400 ) {
			$lg->resizeImage( 1400, 0, Imagick::FILTER_LANCZOS, 1 );
		}
		$Lw = $lg->getImageWidth();
		$Lh = $lg->getImageHeight();
		// Efeito da gravacao.
		if ( in_array( $esc['m'], array( 'laser', 'escuro', 'queimado' ), true ) ) {
			$cor = 'laser' === $esc['m'] ? '#DCDEE1' : ( 'queimado' === $esc['m'] ? '#6E3B24' : '#2B2B2B' );
			$fl  = new Imagick();
			$fl->newImage( $Lw, $Lh, new ImagickPixel( $cor ) );
			$fl->setImageFormat( 'png' );
			$fl->compositeImage( $lg, Imagick::COMPOSITE_COPYOPACITY, 0, 0 );
			$lg = $fl;
		}
		$a   = $Lw / $Lh;
		$pd  = ( ! empty( $R['w'] ) && $R['w'] > 0 && $R['w'] <= 100 ? (float) $R['w'] : 88 ) / 100;
		$sc  = min( $pd, $pd * $Ha * $a / max( 0.01, $Wa ) );
		$uw  = $sc;
		$uh  = $sc * $Wa / ( $a * max( 0.01, $Ha ) );
		$u0  = ( 1 - $uw ) / 2;
		$v0  = ( 1 - $uh ) / 2;
		$Hq  = dcwv_hom( array( array( 0, 0 ), array( 1, 0 ), array( 1, 1 ), array( 0, 1 ) ), $Q );
		$T   = array( dcwv_ap( $Hq, $u0, $v0 ), dcwv_ap( $Hq, $u0 + $uw, $v0 ), dcwv_ap( $Hq, $u0 + $uw, $v0 + $uh ), dcwv_ap( $Hq, $u0, $v0 + $uh ) );
		// Logo deformado em perspectiva direto para os 4 cantos (bestfit: so a area do logo; o deslocamento fica na pagina da imagem).
		$lg->setImageVirtualPixelMethod( Imagick::VIRTUALPIXELMETHOD_TRANSPARENT );
		$lg->distortImage(
			Imagick::DISTORTION_PERSPECTIVE,
			array( 0, 0, $T[0][0], $T[0][1], $Lw, 0, $T[1][0], $T[1][1], $Lw, $Lh, $T[2][0], $T[2][1], 0, $Lh, $T[3][0], $T[3][1] ),
			true
		);
		if ( 'laser' === $esc['m'] ) {
			$lg->evaluateImage( Imagick::EVALUATE_MULTIPLY, 0.96, Imagick::CHANNEL_ALPHA );
		}
		$pg = $lg->getImagePage();
		$lg->setImagePage( 0, 0, 0, 0 );
		$cv->compositeImage( $lg, Imagick::COMPOSITE_OVER, (int) $pg['x'], (int) $pg['y'] );
		$cv->setImageFormat( 'jpeg' );
		$cv->setImageCompressionQuality( 86 );
		$cv->writeImage( $arq );
		return $url;
	} catch ( Exception $e ) {
		return new WP_Error( 'dcwv', 'Erro ao montar a foto: ' . $e->getMessage() );
	}
}

/* ---------- Produtos da semana ---------- */

function dcwv_escolher( $qtd ) {
	$pad = get_term_by( 'slug', 'franquia-padrao', 'product_cat' );
	if ( ! $pad ) {
		return array();
	}
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'publish',
			'numberposts' => 400,
			'fields'      => 'ids',
			'orderby'     => 'modified',
			'order'       => 'DESC',
			'tax_query'   => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => (int) $pad->term_id, 'include_children' => false ) ), // phpcs:ignore
			'meta_query'  => array( array( 'key' => '_dcmk', 'compare' => 'EXISTS' ) ), // phpcs:ignore
		)
	);
	$env  = get_option( 'dcwv_enviados', array() );
	$env  = is_array( $env ) ? $env : array();
	$lim  = time() - 8 * WEEK_IN_SECONDS;
	$cand = array();
	foreach ( $ids as $pid ) {
		$r = get_post_meta( $pid, '_dcmk', true );
		if ( ! is_array( $r ) || empty( $r['q'] ) || ( isset( $r['m'] ) && 'nada' === $r['m'] ) ) {
			continue;
		}
		if ( isset( $env[ $pid ] ) && (int) $env[ $pid ] > $lim ) {
			continue;
		}
		$p = wc_get_product( $pid );
		if ( ! $p || ! $p->is_in_stock() ) {
			continue;
		}
		// Novos primeiro: data do molde (foto do Corel) ou do produto.
		$fid           = (int) get_post_meta( $pid, '_dcmk_foto', true );
		$cand[ $pid ]  = $fid ? (int) get_post_time( 'U', true, $fid ) : (int) get_post_time( 'U', true, $pid );
	}
	arsort( $cand );
	return array_slice( array_keys( $cand ), 0, max( 1, (int) $qtd ) );
}

/* ---------- Envio ---------- */

function dcwv_log( $l ) {
	$g = get_option( 'dcwv_log', array() );
	$g = is_array( $g ) ? $g : array();
	array_unshift( $g, array_merge( array( 't' => time() ), $l ) );
	update_option( 'dcwv_log', array_slice( $g, 0, 300 ), false );
}

/* Manda o modelo com a foto. $para = telefone 55... */
function dcwv_enviar( $para, $img, $nome, $prod, $link ) {
	$c = dcwv_cfg();
	if ( '' === $c['phone'] || '' === $c['token'] ) {
		return new WP_Error( 'dcwv', 'Falta configurar o WhatsApp (ID do numero e token).' );
	}
	$txt  = function ( $s ) {
		return array( 'type' => 'text', 'text' => mb_substr( trim( preg_replace( '/\s+/', ' ', (string) $s ) ), 0, 900 ) );
	};
	$body = array(
		'messaging_product' => 'whatsapp',
		'to'                => $para,
		'type'              => 'template',
		'template'          => array(
			'name'       => $c['modelo'],
			'language'   => array( 'code' => $c['lingua'] ),
			'components' => array(
				array( 'type' => 'header', 'parameters' => array( array( 'type' => 'image', 'image' => array( 'link' => $img ) ) ) ),
				array( 'type' => 'body', 'parameters' => array( $txt( $nome ), $txt( $prod ), $txt( $link ) ) ),
			),
		),
	);
	$r = wp_remote_post(
		'https://graph.facebook.com/v27.0/' . rawurlencode( $c['phone'] ) . '/messages',
		array(
			'timeout' => 25,
			'headers' => array( 'Authorization' => 'Bearer ' . $c['token'], 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	$js   = json_decode( (string) wp_remote_retrieve_body( $r ), true );
	if ( 200 !== $code ) {
		$m = isset( $js['error']['message'] ) ? $js['error']['message'] : 'HTTP ' . $code;
		return new WP_Error( 'dcwv', $m );
	}
	return isset( $js['messages'][0]['id'] ) ? (string) $js['messages'][0]['id'] : 'ok';
}

/* Um item da fila: loja + produto. */
function dcwv_um( $fr, $pid, $para = '' ) {
	$lojas = dcwv_lojas();
	if ( ! isset( $lojas[ $fr ] ) ) {
		return new WP_Error( 'dcwv', 'Loja nao encontrada.' );
	}
	$lj   = $lojas[ $fr ];
	$para = '' !== $para ? $para : $lj['tel'];
	if ( '' === $para ) {
		return new WP_Error( 'dcwv', 'Loja sem WhatsApp cadastrado.' );
	}
	$img = dcwv_foto( $fr, $pid );
	if ( is_wp_error( $img ) ) {
		return $img;
	}
	return dcwv_enviar( $para, $img, '' !== $lj['nome'] ? $lj['nome'] : 'parceiro', wp_strip_all_tags( get_the_title( $pid ) ), dcwv_link( $lj, $pid ) );
}

/* Semana: escolhe produtos e enche a fila. */
function dcwv_montar_fila() {
	$prods = dcwv_escolher( dcwv_cfg()['qtd'] );
	$fila  = get_option( 'dcwv_fila', array() );
	$fila  = is_array( $fila ) ? $fila : array();
	foreach ( dcwv_lojas() as $id => $lj ) {
		if ( $lj['off'] || '' === $lj['tel'] ) {
			continue;
		}
		foreach ( $prods as $pid ) {
			$fila[] = array( (int) $id, (int) $pid );
		}
	}
	update_option( 'dcwv_fila', $fila, false );
	$env = get_option( 'dcwv_enviados', array() );
	$env = is_array( $env ) ? $env : array();
	foreach ( $prods as $pid ) {
		$env[ $pid ] = time();
	}
	update_option( 'dcwv_enviados', $env, false );
	update_option( 'dcwv_ultima_semana', gmdate( 'o-W', current_time( 'timestamp' ) ), false );
	return array( $prods, count( $fila ) );
}

function dcwv_rodar_fila( $max = 25 ) {
	$fila = get_option( 'dcwv_fila', array() );
	if ( ! is_array( $fila ) || ! $fila ) {
		return 0;
	}
	$n = 0;
	while ( $fila && $n < $max ) {
		list( $fr, $pid ) = array_shift( $fila );
		$r = dcwv_um( $fr, $pid );
		// Modelo ainda nao aprovado / token vencido / falta configurar: o envio volta para a fila e para por aqui (tenta de novo na proxima hora).
		if ( is_wp_error( $r ) && preg_match( '/132001|template|Falta configurar|OAuth|access token|Session has expired/i', $r->get_error_message() ) ) {
			update_option( 'dcwv_aviso', wp_date( 'd/m/Y H:i' ) . ' - ' . $r->get_error_message(), false );
			break;
		}
		update_option( 'dcwv_fila', $fila, false );
		if ( ! is_wp_error( $r ) ) {
			delete_option( 'dcwv_aviso' );
		}
		dcwv_log( array( 'loja' => $fr, 'prod' => $pid, 'ok' => ! is_wp_error( $r ), 'msg' => is_wp_error( $r ) ? $r->get_error_message() : $r ) );
		$n++;
	}
	return $n;
}

/* Cron: a cada hora ve se e o dia/hora da semana e manda a fila aos poucos. */
add_filter(
	'cron_schedules',
	function ( $s ) {
		$s['dcwv_hora'] = array( 'interval' => HOUR_IN_SECONDS, 'display' => 'A cada hora (WhatsApp das lojas)' );
		return $s;
	}
);
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'dcwv_cron' ) ) {
			wp_schedule_event( time() + 300, 'dcwv_hora', 'dcwv_cron' );
		}
	}
);
add_action(
	'dcwv_cron',
	function () {
		$c = dcwv_cfg();
		if ( empty( $c['ativo'] ) ) {
			return;
		}
		$agora = current_time( 'timestamp' );
		if ( (int) gmdate( 'N', $agora ) === (int) $c['dia'] && (int) gmdate( 'G', $agora ) >= (int) $c['hora'] && get_option( 'dcwv_ultima_semana' ) !== gmdate( 'o-W', $agora ) ) {
			dcwv_montar_fila();
		}
		dcwv_rodar_fila( 25 );
	}
);

/* ---------- Webhook (SAIR) ---------- */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'dc/v1',
			'/whats-webhook',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => '__return_true',
					'callback'            => function ( WP_REST_Request $r ) {
						$c = dcwv_cfg();
						if ( '' !== $c['verify'] && 'subscribe' === $r->get_param( 'hub_mode' ) && hash_equals( $c['verify'], (string) $r->get_param( 'hub_verify_token' ) ) ) {
							header( 'Content-Type: text/plain' );
							echo esc_html( (string) $r->get_param( 'hub_challenge' ) );
							exit;
						}
						return new WP_REST_Response( 'nao', 403 );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => '__return_true',
					'callback'            => function ( WP_REST_Request $r ) {
						$j = $r->get_json_params();
						foreach ( (array) ( $j['entry'] ?? array() ) as $e ) {
							foreach ( (array) ( $e['changes'] ?? array() ) as $ch ) {
								foreach ( (array) ( $ch['value']['messages'] ?? array() ) as $m ) {
									$tx = strtoupper( trim( remove_accents( (string) ( $m['text']['body'] ?? ( $m['button']['text'] ?? '' ) ) ) ) );
									if ( in_array( $tx, array( 'SAIR', 'PARAR', 'CANCELAR', 'STOP' ), true ) ) {
										$de = preg_replace( '/\D/', '', (string) ( $m['from'] ?? '' ) );
										foreach ( dcwv_lojas() as $id => $lj ) {
											if ( '' !== $de && $lj['tel'] === $de ) {
												update_user_meta( $id, 'omx_wa_off', '1' );
												dcwv_log( array( 'loja' => $id, 'prod' => 0, 'ok' => true, 'msg' => 'Respondeu SAIR: parou de receber.' ) );
											}
										}
									}
								}
							}
						}
						return new WP_REST_Response( 'ok', 200 );
					},
				),
			)
		);
	}
);

/* ---------- Tela PAINEIS > WhatsApp das lojas ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'dc-paineis', 'WhatsApp das lojas', 'WhatsApp das lojas', 'manage_options', 'dc-whats-lojas', 'dcwv_pagina' );
	},
	1000
);

function dcwv_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['dcwv_n'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcwv_n'] ) ), 'dcwv' ) ) {
		$ac = isset( $_POST['acao'] ) ? sanitize_key( wp_unslash( $_POST['acao'] ) ) : '';
		$c  = dcwv_cfg();
		if ( 'salvar' === $ac ) {
			foreach ( array( 'phone', 'modelo', 'lingua', 'teste', 'verify' ) as $k ) {
				$c[ $k ] = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
			}
			$tk = isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
			if ( '' !== $tk ) {
				$c['token'] = $tk; // em branco = mantem o salvo
			}
			$c['ativo'] = empty( $_POST['ativo'] ) ? 0 : 1;
			$c['dia']   = max( 1, min( 7, (int) ( $_POST['dia'] ?? 1 ) ) );
			$c['hora']  = max( 0, min( 23, (int) ( $_POST['hora'] ?? 10 ) ) );
			$c['qtd']   = max( 1, min( 3, (int) ( $_POST['qtd'] ?? 1 ) ) );
			update_option( 'dcwv_cfg', $c, false );
			$msg = 'Configuração salva.';
		} elseif ( 'teste' === $ac ) {
			$fr  = (int) ( $_POST['loja'] ?? 0 );
			$pid = (int) ( $_POST['prod'] ?? 0 );
			$r   = dcwv_um( $fr, $pid, dcwv_tel( $c['teste'] ) );
			$msg = is_wp_error( $r ) ? 'Teste não enviado: ' . $r->get_error_message() : 'Teste enviado para ' . esc_html( $c['teste'] ) . '.';
			dcwv_log( array( 'loja' => $fr, 'prod' => $pid, 'ok' => ! is_wp_error( $r ), 'msg' => 'TESTE: ' . ( is_wp_error( $r ) ? $r->get_error_message() : $r ) ) );
		} elseif ( 'agora' === $ac ) {
			list( $ps, $n ) = dcwv_montar_fila();
			$msg            = $n . ' envio(s) na fila (' . count( $ps ) . ' produto(s)). Saem 25 por hora.';
		} elseif ( 'off' === $ac || 'on' === $ac ) {
			$fr = (int) ( $_POST['loja'] ?? 0 );
			'off' === $ac ? update_user_meta( $fr, 'omx_wa_off', '1' ) : delete_user_meta( $fr, 'omx_wa_off' );
			$msg = 'Loja atualizada.';
		}
	}
	$c     = dcwv_cfg();
	$lojas = dcwv_lojas();
	$prev  = isset( $_GET['prev_loja'], $_GET['prev_prod'] ) ? dcwv_foto( (int) $_GET['prev_loja'], (int) $_GET['prev_prod'] ) : null; // phpcs:ignore
	$semana = dcwv_escolher( $c['qtd'] );
	$dias  = array( 1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado', 7 => 'Domingo' );
	$n     = wp_nonce_field( 'dcwv', 'dcwv_n', true, false );
	echo '<div class="wrap dcwv"><h1>WhatsApp das lojas</h1><p>Toda semana, o dono de cada loja parceira recebe no WhatsApp a foto de produtos <b>já com a marca dele</b> e o link para pedir na loja dele.</p>';
	if ( '' !== $msg ) {
		echo '<div class="notice notice-info"><p>' . wp_kses_post( $msg ) . '</p></div>';
	}
	// Configuracao.
	echo '<h2>1. Conexão com o WhatsApp oficial (Meta)</h2><form method="post" class="dcwv-box">' . $n . '<input type="hidden" name="acao" value="salvar"><table class="form-table">' // phpcs:ignore
		. '<tr><th>Envio semanal ligado</th><td><label><input type="checkbox" name="ativo" value="1"' . checked( 1, (int) $c['ativo'], false ) . '> Sim</label></td></tr>'
		. '<tr><th>Dia e hora</th><td><select name="dia">';
	foreach ( $dias as $k => $v ) {
		echo '<option value="' . (int) $k . '"' . selected( (int) $c['dia'], $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select> a partir das <input type="number" name="hora" min="0" max="23" value="' . (int) $c['hora'] . '" style="width:70px">h</td></tr>'
		. '<tr><th>Produtos por semana</th><td><input type="number" name="qtd" min="1" max="3" value="' . (int) $c['qtd'] . '" style="width:70px"> <span class="description">(1 a 3; cada produto é uma mensagem)</span></td></tr>'
		. '<tr><th>ID do número (Phone number ID)</th><td><input type="text" name="phone" value="' . esc_attr( $c['phone'] ) . '" class="regular-text"></td></tr>'
		. '<tr><th>Token de acesso</th><td><input type="password" name="token" value="" class="regular-text" placeholder="' . ( '' !== $c['token'] ? 'salvo (deixe em branco para manter)' : 'cole o token permanente' ) . '" autocomplete="off"></td></tr>'
		. '<tr><th>Nome do modelo</th><td><input type="text" name="modelo" value="' . esc_attr( $c['modelo'] ) . '" class="regular-text"> idioma <input type="text" name="lingua" value="' . esc_attr( $c['lingua'] ) . '" style="width:80px"></td></tr>'
		. '<tr><th>Seu WhatsApp para testes</th><td><input type="text" name="teste" value="' . esc_attr( $c['teste'] ) . '" class="regular-text" placeholder="(11) 99999-9999"></td></tr>'
		. '<tr><th>Webhook (para o SAIR)</th><td><code>' . esc_html( rest_url( 'dc/v1/whats-webhook' ) ) . '</code><br>Token de verificação: <input type="text" name="verify" value="' . esc_attr( $c['verify'] ) . '" style="width:220px"></td></tr>'
		. '</table><p><button class="button button-primary">Salvar</button></p></form>';
	// Modelo para criar na Meta.
	echo '<details class="dcwv-box"><summary><b>Modelo para criar na Meta</b> (WhatsApp Manager › Modelos de mensagem › Criar: categoria Marketing, idioma Português (BR))</summary>'
		. '<p><b>Cabeçalho:</b> Imagem<br><b>Corpo:</b></p><pre style="background:#f6f7f7;padding:12px;white-space:pre-wrap">Olá, {{1}}! 👋' . "\n\n" . 'Já viu este produto com a sua marca? ✨' . "\n" . '*{{2}}*' . "\n\n" . 'Veja e peça na sua loja: {{3}}' . "\n\n" . 'Para não receber mais, responda SAIR.</pre>'
		. '<p>Exemplos para a Meta aprovar: {{1}} = Escola Exemplo, {{2}} = Caneca de cerâmica 325 ml, {{3}} = https://ouromoderno.giftbrand.com.br/produto/caneca/</p></details>';
	// Semana.
	echo '<h2>2. Produtos desta semana</h2><div class="dcwv-box"><p>Escolhidos sozinhos: com molde do Corel, no padrão das franquias, em estoque, mais novos primeiro e sem repetir nas últimas 8 semanas.</p><ul>';
	foreach ( $semana as $pid ) {
		echo '<li>' . esc_html( get_the_title( $pid ) ) . ' <span class="description">(SKU ' . esc_html( (string) get_post_meta( $pid, '_sku', true ) ) . ')</span></li>';
	}
	echo '</ul><form method="post" style="display:inline">' . $n . '<input type="hidden" name="acao" value="agora"><button class="button" onclick="return confirm(\'Mandar agora para todas as lojas?\')">Mandar esta semana agora</button></form></div>'; // phpcs:ignore
	// Previa e teste.
	$opt_l = '';
	foreach ( $lojas as $id => $lj ) {
		$opt_l .= '<option value="' . (int) $id . '">' . esc_html( $lj['nome'] ) . '</option>';
	}
	$opt_p = '';
	foreach ( $semana as $pid ) {
		$opt_p .= '<option value="' . (int) $pid . '">' . esc_html( get_the_title( $pid ) ) . '</option>';
	}
	echo '<h2>3. Prévia e teste</h2><div class="dcwv-box"><form method="get"><input type="hidden" name="page" value="dc-whats-lojas">Loja <select name="prev_loja">' . $opt_l . '</select> Produto <select name="prev_prod">' . $opt_p . '</select> <button class="button">Ver a foto</button></form>'; // phpcs:ignore
	if ( null !== $prev ) {
		echo is_wp_error( $prev ) ? '<p style="color:#b32d2e">' . esc_html( $prev->get_error_message() ) . '</p>' : '<p><img src="' . esc_url( $prev ) . '" style="max-width:420px;border:1px solid #ddd;border-radius:12px"></p>';
		echo '<form method="post">' . $n . '<input type="hidden" name="acao" value="teste"><input type="hidden" name="loja" value="' . (int) $_GET['prev_loja'] . '"><input type="hidden" name="prod" value="' . (int) $_GET['prev_prod'] . '"><button class="button button-primary">Mandar este teste para o meu WhatsApp</button></form>'; // phpcs:ignore
	}
	echo '</div>';
	// Lojas.
	echo '<h2>4. Lojas</h2><table class="widefat striped" style="max-width:900px"><thead><tr><th>Loja</th><th>WhatsApp</th><th>Recebe</th><th></th></tr></thead><tbody>';
	foreach ( $lojas as $id => $lj ) {
		echo '<tr><td>' . esc_html( $lj['nome'] ) . '</td><td>' . esc_html( $lj['tel'] ? '+' . $lj['tel'] : 'sem número' ) . '</td><td>' . ( $lj['off'] ? 'não' : ( $lj['tel'] ? 'sim' : '—' ) ) . '</td><td><form method="post">' . $n . '<input type="hidden" name="loja" value="' . (int) $id . '"><input type="hidden" name="acao" value="' . ( $lj['off'] ? 'on' : 'off' ) . '"><button class="button button-small">' . ( $lj['off'] ? 'Voltar a mandar' : 'Não mandar' ) . '</button></form></td></tr>'; // phpcs:ignore
	}
	echo '</tbody></table>';
	// Historico.
	$fila = get_option( 'dcwv_fila', array() );
	$aviso = (string) get_option( 'dcwv_aviso', '' );
	echo '<h2>5. Histórico</h2><p>Na fila agora: <b>' . ( is_array( $fila ) ? count( $fila ) : 0 ) . '</b>' . ( '' !== $aviso && is_array( $fila ) && $fila ? ' <span style="color:#B54708">&mdash; fila parada esperando: ' . esc_html( $aviso ) . '</span>' : '' ) . '</p><table class="widefat striped" style="max-width:1100px"><thead><tr><th>Quando</th><th>Loja</th><th>Produto</th><th>Resultado</th></tr></thead><tbody>';
	foreach ( array_slice( (array) get_option( 'dcwv_log', array() ), 0, 60 ) as $l ) {
		echo '<tr><td>' . esc_html( wp_date( 'd/m/Y H:i', (int) $l['t'] ) ) . '</td><td>' . esc_html( isset( $lojas[ $l['loja'] ] ) ? $lojas[ $l['loja'] ]['nome'] : '#' . $l['loja'] ) . '</td><td>' . esc_html( $l['prod'] ? get_the_title( $l['prod'] ) : '' ) . '</td><td style="color:' . ( $l['ok'] ? '#05603A' : '#B42318' ) . '">' . esc_html( $l['ok'] ? 'Enviado' : 'Erro: ' . $l['msg'] ) . '</td></tr>';
	}
	echo '</tbody></table></div><style>.dcwv-box{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:12px 18px;margin:8px 0 18px;max-width:1100px}.dcwv h2{margin-top:26px}</style>';
}
