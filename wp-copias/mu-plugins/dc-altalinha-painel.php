<?php
/**
 * Painel novo de personalizar (/personalize-novo/) com as cores, o logo e os produtos de cada loja do padrao Alta Linha (17/12/2026).
 * O painel nasce com as cores do Turismo (rosa); aqui trocamos pelas da loja. Funcoes usadas: dcts_html (dc-turismo-sacola.php) e dctn_produtos (dc-turismo-novo.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dcalp_rgb( $hex ) {
	$h = ltrim( (string) $hex, '#' );
	if ( 6 !== strlen( $h ) ) {
		return array( 255, 120, 0 );
	}
	return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ) );
}

/* Mistura a cor com branco: $t = 0 (a propria cor) a 1 (branco). */
function dcalp_mix( $hex, $t ) {
	$r = dcalp_rgb( $hex );
	$o = '#';
	foreach ( $r as $v ) {
		$o .= str_pad( dechex( (int) round( $v + ( 255 - $v ) * $t ) ), 2, '0', STR_PAD_LEFT );
	}
	return strtoupper( $o );
}

function dcalp_logo_url( $k ) {
	$sv = function_exists( 'dcal_logos_salvos' ) ? dcal_logos_salvos( $k ) : array();
	foreach ( array( 'omx_logo_escuro', 'omx_logo_branco', 'omx_logo' ) as $s ) {
		if ( ! empty( $sv[ $s ] ) ) {
			$u = wp_get_attachment_url( (int) $sv[ $s ] );
			if ( $u ) {
				return $u;
			}
		}
	}
	return '';
}

/* Tema do painel da loja do endereco atual (TODAS as lojas): Alta Linha (dcal) pelo cadastro da loja; as demais pela lista abaixo. Franquear/Tripin/Pizzarazzo ficam com o tema do Turismo. */
function dcalp_loja() {
	static $r = null;
	if ( null !== $r ) {
		return $r;
	}
	$r = array();
	$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : ''; // phpcs:ignore
	if ( function_exists( 'dcal_atual' ) && dcal_atual() ) {
		$k  = dcal_atual();
		$c  = dcal_cfg( $k );
		$lj = dcal_lojas();
		$r  = array( 'k' => $k, 'nome' => isset( $lj[ $k ]['nome'] ) ? $lj[ $k ]['nome'] : 'Personalize', 'cor' => strtoupper( $c['cor'] ), 'cab' => ! empty( $c['cab'] ) ? strtoupper( $c['cab'] ) : '#14110D', 'logo' => dcalp_logo_url( $k ), 'extra' => 0 );
		return $r;
	}
	$up  = 'https://divulgarcriacoes.com.br/wp-content/uploads/';
	$ext = apply_filters(
		'dcalp_lojas_extras',
		array(
			'ouromoderno.giftbrand.com.br' => array( 'k' => 'ouro', 'nome' => 'Ouro Moderno', 'cor' => '#F5B400', 'cab' => '#0B2A5B', 'logo' => $up . '2026/11/ouro-moderno-email-branco.png' ),
			'casafinna.giftbrand.com.br'   => array( 'k' => 'casafinna', 'nome' => 'Casafinna Premium', 'cor' => '#1E5BD8', 'cab' => '#1A1512', 'logo' => $up . '2026/10/imgi_37_casa-logo4-2.png' ),
			'cast.giftbrand.com.br'        => array( 'k' => 'cast', 'nome' => 'Cast', 'cor' => '#1E5BD8', 'cab' => '#111111', 'logo' => $up . '2026/09/logo-branco-horizontal.png' ),
		)
	);
	if ( isset( $ext[ $h ] ) ) {
		$r = array_merge( array( 'extra' => 1 ), $ext[ $h ] );
		// Ouro Moderno: o painel e da ESCOLA (logo e nome dela), nunca do Ouro Moderno.
		if ( 'ouro' === $r['k'] ) {
			$e = dcalp_escola_ouro();
			if ( $e ) {
				$r['escola'] = $e;
				$r['nome']   = '' !== $e['nome'] ? $e['nome'] : $r['nome'];
				$r['logo']   = reset( $e['logos'] );
				$r['home']   = '/?lf=' . $e['slug'];
			}
		}
	}
	return $r;
}

/* Escola da loja do Ouro Moderno: a conta logada (escola) ou ?lf=<slug> (guardado em cookie). Logos e nome vem do cadastro da escola. */
function dcalp_escola_ouro() {
	$uid = 0;
	if ( is_user_logged_in() && function_exists( 'omx_is_escola' ) && omx_is_escola() ) {
		$uid = function_exists( 'omx_parent' ) ? (int) omx_parent( get_current_user_id() ) : get_current_user_id();
	}
	if ( ! $uid ) {
		$slug = isset( $_GET['lf'] ) ? sanitize_key( wp_unslash( $_GET['lf'] ) ) : ( isset( $_COOKIE['dcalp_lf'] ) ? sanitize_key( wp_unslash( $_COOKIE['dcalp_lf'] ) ) : '' ); // phpcs:ignore
		if ( '' !== $slug ) {
			$q = get_users( array( 'meta_key' => 'omx_slug', 'meta_value' => $slug, 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore
			if ( $q ) {
				$uid = (int) $q[0];
				if ( isset( $_GET['lf'] ) && ! headers_sent() ) { // phpcs:ignore
					setcookie( 'dcalp_lf', $slug, 0, '/', '', true, true );
				}
			}
		}
	}
	if ( ! $uid ) {
		return array();
	}
	$logos = array();
	foreach ( array( 'omx_logo_escuro', 'omx_logo_branco', 'omx_logo' ) as $s ) {
		$id = (int) get_user_meta( $uid, $s, true );
		if ( $id ) {
			$u = wp_get_attachment_url( $id );
			if ( $u ) {
				$logos[ $s ] = $u;
			}
		}
	}
	if ( ! $logos ) {
		return array();
	}
	return array( 'uid' => $uid, 'nome' => (string) get_user_meta( $uid, 'omx_escola', true ), 'slug' => (string) get_user_meta( $uid, 'omx_slug', true ), 'logos' => $logos );
}

/* Pagina da escola (ex.: /says/): guarda a escola em cookie, para o painel mostrar o logo dela mesmo sem ?lf= no endereco. */
add_action(
	'template_redirect',
	function () {
		$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
		if ( 'ouromoderno.giftbrand.com.br' !== $h || headers_sent() ) {
			return;
		}
		$p = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore
		if ( '' === $p || false !== strpos( $p, '/' ) ) {
			return;
		}
		$slug = sanitize_key( $p );
		$q    = get_users( array( 'meta_key' => 'omx_slug', 'meta_value' => $slug, 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore
		if ( $q ) {
			setcookie( 'dcalp_lf', $slug, 0, '/', '', true, true );
		}
	},
	1
);

/* Pagina da escola em cache: o proprio navegador guarda a escola (cookie) e poe ?lf= nos links do painel. */
add_action(
	'wp_head',
	function () {
		$h = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) : ''; // phpcs:ignore
		if ( 'ouromoderno.giftbrand.com.br' !== $h ) {
			return;
		}
		// Faixa da escola em todas as paginas da loja Ouro (logo da escola + em parceria com Ouro Moderno), pelo cookie/?lf=.
		$mapa = array();
		foreach ( get_users( array( 'meta_key' => 'omx_slug', 'meta_compare' => 'EXISTS', 'number' => 300, 'fields' => 'ID' ) ) as $uid ) { // phpcs:ignore
			$sl = (string) get_user_meta( $uid, 'omx_slug', true );
			$lg = '';
			foreach ( array( 'omx_logo_escuro', 'omx_logo_branco', 'omx_logo' ) as $s ) {
				$id = (int) get_user_meta( $uid, $s, true );
				if ( $id && ! $lg ) {
					$lg = (string) wp_get_attachment_url( $id );
				}
			}
			if ( '' !== $sl && $lg ) {
				$mapa[ $sl ] = array( wp_make_link_relative( $lg ), (string) get_user_meta( $uid, 'omx_escola', true ) );
			}
		}
		if ( $mapa ) {
			echo '<script>document.addEventListener("DOMContentLoaded",function(){try{var M=' . wp_json_encode( $mapa ) . ',p=location.pathname.replace(/^\/|\/$/g,""),q=/[?&]lf=([a-z0-9_-]+)/i.exec(location.search),c=/(?:^|; )dcalp_lf=([^;]+)/.exec(document.cookie),lf=(q&&q[1])||(c&&c[1])||"";if(!lf||!M[lf]||p===lf||p.indexOf("personalize-novo")===0||document.querySelector(".nvh,.dcsch-top,.dclp-top,.dcle-top")){return;}var d=document.createElement("div");d.style.cssText="background:#0B2A5B;border-bottom:3px solid #F5B400;padding:10px 20px;display:flex;align-items:center;justify-content:space-between;gap:14px;font-family:system-ui,Arial,sans-serif";d.innerHTML="<a href=\\"/?lf="+lf+"\\" style=\\"display:flex;align-items:center\\"><img src=\\""+M[lf][0]+"\\" alt=\\""+M[lf][1]+"\\" style=\\"height:46px;width:auto\\"></a><span style=\\"color:#fff;opacity:.85;font-size:13px\\">em parceria com <b style=\\"color:#F5B400\\">Ouro Moderno</b></span>";document.body.insertBefore(d,document.body.firstChild);}catch(e){}});</script>';
		}
		echo '<script>document.addEventListener("DOMContentLoaded",function(){try{var a=document.querySelector("a[href*=\'lf=\']"),m=a&&/[?&]lf=([a-z0-9_-]+)/i.exec(a.getAttribute("href"));if(!m){return;}var lf=m[1];document.cookie="dcalp_lf="+lf+";path=/;secure;samesite=lax";[].forEach.call(document.querySelectorAll("a[href^=\'/personalize-novo\']"),function(x){var u=x.getAttribute("href");if(u.indexOf("lf=")<0){x.setAttribute("href",u+(u.indexOf("?")<0?"?":"&")+"lf="+lf);}});}catch(e){}});</script>';
	},
	99
);

/* Fundos, logos e (abaixo) produtos da loja. */
add_filter(
	'dcts_config',
	function ( $c ) {
		$L = dcalp_loja();
		if ( ! $L ) {
			return $c;
		}
		$k = $L['k'];
		$c['selos'] = ( 'bambi' === $k ) ? array(
			array( 'n' => 'B laranja', 'u' => '/wp-content/uploads/2026/12/selo-bambi-b-laranja.svg' ),
			array( 'n' => 'B roxo', 'u' => '/wp-content/uploads/2026/12/selo-bambi-b-roxo.svg' ),
			array( 'n' => 'B branco', 'u' => '/wp-content/uploads/2026/12/selo-bambi-b-branco.svg' ),
		) : array(); // os selos (Criando experiencias unicas...) sao so do Turismo; a Bambi tem os dela
		if ( 'bambi' !== $k ) {
			$c['fundos'] = array(); // os fundos do Turismo (mapa, Eiffel...) so valem para o Turismo
		}
		if ( ! empty( $L['extra'] ) && ! empty( $L['logo'] ) ) {
			$c['logos'] = array( array( 'k' => 'cor', 'n' => 'Logo', 'u' => $L['logo'] ) );
		}
		if ( 'bambi' === $k ) {
			$f = array();
			foreach ( array( 123804, 123805, 123806, 123807, 123808, 123809, 123810 ) as $i => $id ) {
				$u = wp_get_attachment_image_url( $id, 'large' );
				$t = wp_get_attachment_image_url( $id, 'thumbnail' );
				if ( $u ) {
					$f[] = array( 'n' => 'Sorvete ' . ( $i + 1 ), 'u' => wp_make_link_relative( $u ), 't' => wp_make_link_relative( $t ? $t : $u ) );
				}
			}
			if ( $f ) {
				$c['fundos'] = $f;
			}
		}
		if ( empty( $c['logos'] ) ) {
			$sv  = function_exists( 'dcal_logos_salvos' ) ? dcal_logos_salvos( $k ) : array();
			$map = array( 'omx_logo' => array( 'cor', 'Colorido' ), 'omx_logo_branco' => array( 'branco', 'Branco' ), 'omx_logo_escuro' => array( 'ce', 'Colorido para fundo escuro' ), 'omx_logo_vertical' => array( 'v', 'Vertical' ), 'omx_logo_vertical_branco' => array( 'vb', 'Vertical branco' ), 'omx_logo_vertical_escuro' => array( 've', 'Vertical para fundo escuro' ) );
			$out = array();
			foreach ( $map as $s => $m ) {
				if ( ! empty( $sv[ $s ] ) ) {
					$u = wp_get_attachment_url( (int) $sv[ $s ] );
					if ( $u ) {
						$out[] = array( 'k' => $m[0], 'n' => $m[1], 'u' => wp_make_link_relative( $u ) );
					}
				}
			}
			$c['logos'] = $out;
		}
		return $c;
	}
);

add_filter(
	'dctn_produtos',
	function ( $p ) {
		$L = dcalp_loja();
		if ( ! $L ) {
			return $p;
		}
		$out  = array();
		$foto = 'bambi' === $L['k'] ? (int) get_option( 'dcmpa_bambi_foto' ) : 0;
		if ( $foto ) {
			$out[] = array( 'id' => 'mousepad', 'n' => 'Mouse pad', 'foto' => $foto, 'u' => get_permalink( 60350 ) );
		}
		$out[] = array( 'id' => 'camiseta', 'n' => 'Camiseta', 'foto' => 122211 );
		$out[] = array( 'id' => 'caneca', 'n' => 'Caneca', 'foto' => 123819 );
		foreach ( $p as $i ) {
			if ( 'bolsinha' === $i['id'] ) {
				$out[] = $i;
			}
		}
		return apply_filters( 'dcalp_produtos', $out );
	}
);

/* Pagina do mouse pad (Bambi): a coluna da esquerda continua com os outros produtos abaixo dele. */
add_filter(
	'dcmpa_outros_produtos',
	function ( $l ) {
		foreach ( array( array( 'Camiseta', 122211, 'camiseta' ), array( 'Caneca', 123819, 'caneca' ), array( 'Porta-moedas', 123709, 'bolsinha' ) ) as $o ) {
			$u   = wp_get_attachment_image_url( $o[1], 'thumbnail' );
			$l[] = array( $o[0], $u ? wp_make_link_relative( $u ) : '', '/personalize-novo/?prod=' . $o[2], false );
		}
		return $l;
	}
);

/* Troca as cores rosa do painel pelas da loja, poe o logo no topo e tira o aviao. */
function dcalt_tema_painel( $h ) {
	// Estampa escura (todas as lojas): devolve as dobras e o brilho do tecido da foto, para nao ficar chapado (efeito de subtracao).
	$fn = 'function detalhe(B,M,gn,ex){M=M||mb;gn=gn||95;ex=ex||1;var x=B.x,y=B.y,w=M.width,h=M.height;if(!window._pf||window._pf.k!==x+","+y+","+w+","+h){var k=document.createElement("canvas");k.width=k.height=W;var kx=k.getContext("2d");kx.drawImage(photo,0,0,W,W);window._pf={k:x+","+y+","+w+","+h,d:kx.getImageData(x,y,w,h).data};}var b=ctx.getImageData(x,y,w,h),p=oc.getImageData(x,y,w,h),d=b.data,s=p.data,g=window._pf.d;for(var i=0;i<d.length;i+=4){var a=s[i+3]/255;if(a<=0){continue;}var pl=(0.299*s[i]+0.587*s[i+1]+0.114*s[i+2])/255,dk=Math.max(0,1-pl*1.7);if(dk<=0){continue;}var L=(0.299*g[i]+0.587*g[i+1]+0.114*g[i+2])/255,Lc=Math.max(0,Math.min(1,(L-0.62)*2.8)),ad=dk*a*(Math.pow(Lc,ex)*gn+(ex>1?0:10*L));d[i]=Math.min(255,d[i]+ad);d[i+1]=Math.min(255,d[i+1]+ad*0.97);d[i+2]=Math.min(255,d[i+2]+ad*0.95);}ctx.putImageData(b,x,y);}';
	$ant = "layer(mb,B.x,B.y,pb);\n ctx.globalCompositeOperation='multiply';ctx.drawImage(off,0,0);";
	if ( false !== strpos( $h, $ant ) && false !== strpos( $h, 'function draw(){' ) ) {
		$h = str_replace( 'function draw(){', $fn . "\nfunction draw(){", $h );
		// cores um pouco mais vivas (saturacao e contraste leves), sem perder o tecido: o filtro so vale para a estampa
		$viv = str_replace( 'ctx.drawImage(off,0,0);', "try{ctx.filter='saturate(1.3) contrast(1.08) brightness(1.03)';}catch(x){}ctx.drawImage(off,0,0);ctx.filter='none';", $ant );
		$h = str_replace( $ant, $viv . "\n ctx.globalCompositeOperation='source-over';try{detalhe(B,null,C.prod==='camiseta'?110:(C.prod==='caneca'?30:95),C.prod==='camiseta'?1.7:(C.prod==='caneca'?2.2:1));}catch(e){}ctx.globalCompositeOperation='multiply';", $h );
		// camiseta escura: preto de verdade (sem clarear a cor), com as dobras e o brilho do tecido por cima
		$h = str_replace( 'c.fillStyle=suave(S.cc);c.fillRect(0,0,W,W);if(S.fundo)', "c.fillStyle=(C.prod==='camiseta'?(window.dsat?window.dsat(S.cc):S.cc):suave(S.cc));c.fillRect(0,0,W,W);if(S.fundo)", $h );
		// cordao preto mais forte (sem clarear a cor); o brilho e as dobras voltam pelo efeito de subtracao abaixo
		$h = str_replace( '(C.viva?suave(cd(S.ca)):S.ca)', '(C.viva?(lum(S.ca)<0.2?S.ca:suave(cd(S.ca))):S.ca)', $h );
		// cordao/alca escuro: mesmo efeito, para nao ficar um cinza chapado
		$h = str_replace( "ctx.globalAlpha=1;ctx.globalCompositeOperation='source-over';}\n if(S.tec==='oxford'){", "ctx.globalAlpha=1;ctx.globalCompositeOperation='source-over';try{detalhe(A,ma,80,3);}catch(e){}}\n if(S.tec==='oxford'){", $h );
	}
	$L = dcalp_loja();
	if ( ! $L ) {
		return $h;
	}
	$k   = $L['k'];
	if ( 'bambi' !== $k ) {
		$h = str_replace( '<div class="bl"><h2>Selo</h2>', '<div class="bl" style="display:none"><h2>Selo</h2>', $h ); // sem selos nas outras lojas (so o Turismo e a Bambi tem)
	}
	$c   = array( 'cor' => $L['cor'], 'cab' => $L['cab'] );
	$cor = strtoupper( $c['cor'] );
	$gp  = ! empty( $GLOBALS['dcts_prod'] ) ? $GLOBALS['dcts_prod'] : '';
	// tamanho e cor do texto de Telefone e Instagram (todos os produtos)
	$ctui = function ( $d ) {
		return '<div class="lin"><span>Tamanho</span><input type="range" id="dcts" min="14" max="48" value="' . (int) $d . '" oninput="if(window.draw){draw();}"></div><div class="lin"><span>Cor</span><input type="color" id="dctcp" value="#111111" style="width:44px;height:36px;padding:0;border:1px solid #d8dbe4;border-radius:8px;background:#fff" oninput="document.getElementById(\'dctc\').value=this.value;if(window.draw){draw();}"><input class="tx" id="dctc" type="text" maxlength="7" placeholder="#RRGGBB" style="width:100px;text-transform:uppercase" oninput="var v=this.value;if(/^#[0-9a-fA-F]{6}$/.test(v)){document.getElementById(\'dctcp\').value=v;if(window.draw){draw();}}" onchange="var v=this.value.trim();if(v&&v.charAt(0)!==\'#\'){v=\'#\'+v;}if(!/^#[0-9a-fA-F]{6}$/.test(v)){v=\'\';}this.value=v;if(window.draw){draw();}"><button type="button" class="bt" style="padding:6px 10px;font-size:12px" onclick="document.getElementById(\'dctc\').value=\'\';if(window.draw){draw();}">Automática</button></div>';
	};
	if ( 'kit' === $gp && ! empty( $GLOBALS['dcts_pasta'] ) ) {
		$gp = 'pasta';
	}
	if ( 'mochila' === $gp && ( ! empty( $GLOBALS['dcts_cam'] ) || ( isset( $_GET['combo'] ) && '1' === $_GET['combo'] ) ) ) { // phpcs:ignore
		$gp = 'kitmochila'; // kit mochila saco + camiseta: cartoes proprios
	}
	$car = array(
		'camiseta' => array( array( 'Malha', '100% algodão, 170 g/m²' ), array( 'Modelo', 'Unissex, corte regular' ), array( 'Gola', 'Ribana com fita de reforço' ), array( 'Tamanhos', 'P ao XGG' ) ),
		'caneca'   => array( array( 'Material', 'Cerâmica branca' ), array( 'Capacidade', '325 ml' ), array( 'Estampa', 'Em volta da caneca' ), array( 'Pedido mínimo', '5 unidades' ) ),
		'kit'      => array( array( 'Pasta', 'Nylon, 46 x 31 cm' ), array( 'Squeeze', 'Plástico, 500 ml' ), array( 'Bloco', 'Anotações com post-it' ), array( 'Gravação', 'Pasta sublimada, colorida' ) ),
		'pasta'    => array( array( 'Pasta escolar', '45 x 31 cm' ), array( 'Material', 'Nylon 310' ), array( 'Gravação', 'Pasta sublimada, colorida' ), array( 'Pedido mínimo', '25 unidades' ) ),
		'bolsa'    => array( array( 'Tamanho', '45 x 30 x 12 cm' ), array( 'Material', 'Nylon 600 (estrutura) e 300 (estampa)' ), array( 'Gravação', 'Sublimação, colorido' ), array( 'Estampa', '100% personalizada' ) ),
		'kitmochila' => array( array( 'Mochila saco 210D', '35 x 41 ou 40 x 35 cm' ), array( 'Camiseta', 'Algodão fio 30/1, lisa' ), array( 'Gola', 'Redonda' ), array( 'Tamanhos', 'Infantil e adulto, P ao GG' ) ),
		'mochila'  => array( array( 'Tamanho', '46 x 30 cm' ), array( 'Material', 'Nylon 300' ), array( 'Gravação', '100% personalizada' ), array( 'Destaque', 'Super resistente' ) ),
		'bolsinha' => array( array( 'Tamanho', '8 x 12 cm' ), array( 'Personalização', '100% personalizado' ), array( 'Pedido mínimo', '100 unidades' ) ),
	);
	if ( isset( $car[ $gp ] ) ) {
		$cd = '';
		foreach ( $car[ $gp ] as $t ) {
			$cd .= '<div><b>' . esc_html( $t[0] ) . '</b><span>' . esc_html( $t[1] ) . '</span></div>';
		}
		$h = preg_replace( '#(<canvas id="cv"[^>]*></canvas>)#', '<div class="dcalp-w">$1<div class="dcalp-ch">' . $cd . '</div></div>', $h, 1 );
		if ( 'camiseta' === $gp ) {
			$h = str_replace( 'onde quiser.</p></div>', 'onde quiser.</p><div class="dcalp-car"><h3>Medidas (cm)</h3><table class="dcalp-med"><tr><th>Tamanho</th><th>P</th><th>M</th><th>G</th><th>GG</th><th>XGG</th></tr><tr><th>A</th><td>69</td><td>72</td><td>74</td><td>76</td><td>78</td></tr><tr><th>B</th><td>50</td><td>53</td><td>56</td><td>59</td><td>63</td></tr></table><small>A = altura (comprimento) · B = largura. Podem existir desvios de 5% em relação às medidas indicadas.</small></div></div>', $h );
		}
	}
	if ( 'camiseta' === $gp ) { // quantidade por tamanho (P, M, G, GG, XGG), como na Ouro Moderno
		$gr = '<div class="dcalp-tm"><b>Quantidade por tamanho</b><div>';
		foreach ( array( 'P', 'M', 'G', 'GG', 'XGG' ) as $t ) {
			$gr .= '<label>' . $t . '<input type="number" min="0" max="100000" value="' . ( 'M' === $t ? 5 : 0 ) . '" data-t="' . $t . '"></label>';
		}
		$gr .= '</div></div>';
		$js = '<script>(function(){var q=document.getElementById("qt");if(!q){return;}var is=[].slice.call(document.querySelectorAll(".dcalp-tm input"));function s(){var n=0;is.forEach(function(i){n+=Math.max(0,parseInt(i.value,10)||0);});if(n>0){q.value=n;q.readOnly=true;if(q.oninput){q.oninput();}}else{q.readOnly=false;}}is.forEach(function(i){i.addEventListener("input",s);});window.dcTams=function(){var o={};is.forEach(function(i){o[i.getAttribute("data-t")]=Math.max(0,parseInt(i.value,10)||0);});return o;};setTimeout(s,50);setTimeout(function(){if(window.dcLg2){window.dcLg2();}},60);})();</script>';
		// logo tambem nas costas (frente e costas): o logo escolhido e repetido no centro das costas e pode ser arrastado; da para desligar.
		$bk = 'window.dcBk=function(){return !!S.logo2;};';
		// a arte nao pode passar do tronco da camiseta (frente e costas): tamanho e posicao ficam dentro da area de estampa
		$bk .= 'window.dcFit=function(){[[S.logo,215,405,300,750],[S.logo2,620,810,300,750]].forEach(function(a){var o=a[0];if(!o||!o.img){return;}var bw=a[2]-a[1],bh=a[4]-a[3],r=o.img.height/o.img.width;if(o.w>bw){o.w=bw;}if(o.w*r>bh){o.w=bh/r;}var h=o.w*r;o.x=Math.max(a[1]+o.w/2,Math.min(a[2]-o.w/2,o.x));o.y=Math.max(a[3]+h/2,Math.min(a[4]-h/2,o.y));});};';
		// logo das costas escolhido a parte (mesmos logos da frente)
		$bk .= 'window.dcLg2=function(){var l1=document.getElementById("lg"),l2=document.getElementById("lg2"),s2=document.getElementById("lgs2");if(l2&&s2&&!document.getElementById("lgf2")){var lb=document.createElement("label");lb.className="bt";lb.htmlFor="lgf2";lb.textContent="Enviar logo";var fi=document.createElement("input");fi.id="lgf2";fi.type="file";fi.accept="image/*";fi.hidden=true;fi.onchange=function(e){var f=e.target.files&&e.target.files[0];if(!f){return;}var r=new FileReader();r.onload=function(){var im=new Image();im.onload=function(){S.logo2={img:im,x:S.logo2?S.logo2.x:731,y:S.logo2?S.logo2.y:330,w:+s2.value,auto:0};[].forEach.call(l2.children,function(x){x.classList.remove("on");});draw();};im.src=r.result;};r.readAsDataURL(f);};l2.parentNode.insertBefore(lb,l2.nextSibling);l2.parentNode.insertBefore(fi,lb.nextSibling);}if(l1&&l2&&C.logos){[].forEach.call(l1.children,function(b,i){var c=b.cloneNode(true);c.classList.remove("on");c.onclick=function(){var lg=C.logos[i];if(!lg){return;}if(c.classList.contains("on")){S.logo2=null;c.classList.remove("on");draw();return;}var im=new Image();im.onload=function(){S.logo2={img:im,x:S.logo2?S.logo2.x:731,y:S.logo2?S.logo2.y:330,w:+s2.value,auto:0};[].forEach.call(l2.children,function(x){x.classList.toggle("on",x===c);});draw();};im.src=lg.u;};l2.appendChild(c);});if(!l2.children.length){l2.style.display="none";}}if(s2){s2.oninput=function(){if(S.logo2){S.logo2.w=+s2.value;S.logo2.auto=0;}draw();};}};';
		// Cor da camiseta com 15% menos intensidade (saturacao x0.85)
		$bk .= 'window.dsat=function(h){var m=/^#?([0-9a-f]{6})$/i.exec(h);if(!m){return h;}var n=parseInt(m[1],16),r=(n>>16&255)/255,g=(n>>8&255)/255,b=(n&255)/255,mx=Math.max(r,g,b),mn=Math.min(r,g,b),l=(mx+mn)/2,d=mx-mn,s=0,hh=0;if(d>0){s=d/(1-Math.abs(2*l-1));if(mx===r){hh=((g-b)/d+6)%6;}else if(mx===g){hh=(b-r)/d+2;}else{hh=(r-g)/d+4;}}s*=0.85;var c=(1-Math.abs(2*l-1))*s,x=c*(1-Math.abs(hh%2-1)),mm=l-c/2,q=[[c,x,0],[x,c,0],[0,c,x],[0,x,c],[x,0,c],[c,0,x]][Math.floor(hh)%6];return "rgb("+Math.round((q[0]+mm)*255)+","+Math.round((q[1]+mm)*255)+","+Math.round((q[2]+mm)*255)+")";};';
		// Instagram e telefone/WhatsApp: ficam logo abaixo do logo das costas (cor automatica pelo contraste com a camiseta)
		$bk .= 'if(typeof window.draw!=="function"){window.draw=function(){draw();};}window.dcCt=function(c){var a=document.getElementById("dcig"),b=document.getElementById("dctl"),ls=[];if(a&&a.value.trim()){ls.push(a.value.trim());}if(b&&b.value.trim()){ls.push(b.value.trim());}if(!ls.length){return;}var o=(window.dcBk&&window.dcBk()&&S.logo2)?S.logo2:null,y=o?o.y+(o.img.height*o.w/o.img.width)/2+26:330;var x=o?o.x:731;c.save();var _s=document.getElementById("dcts"),_k=document.getElementById("dctc"),fs=_s?+_s.value:26;c.font="700 "+fs+"px Poppins,Arial,sans-serif";c.textAlign="center";c.textBaseline="middle";c.fillStyle=(_k&&_k.value)?_k.value:((lum(S.cc)>0.55)?"#111111":"#FFFFFF");var _ic=function(k,cx,cy,r){c.lineWidth=Math.max(2,r*0.17);c.strokeStyle=c.fillStyle;c.lineCap="round";c.lineJoin="round";if(k==="ig"){var q=r*0.9;c.beginPath();if(c.roundRect){c.roundRect(cx-q,cy-q,2*q,2*q,q*0.55);}else{c.rect(cx-q,cy-q,2*q,2*q);}c.stroke();c.beginPath();c.arc(cx,cy,q*0.45,0,6.2832);c.stroke();c.beginPath();c.arc(cx+q*0.58,cy-q*0.58,q*0.12,0,6.2832);c.fill();}else{var a0=0.75*Math.PI;c.beginPath();c.arc(cx,cy,r*0.88,a0+0.32,a0-0.32+6.2832);c.lineTo(cx-r*0.95,cy+r*0.95);c.closePath();c.stroke();c.lineWidth=r*0.36;c.beginPath();c.moveTo(cx-r*0.3,cy-r*0.3);c.quadraticCurveTo(cx-r*0.28,cy+r*0.3,cx+r*0.3,cy+r*0.3);c.stroke();}};ls.forEach(function(t,i){var yy=y+i*Math.round(fs*1.23),k=(a&&t===a.value.trim())?"ig":"wa",tw=c.measureText(t).width,r=fs*0.55,g=fs*0.4,sx=x-(tw+2*r+g)/2;c.textAlign="left";if(!window.dcIcN){window.dcIcN=function(c,k,cx,cy,r){var col=c.fillStyle;c.save();if(k==="wa"){var im=window.dcWaI;if(!im){im=window.dcWaI=new Image();im.onload=function(){if(window.draw){window.draw();}};im.src="data:image/png;base64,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";}if(im.complete&&im.naturalWidth){var t=document.createElement("canvas");t.width=t.height=80;var x=t.getContext("2d");x.drawImage(im,0,0,80,80);x.globalCompositeOperation="source-in";x.fillStyle=col;x.fillRect(0,0,80,80);c.drawImage(t,cx-r*1.08,cy-r*1.08,r*2.16,r*2.16);}}else{c.strokeStyle=col;c.lineWidth=Math.max(2,r*0.17);c.lineCap="round";c.lineJoin="round";var q=r*0.9;c.beginPath();if(c.roundRect){c.roundRect(cx-q,cy-q,2*q,2*q,q*0.55);}else{c.rect(cx-q,cy-q,2*q,2*q);}c.stroke();c.beginPath();c.arc(cx,cy,q*0.45,0,6.2832);c.stroke();c.beginPath();c.arc(cx+q*0.58,cy-q*0.58,q*0.12,0,6.2832);c.fill();}c.restore();};}(function(k,cx,cy,r){if(window.dcIcN){window.dcIcN(c,k,cx,cy,r);return;}c.save();c.globalCompositeOperation="source-over";c.lineCap="round";c.lineJoin="round";if(k==="ig"){var q=r*0.95,g=c.createLinearGradient(cx-q,cy+q,cx+q,cy-q);g.addColorStop(0,"#FEDA75");g.addColorStop(0.3,"#FA7E1E");g.addColorStop(0.55,"#D62976");g.addColorStop(0.8,"#962FBF");g.addColorStop(1,"#4F5BD5");c.fillStyle=g;c.beginPath();if(c.roundRect){c.roundRect(cx-q,cy-q,2*q,2*q,q*0.5);}else{c.rect(cx-q,cy-q,2*q,2*q);}c.fill();c.strokeStyle="#fff";c.lineWidth=Math.max(2,r*0.14);c.beginPath();if(c.roundRect){c.roundRect(cx-q*0.62,cy-q*0.62,q*1.24,q*1.24,q*0.34);}else{c.rect(cx-q*0.62,cy-q*0.62,q*1.24,q*1.24);}c.stroke();c.beginPath();c.arc(cx,cy,q*0.29,0,6.2832);c.stroke();c.fillStyle="#fff";c.beginPath();c.arc(cx+q*0.4,cy-q*0.4,q*0.07,0,6.2832);c.fill();}else{c.fillStyle="#25D366";c.beginPath();c.arc(cx,cy,r*0.95,0,6.2832);c.fill();c.beginPath();c.moveTo(cx-r*0.95,cy+r*0.98);c.lineTo(cx-r*0.2,cy+r*0.8);c.lineTo(cx-r*0.8,cy+r*0.25);c.closePath();c.fill();c.strokeStyle="#fff";c.lineWidth=Math.max(2,r*0.13);c.beginPath();c.arc(cx,cy,r*0.62,0,6.2832);c.stroke();c.lineWidth=r*0.3;c.beginPath();c.moveTo(cx-r*0.24,cy-r*0.24);c.quadraticCurveTo(cx-r*0.22,cy+r*0.24,cx+r*0.24,cy+r*0.24);c.stroke();}c.restore();})(k,sx+r,yy,r);c.fillText(t,sx+2*r+g,yy);});c.restore();};';
		$h  = str_replace( 'function draw(){', $bk . "\nfunction draw(){", $h );
		$h  = str_replace( 'item(c,S.logo);linha(c);', 'if(window.dcFit){window.dcFit();}item(c,S.logo);if(window.dcBk&&window.dcBk()){item(c,S.logo2);}if(window.dcCt){window.dcCt(c);}linha(c);', $h );
		$h  = str_replace( 'hit(S.logo,p)?S.logo:', 'hit(S.logo,p)?S.logo:(window.dcBk&&window.dcBk()&&hit(S.logo2,p))?S.logo2:', $h );
		$h = str_replace( '<div class="bl"><h2>Fundo</h2>', '<div class="bl" style="display:none"><h2>Fundo</h2>', $h ); // camiseta nao tem fundo: so a cor do corpo
		// checkbox das costas dentro do bloco Logo; bloco proprio "Telefone e Instagram" (campos padrao, como no mouse pad)
		$h = str_replace( '<input type="range" id="lgs" min="40" max="520" value="260"></div>', '<input type="range" id="lgs" min="40" max="520" value="260"></div><p class="dcalp-sub">Costas</p><div class="op" id="lg2" style="margin:10px 0"></div><div class="lin"><span>Tamanho</span><input type="range" id="lgs2" min="40" max="520" value="260"></div>', $h );
		$h = str_replace( '<h2>Logo</h2><div class="op" id="lg"', '<h2>Logo</h2><p class="dcalp-sub">Frente</p><div class="op" id="lg"', $h );
		$h = str_replace( '<div class="bl" id="blun">', '<div class="bl" id="bltel"><h2>Telefone e Instagram</h2><div class="dcalp-ct"><input class="tx" id="dctl" type="text" maxlength="40" placeholder="WhatsApp (ex.: (15) 99999-9999)" oninput="if(window.draw){draw();}"><input class="tx" id="dcig" type="text" maxlength="40" placeholder="@suaempresa" oninput="if(window.draw){draw();}"></div><p class="dica" style="margin:8px 0 0">Saem impressos abaixo do logo das costas. Deixe em branco o que não quiser.</p>' . $ctui( 26 ) . '</div>' . "\n" . '<div class="bl" id="blun">', $h );
		$h  = str_replace( '<div class="q">', $gr . '<div class="q">', $h );
		$h  = str_replace( "f.append('unidade'", "f.append('tams',window.dcTams?JSON.stringify(window.dcTams()):'');f.append('unidade'", $h );
		$h  = str_replace( '</body>', $js . '</body>', $h );
	}
	if ( 'camiseta' !== $gp ) { // kit, bolsa e mochila: Telefone e Instagram abaixo do logo (mesma sanfona da camiseta)
		$ct = 'if(typeof window.draw!=="function"){window.draw=function(){draw();};}window.dcCt=function(c){var a=document.getElementById("dcig"),b=document.getElementById("dctl"),ls=[];if(a&&a.value.trim()){ls.push(a.value.trim());}if(b&&b.value.trim()){ls.push(b.value.trim());}if(!ls.length||!S.logo||!S.logo.img){return;}var o=S.logo,y=o.y+(o.img.height*o.w/o.img.width)/2+26;c.save();c.translate(o.x,o.y);c.rotate((C.rot||0)*Math.PI/180);c.translate(-o.x,-o.y);var _s=document.getElementById("dcts"),_k=document.getElementById("dctc"),fs=_s?+_s.value:24;var _A=C.ar&&C.ar[0];if(_A){var _bt=_A.cy+_A.h/2-fs/2-4-(ls.length-1)*Math.round(fs*1.23);if(y>_bt){y=_bt;}}c.font="700 "+fs+"px Poppins,Arial,sans-serif";var _mw=C.prod==="caneca"?380:(_A?_A.w*0.94:560),_wm=0;ls.forEach(function(t){_wm=Math.max(_wm,c.measureText(t).width);});var _tt=_wm+fs*1.5;if(_tt>_mw){fs=Math.max(10,Math.floor(fs*_mw/_tt));c.font="700 "+fs+"px Poppins,Arial,sans-serif";}c.textAlign="center";c.textBaseline="middle";c.fillStyle=(_k&&_k.value)?_k.value:((function(){var d;try{d=S.fundo?(imgLum(S.fundo)>0.55):(S.fundoCor?(lum(S.fundoCor)>0.55):(lum(S.cc)>0.55));}catch(e){d=lum(S.cc)>0.55;}return d;})()?"#111111":"#FFFFFF");var _ic=function(k,cx,cy,r){c.lineWidth=Math.max(2,r*0.17);c.strokeStyle=c.fillStyle;c.lineCap="round";c.lineJoin="round";if(k==="ig"){var q=r*0.9;c.beginPath();if(c.roundRect){c.roundRect(cx-q,cy-q,2*q,2*q,q*0.55);}else{c.rect(cx-q,cy-q,2*q,2*q);}c.stroke();c.beginPath();c.arc(cx,cy,q*0.45,0,6.2832);c.stroke();c.beginPath();c.arc(cx+q*0.58,cy-q*0.58,q*0.12,0,6.2832);c.fill();}else{var a0=0.75*Math.PI;c.beginPath();c.arc(cx,cy,r*0.88,a0+0.32,a0-0.32+6.2832);c.lineTo(cx-r*0.95,cy+r*0.95);c.closePath();c.stroke();c.lineWidth=r*0.36;c.beginPath();c.moveTo(cx-r*0.3,cy-r*0.3);c.quadraticCurveTo(cx-r*0.28,cy+r*0.3,cx+r*0.3,cy+r*0.3);c.stroke();}};ls.forEach(function(t,i){var yy=y+i*Math.round(fs*1.23),k=(a&&t===a.value.trim())?"ig":"wa",tw=c.measureText(t).width,r=fs*0.55,g=fs*0.4,sx=o.x-(tw+2*r+g)/2;c.textAlign="left";if(!window.dcIcN){window.dcIcN=function(c,k,cx,cy,r){var col=c.fillStyle;c.save();if(k==="wa"){var im=window.dcWaI;if(!im){im=window.dcWaI=new Image();im.onload=function(){if(window.draw){window.draw();}};im.src="data:image/png;base64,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";}if(im.complete&&im.naturalWidth){var t=document.createElement("canvas");t.width=t.height=80;var x=t.getContext("2d");x.drawImage(im,0,0,80,80);x.globalCompositeOperation="source-in";x.fillStyle=col;x.fillRect(0,0,80,80);c.drawImage(t,cx-r*1.08,cy-r*1.08,r*2.16,r*2.16);}}else{c.strokeStyle=col;c.lineWidth=Math.max(2,r*0.17);c.lineCap="round";c.lineJoin="round";var q=r*0.9;c.beginPath();if(c.roundRect){c.roundRect(cx-q,cy-q,2*q,2*q,q*0.55);}else{c.rect(cx-q,cy-q,2*q,2*q);}c.stroke();c.beginPath();c.arc(cx,cy,q*0.45,0,6.2832);c.stroke();c.beginPath();c.arc(cx+q*0.58,cy-q*0.58,q*0.12,0,6.2832);c.fill();}c.restore();};}(function(k,cx,cy,r){if(window.dcIcN){window.dcIcN(c,k,cx,cy,r);return;}c.save();c.globalCompositeOperation="source-over";c.lineCap="round";c.lineJoin="round";if(k==="ig"){var q=r*0.95,g=c.createLinearGradient(cx-q,cy+q,cx+q,cy-q);g.addColorStop(0,"#FEDA75");g.addColorStop(0.3,"#FA7E1E");g.addColorStop(0.55,"#D62976");g.addColorStop(0.8,"#962FBF");g.addColorStop(1,"#4F5BD5");c.fillStyle=g;c.beginPath();if(c.roundRect){c.roundRect(cx-q,cy-q,2*q,2*q,q*0.5);}else{c.rect(cx-q,cy-q,2*q,2*q);}c.fill();c.strokeStyle="#fff";c.lineWidth=Math.max(2,r*0.14);c.beginPath();if(c.roundRect){c.roundRect(cx-q*0.62,cy-q*0.62,q*1.24,q*1.24,q*0.34);}else{c.rect(cx-q*0.62,cy-q*0.62,q*1.24,q*1.24);}c.stroke();c.beginPath();c.arc(cx,cy,q*0.29,0,6.2832);c.stroke();c.fillStyle="#fff";c.beginPath();c.arc(cx+q*0.4,cy-q*0.4,q*0.07,0,6.2832);c.fill();}else{c.fillStyle="#25D366";c.beginPath();c.arc(cx,cy,r*0.95,0,6.2832);c.fill();c.beginPath();c.moveTo(cx-r*0.95,cy+r*0.98);c.lineTo(cx-r*0.2,cy+r*0.8);c.lineTo(cx-r*0.8,cy+r*0.25);c.closePath();c.fill();c.strokeStyle="#fff";c.lineWidth=Math.max(2,r*0.13);c.beginPath();c.arc(cx,cy,r*0.62,0,6.2832);c.stroke();c.lineWidth=r*0.3;c.beginPath();c.moveTo(cx-r*0.24,cy-r*0.24);c.quadraticCurveTo(cx-r*0.22,cy+r*0.24,cx+r*0.24,cy+r*0.24);c.stroke();}c.restore();})(k,sx+r,yy,r);c.fillText(t,sx+2*r+g,yy);});c.restore();};';
		$h  = str_replace( 'function draw(){', $ct . "\nfunction draw(){", $h );
		$h  = str_replace( 'item(c,S.logo);linha(c);', 'item(c,S.logo);if(window.dcCt){window.dcCt(c);}linha(c);', $h );
		$h  = str_replace( '<div class="bl" id="blun">', '<div class="bl" id="bltel"><h2>Telefone e Instagram</h2><div class="dcalp-ct"><input class="tx" id="dctl" type="text" maxlength="40" placeholder="WhatsApp (ex.: (15) 99999-9999)" oninput="if(window.draw){draw();}"><input class="tx" id="dcig" type="text" maxlength="40" placeholder="@suaescola" oninput="if(window.draw){draw();}"></div><p class="dica" style="margin:8px 0 0">Saem impressos abaixo do logo. Deixe em branco o que não quiser.</p>' . $ctui( 24 ) . '</div>' . "\n" . '<div class="bl" id="blun">', $h );
	}
	$cab = ! empty( $c['cab'] ) ? strtoupper( $c['cab'] ) : '#14110D';
	$esc = function_exists( 'dcalt_escurece' ) ? dcalt_escurece( $cor, 0.82 ) : $cor;
	$rgb = implode( ',', dcalp_rgb( $cor ) );
	$par = array(
		'#E6007E'        => $cor,
		'%23E6007E'      => '%23' . ltrim( $cor, '#' ),
		'#F0148C'        => dcalp_mix( $cor, 0.0 ),
		'#FFF2FB'        => dcalp_mix( $cor, 0.92 ),
		'#FFF3FA'        => dcalp_mix( $cor, 0.92 ),
		'#F0D5E6'        => dcalp_mix( $cor, 0.7 ),
		'#F6DDEC'        => dcalp_mix( $cor, 0.8 ),
		'rgba(230,0,126' => 'rgba(' . $rgb,
	);
	$partes = preg_split( '#(<script\b.*?</script>)#is', $h, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $partes as $i => $p ) {
		$js = ( 0 === stripos( $p, '<script' ) );
		$m  = $par;
		if ( ! $js ) {
			$m['#FF00A8']   = $cor; // no JS o #FF00A8 e uma cor de tecido, nao do tema
			$m['%23FF00A8'] = '%23' . ltrim( $cor, '#' );
		}
		$partes[ $i ] = strtr( $p, $m );
	}
	$h    = implode( '', $partes );
	$logo = $L['logo'];
	$nome = $L['nome'];
	if ( 'ouro' === $k && empty( $L['escola'] ) ) { // sem escola: ali e o logo da escola, nunca o do Ouro Moderno
		$logo = '';
		$nome = 'Personalize seu produto';
	}
	$topo = '<div class="nvh-l">' . ( $logo ? '<a href="/"><img src="' . esc_url( wp_make_link_relative( $logo ) ) . '" alt="' . esc_attr( $nome ) . '"></a>' : '<b style="color:#fff">' . esc_html( $nome ) . '</b>' ) . '</div>';
	$h    = preg_replace( '#<div class="nvh-l">.*?</div>#s', $topo, $h, 1 );
	$h    = preg_replace( '#<svg class="nvh-d".*?</svg>#s', '', $h, 1 );
	$css  = '<style id="dcalp">.nv h2[data-k=telefoneeinstagram]{--ic:url("data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23FF7800\' stroke-width=\'1.8\' stroke-linecap=\'round\' stroke-linejoin=\'round\'><path d=\'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z\'/></svg>")}.dcalp-bk{display:flex;align-items:center;gap:8px;margin:12px 0 0;font-size:14px;color:#1B2433}.dcalp-ct{display:flex;gap:8px}.dcalp-ct input{flex:1;min-width:0}.dcalp-tm{margin:10px 0 4px}.dcalp-tm>b{font-size:13px;color:#475467}.dcalp-tm>div{display:flex;gap:8px;margin-top:6px}.dcalp-tm label{flex:1;font-size:12px;font-weight:700;text-align:center;color:#475467}.dcalp-tm input{display:block;width:100%;margin-top:3px;padding:8px 4px;text-align:center;border:2px solid ' . dcalp_mix( $cor, 0.7 ) . ';border-radius:10px;font:inherit;font-size:14px}.dcalp-w{position:relative}.dcalp-w canvas{display:block}.dcalp-ch{position:absolute;left:14px;right:14px;top:14px;display:flex;gap:8px;pointer-events:none}.dcalp-ch div{flex:1;background:rgba(255,255,255,.88);border:1px solid #E3E6EE;border-radius:10px;padding:8px 12px;line-height:1.3}.dcalp-ch b{display:block;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:#6B7385;font-weight:700}.dcalp-ch span{display:block;font-size:14px;color:#1B2433;margin-top:2px}@media(max-width:700px){.dcalp-ch{flex-wrap:wrap}.dcalp-ch div{flex:1 1 45%}}.dcalp-car{margin:14px 0 0;padding:16px 20px;border:2px solid ' . $cor . ';border-radius:16px;background:#fff;text-align:left}.dcalp-car h3{margin:0 0 8px;font-size:15px;color:' . $cor . '}.dcalp-car ul{margin:0;padding:0;list-style:none}.dcalp-car li{padding:5px 0 5px 22px;position:relative;font-size:14px;border-top:1px solid ' . dcalp_mix( $cor, 0.85 ) . '}.dcalp-car li:first-child{border-top:0}.dcalp-med{width:100%;border-collapse:collapse;font-size:14px;margin:4px 0 6px}.dcalp-med th,.dcalp-med td{border:1px solid ' . dcalp_mix( $cor, 0.8 ) . ';padding:6px;text-align:center}.dcalp-med tr:first-child th{background:' . dcalp_mix( $cor, 0.92 ) . '}.dcalp-car small{color:#7A8296;font-size:12px}.dcalp-car li:before{content:"✓";position:absolute;left:0;color:' . $cor . ';font-weight:700}.nvh{background:linear-gradient(100deg,' . dcalt_escurece( $cab, 0.62 ) . ',' . $cab . ' 70%)!important;border-bottom:3px solid ' . $cor . '!important}.nvh:before,.nvh-g{display:none!important}.nv{background:linear-gradient(180deg,' . dcalp_mix( $cor, 0.92 ) . ' 0,#fff 420px)!important}.nv .bt.p{background:linear-gradient(90deg,' . $cor . ',' . $esc . ')!important}.nvh-l{margin-left:max(0px,calc(50% - 750px))!important}</style>';
	if ( ! empty( $L['escola'] ) ) {
		$vl = '/' . rawurlencode( $L['escola']['slug'] ) . '/'; // loja da escola (ex.: /says/), nao a home do Ouro Moderno
		$h  = preg_replace( '#<a class="nvh-v" href="[^"]*">.*?</a>#s', '<a class="nvh-v" href="' . esc_url( $vl ) . '">&lsaquo; Voltar à loja</a>', $h, 1 );
		$h  = str_replace( '<a href="/"><img src="' . esc_url( wp_make_link_relative( $logo ) ), '<a href="' . esc_url( $vl ) . '"><img src="' . esc_url( wp_make_link_relative( $logo ) ), $h );
		$par = '<span class="dcalp-par">em parceria com <b>Ouro Moderno</b></span>';
		$h  = preg_replace( '#(<a class="nvh-v"[^>]*>.*?</a>)#s', '$1' . $par, $h, 1 );
		$css .= '<style>.dcalp-par{margin-left:auto;margin-right:20px;color:#fff;opacity:.85;font-size:13px;white-space:nowrap}.dcalp-par b{color:' . $cor . '}@media(max-width:700px){.dcalp-par{display:none}}</style>';
	}
	return str_replace( '</head>', $css . '</head>', $h );
}
