<?php
/**
 * Arruma as unidades de um volume dentro das caixas da loja (carregado so quando o Correios Automatico existe).
 *
 * Caixa dedicada por produto (21/12/2026): o produto pode ter o campo _dcfrete_caixa_un =
 * "unidades;c;l;a;peso_max;tara;nome" (ex.: 36;38;31;28;14.5;1;Caneca 36). Quando um volume so tem unidades desse
 * produto, ele leva ate "unidades" por caixa, e a caixa cotada e a medida dessa caixa.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Infixs\CorreiosAutomatico\Services\Correios\Packing\SpacePacker;
use Infixs\CorreiosAutomatico\Services\Correios\Packing\VolumeFiller;

class DCFrete_Caixa_Filler implements VolumeFiller {

	/** @var array Limites do servico (Infixs). */
	private $limits;

	/** @var array Caixas validas, da menor para a maior. */
	private $caixas = array();

	/** @var array Caixa escolhida por conjunto de unidades (null = nao cabe em nenhuma). */
	private $cache = array();

	public function __construct( $limits, $caixas ) {
		$this->limits = $limits;
		$max          = isset( $limits['max'] ) ? $limits['max'] : array();
		foreach ( (array) $caixas as $cx ) {
			if ( ! function_exists( 'dcfrete_caixa_valida' ) || ! dcfrete_caixa_valida( $cx ) ) {
				continue;
			}
			// A caixa tambem precisa caber nos limites do servico (PAC, SEDEX, Mini Envios...).
			$d = array( (float) $cx['c'], (float) $cx['l'], (float) $cx['a'] );
			rsort( $d );
			if ( ! empty( $max['length'] ) ) {
				$m = array( (float) $max['length'], (float) $max['width'], (float) $max['height'] );
				rsort( $m );
				if ( $d[0] > $m[0] || $d[1] > $m[1] || $d[2] > $m[2] ) {
					continue;
				}
			}
			if ( ! empty( $max['total_dimensions'] ) && array_sum( $d ) > (float) $max['total_dimensions'] ) {
				continue;
			}
			$this->caixas[] = $cx;
		}
		usort(
			$this->caixas,
			function ( $x, $y ) {
				return ( $x['c'] * $x['l'] * $x['a'] ) <=> ( $y['c'] * $y['l'] * $y['a'] );
			}
		);
	}

	/** Caixa dedicada do produto, se TODAS as unidades sao de um unico produto que tem _dcfrete_caixa_un; senao null. */
	private function dedicada( $units ) {
		$ids = array();
		foreach ( $units as $u ) {
			$p     = isset( $u['values']['data'] ) ? $u['values']['data'] : null;
			$ids[] = ( $p && is_object( $p ) && method_exists( $p, 'get_id' ) ) ? (int) $p->get_id() : 0;
		}
		$uni = array_unique( $ids );
		if ( 1 !== count( $uni ) || ! reset( $uni ) ) {
			return null;
		}
		$id = (int) reset( $uni );
		static $memo = array();
		if ( ! array_key_exists( $id, $memo ) ) {
			$memo[ $id ] = null;
			$raw         = (string) get_post_meta( $id, '_dcfrete_caixa_un', true );
			if ( '' !== $raw ) {
				$p = array_map( 'trim', explode( ';', $raw ) );
				if ( count( $p ) >= 6 && (int) $p[0] > 0 ) {
					$cx = array(
						'n'        => (int) $p[0],
						'nome'     => isset( $p[6] ) && '' !== $p[6] ? $p[6] : 'Dedicada',
						'c'        => (float) $p[1],
						'l'        => (float) $p[2],
						'a'        => (float) $p[3],
						'peso_max' => (float) $p[4],
						'tara'     => (float) $p[5],
					);
					if ( function_exists( 'dcfrete_caixa_valida' ) && dcfrete_caixa_valida( $cx ) ) {
						$memo[ $id ] = $cx;
					}
				}
			}
		}
		return $memo[ $id ];
	}

	/** A caixa dedicada cabe nos limites do servico (PAC, SEDEX...)? */
	private function cabe_no_servico( $cx ) {
		$max = isset( $this->limits['max'] ) ? $this->limits['max'] : array();
		$d   = array( (float) $cx['c'], (float) $cx['l'], (float) $cx['a'] );
		rsort( $d );
		if ( ! empty( $max['length'] ) ) {
			$m = array( (float) $max['length'], (float) $max['width'], (float) $max['height'] );
			rsort( $m );
			if ( $d[0] > $m[0] || $d[1] > $m[1] || $d[2] > $m[2] ) {
				return false;
			}
		}
		if ( ! empty( $max['total_dimensions'] ) && array_sum( $d ) > (float) $max['total_dimensions'] ) {
			return false;
		}
		return true;
	}

	/** Menor caixa em que todas as unidades cabem (por medida e por peso), ou null. */
	private function caixa_para( $units ) {
		$units = array_values( $units );
		$sig   = array();
		$peso  = 0.0;
		foreach ( $units as $u ) {
			$sig[] = $u['key'] . '|' . $u['length'] . 'x' . $u['width'] . 'x' . $u['height'] . '|' . $u['weight'];
			$peso += (float) $u['weight'];
		}
		$k = md5( implode( ';', $sig ) );
		if ( array_key_exists( $k, $this->cache ) ) {
			return $this->cache[ $k ];
		}
		$lim_peso = isset( $this->limits['max']['weight'] ) ? (float) $this->limits['max']['weight'] : 30.0;

		// Produto com caixa dedicada (ex.: 36 canecas por caixa).
		$ded = $this->dedicada( $units );
		if ( $ded ) {
			$total = $peso + (float) $ded['tara'];
			$ok    = count( $units ) <= $ded['n'] && $total <= (float) $ded['peso_max'] + 0.0005 && ( $lim_peso <= 0 || $total <= $lim_peso + 0.0005 ) && $this->cabe_no_servico( $ded );
			$this->cache[ $k ] = $ok ? $ded : null;
			return $this->cache[ $k ];
		}

		$achou = null;
		foreach ( $this->caixas as $cx ) {
			$total = $peso + (float) $cx['tara'];
			if ( $total > (float) $cx['peso_max'] + 0.0005 || ( $lim_peso > 0 && $total > $lim_peso + 0.0005 ) ) {
				continue;
			}
			$sp = new SpacePacker( (float) $cx['c'], (float) $cx['l'], (float) $cx['a'] );
			if ( $sp->pack( $units ) ) {
				$achou = $cx;
				break;
			}
		}
		$this->cache[ $k ] = $achou;
		return $achou;
	}

	public function fits( $units, $index ) {
		if ( $this->caixa_para( $units ) ) {
			return true;
		}
		// Produto maior (ou mais pesado) que todas as caixas: viaja sozinho, com a propria medida.
		return 1 === count( $units );
	}

	public function describe( $units, $index ) {
		$cx = $this->caixa_para( $units );
		if ( ! $cx ) {
			return null;
		}
		return array(
			'length'    => (float) $cx['c'],
			'width'     => (float) $cx['l'],
			'height'    => (float) $cx['a'],
			'packaging' => array(
				'id'           => 'dcfrete-' . sanitize_title( $cx['nome'] ),
				'name'         => 'Caixa ' . $cx['nome'],
				'empty_weight' => (float) $cx['tara'],
			),
		);
	}
}
