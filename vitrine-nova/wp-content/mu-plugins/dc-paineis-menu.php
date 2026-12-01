<?php
/*
 * Menu PAINEIS no wp-admin da Divulgar (so para o administrador): junta os paineis num lugar so.
 *  - GiftBrand (Painel Comercial, snippet dc-painel-comercial)
 *  - Ouro Moderno (Painel da Matriz, plugin dc-ouro-moderno, page=dcmx)
 *  - Franquear (/painel-franquear/, mu-plugin dc-franquear-painel.php)
 *  - Casafinna e Cast (logos dos parceiros)
 * Os menus soltos desses paineis saem da barra lateral; os enderecos continuam os mesmos.
 * Quem nao e administrador (ex.: equipe com o Painel Comercial) continua vendo o menu de sempre.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcpn_lista() {
	return array(
		array(
			'nome' => 'GiftBrand',
			'sub'  => 'Painel Comercial',
			'txt'  => 'Orçamentos, vendas e o comercial da GiftBrand.',
			'url'  => admin_url( 'admin.php?page=dc-painel-comercial' ),
			'logo' => content_url( 'uploads/2026/11/giftbrand-icone-512.png' ),
			'cor'  => '#0B2A5B',
			'fun'  => '#FFFFFF',
		),
		array(
			'nome' => 'Ouro Moderno',
			'sub'  => 'Painel da Matriz',
			'txt'  => 'Rede de escolas Ouro Moderno: franquias, compras e comissões.',
			'url'  => admin_url( 'admin.php?page=dcmx' ),
			'logo' => content_url( 'uploads/2026/11/original-1.webp' ),
			'cor'  => '#F5B400',
			'fun'  => '#0B1F3F',
		),
		array(
			'nome' => 'Franquear',
			'sub'  => 'Painel da Franquear',
			'txt'  => 'Redes franqueadoras da Franquear: lojas, compras e comissões.',
			'url'  => home_url( '/painel-franquear/' ),
			'logo' => content_url( 'uploads/2026/11/5.png' ),
			'cor'  => '#8480EC',
			'fun'  => '#373B3E',
		),
		array(
			'nome' => 'Casafinna',
			'sub'  => 'Logos da Casafinna',
			'txt'  => 'Logos usados nos produtos da loja Casafinna.',
			'url'  => admin_url( 'admin.php?page=dccf-logos' ),
			'logo' => '',
			'cor'  => '#B08D57',
			'fun'  => '#2B2B2B',
		),
		array(
			'nome' => 'Cast',
			'sub'  => 'Logos da Cast',
			'txt'  => 'Logos usados nos produtos da loja Cast.',
			'url'  => admin_url( 'admin.php?page=dccast-logos' ),
			'logo' => '',
			'cor'  => '#12805C',
			'fun'  => '#1E2A26',
		),
	);
}

add_action(
	'admin_menu',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		add_menu_page( 'Painéis', 'PAINÉIS', 'manage_options', 'dc-paineis', 'dcpn_pagina', 'dashicons-screenoptions', 2 );
		add_submenu_page( 'dc-paineis', 'Painéis', 'Todos os painéis', 'manage_options', 'dc-paineis', 'dcpn_pagina' );
		foreach ( dcpn_lista() as $p ) {
			add_submenu_page( 'dc-paineis', $p['nome'], $p['nome'], 'manage_options', $p['url'] );
		}
		// Os menus soltos saem da barra (as paginas continuam abrindo pelo PAINEIS).
		foreach ( array( 'dc-painel-comercial', 'dcmx', 'dccf-logos', 'dccast-logos' ) as $slug ) {
			remove_menu_page( $slug );
		}
	},
	999
);

/* Franquear abre em outra aba (e outro endereco); o item do submenu marca o PAINEIS como aberto nas paginas dos paineis. */
add_filter(
	'parent_file',
	function ( $pf ) {
		$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
		if ( current_user_can( 'manage_options' ) && in_array( $pg, array( 'dc-painel-comercial', 'dcmx', 'dccf-logos', 'dccast-logos' ), true ) ) {
			global $submenu_file;
			$submenu_file = 'admin.php?page=' . $pg; // phpcs:ignore
			return 'dc-paineis';
		}
		return $pf;
	}
);

function dcpn_pagina() {
	$cards = '';
	foreach ( dcpn_lista() as $p ) {
		$ext    = 0 !== strpos( $p['url'], admin_url() );
		$cards .= '<a class="dcpn-c" href="' . esc_url( $p['url'] ) . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>'
			. '<span class="dcpn-lg" style="background:' . esc_attr( $p['fun'] ) . ';border-bottom:4px solid ' . esc_attr( $p['cor'] ) . '">'
			. ( '' !== $p['logo'] ? '<img src="' . esc_url( $p['logo'] ) . '" alt="' . esc_attr( $p['nome'] ) . '">' : '<b style="color:' . esc_attr( $p['cor'] ) . '">' . esc_html( $p['nome'] ) . '</b>' )
			. '</span><span class="dcpn-t"><b>' . esc_html( $p['nome'] ) . '</b><em>' . esc_html( $p['sub'] ) . '</em><small>' . esc_html( $p['txt'] ) . '</small>'
			. '<i style="background:' . esc_attr( $p['cor'] ) . '">Abrir painel' . ( $ext ? ' &#8599;' : ' &rsaquo;' ) . '</i></span></a>';
	}
	echo '<div class="wrap dcpn"><h1>Painéis</h1><p class="dcpn-s">Todos os painéis das marcas e parceiros num lugar só.</p><div class="dcpn-g">' . $cards . '</div></div>' // phpcs:ignore
		. '<style>.dcpn h1{font-size:26px;font-weight:800}.dcpn-s{color:#667085;margin:0 0 18px}.dcpn-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:18px;max-width:1300px}'
		. '.dcpn-c{display:flex;flex-direction:column;background:#fff;border:1px solid #E4E7EC;border-radius:16px;overflow:hidden;text-decoration:none;color:#101828;box-shadow:0 4px 14px rgba(16,24,40,.06);transition:transform .12s,box-shadow .12s}'
		. '.dcpn-c:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(16,24,40,.12);color:#101828}'
		. '.dcpn-lg{display:flex;align-items:center;justify-content:center;height:120px;padding:16px 22px;box-sizing:border-box}.dcpn-lg img{max-width:100%;max-height:100%;object-fit:contain}.dcpn-lg b{font-size:26px;font-weight:800}'
		. '.dcpn-t{display:flex;flex-direction:column;gap:4px;padding:16px 18px 18px;flex:1}.dcpn-t b{font-size:17px}.dcpn-t em{font-style:normal;color:#475467;font-weight:600}.dcpn-t small{color:#667085;font-size:13px;line-height:1.45;flex:1}'
		. '.dcpn-t i{font-style:normal;align-self:flex-start;margin-top:10px;color:#fff;font-weight:700;border-radius:10px;padding:8px 14px}</style>';
}
