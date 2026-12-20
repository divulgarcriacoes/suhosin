<?php
/* Escolas do Ouro Moderno: a coluna de produtos do personalizador (/personalize-novo/) lista todos os produtos do bloco "Personalize do seu jeito" (18/12/2026). */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_filter(
	'dcalp_produtos',
	function ( $lista ) {
		$L = function_exists( 'dcalp_loja' ) ? dcalp_loja() : array();
		if ( empty( $L['k'] ) || 'ouro' !== $L['k'] ) {
			return $lista;
		}
		$lf = isset( $_GET['lf'] ) ? sanitize_key( wp_unslash( $_GET['lf'] ) ) : ( isset( $_COOKIE['dcalp_lf'] ) ? sanitize_key( wp_unslash( $_COOKIE['dcalp_lf'] ) ) : '' ); // phpcs:ignore
		$q  = '' !== $lf ? '&lf=' . $lf : '';
		$ini = array(
			array( 'id' => 'kit', 'n' => 'Kit escolar', 'img' => '/wp-content/uploads/2026/11/Kit-promocional-TECH-em-estudio-clean.jpg', 'u' => '/personalize-novo/?prod=kit' . $q ),
			array( 'id' => 'pasta', 'n' => 'Pasta escolar', 'img' => '/wp-content/uploads/2026/11/pasta-escolar-3.jpg', 'u' => '/personalize-novo/?prod=pasta' . $q ),
			array( 'id' => 'bolsa', 'n' => 'Bolsa escolar', 'img' => '/wp-content/uploads/2026/11/pastabolsa.jpg', 'u' => '/personalize-novo/?prod=bolsa' . $q ),
			array( 'id' => 'mochila', 'n' => 'Mochila saco', 'img' => '/wp-content/uploads/2026/12/mochila-saco-nova.jpg', 'u' => '/personalize-novo/?prod=mochila' . $q ),
			array( 'id' => 'kitmochila', 'n' => 'Kit mochila + camiseta', 'img' => '/wp-content/uploads/2026/12/BOLSA-E-CAMISETA.jpg', 'u' => '/personalize-novo/?prod=mochila&combo=1' . $q ),
		);
		$fim = array(); // mouse pad fora da lista (sem estoque, 18/12).
		$meio = array();
		$port = array();
		foreach ( $lista as $i ) {
			if ( '' !== $lf && empty( $i['u'] ) ) {
				$i['u'] = '/personalize-novo/?prod=' . $i['id'] . '&lf=' . $lf;
			}
			if ( 'bolsinha' === $i['id'] ) {
				$port[] = $i;
			} else {
				$meio[] = $i;
			}
		}
		return array_merge( $ini, $meio, $fim, $port );
	}
);

/* Kit/bolsa/mochila abrem ja com a cor da escola e o logo aplicado (antes ficava branco e sem logo). */
add_action(
	'init',
	function () {
		$L = function_exists( 'dcalp_loja' ) ? dcalp_loja() : array();
		if ( empty( $L['k'] ) || 'ouro' !== $L['k'] ) {
			return;
		}
		$p = isset( $_GET['prod'] ) ? sanitize_key( wp_unslash( $_GET['prod'] ) ) : ''; // phpcs:ignore
		if ( ! in_array( $p, array( 'kit', 'pasta', 'bolsa', 'mochila' ), true ) ) {
			return;
		}
		ob_start(
			function ( $h ) {
				if ( false === strpos( $h, 'id="fcc"' ) ) {
					return $h;
				}
				$s = dc_ouro_auto_js() . '<style>.lin:has(#fcc){display:none!important}.ths{background-color:#1F3A6E!important;background-size:contain!important;background-repeat:no-repeat!important;background-position:center!important}</style>';
				$h = str_replace( 'if(C.viva){ctx.globalAlpha=C.viva;ctx.drawImage(off,0,0);ctx.globalAlpha=1;}', 'if(C.viva){ctx.globalAlpha=C.viva;ctx.drawImage(off,0,0);ctx.globalAlpha=1;}', $h );
				$h = str_replace( "}\n/* ---- controles ---- */", 'ctx.globalCompositeOperation="source-over";ctx.globalAlpha=1;layer(mb,B.x,B.y,function(c){item(c,S.selo);item(c,S.logo);if(window.dcLatT){window.dcLatT(c);}if(window.dcSh&&C.prod==="bolsa"){window.dcSh(c);}});ctx.drawImage(off,0,0);}' . "\n/* ---- controles ---- */", $h );
				$h = str_replace( "catch(x){}ctx.drawImage(off,0,0);ctx.filter='none';", "catch(x){}ctx.drawImage(off,0,0);ctx.filter='none';if(C.prod==='bolsa'||C.prod==='kit'||C.prod==='mochila'){for(var q=0;q<0;q++){ctx.drawImage(off,0,0);}}", $h );
				$h = str_replace( 'ctx.clearRect(0,0,W,W);ctx.drawImage(photo,0,0,W,W);', 'ctx.clearRect(0,0,W,W);ctx.drawImage(photo,0,0,W,W);ctx.filter="none";', $h );
				$de = <<<'JS'
function layer(mask,mx,my,paint){oc.globalCompositeOperation='source-over';oc.clearRect(0,0,W,W);paint(oc);oc.globalCompositeOperation='destination-in';if(mask===mb&&(C.prod==='bolsa'||(C.prod==='kit'&&!C.kitx)||C.prod==='mochila')){var kk=mx+','+my;if(!window._dm||window._dm.kk!==kk){var cv=document.createElement('canvas');cv.width=W;cv.height=W;var cx=cv.getContext('2d');for(var i=-2;i<=2;i++){for(var j=-2;j<=2;j++){if(i*i+j*j<=5){cx.drawImage(mask,mx+i,my+j);}}}cv.kk=kk;window._dm=cv;}oc.drawImage(window._dm,0,0);}else{oc.drawImage(mask,mx,my);}oc.globalCompositeOperation='source-over';}
JS;
				$h  = str_replace( "function layer(mask,mx,my,paint){oc.globalCompositeOperation='source-over';oc.clearRect(0,0,W,W);paint(oc);oc.globalCompositeOperation='destination-in';oc.drawImage(mask,mx,my);oc.globalCompositeOperation='source-over';}", $de, $h );
				$h  = str_replace( 'if(u.sel){o.selected=true;S.uni=u;}', '', $h );
				$lat = <<<'JS'
S.lat=null;S.latT='';window.draw=draw;var _it=item;item=function(c,o){if(o&&o.img&&C.prod==='bolsa'&&false){var r=o.w/o.img.width;c.save();c.translate(o.x,o.y);c.rotate(-Math.PI/2);c.drawImage(o.img,-o.w/2,-o.img.height*r/2,o.w,o.img.height*r);c.restore();return;}if(false){if(!window._tc){_tc=document.createElement('canvas');_tc.width=_tc.height=1000;}var g=_tc.getContext('2d'),w=o.w,h=o.img.height*o.w/o.img.width,sf=function(x){return (858-(x-300)*0.1356-318)/540;},yf=318+(o.y-318)/sf(o.x),y0=Math.max(0,Math.floor(yf-h/2-4)),hh=Math.min(1000-y0,Math.ceil(h+8)),x0=Math.max(0,Math.floor(o.x-w/2-2)),x1=Math.min(999,Math.ceil(o.x+w/2+2));g.clearRect(0,y0,1000,hh);g.drawImage(o.img,o.x-w/2,yf-h/2,w,h);c.save();c.translate(o.x,o.y);c.rotate(-4.5*Math.PI/180*Math.max(0,1-(o.y-318)/540));c.translate(-o.x,-o.y);for(var x=x0;x<=x1;x++){var k=sf(x+0.5);c.drawImage(_tc,x,y0,1,hh,x,318+(y0-318)*k,1,hh*k);}c.restore();return;}_it(c,o);};
function latInit(){var box=document.getElementById('lgl');if(!box||box.getAttribute('data-i')){return;}box.setAttribute('data-i','1');(C.logos||[]).forEach(function(l){var b=document.createElement('button');b.type='button';b.className='th ths';b.title=l.n;b.style.backgroundImage='url('+l.u+')';b.onclick=function(){var im=new Image();im.onload=function(){S.lat={img:im,x:226,y:+document.getElementById('lgly').value,w:+document.getElementById('lgls2').value};[].forEach.call(box.querySelectorAll('.th'),function(x){x.classList.toggle('on',x===b);});draw();};im.src=l.u;};box.appendChild(b);});var n=document.createElement('button');n.type='button';n.className='th nada on';n.textContent='Nenhum';n.onclick=function(){S.lat=null;[].forEach.call(box.querySelectorAll('.th'),function(x){x.classList.toggle('on',x===n);});draw();};box.insertBefore(n,box.firstChild);var fi=document.getElementById('lgfl');if(fi){fi.onchange=function(e){var f=e.target.files&&e.target.files[0];if(!f){return;}var r=new FileReader();r.onload=function(){var im=new Image();im.onload=function(){S.lat={img:im,x:226,y:+document.getElementById('lgly').value,w:+document.getElementById('lgls2').value};[].forEach.call(box.querySelectorAll('.th'),function(x){x.classList.remove('on');});draw();};im.src=r.result;};r.readAsDataURL(f);};}['lgls2','lgly','latt'].forEach(function(id){var e=document.getElementById(id);if(e){e.oninput=function(){if(S.lat){S.lat.w=+document.getElementById('lgls2').value;S.lat.y=+document.getElementById('lgly').value;}S.latT=document.getElementById('latt').value;draw();};}});}
window.addEventListener('load',latInit);
window.addEventListener('load',function(){if(C.prod!=='bolsa'&&C.prod!=='kit'){return;}window.dcIc=function(c,k,x,s,col,bg){c.save();c.lineCap='round';c.lineJoin='round';if(k==='ig'){c.strokeStyle=col;c.fillStyle=col;c.lineWidth=s*0.1;var r=s*0.3;c.beginPath();c.moveTo(x+r,-s/2);c.lineTo(x+s-r,-s/2);c.quadraticCurveTo(x+s,-s/2,x+s,-s/2+r);c.lineTo(x+s,s/2-r);c.quadraticCurveTo(x+s,s/2,x+s-r,s/2);c.lineTo(x+r,s/2);c.quadraticCurveTo(x,s/2,x,s/2-r);c.lineTo(x,-s/2+r);c.quadraticCurveTo(x,-s/2,x+r,-s/2);c.closePath();c.stroke();c.beginPath();c.arc(x+s/2,0,s*0.22,0,6.2832);c.stroke();c.beginPath();c.arc(x+s*0.76,-s*0.26,s*0.065,0,6.2832);c.fill();}else{var cx=x+s/2;c.fillStyle=col;c.beginPath();c.arc(cx,0,s/2,0,6.2832);c.fill();c.beginPath();c.moveTo(x+s*0.08,s*0.5);c.lineTo(x+s*0.2,s*0.2);c.lineTo(x+s*0.4,s*0.42);c.closePath();c.fill();c.strokeStyle=bg;c.lineWidth=s*0.12;c.beginPath();c.arc(cx+s*0.1,-s*0.1,s*0.27,0.5*Math.PI,1.0*Math.PI);c.stroke();}c.restore();};
window.dcDk=function(){if(S.fundo){return imgLum(S.fundo)>0.55;}if(S.fundoCor){return lum(S.fundoCor)>0.55;}return lum(S.cc)>0.55;};window.dcCtx=function(c,a,b,fill,bg,maxw,fs){var it=[];if(a&&a.trim()){it.push(['ig',a.trim()]);}if(b&&b.trim()){it.push(['wa',b.trim()]);}if(!it.length){return;}c.font='700 '+fs+'px Poppins,Arial,sans-serif';var s=fs*0.95,g=fs*0.3,gap=fs*1.1,w=0;it.forEach(function(i){i.w=c.measureText(i[1]).width;w+=s+g+i.w;});w+=gap*(it.length-1);var k=Math.min(1,maxw/w),x=-w/2;c.save();c.scale(k,k);c.textAlign='left';c.textBaseline='middle';c.fillStyle=fill;it.forEach(function(i){window.dcIc(c,i[0],x,s,fill,bg);c.fillText(i[1],x+s+g,0);x+=s+g+i.w+gap;});c.restore();};window.dcCt=function(c){var a=document.getElementById('dcig'),b=document.getElementById('dctl'),ls=[];if(a&&a.value.trim()){ls.push(a.value.trim());}if(b&&b.value.trim()){ls.push(b.value.trim());}if(!ls.length){return;}c.save();c.translate(610.06,750.39);c.rotate(-7.664*Math.PI/180);var dk=window.dcDk(),fg=dk?'#111111':'#FFFFFF',bg=dk?'#FFFFFF':'#111111';window.dcCtx(c,a?a.value:'',b?b.value:'',fg,bg,439,30);c.restore();};if(C.prod==='kit'){window.dcCt=function(c){var a=document.getElementById('dcig'),b=document.getElementById('dctl');if(!((a&&a.value.trim())||(b&&b.value.trim()))||!S.logo||!S.logo.img){return;}var o=S.logo,h=o.img.height*o.w/o.img.width,dk=window.dcDk(),fg=dk?'#111111':'#FFFFFF',bg=dk?'#FFFFFF':'#111111';c.save();c.translate(o.x,o.y+h/2+34);window.dcCtx(c,a?a.value:'',b?b.value:'',fg,bg,430,28);c.restore();};}draw();});
window.dcSh=function(c){c.save();c.beginPath();c.rect(0,0,1000,1000);c.moveTo(285,298);c.lineTo(868,320);c.lineTo(893,775);c.lineTo(300,865);c.closePath();c.clip('evenodd');var g=c.createLinearGradient(140,0,300,0);g.addColorStop(0,'rgba(0,0,0,.30)');g.addColorStop(1,'rgba(0,0,0,.06)');c.fillStyle=g;c.fillRect(0,0,310,1000);var t=c.createLinearGradient(0,250,0,325);t.addColorStop(0,'rgba(0,0,0,.26)');t.addColorStop(1,'rgba(0,0,0,.04)');c.fillStyle=t;c.fillRect(0,0,1000,340);c.restore();};
window.dcSh=function(c){if(!window._shc){var a=document.createElement('canvas');a.width=a.height=1000;var g=a.getContext('2d');g.fillStyle='#000';g.beginPath();g.rect(-50,-50,1100,1100);g.moveTo(285,298);g.lineTo(868,320);g.lineTo(893,775);g.lineTo(300,865);g.closePath();g.fill('evenodd');var b=document.createElement('canvas');b.width=b.height=1000;var h=b.getContext('2d');try{h.filter='blur(11px)';}catch(x){}h.drawImage(a,0,0);h.filter='none';h.globalCompositeOperation='destination-in';var l=h.createLinearGradient(0,0,1000,0);l.addColorStop(0,'rgba(0,0,0,1)');l.addColorStop(0.16,'rgba(0,0,0,1)');l.addColorStop(0.33,'rgba(0,0,0,.5)');l.addColorStop(1,'rgba(0,0,0,.5)');h.fillStyle=l;h.fillRect(0,0,1000,1000);window._shc=b;}c.save();c.globalAlpha=0.3;c.drawImage(window._shc,0,0);c.restore();};
window.dcSh=function(c){if(!window._shc2){var P=function(g){g.beginPath();g.moveTo(298,302);g.lineTo(868,322);g.lineTo(893,775);g.lineTo(298,866);g.closePath();g.fill();};var a=document.createElement('canvas');a.width=a.height=1000;var g=a.getContext('2d');g.fillStyle='#000';try{g.filter='blur(26px)';}catch(x){}P(g);g.filter='none';var m=document.createElement('canvas');m.width=m.height=1000;var k=m.getContext('2d');k.fillStyle='#000';try{k.filter='blur(7px)';}catch(x){}P(k);k.filter='none';g.globalCompositeOperation='destination-out';g.drawImage(m,0,0);window._shc2=a;}c.save();c.beginPath();c.moveTo(0,0);c.lineTo(1000,0);c.lineTo(1000,345);c.lineTo(310,345);c.lineTo(310,1000);c.lineTo(0,1000);c.closePath();c.clip();c.globalAlpha=0.55;if(window._lm&&window._tm){if(!window._shm){var q=document.createElement('canvas');q.width=q.height=1000;var h=q.getContext('2d');h.drawImage(window._shc2,0,0);h.globalCompositeOperation='destination-in';var u=document.createElement('canvas');u.width=u.height=1000;var v=u.getContext('2d');v.drawImage(window._lm,155.7,340.3,144.13,538.54);v.drawImage(window._tm,173.94,266.92,701.17,79.37);h.drawImage(u,0,0);h.globalCompositeOperation='destination-out';h.fillStyle='rgba(0,0,0,0.1)';h.fillRect(0,0,1000,340);h.globalCompositeOperation='source-over';window._shm=q;}c.drawImage(window._shm,0,0);}else{c.drawImage(window._shc2,0,0);}c.restore();};
window.dcLatT=function(c){var o=S.lat,y0=o?o.y:+document.getElementById('lgly').value,ty=Math.max(y0,600);if(o){var w=Math.min(o.w,116*o.img.width/o.img.height),h=o.img.height*w/o.img.width;c.save();c.translate(226,y0);c.rotate(-Math.PI/2);c.drawImage(o.img,-w/2,-h/2,w,h);c.restore();ty=y0-w/2-26;}if(!S.latT){return;}c.save();c.translate(226,ty);c.rotate(-Math.PI/2);c.font='700 26px Poppins,Arial,sans-serif';c.textAlign='left';c.textBaseline='middle';c.fillStyle=(lum(S.cc)>0.55)?'#111111':'#FFFFFF';c.fillText(S.latT,0,0,250);c.restore();};
(function(){var im=new Image();im.onload=function(){var cv=document.createElement('canvas');cv.width=im.width;cv.height=im.height;var g=cv.getContext('2d');g.drawImage(im,0,0);try{var d=g.getImageData(0,0,cv.width,cv.height);for(var i=3;i<d.data.length;i+=4){d.data[i]=d.data[i]>20?255:0;}g.putImageData(d,0,0);}catch(e){}window._lm=cv;try{if(window.draw){window.draw();}}catch(e){}};im.src='/wp-content/uploads/2026/12/mascara-lateral-2.png';})();
(function(){var im=new Image();im.onload=function(){var cv=document.createElement('canvas');cv.width=im.width;cv.height=im.height;var g=cv.getContext('2d');g.drawImage(im,0,0);try{var d=g.getImageData(0,0,cv.width,cv.height);for(var i=3;i<d.data.length;i+=4){d.data[i]=d.data[i]>20?255:0;}g.putImageData(d,0,0);}catch(e){}window._tm=cv;window._shm=null;try{if(window.draw){window.draw();}}catch(e){}};im.src='/wp-content/uploads/2026/12/top3.png';})();
window.dcLatT=function(c){var o=S.lat,y0=o?o.y:(document.getElementById('lgly')?+document.getElementById('lgly').value:0),ty=Math.max(y0,600),X=228;if(!o&&!S.latT){return;}if(!window._lt){window._lt=document.createElement('canvas');window._lt.width=window._lt.height=1000;}var g=window._lt.getContext('2d');g.globalCompositeOperation='source-over';g.clearRect(0,0,1000,1000);if(o){var w=Math.min(o.w,124*o.img.width/o.img.height),h=o.img.height*w/o.img.width;g.save();g.translate(X,y0);g.rotate(-Math.PI/2);g.drawImage(o.img,-w/2,-h/2,w,h);g.restore();ty=y0-w/2-26;}if(S.latT){g.save();g.translate(X,ty);g.rotate(-Math.PI/2);g.font='700 26px Poppins,Arial,sans-serif';g.textAlign='left';g.textBaseline='middle';g.fillStyle=(lum(S.cc)>0.55)?'#111111':'#FFFFFF';g.fillText(S.latT,0,0,250);g.restore();}if(window._lm){g.globalCompositeOperation='destination-in';g.drawImage(window._lm,155.7,340.3);g.globalCompositeOperation='source-over';}c.drawImage(window._lt,0,0);};
JS;
				if ( isset( $_GET['prod'] ) && 'bolsa' === $_GET['prod'] ) { // phpcs:ignore
					$h = str_replace( '<div class="bl" id="bltel">', '<div class="bl" id="bllat"><h2>Lateral da bolsa</h2><div class="op" id="lgl" style="margin-bottom:10px"></div><label class="bt" for="lgfl">Enviar logo</label><input id="lgfl" type="file" accept="image/*" hidden><div class="lin"><span>Tamanho</span><input type="range" id="lgls2" min="80" max="400" value="240"></div><div class="lin"><span>Altura</span><input type="range" id="lgly" min="330" max="840" value="560"></div><div class="lin"><span>Texto</span><input class="tx" id="latt" type="text" maxlength="24" placeholder="Nome na lateral"></div></div>' . "\n" . '<div class="bl" id="bltel">', $h );
				}
				$cl = <<<'JS'
function draw(){if(C.prod==='bolsa'){if(S.lat){var lw=Math.min(S.lat.w,124*S.lat.img.width/S.lat.img.height);S.lat.x=228;S.lat.y=Math.min(Math.max(S.lat.y,352+lw/2+(S.latT?280:0)),850-lw/2);}var a=document.getElementById('dctl'),b=document.getElementById('dcig'),tx=!!((a&&a.value.trim())||(b&&b.value.trim()));[S.logo,S.selo].forEach(function(o){if(!o||!o.img){return;}var w=o.w,h=o.img.height*o.w/o.img.width,hw=Math.max(w,(tx&&o===S.logo)?290:0)/2,ex=(tx&&o===S.logo)?70:0;if(false){if(h>132){o.w=132*o.img.width/o.img.height;w=o.w;h=132;}var hl=h/2;o.x=Math.min(Math.max(o.x,160+hl),Math.max(160+hl,292-hl));o.y=Math.min(Math.max(o.y,318+w/2),Math.max(318+w/2,862-w/2));return;}var cs=Math.cos(0.0684),sn=Math.sin(0.0684),ew=w/2*cs+h/2*sn,eh=w/2*sn+h/2*cs,fx=function(){var xr=868+(o.y-320)*0.055-8;o.x=Math.min(Math.max(o.x,308+ew),Math.max(308+ew,xr-ew));var tp=298+(o.x+ew-285)*0.0377+8+eh,bt=865-(o.x+ew-300)*0.152-8-eh;o.y=Math.min(Math.max(o.y,tp),Math.max(tp,bt));};fx();fx();});}
JS;
				$h  = str_replace( 'function draw(){', $lat . "\n" . $cl, $h );
				return false !== strpos( $h, '</body>' ) ? str_replace( '</body>', $s . '</body>', $h ) : $h . $s;
			}
		);
	},
	0
);
/* Escolas do Ouro: o bloco Logo lista TODOS os logos cadastrados da escola. */
add_filter(
	'dcts_config',
	function ( $c ) {
		$L = function_exists( 'dcalp_loja' ) ? dcalp_loja() : array();
		if ( empty( $L['k'] ) || 'ouro' !== $L['k'] || empty( $L['escola']['uid'] ) ) {
			return $c;
		}
		$meta = get_user_meta( (int) $L['escola']['uid'] );
		$rot  = array( 'omx_logo' => array( 'cor', 'Colorido' ), 'omx_logo_branco' => array( 'branco', 'Branco' ), 'omx_logo_escuro' => array( 'ce', 'Colorido para fundo escuro' ), 'omx_logo_vertical' => array( 'v', 'Vertical' ), 'omx_logo_vertical_branco' => array( 'vb', 'Vertical branco' ) );
		$out  = array();
		$vis  = array();
		foreach ( $meta as $key => $val ) {
			if ( 0 !== strpos( $key, 'omx_logo' ) || empty( $val[0] ) || ! ctype_digit( (string) $val[0] ) ) {
				continue;
			}
			$u = wp_get_attachment_url( (int) $val[0] );
			if ( ! $u || isset( $vis[ $u ] ) ) {
				continue;
			}
			$vis[ $u ] = 1;
			$r         = isset( $rot[ $key ] ) ? $rot[ $key ] : array( 'cor', ucfirst( trim( str_replace( '_', ' ', substr( $key, 9 ) ) ) ) );
			$out[]     = array( 'k' => $r[0], 'n' => $r[1], 'u' => wp_make_link_relative( $u ) );
		}
		if ( $out ) {
			$c['logos'] = $out;
		}
		return $c;
	},
	30
);

function dc_ouro_auto_js() {
		return '<script>window.addEventListener("load",function(){setTimeout(function(){var h=document.querySelector(".nvh"),c=h?getComputedStyle(h).backgroundColor:"",m=null;if(m){var x="#"+m.slice(0,3).map(function(n){return("0"+(+n).toString(16)).slice(-2)}).join(""),f=document.querySelector("#cc input[type=color]");if(f){f.value=x;f.dispatchEvent(new Event("input",{bubbles:true}));f.dispatchEvent(new Event("change",{bubbles:true}));}}},600);});</script>';
}
