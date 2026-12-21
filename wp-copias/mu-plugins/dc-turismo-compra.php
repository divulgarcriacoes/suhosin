<?php
/**
 * Compra direta do personalizador do Turismo (2026-12-14): o botão "Comprar direto" envia a arte feita,
 * o tecido, a unidade e a quantidade para o carrinho do WooCommerce, com o preço da escala (Ouro Moderno).
 * Os 4 produtos (sacola, estojo, nécessaire, porta-moedas) são criados na primeira compra, ocultos do catálogo.
 * O preço é sempre recalculado aqui (dcts_config), nunca vem do navegador.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dctc_produtos() {
	return array(
		'sacola'     => array( 'TUR-SACOLA', 'Sacola personalizada (Turismo)' ),
		'estojo'     => array( 'TUR-ESTOJO', 'Estojo com zíper personalizado (Turismo)' ),
		'necessaire' => array( 'TUR-NECESSAIRE', 'Nécessaire personalizada (Turismo)' ),
		'bolsinha'   => array( 'TUR-PORTA-MOEDAS', 'Porta-moedas personalizado (Turismo)' ),
		'camiseta'   => array( 'TUR-CAMISETA', 'Camiseta personalizada (painel)' ),
		'caneca'     => array( 'TUR-CANECA', 'Caneca personalizada (painel)' ),
		'kit'        => array( 'TUR-KIT', 'Kit escolar personalizado (painel)' ),
		'pasta'      => array( 'TUR-PASTA', 'Pasta escolar personalizada (painel)' ),
		'bolsa'      => array( 'TUR-BOLSA', 'Bolsa escolar personalizada (painel)' ),
		'mochila'    => array( 'TUR-MOCHILA', 'Mochila saco personalizada (painel)' ),
	);
}

function dctc_produto_id( $prod, $preco ) {
	$p = dctc_produtos();
	if ( ! isset( $p[ $prod ] ) || ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return 0;
	}
	$id = (int) wc_get_product_id_by_sku( $p[ $prod ][0] );
	if ( $id ) {
		return $id;
	}
	$pr = new WC_Product_Simple();
	$pr->set_name( $p[ $prod ][1] );
	$pr->set_sku( $p[ $prod ][0] );
	$pr->set_status( 'publish' );
	$pr->set_catalog_visibility( 'hidden' );
	$pr->set_regular_price( (string) $preco );
	$pr->set_manage_stock( false );
	$pr->set_sold_individually( false );
	return (int) $pr->save();
}

/* Preço unitário da escala para a quantidade pedida (mesma conta da tela). */
function dctc_preco( $prod, $tecido, $qtd, $sku = '', $cam = 0 ) {
	$GLOBALS['dcts_pasta']  = ( 'pasta' === $prod ) ? 1 : 0;
	$GLOBALS['dcts_prod']   = ( 'pasta' === $prod ) ? 'kit' : $prod;
	$GLOBALS['dcts_sku']    = $sku;
	$GLOBALS['dcts_cam']    = $cam;
	$GLOBALS['dcts_layout'] = 'novo';
	$c = function_exists( 'dcts_config' ) ? dcts_config() : array();
	if ( empty( $c['precos'][ $tecido ] ) ) {
		return array( 0, 0 );
	}
	$t = $c['precos'][ $tecido ];
	ksort( $t );
	$min = isset( $c['min'] ) ? (int) $c['min'] : 1;
	$v   = 0;
	foreach ( $t as $m => $val ) {
		if ( $qtd >= (int) $m ) {
			$v = (float) $val;
		}
	}
	return array( $v, $min );
}

function dctc_ajax() {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f:.]/i', '', (string) $_SERVER['REMOTE_ADDR'] ) : 'x'; // phpcs:ignore
	$key = 'dctc_rl_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 30 ) {
		wp_send_json_error( array( 'm' => 'Muitas tentativas. Tente de novo em alguns minutos.' ), 429 );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$prod   = isset( $_POST['prod'] ) ? sanitize_key( wp_unslash( $_POST['prod'] ) ) : ''; // phpcs:ignore
	$tecido = isset( $_POST['tecido'] ) && 'nylon' === $_POST['tecido'] ? 'nylon' : 'oxford'; // phpcs:ignore
	$qtd    = isset( $_POST['qtd'] ) ? absint( $_POST['qtd'] ) : 0; // phpcs:ignore
	$uni    = isset( $_POST['unidade'] ) ? sanitize_text_field( wp_unslash( $_POST['unidade'] ) ) : ''; // phpcs:ignore
	$sku    = in_array( $prod, array( 'mochila', 'camiseta' ), true ) && isset( $_POST['sku'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['sku'] ) ) : ''; // phpcs:ignore
	$cor    = in_array( $prod, array( 'mochila', 'camiseta' ), true ) && isset( $_POST['cor'] ) ? sanitize_text_field( wp_unslash( $_POST['cor'] ) ) : ''; // phpcs:ignore
	$corc   = 'mochila' === $prod && isset( $_POST['corc'] ) && preg_match( '/^#[0-9A-Fa-f]{6}$/', (string) wp_unslash( $_POST['corc'] ) ) ? strtoupper( (string) wp_unslash( $_POST['corc'] ) ) : ''; // phpcs:ignore
	$cam    = 'mochila' === $prod && ! empty( $_POST['cam'] ) && '1' === (string) $_POST['cam'] ? 1 : 0; // phpcs:ignore
	$pnome  = '';
	$forn   = '';
	if ( 'mochila' === $prod && function_exists( 'dcts_mochila_prods' ) ) {
		foreach ( dcts_mochila_prods( (bool) $cam ) as $q ) {
			if ( $q['sku'] === $sku ) {
				$pnome = ( $cam && 'KITMOCHILA' !== $q['sku'] ? 'KIT MOCHILA SACO NYLON + CAMISETA EM ALGODÃO - ' : '' ) . $q['nome'];
				foreach ( $q['cores'] as $cq ) {
					if ( ! empty( $cq['f'] ) && 0 === strcasecmp( $cq['n'], $cor ) ) {
						$forn = $cq['f'];
					}
				}
			}
		}
		if ( '' === $pnome ) {
			$sku = '';
		}
	}
	if ( 'camiseta' === $prod && '' !== $sku && function_exists( 'dcts_camiseta_prods' ) ) {
		foreach ( dcts_camiseta_prods() as $q ) {
			if ( $q['sku'] === $sku ) {
				$pnome = $q['nome'];
			}
		}
		if ( '' === $pnome ) {
			$sku = '';
		}
	}
	$img    = isset( $_POST['arte'] ) ? (string) wp_unslash( $_POST['arte'] ) : ''; // phpcs:ignore

	// Camiseta: quantidade por tamanho (P, M, G, GG, XGG); o total e a soma.
	$tams = array();
	if ( ( 'camiseta' === $prod || $cam ) && isset( $_POST['tams'] ) ) { // phpcs:ignore
		$tj = json_decode( (string) wp_unslash( $_POST['tams'] ), true ); // phpcs:ignore
		foreach ( $cam ? array( 'IP', 'IM', 'IG', 'IGG', 'P', 'M', 'G', 'GG' ) : array( 'P', 'M', 'G', 'GG', 'XGG' ) as $t ) {
			$n = is_array( $tj ) && isset( $tj[ $t ] ) ? min( 100000, absint( $tj[ $t ] ) ) : 0;
			if ( $n > 0 ) {
				$tams[ $t ] = $n;
			}
		}
		if ( $tams ) {
			if ( $cam && $qtd > 0 && $qtd !== array_sum( $tams ) ) {
			wp_send_json_error( array( 'm' => 'A soma dos tamanhos deve ser igual à quantidade do pedido.' ), 400 );
		}
		$qtd = array_sum( $tams );
		}
	}
	list( $preco, $min ) = dctc_preco( $prod, $tecido, $qtd, $sku, $cam );
	if ( $preco <= 0 ) {
		wp_send_json_error( array( 'm' => 'Produto inválido.' ), 400 );
	}
	if ( $qtd < $min ) {
		wp_send_json_error( array( 'm' => 'Pedido mínimo: ' . $min . ' unidades.' ), 400 );
	}
	if ( 0 !== strpos( $img, 'data:image/jpeg;base64,' ) || strlen( $img ) > 9000000 ) {
		wp_send_json_error( array( 'm' => 'Arte inválida.' ), 400 );
	}
	$bin = base64_decode( substr( $img, 23 ), true ); // phpcs:ignore
	$inf = $bin ? @getimagesizefromstring( $bin ) : false; // phpcs:ignore
	if ( ! $inf || 'image/jpeg' !== $inf['mime'] ) {
		wp_send_json_error( array( 'm' => 'Arte inválida.' ), 400 );
	}
	$up   = wp_upload_dir();
	$dir  = trailingslashit( $up['basedir'] ) . 'dcts-artes/' . gmdate( 'Y-m' );
	wp_mkdir_p( $dir );
	$nome = $prod . '-' . gmdate( 'Ymd-His' ) . '-' . wp_generate_password( 8, false ) . '.jpg';
	if ( false === file_put_contents( $dir . '/' . $nome, $bin ) ) { // phpcs:ignore
		wp_send_json_error( array( 'm' => 'Não foi possível salvar a arte.' ), 500 );
	}
	$url = trailingslashit( $up['baseurl'] ) . 'dcts-artes/' . gmdate( 'Y-m' ) . '/' . $nome;

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
	}
	$pid = dctc_produto_id( $prod, $preco );
	if ( $cam && function_exists( 'wc_get_product_id_by_sku' ) ) { // kit mochila + camiseta: usa o proprio produto cadastrado (minimo 10, faixas 10/25/50)
		$pk = (int) wc_get_product_id_by_sku( 'KITMOCHILA' );
		if ( $pk ) {
			$pid = $pk;
		}
	}
	if ( ! $pid || ! WC()->cart ) {
		wp_send_json_error( array( 'm' => 'Carrinho indisponível.' ), 500 );
	}
	$dados = array(
		'dcts'     => array( 'prod' => $prod, 'tecido' => $tecido, 'unidade' => $uni, 'arte' => $url, 'preco' => $preco, 'tams' => $tams, 'sku' => $sku, 'pnome' => $pnome, 'cor' => $cor, 'corc' => ( $cam ? $corc : '' ), 'cam' => $cam, 'forn' => $forn ),
		'dcts_uid' => md5( $url ),
	);
	$ok = WC()->cart->add_to_cart( $pid, $qtd, 0, array(), $dados );
	if ( ! $ok ) {
		wp_send_json_error( array( 'm' => 'Não foi possível adicionar ao carrinho.' ), 500 );
	}
	wp_send_json_success( array( 'url' => wc_get_cart_url() ) );
}
add_action( 'wp_ajax_dcts_comprar', 'dctc_ajax' );
add_action( 'wp_ajax_nopriv_dcts_comprar', 'dctc_ajax' );

/* Miniatura do item no carrinho e no checkout: a propria arte enviada (com o logo). */
add_filter(
	'woocommerce_cart_item_thumbnail',
	function ( $img, $item ) {
		if ( ! empty( $item['dcts']['arte'] ) ) {
			return '<img src="' . esc_url( $item['dcts']['arte'] ) . '" alt="Arte" width="64" height="64" style="width:64px;height:64px;object-fit:cover;border-radius:8px;display:block" loading="lazy">';
		}
		return $img;
	},
	20,
	2
);

/* Checkout: o resumo usa a imagem do produto (snippet do checkout); troca pela arte. */
add_filter(
	'woocommerce_cart_item_name',
	function ( $name, $item ) {
		if ( empty( $item['dcts']['arte'] ) || false === strpos( (string) $name, 'dc-cr-item' ) ) {
			return $name;
		}
		$im = '<img alt="Arte" width="112" height="112" src="' . esc_url( $item['dcts']['arte'] ) . '">';
		return preg_replace( '#<picture.*?</picture>|<img[^>]*>#s', $im, (string) $name, 1 );
	},
	100,
	2
);

/* Preço da escala no carrinho (prioridade alta, depois dos outros ajustes de preço do site). */
add_action(
	'woocommerce_before_calculate_totals',
	function ( $cart ) {
		if ( ! $cart || ( is_admin() && ! defined( 'DOING_AJAX' ) ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $it ) {
			if ( empty( $it['dcts'] ) ) {
				continue;
			}
			list( $p ) = dctc_preco( $it['dcts']['prod'], $it['dcts']['tecido'], (int) $it['quantity'], (string) ( $it['dcts']['sku'] ?? '' ), (int) ( $it['dcts']['cam'] ?? 0 ) );
			if ( $p > 0 ) {
				$it['data']->set_price( $p );
			}
		}
	},
	9999
);

add_filter(
	'woocommerce_get_item_data',
	function ( $data, $it ) {
		if ( ! empty( $it['dcts'] ) ) {
			if ( ! empty( $it['dcts']['pnome'] ) ) {
				$data[] = array( 'key' => 'Produto', 'value' => esc_html( 'SKU ' . $it['dcts']['sku'] . ' - ' . $it['dcts']['pnome'] ) );
			}
			if ( ! empty( $it['dcts']['cam'] ) ) {
				$data[] = array( 'key' => 'Camiseta', 'value' => esc_html( 'incluída' . ( ! empty( $it['dcts']['corc'] ) ? ' - cor ' . $it['dcts']['corc'] : '' ) ) );
			}
			if ( ! empty( $it['dcts']['cor'] ) ) {
				$data[] = array( 'key' => 'camiseta' === $it['dcts']['prod'] ? 'Cor da camiseta' : 'Cor da mochila', 'value' => esc_html( $it['dcts']['cor'] ) );
			}
			if ( ! in_array( $it['dcts']['prod'], array( 'camiseta', 'caneca', 'kit', 'pasta', 'bolsa', 'mochila' ), true ) ) {
				$data[] = array( 'key' => 'Tecido', 'value' => 'nylon' === $it['dcts']['tecido'] ? 'Nylon 300' : 'Oxford' );
			}
			if ( ! empty( $it['dcts']['tams'] ) ) {
				$tx = array();
				foreach ( $it['dcts']['tams'] as $t => $n ) {
					$tx[] = ( 'I' === $t[0] ? 'Infantil ' . substr( $t, 1 ) : $t ) . ': ' . (int) $n;
				}
				$data[] = array( 'key' => 'Tamanhos', 'value' => esc_html( implode( ' · ', $tx ) ) );
			}
			if ( '' !== $it['dcts']['unidade'] ) {
				$data[] = array( 'key' => 'Unidade', 'value' => esc_html( $it['dcts']['unidade'] ) );
			}
			$data[] = array( 'key' => 'Arte', 'value' => '<a href="' . esc_url( $it['dcts']['arte'] ) . '" target="_blank" rel="noopener">ver a arte</a>' );
		}
		return $data;
	},
	10,
	2
);

add_filter(
	'woocommerce_cart_item_thumbnail',
	function ( $img, $it ) {
		if ( ! empty( $it['dcts']['arte'] ) ) {
			return '<img src="' . esc_url( $it['dcts']['arte'] ) . '" alt="Arte" style="width:90px;height:auto;border-radius:8px">';
		}
		return $img;
	},
	10,
	2
);

add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $item, $key, $values ) {
		if ( ! empty( $values['dcts'] ) ) {
			if ( ! empty( $values['dcts']['pnome'] ) ) {
				$item->add_meta_data( 'Produto', 'SKU ' . $values['dcts']['sku'] . ' - ' . $values['dcts']['pnome'] );
			}
			if ( ! empty( $values['dcts']['forn'] ) ) {
				$item->add_meta_data( '_dcts_fornecedor', $values['dcts']['forn'] );
			}
			if ( ! empty( $values['dcts']['cam'] ) ) {
				$item->add_meta_data( 'Camiseta', 'incluída' . ( ! empty( $values['dcts']['corc'] ) ? ' - cor ' . $values['dcts']['corc'] : '' ) );
			}
			if ( ! empty( $values['dcts']['cor'] ) ) {
				$item->add_meta_data( 'camiseta' === $values['dcts']['prod'] ? 'Cor da camiseta' : 'Cor da mochila', $values['dcts']['cor'] );
			}
			if ( ! in_array( $values['dcts']['prod'], array( 'camiseta', 'caneca', 'kit', 'pasta', 'bolsa', 'mochila' ), true ) ) {
				$item->add_meta_data( 'Tecido', 'nylon' === $values['dcts']['tecido'] ? 'Nylon 300' : 'Oxford' );
			}
			if ( ! empty( $values['dcts']['tams'] ) ) {
				$tx = array();
				foreach ( $values['dcts']['tams'] as $t => $n ) {
					$tx[] = ( 'I' === $t[0] ? 'Infantil ' . substr( $t, 1 ) : $t ) . ': ' . (int) $n;
				}
				$item->add_meta_data( 'Tamanhos', implode( ' · ', $tx ) );
			}
			if ( '' !== $values['dcts']['unidade'] ) {
				$item->add_meta_data( 'Unidade', $values['dcts']['unidade'] );
			}
			$item->add_meta_data( 'Arte (link)', $values['dcts']['arte'] );
		}
	},
	10,
	3
);

/* Kit mochila saco + camiseta: pedido minimo 10 un (o minimo geral da categoria e 15). */
add_filter(
	'dc_moq_min_qty',
	function ( $min, $pid ) {
		if ( function_exists( 'wc_get_product_id_by_sku' ) && (int) $pid === (int) wc_get_product_id_by_sku( 'KITMOCHILA' ) ) {
			return 10;
		}
		return $min;
	},
	10,
	2
);

/* Itens antigos do kit (que entraram como Mochila saco personalizada (painel), minimo 15): passam para o produto do kit. */
add_filter(
	'woocommerce_get_cart_item_from_session',
	function ( $item, $values ) {
		if ( ! empty( $item['dcts']['cam'] ) && function_exists( 'wc_get_product_id_by_sku' ) ) {
			$k = (int) wc_get_product_id_by_sku( 'KITMOCHILA' );
			if ( $k && (int) $item['product_id'] !== $k ) {
				$p = wc_get_product( $k );
				if ( $p ) {
					$item['product_id'] = $k;
					$item['data']       = $p;
				}
			}
		}
		return $item;
	},
	5,
	2
);

/* Pedido minimo do item de arte = o do personalizador (ex.: kit escolar 5), nao o do produto base (21/12). */
add_filter(
	'dc_moq_min_qty',
	function ( $min, $pid ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! function_exists( 'dctc_preco' ) ) {
			return $min;
		}
		foreach ( WC()->cart->get_cart() as $it ) {
			if ( (int) $it['product_id'] === (int) $pid && ! empty( $it['dcts']['prod'] ) ) {
				$mc = dctc_preco( (string) $it['dcts']['prod'], (string) ( $it['dcts']['tecido'] ?? 'oxford' ), (int) $it['quantity'], (string) ( $it['dcts']['sku'] ?? '' ), (int) ( $it['dcts']['cam'] ?? 0 ) );
				if ( ! empty( $mc[1] ) ) {
					return (int) $mc[1];
				}
			}
		}
		return $min;
	},
	10,
	2
);

/* Item de arte que nao pode mais ser comprado (indisponivel ou abaixo do minimo): sai sozinho do carrinho, com aviso claro, e o checkout nao trava. */
add_action(
	'woocommerce_check_cart_items',
	function () {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $k => $it ) {
			if ( empty( $it['dcts'] ) || empty( $it['data'] ) ) {
				continue;
			}
			$min = class_exists( 'DC_Min_Order_Qty' ) ? (int) DC_Min_Order_Qty::min_qty_for_product( $it['product_id'] ) : 0;
			if ( function_exists( 'dctc_preco' ) ) { // 21/12: o minimo e o do personalizador (ex.: kit escolar 5), nao o do produto base
				$mc  = dctc_preco( (string) $it['dcts']['prod'], (string) $it['dcts']['tecido'], (int) $it['quantity'], (string) ( $it['dcts']['sku'] ?? '' ), (int) ( $it['dcts']['cam'] ?? 0 ) );
				$min = ! empty( $mc[1] ) ? (int) $mc[1] : $min;
			}
			if ( ! $it['data']->is_purchasable() || ( $min > 0 && (int) $it['quantity'] < $min ) ) {
				$nome = ! empty( $it['dcts']['pnome'] ) ? $it['dcts']['pnome'] : $it['data']->get_name();
				WC()->cart->remove_cart_item( $k );
				wc_add_notice( sprintf( 'O item "%s" foi tirado do carrinho porque não pode mais ser comprado nessa quantidade. Monte a arte de novo para continuar.', $nome ), 'notice' );
			}
		}
	},
	1
);
