<?php
/**
 * Plugin Name: DC - Tradução do botão "Adicionar N ao carrinho"
 * Description: O WooCommerce 10 mostra "Add 250 to cart" (texto sem tradução pt_BR). Troca por "Adicionar 250 ao carrinho".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_filter(
	'gettext',
	function ( $translated, $text, $domain ) {
		if ( 'woocommerce' !== $domain || $translated !== $text ) {
			return $translated;
		}
		if ( 'Add %s to cart' === $text ) {
			return 'Adicionar %s ao carrinho';
		}
		if ( 'Add %1$s to cart: &ldquo;%2$s&rdquo;' === $text ) {
			return 'Adicionar %1$s ao carrinho: &ldquo;%2$s&rdquo;';
		}
		return $translated;
	},
	40,
	3
);
