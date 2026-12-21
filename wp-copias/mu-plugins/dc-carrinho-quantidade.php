<?php
/**
 * Carrinho (primeira tela): botoes - e + ao lado do campo de quantidade, com atualizacao automatica (21/12/2026).
 * So mexe nos campos de quantidade editaveis; o minimo vem do atributo min do proprio campo.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return;
		}
		?>
<style id="dc-cq-css">.dc-cq{display:inline-flex;align-items:center;gap:4px}.dc-cq-b{width:32px;height:32px;border-radius:50%;border:1px solid #d9d9d3;background:#fff;color:#333;font:700 18px/1 Arial,sans-serif;cursor:pointer;padding:0}.dc-cq-b:hover{background:#f1f1ee}.dc-cq input{width:70px!important;text-align:center}.dc-cq.dc-cq-on{opacity:.5;pointer-events:none}</style>
<script id="dc-cq-js">(function(){var T;function ini(){[].forEach.call(document.querySelectorAll('form.woocommerce-cart-form input[name*="[qty]"], form.woocommerce-cart-form input.qty'),function(i){if(i.dataset.dcq||i.type==='hidden'||i.readOnly||i.disabled){return;}i.dataset.dcq='1';var w=document.createElement('span');w.className='dc-cq';i.parentNode.insertBefore(w,i);var m=document.createElement('button');m.type='button';m.className='dc-cq-b';m.setAttribute('aria-label','Diminuir a quantidade');m.innerHTML='&minus;';var p=document.createElement('button');p.type='button';p.className='dc-cq-b';p.setAttribute('aria-label','Aumentar a quantidade');p.textContent='+';w.appendChild(m);w.appendChild(i);w.appendChild(p);
function mud(d){var mn=parseFloat(i.min)||1,v=(parseInt(i.value,10)||mn)+d;if(v<mn){v=mn;}i.value=v;agenda(w);}
m.addEventListener('click',function(){mud(-1);});p.addEventListener('click',function(){mud(1);});i.addEventListener('change',function(){agenda(w);});});}
function agenda(w){clearTimeout(T);T=setTimeout(function(){var f=document.querySelector('form.woocommerce-cart-form'),b=f&&f.querySelector('[name="update_cart"]');if(!b){return;}w.classList.add('dc-cq-on');b.disabled=false;b.removeAttribute('aria-disabled');b.click();},700);}
ini();if(window.jQuery){jQuery(document.body).on('updated_cart_totals',ini);}})();</script>
		<?php
	},
	99
);
