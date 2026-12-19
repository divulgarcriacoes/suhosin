<?php
/**
 * 2026-12-19: +10% nos precos do site todo (motor de precos, opcao dcprice_ajuste_global),
 * desconto de 5% no Pix (Mercado Pago, nativo) e aviso "3x sem juros" nos produtos.
 * A parte de preco/Pix roda UMA vez (opcao dc_ajuste10_20261219). Depois grava os precos da loja em lotes
 * e, no fim, limpa o cache (WP Rocket + giftbrand). Para desfazer: opcao dcprice_ajuste_global = 0.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pix direto (gateway bacs, snippet 120936): desconto passa de 3% para 5%. Definido aqui antes do snippet. */
if ( ! defined( 'DC_CR_PIX_DESC' ) ) {
	define( 'DC_CR_PIX_DESC', 5 );
}

/* Uma vez: desliga o 5% do Pix do Mercado Pago (so vale o Pix direto) e acerta o rotulo do Pix direto. */
add_action(
	'init',
	function () {
		if ( get_option( 'dc_ajuste10_pix2' ) ) {
			return;
		}
		update_option( 'dc_ajuste10_pix2', time(), false );
		$mp = get_option( 'woocommerce_woo-mercado-pago-pix_settings', array() );
		if ( is_array( $mp ) ) {
			$mp['gateway_discount']          = '';
			$mp['gateway_discount_checkbox'] = 'no';
			update_option( 'woocommerce_woo-mercado-pago-pix_settings', $mp );
		}
		$bacs = get_option( 'woocommerce_bacs_settings', array() );
		if ( is_array( $bacs ) ) {
			$bacs['title'] = 'Pix direto · 5% de desconto';
			update_option( 'woocommerce_bacs_settings', $bacs );
		}
		if ( function_exists( 'dc_aj10_limpa_cache' ) ) {
			dc_aj10_limpa_cache();
		}
	},
	98
);

function dc_aj10_rrmdir( $d ) {
	if ( ! is_dir( $d ) || is_link( $d ) ) {
		return;
	}
	foreach ( (array) scandir( $d ) as $f ) {
		if ( '.' === $f || '..' === $f ) {
			continue;
		}
		$p = $d . '/' . $f;
		if ( is_dir( $p ) && ! is_link( $p ) ) {
			dc_aj10_rrmdir( $p );
		} else {
			@unlink( $p ); // phpcs:ignore
		}
	}
	@rmdir( $d ); // phpcs:ignore
}

function dc_aj10_limpa_cache() {
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'rocket_clean_minify' ) ) {
		rocket_clean_minify();
	}
	$base = WP_CONTENT_DIR . '/cache/wp-rocket';
	foreach ( (array) glob( $base . '/*giftbrand.com.br*', GLOB_ONLYDIR ) as $dir ) {
		if ( $dir && 0 === strpos( (string) realpath( $dir ), (string) realpath( $base ) . '/' ) ) {
			dc_aj10_rrmdir( $dir );
		}
	}
	if ( function_exists( 'dcal_limpa_cache' ) ) {
		dcal_limpa_cache();
	}
}

add_action(
	'init',
	function () {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( ! get_option( 'dc_ajuste10_20261219' ) ) {
			if ( ! function_exists( 'dcprice_start_price_write' ) ) {
				return;
			}
			update_option( 'dc_ajuste10_20261219', time(), false );
			update_option( 'dcprice_ajuste_global', 10, false );
			$pix = get_option( 'woocommerce_woo-mercado-pago-pix_settings', array() );
			if ( is_array( $pix ) ) {
				$pix['gateway_discount']          = '5';
				$pix['gateway_discount_checkbox'] = 'yes';
				update_option( 'woocommerce_woo-mercado-pago-pix_settings', $pix );
			}
			dcprice_start_price_write();
			update_option( 'dc_ajuste10_fase', 'gravando', false );
		}
		if ( 'gravando' === get_option( 'dc_ajuste10_fase' ) && function_exists( 'dcprice_drain_price_write_queue' ) ) {
			if ( get_transient( 'dc_ajuste10_lock' ) ) {
				return;
			}
			set_transient( 'dc_ajuste10_lock', 1, 40 );
			dcprice_drain_price_write_queue( 20 );
			delete_transient( 'dc_ajuste10_lock' );
			$q = get_option( DCPRICE_WRITE_QUEUE_OPT, array() );
			if ( empty( $q ) ) {
				update_option( 'dc_ajuste10_fase', 'cache', false );
			}
		}
		if ( 'cache' === get_option( 'dc_ajuste10_fase' ) ) {
			update_option( 'dc_ajuste10_fase', 'pronto', false );
			dc_aj10_limpa_cache();
		}
	},
	99
);

/* Pagina do produto: "ou 3x de R$ X sem juros no cartao" logo abaixo do valor total (o total e calculado por JS). */
add_action(
	'wp_footer',
	function () {
		if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		?>
<script id="dc-3x-total">(function(){function brl(v){return v.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});}
function ler(t){var n=String(t).replace(/[^0-9,]/g,'').replace(',','.');return parseFloat(n);}
function poe(el){var v=ler(el.textContent);var n=el.parentNode.querySelector('.dc-3x-parc');if(!(v>0)){if(n){n.style.display='none';}return;}
if(!n){n=document.createElement('div');n.className='dc-3x-parc';n.style.cssText='font-size:14px;font-weight:600;color:#2e7d32;margin-top:4px';el.insertAdjacentElement('afterend',n);}
n.style.display='';n.innerHTML='ou <strong>3x de '+brl(Math.round(v/3*100)/100)+'</strong> sem juros no cart\u00e3o &middot; 5% off no Pix';}
function ini(){var el=document.querySelector('.dcprice-big-total');if(!el){return;}poe(el);new MutationObserver(function(){poe(el);}).observe(el,{childList:true,characterData:true,subtree:true});}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',ini);}else{ini();}})();</script>
		<?php
	},
	99
);

/* Checkout: aviso no cartao (Mercado Pago). */
add_filter(
	'woocommerce_gateway_title',
	function ( $title, $id ) {
		if ( 'woo-mercado-pago-custom' === $id && false === strpos( (string) $title, 'sem juros' ) ) {
			$title .= ' · até 3x sem juros';
		}
		return $title;
	},
	99,
	2
);

/* Vitrine das lojas Giftbrand (.dcv-pr): mesmo aviso por CSS. */
add_action(
	'wp_head',
	function () {
		echo '<style id="dc-3x-vitrine">.dcv-pr::after{content:"3x sem juros no cart\00e3o \00b7 5% off no Pix";display:block;font-size:11px;line-height:1.3;font-weight:600;color:#2e7d32;margin-top:2px}</style>';
	},
	99
);

/* Aviso "3x sem juros" ao lado do preco (loja e pagina do produto). */
add_filter(
	'woocommerce_get_price_html',
	function ( $html, $product ) {
		if ( is_admin() || ! is_object( $product ) || '' === (string) $html || false !== strpos( (string) $html, 'dc-3x-sj' ) ) {
			return $html;
		}
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) {
			return $html;
		}
		if ( (float) $product->get_price() <= 0 ) {
			return $html;
		}
		return $html . '<span class="dc-3x-sj" style="display:block;font-size:12px;line-height:1.3;font-weight:600;color:#2e7d32;margin-top:2px">3x sem juros no cart&atilde;o &middot; 5% off no Pix</span>';
	},
	99,
	2
);
