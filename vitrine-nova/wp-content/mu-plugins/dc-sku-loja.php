<?php
/**
 * SKU em cada produto da loja principal da Gift (listagens: loja, categorias, busca).
 * Mostra "SKU 09231" logo abaixo do nome. Produto sem SKU não mostra nada.
 * As lojas em subdomínio (Casafinna, Cast, Ambient...) mostram o SKU pelo dc-lojas-layout.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'woocommerce_after_shop_loop_item_title',
	function () {
		if ( is_admin() ) {
			return;
		}
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$sku = (string) $product->get_sku();
		if ( '' === $sku ) {
			return;
		}
		echo '<span class="dc-sku">SKU ' . esc_html( $sku ) . '</span>'; // phpcs:ignore
	},
	5
);

add_action(
	'wp_head',
	function () {
		if ( is_admin() || ! function_exists( 'is_woocommerce' ) || ! ( is_shop() || is_product_taxonomy() || is_product() || is_search() ) ) {
			return;
		}
		echo '<style id="dc-sku-css">.dc-sku{display:block;font:600 12px Roboto,Arial,sans-serif;letter-spacing:.04em;color:#8a857b;margin:2px 0 4px;order:2}</style>';
	},
	133
);
