<?php
/**
 * Prazo de produção das lojas Giftbrand (20/12/2026).
 * Regra: padrão 10 dias úteis após a confirmação da compra e do pagamento.
 * Exceções na opção dcprazo_regras: array( 'padrao' => 10, 'sku' => array( '30500' => 12 ), 'cat' => array( 'slug-da-categoria' => 15 ) ).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Dias úteis de produção de um produto (SKU, depois categoria, depois padrão). */
function dcprazo_dias( $product_id = 0 ) {
	$r   = get_option( 'dcprazo_regras', array() );
	$r   = is_array( $r ) ? $r : array();
	$dias = isset( $r['padrao'] ) ? (int) $r['padrao'] : 10;
	if ( $product_id > 0 ) {
		$sku = (string) get_post_meta( $product_id, '_sku', true );
		if ( '' !== $sku && ! empty( $r['sku'][ $sku ] ) ) {
			return (int) $r['sku'][ $sku ];
		}
		if ( ! empty( $r['cat'] ) && is_array( $r['cat'] ) ) {
			$ts = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'slugs' ) );
			if ( is_array( $ts ) ) {
				foreach ( $ts as $s ) {
					if ( ! empty( $r['cat'][ $s ] ) ) {
						return (int) $r['cat'][ $s ];
					}
				}
			}
		}
	}
	return $dias;
}

/** Data = hoje + N dias úteis (sem sábado, domingo e feriados nacionais fixos). */
function dcprazo_data( $dias ) {
	$fer = array( '01-01', '04-21', '05-01', '09-07', '10-12', '11-02', '11-15', '11-20', '12-25' );
	$d   = new DateTime( 'now', wp_timezone() );
	$n   = 0;
	while ( $n < (int) $dias ) {
		$d->modify( '+1 day' );
		if ( (int) $d->format( 'N' ) < 6 && ! in_array( $d->format( 'm-d' ), $fer, true ) ) {
			$n++;
		}
	}
	return $d->format( 'd/m' );
}

/** Texto curto para cartões e produto: a data é recalculada no navegador (a página pode estar em cache). */
function dcprazo_span( $product_id = 0 ) {
	static $js = false;
	$d   = dcprazo_dias( $product_id );
	$out = 'Comprando hoje, seu pedido vai ser postado até o dia <b class="dcprazo-d" data-d="' . (int) $d . '">' . esc_html( dcprazo_data( $d ) ) . '</b> nos Correios';
	if ( ! $js ) {
		$js   = true;
		$out .= '<script>(function(){var F=["01-01","04-21","05-01","09-07","10-12","11-02","11-15","11-20","12-25"];function p(n){return(n<10?"0":"")+n;}function f(){var e=document.querySelectorAll(".dcprazo-d");for(var i=0;i<e.length;i++){var N=+e[i].getAttribute("data-d"),d=new Date(),c=0;while(c<N){d.setDate(d.getDate()+1);var w=d.getDay();if(w!==0&&w!==6&&F.indexOf(p(d.getMonth()+1)+"-"+p(d.getDate()))<0){c++;}}e[i].textContent=p(d.getDate())+"/"+p(d.getMonth()+1);}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",f);}else{f();}})();</script>';
	}
	return $out;
}

function dcprazo_texto( $product_id = 0 ) {
	$d = dcprazo_dias( $product_id );
	return 'Prazo de produção: ' . $d . ' dias úteis após a confirmação da compra e do pagamento, mais o prazo de envio.';
}

function dcprazo_html( $product_id = 0, $estilo = '' ) {
	return '<p class="dcprazo" style="margin:12px 0 0;padding:10px 14px;border-radius:12px;background:#F2F5FA;color:#1B2433;font-size:14px;font-weight:600;line-height:1.4;' . esc_attr( $estilo ) . '">' . dcprazo_span( $product_id ) . '<br><span style="font-weight:500;font-size:13px">' . esc_html( dcprazo_texto( $product_id ) ) . '</span></p>' . dcabv_selo( $product_id );
}

/** Selo ABVTEX Ouro (20/12): produtos da categoria Camisetas e personalizador da camiseta. Imagem 123914. */
function dcabv_selo( $product_id = 0 ) {
	$ok = false;
	if ( $product_id > 0 ) {
		$ok = has_term( 'camisetas', 'product_cat', $product_id );
	} elseif ( ! empty( $GLOBALS['dcts_prod'] ) && 'camiseta' === $GLOBALS['dcts_prod'] ) {
		$ok = true;
	}
	if ( ! $ok ) {
		return '';
	}
	return '<div class="dcabv" style="display:flex;align-items:center;gap:12px;margin:12px 0 0"><img src="/wp-content/uploads/2026/12/EMPRESA-CERTIFICADA.png" alt="Empresa certificada ABVTEX Ouro" width="84" height="84" loading="lazy" style="width:84px;height:auto"><span style="font-size:13px;color:#1B2433;font-weight:600;line-height:1.35">Empresa certificada ABVTEX Ouro<br><span style="font-weight:500;color:#5B6478">em responsabilidade social</span></span></div>';
}

// Página do produto.
$dcprazo_produto = function () {
	static $feito = array();
	global $product;
	if ( $product && empty( $feito[ $product->get_id() ] ) ) {
		$feito[ $product->get_id() ] = 1;
		echo dcprazo_html( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
};
add_action( 'woocommerce_before_add_to_cart_form', $dcprazo_produto, 20 );
add_action( 'woocommerce_single_product_summary', $dcprazo_produto, 35 );

// Carrinho e finalização.
add_action( 'woocommerce_after_cart_table', function () {
	echo dcprazo_html(); // phpcs:ignore WordPress.Security.EscapeOutput
} );
add_action( 'woocommerce_review_order_before_payment', function () {
	echo dcprazo_html(); // phpcs:ignore WordPress.Security.EscapeOutput
} );

// Grava o prazo no pedido (maior prazo entre os itens) e mostra no pedido e nos e-mails.
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	$max = dcprazo_dias();
	foreach ( $order->get_items() as $it ) {
		$max = max( $max, dcprazo_dias( (int) $it->get_product_id() ) );
	}
	$order->update_meta_data( '_dc_prazo_producao_dias', $max );
}, 20 );
$dcprazo_pedido = function ( $order ) {
	if ( ! is_object( $order ) ) {
		return;
	}
	$d = (int) $order->get_meta( '_dc_prazo_producao_dias' );
	if ( $d > 0 ) {
		echo '<p><strong>Prazo de produção:</strong> ' . (int) $d . ' dias úteis após a confirmação da compra e do pagamento, mais o prazo de envio.</p>';
	}
};
add_action( 'woocommerce_order_details_after_order_table', $dcprazo_pedido );
add_action( 'woocommerce_email_after_order_table', $dcprazo_pedido );
add_action( 'woocommerce_admin_order_data_after_order_details', $dcprazo_pedido );
