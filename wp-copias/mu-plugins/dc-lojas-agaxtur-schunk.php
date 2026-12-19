<?php
/**
 * Lojas Agaxtur (agaxtur.giftbrand.com.br) e Schunk (schunk.giftbrand.com.br), lojas Giftbrand no modelo da Alta Linha Móveis e Prime
 * (dc-altalinha-lojas.php), pelo filtro dcal_lojas: categoria própria, página inicial copiada da Casafinna, painel de logos e cores,
 * logo nos produtos (franquias -5 e -6). Cada loja pergunta o padrão: Agaxtur = Padrão Turismo (categoria 1479), Schunk = Padrão Alta Linha (1456).
 * REGRA (16/12): loja Turismo é cópia INTEIRA da página da Tripin (franquear.giftbrand.com.br/tripin-viagens/): a página inicial da Agaxtur
 * é a própria vitrine do Turismo (dcom_vitrine_html, vitrine-escola.php): selo Loja oficial, grade de 4 fotos, "Personalize do seu jeito"
 * (sacola, estojo, nécessaire, porta-moedas), as 3 faixas de vantagens, botões de categoria e as seções. Só trocam a marca e as cores.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'dcal_lojas',
	function ( $l ) {
		$l['agaxtur'] = array(
			'nome'  => 'Agaxtur',
			'host'  => 'agaxtur.giftbrand.com.br',
			'slug'  => 'agaxtur',
			'cat_n' => 'AGAXTUR',
			'fr'    => -5,
			'fonte' => 1479,
		);
		$l['schunk']  = array(
			'nome'  => 'Schunk',
			'host'  => 'schunk.giftbrand.com.br',
			'slug'  => 'schunk',
			'cat_n' => 'SCHUNK',
			'fr'    => -6,
			'fonte' => 1456,
		);
		$l['cvc']     = array(
			'nome'  => 'CVC',
			'host'  => 'cvc.giftbrand.com.br',
			'slug'  => 'cvc',
			'cat_n' => 'CVC',
			'fr'    => -8,
			'fonte' => 1479,
		);
		$l['rvr']     = array(
			'nome'  => 'RVR Engenharia',
			'host'  => 'rvr.giftbrand.com.br',
			'slug'  => 'rvr',
			'cat_n' => 'RVR ENGENHARIA',
			'fr'    => -7,
			'fonte' => 1456,
		);
		return $l;
	}
);

/* RVR Engenharia (16/12): logos enviados pelo usuário, gravados uma vez no painel da loja (depois ele troca em PAINÉIS > RVR Engenharia). */
add_action(
	'init',
	function () {
		if ( get_option( 'dcal_rvr_logos_semente' ) ) {
			return;
		}
		update_option( 'dcal_rvr_logos_semente', time(), false );
		if ( ! get_option( 'dcal_rvr_logos' ) ) {
			update_option( 'dcal_rvr_logos', array( 'omx_logo' => 123729, 'omx_logo_branco' => 123727, 'omx_logo_escuro' => 123728 ), false );
			update_option( 'dcal_rvr_cfg', array( 'cor' => '#D91F26', 'fundo' => '#F4F4F4', 'fundo_img' => 0 ), false );
		}
	},
	80
);

/* CVC (16/12): logos enviados pelo usuário (colorido para fundo claro, branco para fundo escuro). */
add_action(
	'init',
	function () {
		if ( get_option( 'dcal_cvc_logos_semente' ) ) {
			return;
		}
		update_option( 'dcal_cvc_logos_semente', time(), false );
		if ( ! get_option( 'dcal_cvc_logos' ) ) {
			update_option( 'dcal_cvc_logos', array( 'omx_logo' => 123731, 'omx_logo_branco' => 123732 ), false );
			update_option( 'dcal_cvc_cfg', array( 'cor' => '#0000AA', 'fundo' => '#F4F6FB', 'fundo_img' => 0 ), false );
		}
	},
	80
);

/* Lojas Padrão Turismo: host => array( chave da loja, nome ). A página inicial vira a vitrine do Turismo, igual à da Tripin. */
function dcag_turismo_lojas() {
	return array(
		'agaxtur.giftbrand.com.br' => array( 'agaxtur', 'Agaxtur' ),
		'cvc.giftbrand.com.br'     => array( 'cvc', 'CVC' ),
	);
}

function dcag_vitrine( $c ) {
	static $feito = false;
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
	$lj = dcag_turismo_lojas();
	if ( $feito || ! isset( $lj[ $h ] ) || is_admin() || ! is_front_page() || ! function_exists( 'dcom_vitrine_html' ) || false === strpos( $c, 'data-id="cd435a7"' ) ) {
		return $c;
	}
	$cat = (int) get_option( 'dcal_' . $lj[ $h ][0] . '_cat', 0 );
	if ( ! $cat ) {
		return $c;
	}
	$feito = true;
	$cor   = dcal_cfg( $lj[ $h ][0] )['cor'];
	$tur   = 359; // conta da Tripin: só diz à vitrine que o segmento é Turismo (temas de viagem)
	$GLOBALS['dcpc_sem_extra'] = true; // a vitrine não junta o "Personalize" de escola; o do Turismo entra abaixo
	$add = function ( $html ) {
		return $html . dcpers_turismo_bloco();
	};
	if ( function_exists( 'dcpers_turismo_bloco' ) ) {
		add_filter( 'dckit_vitrine_extra', $add, 20 );
	}
	$html = dcom_vitrine_html( $tur, $cat, $cor, $lj[ $h ][1], '', home_url( '/loja/' ) );
	remove_filter( 'dckit_vitrine_extra', $add, 20 );
	unset( $GLOBALS['dcpc_sem_extra'] );
	if ( '' === $html ) {
		$feito = false;
		return $c;
	}
	$html = str_replace( array( 'rede Ouro Moderno', 'Ouro Moderno', 'logo da escola', 'src="/wp-content/' ), array( 'Giftbrand', 'Giftbrand', 'logo da empresa', 'src="https://divulgarcriacoes.com.br/wp-content/' ), $html ); // fotos pelo site principal: a pasta do subdomínio ainda não serve /wp-content
	return '<div style="max-width:1240px;margin:0 auto;padding:24px 20px">' . $html . '</div>';
}
add_filter( 'elementor/frontend/the_content', 'dcag_vitrine', 20 );
