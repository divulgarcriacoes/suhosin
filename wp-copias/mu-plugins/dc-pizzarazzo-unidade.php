<?php
/**
 * Loja por unidade da Pizzarazzo: giftbrand.com.br/pizzarazzo/<unidade>/ (rota em dc-0-tripin-no-giftbrand.php).
 * Mostra uma barra com o nome da unidade (JS, funciona com pagina em cache; o cookie dcpu guarda a unidade) e,
 * no pedido, grava a unidade (meta _dc_unidade_id/_dc_unidade_nome + nota). Para desligar: apague este arquivo.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
function dcpu_mapa() {
	$ids = array(
		'rio-preto'  => 409,
		'cuiaba'     => 410,
		'severinia'  => 411,
		'olimpia'    => 412,
		'franchising' => 413,
	);
	$out = array();
	foreach ( $ids as $s => $id ) {
		$n = (string) get_user_meta( $id, 'omx_escola', true );
		$out[ $s ] = array( 'id' => $id, 'nome' => '' !== $n ? $n : ucfirst( $s ) );
	}
	return $out;
}
add_action(
	'wp_head',
	function () {
		if ( empty( $GLOBALS['dc_pz_apex'] ) && ( ! isset( $_COOKIE['dcpz'] ) ) && false === strpos( (string) ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '' ), 'pizzarazzo' ) ) { // phpcs:ignore
			return;
		}
		$mapa = array();
		foreach ( dcpu_mapa() as $s => $d ) {
			$mapa[ $s ] = $d['nome'];
		}
		?>
<script>(function(){var M=<?php echo wp_json_encode( $mapa ); ?>;var m=location.pathname.match(/^\/pizzarazzo\/([a-z-]+)\/?$/);var s=m&&M[m[1]]?m[1]:null;if(s){document.cookie='dcpu='+s+';path=/;secure';}else{var c=document.cookie.match(/(?:^|; )dcpu=([^;]+)/);if(c&&M[c[1]]&&document.cookie.indexOf('dcpz=1')>-1)s=c[1];}
if(!s)return;function go(){if(document.getElementById('dcpu-bar'))return;var b=document.createElement('div');b.id='dcpu-bar';b.textContent=M[s];b.style.cssText='background:#E36942;color:#fff;font:600 14px/1 sans-serif;text-align:center;padding:9px 12px;position:relative;z-index:99999';document.body.insertBefore(b,document.body.firstChild);}if(document.body)go();else document.addEventListener('DOMContentLoaded',go);})();</script>
		<?php
	},
	99
);
add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$s = isset( $_COOKIE['dcpu'] ) ? sanitize_key( wp_unslash( $_COOKIE['dcpu'] ) ) : ''; // phpcs:ignore
		$m = dcpu_mapa();
		if ( '' === $s || ! isset( $m[ $s ] ) ) {
			return;
		}
		$order->update_meta_data( '_dc_unidade_id', (int) $m[ $s ]['id'] );
		$order->update_meta_data( '_dc_unidade_nome', $m[ $s ]['nome'] );
		$order->add_order_note( 'Pedido feito pela loja da unidade: ' . $m[ $s ]['nome'] );
	}
);
