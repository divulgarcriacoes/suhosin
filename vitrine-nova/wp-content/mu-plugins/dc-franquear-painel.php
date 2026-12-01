<?php
/*
 * Painel da Franquear em divulgarcriacoes.com.br/painel-franquear/ (o /painel-matriz/ continua so da Ouro Moderno).
 * - Usa o mesmo painel da Matriz (plugin dc-ouro-moderno), com a marca da Franquear (logo, roxo e grafite).
 * - Separacao das redes: conta de rede com omx_rede = 'franquear' (e as unidades filhas dela, omx_parent) e da Franquear.
 *   No /painel-franquear/ so aparecem as contas da Franquear; no /painel-matriz/ (e no wp-admin) elas nao aparecem.
 *   O filtro age so nas consultas do painel que leem os campos omx_* das contas e a marca _dcom_franquia dos pedidos.
 * - Contas da Diretoria/Equipe da Franquear: papeis dcfq_diretoria e dcfq_equipe (so o painel da Franquear, sem wp-admin).
 * - Cadastro feito em franquear.giftbrand.com.br: a conta nova ja nasce como rede da Franquear.
 * - No painel: as 6 versoes do logo da Franquear para baixar.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DCFQ_PAINEL', '/painel-franquear/' );

/* Papeis (uma vez). */
add_action(
	'init',
	function () {
		if ( '1' === (string) get_option( 'dcfq_roles_v' ) ) {
			return;
		}
		add_role( 'dcfq_diretoria', 'Diretoria Franquear', array( 'read' => true, 'dcmx_ver' => true, 'dcmx_config' => true, 'dcfq' => true ) );
		add_role( 'dcfq_equipe', 'Equipe Franquear', array( 'read' => true, 'dcmx_ver' => true, 'dcfq' => true ) );
		update_option( 'dcfq_roles_v', '1', false );
	},
	5
);

function dcfq_so_painel( $user = null ) {
	if ( null === $user ) {
		$user = wp_get_current_user();
	}
	if ( ! ( $user instanceof \WP_User ) || ! $user->exists() || user_can( $user, 'manage_options' ) ) {
		return false;
	}
	return (bool) array_intersect( array( 'dcfq_diretoria', 'dcfq_equipe' ), (array) $user->roles );
}

/* ---------- Contas da rede Franquear ---------- */

function dcfq_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	global $wpdb;
	$GLOBALS['dcfq_sem_filtro'] = true;
	$pais = array_map( 'intval', (array) $wpdb->get_col( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'omx_rede' AND meta_value = 'franquear'" ) ); // phpcs:ignore
	$ids  = $pais;
	if ( $pais ) {
		$fil = (array) $wpdb->get_col( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'omx_parent' AND meta_value IN ('" . implode( "','", $pais ) . "')" ); // phpcs:ignore
		$ids = array_values( array_unique( array_merge( $ids, array_map( 'intval', $fil ) ) ) );
	}
	$GLOBALS['dcfq_sem_filtro'] = false;
	return $ids;
}

/* Rede do painel aberto: 'franquear', 'ouro' ou '' (fora do painel). */
function dcfq_ctx() {
	return isset( $GLOBALS['dcfq_ctx'] ) ? (string) $GLOBALS['dcfq_ctx'] : '';
}

add_filter(
	'query',
	function ( $sql ) {
		$ctx = dcfq_ctx();
		if ( '' === $ctx || ! empty( $GLOBALS['dcfq_sem_filtro'] ) || ! is_string( $sql ) ) {
			return $sql;
		}
		global $wpdb;
		// Pedidos marcados com a loja de uma franquia.
		if ( false !== strpos( $sql, "meta_key = '_dcom_franquia' AND meta_value <> ''" ) ) {
			$ids = dcfq_ids();
			if ( 'franquear' === $ctx || $ids ) {
				$lst = $ids ? "'" . implode( "','", $ids ) . "'" : "'0'";
				$sql = str_replace( "meta_key = '_dcom_franquia' AND meta_value <> ''", "meta_key = '_dcom_franquia' AND meta_value <> '' AND meta_value " . ( 'franquear' === $ctx ? 'IN' : 'NOT IN' ) . ' (' . $lst . ')', $sql );
			}
			return $sql;
		}
		// Campos omx_* das contas (lista de franquias, aprovadas, unidades, pendentes, comissoes).
		$t = $wpdb->usermeta;
		if ( false === strpos( $sql, "'omx_" ) || false === strpos( $sql, $t ) || false !== strpos( $sql, $wpdb->users . '.ID = ' . $t ) ) {
			return $sql;
		}
		$ids = dcfq_ids();
		if ( 'ouro' === $ctx && ! $ids ) {
			return $sql;
		}
		$cond = 'user_id ' . ( 'franquear' === $ctx ? 'IN' : 'NOT IN' ) . ' (' . ( $ids ? implode( ',', $ids ) : '0' ) . ')';
		return preg_replace_callback(
			'/\b(FROM|JOIN)\s+' . preg_quote( $t, '/' ) . '\b(?:\s+(?:AS\s+)?(?!(?:WHERE|ON|GROUP|ORDER|LIMIT|INNER|LEFT|RIGHT|JOIN|USING)\b)([A-Za-z_][A-Za-z0-9_]*))?/i',
			function ( $m ) use ( $t, $cond ) {
				return $m[1] . ' (SELECT * FROM ' . $t . ' WHERE ' . $cond . ') ' . ( ! empty( $m[2] ) ? $m[2] : 'dcfq_um' );
			},
			$sql
		);
	},
	1
);

/* Painel da Ouro (/painel-matriz/ e wp-admin): sem as contas da Franquear. Quem e da Franquear vai para o painel dela. */
add_action(
	'init',
	function () {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore
		$path = untrailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		$adm  = is_admin() && isset( $_GET['page'] ) && 'dcmx' === $_GET['page']; // phpcs:ignore
		if ( '/painel-matriz' === $path || $adm ) {
			if ( dcfq_so_painel() ) {
				wp_safe_redirect( home_url( DCFQ_PAINEL ) );
				exit;
			}
			$GLOBALS['dcfq_ctx'] = 'ouro';
		}
	},
	20
);

/* ---------- /painel-franquear/ ---------- */

function dcfq_logos() {
	return array(
		122256 => 'Vertical branco',
		122257 => 'Vertical colorido (fundo escuro)',
		122258 => 'Vertical colorido',
		122259 => 'Horizontal branco',
		122260 => 'Horizontal colorido (fundo escuro)',
		122261 => 'Horizontal colorido',
	);
}

function dcfq_logos_html() {
	$h = '';
	foreach ( dcfq_logos() as $id => $nome ) {
		$u = (string) wp_get_attachment_url( $id );
		if ( '' === $u ) {
			continue;
		}
		$esc = false !== stripos( $nome, 'branco' ) || false !== stripos( $nome, 'escuro' );
		$h  .= '<a class="dcfq-lg" href="' . esc_url( $u ) . '" download target="_blank" rel="noopener"><span style="background:' . ( $esc ? '#373B3E' : '#FFFFFF' ) . '"><img src="' . esc_url( $u ) . '" alt="' . esc_attr( $nome ) . '" loading="lazy"></span><b>' . esc_html( $nome ) . '</b><em>Baixar PNG</em></a>';
	}
	return '<style>.dcfq-lgs{background:#fff;border:1px solid #E7E9F0;border-radius:16px;padding:16px 18px;margin:0 0 18px}.dcfq-lgs h3{margin:0 0 4px;font-size:16px;color:#373B3E}.dcfq-lgs p{margin:0 0 12px;color:#667085;font-size:13px}.dcfq-g{display:grid;grid-template-columns:repeat(6,1fr);gap:12px}.dcfq-lg{display:flex;flex-direction:column;gap:6px;text-decoration:none!important;color:#101828!important}.dcfq-lg span{display:flex!important;align-items:center!important;justify-content:center!important;text-align:center;width:100%;height:170px;box-sizing:border-box;overflow:hidden;border-radius:12px;border:1px solid #E7E9F0;padding:18px}.dcfq-lg img{display:block;margin:0 auto!important;width:auto!important;height:auto!important;max-width:78%!important;max-height:110px!important;object-fit:contain}.dcfq-lg b{font-size:12.5px;line-height:1.25}.dcfq-lg em{font-style:normal;font-size:12px;color:#6E69D9;font-weight:700}@media(max-width:1000px){.dcfq-g{grid-template-columns:repeat(3,1fr)}}@media(max-width:560px){.dcfq-g{grid-template-columns:repeat(2,1fr)}}</style>'
		. '<div class="dcfq-lgs"><h3>Logos da Franquear</h3><p>As 6 vers&otilde;es oficiais do logo, para artes, brindes e materiais da rede.</p><div class="dcfq-g">' . $h . '</div></div>';
}

function dcfq_telas_ouro() {
	return array( 'campanhas', 'materiais', 'pedidosarte', 'estampas' );
}

/* Marca da Franquear no HTML do painel. */
function dcfq_marca( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$html = str_replace(
		array( 'uploads/2026/11/original-1.webp', 'https://ouromoderno.giftbrand.com.br/', '/painel-matriz/', 'Painel da Matriz', 'Matriz Ouro Moderno', 'Ouro Moderno', 'Diretoria Franquear', '#F5B400', 'rgba(245,180,0', '#0B1F3F', '#0B2A5B', '#07142b', 'rgba(11,31,63', '#D9B45A', '#C9A24A', '#B98F34', '#8A6D1F', '#F3E6C4', '#FFF8E1', '#F5C451', '#5B4300' ),
		array( 'uploads/2026/11/5.png', 'https://franquear.giftbrand.com.br/', DCFQ_PAINEL, 'Painel da Franquear', 'Matriz Franquear', 'Franquear', 'Diretoria Franquear', '#8480EC', 'rgba(132,128,236', '#373B3E', '#373B3E', '#26282B', 'rgba(55,59,62', '#8480EC', '#7C78E6', '#6E69D9', '#4E4A9E', '#E4E3FB', '#F0EFFD', '#B9B6F5', '#3B3880' ),
		$html
	);
	$html = str_replace( 'alt="Franquear" width="1013" height="171"', 'alt="Franquear" width="1013" height="249"', $html );
	// Logos no Dashboard (tela inicial), antes do cabecalho "Ola, Matriz!".
	if ( empty( $_GET['tela'] ) ) { // phpcs:ignore
		$p = strpos( $html, '<div class="dcmx-hd">' );
		if ( false !== $p ) {
			$html = substr( $html, 0, $p ) . dcfq_logos_html() . substr( $html, $p );
		}
	}
	return $html;
}

add_action(
	'template_redirect',
	function () {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore
		$path = untrailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		if ( untrailingslashit( DCFQ_PAINEL ) !== $path ) {
			if ( dcfq_so_painel() && function_exists( 'is_account_page' ) && is_account_page()
				&& ! ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'customer-logout' ) || is_wc_endpoint_url( 'lost-password' ) ) ) ) {
				wp_safe_redirect( home_url( DCFQ_PAINEL ) );
				exit;
			}
			return;
		}
		if ( ! is_user_logged_in() ) {
			$login = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( home_url( DCFQ_PAINEL ) ), $login ) );
			exit;
		}
		if ( ! ( current_user_can( 'manage_options' ) || dcfq_so_painel() ) || ! function_exists( 'dcmx_pagina' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		// Telas que hoje sao da Ouro Moderno (campanhas, materiais, pedidos de arte e estampas sao da rede Ouro): fora do painel da Franquear.
		$tela = isset( $_GET['tela'] ) ? sanitize_key( wp_unslash( $_GET['tela'] ) ) : ''; // phpcs:ignore
		if ( in_array( $tela, dcfq_telas_ouro(), true ) ) {
			wp_safe_redirect( home_url( DCFQ_PAINEL ) );
			exit;
		}
		$GLOBALS['dcfq_ctx'] = 'franquear';
		// Mesmo painel da Matriz (dcmx_pagina), desenhado aqui com a marca da Franquear.
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		// A API e a chave do sistema da Ouro Moderno nao aparecem (nem podem ser trocadas) no painel da Franquear.
		unset( $_POST['dcom_api_n'], $_POST['dcom_api_nova'], $_POST['dcom_api_aprova'] );
		ob_start();
		dcmx_pagina();
		$html = (string) ob_get_clean();
		$html = (string) preg_replace( '#<a[^>]*href="[^"]*[?&](?:amp;|\#038;)?tela=(?:' . implode( '|', dcfq_telas_ouro() ) . ')[^"]*"[^>]*>.*?</a>#s', '', $html );
		$html = (string) preg_replace( '#<form method="post" class="dcmx-cfg" style="margin-top:16px;max-width:760px">.*?(?:</tbody></table></div></div>|chamou a API\.</p></div>)#s', '', $html );
		echo dcfq_marca( // phpcs:ignore
			'<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Painel da Franquear</title>'
			. '<style>html,body{margin:0;padding:0;background:#F4F5F8}body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;font-size:14px;color:#101828}'
			. '.dcmx{margin:0!important;min-height:100vh;display:flex;flex-direction:column}.dcmx-wrap{flex:1}'
			. '.notice{background:#fff;border-left:4px solid #12805C;border-radius:10px;padding:2px 14px;margin:0 0 14px}'
			. '.dcmx-cfg input[type=text]{min-height:38px;border:1px solid #D0D5DD;border-radius:10px;padding:0 10px}.dcmx-cfg .button-primary{border:0;border-radius:10px;cursor:pointer}'
			. '</style></head><body>' . $html . '</body></html>'
		);
		exit;
	},
	-1
);

/* Redirecionamentos e e-mails de aprovacao feitos dentro do painel da Franquear. */
add_filter(
	'wp_redirect',
	function ( $loc ) {
		return 'franquear' === dcfq_ctx() ? str_replace( '/painel-matriz/', DCFQ_PAINEL, (string) $loc ) : $loc;
	},
	50
);
add_filter(
	'wp_mail',
	function ( $a ) {
		if ( 'franquear' !== dcfq_ctx() ) {
			return $a;
		}
		$de   = array( 'uploads/2026/11/original-1.webp', 'https://ouromoderno.giftbrand.com.br/', 'Ouro Moderno', '#F5B400', '#0B2A5B' );
		$para = array( 'uploads/2026/11/5.png', 'https://franquear.giftbrand.com.br/', 'Franquear', '#8480EC', '#373B3E' );
		foreach ( array( 'subject', 'message' ) as $k ) {
			if ( isset( $a[ $k ] ) && is_string( $a[ $k ] ) ) {
				$a[ $k ] = str_replace( $de, $para, $a[ $k ] );
			}
		}
		if ( isset( $a['headers'] ) ) {
			$a['headers'] = is_array( $a['headers'] ) ? array_map(
				function ( $h ) use ( $de, $para ) {
					return str_replace( $de, $para, (string) $h );
				},
				$a['headers']
			) : str_replace( $de, $para, (string) $a['headers'] );
		}
		return $a;
	},
	5
);

/* Diretoria/Equipe da Franquear: login vai ao painel, sem barra de administracao e sem wp-admin. */
add_filter(
	'login_redirect',
	function ( $to, $req, $user ) {
		return ( $user instanceof \WP_User && dcfq_so_painel( $user ) ) ? home_url( DCFQ_PAINEL ) : $to;
	},
	30,
	3
);
add_filter(
	'woocommerce_login_redirect',
	function ( $to, $user ) {
		return ( $user instanceof \WP_User && dcfq_so_painel( $user ) ) ? home_url( DCFQ_PAINEL ) : $to;
	},
	30,
	2
);
add_filter(
	'show_admin_bar',
	function ( $s ) {
		return dcfq_so_painel() ? false : $s;
	},
	30
);
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ! dcfq_so_painel() ) {
			return;
		}
		wp_safe_redirect( home_url( DCFQ_PAINEL ) );
		exit;
	},
	1
);

/* Cadastro feito no endereco da Franquear: a conta nasce como rede da Franquear. */
add_action(
	'user_register',
	function ( $uid ) {
		$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
		if ( 'franquear.giftbrand.com.br' === $h ) {
			update_user_meta( (int) $uid, 'omx_rede', 'franquear' );
		}
	},
	5
);
