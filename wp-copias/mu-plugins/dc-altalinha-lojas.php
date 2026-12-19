<?php
/**
 * Lojas Alta Linha Móveis (altalinhamoveis.giftbrand.com.br) e Alta Linha Prime (altalinhaprime.giftbrand.com.br).
 * Mesmo modelo da Cast (dc-cast-loja.php): categoria própria com os produtos padrão das franquias (1456),
 * página inicial copiada da Casafinna e um painel para cada loja (no menu PAINÉIS) onde a loja sobe os 6 logos
 * e escolhe a cor principal, a cor de fundo e a imagem de fundo.
 * Os logos ficam nas opções dcal_<loja>_logos com os mesmos nomes de campo do sistema de logo nos produtos
 * (omx_logo, omx_logo_branco...). No sistema de logo (dc-ouro-logo-mockup.php) a Móveis é a "franquia" -3 e a Prime a -4.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcal_lojas() {
	return apply_filters( 'dcal_lojas', dcal_lojas_base() ); // novas lojas entram pelo filtro (dc-lojas-agaxtur-schunk.php)
}

function dcal_lojas_base() {
	return array(
		'moveis' => array(
			'nome'  => 'Alta Linha Móveis',
			'host'  => 'altalinhamoveis.giftbrand.com.br',
			'slug'  => 'alta-linha-moveis',
			'cat_n' => 'ALTA LINHA MÓVEIS',
			'fr'    => -3,
		),
		'prime'  => array(
			'nome'  => 'Alta Linha Prime',
			'host'  => 'altalinhaprime.giftbrand.com.br',
			'slug'  => 'alta-linha-prime',
			'cat_n' => 'ALTA LINHA PRIME',
			'fr'    => -4,
		),
	);
}

function dcal_logo_slots() {
	return array(
		'omx_logo'                 => array( 'Horizontal colorido', 'Para fundo claro. PNG com fundo transparente.', 'claro' ),
		'omx_logo_branco'          => array( 'Horizontal branco', 'Todo branco, para fundo escuro. PNG transparente.', 'escuro' ),
		'omx_logo_escuro'          => array( 'Horizontal colorido para fundo escuro', 'Opcional. Símbolo colorido e letras brancas.', 'escuro' ),
		'omx_logo_vertical'        => array( 'Vertical colorido', 'Para áreas altas (caneta, squeeze). Fundo claro.', 'claro' ),
		'omx_logo_vertical_branco' => array( 'Vertical branco', 'Todo branco, para fundo escuro.', 'escuro' ),
		'omx_logo_vertical_escuro' => array( 'Vertical colorido para fundo escuro', 'Opcional. Símbolo colorido e letras brancas.', 'escuro' ),
	);
}

function dcal_cfg( $k ) {
	$o = get_option( 'dcal_' . $k . '_cfg' );
	$o = is_array( $o ) ? $o : array();
	return array_merge( array( 'cor' => '#D4AF37', 'fundo' => '#F7F3EC', 'fundo_img' => 0 ), $o );
}

function dcal_logos_salvos( $k ) {
	$o = get_option( 'dcal_' . $k . '_logos' );
	return is_array( $o ) ? $o : array();
}

/* Loja do endereço atual ('moveis', 'prime') ou ''. */
function dcal_atual() {
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	foreach ( dcal_lojas() as $k => $l ) {
		if ( $l['host'] === $h ) {
			return $k;
		}
	}
	return '';
}

function dcal_host_loja() {
	return '' !== dcal_atual();
}

/* Para o sistema de logo nos produtos. */
function dcal_fr_atual() {
	$k = dcal_atual();
	return $k ? (int) dcal_lojas()[ $k ]['fr'] : 0;
}

function dcal_chave_por_fr( $fr ) {
	foreach ( dcal_lojas() as $k => $l ) {
		if ( (int) $l['fr'] === (int) $fr ) {
			return $k;
		}
	}
	return '';
}

function dcal_logos_por_fr( $fr ) {
	$k = dcal_chave_por_fr( $fr );
	return $k ? dcal_logos_salvos( $k ) : array();
}

function dcal_cat_por_fr( $fr ) {
	$k = dcal_chave_por_fr( $fr );
	return $k ? (int) get_option( 'dcal_' . $k . '_cat', 1456 ) : 1456;
}

/* Config de cada loja para o sistema de lojas parceiras (dcpt_cfg). */
add_filter(
	'dcpt_cfg',
	function ( $cfg ) {
		foreach ( dcal_lojas() as $k => $l ) {
			$c    = dcal_cfg( $k );
			$sv   = dcal_logos_salvos( $k );
			$logo = ! empty( $sv['omx_logo_escuro'] ) ? (int) $sv['omx_logo_escuro'] : ( ! empty( $sv['omx_logo_branco'] ) ? (int) $sv['omx_logo_branco'] : ( ! empty( $sv['omx_logo'] ) ? (int) $sv['omx_logo'] : 0 ) ); // cabeçalho escuro: prefere o logo colorido para fundo escuro
			$cfg[ $l['host'] ] = array(
				'nome'   => $l['nome'],
				'meta'   => '_dc_' . str_replace( '-', '_', $l['slug'] ),
				'cat'    => $l['slug'],
				'page'   => (int) get_option( 'dcal_' . $k . '_page', 0 ),
				'logo'   => $logo,
				'icon'   => 0,
				'logo_h' => 66,
				'cor'    => $c['cor'],
				'fundo'  => ( 'cvc' === $k ? '#0B1F5E' : '#14110D' ),
			);
		}
		return $cfg;
	}
);

/* Página própria (cópia da Casafinna): sem o banner e as categorias do layout padrão, a página já tem os ícones. */
add_filter(
	'dclay_stores',
	function ( $s ) {
		foreach ( dcal_lojas() as $k => $l ) {
			if ( isset( $s[ $l['host'] ] ) ) {
				$s[ $l['host'] ]['hero'] = false;
				$s[ $l['host'] ]['cats'] = false;
				$s[ $l['host'] ]['cor']  = dcal_cfg( $k )['cor'];
			}
		}
		return $s;
	}
);

/* Fundo da página da loja (cor e, se tiver, imagem). */
add_action(
	'wp_head',
	function () {
		$k = dcal_atual();
		if ( is_admin() || ! $k ) {
			return;
		}
		$c   = dcal_cfg( $k );
		$img = $c['fundo_img'] ? (string) wp_get_attachment_image_url( (int) $c['fundo_img'], 'full' ) : '';
		echo '<style id="dcal-fundo">body{background-color:' . esc_html( $c['fundo'] ) . '!important;' . ( $img ? 'background-image:url(' . esc_url( $img ) . ')!important;background-size:cover!important;background-attachment:fixed!important;background-position:center!important;' : '' ) . '}</style>'; // phpcs:ignore
	},
	140
);

/* ---------- Painéis: PAINÉIS > Alta Linha Móveis / Alta Linha Prime ---------- */

add_action(
	'admin_menu',
	function () {
		// Cada loja tem a sua pagina; o menu PAINEIS (dc-paineis-menu.php) junta as duas e tira estes itens soltos da barra.
		add_menu_page( 'Alta Linha Móveis', 'Alta Linha Móveis', 'manage_options', 'dcal-moveis', 'dcal_pagina', 'dashicons-format-image', 58 );
		add_menu_page( 'Alta Linha Prime', 'Alta Linha Prime', 'manage_options', 'dcal-prime', 'dcal_pagina', 'dashicons-format-image', 58 );
		foreach ( dcal_lojas() as $k => $l ) {
			if ( 'moveis' !== $k && 'prime' !== $k ) {
				add_menu_page( $l['nome'], $l['nome'], 'manage_options', 'dcal-' . $k, 'dcal_pagina', 'dashicons-format-image', 58 );
			}
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( false !== strpos( (string) $hook, 'dcal-' ) ) {
			wp_enqueue_media();
		}
	}
);

add_action(
	'admin_post_dcal_logos',
	function () {
		$k = isset( $_POST['dcal_loja'] ) ? sanitize_key( wp_unslash( $_POST['dcal_loja'] ) ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! isset( dcal_lojas()[ $k ] ) || ! isset( $_POST['dcal_n'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcal_n'] ) ), 'dcal_logos_' . $k ) ) {
			wp_die( 'Sem permissão.' );
		}
		$ok  = array( 'image/png', 'image/webp', 'image/svg+xml', 'image/jpeg' );
		$new = array();
		foreach ( array_keys( dcal_logo_slots() ) as $s ) {
			$id = isset( $_POST[ $s ] ) ? absint( $_POST[ $s ] ) : 0;
			if ( $id && 'attachment' === get_post_type( $id ) && in_array( get_post_mime_type( $id ), $ok, true ) ) {
				$new[ $s ] = $id;
			}
		}
		update_option( 'dcal_' . $k . '_logos', $new, false );
		$cfg = dcal_cfg( $k );
		foreach ( array( 'dcal_cor' => 'cor', 'dcal_fundo' => 'fundo' ) as $campo => $ck ) {
			$v = isset( $_POST[ $campo ] ) ? sanitize_hex_color( wp_unslash( $_POST[ $campo ] ) ) : ''; // phpcs:ignore
			if ( $v ) {
				$cfg[ $ck ] = $v;
			}
		}
		$fi               = isset( $_POST['dcal_fundo_img'] ) ? absint( $_POST['dcal_fundo_img'] ) : 0;
		$cfg['fundo_img'] = ( $fi && wp_attachment_is_image( $fi ) ) ? $fi : 0;
		update_option( 'dcal_' . $k . '_cfg', $cfg, false );
		dcal_limpa_cache();
		wp_safe_redirect( add_query_arg( array( 'page' => 'dcal-' . $k, 'salvo' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}
);

function dcal_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'dcal-moveis'; // phpcs:ignore
	$k  = isset( dcal_lojas()[ substr( $pg, 5 ) ] ) ? substr( $pg, 5 ) : 'moveis';
	$l  = dcal_lojas()[ $k ];
	$sv = dcal_logos_salvos( $k );
	$feitos = count( $sv );
	$pid    = (int) get_option( 'dcal_' . $k . '_page', 0 );
	$n      = (int) get_option( 'dcal_' . $k . '_prod_n', 0 );
	echo '<style>.dcal{max-width:1040px;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}.dcal h1{font-size:26px;margin:18px 0 6px}.dcal .sub{color:#5b6478;margin:0 0 18px;font-size:14px;line-height:1.5}'
		. '.dcal-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:16px}.dcal-c{background:#fff;border:1px solid #dfe3ea;border-radius:14px;padding:16px}'
		. '.dcal-c h3{margin:0 0 4px;font-size:15px}.dcal-c p{margin:0 0 12px;color:#667085;font-size:12.5px}'
		. '.dcal-v{height:130px;border-radius:10px;border:1px dashed #cfd5df;display:flex;align-items:center;justify-content:center;overflow:hidden;margin:0 0 12px}'
		. '.dcal-v.claro{background:#fff}.dcal-v.escuro{background:#14110d}.dcal-v img{max-width:86%;max-height:86%;object-fit:contain}.dcal-v em{color:#98a2b3;font-size:12.5px;font-style:normal}'
		. '.dcal-b{display:flex;gap:8px}.dcal .button-primary{background:#b8902b;border-color:#b8902b}.dcal-ok{background:#ecfdf3;border-left:4px solid #12805c;padding:10px 14px;border-radius:8px;margin:0 0 16px}'
		. '.dcal-st{display:inline-block;font-size:12px;padding:2px 8px;border-radius:99px;background:#f2f4f7;color:#475467;margin-left:6px;vertical-align:middle}.dcal-st.on{background:#d1fadf;color:#05603a}</style>';
	echo '<div class="wrap dcal"><h1>Identidade da ' . esc_html( $l['nome'] ) . ' <span class="dcal-st ' . ( $feitos ? 'on' : '' ) . '">' . (int) $feitos . ' de 6 enviados</span></h1>';
	echo '<p class="sub">Loja: <a href="https://' . esc_attr( $l['host'] ) . '/" target="_blank" rel="noopener"><b>' . esc_html( $l['host'] ) . '</b></a>'
		. ( $pid ? ' · página inicial: <a href="' . esc_url( admin_url( 'post.php?post=' . $pid . '&action=elementor' ) ) . '">editar no Elementor</a>' : '' )
		. ( $n ? ' · ' . (int) $n . ' produtos na categoria ' . esc_html( $l['cat_n'] ) : '' ) . '<br>'
		. 'Envie os logos da marca. O sistema aplica o logo certo em cada produto (fundo claro ou escuro, formato horizontal ou vertical). Os dois <b>obrigatórios</b> são o <b>horizontal colorido</b> e o <b>horizontal branco</b>; os outros melhoram o resultado. Use <b>PNG com fundo transparente</b> (JPG deixa uma caixa branca em volta).</p>';
	if ( ! empty( $_GET['salvo'] ) ) { // phpcs:ignore
		echo '<div class="dcal-ok">Salvo.</div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcal_logos"><input type="hidden" name="dcal_loja" value="' . esc_attr( $k ) . '">' . wp_nonce_field( 'dcal_logos_' . $k, 'dcal_n', true, false ) . '<div class="dcal-g">';
	foreach ( dcal_logo_slots() as $s => $d ) {
		$id  = isset( $sv[ $s ] ) ? (int) $sv[ $s ] : 0;
		$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		if ( $id && ! $url ) {
			$url = (string) wp_get_attachment_url( $id );
		}
		echo '<div class="dcal-c"><h3>' . esc_html( $d[0] ) . '</h3><p>' . esc_html( $d[1] ) . '</p>'
			. '<div class="dcal-v ' . esc_attr( $d[2] ) . '">' . ( $url ? '<img src="' . esc_url( $url ) . '" alt="">' : '<em>Nenhum arquivo</em>' ) . '</div>'
			. '<input type="hidden" name="' . esc_attr( $s ) . '" value="' . (int) $id . '">'
			. '<div class="dcal-b"><button type="button" class="button dcal-esc">' . ( $url ? 'Trocar' : 'Escolher arquivo' ) . '</button><button type="button" class="button dcal-tir"' . ( $url ? '' : ' style="display:none"' ) . '>Tirar</button></div></div>';
	}
	echo '</div>';
	$cf   = dcal_cfg( $k );
	$fid  = (int) $cf['fundo_img'];
	$furl = $fid ? (string) wp_get_attachment_image_url( $fid, 'medium' ) : '';
	echo '<h2 style="margin:26px 0 10px;font-size:18px">Aparência da loja</h2><div class="dcal-g">'
		. '<div class="dcal-c"><h3>Cor principal</h3><p>Botões e destaques da loja. Digite o código (ex.: #D4AF37) ou escolha no quadrado.</p><div style="display:flex;gap:8px;align-items:center"><input type="color" class="dcal-cs" value="' . esc_attr( $cf['cor'] ) . '" style="width:48px;height:40px;padding:0"><input type="text" name="dcal_cor" class="dcal-ct" value="' . esc_attr( $cf['cor'] ) . '" maxlength="7" style="width:120px;font-family:monospace"></div></div>'
		. '<div class="dcal-c"><h3>Cor de fundo</h3><p>Fundo da página da loja, em volta dos produtos.</p><div style="display:flex;gap:8px;align-items:center"><input type="color" class="dcal-cs" value="' . esc_attr( $cf['fundo'] ) . '" style="width:48px;height:40px;padding:0"><input type="text" name="dcal_fundo" class="dcal-ct" value="' . esc_attr( $cf['fundo'] ) . '" maxlength="7" style="width:120px;font-family:monospace"></div></div>'
		. '<div class="dcal-c"><h3>Imagem de fundo</h3><p>Opcional. Foto em volta dos produtos (fica no lugar da cor). Horizontal, ex.: 1920 x 1080 px.</p><div class="dcal-v claro">' . ( $furl ? '<img src="' . esc_url( $furl ) . '" alt="">' : '<em>Nenhum arquivo</em>' ) . '</div><input type="hidden" name="dcal_fundo_img" value="' . (int) $fid . '"><div class="dcal-b"><button type="button" class="button dcal-esc">' . ( $furl ? 'Trocar' : 'Escolher arquivo' ) . '</button><button type="button" class="button dcal-tir"' . ( $furl ? '' : ' style="display:none"' ) . '>Tirar</button></div></div>'
		. '</div><p style="margin-top:18px"><button type="submit" class="button button-primary button-hero">Salvar</button></p></form></div>';
	?>
<script>(function($){function card(el){return $(el).closest('.dcal-c');}
$('.dcal-esc').on('click',function(e){e.preventDefault();var c=card(this),fr=wp.media({title:'Escolher imagem',button:{text:'Usar esta imagem'},library:{type:['image']},multiple:false});
fr.on('select',function(){var a=fr.state().get('selection').first().toJSON();var u=(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url);c.find('input[type=hidden]').val(a.id);c.find('.dcal-v').html('<img src="'+u+'" alt="">');c.find('.dcal-esc').text('Trocar');c.find('.dcal-tir').show();});fr.open();});
$('.dcal-c').each(function(){var s=$(this).find('.dcal-cs'),t=$(this).find('.dcal-ct');if(!s.length){return;}s.on('input',function(){t.val(this.value.toUpperCase());});t.on('input',function(){if(/^#[0-9a-fA-F]{6}$/.test(this.value)){s.val(this.value);}});});
$('.dcal-tir').on('click',function(e){e.preventDefault();var c=card(this);c.find('input[type=hidden]').val('0');c.find('.dcal-v').html('<em>Nenhum arquivo</em>');c.find('.dcal-esc').text('Escolher arquivo');$(this).hide();});})(jQuery);</script>
	<?php
}

/* ---------- Montagem (uma vez por loja): categoria com os produtos padrão (1456) e página inicial copiada da Casafinna ---------- */
add_action(
	'init',
	function () {
		if ( ! function_exists( 'wc_get_product' ) || ! term_exists( 1456, 'product_cat' ) || ! get_post( 109107 ) ) {
			return;
		}
		foreach ( dcal_lojas() as $k => $l ) {
			if ( get_option( 'dcal_' . $k . '_setup_v1' ) ) {
				continue;
			}
			update_option( 'dcal_' . $k . '_setup_v1', time(), false );

			// 1) categoria da loja
			$t = term_exists( $l['slug'], 'product_cat' );
			if ( ! $t ) {
				$t = wp_insert_term( $l['cat_n'], 'product_cat', array( 'slug' => $l['slug'] ) );
			}
			$tid = ( is_array( $t ) && isset( $t['term_id'] ) ) ? (int) $t['term_id'] : ( is_numeric( $t ) ? (int) $t : 0 );
			if ( $tid ) {
				update_option( 'dcal_' . $k . '_cat', $tid, false );
				$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true, 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => (int) ( isset( $l['fonte'] ) ? $l['fonte'] : 1456 ), 'include_children' => false ) ) ) ); // phpcs:ignore
				foreach ( $ids as $id ) {
					wp_set_object_terms( (int) $id, array( $tid ), 'product_cat', true );
				}
				update_option( 'dcal_' . $k . '_prod_n', count( $ids ), false );
			}

			// 2) página inicial: cópia da página da Casafinna
			if ( ! get_option( 'dcal_' . $k . '_page' ) ) {
				$orig = get_post( 109107 );
				$novo = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $l['nome'], 'post_name' => $l['slug'] . '-loja', 'post_content' => $orig->post_content ), true );
				if ( $novo && ! is_wp_error( $novo ) ) {
					foreach ( get_post_meta( 109107 ) as $mk => $v ) {
						if ( in_array( $mk, array( '_edit_lock', '_edit_last', '_elementor_css' ), true ) ) {
							continue;
						}
						if ( '_elementor_data' === $mk ) {
							update_post_meta( $novo, $mk, str_replace( 'Casafinna', $l['nome'], wp_slash( (string) $v[0] ) ) );
							continue;
						}
						update_post_meta( $novo, $mk, wp_slash( maybe_unserialize( $v[0] ) ) );
					}
					update_option( 'dcal_' . $k . '_page', (int) $novo, false );
				}
			}
		}
		dcal_limpa_cache();
	},
	75
);

/* ---------- Cache de página (cada subdomínio tem a sua pasta no WP Rocket) ---------- */
function dcal_limpa_cache() {
	foreach ( dcal_lojas() as $l ) {
		$dir = WP_CONTENT_DIR . '/cache/wp-rocket/' . $l['host'];
		if ( ! is_dir( $dir ) ) {
			continue;
		}
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $it as $f ) {
			if ( $f->isFile() && 0 === strpos( $f->getFilename(), 'index' ) ) {
				@unlink( $f->getPathname() ); // phpcs:ignore
			}
		}
	}
}
add_action( 'save_post_product', 'dcal_limpa_cache', 99 );
add_action(
	'set_object_terms',
	function ( $o, $t, $tt, $tax ) {
		if ( 'product_cat' === $tax && 'product' === get_post_type( $o ) ) {
			dcal_limpa_cache();
		}
	},
	10,
	4
);
