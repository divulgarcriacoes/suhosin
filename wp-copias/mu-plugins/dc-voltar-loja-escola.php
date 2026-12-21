<?php
/**
 * Carrinho e pagamento da loja da escola: "Voltar à loja" e "Retornar para a loja" levam para a loja da escola (ex.: /says/),
 * o mesmo destino do logo do topo, e nao para a home do Ouro Moderno. (21/12/2026)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_cart' ) || ! ( is_cart() || is_checkout() ) ) {
			return;
		}
		echo '<script>(function(){function f(){try{var lg=document.querySelector("header a[href] img, .dclp-top a img, .nvh a img"),a=lg&&lg.closest("a"),h=a&&a.getAttribute("href");if(!h||!/^(https?:\/\/[^\/]+)?\/[a-z0-9_-]+\/?$/i.test(h)){return;}[].forEach.call(document.querySelectorAll("a"),function(x){var t=(x.textContent||"").replace(/\s+/g," ").trim();if(/^(‹\s*|&lsaquo;\s*)?(Voltar à loja|Retornar para a loja)$/i.test(t)){x.setAttribute("href",h);}});}catch(e){}}document.addEventListener("DOMContentLoaded",f);window.addEventListener("load",f);setTimeout(f,800);setTimeout(f,2000);if(window.jQuery){jQuery(document.body).on("updated_checkout updated_cart_totals checkout_error",f);}})();</script>';
	},
	99
);
