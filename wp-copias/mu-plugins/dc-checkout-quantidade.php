<?php
/**
 * Checkout: botoes - e + na quantidade de cada linha do "Seu pedido" (21/12/2026).
 * O preco da escala e recalculado pelo carrinho (dc-turismo-compra.php) e o frete e cotado de novo.
 * Respeita o pedido minimo (do personalizador, nos itens de arte). Itens com quantidade por tamanho
 * (camisetas) ficam sem os botoes: mudar o total desmancharia a distribuicao por tamanho.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcqt_min( $it ) {
	$min = class_exists( 'DC_Min_Order_Qty' ) ? (int) DC_Min_Order_Qty::min_qty_for_product( (int) $it['product_id'] ) : 1;
	if ( ! empty( $it['dcts']['prod'] ) && function_exists( 'dctc_preco' ) ) {
		$mc = dctc_preco( (string) $it['dcts']['prod'], (string) ( $it['dcts']['tecido'] ?? 'oxford' ), (int) $it['quantity'], (string) ( $it['dcts']['sku'] ?? '' ), (int) ( $it['dcts']['cam'] ?? 0 ) );
		if ( ! empty( $mc[1] ) ) {
			$min = (int) $mc[1];
		}
	}
	return max( 1, $min );
}

add_filter(
	'woocommerce_checkout_cart_item_quantity',
	function ( $html, $item, $key ) {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
			return $html;
		}
		if ( ! empty( $item['dcts']['tams'] ) || ( ! empty( $item['dcts']['cam'] ) ) ) {
			return $html;
		}
		$q   = (int) $item['quantity'];
		$min = dcqt_min( $item );
		return '<span class="dc-qt" data-k="' . esc_attr( $key ) . '" data-min="' . (int) $min . '">'
			. '<button type="button" class="dc-qt-b" data-d="-1" aria-label="Diminuir a quantidade">&minus;</button>'
			. '<input type="number" class="dc-qt-i" value="' . (int) $q . '" min="' . (int) $min . '" step="1" inputmode="numeric" aria-label="Quantidade">'
			. '<button type="button" class="dc-qt-b" data-d="1" aria-label="Aumentar a quantidade">+</button></span>';
	},
	99,
	3
);

function dcqt_ajax() {
	$key = isset( $_POST['k'] ) ? sanitize_text_field( wp_unslash( $_POST['k'] ) ) : ''; // phpcs:ignore
	$qtd = isset( $_POST['q'] ) ? absint( $_POST['q'] ) : 0; // phpcs:ignore
	if ( ! function_exists( 'WC' ) || ! WC()->cart || '' === $key ) {
		wp_send_json_error( array( 'm' => 'Carrinho indisponivel.' ), 400 );
	}
	$cart = WC()->cart->get_cart();
	if ( empty( $cart[ $key ] ) ) {
		wp_send_json_error( array( 'm' => 'Item nao encontrado.' ), 404 );
	}
	$it = $cart[ $key ];
	if ( ! empty( $it['dcts']['tams'] ) || ! empty( $it['dcts']['cam'] ) ) {
		wp_send_json_error( array( 'm' => 'Este item tem quantidade por tamanho.' ), 400 );
	}
	$min = dcqt_min( $it );
	if ( $qtd < $min ) {
		wp_send_json_error( array( 'm' => 'Pedido minimo: ' . $min . ' unidades.', 'min' => $min ), 400 );
	}
	$qtd = min( $qtd, 100000 );
	WC()->cart->set_quantity( $key, $qtd, true );
	wp_send_json_success( array( 'q' => $qtd ) );
}
add_action( 'wp_ajax_dc_qtd_item', 'dcqt_ajax' );
add_action( 'wp_ajax_nopriv_dc_qtd_item', 'dcqt_ajax' );

add_action(
	'wp_head',
	function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		echo '<style id="dc-qt-css">.dc-qt{display:inline-flex;align-items:center;gap:4px;margin-left:6px;vertical-align:middle}'
			. '.dc-qt-b{width:28px;height:28px;border-radius:50%;border:1px solid #d9d9d3;background:#fff;color:#333;font:700 17px/1 Arial,sans-serif;cursor:pointer;padding:0}'
			. '.dc-qt-b:hover{background:#f1f1ee}.dc-qt-i{width:58px;height:28px;text-align:center;border:1px solid #d9d9d3;border-radius:8px;font:700 14px Arial,sans-serif;padding:0 2px}'
			. '.dc-qt.dc-qt-on{opacity:.5;pointer-events:none}</style>';
	},
	131
);

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		?>
<script id="dc-qt-js">(function(){var U=<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,T={};
function env(w,q){var k=w.getAttribute('data-k'),m=+w.getAttribute('data-min')||1;q=Math.max(m,Math.floor(+q)||m);if(q===+w.querySelector('.dc-qt-i').value&&w.dataset.f==='1'){return;}w.dataset.f='1';w.classList.add('dc-qt-on');
var f=new URLSearchParams();f.set('action','dc_qtd_item');f.set('k',k);f.set('q',q);
fetch(U,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:f.toString()}).then(function(r){return r.json();}).then(function(j){if(j&&j.success){if(window.jQuery){jQuery(document.body).trigger('update_checkout');jQuery(document.body).trigger('wc_fragment_refresh');}else{location.reload();}}else{w.classList.remove('dc-qt-on');w.dataset.f='';var i=w.querySelector('.dc-qt-i');if(j&&j.data&&j.data.min){i.value=j.data.min;}if(j&&j.data&&j.data.m){alert(j.data.m);}}}).catch(function(){w.classList.remove('dc-qt-on');w.dataset.f='';});}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.dc-qt-b');if(!b)return;var w=b.closest('.dc-qt'),i=w.querySelector('.dc-qt-i'),m=+w.getAttribute('data-min')||1,q=(+i.value||m)+(+b.getAttribute('data-d'));if(q<m){q=m;}i.value=q;w.dataset.f='';clearTimeout(T[w.getAttribute('data-k')]);T[w.getAttribute('data-k')]=setTimeout(function(){env(w,q);},500);});
document.addEventListener('change',function(e){var i=e.target.closest&&e.target.closest('.dc-qt-i');if(!i)return;var w=i.closest('.dc-qt');w.dataset.f='';clearTimeout(T[w.getAttribute('data-k')]);env(w,i.value);});
})();</script>
		<?php
	},
	99
);
