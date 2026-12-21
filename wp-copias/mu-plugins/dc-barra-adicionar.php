<?php
/**
 * Pagina do produto: barra de progresso ao clicar em "Adicionar ao carrinho" (21/12/2026).
 * So visual: nao muda o envio. A barra enche ate ~90% enquanto o carrinho carrega e some quando termina.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		?>
<style id="dc-pg-css">.dc-pg{display:block;width:100%;max-width:420px;height:8px;margin:10px 0 0;background:#ececec;border-radius:999px;overflow:hidden;clear:both}.dc-pg i{display:block;height:100%;width:0;background:linear-gradient(90deg,#ff7a00,#ffb000);border-radius:999px;transition:width 7s cubic-bezier(.1,.7,.2,1)}.dc-pg-t{display:block;margin:4px 0 0;font:600 12px Arial,sans-serif;color:#6b6b64}</style>
<script id="dc-pg-js">(function(){function ini(){var b=document.querySelector('.single_add_to_cart_button');if(!b||b.dataset.dcpg){return;}b.dataset.dcpg='1';
function ligar(){if(document.querySelector('.dc-pg')){return;}var w=document.createElement('span');w.className='dc-pg';w.setAttribute('role','progressbar');w.setAttribute('aria-label','Adicionando ao carrinho');w.innerHTML='<i></i>';var t=document.createElement('span');t.className='dc-pg-t';t.textContent='Adicionando ao carrinho...';var p=b.parentNode;p.appendChild(w);p.appendChild(t);requestAnimationFrame(function(){requestAnimationFrame(function(){w.firstChild.style.width='92%';});});setTimeout(desligar,25000);}
function desligar(){[].forEach.call(document.querySelectorAll('.dc-pg,.dc-pg-t'),function(x){x.remove();});}
b.addEventListener('click',function(){var f=b.closest('form');if(f&&typeof f.checkValidity==='function'&&!f.checkValidity()){return;}ligar();},true);
if(window.jQuery){jQuery(document.body).on('added_to_cart wc_fragments_refreshed removed_from_cart',desligar);}
window.addEventListener('pageshow',desligar);}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',ini);}else{ini();}setTimeout(ini,1500);})();</script>
		<?php
	},
	99
);
