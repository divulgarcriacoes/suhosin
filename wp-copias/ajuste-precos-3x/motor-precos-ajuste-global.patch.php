<?php
// Trecho adicionado no fim de dcprice_calculate_for_product() (dc-price-omnitek.php), antes de "return $r;".
	// Ajuste geral de preço (%), opção dcprice_ajuste_global (ex.: 10 = +10% no site todo, Giftbrand incluído). 0 = desligado.
	if ( ! is_wp_error( $r ) && ! empty( $r['unit_price'] ) ) {
		$ajg = (float) get_option( 'dcprice_ajuste_global', 0 );
		if ( $ajg > 0 ) {
			$r['unit_price'] = round( (float) $r['unit_price'] * ( 1 + $ajg / 100 ), 2 );
			$r['total']      = round( $r['unit_price'] * max( 1, (int) $qty ), 2 );
		}
	}
