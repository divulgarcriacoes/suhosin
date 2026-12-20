<?php
/**
 * Camisetas Spot 30500-30515: grava _dcspot_ref/_dcspot_source (padrão dos produtos Spot)
 * e agenda uma rodada da sincronização, que monta a tabela de cores em estoque. Roda uma vez.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'dc_camisetas_spot_sync', function () {
	if ( function_exists( 'dcspotstk_run_sync' ) ) { dcspotstk_run_sync(); }
} );
add_action( 'init', function () {
	if ( get_option( 'dc_camisetas_spot_uv' ) || ! function_exists( 'wc_get_product_id_by_sku' ) ) { return; }
	$n = 0;
	for ( $i = 30500; $i <= 30515; $i++ ) {
		$id = (int) wc_get_product_id_by_sku( (string) $i );
		if ( $id ) {
			update_post_meta( $id, '_dcspot_ref', (string) $i );
			update_post_meta( $id, '_dcspot_source', 'spot' );
			$n++;
		}
	}
	update_option( 'dc_camisetas_spot_uv', 'ok ' . $n );
	wp_schedule_single_event( time() + 60, 'dc_camisetas_spot_sync' );
}, 99 );
