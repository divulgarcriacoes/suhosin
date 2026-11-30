<?php
/**
 * Mouse pad BLAIR 93282-106 (28/11/2026): "Monte a arte do seu mouse pad" na página do produto das lojas Ouro.
 * - Fundo: 10 artes (com busca por palavra), imagem própria ou cor lisa.
 * - Logo livre: arrasta para qualquer lugar do mouse pad, com tamanho e giro. Telefone e Instagram saem embaixo do logo.
 * - Prévia em perspectiva na foto do laboratório (foto 121663 + máscara 121664), com a sombra do tecido.
 * - A arte plana (para a gráfica) e a prévia vão junto do item no carrinho e no pedido. Preço e quantidade: a calculadora normal do produto.
 * Só aparece nas lojas Ouro (escola). Para testar fora delas: abrir a página do produto com ?dcmpa=1
 * O código da tela está em dc-mousepad-arte.js (mesma pasta).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DCMPA_PID  = 60350;
const DCMPA_FOTO = 121663;
const DCMPA_MASC = 121664;
const DCMPA_W    = 1380; // arte plana 23 x 22 cm (230 x 220 mm do cadastro do produto) a 150 dpi
const DCMPA_H    = 1320;

/* As 10 artes (anexos 122047 a 122056) e as palavras da busca. */
function dcmpa_artes() {
	return array(
		array( 122047, 'Tecnologia azul brilhante', 'tecnologia azul circuito digital brilhante computador' ),
		array( 122180, 'Azulejos vermelhos 3D', 'azulejos vermelhos 3d futurista parede tecnologia' ),
		array( 122049, 'Placa-mãe azul', 'placa mae computador azul roxo circuito tecnologia informatica' ),
		array( 122051, 'Rede de conexões', 'rede conexoes pontos linhas verde ciano tecnologia internet' ),
		array( 122179, 'Vermelho com linhas', 'vermelho escuro linhas particulas abstrato tecnologia' ),
		array( 122165, 'Tecnológico azul', 'tecnologico azul circuito digital tecnologia' ),
		array( 122161, 'Tecnologia moderna', 'tecnologia moderna azul linhas digital' ),
		array( 122166, 'Laranja pontilhado', 'laranja pontilhado pontos abstrato quente vermelho' ),
		array( 122163, 'Hexágonos brilhantes', 'hexagonos brilhantes azul amarelo escuro luz tecnologia' ),
		array( 122164, 'Cyberpunk roxo', 'cyberpunk geometrico roxo gamer neon' ),
		array( 122187, 'Tecnologia verde', 'tecnologia verde brilho ondas escuro' ),
		array( 122188, 'Circuitos verdes', 'circuitos verdes futurista placa tecnologia' ),
	);
}

function dcmpa_ativo() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || (int) get_queried_object_id() !== DCMPA_PID ) {
		return false;
	}
	if ( ! empty( $_GET['dcmpa'] ) ) { // phpcs:ignore
		return true;
	}
	return function_exists( 'dcom_fr_atual' ) && (int) dcom_fr_atual() > 0;
}

/* Endereço de imagem da pasta de uploads que o navegador consegue usar no canvas (mesmo endereço da loja, sem CORS). */
function dcmpa_proxy( $url ) {
	$url = (string) $url;
	$pos = strpos( $url, '/wp-content/uploads/' );
	if ( false === $pos ) {
		return $url;
	}
	$rel = substr( $url, $pos + strlen( '/wp-content/uploads/' ) );
	$rel = preg_replace( '/[?#].*$/', '', $rel );
	return '/wp-admin/admin-ajax.php?action=dcmpa_img&p=' . rawurlencode( $rel );
}

function dcmpa_img_servir() {
	$p = isset( $_GET['p'] ) ? wp_unslash( $_GET['p'] ) : ''; // phpcs:ignore
	$p = ltrim( str_replace( '\\', '/', (string) $p ), '/' );
	if ( '' === $p || false !== strpos( $p, '..' ) || ! preg_match( '/\.(jpe?g|png|webp)$/i', $p ) ) {
		status_header( 404 );
		exit;
	}
	$up   = wp_upload_dir();
	$base = realpath( $up['basedir'] );
	$real = realpath( $up['basedir'] . '/' . $p );
	if ( ! $base || ! $real || 0 !== strpos( $real, $base ) || ! is_file( $real ) ) {
		status_header( 404 );
		exit;
	}
	$ext  = strtolower( pathinfo( $real, PATHINFO_EXTENSION ) );
	$tipo = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
	nocache_headers();
	header( 'Content-Type: ' . $tipo[ $ext ] );
	header( 'Content-Length: ' . filesize( $real ) );
	header( 'Cache-Control: public, max-age=86400' );
	readfile( $real ); // phpcs:ignore
	exit;
}
add_action( 'wp_ajax_dcmpa_img', 'dcmpa_img_servir' );
add_action( 'wp_ajax_nopriv_dcmpa_img', 'dcmpa_img_servir' );

/* Dados da escola da loja: logos (colorido e branco), telefone e Instagram. */
function dcmpa_escola() {
	$o  = array( 'logos' => array(), 'tel' => '', 'ig' => '' );
	$fr = function_exists( 'dcom_fr_atual' ) ? (int) dcom_fr_atual() : 0;
	if ( $fr > 0 ) {
		if ( function_exists( 'dcmk_logos' ) ) {
			$L = dcmk_logos( $fr );
			foreach ( array( 'cor', 'branco', 'ce', 'v', 'vb', 've' ) as $k ) {
				if ( ! empty( $L[ $k ] ) ) {
					$o['logos'][ $k ] = dcmpa_proxy( $L[ $k ] );
				}
			}
		}
		$pai       = function_exists( 'omx_parent' ) ? (int) omx_parent( $fr ) : $fr;
		$o['tel']  = (string) get_user_meta( $pai, 'omx_tel', true );
		$o['ig']   = (string) get_user_meta( $pai, 'omx_instagram', true );
	}
	return $o;
}

/* ------------------------------------------------------------ tela */

add_action(
	'woocommerce_before_add_to_cart_form',
	function () {
		if ( ! dcmpa_ativo() ) {
			return;
		}
		?>
<style>
.elementor-column:has(.elementor-widget-woocommerce-product-images){display:none!important}
.elementor-column:has(#dcmpa){width:100%!important;max-width:100%!important}
#dcmpa{background:linear-gradient(160deg,#0B1F3F,#102C57);border-radius:18px;padding:22px;margin:0 0 22px;color:#fff;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;container-type:inline-size}
#dcmpa *{box-sizing:border-box}
#dcmpa button,#dcmpa input,#dcmpa label,#dcmpa span,#dcmpa h2,#dcmpa h3{text-transform:none;letter-spacing:0;font-family:inherit}
#dcmpa .dcmpa-top{letter-spacing:.06em;text-transform:uppercase}
@container (max-width:760px){#dcmpa .dcmpa-grid{grid-template-columns:1fr}#dcmpa .dcmpa-ts{grid-template-columns:repeat(6,1fr)}}
@container (max-width:480px){#dcmpa .dcmpa-ts{grid-template-columns:repeat(3,1fr)}#dcmpa .dcmpa-2{grid-template-columns:1fr}}
#dcmpa .dcmpa-top{display:inline-block;background:#1E6FD9;font-size:11px;font-weight:800;letter-spacing:.06em;padding:4px 10px;border-radius:99px;margin-bottom:8px}
#dcmpa h2{margin:0 0 4px;font-size:26px;color:#fff;line-height:1.15}
#dcmpa .dcmpa-sub{margin:0 0 16px;color:#C9D4EA;font-size:14px}
#dcmpa .dcmpa-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);gap:22px;align-items:start}
@media(max-width:860px){#dcmpa .dcmpa-grid{grid-template-columns:1fr}}
#dcmpa .dcmpa-prev{background:#fff;border-radius:14px;padding:8px}
#dcmpa canvas{width:100%;height:auto;display:block;border-radius:10px;touch-action:none;cursor:grab}
#dcmpa .dcmpa-dica{color:#5B6478;font-size:12.5px;margin:6px 4px 2px;text-align:center}
#dcmpa h3{margin:16px 0 8px;font-size:15px;color:#fff;display:flex;align-items:center;gap:8px}
#dcmpa h3 i{background:#1E6FD9;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:13px}
#dcmpa .dcmpa-sec{background:rgba(255,255,255,.05);border-radius:12px;margin-top:10px;overflow:hidden}
#dcmpa .dcmpa-sh{width:100%;display:flex;align-items:center;gap:8px;background:none;border:0;color:#fff;font-weight:700;font-size:15px;padding:12px 14px;cursor:pointer;text-align:left}
#dcmpa .dcmpa-sh i{background:#1E6FD9;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:13px;flex:none}
#dcmpa .dcmpa-sh .seta{margin-left:auto;transition:transform .2s;font-size:14px}
#dcmpa .dcmpa-sec .dcmpa-sb{display:none;padding:0 14px 14px}
#dcmpa .dcmpa-sec.on .dcmpa-sb{display:block}
#dcmpa .dcmpa-sec.on .seta{transform:rotate(180deg)}
#dcmpa .dcmpa-busca{width:100%;padding:11px 14px;border-radius:10px;border:0;font-size:14px;margin-bottom:10px;color:#111}
#dcmpa .dcmpa-ts{display:grid;grid-template-columns:repeat(6,1fr);gap:7px}
@media(max-width:520px){#dcmpa .dcmpa-ts{grid-template-columns:repeat(3,1fr)}}
#dcmpa .dcmpa-t{border:2px solid transparent;border-radius:9px;overflow:hidden;cursor:pointer;background:rgba(255,255,255,.06);padding:0;display:flex;flex-direction:column}
#dcmpa .dcmpa-t img{width:100%;aspect-ratio:1/1;object-fit:cover;display:block}
#dcmpa .dcmpa-t.on{border-color:#C9A24A;background:rgba(201,162,74,.18)}
#dcmpa .dcmpa-t span{display:block;font-size:11px;font-weight:600;padding:5px 4px 6px;color:#fff;text-align:center;line-height:1.2;white-space:normal}
#dcmpa .dcmpa-lvs{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
#dcmpa .dcmpa-lv{width:104px;border:2px solid transparent;border-radius:10px;background:rgba(255,255,255,.08);padding:0;cursor:pointer;overflow:hidden;text-align:center}
#dcmpa .dcmpa-lv.on{border-color:#C9A24A;background:rgba(201,162,74,.18)}
#dcmpa .dcmpa-lv .pv{height:56px;background:repeating-conic-gradient(#9aa6bd 0 25%,#c9d1e0 0 50%) 0 0/12px 12px;display:flex;align-items:center;justify-content:center}
#dcmpa .dcmpa-lv .pv i{font-weight:800;color:#0B1F3F;font-size:15px}
#dcmpa .dcmpa-lv img{max-width:92%;max-height:46px;object-fit:contain;display:block}
#dcmpa .dcmpa-lv span{display:block;font-size:11px;font-weight:600;color:#fff;padding:4px 3px 5px;line-height:1.15}
#dcmpa .dcmpa-vazio{display:none;color:#C9D4EA;font-size:13px;padding:6px 2px}
#dcmpa .dcmpa-lin{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:8px}
#dcmpa .dcmpa-btn{background:#27406b;color:#fff;border:1px solid #3b5a8f;border-radius:9px;padding:9px 13px;font-size:13px;font-weight:700;cursor:pointer;display:inline-block}
#dcmpa .dcmpa-btn.on{background:#fff;color:#0B1F3F;border-color:#C9A24A}
#dcmpa input[type=file]{display:none}
#dcmpa .dcpc-csw{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0 4px}#dcmpa .dcpc-csw button{width:30px;height:30px;border-radius:50%!important;border:2px solid rgba(255,255,255,.7)!important;padding:0!important;min-height:0!important;cursor:pointer}#dcmpa .dcpc-csw button.on{outline:3px solid #F5B400;outline-offset:1px}
#dcmpa input[type=color]{width:44px;height:38px;padding:0;border:0;border-radius:8px;background:none}
#dcmpa .dcmpa-r{display:flex;align-items:center;gap:10px;margin-top:8px;font-size:13px;color:#C9D4EA}
#dcmpa .dcmpa-r input[type=range]{flex:1}
#dcmpa .dcmpa-tx{width:100%;padding:10px 12px;border-radius:10px;border:0;font-size:14px;color:#111}
#dcmpa .dcmpa-2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
#dcmpa .dcmpa-ok{display:block;width:100%;margin-top:14px;background:#F5B400;color:#0B2A5B;font-weight:900;font-size:18px;border:0;border-radius:6px;padding:16px;cursor:pointer;text-transform:none;letter-spacing:normal}
#dcmpa .dcmpa-ok:hover{filter:brightness(1.07)}
#dcmpa .dcpc-vt{margin-top:10px;text-align:center;color:#fff;font-size:15px}#dcmpa .dcpc-vt b{color:#fff;font-size:20px;font-weight:800}
#dcmpa .dcmpa-ok:disabled{opacity:.6;animation:none}
#dcmpa .dcmpa-ok.salva{background:#2EAA5E;color:#fff;animation:none;box-shadow:none}
@keyframes dcmpa-pulsa{0%{box-shadow:0 0 0 0 rgba(245,180,0,.7)}70%{box-shadow:0 0 0 14px rgba(245,180,0,0)}100%{box-shadow:0 0 0 0 rgba(245,180,0,0)}}
#dcmpa .dcmpa-car{list-style:none;margin:0 0 16px;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
#dcmpa .dcmpa-car li{background:rgba(255,255,255,.1);border-radius:12px;padding:10px 12px;font-size:14px;color:#fff}
#dcmpa .dcmpa-car b{display:block;font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;color:#FFD98A;margin-bottom:2px}
@media(max-width:700px){#dcmpa .dcmpa-car{grid-template-columns:repeat(2,1fr)}}
#dcmpa #dcmpa-q,#dcmpa #dcmpa-vazio{display:none!important}
#dcmpa .dcmpa-hex{width:110px;border:0;border-radius:10px;padding:9px 10px;font-size:14px;font-family:ui-monospace,Menlo,Consolas,monospace;text-transform:uppercase;color:#101828;background:#fff}
#dcmpa ~ form.cart{position:absolute!important;left:-99999px!important;top:0!important;width:1px!important;height:1px!important;overflow:hidden!important}
#dcmpa .dcmpa-h4{display:flex;align-items:center;gap:8px;color:#fff;font-size:17px;font-weight:800;margin:0 0 10px}
#dcmpa .dcmpa-h4 i{background:#1E6FD9;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:13px;flex:none}
#dcmpa .dcmpa-qch{display:flex;flex-wrap:wrap;gap:8px}
#dcmpa .dcmpa-qch button{background:rgba(255,255,255,.1)!important;border:2px solid rgba(255,255,255,.25)!important;color:#fff!important;border-radius:12px!important;padding:8px 12px!important;font-size:12.5px!important;cursor:pointer;line-height:1.25!important;text-align:left!important;text-transform:none!important;letter-spacing:normal!important;font-weight:400!important}
#dcmpa .dcmpa-qch button b{display:block;font-size:15px;font-weight:800}
#dcmpa .dcmpa-qch button.on{background:#fff!important;color:#0B2A5B!important;border-color:#F5B400!important}
#dcmpa .dcmpa-tot{margin-top:10px;color:#C9D3E8;font-size:15px}
#dcmpa .dcmpa-tot b{color:#fff;font-size:24px;font-weight:800}
#dcmpa .dcmpa-aviso{margin:14px 0 0;text-align:center;font-size:13.5px;color:#FFE3A3}
#dcmpa .dcmpa-msg{margin-top:10px;font-size:14px;color:#FFD9A8;min-height:20px}
#dcmpa .dcmpa-msg.ok{color:#9CF0B8}
#dcmpa .dcpc-fd{display:flex;align-items:center;gap:14px;border:2px dashed rgba(255,255,255,.55);border-radius:16px;padding:14px 16px;cursor:pointer;background:rgba(255,255,255,.06);color:#fff;margin-top:10px}#dcmpa .dcpc-fd:hover{border-color:#F5B400;background:rgba(255,255,255,.12)}#dcmpa .dcpc-fd i{flex:0 0 64px;height:44px;border-radius:8px;background:rgba(255,255,255,.15) center/cover no-repeat;display:flex;align-items:center;justify-content:center;font-style:normal}#dcmpa .dcpc-fd b{display:block;font-size:16px;color:#fff!important}#dcmpa .dcpc-fd small{display:block;color:#C9D3E8!important;font-size:12.5px;margin-top:2px;line-height:1.4}#dcmpa .dcpc-fsub{margin:12px 0 0;font-size:13px;font-weight:700;color:#C9D4EA}
</style>
<section id="dcmpa" aria-label="Monte a arte do seu mouse pad">
	<span class="dcmpa-top">MOUSE PAD PERSONALIZADO</span>
	<h2>Monte a arte do seu mouse pad</h2>
	<p class="dcmpa-sub">Escolha o fundo, coloque o logo onde quiser e veja o resultado na hora.</p>
	<ul class="dcmpa-car" aria-label="Características do produto">
		<li><b>Tamanho</b>23 x 22 cm</li>
		<li><b>Base</b>Borracha de 2 mm</li>
		<li><b>Gravação</b>Sublimação, colorido</li>
		<li><b>Arte</b>1380 x 1320 px (150 dpi)</li>
	</ul>
	<div class="dcmpa-grid">
		<div>
			<div class="dcmpa-prev"><canvas id="dcmpa-cv" aria-label="Prévia do mouse pad"></canvas><p class="dcmpa-dica">Arraste o logo e o telefone/Instagram, cada um para onde quiser. O tamanho e o giro ficam dentro de cada passo.</p></div>
		</div>
		<div>
			<div class="dcmpa-sec on"><button type="button" class="dcmpa-sh" aria-expanded="true"><i>1</i>Escolha o fundo<b class="seta">&#9662;</b></button><div class="dcmpa-sb">
			<input type="search" id="dcmpa-q" class="dcmpa-busca" placeholder="Buscar arte (ex.: tecnologia, roxo, abstrato)" autocomplete="off">
			<div class="dcmpa-ts">
			<?php foreach ( dcmpa_artes() as $a ) : ?>
				<?php
				$med = wp_get_attachment_image_src( (int) $a[0], 'medium' );
				$lar = wp_get_attachment_image_src( (int) $a[0], 'large' );
				if ( ! $med || ! $lar ) {
					continue;
				}
				?>
				<button type="button" class="dcmpa-t" data-i="<?php echo (int) $a[0]; ?>" data-u="<?php echo esc_url( dcmpa_proxy( $lar[0] ) ); ?>" data-k="<?php echo esc_attr( $a[1] . ' ' . $a[2] ); ?>" title="<?php echo esc_attr( $a[1] ); ?>"><img src="<?php echo esc_url( $med[0] ); ?>" alt="<?php echo esc_attr( $a[1] ); ?>" loading="lazy"><span><?php echo esc_html( $a[1] ); ?></span></button>
			<?php endforeach; ?>
			</div>
			<p class="dcmpa-vazio" id="dcmpa-vazio">Nenhuma arte com essa palavra. Tente outra, ou envie a sua imagem.</p>
			<label class="dcpc-fd"><i><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></i><span><b>Ou envie a sua imagem</b><small>Uma imagem do seu computador ou celular. O mouse pad tem 23 x 22 cm: use imagem de boa qualidade.</small></span><input type="file" id="dcmpa-up" accept="image/png,image/jpeg,image/webp"></label>
			<p class="dcpc-fsub">Ou use só uma cor (digite o código ou clique no quadrado)</p>
			<div class="dcmpa-lin">
				<input type="color" id="dcmpa-cor" value="#0B2A5B" aria-label="Cor lisa"><input type="text" id="dcmpa-hex" class="dcmpa-hex" value="#0B2A5B" maxlength="7" spellcheck="false" aria-label="Código da cor (hexadecimal)" placeholder="#0B2A5B">
			</div>
			</div></div>
			<div class="dcmpa-sec" data-k="logo"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>2</i>Logo<b class="seta">&#9662;</b></button><div class="dcmpa-sb">
			<div class="dcmpa-lvs" id="dcmpa-lv"></div>
			<div class="dcmpa-lin">
				<label class="dcmpa-btn">Enviar outro logo<input type="file" id="dcmpa-logo-up" accept="image/png,image/jpeg,image/webp"></label>
			</div>
			<div class="dcmpa-r"><span style="width:62px">Tamanho</span><input type="range" id="dcmpa-size-logo" min="8" max="90" value="34"></div>
			<div class="dcmpa-r"><span style="width:62px">Giro</span><input type="range" id="dcmpa-rot-logo" min="-180" max="180" value="0"><button type="button" class="dcmpa-btn" id="dcmpa-center-logo">Centralizar</button></div>
			</div></div>
			<div class="dcmpa-sec" data-k="cont"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>3</i>Telefone e Instagram<b class="seta">&#9662;</b></button><div class="dcmpa-sb">
			<div class="dcmpa-2">
				<input type="text" id="dcmpa-tel" class="dcmpa-tx" placeholder="WhatsApp (ex.: (15) 99999-9999)" maxlength="40">
				<input type="text" id="dcmpa-ig" class="dcmpa-tx" placeholder="@suaescola" maxlength="40">
			</div>
			<p style="font-size:12px;color:#C9D4EA;margin:6px 0 0">Saem impressos onde você colocar, separados do logo. Deixe em branco o que não quiser.</p>
			<p style="margin:12px 0 0;font-size:13px;font-weight:700;color:#C9D4EA">Cor da letra e do ícone</p><div class="dcpc-csw" id="dcmpa-csw" aria-label="Cores do logo"></div><div class="dcmpa-lin"><input type="color" id="dcmpa-ccor" value="#ffffff" aria-label="Cor da letra e do ícone"><input type="text" id="dcmpa-chex" class="dcmpa-hex" value="" maxlength="7" spellcheck="false" placeholder="Automática" aria-label="Código da cor da letra (hexadecimal)"><button type="button" class="dcmpa-btn on" id="dcmpa-cauto">Automática</button></div>
			<div class="dcmpa-r"><span style="width:62px">Tamanho</span><input type="range" id="dcmpa-size-cont" min="8" max="90" value="34"></div>
			<div class="dcmpa-r"><span style="width:62px">Giro</span><input type="range" id="dcmpa-rot-cont" min="-180" max="180" value="0"><button type="button" class="dcmpa-btn" id="dcmpa-center-cont">Centralizar</button></div>
			</div></div>
			<div class="dcmpa-sec dcmpa-q4"><button type="button" class="dcmpa-sh" aria-expanded="false"><i>4</i>Quantas unidades?<b class="seta">&#9662;</b></button><div class="dcmpa-sb"><div class="dcmpa-qch" id="dcmpa-qch"></div><div class="dcmpa-tot" id="dcmpa-tot"></div></div></div>
			<button type="button" class="dcmpa-ok" id="dcmpa-done">Pedir</button><div class="dcpc-vt" id="dcmpa-vt"></div>
			<div class="dcmpa-msg" id="dcmpa-msg" role="status"></div>
		</div>
	</div>
</section>
		<?php
	},
	4
);

add_action(
	'wp_footer',
	function () {
		if ( ! dcmpa_ativo() ) {
			return;
		}
		$e = dcmpa_escola();
		$d = array(
			'w'      => DCMPA_W,
			'h'      => DCMPA_H,
			'foto'   => dcmpa_proxy( wp_get_attachment_url( DCMPA_FOTO ) ),
			'masc'   => dcmpa_proxy( wp_get_attachment_url( DCMPA_MASC ) ),
			'cantos' => array( array( 765, 930 ), array( 1421, 1081 ), array( 900, 1422 ), array( 154, 1149 ) ),
			'logos'  => (object) $e['logos'],
			'tel'    => $e['tel'],
			'ig'     => $e['ig'],
			'logado' => is_user_logged_in(),
			'login'  => function_exists( 'wc_get_page_permalink' ) ? wp_make_link_relative( wc_get_page_permalink( 'myaccount' ) ) : '',
			'nonce'  => wp_create_nonce( 'dcmpa' ),
			'ajax'   => '/wp-admin/admin-ajax.php',
			'pid'    => DCMPA_PID,
			'carrinho' => function_exists( 'wc_get_cart_url' ) ? wp_make_link_relative( wc_get_cart_url() ) : '/carrinho/',
		);
		$js = file_get_contents( __DIR__ . '/dc-mousepad-arte.js' ); // phpcs:ignore
		if ( ! $js ) {
			return;
		}
		echo '<script id="dcmpa-js">window.DCMPA=' . wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';' . $js . '</script>'; // phpcs:ignore
	},
	50
);

/* Campos escondidos no formulário de compra (preenchidos quando a pessoa clica em "Usar esta arte"). */
add_action(
	'woocommerce_before_add_to_cart_button',
	function () {
		if ( ! dcmpa_ativo() ) {
			return;
		}
		echo '<input type="hidden" name="dcmpa_obrig" value="1">';
		foreach ( array( 'arte', 'previa', 'fundo', 'logo', 'contatos' ) as $k ) {
			echo '<input type="hidden" name="dcmpa_' . esc_attr( $k ) . '" id="dcmpa_' . esc_attr( $k ) . '" value="">';
		}
	},
	5
);

/* ------------------------------------------------------------ salvar a arte */

/* Guarda só o arquivo (JPG, PNG ou WEBP, até 15 MB e 12000 px), sem gerar miniaturas. Devolve o ID do anexo ou 0. */
function dcmpa_img_salvar( $campo, $nome ) {
	if ( empty( $_FILES[ $campo ] ) || ! empty( $_FILES[ $campo ]['error'] ) ) { // phpcs:ignore
		return 0;
	}
	$f = $_FILES[ $campo ]; // phpcs:ignore
	if ( (int) $f['size'] < 100 || (int) $f['size'] > 15 * 1024 * 1024 ) {
		return 0;
	}
	$info = getimagesize( $f['tmp_name'] );
	$ext  = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' );
	if ( ! $info || ! isset( $ext[ $info['mime'] ] ) || $info[0] > 12000 || $info[1] > 12000 ) {
		return 0;
	}
	$_FILES[ $campo ]['name'] = $nome . '-' . wp_generate_password( 12, false, false ) . '.' . $ext[ $info['mime'] ]; // phpcs:ignore
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 999 );
	add_filter( 'big_image_size_threshold', '__return_false', 999 );
	$id = media_handle_upload( $campo, 0 );
	remove_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 999 );
	remove_filter( 'big_image_size_threshold', '__return_false', 999 );
	return is_wp_error( $id ) ? 0 : (int) $id;
}

add_action(
	'wp_ajax_dcmpa_salvar',
	function () {
		if ( ! isset( $_POST['n'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['n'] ) ), 'dcmpa' ) ) { // phpcs:ignore
			wp_send_json_error( array( 'msg' => 'Sessão expirada. Recarregue a página e tente de novo.' ), 403 );
		}
		$uid = get_current_user_id();
		if ( get_transient( 'dcmpa_s_' . $uid ) ) {
			wp_send_json_error( array( 'msg' => 'Aguarde alguns segundos e tente de novo.' ), 429 );
		}
		set_transient( 'dcmpa_s_' . $uid, 1, 5 );
		$arte = dcmpa_img_salvar( 'arte', 'arte-mousepad' );
		if ( ! $arte ) {
			wp_send_json_error( array( 'msg' => 'Não foi possível receber a arte. Tente de novo.' ), 400 );
		}
		$previa = dcmpa_img_salvar( 'previa', 'previa-mousepad' );
		if ( ! $previa ) {
			wp_delete_attachment( $arte, true );
			wp_send_json_error( array( 'msg' => 'Não foi possível receber a prévia. Tente de novo.' ), 400 );
		}
		$fundo = dcmpa_img_salvar( 'fundo', 'mousepad-fundo-enviado' );
		$logo  = dcmpa_img_salvar( 'logo_env', 'mousepad-logo-enviado' );
		wp_send_json_success( array( 'arte' => $arte, 'previa' => $previa, 'fundo' => $fundo, 'logo' => $logo ) );
	}
);

/* ------------------------------------------------------------ carrinho e pedido */

function dcmpa_anexo_meu( $id ) {
	$id = absint( $id );
	return ( $id && wp_attachment_is_image( $id ) && (int) get_post_field( 'post_author', $id ) === get_current_user_id() ) ? $id : 0;
}

add_filter(
	'woocommerce_add_to_cart_validation',
	function ( $ok, $pid ) {
		if ( (int) $pid === DCMPA_PID && ! empty( $_POST['dcmpa_obrig'] ) && empty( $_POST['dcmpa_arte'] ) ) { // phpcs:ignore
			wc_add_notice( 'Monte a arte do mouse pad e clique em "Pedir" antes de adicionar ao carrinho.', 'error' );
			return false;
		}
		return $ok;
	},
	10,
	2
);

add_filter(
	'woocommerce_add_cart_item_data',
	function ( $data, $pid ) {
		if ( (int) $pid !== DCMPA_PID || empty( $_POST['dcmpa_arte'] ) ) { // phpcs:ignore
			return $data;
		}
		$arte = dcmpa_anexo_meu( wp_unslash( $_POST['dcmpa_arte'] ) ); // phpcs:ignore
		if ( ! $arte ) {
			return $data;
		}
		$data['dcmpa']     = array(
			'arte'     => $arte,
			'previa'   => dcmpa_anexo_meu( isset( $_POST['dcmpa_previa'] ) ? wp_unslash( $_POST['dcmpa_previa'] ) : 0 ), // phpcs:ignore
			'fundo'    => dcmpa_anexo_meu( isset( $_POST['dcmpa_fundo'] ) ? wp_unslash( $_POST['dcmpa_fundo'] ) : 0 ), // phpcs:ignore
			'logo'     => dcmpa_anexo_meu( isset( $_POST['dcmpa_logo'] ) ? wp_unslash( $_POST['dcmpa_logo'] ) : 0 ), // phpcs:ignore
			'contatos' => isset( $_POST['dcmpa_contatos'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['dcmpa_contatos'] ) ), 0, 120 ) : '', // phpcs:ignore
		);
		$data['dcmpa_uid'] = md5( $arte . microtime() ); // cada arte é uma linha própria no carrinho
		return $data;
	},
	10,
	2
);

function dcmpa_item( $item ) {
	return ( ! empty( $item['dcmpa'] ) && is_array( $item['dcmpa'] ) ) ? $item['dcmpa'] : null;
}

add_filter(
	'woocommerce_cart_item_thumbnail',
	function ( $thumb, $item ) {
		$d = dcmpa_item( $item );
		if ( $d && ! empty( $d['previa'] ) && wp_attachment_is_image( (int) $d['previa'] ) ) {
			return wp_get_attachment_image( (int) $d['previa'], 'woocommerce_thumbnail' );
		}
		return $thumb;
	},
	99,
	2
);

add_filter(
	'woocommerce_cart_item_name',
	function ( $name, $item ) {
		$d = dcmpa_item( $item );
		if ( $d && ! empty( $d['previa'] ) && false !== strpos( $name, '<img' ) && wp_attachment_is_image( (int) $d['previa'] ) ) {
			$nova = wp_get_attachment_image( (int) $d['previa'], array( 112, 112 ) );
			$name = preg_replace( '/<img[^>]*>/', $nova, $name, 1 );
		}
		return $name;
	},
	100,
	2
);

add_filter(
	'woocommerce_get_item_data',
	function ( $data, $item ) {
		$d = dcmpa_item( $item );
		if ( ! $d ) {
			return $data;
		}
		if ( ! empty( $d['contatos'] ) ) {
			$data[] = array( 'name' => 'Contatos no mouse pad', 'value' => esc_html( $d['contatos'] ) );
		}
		if ( ! empty( $d['arte'] ) && ( $u = wp_get_attachment_url( (int) $d['arte'] ) ) ) {
			$data[] = array( 'name' => 'Arte do mouse pad', 'value' => '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener">ver arte (22 x 18 cm)</a>' );
		}
		if ( ! empty( $d['previa'] ) && ( $u = wp_get_attachment_url( (int) $d['previa'] ) ) ) {
			$data[] = array( 'name' => 'Prévia', 'value' => '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener">ver prévia</a>' );
		}
		return $data;
	},
	20,
	2
);

add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $oi, $key, $values ) {
		$d = dcmpa_item( $values );
		if ( ! $d ) {
			return;
		}
		foreach ( array( 'arte' => 'Arte do mouse pad', 'previa' => 'Prévia do mouse pad', 'fundo' => 'Fundo enviado', 'logo' => 'Logo enviado' ) as $k => $rot ) {
			if ( ! empty( $d[ $k ] ) && ( $u = wp_get_attachment_url( (int) $d[ $k ] ) ) ) {
				$oi->add_meta_data( '_dcvx_' . $k, (int) $d[ $k ], true );
				$oi->add_meta_data( $rot, $u, true );
			}
		}
		if ( ! empty( $d['contatos'] ) ) {
			$oi->add_meta_data( 'Contatos no mouse pad', (string) $d['contatos'], true );
		}
	},
	30,
	3
);
