<?php
/**
 * Mouse pad no laboratório (28/11/2026): tira a "borda branca" que não existe no produto.
 * A foto-base tem a quina clara do mouse pad branco; ao colocar a estampa na máscara essa linha clara sobrava
 * entre a estampa e o aro preto. Aqui a linha é coberta com a própria estampa (cor do vizinho de dentro da máscara).
 * Corrige as 10 fotos do BLAIR 93282-106 (anexos 121675 a 121685) uma vez, 3 por visita (opção dcmp_borda_pos).
 * Backup do arquivo original ao lado: <nome>-antes-borda.jpg
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Máscara do mouse pad no tamanho da foto (1600 px): [ $w, $h, $dados ] com dados = string de bytes 0/1. */
function dcmp_borda_mascara( $mask_png ) {
	$mo = imagecreatefrompng( $mask_png );
	if ( ! $mo ) {
		return null;
	}
	$k  = 0.97;
	$mw = (int) round( imagesx( $mo ) * $k );
	$mh = (int) round( imagesy( $mo ) * $k );
	$m  = imagecreatetruecolor( $mw, $mh );
	imagealphablending( $m, false );
	imagesavealpha( $m, true );
	imagefill( $m, 0, 0, imagecolorallocatealpha( $m, 0, 0, 0, 127 ) );
	imagecopyresampled( $m, $mo, 0, 0, 0, 0, $mw, $mh, imagesx( $mo ), imagesy( $mo ) );
	imagedestroy( $mo );
	$W  = 1600;
	$ox = 154;
	$oy = 930;
	$d  = array_fill( 0, $W * $W, 0 );
	for ( $y = 0; $y < $mh; $y++ ) {
		$yy = $y + $oy;
		if ( $yy >= $W ) {
			break;
		}
		for ( $x = 0; $x < $mw; $x++ ) {
			$xx = $x + $ox;
			if ( $xx >= $W ) {
				break;
			}
			if ( ( ( imagecolorat( $m, $x, $y ) >> 24 ) & 0x7F ) < 64 ) { // alfa > 50%
				$d[ $yy * $W + $xx ] = 1;
			}
		}
	}
	imagedestroy( $m );
	return $d;
}

/* Distância (aprox. chanfro 3-4) até o lado oposto da borda da máscara, só dentro da janela do mouse pad. */
function dcmp_borda_dist( $in, $x0, $y0, $x1, $y1 ) {
	$W    = 1600;
	$INF  = 9999;
	$din  = array();  // distância dentro (px > 0 dentro da máscara)
	$dout = array();  // distância fora
	for ( $y = $y0; $y <= $y1; $y++ ) {
		for ( $x = $x0; $x <= $x1; $x++ ) {
			$i = $y * $W + $x;
			$din[ $i ]  = $in[ $i ] ? $INF : 0;
			$dout[ $i ] = $in[ $i ] ? 0 : $INF;
		}
	}
	foreach ( array( &$din, &$dout ) as &$D ) {
		for ( $y = $y0; $y <= $y1; $y++ ) {
			for ( $x = $x0; $x <= $x1; $x++ ) {
				$i = $y * $W + $x;
				if ( 0 === $D[ $i ] ) {
					continue;
				}
				$v = $D[ $i ];
				if ( $x > $x0 ) {
					$v = min( $v, $D[ $i - 1 ] + 3 );
				}
				if ( $y > $y0 ) {
					$v = min( $v, $D[ $i - $W ] + 3 );
					if ( $x > $x0 ) {
						$v = min( $v, $D[ $i - $W - 1 ] + 4 );
					}
					if ( $x < $x1 ) {
						$v = min( $v, $D[ $i - $W + 1 ] + 4 );
					}
				}
				$D[ $i ] = $v;
			}
		}
		for ( $y = $y1; $y >= $y0; $y-- ) {
			for ( $x = $x1; $x >= $x0; $x-- ) {
				$i = $y * $W + $x;
				if ( 0 === $D[ $i ] ) {
					continue;
				}
				$v = $D[ $i ];
				if ( $x < $x1 ) {
					$v = min( $v, $D[ $i + 1 ] + 3 );
				}
				if ( $y < $y1 ) {
					$v = min( $v, $D[ $i + $W ] + 3 );
					if ( $x < $x1 ) {
						$v = min( $v, $D[ $i + $W + 1 ] + 4 );
					}
					if ( $x > $x0 ) {
						$v = min( $v, $D[ $i + $W - 1 ] + 4 );
					}
				}
				$D[ $i ] = $v;
			}
		}
	}
	unset( $D );
	return array( $din, $dout );
}

/* Corrige uma foto (recurso GD 1600x1600). Devolve o número de pixels trocados. */
function dcmp_borda_corrigir( $im, $in, $din, $dout, $x0, $y0, $x1, $y1 ) {
	$W    = 1600;
	$B    = 8 * 3; // faixa de 8 px (distância chanfro: 3 por px)
	$edge = array();
	for ( $y = $y0; $y <= $y1; $y++ ) {
		for ( $x = $x0; $x <= $x1; $x++ ) {
			$i = $y * $W + $x;
			$d = $in[ $i ] ? $din[ $i ] : $dout[ $i ];
			if ( $d > $B || ( $in[ $i ] && $din[ $i ] <= 0 ) ) {
				continue;
			}
			$c  = imagecolorat( $im, $x, $y );
			$r  = ( $c >> 16 ) & 255;
			$g  = ( $c >> 8 ) & 255;
			$b  = $c & 255;
			$mx = max( $r, $g, $b );
			$mn = min( $r, $g, $b );
			$li = ( $mx + $mn ) / 2;
			$sa = $mx > 0 ? ( $mx - $mn ) / $mx : 0;
			if ( $li > 75 && $sa < 0.30 ) {
				$edge[ $i ] = 1;
			}
		}
	}
	// Fecha buracos de 1 px e engrossa 1 px (só dentro da faixa).
	$ed2 = $edge;
	foreach ( array_keys( $edge ) as $i ) {
		foreach ( array( -1, 1, -$W, $W ) as $o ) {
			$j = $i + $o;
			if ( isset( $din[ $j ] ) ) {
				$d = $in[ $j ] ? $din[ $j ] : $dout[ $j ];
				if ( $d <= $B ) {
					$ed2[ $j ] = 1;
				}
			}
		}
	}
	// Conjunto a pintar = linha + 2 px em volta (para a mistura ficar macia, sem degraus).
	$S = $ed2;
	foreach ( array_keys( $ed2 ) as $i ) {
		for ( $dy = -2; $dy <= 2; $dy++ ) {
			for ( $dx = -2; $dx <= 2; $dx++ ) {
				$j = $i + $dy * $W + $dx;
				if ( isset( $din[ $j ] ) ) {
					$d = $in[ $j ] ? $din[ $j ] : $dout[ $j ];
					if ( $d <= $B + 6 ) {
						$S[ $j ] = 1;
					}
				}
			}
		}
	}
	// Cor de cada pixel = pixel do miolo (≥ 10 px para dentro), andando pelo gradiente da distância; mistura pelo peso.
	$out = array();
	foreach ( array_keys( $S ) as $i ) {
		$x0i = $i % $W;
		$y0i = intdiv( $i, $W );
		// peso: fração de pixels de linha numa janela 5x5 (peso 1 quando a janela está quase toda cheia)
		$cnt = 0;
		for ( $dy = -2; $dy <= 2; $dy++ ) {
			for ( $dx = -2; $dx <= 2; $dx++ ) {
				if ( isset( $ed2[ $i + $dy * $W + $dx ] ) ) {
					++$cnt;
				}
			}
		}
		$w = min( 1.0, $cnt / 25.0 * 1.8 );
		if ( $w <= 0.04 ) {
			continue;
		}
		$x = $x0i;
		$y = $y0i;
		$n = 0;
		while ( $n < 30 ) {
			$k   = $y * $W + $x;
			$cur = $in[ $k ] ? $din[ $k ] : -$dout[ $k ];
			if ( $cur >= 30 ) {
				break;
			}
			$best = $cur;
			$bx   = $x;
			$by   = $y;
			for ( $dy = -1; $dy <= 1; $dy++ ) {
				for ( $dx = -1; $dx <= 1; $dx++ ) {
					$xx = $x + $dx;
					$yy = $y + $dy;
					if ( $xx < $x0 || $xx > $x1 || $yy < $y0 || $yy > $y1 ) {
						continue;
					}
					$j = $yy * $W + $xx;
					$v = $in[ $j ] ? $din[ $j ] : -$dout[ $j ];
					if ( $v > $best ) {
						$best = $v;
						$bx   = $xx;
						$by   = $yy;
					}
				}
			}
			if ( $bx === $x && $by === $y ) {
				break;
			}
			$x = $bx;
			$y = $by;
			++$n;
		}
		$sr = 0;
		$sg = 0;
		$sb = 0;
		$cn = 0;
		for ( $dy = -2; $dy <= 2; $dy++ ) {
			for ( $dx = -2; $dx <= 2; $dx++ ) {
				$c   = imagecolorat( $im, $x + $dx, $y + $dy );
				$sr += ( $c >> 16 ) & 255;
				$sg += ( $c >> 8 ) & 255;
				$sb += $c & 255;
				++$cn;
			}
		}
		$c0         = imagecolorat( $im, $x0i, $y0i );
		$out[ $i ] = array(
			(int) ( ( ( $c0 >> 16 ) & 255 ) * ( 1 - $w ) + $sr / $cn * 0.93 * $w ),
			(int) ( ( ( $c0 >> 8 ) & 255 ) * ( 1 - $w ) + $sg / $cn * 0.93 * $w ),
			(int) ( ( $c0 & 255 ) * ( 1 - $w ) + $sb / $cn * 0.93 * $w ),
		);
	}
	$tot = 0;
	foreach ( $out as $i => $col ) {
		imagesetpixel( $im, $i % $W, intdiv( $i, $W ), imagecolorallocate( $im, $col[0], $col[1], $col[2] ) );
		++$tot;
	}
	return $tot;
}

/* Roda uma vez, 3 fotos por visita. */
add_action(
	'init',
	function () {
		if ( get_option( 'dcmp_borda_fim' ) ) {
			return;
		}
		$ids = array( 121675, 121676, 121677, 121678, 121679, 121680, 121681, 121682, 121685, 121684 );
		$pos = (int) get_option( 'dcmp_borda_pos', 0 );
		if ( $pos >= count( $ids ) ) {
			update_option( 'dcmp_borda_fim', time(), false );
			return;
		}
		update_option( 'dcmp_borda_pos', $pos + 3, false ); // marca antes: se der erro, não repete
		@set_time_limit( 120 ); // phpcs:ignore
		@ini_set( 'memory_limit', '768M' ); // phpcs:ignore
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$masc = get_attached_file( 121664 );
		if ( ! $masc || ! file_exists( $masc ) ) {
			update_option( 'dcmp_borda_log', 'sem máscara', false );
			return;
		}
		$in = dcmp_borda_mascara( $masc );
		if ( ! $in ) {
			return;
		}
		list( $x0, $y0, $x1, $y1 ) = array( 120, 900, 1460, 1460 );
		list( $din, $dout )         = dcmp_borda_dist( $in, $x0, $y0, $x1, $y1 );
		$log                        = (array) get_option( 'dcmp_borda_log', array() );
		for ( $k = $pos; $k < min( $pos + 3, count( $ids ) ); $k++ ) {
			$id = $ids[ $k ];
			if ( isset( $log[ $id ] ) && is_int( $log[ $id ] ) ) {
				continue; // já corrigida
			}
			$f  = get_attached_file( $id );
			if ( ! $f || ! file_exists( $f ) ) {
				$log[ $id ] = 'sem arquivo';
				continue;
			}
			$im = @imagecreatefromjpeg( $f ); // phpcs:ignore
			if ( ! $im || 1600 !== imagesx( $im ) || 1600 !== imagesy( $im ) ) {
				$log[ $id ] = 'tamanho inesperado';
				continue;
			}
			$bk = preg_replace( '/\.jpg$/', '-antes-borda.jpg', $f );
			if ( ! file_exists( $bk ) ) {
				@copy( $f, $bk ); // phpcs:ignore
			}
			$n = dcmp_borda_corrigir( $im, $in, $din, $dout, $x0, $y0, $x1, $y1 );
			imagejpeg( $im, $f, 92 );
			imagedestroy( $im );
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $f ) );
			$log[ $id ] = $n;
		}
		update_option( 'dcmp_borda_log', $log, false );
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
	},
	85
);
