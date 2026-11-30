<?php
/*
 * Telefone/WhatsApp exclusivo da GiftBrand nos enderecos *.giftbrand.com.br: (11) 95186-3363.
 * Troca so os contatos do site (botoes e links de WhatsApp, telefone do rodape e dos dados para o Google)
 * e poe o botao flutuante do WhatsApp em todas as paginas.
 * O telefone que cada escola cadastrou para sair na arte nao muda.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcgbt_host_gift() {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	return (bool) preg_match( '/(^|\.)giftbrand\.com\.br$/', $h );
}

/* Nome da loja (escola) em que o cliente esta: a loja da franquia aberta ou a do produto/carrinho. */
function dcgbt_loja() {
	$fr = ! empty( $GLOBALS['dcom_fr_atual'] ) ? (int) $GLOBALS['dcom_fr_atual'] : 0;
	// fora da loja (produto, carrinho) o nome vem do cookie: so para quem esta logado, que nao recebe a pagina do cache compartilhado
	if ( ! $fr && is_user_logged_in() && function_exists( 'dcom_fr_atual' ) ) {
		$fr = (int) dcom_fr_atual();
	}
	if ( ! $fr ) {
		return '';
	}
	$p = function_exists( 'omx_parent' ) ? (int) omx_parent( $fr ) : $fr;
	$n = trim( (string) get_user_meta( $p ? $p : $fr, 'omx_escola', true ) );
	return $n;
}

function dcgbt_troca( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$de = array(
		'wa.me/5515981543186',
		'api.whatsapp.com/send?phone=5515981543186',
		'api.whatsapp.com/send/?phone=5515981543186',
		'tel:+5515981543186',
		'tel:5515981543186',
		'tel:15981543186',
		'"telephone":"+55-15-98154-3186"',
		'>(15) 98154-3186</a>',
		'>(15) 98154-3186<',
		'site%20da%20Divulgar%20Cria%C3%A7%C3%B5es',
	);
	$para = array(
		'wa.me/5511951863363',
		'api.whatsapp.com/send?phone=5511951863363',
		'api.whatsapp.com/send/?phone=5511951863363',
		'tel:+5511951863363',
		'tel:5511951863363',
		'tel:11951863363',
		'"telephone":"+55-11-95186-3363"',
		'>(11) 95186-3363</a>',
		'>(11) 95186-3363<',
		'site%20da%20GiftBrand',
	);
	$html = str_replace( $de, $para, $html );
	// Mensagem do WhatsApp com a loja (escola) e a pagina em que o cliente estava.
	$loja = dcgbt_loja();
	$pag  = isset( $_SERVER['REQUEST_URI'] ) ? preg_replace( '/[?#].*$/', '', (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/'; // phpcs:ignore
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
	$txt  = 'Olá! Vim ' . ( '' !== $loja ? 'pela loja da ' . $loja . ' no site da GiftBrand' : 'pelo site da GiftBrand' ) . ' e gostaria de mais informações.' . ( '' !== $host ? "\nPágina: " . $host . $pag : '' );
	$html = preg_replace( '#wa\.me/5511951863363\?text=[^"\'&<>\s]*#', 'wa.me/5511951863363?text=' . rawurlencode( $txt ), $html );
	// Botao flutuante do WhatsApp (canto esquerdo; o chat do Tawk.to fica na direita), em todas as paginas GiftBrand.
	if ( false === strpos( $html, 'id="dcgb-wa"' ) && false !== stripos( $html, '</body>' ) && false !== stripos( $html, '<html' ) ) {
		$msg  = rawurlencode( $txt );
		$btn  = '<style id="dcgb-wa-css">#dcgb-wa{position:fixed;left:22px;bottom:22px;z-index:2147483000;width:58px;height:58px;border-radius:50%;background:#25D366;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,0,0,.28);transition:transform .15s}#dcgb-wa:hover{transform:scale(1.07)}#dcgb-wa svg{width:32px;height:32px;fill:#fff}#dcgb-wa span{position:absolute;left:68px;white-space:nowrap;background:#fff;color:#0B2A5B;font:600 13px/1.2 Poppins,system-ui,Arial,sans-serif;padding:8px 12px;border-radius:10px;box-shadow:0 4px 14px rgba(0,0,0,.18);opacity:0;pointer-events:none;transition:opacity .15s}#dcgb-wa:hover span{opacity:1}@media(max-width:600px){#dcgb-wa{left:16px;bottom:20px;width:54px;height:54px}#dcgb-wa span{display:none}}</style>'
			. '<a id="dcgb-wa" href="https://wa.me/5511951863363?text=' . $msg . '" target="_blank" rel="noopener" aria-label="Falar no WhatsApp da GiftBrand"><span>Fale no WhatsApp</span><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C8.8 3 3 8.7 3 15.8c0 2.5.7 4.9 2 7L3 29l6.4-2c2 1.1 4.3 1.7 6.6 1.7 7.2 0 13-5.7 13-12.8S23.2 3 16 3zm0 23.4c-2.1 0-4.1-.6-5.9-1.6l-.4-.3-3.8 1.2 1.2-3.7-.3-.4c-1.2-1.8-1.8-3.8-1.8-5.9C5 9.9 9.9 5.1 16 5.1S27 9.9 27 15.9s-4.9 10.5-11 10.5zm6-7.9c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.4.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8 0 1.6 1.2 3.2 1.4 3.4.2.2 2.3 3.5 5.6 4.9 2.8 1.1 3.3.9 3.9.8.6-.1 1.9-.8 2.2-1.5.3-.7.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4z"/></svg></a>';
		$html = preg_replace( '#</body>#i', $btn . '</body>', $html, 1 );
	}
	return $html;
}

/* Comeca cedo (init) para pegar tambem as telas cheias (Entrar, Cadastro), que saem antes do template. */
add_action(
	'init',
	function () {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! dcgbt_host_gift() ) {
			return;
		}
		ob_start( 'dcgbt_troca' );
	},
	1
);
