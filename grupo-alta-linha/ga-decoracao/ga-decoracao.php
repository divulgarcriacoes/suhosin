<?php
/**
 * Plugin Name: Grupo Alta Linha - Catálogo de Decoração
 * Description: Catálogo de móveis/decoração sem preço, categorias automáticas por PDF/fotos, cadastro de vendedores e "Minha loja". Marca do fornecedor nunca aparece no site.
 * Version: 2.12.0
 * Author: Grupo Alta Linha
 */
if (!defined('ABSPATH')) exit;
define('GAD_V','1.8.0');

/* ---------- Categorias padrão e palavras-chave (classificação automática) ---------- */
function gad_cats(){
  return array(
    'Sofás'=>array('sofá','sofa','chaise','retrátil','retratil'),
    'Sofás modulares'=>array('modular','módulo','modulo','canto'),
    'Poltronas'=>array('poltrona','namoradeira'),
    'Puffs e bancos'=>array('puff','banco','calçadeira','calcadeira','recamier'),
    'Mesas de jantar'=>array('mesa de jantar','mesa jantar','jantar'),
    'Mesas de centro'=>array('mesa de centro','centro','lateral','apoio'),
    'Cadeiras'=>array('cadeira'),
    'Banquetas'=>array('banqueta','banco alto'),
    'Buffets e aparadores'=>array('buffet','aparador','balcão','balcao','rack','painel'),
    'Guarda-roupas'=>array('guarda-roupa','guarda roupa','roupeiro'),
    'Camas'=>array('cama','box','bibox'),
    'Cabeceiras'=>array('cabeceira'),
    'Cômodas'=>array('cômoda','comoda','sapateira'),
    'Mesas de cabeceira'=>array('criado','mesa de cabeceira','mesa cabeceira'),
    'Gaveteiros e bancadas'=>array('gaveteiro','bancada'),
    'Móveis de fibra'=>array('fibra','sintético','trançado'),
    'Colchões'=>array('colchão','colchao'),
    'Tapetes'=>array('tapete'),
    'Espelhos'=>array('espelho'),
  );
}
function gad_classifica($texto){
  $t=mb_strtolower($texto);
  foreach(gad_cats() as $cat=>$kw){ foreach($kw as $k){ if(mb_strpos($t,$k)!==false) return $cat; } }
  return 'Outros';
}

/* ---------- Tipos ---------- */
function gad_registra(){
  register_post_type('ga_produto',array(
    'labels'=>array('name'=>'Produtos Decoração','singular_name'=>'Produto','menu_name'=>'Decoração','add_new_item'=>'Novo produto','edit_item'=>'Editar produto'),
    'public'=>true,'show_ui'=>true,'menu_icon'=>'dashicons-admin-home','supports'=>array('title','editor','thumbnail'),
    'has_archive'=>false,'rewrite'=>array('slug'=>'produto-decoracao')));
  register_taxonomy('ga_categoria','ga_produto',array(
    'labels'=>array('name'=>'Categorias','singular_name'=>'Categoria'),'hierarchical'=>true,'show_admin_column'=>true,'public'=>true,'rewrite'=>array('slug'=>'categoria-decoracao')));
  if(!get_role('ga_vendedor')) add_role('ga_vendedor','Vendedor (decoração)',array('read'=>true));
}
add_action('init','gad_registra');
register_activation_hook(__FILE__,function(){
  gad_registra();
  foreach(array_keys(gad_cats()) as $c){ if(!term_exists($c,'ga_categoria')) wp_insert_term($c,'ga_categoria'); }
  if(!term_exists('Outros','ga_categoria')) wp_insert_term('Outros','ga_categoria');
  $pgs=array('catalogo-decoracao'=>array('Catálogo de decoração','[gad_catalogo]'),
             'vendedor-decoracao'=>array('Área do vendedor','[gad_vendedor]'),
             'loja-decoracao'=>array('Loja','[gad_loja]'));
  foreach($pgs as $slug=>$p){ if(!get_page_by_path($slug)) wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_title'=>$p[0],'post_name'=>$slug,'post_content'=>$p[1])); }
  flush_rewrite_rules();
});

/* ---------- Admin: importação ---------- */
add_action('admin_menu',function(){
  add_submenu_page('edit.php?post_type=ga_produto','Importar catálogo','Importar catálogo','manage_options','gad-importar','gad_tela_importar');
  add_submenu_page('edit.php?post_type=ga_produto','Vendedores','Vendedores','manage_options','gad-vendedores','gad_tela_vendedores');
});
function gad_anexa_foto($pid,$nome,$img_path){
  require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/media.php';
  $tmp=wp_tempnam($img_path); copy($img_path,$tmp);
  $aid=media_handle_sideload(array('name'=>sanitize_title($nome).'.jpg','tmp_name'=>$tmp),$pid,$nome);
  if(!is_wp_error($aid)){ set_post_thumbnail($pid,$aid); update_post_meta($aid,'_wp_attachment_image_alt',$nome); }
}
function gad_cria_produto($nome,$cat,$img_path,$codigo=''){
  $ex=get_posts(array('post_type'=>'ga_produto','title'=>$nome,'numberposts'=>1,'fields'=>'ids','tax_query'=>array(array('taxonomy'=>'ga_categoria','field'=>'name','terms'=>$cat))));
  if($ex){
    if($codigo!==''&&get_post_meta($ex[0],'_gad_codigo',true)==='') update_post_meta($ex[0],'_gad_codigo',sanitize_text_field($codigo));
    if($img_path&&file_exists($img_path)){
      if(!has_post_thumbnail($ex[0])){ gad_anexa_foto($ex[0],$nome,$img_path); return $ex[0]; }
      if(!empty($GLOBALS['gad_repor'])){ $old=get_post_thumbnail_id($ex[0]); gad_anexa_foto($ex[0],$nome,$img_path); if($old) wp_delete_attachment($old,true); return $ex[0]; }
    }
    return 0;
  }
  $pid=wp_insert_post(array('post_type'=>'ga_produto','post_status'=>'publish','post_title'=>$nome));
  if(!$pid||is_wp_error($pid)) return 0;
  wp_set_object_terms($pid,$cat,'ga_categoria');
  if($codigo!=='') update_post_meta($pid,'_gad_codigo',sanitize_text_field($codigo));
  if($img_path&&file_exists($img_path)) gad_anexa_foto($pid,$nome,$img_path);
  return $pid;
}
function gad_exec_ok(){ return function_exists('exec') && !in_array('exec',array_map('trim',explode(',',ini_get('disable_functions')))); }
function gad_tela_importar(){
  if(!current_user_can('manage_options')) return;
  echo '<div class="wrap"><h1>Importar catálogo</h1>';
  if(isset($_POST['gad_go'])&&check_admin_referer('gad_imp')){
    $msg=gad_processa();
    echo '<div class="notice notice-info"><p>'.wp_kses_post($msg).'</p></div>';
  }
  if(isset($_POST['gad_dup'])&&check_admin_referer('gad_dup')){
    $v=get_posts(array('post_type'=>'ga_produto','numberposts'=>-1,'orderby'=>'ID','order'=>'ASC','fields'=>'ids')); $vis=array(); $n=0;
    foreach($v as $id){ $t=wp_get_post_terms($id,'ga_categoria'); $k=mb_strtolower(trim(get_the_title($id))).'|'.($t?$t[0]->term_id:0);
      if(isset($vis[$k])){ wp_trash_post($id); $n++; } else $vis[$k]=1; }
    echo '<div class="notice notice-success"><p>'.(int)$n.' produtos repetidos movidos para a lixeira (ficou o mais antigo de cada).</p></div>';
  }
  echo '<form method="post" style="margin:12px 0">'; wp_nonce_field('gad_dup'); echo '<button class="button" name="gad_dup" value="1" onclick="return confirm(\'Mover produtos repetidos (mesmo nome e categoria) para a lixeira?\')">Remover produtos repetidos</button></form>';
  echo '<p>Envie <b>um PDF</b> (classificação automática pelo texto do catálogo) ou <b>várias fotos</b> e escolha a categoria. A marca do fornecedor <b>não é gravada</b> em lugar nenhum.</p>';
  echo '<form method="post" enctype="multipart/form-data">'; wp_nonce_field('gad_imp');
  echo '<table class="form-table"><tr><th>PDF do catálogo</th><td><input type="file" name="pdf" accept="application/pdf"> <p class="description">'.(gad_exec_ok()?'Servidor com leitura de PDF disponível.':'<b>Este servidor não permite ler PDF.</b> Use fotos abaixo.').' Limite de envio do servidor: '.esc_html(ini_get('upload_max_filesize')).'.</p></td></tr>';
  echo '<tr><th>ZIP de fotos</th><td><input type="file" name="zipf" accept=".zip"> <p class="description">Cada <b>pasta</b> dentro do zip vira uma categoria (ex.: Sofás/foto1.jpg). Fotos soltas na raiz são classificadas pelo nome.</p></td></tr>';
  echo '<tr><th>Trocar fotos</th><td><label><input type="checkbox" name="gad_repor" value="1"> Se o produto já existir, <b>substituir a foto</b> pela do zip</label></td></tr>';
  echo '<tr><th>Fotos (várias)</th><td><input type="file" name="fotos[]" multiple accept="image/*"></td></tr>';
  echo '<tr><th>Categoria das fotos</th><td><select name="cat"><option value="">Automática (pelo nome do arquivo)</option>';
  foreach(array_keys(gad_cats()) as $c) echo '<option>'.esc_html($c).'</option>';
  echo '</select></td></tr></table><p><button class="button button-primary" name="gad_go" value="1">Importar</button></p></form></div>';
}
function gad_processa(){
  @set_time_limit(300); $criados=0; $out=array(); $GLOBALS['gad_repor']=!empty($_POST['gad_repor']);
  $tmpdir=get_temp_dir().'gad_'.wp_generate_password(8,false); wp_mkdir_p($tmpdir);
  if(!empty($_FILES['pdf']['tmp_name'])){
    if(!gad_exec_ok()) return 'Servidor sem leitura de PDF. Envie fotos.';
    $pdf=$tmpdir.'/c.pdf'; move_uploaded_file($_FILES['pdf']['tmp_name'],$pdf);
    exec('pdfinfo '.escapeshellarg($pdf).' 2>&1',$info); $n=0;
    foreach($info as $l) if(preg_match('/^Pages:\s+(\d+)/',$l,$m)) $n=(int)$m[1];
    if(!$n) return 'Não consegui ler o PDF (pdftotext/pdfinfo ausentes no servidor). Envie fotos.';
    for($p=1;$p<=min($n,200);$p++){
      $txt=''; exec('pdftotext -f '.$p.' -l '.$p.' -layout '.escapeshellarg($pdf).' - 2>/dev/null',$lines); $txt=trim(implode(' ',$lines)); $lines=array();
      $img=$tmpdir.'/p'.$p; exec('pdftoppm -f '.$p.' -l '.$p.' -jpeg -r 70 -singlefile '.escapeshellarg($pdf).' '.escapeshellarg($img));
      if(!file_exists($img.'.jpg')) continue;
      if(strlen($txt)<15){ $cat='Outros'; $nome='Produto página '.$p; }
      else { $cat=gad_classifica($txt); $nome=trim(mb_substr(preg_replace('/\s+/',' ',$txt),0,40)); }
      if(gad_cria_produto($nome,$cat,$img.'.jpg')) $criados++;
    }
    $out[]="$criados produtos criados do PDF. Revise os de categoria <b>Outros</b> (páginas sem texto: catálogo em imagem precisa de categoria manual).";
  }
  if(!empty($_FILES['zipf']['tmp_name'])){
    if(!class_exists('ZipArchive')) return 'Servidor sem suporte a ZIP.';
    $z=new ZipArchive; $zp=$tmpdir.'/i.zip'; move_uploaded_file($_FILES['zipf']['tmp_name'],$zp);
    if($z->open($zp)===true){
      $z->extractTo($tmpdir.'/z'); $z->close(); $c=0;
      $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpdir.'/z',FilesystemIterator::SKIP_DOTS));
      foreach($it as $f){
        if(!preg_match('/\.(jpe?g|png|webp)$/i',$f->getFilename())) continue;
        $rel=trim(str_replace($tmpdir.'/z','',dirname($f->getPathname())),'/\\'); $pasta=basename($rel);
        $nm=pathinfo($f->getFilename(),PATHINFO_FILENAME);
        $cat=$pasta?:gad_classifica($nm); if(!term_exists($cat,'ga_categoria')) wp_insert_term($cat,'ga_categoria');
        $cod=''; if(preg_match('/^(.*?)\s*\[([^\]]+)\]$/u',$nm,$mm)){ $nm=$mm[1]; $cod=$mm[2]; }
        if(gad_cria_produto(ucfirst(preg_replace('/[-_]+/',' ',$nm)),$cat,$f->getPathname(),$cod)) $c++;
      }
      $out[]="$c produtos criados do ZIP.";
    } else $out[]='ZIP inválido.';
  }
  if(!empty($_FILES['fotos']['tmp_name'][0])){
    $c=0; $catf=sanitize_text_field($_POST['cat']??'');
    foreach($_FILES['fotos']['tmp_name'] as $i=>$tmp){
      if(!$tmp) continue; $dest=$tmpdir.'/f'.$i.'.jpg'; move_uploaded_file($tmp,$dest);
      $nm=pathinfo($_FILES['fotos']['name'][$i],PATHINFO_FILENAME);
      $cat=$catf?:gad_classifica($nm);
      if(gad_cria_produto(ucfirst(preg_replace('/[-_]+/',' ',$nm)),$cat,$dest)) $c++;
    }
    $out[]="$c produtos criados das fotos.";
  }
  
  return implode('<br>',$out)?:'Nada enviado.';
}
function gad_tela_vendedores(){
  echo '<div class="wrap"><h1>Vendedores</h1><table class="widefat"><tr><th>Nome</th><th>E-mail</th><th>Produtos</th><th>Unidade</th><th>Loja</th></tr>';
  foreach(gad_vendedores() as $u){
    $sel=(array)get_user_meta($u->ID,'gad_sel',true); $un=get_user_meta($u->ID,'gad_unidade',true)?:'prime';
    echo '<tr><td>'.esc_html($u->display_name).'</td><td>'.esc_html($u->user_email).'</td><td>'.count(array_filter($sel)).'</td><td><form method="post" style="display:flex;gap:6px">'; wp_nonce_field('gad_un'); echo '<input type="hidden" name="gad_uid" value="'.(int)$u->ID.'"><select name="gad_un">';
    foreach(gad_unidades() as $k=>$lb) echo '<option value="'.esc_attr($k).'"'.selected($un,$k,false).'>'.esc_html($lb).'</option>';
    echo '</select><button class="button">Salvar</button></form></td><td><a target="_blank" href="'.esc_url(gad_loja_url($u)).'">ver</a></td></tr>';
  }
  echo '</table></div>';
}
function gad_loja_url($u){ return add_query_arg('v',$u->user_nicename,home_url('/loja-decoracao/')); }

/* ---------- Front: estilos ---------- */
add_action('wp_head',function(){ echo '<style>
.gad{--v:#5a0f1a;--o:#b8892f;max-width:1280px;margin:0 auto;padding:16px;font-family:inherit;color:#222}
.gad-w{display:grid;grid-template-columns:210px 1fr;gap:20px}
.gad-sb{background:linear-gradient(180deg,#5a0f1a,#3a0a12);border-radius:14px;padding:18px 12px;align-self:start;position:sticky;top:20px}
.gad-sb a{display:block;color:#f3e6d0;text-decoration:none;padding:10px 12px;border-radius:8px;margin-bottom:4px;font-size:15px}
.gad-sb a.on{background:var(--o);color:#fff}
.gad-sb small{display:block;color:#e8d7b5;padding:12px;font-size:13px}
.gad-bar{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 18px}
.gad-bar input,.gad-bar select{padding:10px 12px;border:1px solid #ddd;border-radius:8px;background:#fff;font-size:15px}
.gad-bar input{flex:1;min-width:200px}
.gad h2{margin:26px 0 12px}
.gad-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px}
.gad-c{border:1px solid #e8e2d6;border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 1px 4px #0001}
.gad-c img{width:100%;aspect-ratio:1;object-fit:contain;background:#f6f4ef;display:block}
.gad-c div{padding:10px}.gad-c b{display:block}.gad-c small{color:#777;display:block;margin-top:2px}
.gad-ref{font-size:12px}
.gad-bt{width:100%;border:1px solid var(--o);background:#fff;color:var(--o);border-radius:8px;padding:8px;margin-top:8px;cursor:pointer;font-size:14px}
.gad-bt.on{background:#e6f4e8;border-color:#7bbf86;color:#216a2e}
.gad-pill{display:inline-block;margin:0 6px 6px 0;padding:6px 12px;border:1px solid var(--o);border-radius:20px;text-decoration:none;color:#222}
.gad .gad-b{background:var(--o);color:#fff;border:0;border-radius:8px;padding:9px 14px;cursor:pointer;text-decoration:none;display:inline-block;margin:4px 6px 0 0}
.gad input.t{padding:8px;margin:4px 0;width:100%;max-width:340px}
@media(max-width:760px){.gad-w{grid-template-columns:1fr}.gad-sb{position:static;display:flex;flex-wrap:wrap}.gad-sb small{display:none}}
</style>'; });

function gad_ambientes(){
  return array(
    'Sala'=>array('Sofás','Sofás modulares','Poltronas','Puffs e bancos','Mesas de centro','Buffets e aparadores','Carrinhos e apoio','Tapetes'),
    'Jantar'=>array('Mesas de jantar','Conjuntos de jantar','Cadeiras','Cadeiras e bistrô','Banquetas'),
    'Quarto'=>array('Camas','Cabeceiras','Guarda-roupas','Cômodas','Mesas de cabeceira','Colchões'),
    'Escritório'=>array('Gaveteiros e bancadas'),
    'Área externa'=>array('Móveis de fibra'),
  );
}
function gad_amb_de($cat){ foreach(gad_ambientes() as $a=>$l) if(in_array($cat,$l)) return $a; return 'Outros'; }

function gad_cards($ids,$sel=null,$modo='cat',$cat=''){
  $h='<div class="gad-g">';
  foreach($ids as $id){
    $img=get_the_post_thumbnail_url($id,'medium'); $cod=get_post_meta($id,'_gad_codigo',true); $ti=get_the_title($id);
    $on=($sel!==null&&in_array($id,$sel));
    $h.='<div class="gad-c" data-t="'.esc_attr(mb_strtolower($ti.' '.$cod.' '.$cat)).'" data-c="'.esc_attr($cat).'" data-a="'.esc_attr(gad_amb_de($cat)).'">'.($img?'<img loading="lazy" src="'.esc_url($img).'" alt="">':'').'<div><b>'.esc_html($ti).'</b>';
    if($cod) $h.='<small class="gad-ref">Ref. '.esc_html($cod).'</small>';
    $h.='<small>'.($cat?esc_html($cat).' · ':'').'Consulte o valor</small>';
    if($modo==='cat'&&$sel!==null) $h.='<button type="button" class="gad-bt'.($on?' on':'').'" data-p="'.$id.'">'.($on?'✓ Na minha loja':'+ Adicionar à minha loja').'</button>';
    $h.='</div></div>';
  }
  return $h.'</div>';
}
function gad_sidebar($ativo){
  $u=is_user_logged_in()?wp_get_current_user():null;
  $it=array('cat'=>array('Produtos',home_url('/catalogo-decoracao/')),'loja'=>array('Minha loja',$u?gad_loja_url($u):home_url('/vendedor-decoracao/')),'vend'=>array('Área do vendedor',home_url('/vendedor-decoracao/')));
  $h='<div class="gad-sb">';
  foreach($it as $k=>$v) $h.='<a class="'.($k===$ativo?'on':'').'" href="'.esc_url($v[1]).'">'.esc_html($v[0]).'</a>';
  return $h.'<small>Sua loja, seu estilo.</small></div>';
}

add_action('wp_ajax_gad_toggle',function(){
  if(!is_user_logged_in()||!check_ajax_referer('gad_t','n',false)) wp_send_json_error();
  $uid=get_current_user_id(); $p=(int)$_POST['p']; $s=array_map('intval',(array)get_user_meta($uid,'gad_sel',true));
  $s=array_values(array_diff($s,array($p))); $on=($_POST['on']==='1'); if($on) $s[]=$p; update_user_meta($uid,'gad_sel',$s);
  wp_send_json_success(array('on'=>$on,'total'=>count($s)));
});

/* ---------- Shortcode: catálogo ---------- */
add_shortcode('gad_catalogo',function(){
  $logado=is_user_logged_in();
  $sel=$logado?array_map('intval',(array)get_user_meta(get_current_user_id(),'gad_sel',true)):null;
  $terms=get_terms(array('taxonomy'=>'ga_categoria','hide_empty'=>true));
  $h='<div class="gad"><div class="gad-w">'.gad_sidebar('cat').'<div>';
  $h.='<div class="gad-bar"><input type="search" id="gq" placeholder="Buscar produtos ou referências"><select id="gc"><option value="">Categoria</option>';
  foreach($terms as $t) $h.='<option value="'.esc_attr($t->name).'">'.esc_html($t->name).' ('.(int)$t->count.')</option>';
  $h.='</select><select id="ga"><option value="">Ambiente</option>';
  foreach(array_keys(gad_ambientes()) as $a) $h.='<option>'.esc_html($a).'</option>';
  $h.='</select></div>';
  if(!$logado) $h.='<p><i>Vendedores: <a href="'.esc_url(home_url('/vendedor-decoracao/')).'">entrem ou cadastrem-se</a> para montar sua loja.</i></p>';
  foreach($terms as $t){
    $ids=get_posts(array('post_type'=>'ga_produto','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(array('key'=>'_gad_dono','compare'=>'NOT EXISTS')),'tax_query'=>array(array('taxonomy'=>'ga_categoria','field'=>'term_id','terms'=>$t->term_id))));
    if(!$ids) continue;
    $h.='<section class="gad-s"><h2>'.esc_html($t->name).' <small style="font-weight:400;color:#888">('.count($ids).')</small></h2>'.gad_cards($ids,$sel,'cat',$t->name).'</section>';
  }
  $n=wp_create_nonce('gad_t'); $aj=admin_url('admin-ajax.php');
  $h.='</div></div></div><script>(function(){var q=document.getElementById("gq"),c=document.getElementById("gc"),a=document.getElementById("ga");
function f(){var t=q.value.toLowerCase().trim();document.querySelectorAll(".gad-s").forEach(function(s){var v=0;s.querySelectorAll(".gad-c").forEach(function(x){var ok=(!t||x.dataset.t.indexOf(t)>-1)&&(!c.value||x.dataset.c===c.value)&&(!a.value||x.dataset.a===a.value);x.style.display=ok?"":"none";if(ok)v++});s.style.display=v?"":"none"})}
q.oninput=c.onchange=a.onchange=f;
document.querySelectorAll(".gad-bt").forEach(function(b){b.onclick=function(){var on=!b.classList.contains("on"),fd=new FormData();fd.append("action","gad_toggle");fd.append("n","'.esc_js($n).'");fd.append("p",b.dataset.p);fd.append("on",on?"1":"0");b.disabled=true;
fetch("'.esc_js($aj).'",{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){b.disabled=false;if(r.success){b.classList.toggle("on",r.data.on);b.textContent=r.data.on?"✓ Na minha loja":"+ Adicionar à minha loja"}})}})})();</script>';
  return $h;
});

/* ---------- Perfil do vendedor ---------- */
function gad_campos(){ return array('loja'=>'Nome da loja (aparece no topo)','cargo'=>'Cargo (ex.: Vendedor Decoração)','whats'=>'WhatsApp (com DDD)','tel'=>'Telefone','email'=>'E-mail público','cidade'=>'Cidade / CEP','end'=>'Endereço','ig'=>'Instagram (link)','fb'=>'Facebook (link)','yt'=>'YouTube (link)'); }
function gad_unidades(){ return array('prime'=>'Alta Linha Prime','moveis'=>'Alta Linha Móveis'); }
function gad_logo_url($un){ if(class_exists('AC_Util')&&method_exists('AC_Util','logo_url')) return AC_Util::logo_url($un==='moveis'?'alta':'prime'); $id=($un==='moveis')?206:205; $m=wp_get_attachment_metadata($id); if(!$m||empty($m['width'])||empty($m['height'])||$m['width']/$m['height']<2) return ''; $u=wp_get_attachment_url($id); return $u?:''; }
function gad_wa($u,$txt){ $n=preg_replace('/\D+/','',(string)get_user_meta($u->ID,'gad_whats',true)); if($n&&strlen($n)<=11) $n='55'.$n; return $n?('https://wa.me/'.$n.'?text='.rawurlencode($txt)):'#'; }
function gad_foto_url($u){ $id=(int)get_user_meta($u->ID,'gad_foto',true); $x=$id?wp_get_attachment_image_url($id,'medium'):''; return $x?:get_avatar_url($u->ID,array('size'=>300)); }
function gad_salva_perfil($uid){
  if(!empty($_POST['gad_nome'])) wp_update_user(array('ID'=>$uid,'display_name'=>sanitize_text_field($_POST['gad_nome'])));
  if(isset($_POST['gad_un'])){ $un=sanitize_key($_POST['gad_un']); if(isset(gad_unidades()[$un])) update_user_meta($uid,'gad_unidade',$un); }
  foreach(array_keys(gad_campos()) as $k){ if(isset($_POST['gad_'.$k])){ $v=($k==='email')?sanitize_email($_POST['gad_'.$k]):(in_array($k,array('ig','fb','yt'))?esc_url_raw($_POST['gad_'.$k]):sanitize_text_field($_POST['gad_'.$k])); update_user_meta($uid,'gad_'.$k,$v); } }
  if(!empty($_FILES['gad_banner']['tmp_name'])){
    require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/media.php';
    $chb=wp_check_filetype_and_ext($_FILES['gad_banner']['tmp_name'],$_FILES['gad_banner']['name'],array('jpg|jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'));
    if($chb['ext']){ $bid=media_handle_upload('gad_banner',0); if(!is_wp_error($bid)) update_user_meta($uid,'gad_banner',$bid); }
  }
  if(!empty($_POST['gad_banner_rm'])) delete_user_meta($uid,'gad_banner');
  if(!empty($_FILES['gad_foto']['tmp_name'])){
    require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/media.php';
    $chk=wp_check_filetype_and_ext($_FILES['gad_foto']['tmp_name'],$_FILES['gad_foto']['name'],array('jpg|jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'));
    if($chk['ext']){ $id=media_handle_upload('gad_foto',0); if(!is_wp_error($id)){ update_user_meta($uid,'gad_foto',$id); update_user_meta($uid,'ac_foto',$id); } }
  }
}

/* ---------- Shortcode: área do vendedor (cadastro, login, painel) ---------- */
add_shortcode('gad_vendedor',function(){
  $h='<div class="gad">'; $erro='';
  if(isset($_POST['gad_reg'])&&wp_verify_nonce($_POST['_gr']??'','gad_reg')){
    $em=sanitize_email($_POST['email']); $nm=sanitize_text_field($_POST['nome']); $pw=$_POST['senha'];
    if(!is_email($em)||strlen($pw)<6||!$nm) $erro='Preencha nome, e-mail válido e senha (mín. 6).';
    elseif(email_exists($em)) $erro='E-mail já cadastrado. Entre abaixo.';
    else{
      $uid=wp_insert_user(array('user_login'=>$em,'user_email'=>$em,'user_pass'=>$pw,'display_name'=>$nm,'nickname'=>$nm,'role'=>'ga_vendedor'));
      if(!is_wp_error($uid)){ update_user_meta($uid,'gad_unidade','prime'); wp_set_current_user($uid); wp_set_auth_cookie($uid); wp_safe_redirect(home_url('/vendedor-decoracao/')); exit; } else $erro=$uid->get_error_message();
    }
  }
  if(is_user_logged_in()){
    $u=wp_get_current_user(); $msg='';
    if(isset($_POST['gad_perfil'])&&wp_verify_nonce($_POST['_gp']??'','gad_perfil')){ gad_salva_perfil($u->ID); $msg='<p style="color:#216a2e"><b>Perfil salvo.</b></p>'; }
    $sel=array_filter(array_map('intval',(array)get_user_meta($u->ID,'gad_sel',true)));
    $ncat=0; if($sel){ $c=array(); foreach($sel as $i){ $t=wp_get_post_terms($i,'ga_categoria'); if($t) $c[$t[0]->term_id]=1; } $ncat=count($c); }
    $url=gad_loja_url($u);
    $h.=gad_sidebar('vend').'';
    $h='<div class="gad"><div class="gad-w">'.gad_sidebar('vend').'<div><h2 style="margin-top:0">Olá, '.esc_html($u->display_name).'!</h2><p>Gerencie sua loja e seus produtos.</p>'.$msg;
    $h.='<div class="gad-g" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-bottom:18px"><div class="gad-c"><div><small>Produtos na loja</small><b style="font-size:28px">'.count($sel).'</b></div></div><div class="gad-c"><div><small>Categorias</small><b style="font-size:28px">'.$ncat.'</b></div></div></div>';
    $h.='<p><b>Sua loja online:</b> <code>'.esc_html($url).'</code></p><p><a class="gad-b" target="_blank" href="'.esc_url($url).'">Visualizar minha loja</a> <a class="gad-b" target="_blank" href="'.esc_url('https://wa.me/?text='.rawurlencode('Conheça minha loja de decoração: '.$url)).'">Compartilhar loja</a> <a class="gad-b" href="'.esc_url(home_url('/catalogo-decoracao/')).'">Selecionar produtos</a> <a class="gad-b" href="'.esc_url(add_query_arg('aba','catalogo',class_exists('AC_Acesso')?AC_Acesso::url_painel():home_url('/painel/'))).'">Criar catálogo em PDF</a> <a class="gad-b" href="'.esc_url(wp_logout_url(home_url('/'))).'">Sair</a></p>';
    $h.='<h2>Meu perfil</h2><form method="post" enctype="multipart/form-data">'.wp_nonce_field('gad_perfil','_gp',true,false);
    $un0=get_user_meta($u->ID,'gad_unidade',true)?:'prime';
    $h.='<p><img src="'.esc_url(gad_foto_url($u)).'" alt="" style="width:96px;height:96px;border-radius:50%;object-fit:cover"></p><label>Foto (JPG, PNG, WEBP)<br><input type="file" name="gad_foto" accept="image/*"></label><br>';
    $h.='<label>Fundo do banner da loja (JPG, PNG, WEBP · ideal 1500×750)<br><input type="file" name="gad_banner" accept="image/*"></label><br><label><input type="checkbox" name="gad_banner_rm" value="1"> Voltar ao banner padrão</label><br><label>Nome<br><input class="t" name="gad_nome" value="'.esc_attr($u->display_name).'"></label><br><label>Unidade<br><select class="t" name="gad_un">';
    foreach(gad_unidades() as $k=>$lb) $h.='<option value="'.esc_attr($k).'"'.selected($un0,$k,false).'>'.esc_html($lb).'</option>';
    $h.='</select></label><br>';
    foreach(gad_campos() as $k=>$lb) $h.='<label>'.esc_html($lb).'<br><input class="t" name="gad_'.$k.'" value="'.esc_attr(get_user_meta($u->ID,'gad_'.$k,true)).'"></label><br>';
    $h.='<button class="gad-b" name="gad_perfil" value="1">Salvar perfil</button></form></div></div></div>';
    return $h;
  }
  if($erro) $h.='<p style="color:#b00"><b>'.esc_html($erro).'</b></p>';
  $h.='<h2>Cadastro de vendedor</h2><form method="post">'.wp_nonce_field('gad_reg','_gr',true,false).'<input class="t" name="nome" placeholder="Seu nome" required><br><input class="t" type="email" name="email" placeholder="E-mail" required><br><input class="t" type="password" name="senha" placeholder="Senha" required><br><button class="gad-b" name="gad_reg" value="1">Cadastrar</button></form>';
  $h.='<h2>Já tenho cadastro</h2>'.wp_login_form(array('echo'=>false,'redirect'=>home_url('/vendedor-decoracao/'),'label_username'=>'E-mail'));
  return $h.'</div>';
});

/* ---------- Shortcode: loja pública do vendedor ---------- */
add_shortcode('gad_loja',function(){
  $u=get_user_by('slug',sanitize_title($_GET['v']??''));
  if(!$u) return '<div class="gad"><p>Loja não encontrada.</p></div>';
  $un=get_user_meta($u->ID,'gad_unidade',true); if(!isset(gad_unidades()[$un])) $un='prime';
  $ids=array_filter(array_map('intval',(array)get_user_meta($u->ID,'gad_sel',true)));
  $ids=$ids?get_posts(array('post_type'=>'ga_produto','post__in'=>$ids,'numberposts'=>-1,'fields'=>'ids','orderby'=>'post__in')):array();
  $sr=get_posts(array('post_type'=>'ga_produto','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(array('key'=>'_gad_dono','value'=>$u->ID)))); $ids=array_values(array_unique(array_merge($sr,$ids)));
  $nome=esc_html($u->display_name); $cargo=get_user_meta($u->ID,'gad_cargo',true)?:'Consultor de Decoração';
  $wa_top=esc_url(gad_wa($u,'Olá '.$u->display_name.', vim pela sua loja e gostaria de um orçamento.'));
  $logo=gad_logo_url($un);
  $wsvg='<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20zm4.4-5.9c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.7-1.7c-.2-.4-.4-.4-.5-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.300 5.300 0 0 0 1.100 2.800 12 12 0 0 0 4.600 4c1.700.7 2.400.8 3.300.7.500-.1 1.600-.7 1.800-1.300.2-.6.2-1.200.2-1.300-.1-.1-.3-.2-.5-.3z"/></svg>';
  $lojan=get_user_meta($u->ID,'gad_loja',true); $logoh=$logo?'<img src="'.esc_url($logo).'" alt="Alta Linha" style="height:52px;width:auto;display:block">':'<div class="lg">'.($un==='prime'?'<span class="up">PRIME</span>':'').'ALTA LINHA<small>'.esc_html($lojan?:'DECORAÇÃO QUE INSPIRA').'</small></div>';
  $cats=array(); $cards='';
  foreach($ids as $id){
    $t=wp_get_post_terms($id,'ga_categoria'); $cn=$t?$t[0]->name:'Outros'; $cats[$cn]=1; $ti=get_the_title($id); $img=get_the_post_thumbnail_url($id,'medium'); $cod=get_post_meta($id,'_gad_codigo',true);
    $cards.='<article class="card" data-c="'.esc_attr($cn).'">'.($img?'<img class="zm" loading="lazy" src="'.esc_url($img).'" data-full="'.esc_url(get_the_post_thumbnail_url($id,'large')?:$img).'" alt="'.esc_attr($ti).'" title="Clique para ampliar">':'').'<div class="cb">'.(get_post_meta($id,'_gad_estoque',true)==='1'?'<p class="cn" style="color:#0a7d3b;font-weight:700">EM ESTOQUE'.((int)get_post_meta($id,'_gad_estoque_qtd',true)>0?' · '.(int)get_post_meta($id,'_gad_estoque_qtd',true).' un.':'').'</p>':'').(get_post_meta($id,'_gad_dono',true)?'<p class="cn" style="color:#0a7d3b;font-weight:700">PRONTA ENTREGA'.((int)get_post_meta($id,'_gad_qtd',true)>0?' · '.(int)get_post_meta($id,'_gad_qtd',true).' un.':'').'</p>':'').'<h3>'.esc_html($ti).'</h3>'.gad_preco_html($id).($cod?'<p class="cn" style="color:var(--mut)">Ref. '.esc_html($cod).'</p>':'').'<a class="gb" target="_blank" rel="noopener" href="'.esc_url(gad_wa($u,'Olá '.$u->display_name.', quero um orçamento do produto: '.$ti.($cod?' (Ref. '.$cod.')':'')."\n".add_query_arg(array('v'=>$u->user_nicename,'p'=>$id),home_url('/loja-decoracao/')))).'">'.$wsvg.'Solicitar Orçamento</a>'.gad_visita_form($u,$id).'</div></article>';
  }
  $ic=function($c){ $c=mb_strtolower($c); $P=array(
    'sof'=>'<path d="M4 11V9a3 3 0 013-3h10a3 3 0 013 3v2M3 13a2 2 0 014 0v2h10v-2a2 2 0 014 0v5H3zM6 18v2M18 18v2"/>',
    'poltrona'=>'<path d="M7 11V8a3 3 0 013-3h4a3 3 0 013 3v3M5 12a2 2 0 014 0v2h6v-2a2 2 0 014 0v5H5zM7 17v3M17 17v3"/>',
    'cama'=>'<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 00-3-3h-7v5M6 11a1.500 1.500 0 100-.01"/>',
    'cabeceira'=>'<path d="M4 20V6h16v14M4 13h16M8 9h8"/>',
    'mesa'=>'<path d="M3 9h18M5 9v10M19 9v10M8 9v4M16 9v4"/>',
    'jantar'=>'<path d="M3 9h18M5 9v10M19 9v10M8 9v4M16 9v4"/>',
    'buffet'=>'<path d="M4 6h16v12H4zM12 6v12M4 12h16M8 20v1M16 20v1"/>',
    'gaveteiro'=>'<path d="M5 4h14v16H5zM5 9h14M5 14h14M10 6.500h4M10 11.500h4M10 16.500h4"/>',
    'banqueta'=>'<path d="M6 8h12M8 8l-2 12M16 8l2 12M7 14h10"/>',
    'cadeira'=>'<path d="M8 4h8v7H8zM6 11h12v3H6zM7 14v6M17 14v6"/>',
    'rack'=>'<path d="M3 8h18v8H3zM12 8v8M7 19v1M17 19v1"/>',
    'estante'=>'<path d="M5 3h14v18H5zM5 9h14M5 15h14"/>',
    'tapete'=>'<path d="M4 7h16v10H4zM7 10h10v4H7z"/>',
    'espelho'=>'<ellipse cx="12" cy="11" rx="6" ry="8"/><path d="M12 19v3"/>',
    'luminaria'=>'<path d="M9 3h6l3 9H6zM12 12v8M9 20h6"/>',
    'todos'=>'<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>','comoda'=>'<path d="M4 6h16v13H4zM4 12.500h16M9 9h6M9 16h6"/>','carrinho'=>'<path d="M3 5h3l2 10h10l2-7H7M9 19a1 1 0 100 .01M17 19a1 1 0 100 .01"/>','apoio'=>'<path d="M5 8h14M7 8v11M17 8v11M7 14h10"/>','puff'=>'<path d="M6 10h12a2 2 0 012 2v6H4v-6a2 2 0 012-2zM8 10a4 2 0 018 0"/>'); foreach($P as $k=>$v) if(mb_strpos($c,$k)!==false) return $v; return '<path d="M3 11l9-7 9 7v9H3zM9 20v-6h6v6"/>'; };
  $icon=function($c) use($ic){ return '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$ic($c).'</svg>'; };
  $names=array_keys($cats); usort($names,function($a,$b){ if($a==='Outros') return 1; if($b==='Outros') return -1; return strcasecmp(remove_accents($a),remove_accents($b)); });
  $chips='<a class="ct" href="#" data-c="">'.$icon('todos').'<span>Todos</span></a>'; foreach($names as $c) $chips.='<a class="ct" href="#" data-c="'.esc_attr($c).'">'.$icon($c).'<span>'.esc_html($c).'</span></a>';
  $end=get_user_meta($u->ID,'gad_end',true); $cid=get_user_meta($u->ID,'gad_cidade',true); $tel=get_user_meta($u->ID,'gad_tel',true); $wh=get_user_meta($u->ID,'gad_whats',true); $em=get_user_meta($u->ID,'gad_email',true);
  $soc=''; foreach(array('ig'=>'Instagram','fb'=>'Facebook','yt'=>'YouTube') as $k=>$lb){ $x=get_user_meta($u->ID,'gad_'.$k,true); if($x) $soc.='<a href="'.esc_url($x).'" target="_blank" rel="noopener" style="margin-right:10px">'.$lb.'</a>'; }
  $hero=(int)get_user_meta($u->ID,'gad_banner',true); if(!$hero) $hero=(int)get_option('gad_hero_img'); $heroU=$hero?wp_get_attachment_url($hero):''; if(!$heroU) $heroU=plugins_url('hero.jpg',__FILE__);
  $o='<style>.wp-block-post-title,.entry-title,.page-title,.post-title{display:none!important}'.GAD_LOJA_CSS.'.gl-lb{position:fixed;inset:0;background:rgba(15,17,18,.88);z-index:99999;display:none;align-items:center;justify-content:center;padding:4vh 4vw;cursor:zoom-out}.gl-lb.on{display:flex}.gl-lb img{max-width:100%;max-height:92vh;object-fit:contain;background:#fff;border-radius:8px;box-shadow:0 10px 40px rgba(0,0,0,.5)}.gl-lb button{position:absolute;top:14px;right:18px;background:#fff;border:0;border-radius:99px;width:42px;height:42px;font-size:26px;line-height:1;cursor:pointer}@media print{.hd,.bf,.cts,.vd .gb,.gb,.fav{display:none!important}}</style><div class="gl u-'.esc_attr($un).'">';
  $o.='<header class="hd"><div class="in">'.$logoh.'<nav class="nv"><a class="on" href="#produtos">Produtos</a></nav><a class="fc" target="_blank" rel="noopener" href="'.$wa_top.'">'.$wsvg.'Fale Conosco</a></div></header>';
  $o.='<div class="in"><div class="wrap"><aside class="vd"><img src="'.esc_url(gad_foto_url($u)).'" alt="'.$nome.'"><h1>'.$nome.'</h1><p class="rl">'.esc_html($cargo).'</p>';
  $ci=function($svg,$txt,$cls=''){ return '<div class="ln"><span class="li '.$cls.'">'.$svg.'</span><b>'.$txt.'</b></div>'; };
  if($wh) $o.=$ci($wsvg,esc_html($wh),'lw');
  if($tel) $o.=$ci('<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.3-1.2a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z"/></svg>',esc_html($tel));
  if($em) $o.=$ci('<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>',esc_html($em));
  if($end||$cid) $o.=$ci('<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 10-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>',esc_html($end).($end&&$cid?'<br>':'').esc_html($cid));
  $sc=array('ig'=>array('Instagram','<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6" fill="currentColor"/></svg>'),'fb'=>array('Facebook','<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 8h3V4h-3a4 4 0 00-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.500a.5.5 0 01.5-.5z"/></svg>'),'yt'=>array('YouTube','<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.500" y="5.500" width="19" height="13" rx="4"/><path d="M10 9.500v5l4.500-2.500z" fill="currentColor"/></svg>'));
  $soc=''; foreach($sc as $k=>$d){ $x=get_user_meta($u->ID,'gad_'.$k,true); if($x) $soc.='<a class="so" href="'.esc_url($x).'" target="_blank" rel="noopener" aria-label="'.esc_attr($d[0]).'">'.$d[1].'</a>'; }
  if($soc) $o.='<div class="sos">'.$soc.'</div>';
  $o.='<a class="gb" target="_blank" rel="noopener" href="'.$wa_top.'">'.$wsvg.'Fale comigo agora</a>'.gad_visita_html($u).'</aside><main class="main">';
  $o.='<section class="hero"><div class="ph"'.($heroU?' style="background-image:url(\''.esc_url($heroU).'\')"':'').'></div><div class="ht"><h2>Transforme seus ambientes <em>com muito estilo!</em></h2><hr><p>Móveis e decoração para todos os momentos da sua vida.</p></div></section>';
  $o.='<div class="ctw"><button type="button" class="cnb cp" aria-label="Anterior">&#10094;</button><div class="cts">'.$chips.'</div><button type="button" class="cnb cx" aria-label="Próxima">&#10095;</button></div><div class="ph2" id="produtos"><h2>Nossos Produtos</h2><i></i></div>';
  $o.=($cards?'<div class="grid">'.$cards.'</div>':'<p>Ainda sem produtos.</p>').'</main></div></div>';
  $o.='<footer class="bf"><div class="in"><div class="bn"><span>Entrega para toda a região</span><span>Qualidade garantida</span><span>Atendimento personalizado</span><span>Decoração que valoriza seu espaço</span></div><a class="gb" target="_blank" rel="noopener" href="'.$wa_top.'">'.$wsvg.'Fale Conosco · Solicite um orçamento</a></div></footer></div>';
  $o.='<script>(function(){var cs=document.querySelector(".gl .cts");if(cs){document.querySelector(".gl .cp").onclick=function(){cs.scrollBy({left:-360,behavior:"smooth"})};document.querySelector(".gl .cx").onclick=function(){cs.scrollBy({left:360,behavior:"smooth"})}}var g=document.querySelector(".gl");function fit(){if(!g)return;g.style.marginLeft="0px";g.style.marginTop="0px";g.style.width="auto";var w=document.documentElement.clientWidth,l=g.getBoundingClientRect().left;g.style.marginLeft=(-l)+"px";g.style.width=w+"px";var b=document.getElementById("wpadminbar"),bh=b?b.offsetHeight:0,t=g.getBoundingClientRect().top+window.pageYOffset;g.style.marginTop=(-(t-bh))+"px"}fit();window.addEventListener("resize",fit);window.addEventListener("load",fit);var lb=document.createElement("div");lb.className="gl-lb";lb.innerHTML="<button type=\"button\" aria-label=\"Fechar\">&times;</button><img alt=\"\">";document.body.appendChild(lb);function fl(){lb.classList.remove("on");document.documentElement.style.overflow=""}lb.onclick=fl;document.addEventListener("keydown",function(e){if(e.key==="Escape")fl()});document.querySelectorAll(".gl .card img.zm").forEach(function(im){im.style.cursor="zoom-in";im.onclick=function(){var b=lb.querySelector("img");b.src=im.dataset.full||im.src;b.alt=im.alt;lb.classList.add("on");document.documentElement.style.overflow="hidden"}});document.querySelectorAll(".gl .ct").forEach(function(a){a.onclick=function(e){e.preventDefault();var c=a.dataset.c;document.querySelectorAll(".gl .card").forEach(function(x){x.style.display=(!c||x.dataset.c===c)?"":"none"})}});'.(isset($_GET['imprimir'])?'window.print();':'').'})();</script>';
  return $o;
});
/* Loja em página própria (sem o tema em volta): largura total garantida */
add_action('template_redirect',function(){
  if(!is_singular('page')) return; $po=get_queried_object(); if(!$po||!has_shortcode($po->post_content,'gad_loja')) return;
  $u=null; if(!empty($_GET['v'])) $u=get_user_by('slug',sanitize_title($_GET['v']));
  $t=$u?($u->display_name.' - Alta Linha Decoração'):'Alta Linha Decoração';
  $og=''; $pid=isset($_GET['p'])?(int)$_GET['p']:0; if($pid&&get_post_type($pid)==='ga_produto'){ $pt=get_the_title($pid); $pi=get_the_post_thumbnail_url($pid,'large'); $og='<meta property="og:type" content="product"><meta property="og:title" content="'.esc_attr($pt).'"><meta property="og:description" content="Solicite seu orçamento com '.esc_attr($u?$u->display_name:'Alta Linha').'">'.($pi?'<meta property="og:image" content="'.esc_url($pi).'">':'').'<meta property="og:url" content="'.esc_url(home_url(add_query_arg(null,null))).'">'; }
  $body=do_shortcode('[gad_loja]');
  nocache_headers(); header('Content-Type: text/html; charset=utf-8');
  echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.esc_html($t).'</title>'.$og.'<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"><style>html,body{margin:0;padding:0;background:#f6f1ea}</style></head><body>'.$body.'</body></html>';
  exit;
});
define('GAD_LOJA_CSS',<<<'GADCSS'

.gl{--bg:#f6f1ea;--card:#fff;--fg:#1d1416;--mut:#7a6d68;--ln:#eadfd3;--wine:#4a0a12;--wine2:#6b1220;--gold:#c9a24a;--gold2:#e2c070;--goldfg:#3a2406}

.gl *{box-sizing:border-box}
.gl{background:var(--bg);color:var(--fg);font-family:Poppins,system-ui,sans-serif;font-size:15px;padding-block:0;padding-left:0;padding-right:0}
.in{max-width:1332px;margin-inline:auto;padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
.hd{background:linear-gradient(90deg,var(--wine),var(--wine2));color:#f6e9d6;border-bottom:2px solid var(--gold)}
.hd .in{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding-block:14px}
.lg{font-size:26px;letter-spacing:.12em;line-height:1;font-weight:500;color:#fff}.lg small{display:block;font-size:8px;letter-spacing:.3em;color:var(--gold2);margin-top:6px}
.nv{display:flex;gap:26px;flex-wrap:wrap}.nv a{color:#f6e9d6;text-decoration:none;font-size:14px;padding-bottom:4px}.nv a.on{color:var(--gold2);border-bottom:2px solid var(--gold2)}
.fc{border:1.500px solid var(--gold);color:var(--gold2);border-radius:12px;padding:10px 18px;text-decoration:none;display:inline-flex;gap:8px;align-items:center;font-weight:500}
.wrap{display:grid;grid-template-columns:300px 1fr;gap:20px;padding-block:20px}
.vd{background:var(--card);border-radius:18px;padding:14px;box-shadow:0 2px 10px #0002;align-self:start;min-width:0;text-align:center}
.vd img{width:100%;aspect-ratio:1;object-fit:contain;background:#f6f4ef;border-radius:16px;display:block}
.vd h1{font-size:19px;margin:12px 0 0}.vd .rl{font-size:12px;margin:0 0 10px}
.ln{display:flex;gap:10px;align-items:flex-start;text-align:left;font-size:13.500px;margin:8px 0}.ln b{font-weight:500}
.gb{display:flex;align-items:center;justify-content:center;gap:8px;background:linear-gradient(180deg,var(--gold2),var(--gold));color:var(--goldfg);border-radius:10px;padding:11px 14px;font-weight:600;text-decoration:none;font-size:14px;width:100%}
.vd .gb{margin-top:10px}.li{flex:0 0 22px;display:inline-flex;align-items:center;justify-content:center;color:var(--wine2)}.li.lw{color:#25a244}.li.lw svg{width:20px;height:20px}.sos{display:flex;justify-content:center;gap:10px;margin:14px 0 4px}.so{width:34px;height:34px;border-radius:50%;border:1.5px solid var(--fg);display:inline-flex;align-items:center;justify-content:center;color:var(--fg);text-decoration:none}.so:hover{background:var(--wine2);border-color:var(--wine2);color:#fff}
.main{min-width:0}
.hero{border-radius:16px;overflow:hidden;position:relative;min-height:290px;background:linear-gradient(100deg,#2a0a0f 0%,#5b1a20 55%,#a67d4a 130%);color:#fff;display:flex;align-items:center;padding:34px}
.hero h2{font-size:clamp(28px,4.200vw,50px);line-height:1.05;margin:0;font-weight:500;text-wrap:balance;max-width:11em}.hero h2 em{font-style:normal;color:var(--gold2);font-weight:600;display:block}
.hero hr{width:120px;border:0;border-top:2px solid var(--gold);margin:18px 0 14px}.hero p{margin:0;max-width:22em;opacity:.92}
.hero .ht{position:relative;z-index:1}
.hero .ph{position:absolute;right:0;top:0;bottom:0;width:48%;background:center/cover;opacity:.55;mask-image:linear-gradient(90deg,transparent,#000 45%);-webkit-mask-image:linear-gradient(90deg,transparent,#000 45%)}
.ctw{position:relative;background:#efe3d3;border-radius:0 0 16px 16px;margin-top:-6px}.cts{display:flex;gap:10px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-padding-inline:46px;scrollbar-width:none;padding:14px 46px}.cts::-webkit-scrollbar{display:none}.cts .ct{scroll-snap-align:start}.cnb{position:absolute;top:50%;transform:translateY(-50%);z-index:2;width:34px;height:34px;border-radius:50%;border:0;cursor:pointer;background:var(--wine2);color:#fff;font-size:14px;box-shadow:0 2px 6px #0003}.cp{left:6px}.cx{right:6px}

.ct{flex:0 0 112px;min-width:96px;text-align:center;text-decoration:none;color:var(--fg);background:var(--card);border-radius:12px;padding:12px 6px;display:flex;flex-direction:column;align-items:center;gap:6px;font-size:12.500px;box-shadow:0 1px 4px #0001}.ct svg{color:var(--wine2)}
.ph2{display:flex;align-items:center;gap:16px;margin:26px 0 14px}.ph2 h2{font-size:22px;margin:0;white-space:nowrap}.ph2 i{flex:1;border-top:1px solid var(--gold)}.ph2 a{color:var(--fg);text-decoration:none;font-size:13px;white-space:nowrap}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:16px}
.card{background:var(--card);border-radius:14px;overflow:hidden;position:relative;box-shadow:0 2px 8px #0002;min-width:0}
.card img{width:100%;aspect-ratio:4/3;object-fit:contain;background:#fff;display:block}
.fav{position:absolute;right:10px;top:10px;width:34px;height:34px;border-radius:50%;border:0;background:#fffc;color:#222;display:grid;place-items:center;cursor:pointer}
.cb{padding:12px}.cb h3{font-size:15px;margin:0}.cn{color:var(--gold);font-size:13px;margin:2px 0 10px;font-weight:500}
.bf{background:linear-gradient(90deg,var(--wine),var(--wine2));color:#f6e9d6;border-top:2px solid var(--gold);margin-top:34px}
.bf .in{display:flex;flex-wrap:wrap;gap:22px;justify-content:space-between;align-items:center;padding-block:22px}
.bn{display:flex;gap:22px;flex-wrap:wrap;font-size:13px}.bn span{max-width:150px}
.bf .gb{width:auto;padding:16px 28px;font-size:18px;border-radius:16px}
.bt{padding-block:18px;display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:center;font-size:13px}
.bt .tag{font-style:italic;font-size:22px;color:var(--gold2)}
.note{font-size:12px;color:var(--mut);padding-block:14px}
@media(max-width:820px){.wrap{grid-template-columns:1fr}.nv{display:none}.hero{padding:24px;min-height:240px}.hero .ph{width:100%;opacity:.3}}
.up{display:block;font-size:11px;letter-spacing:.4em;font-weight:600;color:var(--gold2);margin-bottom:5px}
.gl.u-prime .hd,.gl.u-prime .bf{background:linear-gradient(90deg,#1c0508,#4a0a12 60%,#2a0a0f);border-color:var(--gold)}
.gl.u-prime .hd .fc,.gl.u-prime .nv a.on{color:var(--gold2);border-color:var(--gold2)}
.gl.u-moveis{--gold:#B71C22;--gold2:#d9363d;--goldfg:#fff;--wine:#8f1217;--wine2:#B71C22}
.gl.u-moveis .gb{background:#B71C22;color:#fff}
.gl.u-moveis .up{display:none}
.gl.u-moveis .hd,.gl.u-moveis .bf{background:#B71C22;border-color:#8f1217}
.gl.u-moveis .hd .fc,.gl.u-moveis .nv a.on{color:#fff;border-color:#fff}
.gl.u-moveis .lg small{color:#ffd7d9}
.gl .hd,.gl.u-prime .hd,.gl.u-moveis .hd{background:#141414;border-color:var(--gold)}
.gl.u-moveis .hero{background:linear-gradient(100deg,#3a0a0d,#8f1217 60%,#d9363d 130%)}
.gl.u-moveis .hero h2 em,.gl.u-moveis .cn,.gl.u-moveis .bt .tag{color:#B71C22}
.gl.u-moveis .bf .bt .tag{color:#ffd7d9}
.gl.u-moveis .ph2 i{border-color:#B71C22}


.gl{width:100%;max-width:none;overflow-x:hidden}.gl .in{width:100%}.gl h1,.gl h2,.gl h3,.gl p,.gl a,.gl span,.gl b{font-family:Poppins,system-ui,sans-serif}.gl h1,.gl h2,.gl h3{font-weight:600}.gl .hero h2{font-weight:500}.gl .hero h2 em{font-weight:600}
/* Prime = amarelo ouro */
.gl.u-prime{--gold:#c9a24a;--gold2:#e8c76a;--goldfg:#2b1a04;--wine:#4a3208;--wine2:#8a6414}
.gl.u-prime .hd,.gl.u-prime .bf{background:linear-gradient(90deg,#b8891f,#e2c070 50%,#c9a24a);color:#2b1a04;border-color:#8a6414}
.gl.u-prime .lg,.gl.u-prime .lg small,.gl.u-prime .up,.gl.u-prime .nv a,.gl.u-prime .bn span{color:#2b1a04}
.gl.u-prime .nv a.on{color:#2b1a04;border-color:#2b1a04}
.gl.u-prime .hd .fc,.gl.u-prime .hd .gb{background:transparent;color:#2b1a04;border:1.5px solid #2b1a04}
.gl.u-prime .bf .gb{background:#2b1a04;color:#f1d58a}
.gl.u-prime .hero{background:linear-gradient(100deg,#241702 0%,#5e4209 55%,#c9a24a 130%)}
.gl.u-prime .hero h2 em,.gl.u-prime .cn{color:#9a6f10}
.gl.u-prime .hero h2 em{color:#f1d58a}
.gl.u-prime .ph2 i{border-color:#c9a24a}
.gl.u-prime .ctw{background:#f1e4c4}

.vd .ln{font-size:12px;gap:8px}.vd .ln b{min-width:0;overflow-wrap:anywhere;line-height:1.35}.vd .li{flex:0 0 20px}.vd .li svg{width:16px;height:16px}.vd .li.lw svg{width:18px;height:18px}

.vd .li.lw+b{font-size:17.4px;font-weight:600;letter-spacing:.2px}.vd .li.lw svg{width:22px;height:22px}.vd .li.lw{flex:0 0 24px}

GADCSS
);

/* Vendedores: o diretor define a unidade */
add_action('admin_init',function(){
  if(isset($_POST['gad_un'],$_POST['gad_uid'])&&current_user_can('manage_options')&&check_admin_referer('gad_un')){
    $un=sanitize_key($_POST['gad_un']); if(isset(gad_unidades()[$un])) update_user_meta((int)$_POST['gad_uid'],'gad_unidade',$un);
  }
});
add_action('add_meta_boxes',function(){ add_meta_box('gad_cod','Código do catálogo',function($p){ wp_nonce_field('gad_cod','_gc'); echo '<input style="width:100%" name="gad_codigo" value="'.esc_attr(get_post_meta($p->ID,'_gad_codigo',true)).'">'; },'ga_produto','side'); });
add_action('add_meta_boxes',function(){ add_meta_box('gad_est','Estoque',function($p){ wp_nonce_field('gad_est','_ge'); $on=get_post_meta($p->ID,'_gad_estoque',true)==='1'; $q=(int)get_post_meta($p->ID,'_gad_estoque_qtd',true);
  echo '<label style="font-weight:600"><input type="checkbox" name="gad_estoque" value="1" id="gad_est_ck"'.($on?' checked':'').'> Em estoque</label><p id="gad_est_q" style="margin:8px 0 0;'.($on?'':'display:none').'"><label>Quantidade<br><input type="number" min="0" name="gad_estoque_qtd" value="'.($q?:'').'" style="width:100%" placeholder="Ex.: 3"></label></p>';
  echo '<p style="margin:12px 0 0"><label>Preço por (R$)<br><input type="text" name="gad_preco" value="'.esc_attr(get_post_meta($p->ID,'_gad_preco',true)).'" style="width:100%" placeholder="Ex.: 2990.00"></label></p><p style="margin:8px 0 0"><label>Preço de (R$)<br><input type="text" name="gad_preco_de" value="'.esc_attr(get_post_meta($p->ID,'_gad_preco_de',true)).'" style="width:100%"></label></p><p style="margin:8px 0 0"><label>Obs. do preço<br><input type="text" name="gad_preco_obs" value="'.esc_attr(get_post_meta($p->ID,'_gad_preco_obs',true)).'" style="width:100%"></label></p>';
  echo '<p style="margin:12px 0 0"><label>Marca (só uso interno)<br><input type="text" name="gad_marca" value="'.esc_attr(get_post_meta($p->ID,'_gad_marca',true)).'" style="width:100%"></label></p>';
  echo '<script>(function(){var c=document.getElementById("gad_est_ck"),q=document.getElementById("gad_est_q");if(c)c.onchange=function(){q.style.display=c.checked?"":"none";if(c.checked)q.querySelector("input").focus()}})()</script>'; },'ga_produto','side','high'); });
add_action('save_post_ga_produto',function($id){ if(isset($_POST['_ge'])&&wp_verify_nonce($_POST['_ge'],'gad_est')&&current_user_can('edit_post',$id)){ $on=!empty($_POST['gad_estoque']); update_post_meta($id,'_gad_estoque',$on?'1':'0'); update_post_meta($id,'_gad_estoque_qtd',$on?max(0,(int)($_POST['gad_estoque_qtd']??0)):0); foreach(array('gad_preco','gad_preco_de','gad_preco_obs') as $k) if(isset($_POST[$k])) update_post_meta($id,'_'.$k,sanitize_text_field(wp_unslash($_POST[$k]))); if(isset($_POST['gad_marca'])) update_post_meta($id,'_gad_marca',sanitize_text_field(wp_unslash($_POST['gad_marca']))); } });
add_action('save_post_ga_produto',function($id){ if(isset($_POST['gad_codigo'])&&wp_verify_nonce($_POST['_gc']??'','gad_cod')&&current_user_can('edit_post',$id)) update_post_meta($id,'_gad_codigo',sanitize_text_field($_POST['gad_codigo'])); });

/* ---------- Importar PDF no navegador (pdf.js) ---------- */
add_action('wp_ajax_gad_up',function(){
  if(!current_user_can('manage_options')||!check_ajax_referer('gad_up','n',false)) wp_send_json_error('sem permissão');
  if(empty($_FILES['img']['tmp_name'])) wp_send_json_error('sem imagem');
  $dest=get_temp_dir().'gadu_'.wp_generate_password(8,false).'.jpg'; move_uploaded_file($_FILES['img']['tmp_name'],$dest);
  $nome=sanitize_text_field($_POST['nome']??'Produto'); $cat=sanitize_text_field($_POST['cat']??'Outros'); $cod=sanitize_text_field($_POST['cod']??'');
  if(!term_exists($cat,'ga_categoria')) wp_insert_term($cat,'ga_categoria');
  $id=gad_cria_produto($nome,$cat,$dest,$cod); @unlink($dest);
  $id?wp_send_json_success($id):wp_send_json_error('já existe ou falhou');
});
add_action('admin_menu',function(){ add_submenu_page('edit.php?post_type=ga_produto','Importar PDF','Importar PDF','manage_options','gad-pdf','gad_tela_pdf'); });
function gad_tela_pdf(){
  $cats=array_keys(gad_cats()); $cats[]='Outros';
  $kw=array(); foreach(gad_cats() as $c=>$k) $kw[$c]=$k;
  ?>
  <div class="wrap"><h1>Importar PDF</h1>
  <p>O PDF é lido <b>no seu navegador</b> (não precisa de nada no servidor). Escolha o arquivo, confira nome/categoria/código de cada página, desmarque as que não são produto e clique em Importar.</p>
  <p><input type="file" id="gpf" accept="application/pdf"> <span id="gps"></span></p>
  <p id="gpb" style="display:none"><label><input type="checkbox" id="gpt" checked> Marcar todas</label> &nbsp; Categoria para todas: <select id="gpa"><option value="">—</option><?php foreach($cats as $c) echo '<option>'.esc_html($c).'</option>'; ?></select> <button class="button button-primary" id="gpi">Importar selecionadas</button></p>
  <div id="gpg" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px"></div>
  </div>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script>
  (function(){
    var CATS=<?php echo wp_json_encode($cats); ?>,KW=<?php echo wp_json_encode($kw); ?>,N='<?php echo esc_js(wp_create_nonce('gad_up')); ?>',AJ='<?php echo esc_js(admin_url('admin-ajax.php')); ?>';
    pdfjsLib.GlobalWorkerOptions.workerSrc='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    var itens=[],g=document.getElementById('gpg'),st=document.getElementById('gps');
    function cls(t){t=t.toLowerCase();for(var c in KW){for(var i=0;i<KW[c].length;i++){if(t.indexOf(KW[c][i])>-1)return c}}return 'Outros'}
    function nome(t){var m=t.replace(/\s+/g,' ').trim();return m.substr(0,40)||'Produto'}
    function cod(t){var m=t.match(/(?:c[óo]d(?:igo)?\.?|ref\.?)\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-\.\/]{2,})/i);return m?m[1]:''}
    document.getElementById('gpf').onchange=async function(e){
      var f=e.target.files[0];if(!f)return;g.innerHTML='';itens=[];
      var pdf=await pdfjsLib.getDocument({data:await f.arrayBuffer()}).promise;
      for(var p=1;p<=pdf.numPages;p++){
        st.textContent='Lendo página '+p+' de '+pdf.numPages+'…';
        var pg=await pdf.getPage(p),v0=pg.getViewport({scale:1}),sc=Math.min(1.6,1000/v0.width),v=pg.getViewport({scale:sc});
        var cv=document.createElement('canvas');cv.width=v.width;cv.height=v.height;
        await pg.render({canvasContext:cv.getContext('2d'),viewport:v}).promise;
        var tc=await pg.getTextContent(),tx=tc.items.map(function(i){return i.str}).join(' ');
        var blob=await new Promise(function(r){cv.toBlob(r,'image/jpeg',0.8)});
        var it={blob:blob,url:URL.createObjectURL(blob),nome:nome(tx)||('Produto página '+p),cat:cls(tx),cod:cod(tx),on:true};
        itens.push(it);
        var d=document.createElement('div');d.style.cssText='border:1px solid #ccd;padding:6px;background:#fff';
        d.innerHTML='<label><input type="checkbox" checked> pág. '+p+'</label><img src="'+it.url+'" style="width:100%;display:block;margin:4px 0"><input class="n" style="width:100%" value="'+it.nome.replace(/"/g,'&quot;')+'"><input class="k" style="width:100%;margin-top:3px" placeholder="Código" value="'+it.cod+'"><select class="c" style="width:100%;margin-top:3px">'+CATS.map(function(c){return '<option'+(c===it.cat?' selected':'')+'>'+c+'</option>'}).join('')+'</select>';
        d.querySelector('input[type=checkbox]').onchange=function(ev){it.on=ev.target.checked};
        d.querySelector('.n').oninput=function(ev){it.nome=ev.target.value};
        d.querySelector('.k').oninput=function(ev){it.cod=ev.target.value};
        d.querySelector('.c').onchange=function(ev){it.cat=ev.target.value};
        it.el=d;g.appendChild(d);
      }
      st.textContent=pdf.numPages+' páginas lidas.';document.getElementById('gpb').style.display='block';
    };
    document.getElementById('gpt').onchange=function(e){itens.forEach(function(i){i.on=e.target.checked;i.el.querySelector('input[type=checkbox]').checked=e.target.checked})};
    document.getElementById('gpa').onchange=function(e){if(!e.target.value)return;itens.forEach(function(i){i.cat=e.target.value;i.el.querySelector('.c').value=e.target.value})};
    document.getElementById('gpi').onclick=async function(){
      var b=this;b.disabled=true;var ok=0,fail=0,tot=itens.filter(function(i){return i.on}).length,n=0;
      for(var i=0;i<itens.length;i++){var it=itens[i];if(!it.on)continue;n++;
        st.textContent='Enviando '+n+' de '+tot+'…';
        var fd=new FormData();fd.append('action','gad_up');fd.append('n',N);fd.append('nome',it.nome);fd.append('cat',it.cat);fd.append('cod',it.cod);fd.append('img',it.blob,'p.jpg');
        try{var r=await (await fetch(AJ,{method:'POST',body:fd,credentials:'same-origin'})).json();r.success?ok++:fail++;if(r.success){it.el.style.opacity=.35;it.on=false}}catch(x){fail++}
      }
      st.textContent=ok+' produtos criados'+(fail?', '+fail+' falharam ou já existiam':'')+'.';b.disabled=false;
    };
  })();
  </script>
  <?php
}

/* ---------- Painel do Diretor (admin) ---------- */
add_action('admin_menu',function(){
  add_menu_page('Painel do Diretor','Alta Linha','manage_options','gad-diretor','gad_tela_diretor','dashicons-store',3);
  add_submenu_page('gad-diretor','Dashboard','Dashboard','manage_options','gad-diretor','gad_tela_diretor');
  add_submenu_page('gad-diretor','Catálogo central','Catálogo central','manage_options','edit.php?post_type=ga_produto');
  add_submenu_page('gad-diretor','Categorias','Categorias','manage_options','edit-tags.php?taxonomy=ga_categoria&post_type=ga_produto');
  add_submenu_page('gad-diretor','Vendedores','Vendedores','manage_options','gad-vendedores','gad_tela_vendedores');
  add_submenu_page('gad-diretor','Importar catálogo','Importar catálogo','manage_options','gad-importar','gad_tela_importar');
  add_submenu_page('gad-diretor','Importar PDF','Importar PDF','manage_options','gad-pdf','gad_tela_pdf');
},5);
function gad_diretor_corpo($embed=false){
  $nl=function($u){ return count(array_filter((array)get_user_meta($u->ID,'gad_sel',true))); };
  $semdono=array(array('key'=>'_gad_dono','compare'=>'NOT EXISTS'));
  $ids=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>$semdono,'orderby'=>'date','order'=>'DESC'));
  $np=count($ids); $corte=strtotime('-14 days'); $nov=0; foreach($ids as $i) if(get_post_time('U',false,$i)>=$corte) $nov++;
  $cats=get_terms(array('taxonomy'=>'ga_categoria','hide_empty'=>true,'orderby'=>'count','order'=>'DESC')); $max=1; $cn=array();
  foreach($cats as $c){ $q=count(get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>$semdono,'tax_query'=>array(array('taxonomy'=>'ga_categoria','field'=>'term_id','terms'=>$c->term_id))))); if($q){ $cn[$c->name]=$q; $max=max($max,$q); } }
  arsort($cn);
  $baixo=0; $pu=array(); $vs=gad_vendedores(array('orderby'=>'registered','order'=>'DESC')); $lojas=0; $un_n=array('prime'=>0,'moveis'=>0); $pe_tot=0; $pe_ids=array(); $ev=array(); $hoje=date_i18n('Y-m-d'); $lim=date('Y-m-d',strtotime('+7 days',strtotime($hoje))); $ev7=0; $rows=''; $cat_tot=0; $cl=array();
  foreach($vs as $u){
    $n=$nl($u); if($n) $lojas++;
    $un=get_user_meta($u->ID,'gad_unidade',true); if(!isset(gad_unidades()[$un])) $un='prime'; $un_n[$un]++;
    $pe=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(array('key'=>'_gad_dono','value'=>$u->ID)))); $uni=0; foreach($pe as $p) $uni+=(int)get_post_meta($p,'_gad_qtd',true); $pe_tot+=$uni; $pe_ids=array_merge($pe_ids,$pe);
    $ag=0; $ag7=0; foreach(gad_agenda_get($u->ID) as $e){ if(in_array($e['st'],array('agendado','pendente'),true)&&$e['data']>=$hoje){ $ag++; if($e['data']<=$lim){ $ev7++; $ag7++; } $ev[]=array('u'=>$u->display_name)+$e; } }
    foreach($pe as $p){ if((int)get_post_meta($p,'_gad_qtd',true)<=1) $baixo++; }
    $au=(int)get_user_meta($u->ID,'ac_unidade_id',true); if(!isset($pu[$au])) $pu[$au]=array('v'=>0,'l'=>0,'lj'=>0,'pe'=>0,'ev'=>0); $pu[$au]['v']++; $pu[$au]['l']+=$n; $pu[$au]['lj']+=($n?1:0); $pu[$au]['pe']+=$uni; $pu[$au]['ev']+=$ag7;
    $cn_=(int)get_user_meta($u->ID,'gad_cat_n',true); $cat_tot+=$cn_; $lg_=get_user_meta($u->ID,'gad_cat_log',true); if(is_array($lg_)) foreach($lg_ as $g_) $cl[]=$g_+array('u'=>$u->display_name); $ult_=(is_array($lg_)&&$lg_)?end($lg_)['t']:0;
    $rows.='<tr><td><b>'.esc_html($u->display_name).'</b><br><small>'.esc_html($u->user_email).'</small></td><td>'.esc_html(gad_unidades()[$un]).'</td><td class="n">'.$n.'</td><td class="n">'.count($pe).' <small>('.$uni.' un.)</small></td><td class="n">'.$ag.'</td><td class="n">'.$cn_.($ult_?' <small>(últ. '.esc_html(date_i18n('d/m',$ult_)).')</small>':'').'</td><td>'.esc_html(mysql2date('d/m/Y',$u->user_registered)).'</td><td><a target="_blank" href="'.esc_url(gad_loja_url($u)).'">Ver loja</a></td></tr>';
  }
  usort($ev,function($x,$y){ return strcmp($x['data'].$x['hora'],$y['data'].$y['hora']); });
  $k=function($t,$v,$sub='',$dk=false){ return '<div class="k'.($dk?' d':'').'"><b>'.$v.'</b><span>'.$t.'</span>'.($sub?'<small>'.$sub.'</small>':'').'</div>'; };
  echo '<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet"><style>
.gdm{--r:#B71C22;--k:#141414;--m:#6b6560;--l:#e7e1d8;--bb:"Bebas Neue","Poppins",system-ui,sans-serif;max-width:1500px}
.gdm h1,.gdm h2,.gdm .k b,.gdm td.n,.gdm .ev .dt b{font-family:var(--bb);font-weight:400;letter-spacing:.03em}
.gdm h1{font-size:44px;line-height:1;margin:18px 0 4px;color:var(--k)}.gdm .sub{color:var(--m);margin:0 0 16px}
.gdm h2{font-size:28px;margin:0 0 12px;display:flex;align-items:center;gap:10px}.gdm h2:before{content:"";width:5px;height:24px;background:var(--r);border-radius:3px}
.gdm .ks{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px}
.gdm .k{background:rgba(20,20,20,.92);border:1px solid #2a2a2a;border-radius:14px;padding:16px 18px;position:relative;overflow:hidden;color:#fff}.gdm .k:before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--r)}
.gdm .k b{display:block;font-size:48px;line-height:1;color:#fff}.gdm .k span{display:block;margin-top:6px;color:#d9d4cb;font-size:12px;text-transform:uppercase;letter-spacing:.08em;font-weight:600}.gdm .k small{color:#d9d4cb}
.gdm .k.d{background:linear-gradient(135deg,#B71C22,#7a1015);border-color:#B71C22}.gdm .k.d b{color:#fff}.gdm .k.d span,.gdm .k.d small{color:#d9d4cb}
.gdm .acts{margin:16px 0;display:flex;flex-wrap:wrap;gap:8px}.gdm .acts a{display:inline-block;margin:0;padding:9px 16px;border-radius:99px;background:rgba(0,0,0,.45);color:#fff;border:1px solid rgba(255,255,255,.55);font:600 13px Poppins,Roboto,sans-serif;text-decoration:none}.gdm .acts a:hover{background:rgba(0,0,0,.7);color:#fff}.gdm .acts a.button-primary{background:#B71C22;border-color:#B71C22;color:#fff}
.gdm .g2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.4fr);gap:18px;align-items:start;margin-top:6px}@media(max-width:1100px){.gdm .g2{grid-template-columns:1fr}}
.gdm .bx{background:#fff;border:1px solid var(--l);border-radius:14px;padding:18px;min-width:0;overflow-x:auto}
.gdm .br{display:flex;align-items:center;gap:12px;margin:7px 0}.gdm .br span{flex:0 0 150px;font-family:var(--bb);font-size:21px;letter-spacing:.03em}.gdm .br .t{flex:1;height:14px;background:#f1ece4;border-radius:99px;overflow:hidden}.gdm .br .t i{display:block;height:100%;background:linear-gradient(90deg,#B71C22,#d4141b);border-radius:99px}.gdm .br em{flex:0 0 40px;text-align:right;font-style:normal;font-weight:700}
.gdm table{width:100%;border-collapse:collapse}.gdm th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--m);padding:8px;border-bottom:2px solid var(--l)}.gdm td{padding:10px 8px;border-bottom:1px solid var(--l);vertical-align:middle}.gdm td.n{font-size:26px;text-align:center}.gdm td small{color:var(--m)}
.gdm .ev{display:flex;gap:12px;padding:10px 0;border-top:1px solid var(--l);align-items:center}.gdm .ev:first-of-type{border-top:0}.gdm .ev .dt{flex:0 0 54px;text-align:center;background:var(--k);color:#fff;border-radius:10px;padding:6px 0}.gdm .ev .dt b{display:block;font-size:26px;line-height:1}.gdm .ev .dt span{font-size:10px;text-transform:uppercase;letter-spacing:.1em}
.gdm h2 small{font-family:"Poppins",sans-serif;font-size:14px;color:var(--m);letter-spacing:0;font-weight:400}.gdm h2:before{display:none}
.gdm .ic{width:34px;height:34px;border-radius:9px;background:var(--r);display:inline-flex;align-items:center;justify-content:center;flex:0 0 34px}
.gdm .lead{color:var(--m);margin:-4px 0 12px}
.gdm .pl{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px}.gdm .pl div{border-radius:12px;padding:12px 14px}.gdm .pl b{display:block;font-family:var(--bb);font-weight:400;font-size:34px;line-height:1}.gdm .pl span{font-size:13px}
.gdm .pl .gr{background:#e4f5ea}.gdm .pl .am{background:#fdf0cf}.gdm .pl .vm{background:#fde4e4}
.gdm th{background:#f1ede6;color:var(--k);font-size:13px;text-transform:none;letter-spacing:0;font-weight:700}
.gdm .mt{position:relative;height:20px;background:#eee8df;border-radius:99px;overflow:hidden;min-width:90px}.gdm .mt i{position:absolute;left:0;top:0;bottom:0;background:#e0a94a}.gdm .mt span{position:relative;display:block;text-align:center;font-size:12px;font-weight:700;line-height:20px}
.gdm .nv{display:flex;gap:12px;overflow-x:auto;padding-bottom:8px}.gdm .nv figure{flex:0 0 130px;margin:0;font-size:12px;background:#fff;border:1px solid var(--l);border-radius:12px;padding:8px}.gdm .nv img{width:100%;aspect-ratio:1;object-fit:contain;border-radius:8px}.gdm .nv figcaption{margin-top:6px;font-weight:600}
.gdm details.dcat>summary{list-style:none;cursor:pointer}.gdm details.dcat>summary::-webkit-details-marker{display:none}.gdm details.dcat>summary .br{padding:2px 0}.gdm details.dcat[open]>summary .br span{color:var(--r)}.gdm .dg{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin:6px 0 14px}.gdm .dg figure{position:relative;margin:0;font-size:12px;background:#fff;border:1px solid var(--l);border-radius:12px;padding:8px}.gdm .dg img{width:100%;aspect-ratio:1;object-fit:contain;border-radius:8px}.gdm .dg figcaption{margin-top:6px;font-weight:600}.gdm .dg .gd-e{position:absolute;top:10px;right:10px;background:#0a7d3b;color:#fff;border-radius:99px;font-size:10px;font-weight:700;padding:2px 8px}
</style><div class="gdm'.($embed?'':' wrap').'">'.($embed?'':'<h1>Painel do Diretor · Alta Linha</h1>').'<p class="sub" style="'.($embed?'font-size:15px;margin-top:0':'').'">Visão geral do catálogo de decoração, das lojas dos vendedores e da agenda.</p>';
  echo '<div class="ks">'.$k('Produtos no catálogo',$np,'',true).$k('Categorias',count($cn)).$k('Novidades (14 dias)',$nov).$k('Vendedores',count($vs),'Prime '.$un_n['prime'].' · Móveis '.$un_n['moveis']).$k('Lojas ativas',$lojas,'com produtos selecionados').$k('Pronta entrega',count(array_unique(array_merge($pe_ids,get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_key'=>'_gad_estoque','meta_value'=>'1'))))),'produtos nos showrooms + matriz').$k('Compromissos',$ev7,'nos próximos 7 dias',true).'</div>';
  if(current_user_can('manage_options')) echo '<p class="acts"><a class="button button-primary" href="'.esc_url(admin_url('edit.php?post_type=ga_produto&page=gad-importar')).'">Importar catálogo</a> <a class="button" href="'.esc_url(admin_url('edit.php?post_type=ga_produto&page=gad-pdf')).'">Importar PDF</a> <a class="button" href="'.esc_url(admin_url('post-new.php?post_type=ga_produto')).'">Novo produto</a> <a class="button" href="'.esc_url(admin_url('edit.php?post_type=ga_produto')).'">Gerenciar produtos</a> <a class="button" href="'.esc_url(admin_url('edit.php?post_type=ga_produto&page=gad-vendedores')).'">Vendedores</a></p>';
  $ic=function($p){ return '<span class="ic"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$p.'</svg></span>'; };
  $I_bar='<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'; $I_ppl='<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 5a3 3 0 010 6M21 20c0-2.4-1.3-4.4-3.2-5.4"/>'; $I_st='<path d="M3 9l2-5h14l2 5M4 9v11h16V9M9 20v-6h6v6"/>'; $I_cal='<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>'; $I_img='<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/>';
  $sem=count($vs)-$lojas;
  gad_estoque_box();
  echo '<div class="g2"><div class="bx"><h2>'.$ic($I_bar).'Produtos por categoria <small>('.count($cn).' categorias)</small></h2>';
  $pron=array_values(array_unique(array_merge((array)$pe_ids,get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_key'=>'_gad_estoque','meta_value'=>'1')))));
  if($pron){ usort($pron,function($a,$b){ return strcasecmp(get_the_title($a),get_the_title($b)); });
    echo '<details class="dcat"><summary><div class="br"><span>Pronta entrega</span><div class="t"><i style="width:100%;background:linear-gradient(90deg,#0a7d3b,#16a34a)"></i></div><em>'.count($pron).'</em></div></summary><div class="dg">';
    foreach($pron as $pid){ $im=get_the_post_thumbnail_url($pid,'thumbnail'); $ed=current_user_can('manage_options')?get_edit_post_link($pid,'raw'):''; $dn=(int)get_post_meta($pid,'_gad_dono',true); $dq=(int)get_post_meta($pid,'_gad_qtd',true);
      echo '<figure>'.($im?'<img loading="lazy" src="'.esc_url($im).'" alt="">':'').($dn?'<span class="gd-e">SHOWROOM'.($dq?' · '.$dq.' un.':'').'</span>':gad_selo_est($pid)).'<figcaption>'.($ed?'<a href="'.esc_url($ed).'" target="_blank" style="color:inherit;text-decoration:none">':'').esc_html(get_the_title($pid)).($ed?'</a>':'').'</figcaption>'.gad_preco_html($pid).'</figure>'; }
    echo '</div></details>'; }
  foreach($cn as $nm=>$q){
    echo '<details class="dcat"><summary><div class="br"><span>'.esc_html($nm).'</span><div class="t"><i style="width:'.round($q/$max*100).'%"></i></div><em>'.$q.'</em></div></summary><div class="dg">';
    $pp=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC','meta_query'=>$semdono,'tax_query'=>array(array('taxonomy'=>'ga_categoria','field'=>'name','terms'=>$nm))));
    foreach($pp as $pid){ $im=get_the_post_thumbnail_url($pid,'thumbnail'); $ed=current_user_can('manage_options')?get_edit_post_link($pid,'raw'):'';
      echo '<figure>'.($im?'<img loading="lazy" src="'.esc_url($im).'" alt="">':'').gad_selo_est($pid).'<figcaption>'.($ed?'<a href="'.esc_url($ed).'" target="_blank" style="color:inherit;text-decoration:none">':'').esc_html(get_the_title($pid)).($ed?'</a>':'').'</figcaption>'.gad_preco_html($pid).'</figure>'; }
    echo '</div></details>'; }
  echo '</div><div class="bx"><h2>'.$ic($I_ppl).'Gestão de vendedores <small>(Decoração)</small></h2><p class="lead">Acompanhe as lojas online e o showroom de cada vendedor.</p>';
  echo '<div class="pl"><div class="gr"><b>'.$lojas.'</b><span>Lojas ativas</span></div><div class="am"><b>'.max(0,$sem).'</b><span>Sem produtos na loja</span></div><div class="vm"><b>'.$baixo.'</b><span>Pronta entrega acabando</span></div></div><div class="pl" style="grid-template-columns:1fr"><div style="background:#fff1ea"><b>'.$cat_tot.'</b><span>Catálogos em PDF gerados pelos vendedores</span></div></div>';
  echo '<table><tr><th>Vendedor</th><th>Unidade</th><th>Na loja</th><th>Pronta entrega</th><th>Agenda</th><th>Catálogos</th><th>Cadastro</th><th>Loja</th></tr>'.($rows?:'<tr><td colspan="8">Nenhum vendedor ainda.</td></tr>').'</table>'.gad_cat_log_html($cl).'</div></div>';
  /* Desempenho por loja (unidades da Alta Conexão) */
  $un=array(); if(class_exists('AC_Installer')&&method_exists('AC_Installer','unidades')){ foreach(AC_Installer::unidades() as $x) $un[(int)$x->id]=$x->nome; }
  $tr=''; foreach($un as $id=>$nm){ $d=$pu[$id]??array('v'=>0,'l'=>0,'lj'=>0,'pe'=>0,'ev'=>0); $pc=$d['v']?round($d['lj']/$d['v']*100):0;
    $tr.='<tr><td><b>'.esc_html($nm).'</b></td><td>'.$d['v'].'</td><td>'.$d['l'].'</td><td>'.$d['pe'].'</td><td>'.$d['ev'].'</td><td><div class="mt"><i style="width:'.$pc.'%"></i><span>'.$pc.'%</span></div></td></tr>'; }
  if(isset($pu[0])){ $d=$pu[0]; $tr.='<tr><td><b>Sem unidade</b></td><td>'.$d['v'].'</td><td>'.$d['l'].'</td><td>'.$d['pe'].'</td><td>'.$d['ev'].'</td><td>—</td></tr>'; }
  echo '<div class="g2" style="margin-top:18px"><div class="bx"><h2>'.$ic($I_st).'Desempenho por loja <small>('.count($un).' unidades)</small></h2><table><tr><th>Unidade</th><th>Vendedores</th><th>Na loja</th><th>Pronta entrega (un.)</th><th>Compromissos 7d</th><th>Lojas ativas</th></tr>'.($tr?:'<tr><td colspan="6">Sem unidades.</td></tr>').'</table></div>';
  echo '<div class="bx"><h2>'.$ic($I_cal).'Agenda geral <small>(próximos)</small></h2>';
  if($ev){ foreach(array_slice($ev,0,6) as $e){ $ts=strtotime($e['data']); echo '<div class="ev"><div class="dt"><b>'.esc_html(date_i18n('d',$ts)).'</b><span>'.esc_html(date_i18n('M',$ts)).'</span></div><div><b>'.esc_html($e['cli']).'</b> <small>· '.esc_html($e['tipo']).'</small><br><small>'.($e['hora']?esc_html($e['hora']).' · ':'').'com '.esc_html($e['u']).'</small></div></div>'; } } else echo '<p style="color:var(--m)">Nenhum compromisso marcado pelos vendedores.</p>';
  echo '</div></div><div class="bx" style="margin-top:18px"><h2>'.$ic($I_img).'Novidades no catálogo</h2><div class="nv">';
  foreach(array_slice($ids,0,14) as $i){ $im=get_the_post_thumbnail_url($i,'thumbnail'); echo '<figure>'.($im?'<img loading="lazy" src="'.esc_url($im).'" alt="">':'').'<figcaption>'.esc_html(get_the_title($i)).'</figcaption></figure>'; }
  echo '</div></div>'; echo '</div>';
}
function gad_marcas_aplicar(){
  if(get_option('gad_marcas_v')==='1') return; $f=__DIR__.'/marcas.csv'; if(!is_readable($f)) return;
  $mc=array(); $mt=array(); $h=fopen($f,'r'); fgetcsv($h,0,';');
  while(($l=fgetcsv($h,0,';'))!==false){ if(count($l)<3) continue; $c=mb_strtolower(trim($l[0])); $n=mb_strtolower(trim($l[1])); $mc[$c.'|'.$n]=$l[2]; $mt[$n][$l[2]]=1; }
  fclose($h);
  foreach(get_posts(array('post_type'=>'ga_produto','post_status'=>'any','numberposts'=>-1,'fields'=>'ids')) as $id){
    if(get_post_meta($id,'_gad_marca',true)!=='') continue;
    $n=mb_strtolower(trim(get_the_title($id))); $t=get_the_terms($id,'ga_categoria'); $c=($t&&!is_wp_error($t))?mb_strtolower($t[0]->name):'';
    $m=isset($mc[$c.'|'.$n])?$mc[$c.'|'.$n]:((isset($mt[$n])&&count($mt[$n])===1)?key($mt[$n]):'');
    if($m!=='') update_post_meta($id,'_gad_marca',$m);
  }
  update_option('gad_marcas_v','1');
}
add_action('wp_ajax_gad_marca_set',function(){
  check_ajax_referer('gad_est_a','n'); if(!gad_estoque_pode()) wp_send_json_error('Sem permissão.');
  $id=(int)($_POST['id']??0); if(!$id||get_post_type($id)!=='ga_produto') wp_send_json_error('Produto inválido.');
  update_post_meta($id,'_gad_marca',sanitize_text_field(wp_unslash($_POST['m']??''))); wp_send_json_success();
});
function gad_selo_est($id){ if(get_post_meta($id,'_gad_estoque',true)!=='1') return ''; $q=(int)get_post_meta($id,'_gad_estoque_qtd',true); return '<span class="gd-e">EM ESTOQUE'.($q?' · '.$q.' un.':'').'</span>'; }
function gad_natal_aplicar(){
  if(get_option('gad_natal_v')==='1') return; $f=__DIR__.'/ofertas-natal.csv'; if(!is_readable($f)) return;
  $h=fopen($f,'r'); fgetcsv($h,0,';');
  while(($l=fgetcsv($h,0,';'))!==false){ if(count($l)<4) continue; $id=(int)$l[0]; if(!$id||get_post_type($id)!=='ga_produto') continue;
    update_post_meta($id,'_gad_preco',$l[1]); update_post_meta($id,'_gad_preco_de',$l[2]); update_post_meta($id,'_gad_preco_obs',$l[3]);
    if(get_post_meta($id,'_gad_estoque',true)!=='1'||!(int)get_post_meta($id,'_gad_estoque_qtd',true)){ update_post_meta($id,'_gad_estoque','1'); update_post_meta($id,'_gad_estoque_qtd',2); }
  }
  fclose($h); update_option('gad_natal_v','1');
}
function gad_natal2_aplicar(){
  $f=__DIR__.'/ofertas-natal-novos.csv'; if(!is_readable($f)) return; $ok=get_option('gad_natal2_ok',array()); if(!is_array($ok)) $ok=array(); $mud=false;
  $h=fopen($f,'r'); fgetcsv($h,0,';');
  while(($l=fgetcsv($h,0,';'))!==false){ if(count($l)<5) continue; $k=md5($l[0].'|'.$l[1]); if(isset($ok[$k])) continue;
    $ex=get_posts(array('post_type'=>'ga_produto','title'=>$l[1],'numberposts'=>1,'fields'=>'ids','tax_query'=>array(array('taxonomy'=>'ga_categoria','field'=>'name','terms'=>$l[0])))); if(!$ex) continue; $id=$ex[0];
    update_post_meta($id,'_gad_preco',$l[2]); update_post_meta($id,'_gad_preco_de',$l[3]); update_post_meta($id,'_gad_preco_obs',$l[4]);
    update_post_meta($id,'_gad_estoque','1'); update_post_meta($id,'_gad_estoque_qtd',2); $ok[$k]=1; $mud=true;
  }
  fclose($h); if($mud) update_option('gad_natal2_ok',$ok);
}
function gad_preco_html($id){ $v=get_post_meta($id,'_gad_preco',true); if($v==='') return ''; $d=get_post_meta($id,'_gad_preco_de',true);
  return '<p class="gl-pv" style="margin:2px 0 8px;font-size:13px;color:#6b6560">'.($d!==''?'<s>de '.esc_html(gad_brl($d)).'</s> ':'').'<b style="display:block;font-size:18px;color:#0a7d3b">por '.esc_html(gad_brl($v)).'</b></p>'; }
function gad_brl($v){ return 'R$ '.number_format((float)$v,2,',','.'); }
function gad_estoque_pode(){ return current_user_can('ac_ver_tudo')||current_user_can('manage_options'); }
add_action('wp_ajax_gad_estoque_set',function(){
  check_ajax_referer('gad_est_a','n'); if(!gad_estoque_pode()) wp_send_json_error('Sem permissão.');
  $id=(int)($_POST['id']??0); if(!$id||get_post_type($id)!=='ga_produto') wp_send_json_error('Produto inválido.');
  $on=!empty($_POST['on']); update_post_meta($id,'_gad_estoque',$on?'1':'0'); update_post_meta($id,'_gad_estoque_qtd',$on?max(0,(int)($_POST['q']??0)):0);
  wp_send_json_success(array('on'=>$on?1:0,'q'=>$on?max(0,(int)($_POST['q']??0)):0));
});
function gad_estoque_box(){
  $ids=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC','meta_query'=>array(array('key'=>'_gad_dono','compare'=>'NOT EXISTS'))));
  gad_marcas_aplicar(); gad_natal_aplicar(); gad_natal2_aplicar(); $cats=array(); $rows=''; $tot=0; $marcas=array();
  foreach($ids as $id){ $t=get_the_terms($id,'ga_categoria'); $cn=($t&&!is_wp_error($t))?$t[0]->name:'Outros'; $cats[$cn]=1; $mk=(string)get_post_meta($id,'_gad_marca',true); if($mk!=='') $marcas[$mk]=1; $on=get_post_meta($id,'_gad_estoque',true)==='1'; $q=(int)get_post_meta($id,'_gad_estoque_qtd',true); if($on) $tot++;
    $rows.='<tr data-id="'.$id.'" data-t="'.esc_attr(mb_strtolower(get_the_title($id).' '.get_post_meta($id,'_gad_codigo',true))).'" data-c="'.esc_attr($cn).'" data-m="'.esc_attr($mk).'" data-e="'.($on?1:0).'"><td>'.esc_html(get_the_title($id)).'</td><td>'.esc_html($cn).'</td><td style="white-space:nowrap" title="'.esc_attr(get_post_meta($id,'_gad_preco_obs',true)).'">'.(get_post_meta($id,'_gad_preco',true)!==''?'<b>'.esc_html(gad_brl(get_post_meta($id,'_gad_preco',true))).'</b>'.(get_post_meta($id,'_gad_preco_de',true)!==''?'<br><s style="color:#888;font-size:11px">'.esc_html(gad_brl(get_post_meta($id,'_gad_preco_de',true))).'</s>':''):'<span style="color:#bbb">—</span>').'</td><td><input type="text" class="em" value="'.esc_attr($mk).'" placeholder="—" style="width:130px;border:1px solid #e7e1d8;border-radius:6px;padding:4px 6px"></td><td style="text-align:center"><input type="checkbox" class="ek"'.($on?' checked':'').'></td><td><input type="number" min="0" class="eq" value="'.($q?:'').'" placeholder="Qtd." style="width:90px;'.($on?'':'display:none').'"></td><td class="es" style="font-size:12px;color:#0a7d3b"></td></tr>'; }
  ksort($marcas); $om='<option value="">Todas as marcas</option>'; foreach(array_keys($marcas) as $m) $om.='<option>'.esc_html($m).'</option>';
  ksort($cats); $o='<option value="">Todas as categorias</option>'; foreach(array_keys($cats) as $c) $o.='<option>'.esc_html($c).'</option>';
  echo '<div class="bx gd-box" id="gad-est" style="margin-top:18px"><details><summary style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;list-style:none"><h2 style="margin:0">Estoque geral <small>(vale para todos os vendedores · <span id="est-n">'.$tot.'</span> em estoque)</small></h2><span style="font-weight:700;color:#B71C22;white-space:nowrap">Abrir / fechar ▾</span></summary><p class="lead" style="margin-top:12px">Marque “Em estoque” e informe a quantidade. A loja de cada vendedor passa a mostrar o selo na hora.</p>';
  echo '<div style="display:flex;gap:8px;flex-wrap:wrap;margin:10px 0"><input type="search" id="est-q" placeholder="Buscar produto ou código" style="flex:1;min-width:200px;padding:8px 10px;border:1px solid #ddd;border-radius:8px"><select id="est-c" style="padding:8px;border:1px solid #ddd;border-radius:8px">'.$o.'</select><select id="est-m" style="padding:8px;border:1px solid #ddd;border-radius:8px">'.$om.'</select><label style="display:flex;align-items:center;gap:6px"><input type="checkbox" id="est-s"> Só em estoque</label></div>';
  echo '<div style="max-height:520px;overflow:auto;border:1px solid #eee;border-radius:10px"><table style="width:100%"><thead><tr><th style="text-align:left">Produto</th><th style="text-align:left">Categoria</th><th style="text-align:left">Preço</th><th style="text-align:left">Marca</th><th>Em estoque</th><th style="text-align:left">Quantidade</th><th></th></tr></thead><tbody id="est-b">'.$rows.'</tbody></table></div><p id="est-v" style="font-size:12px;color:#666"></p></details></div>';
  $cfg=wp_json_encode(array('ajax'=>admin_url('admin-ajax.php'),'n'=>wp_create_nonce('gad_est_a')));
  echo '<script>(function(){var C='.$cfg.',b=document.getElementById("est-b");if(!b)return;var q=document.getElementById("est-q"),c=document.getElementById("est-c"),so=document.getElementById("est-s"),mm=document.getElementById("est-m"),v=document.getElementById("est-v"),nn=document.getElementById("est-n");
function f(){var t=q.value.toLowerCase(),k=c.value,s=so.checked,n=0,tr=b.rows;for(var i=0;i<tr.length;i++){var r=tr[i],ok=(!t||r.dataset.t.indexOf(t)>-1)&&(!k||r.dataset.c===k)&&(!mm.value||r.dataset.m===mm.value)&&(!s||r.dataset.e==="1");r.style.display=ok?"":"none";if(ok)n++}v.textContent=n+" produto(s) na lista"}
q.oninput=f;c.onchange=f;mm.onchange=f;so.onchange=f;f();
function save(r){var on=r.querySelector(".ek").checked,qi=r.querySelector(".eq"),st=r.querySelector(".es");qi.style.display=on?"":"none";var fd=new FormData();fd.append("action","gad_estoque_set");fd.append("n",C.n);fd.append("id",r.dataset.id);if(on)fd.append("on","1");fd.append("q",qi.value||0);st.textContent="Salvando…";fetch(C.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(j){if(j&&j.success){r.dataset.e=j.data.on?"1":"0";st.textContent="Salvo ✓";nn.textContent=b.querySelectorAll(\'tr[data-e="1"]\').length;setTimeout(function(){st.textContent=""},1500)}else{st.style.color="#b71c22";st.textContent=(j&&j.data)||"Erro"}}).catch(function(){st.style.color="#b71c22";st.textContent="Falha"})}
b.addEventListener("change",function(e){var r=e.target.closest("tr");if(!r)return;if(e.target.classList.contains("em")){var fm=new FormData();fm.append("action","gad_marca_set");fm.append("n",C.n);fm.append("id",r.dataset.id);fm.append("m",e.target.value);r.dataset.m=e.target.value.trim();fetch(C.ajax,{method:"POST",body:fm,credentials:"same-origin"});return}if(e.target.classList.contains("ek")){var qi=r.querySelector(".eq");qi.style.display=e.target.checked?"":"none";if(e.target.checked&&!qi.value){qi.focus();return}save(r)}else if(e.target.classList.contains("eq")){if(r.querySelector(".ek").checked)save(r)}})})()</script>';
}
function gad_diretor_html(){ ob_start(); gad_diretor_corpo(true); return ob_get_clean(); }
function gad_tela_diretor(){
  $u=class_exists('AC_Acesso')?add_query_arg('aba','decoracao',AC_Acesso::url_painel()):home_url('/painel/');
  echo '<div class="wrap"><h1>Catálogo de Decoração</h1><div style="background:#fff;border:1px solid #eadfd3;border-radius:12px;padding:18px;max-width:760px"><p style="font-size:15px">O <b>painel do diretor</b> da decoração agora fica dentro do painel da Alta Conexão, na aba <b>Decoração</b>, com produtos por categoria, vendedores e lojas, pronta entrega e agenda geral.</p><p><a class="button button-primary" href="'.esc_url($u).'">Abrir painel do diretor</a></p></div>';
  echo '<p style="margin-top:16px"><a class="button" href="'.esc_url(admin_url('edit.php?post_type=ga_produto&page=gad-importar')).'">Importar catálogo</a> <a class="button" href="'.esc_url(admin_url('edit.php?post_type=ga_produto&page=gad-pdf')).'">Importar PDF</a> <a class="button" href="'.esc_url(admin_url('post-new.php?post_type=ga_produto')).'">Novo produto</a> <a class="button" href="'.esc_url(admin_url('edit.php?post_type=ga_produto')).'">Gerenciar produtos</a> <a class="button" href="'.esc_url(admin_url('edit.php?post_type=ga_produto&page=gad-vendedores')).'">Vendedores</a></p></div>';
}

/* ---------- Preenchimento único: loja do Vasco Barisão ---------- */
add_action('init',function(){
  if(get_option('gad_seed_vasco')) return; $u=get_user_by('login','vascobarisao'); if(!$u) return;
  update_option('gad_seed_vasco',1);
  $m=array('gad_unidade'=>'prime','gad_cargo'=>'Vendedor Decoração','gad_whats'=>'(15) 99630-3300','gad_loja'=>'Vasco Barisão · Além Ponte','gad_cidade'=>'Sorocaba - SP · CEP 18013-120','gad_end'=>'Av. São Paulo, 1016 · Além Ponte');
  foreach($m as $k=>$v) update_user_meta($u->ID,$k,$v);
  $ids=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids')); update_user_meta($u->ID,'gad_sel',array_map('intval',$ids));
  $f=plugin_dir_path(__FILE__).'vasco.jpg';
  if(file_exists($f)){ require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/media.php';
    $tmp=wp_tempnam('vasco.jpg'); copy($f,$tmp); $id=media_handle_sideload(array('name'=>'vasco-barisao.jpg','tmp_name'=>$tmp),0); if(!is_wp_error($id)) update_user_meta($u->ID,'gad_foto',$id); }
},20);

/* Ajuste único do endereço do Vasco: "Além Ponte - Sorocaba" na mesma linha */
add_action('init',function(){
  if(get_option('gad_seed_vasco2')) return; $u=get_user_by('login','vascobarisao'); if(!$u) return;
  update_option('gad_seed_vasco2',1);
  update_user_meta($u->ID,'gad_end','Av. São Paulo, 1016');
  update_user_meta($u->ID,'gad_cidade','Além Ponte - Sorocaba - SP');
},21);

/* Ajuste único: e-mail público do Vasco no cartão */
add_action('init',function(){
  if(get_option('gad_seed_vasco3')) return; $u=get_user_by('login','vascobarisao'); if(!$u) return;
  update_option('gad_seed_vasco3',1);
  update_user_meta($u->ID,'gad_email','vascobarisao@grupoaltalinha.com.br');
},22);

/* Varredura: fotos já importadas com título 'produto-123' passam a ter o nome do produto (título e texto alternativo) */
add_action('admin_init',function(){
  if(!current_user_can('manage_options')) return;
  global $wpdb;
  $r=$wpdb->get_results("SELECT a.ID aid, p.post_title nome FROM {$wpdb->posts} a JOIN {$wpdb->posts} p ON p.ID=a.post_parent WHERE a.post_type='attachment' AND a.post_title LIKE 'produto-%' AND p.post_type='ga_produto' AND p.post_title NOT LIKE 'produto-%' LIMIT 300");
  foreach($r as $x){ wp_update_post(array('ID'=>$x->aid,'post_title'=>$x->nome)); update_post_meta($x->aid,'_wp_attachment_image_alt',$x->nome); }
});

/* Limpeza: apagar produtos sem foto (restos da importação antiga) */
function gad_sem_foto_ids(){
  return get_posts(array('post_type'=>'ga_produto','post_status'=>'any','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(array('key'=>'_thumbnail_id','compare'=>'NOT EXISTS'))));
}
add_action('admin_init',function(){
  if(!isset($_POST['gad_limpa_sf'])||!current_user_can('manage_options')||!check_admin_referer('gad_limpa_sf')) return;
  $n=0; foreach(gad_sem_foto_ids() as $id){ if(wp_delete_post($id,true)) $n++; }
  wp_safe_redirect(add_query_arg(array('page'=>'gad-diretor','gad_apagados'=>$n),admin_url('admin.php'))); exit;
});

/* ---------- Painel "Minha loja de decoração" para dentro do painel Alta Conexão (aba minha_loja) ---------- */
function gad_eh_vendedor_deco($u){ return $u && $u->exists() && (in_array('ga_vendedor',(array)$u->roles,true) || get_user_meta($u->ID,'gad_unidade',true)!==''); }
function gad_painel_vendedor($u,$parte='tudo'){
  $msg='';
  if(isset($_POST['gad_perfil'])&&wp_verify_nonce($_POST['_gp']??'','gad_perfil')){ gad_salva_perfil($u->ID); $msg='<div class="ac-msg ac-ok"><b>Perfil salvo.</b></div>'; }
  $sel=array_filter(array_map('intval',(array)get_user_meta($u->ID,'gad_sel',true)));
  $ncat=0; if($sel){ $c=array(); foreach($sel as $i){ $t=wp_get_post_terms($i,'ga_categoria'); if($t) $c[$t[0]->term_id]=1; } $ncat=count($c); }
  $msg.=gad_showroom_acoes($u);
  $url=gad_loja_url($u);
  $h=gad_dash_css().'<div class="ac-box gd" style="max-width:none">'.$msg;
  {
  $h.='<div class="ac-cards" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))"><div class="ac-card"><b>'.count($sel).'</b><span>Produtos na loja</span></div><div class="ac-card"><b>'.(int)$ncat.'</b><span>Categorias</span></div></div>';
  $h.='<div style="background:#fff8ec;border:1px solid #f0c987;border-radius:12px;padding:12px 16px;margin:0 0 14px"><b>Como colocar produtos na loja:</b> clique em “+ Escolher produtos da loja”, abra a categoria e toque em “+ Colocar na loja”. Produtos que você tem em estoque você cadastra aqui embaixo, em “Showroom · pronta entrega”.</div>';
  $h.='<p><b>Sua loja online:</b> <code>'.esc_html($url).'</code></p><p style="display:flex;gap:8px;flex-wrap:wrap">';
  $h.='<a class="ac-btn ac-peq" style="text-decoration:none" target="_blank" href="'.esc_url($url).'">Visualizar minha loja</a>';
  $h.='<a class="ac-btn ac-peq ac-sec" style="text-decoration:none" target="_blank" href="'.esc_url('https://wa.me/?text='.rawurlencode('Conheça minha loja de decoração: '.$url)).'">Compartilhar loja</a>';
  $h.='<a class="ac-btn ac-peq" style="text-decoration:none" href="'.esc_url(class_exists('AC_Acesso')?add_query_arg('aba','painel',AC_Acesso::url_painel()):home_url('/painel/')).'">+ Escolher produtos da loja</a>';
  $h.='<a class="ac-btn ac-peq ac-sec" style="text-decoration:none" href="'.esc_url(add_query_arg('aba','catalogo',class_exists('AC_Acesso')?AC_Acesso::url_painel():home_url('/painel/'))).'">📄 Criar catálogo em PDF</a></p>';
  $h.=gad_showroom_form($u);
  }
  return $h.'</div>';
}

/* Liga o Vasco ao Alta Conexão (uma vez): perfil Vendedor da loja, unidade Além Ponte, ativo. Continua listado como vendedor de decoração. */
add_action('init',function(){
  if(get_option('gad_seed_vasco_ac')||!get_role('ac_vendedor')) return; $u=get_user_by('login','vascobarisao'); if(!$u) return;
  global $wpdb; $t=$wpdb->prefix.'ac_unidades'; $uid=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE nome=%s LIMIT 1",'Além Ponte')); if(!$uid) return;
  update_option('gad_seed_vasco_ac',1);
  $u->set_role('ac_vendedor'); $u->add_role('ga_vendedor');
  update_user_meta($u->ID,'ac_status','ativo'); update_user_meta($u->ID,'ac_unidade_id',$uid); update_user_meta($u->ID,'ac_whatsapp','15996303300');
},30);

/* Encaixa a aba no painel da Alta Conexão (/painel/) sem alterar o plugin dela: acrescenta o item no menu e troca o miolo. */
add_filter('template_include',function($t){
  if(function_exists('is_page')&&is_page('painel')&&is_user_logged_in()&&(gad_eh_vendedor_deco(wp_get_current_user())||current_user_can('ac_ver_tudo'))){
    /* o conteúdo do diretor é montado ANTES de abrir o buffer (ob_start dentro do callback do buffer causa erro fatal) */
    if(current_user_can('ac_ver_tudo')&&isset($_GET['aba'])&&sanitize_key(wp_unslash($_GET['aba']))==='decoracao'){ try{ $GLOBALS['gad_dir_cache']=gad_diretor_html(); }catch(\Throwable $e){ $GLOBALS['gad_dir_cache']='<p>Não foi possível carregar o painel de decoração: '.esc_html($e->getMessage()).'</p>'; } }
    ob_start('gad_ac_encaixa');
  }
  return $t;
},50);
function gad_so_deco($u){
  if(!gad_eh_vendedor_deco($u)) return false;
  foreach((array)$u->roles as $r){ if($r!=='ga_vendedor'&&$r!=='ac_vendedor') return false; }
  return true;
}
function gad_ac_encaixa($html){
  if(stripos($html,'class="acp-nav"')===false) return $html;
  try{
    $u=wp_get_current_user(); $so=gad_so_deco($u);
    $aba=isset($_GET['aba'])?sanitize_key(wp_unslash($_GET['aba'])):'';
    $base=class_exists('AC_Acesso')?AC_Acesso::url_painel():home_url('/painel/');
    $link=function($k,$lb,$on) use($base){ return '<a href="'.esc_url(add_query_arg('aba',$k,$base)).'" class="'.($on?'on':'').'"><span class="acp-nav-l">'.esc_html($lb).'</span></a>'; };
    if($so){
      /* Vendedor só de decoração: nada de indicações, prêmios ou ganhos. */
      $tabs=array('painel'=>'Painel','catalogo'=>'Catálogos em PDF','artes'=>'Artes para redes sociais','agenda'=>'Agenda de clientes','minha_loja'=>'Minha loja de decoração','perfil'=>'Meu perfil');
      $cur=isset($tabs[$aba])?$aba:'painel';
      $menu='<div class="acp-nav-t">Vendedor Decoração</div>'; foreach($tabs as $k=>$lb) $menu.=$link($k,$lb,$k===$cur);
      $menu.='<a href="'.esc_url(wp_logout_url(home_url('/entrar/'))).'"><span class="acp-nav-l">Sair</span></a>';
      $html=preg_replace_callback('/(<nav class="acp-nav"[^>]*>).*?(<\/nav>)/s',function($m) use($menu){ return $m[1].$menu.$m[2]; },$html,1);
      if($cur==='catalogo') $c=gad_catalogo_painel($u,$base); elseif($cur==='artes') $c=gad_artes_painel($u); elseif($cur==='agenda') $c=gad_agenda_painel($u,$base); elseif($cur==='minha_loja') $c=gad_painel_vendedor($u); elseif($cur==='perfil') $c=gad_perfil_form($u); else $c=gad_dash_painel($u,$base);
      $t=$tabs[$cur];
    }else{
      $dir=current_user_can('ac_ver_tudo'); $ond=($dir&&$aba==='decoracao');
      if(!$dir&&$aba==='decoracao') return $html;
      $on=($aba==='minha_loja')||$ond; $item=$dir?$link('decoracao','Decoração',$ond):$link('minha_loja','Minha loja de decoração',$on);
      if($on) $html=preg_replace_callback('/<nav class="acp-nav".*?<\/nav>/s',function($m){ return str_replace(' class="on"',' class=""',$m[0]); },$html,1);
      $n=0;
      $html=preg_replace_callback('/<a href="[^"]*aba=carteira[^"]*"[^>]*>.*?<\/a>/s',function($m) use($item){ return $m[0].$item; },$html,1,$n);
      if(!$n) $html=preg_replace_callback('/<a href="[^"]*wp-login[^"]*action=logout[^"]*"/s',function($m) use($item){ return $item.$m[0]; },$html,1);
      /* Chave de foco do diretor: Programa de Parceiros | Decoração */
      $foco=function($ativo) use($base){ $st='display:inline-block;padding:9px 18px;border-radius:99px;text-decoration:none;font-weight:700;font-size:14px;margin-right:8px;';
        return '<div class="gad-foco" style="margin:18px 0 6px"><span style="font-size:13px;font-weight:700;margin-right:10px">Foco:</span>'
          .'<a href="'.esc_url(add_query_arg('aba','painel',$base)).'" style="'.$st.($ativo==='programa'?'background:#B71C22;color:#fff':'background:#fff;color:#141414;border:1px solid #e7e1d8').'">Programa de Parceiros</a>'
          .'<a href="'.esc_url(add_query_arg('aba','decoracao',$base)).'" style="'.$st.($ativo==='deco'?'background:#B71C22;color:#fff':'background:#fff;color:#141414;border:1px solid #e7e1d8').'">Decoração</a></div>'; };
      if($dir&&!$on&&($aba===''||$aba==='painel')){
        $f=$foco('programa');
        $n2=0; $html=preg_replace_callback('/<section class="acp-banner".*?<\/section>/s',function($m) use($f){ return $m[0].$f; },$html,1,$n2);
        if(!$n2) $html=preg_replace_callback('/(<main class="acp-main[^"]*"[^>]*>)/s',function($m) use($f){ return $m[1].$f; },$html,1);
      }
      if(!$on) return $html;
      if($ond){ $c=isset($GLOBALS['gad_dir_cache'])?$GLOBALS['gad_dir_cache']:''; $t='Decoração'; $c=$foco('deco').$c; } else { $c=gad_painel_vendedor($u); $t='Minha loja de decoração'; }
    }
    $banner=''; $cab='<header><h3>'.esc_html($t).'</h3></header>';
    if($so&&$cur==='painel'){ /* igual ao painel dos outros vendedores: faixa com foto, avatar, "Olá, nome!" e cargo · unidade */
      if(preg_match('/<section class="acp-banner".*?<\/section>/s',$html,$bm)) $banner=$bm[0];
      if($banner!=='') $cab='';
    }
    $painel=(!$so&&isset($ond)&&$ond)?'<div style="padding-top:22px">'.$c.'</div>':$banner.'<section class="acp-card">'.$cab.'<div class="acp-corpo">'.$c.'</div></section>';
    $html=preg_replace_callback('/(<main class="acp-main[^"]*"[^>]*>).*?(<\/main>)/s',function($m) use($painel){ return $m[1].$painel.$m[2]; },$html,1);
  }catch(\Throwable $e){}
  return $html;
}

/* Showroom: produtos de pronta entrega cadastrados pelo próprio vendedor (aparecem só na loja dele, com selo). */
function gad_showroom_acoes($u){
  if(empty($_POST['gad_sr'])||!wp_verify_nonce($_POST['_gsr']??'','gad_sr')) return '';
  $a=sanitize_key($_POST['gad_sr']);
  if($a==='novo'){
    $nome=sanitize_text_field(wp_unslash($_POST['sr_nome']??'')); if($nome==='') return '<div class="ac-msg ac-erro"><b>Informe o nome do produto.</b></div>';
    $pid=wp_insert_post(array('post_type'=>'ga_produto','post_status'=>'publish','post_title'=>$nome,'post_author'=>$u->ID));
    if(!$pid||is_wp_error($pid)) return '<div class="ac-msg ac-erro"><b>Não foi possível cadastrar.</b></div>';
    update_post_meta($pid,'_gad_dono',$u->ID); update_post_meta($pid,'_gad_qtd',max(1,(int)($_POST['sr_qtd']??1)));
    $cat=sanitize_text_field(wp_unslash($_POST['sr_cat']??'')); if($cat==='__nova') $cat=trim(sanitize_text_field(wp_unslash($_POST['sr_cat_nova']??''))); if($cat!=='') wp_set_object_terms($pid,$cat,'ga_categoria');
    $cod=sanitize_text_field(wp_unslash($_POST['sr_cod']??'')); if($cod!=='') update_post_meta($pid,'_gad_codigo',$cod);
    $d=sanitize_textarea_field(wp_unslash($_POST['sr_desc']??'')); if($d!=='') wp_update_post(array('ID'=>$pid,'post_content'=>$d));
    if(!empty($_FILES['sr_foto']['tmp_name'])&&!$_FILES['sr_foto']['error']){
      require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/media.php';
      $aid=media_handle_upload('sr_foto',$pid); if(!is_wp_error($aid)) set_post_thumbnail($pid,$aid);
    }
    return '<div class="ac-msg ac-ok"><b>Produto de pronta entrega cadastrado e já está na sua loja.</b></div>';
  }
  $pid=(int)($_POST['sr_id']??0);
  if(!$pid||(int)get_post_meta($pid,'_gad_dono',true)!==(int)$u->ID) return '';
  if($a==='qtd'){ update_post_meta($pid,'_gad_qtd',max(0,(int)($_POST['sr_qtd']??0))); return '<div class="ac-msg ac-ok"><b>Quantidade atualizada.</b></div>'; }
  if($a==='del'){ wp_trash_post($pid); return '<div class="ac-msg ac-ok"><b>Produto removido do showroom.</b></div>'; }
  return '';
}
function gad_showroom_form($u){
  $h='<h2 style="margin-top:22px">Showroom · pronta entrega</h2><p>Cadastre aqui os produtos que você tem em estoque na loja. Eles aparecem na sua loja online com o selo <b>PRONTA ENTREGA</b>, só para os seus clientes.</p>';
  $h.='<form method="post" enctype="multipart/form-data">'.wp_nonce_field('gad_sr','_gsr',true,false).'<div class="ac-grid">';
  $h.='<div><label>Nome do produto</label><input type="text" name="sr_nome" required></div>';
  $h.='<div><label>Categoria</label><select name="sr_cat" id="sr_cat" onchange="document.getElementById(\'sr_nova\').style.display=this.value===\'__nova\'?\'block\':\'none\'"><option value="">Escolha…</option><option value="__nova">+ Cadastrar nova categoria…</option>';
  foreach(get_terms(array('taxonomy'=>'ga_categoria','hide_empty'=>false)) as $t) $h.='<option value="'.esc_attr($t->name).'">'.esc_html($t->name).'</option>';
  $h.='</select><input type="text" name="sr_cat_nova" id="sr_nova" placeholder="Nome da nova categoria (ex.: Aparadores)" style="display:none;margin-top:8px"></div><div><label>Código / Ref. (opcional)</label><input type="text" name="sr_cod"></div>';
  $h.='<div><label>Quantidade em estoque</label><input type="number" min="1" name="sr_qtd" value="1"></div>';
  $h.='<div><label>Foto</label><input type="file" name="sr_foto" accept="image/*"></div>';
  $h.='<div style="grid-column:1/-1"><label>Descrição / medidas (opcional)</label><textarea name="sr_desc" rows="3" style="width:100%"></textarea></div></div>';
  $h.='<p><button class="ac-btn" name="gad_sr" value="novo">Cadastrar produto</button></p></form>';
  $ids=get_posts(array('post_type'=>'ga_produto','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(array('key'=>'_gad_dono','value'=>$u->ID))));
  if($ids){
    $h.='<h3>Meus produtos de pronta entrega ('.count($ids).')</h3><div style="overflow-x:auto"><table class="ac-tab" style="width:100%"><tr><th></th><th>Produto</th><th>Qtd.</th><th></th></tr>';
    foreach($ids as $id){
      $im=get_the_post_thumbnail_url($id,'thumbnail');
      $h.='<tr><td>'.($im?'<img src="'.esc_url($im).'" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px">':'').'</td><td>'.esc_html(get_the_title($id)).'</td>';
      $h.='<td><form method="post" style="display:flex;gap:6px">'.wp_nonce_field('gad_sr','_gsr',true,false).'<input type="hidden" name="sr_id" value="'.$id.'"><input type="number" min="0" name="sr_qtd" value="'.(int)get_post_meta($id,'_gad_qtd',true).'" style="width:70px"><button class="ac-btn ac-peq ac-sec" name="gad_sr" value="qtd">Salvar</button></form></td>';
      $h.='<td><form method="post" onsubmit="return confirm(\'Remover este produto?\')">'.wp_nonce_field('gad_sr','_gsr',true,false).'<input type="hidden" name="sr_id" value="'.$id.'"><button class="ac-btn ac-peq ac-sec" name="gad_sr" value="del">Remover</button></form></td></tr>';
    }
    $h.='</table></div>';
  }
  return $h;
}

/* Meu perfil do vendedor de decoração: foto, banner, dados, contatos e redes sociais (no padrão visual da Alta Conexão). */
function gad_perfil_form($u){
  $msg='';
  if(isset($_POST['gad_perfil'])&&wp_verify_nonce($_POST['_gp']??'','gad_perfil')){ gad_salva_perfil($u->ID); $u=get_userdata($u->ID); $msg='<div class="ac-msg ac-ok"><b>Perfil salvo.</b></div>'; }
  $h=gad_dash_css().'<div class="ac-box gd" style="max-width:none">'.$msg.'<form method="post" enctype="multipart/form-data">'.wp_nonce_field('gad_perfil','_gp',true,false);
  $un0=get_user_meta($u->ID,'gad_unidade',true)?:'prime';
  $h.='<p><img src="'.esc_url(gad_foto_url($u)).'" alt="" style="width:96px;height:96px;border-radius:50%;object-fit:cover"></p><div class="ac-grid">';
  $h.='<div><label>Foto (JPG, PNG, WEBP)</label><input type="file" name="gad_foto" accept="image/*"></div>';
  $h.='<div><label>Fundo do banner da loja (ideal 1500×750)</label><input type="file" name="gad_banner" accept="image/*"><label style="font-weight:400;margin-top:6px"><input type="checkbox" name="gad_banner_rm" value="1"> Voltar ao banner padrão</label></div>';
  $h.='<div><label>Nome</label><input type="text" name="gad_nome" value="'.esc_attr($u->display_name).'"></div>';
  $h.='<div><label>Unidade</label><select name="gad_un">'; foreach(gad_unidades() as $k=>$lb) $h.='<option value="'.esc_attr($k).'"'.selected($un0,$k,false).'>'.esc_html($lb).'</option>'; $h.='</select></div>';
  foreach(gad_campos() as $k=>$lb) $h.='<div><label>'.esc_html($lb).'</label><input type="text" name="gad_'.$k.'" value="'.esc_attr(get_user_meta($u->ID,'gad_'.$k,true)).'"></div>';
  $h.='</div><p><button class="ac-btn" name="gad_perfil" value="1">Salvar perfil</button></p></form></div>';
  return $h;
}

/* ===== Dashboard + Agenda do vendedor de decoração ===== */
function gad_dash_css(){ return '<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet"><style>
.gd{--r:#B71C22;--k:#141414;--m:#6b6560;--l:#e7e1d8;--bg:#faf7f2;--bb:"Bebas Neue","Poppins",system-ui,sans-serif}
.gd h2,.gd h3,.gd-k b,.gd-dt b,.gd-st>b,.gd-bar>span,.gd summary .gd-nm{font-family:var(--bb);font-weight:400;letter-spacing:.03em}
.gd h2{margin:30px 0 12px;font-size:30px;line-height:1;display:flex;align-items:center;gap:10px}.gd h2:before{content:"";width:5px;height:26px;background:var(--r);border-radius:3px}
.gd h3{margin:0 0 10px;font-size:26px;line-height:1.05}
.gd-dt-l{color:var(--m);margin:0 0 16px;font-size:14px;text-transform:capitalize}
.gd-k{display:grid;grid-template-columns:repeat(auto-fit,minmax(168px,1fr));gap:14px}
.gd-k div{background:#fff;border:1px solid var(--l);border-radius:14px;padding:16px 18px 14px;position:relative;overflow:hidden;box-shadow:0 1px 2px rgba(20,20,20,.04)}
.gd-k b{display:block;font-size:46px;line-height:1;color:var(--k)}.gd-k span{display:block;margin-top:6px;color:var(--m);font-size:12px;text-transform:uppercase;letter-spacing:.08em;font-weight:600}
.gd-k div:before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--r)}
.gd-k .v{background:linear-gradient(135deg,#141414,#2b1a14)}.gd-k .v b,.gd-k .v span{color:#fff}.gd-k .v span{color:#d9d4cb}
.gd-2{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);gap:18px;align-items:start}@media(max-width:980px){.gd-2{grid-template-columns:1fr}}
.gd-box{background:#fff;border:1px solid var(--l);border-radius:14px;padding:18px;min-width:0;box-shadow:0 1px 2px rgba(20,20,20,.04)}
.gd-how{background:linear-gradient(135deg,#fff8ec,#fff);border:1px solid #f0c987;border-radius:14px;padding:16px 18px;margin-top:18px}.gd-how h3{margin-bottom:12px}
.gd-st{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}.gd-st>div{display:flex;gap:12px;align-items:flex-start;background:#fff;border:1px solid #f3dcae;border-radius:12px;padding:12px}
.gd-st>div>b{flex:0 0 38px;height:38px;border-radius:50%;background:var(--r);color:#fff;display:flex;align-items:center;justify-content:center;font-size:24px;line-height:1}
.gd-st p{margin:0;font-size:14px;line-height:1.4}.gd-how code{background:#fff;padding:2px 6px;border-radius:6px;word-break:break-all;border:1px solid var(--l)}.gd-how>p{margin:12px 0 0;font-size:13px;color:var(--m)}
.gd-bar{display:flex;align-items:center;gap:12px;margin:6px 0}.gd-bar>a,.gd-bar>span{flex:0 0 170px;color:var(--k);text-decoration:none;font-size:22px;line-height:1}
.gd-t{flex:1;height:14px;background:#f1ece4;border-radius:99px;overflow:hidden;position:relative}.gd-t i{display:block;height:100%;background:#e8c4c6;border-radius:99px}.gd-t u{position:absolute;left:0;top:0;height:100%;background:linear-gradient(90deg,#B71C22,#d4141b);border-radius:99px;transition:width .35s}
.gd-bar em{font-style:normal;flex:0 0 74px;text-align:right;color:var(--k);font-size:13px;font-weight:700}
.gd details{border-top:1px solid var(--l);padding:10px 0}.gd details:first-of-type{border-top:0}.gd summary{cursor:pointer;list-style:none}.gd summary::-webkit-details-marker{display:none}.gd summary:hover .gd-bar>span{color:var(--r)}
.gd-cb{margin:12px 0 0;display:flex;gap:8px;flex-wrap:wrap}
.gd-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(128px,1fr));gap:12px;margin-top:12px}
.gd-g figure{margin:0;font-size:12px;line-height:1.3;position:relative;display:flex;flex-direction:column;background:#fff;border:1px solid var(--l);border-radius:12px;padding:8px;transition:box-shadow .2s,transform .2s}
.gd-g figure:hover{box-shadow:0 6px 18px rgba(20,20,20,.1);transform:translateY(-2px)}
.gd-g img{width:100%;aspect-ratio:1;object-fit:contain;background:#fff;border-radius:8px;display:block}
.gd-g figcaption{flex:1;margin:6px 0 8px;font-weight:600;color:var(--k);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.gd-e{position:absolute;top:10px;right:10px;background:#0a7d3b;color:#fff;border-radius:99px;font-size:10px;font-weight:700;padding:2px 8px;letter-spacing:.3px}
.gd-n{position:absolute;top:10px;left:10px;background:var(--r);color:#fff;border-radius:99px;font-size:10px;font-weight:700;padding:2px 8px;letter-spacing:.06em}.gd-s{background:#0a7d3b}
.gd-add{border:1.5px solid var(--r);background:#fff;color:var(--r);border-radius:8px;font-size:12px;font-weight:700;padding:7px 4px;cursor:pointer;width:100%;transition:background .15s,color .15s}.gd-add:hover{background:#fdf0f0}.gd-add i{display:none;font-style:normal}.gd-add.on{background:#0a7d3b;border-color:#0a7d3b;color:#fff}.gd-add.on b{display:none}.gd-add.on i{display:inline}.gd-add:disabled{opacity:.5}
.gd-ps{font-size:12px;color:#0a7d3b;font-weight:700;text-align:center}
.gd-nov{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:10px}.gd-nov figure{flex:0 0 150px;scroll-snap-align:start}
.gd-ev{display:flex;gap:12px;padding:12px 0;border-top:1px solid var(--l);align-items:flex-start}.gd-ev:first-of-type{border-top:0}
.gd-dt{flex:0 0 58px;text-align:center;background:var(--k);color:#fff;border-radius:12px;padding:7px 0}.gd-dt b{display:block;font-size:30px;line-height:1}.gd-dt span{font-size:11px;text-transform:uppercase;letter-spacing:.1em}
.gd-ev.hoje .gd-dt{background:var(--r)}.gd-ev.ok{opacity:.55}
.gd-ev p{margin:2px 0;font-size:13px;color:var(--m)}.gd-ev strong{font-size:15px}
.gd-a{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}.gd-a form{display:inline}
.gd-tag{display:inline-block;background:#f1ece4;border-radius:99px;font-size:11px;padding:2px 9px;margin-left:6px;color:var(--k)}
.gd-vz{color:var(--m);font-size:14px;margin:4px 0 10px}
.gd-pe{display:flex;align-items:center;gap:10px;padding:8px 0;border-top:1px solid var(--l);font-size:14px}.gd-pe:first-of-type{border-top:0}.gd-pe span{flex:1}.gd-pe em{font-style:normal;font-family:var(--bb);font-size:22px;letter-spacing:.03em}
.gd .ac-cards .ac-card b{font-family:var(--bb);font-weight:400;letter-spacing:.03em;font-size:44px;line-height:1}.gd .ac-cards .ac-card span{text-transform:uppercase;letter-spacing:.08em;font-size:12px;font-weight:600}
.gd-al{background:#fff4e5;border:1px solid #f0c987;border-radius:10px;padding:8px 12px;margin:8px 0;font-size:13px}
.gd .ac-grid label,.gd form>label{display:block;margin:0 0 6px;font:600 12px Poppins,system-ui,sans-serif;color:var(--m);text-transform:uppercase;letter-spacing:.06em}
.gd input[type=text],.gd input[type=email],.gd input[type=tel],.gd input[type=url],.gd input[type=date],.gd input[type=time],.gd input[type=number],.gd select,.gd textarea{width:100%;box-sizing:border-box;background:#fff;border:1.5px solid #e4ded5;border-radius:12px;padding:12px 14px;font:500 15px Poppins,system-ui,sans-serif;color:#303B3E;transition:border-color .15s,box-shadow .15s;min-height:46px;appearance:none;-webkit-appearance:none}
.gd select{background-image:url("data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2216%22 height=%2216%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23FF4D00%22 stroke-width=%222.5%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3E%3Cpath d=%22M6 9l6 6 6-6%22/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:40px}
.gd input:hover,.gd select:hover,.gd textarea:hover{border-color:#cfc7ba}.gd input:focus,.gd select:focus,.gd textarea:focus{outline:0;border-color:#FF4D00;box-shadow:0 0 0 4px rgba(255,77,0,.14)}
.gd input[type=date]::-webkit-calendar-picker-indicator{cursor:pointer;opacity:.7;filter:invert(38%) sepia(98%) saturate(2400%) hue-rotate(2deg)}
.gd input[type=date],.gd input[type=time],.gd select,.gd input[type=text]{height:48px}.gd input[type=date]::-webkit-datetime-edit{padding:0}.gd textarea{min-height:90px;resize:vertical}
</style>'; }
function gad_agenda_tipos(){ return array('Visita ao showroom','Medição no local','Apresentação de orçamento','Entrega / montagem','Retorno de cliente','Outro'); }
function gad_agenda_get($uid){ $a=get_user_meta($uid,'gad_agenda',true); return is_array($a)?$a:array(); }
function gad_agenda_ts($e){ return strtotime($e['data'].' '.($e['hora']?:'00:00')); }
function gad_agenda_acoes($u){
  if(empty($_POST['gad_ag'])||!wp_verify_nonce($_POST['_gag']??'','gad_ag')) return '';
  $a=gad_agenda_get($u->ID); $acao=sanitize_key($_POST['gad_ag']);
  if($acao==='cfg') return gad_ag_cfg_salva($u);
  if($acao==='novo'){
    $cli=sanitize_text_field(wp_unslash($_POST['ag_cli']??'')); $data=sanitize_text_field($_POST['ag_data']??''); $hora=sanitize_text_field($_POST['ag_hora']??'');
    if($cli===''||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$data)) return '<div class="ac-msg ac-erro"><b>Informe o cliente e a data.</b></div>';
    if($hora!==''&&!preg_match('/^\d{2}:\d{2}$/',$hora)) $hora='';
    $tipos=gad_agenda_tipos(); $tp=sanitize_text_field(wp_unslash($_POST['ag_tipo']??'')); if(!in_array($tp,$tipos,true)) $tp=$tipos[0];
    $aviso='';
    foreach($a as $e){ if($e['st']==='agendado'&&$e['data']===$data&&$hora!==''&&$e['hora']===$hora) $aviso=' <br>Atenção: você já tinha "'.esc_html($e['cli']).'" nesse mesmo horário.'; }
    $a[]=array('id'=>wp_generate_password(8,false),'cli'=>$cli,'tel'=>sanitize_text_field($_POST['ag_tel']??''),'data'=>$data,'hora'=>$hora,'tipo'=>$tp,'obs'=>sanitize_textarea_field(wp_unslash($_POST['ag_obs']??'')),'st'=>'agendado');
    update_user_meta($u->ID,'gad_agenda',$a);
    return '<div class="ac-msg ac-ok"><b>Agendamento salvo.</b>'.$aviso.'</div>';
  }
  $id=sanitize_text_field($_POST['ag_id']??''); $n=array();
  foreach($a as $e){
    if($e['id']!==$id){ $n[]=$e; continue; }
    if($acao==='aprova'){ $e['st']='agendado'; $n[]=$e; } elseif($acao==='recusa'){ $e['st']='cancelado'; $n[]=$e; } elseif($acao==='ok'){ $e['st']='concluido'; $n[]=$e; } elseif($acao==='cancela'){ $e['st']='cancelado'; $n[]=$e; } elseif($acao==='volta'){ $e['st']='agendado'; $n[]=$e; }
  }
  update_user_meta($u->ID,'gad_agenda',array_values($n));
  return '<div class="ac-msg ac-ok"><b>Agenda atualizada.</b></div>';
}
function gad_agenda_link_wa($u,$e){
  $n=preg_replace('/\D+/','',(string)$e['tel']); if(!$n) return ''; if(strlen($n)<=11) $n='55'.$n;
  $txt='Olá '.$e['cli'].'! Aqui é '.$u->display_name.' da Alta Linha. Confirmando nosso encontro ('.$e['tipo'].') em '.date_i18n('d/m/Y',strtotime($e['data'])).($e['hora']?' às '.$e['hora']:'').'. Tudo certo?';
  return 'https://wa.me/'.$n.'?text='.rawurlencode($txt);
}
function gad_agenda_link_cal($e){
  $ini=gmdate('Ymd',strtotime($e['data'])).($e['hora']?'T'.str_replace(':','',$e['hora']).'00':''); 
  if($e['hora']){ $fim=gmdate('Ymd\THis',strtotime($e['data'].' '.$e['hora'].' +1 hour')); } else { $fim=gmdate('Ymd',strtotime($e['data'].' +1 day')); }
  return 'https://calendar.google.com/calendar/render?action=TEMPLATE&text='.rawurlencode($e['tipo'].' - '.$e['cli']).'&dates='.$ini.'/'.$fim.'&details='.rawurlencode($e['obs']);
}
function gad_agenda_item($u,$e,$base){
  $ts=gad_agenda_ts($e); $hoje=(date_i18n('Y-m-d')===$e['data']); $cls='gd-ev'.($hoje&&$e['st']==='agendado'?' hoje':'').(!in_array($e['st'],array('agendado','pendente'),true)?' ok':'');
  $h='<div class="'.$cls.'"><div class="gd-dt"><b>'.esc_html(date_i18n('d',$ts)).'</b><span>'.esc_html(date_i18n('M',$ts)).'</span></div><div style="min-width:0"><strong>'.esc_html($e['cli']).'</strong><span class="gd-tag">'.esc_html($e['tipo']).'</span>'.(!empty($e['origem'])?'<span class="gd-tag" style="background:#fff1ea;color:#FF4D00">pedido pela loja online</span>':'').($e['st']==='pendente'?'<span class="gd-tag" style="background:#fff1ea;color:#FF4D00">aguardando sua aprovação</span>':($e['st']!=='agendado'?'<span class="gd-tag">'.($e['st']==='concluido'?'concluído':'cancelado').'</span>':''));
  $h.='<p>'.($e['hora']?esc_html($e['hora']).' · ':'').esc_html(date_i18n('l, d/m/Y',$ts)).($e['tel']?' · '.esc_html($e['tel']):'').'</p>'.($e['obs']!==''?'<p>'.nl2br(esc_html($e['obs'])).'</p>':'');
  $h.='<div class="gd-a">';
  if($e['st']==='pendente'){
    if($w=gad_agenda_link_wa($u,$e)) $h.='<a class="ac-btn ac-peq ac-sec" style="text-decoration:none" target="_blank" rel="noopener" href="'.esc_url($w).'">Falar no WhatsApp</a>';
    foreach(array('aprova'=>'Aprovar visita','recusa'=>'Recusar') as $k=>$lb) $h.='<form method="post">'.wp_nonce_field('gad_ag','_gag',true,false).'<input type="hidden" name="ag_id" value="'.esc_attr($e['id']).'"><button class="ac-btn ac-peq'.($k==='recusa'?' ac-sec':'').'" name="gad_ag" value="'.$k.'">'.$lb.'</button></form>';
  } elseif($e['st']==='agendado'){
    if($w=gad_agenda_link_wa($u,$e)) $h.='<a class="ac-btn ac-peq" style="text-decoration:none" target="_blank" rel="noopener" href="'.esc_url($w).'">Confirmar no WhatsApp</a>';
    $h.='<a class="ac-btn ac-peq ac-sec" style="text-decoration:none" target="_blank" rel="noopener" href="'.esc_url(gad_agenda_link_cal($e)).'">Google Agenda</a>';
    foreach(array('ok'=>'Concluir','cancela'=>'Cancelar') as $k=>$lb) $h.='<form method="post">'.wp_nonce_field('gad_ag','_gag',true,false).'<input type="hidden" name="ag_id" value="'.esc_attr($e['id']).'"><button class="ac-btn ac-peq ac-sec" name="gad_ag" value="'.$k.'">'.$lb.'</button></form>';
  } else $h.='<form method="post">'.wp_nonce_field('gad_ag','_gag',true,false).'<input type="hidden" name="ag_id" value="'.esc_attr($e['id']).'"><button class="ac-btn ac-peq ac-sec" name="gad_ag" value="volta">Reabrir</button></form>';
  return $h.'</div></div></div>';
}
function gad_agenda_painel($u,$base){
  $msg=gad_agenda_acoes($u); $a=gad_agenda_get($u->ID); usort($a,function($x,$y){ return gad_agenda_ts($x)<=>gad_agenda_ts($y); });
  $hoje=date_i18n('Y-m-d'); $prox=array(); $pas=array(); $hj=0;
  foreach($a as $e){ if(in_array($e['st'],array('agendado','pendente'),true)&&$e['data']>=$hoje){ $prox[]=$e; if($e['data']===$hoje) $hj++; } else $pas[]=$e; }
  $h=gad_dash_css().'<div class="gd">'.$msg;
  $h.='<div class="gd-k"><div class="v"><b>'.$hj.'</b><span>Compromissos hoje</span></div><div><b>'.count($prox).'</b><span>Próximos agendados</span></div><div><b>'.count(array_filter($a,function($e){return $e['st']==='concluido';})).'</b><span>Atendimentos concluídos</span></div></div>';
  $h.=gad_ag_cfg_form($u);
  $h.='<div class="gd-2" style="margin-top:16px"><div class="gd-box"><h3>Novo agendamento</h3><form method="post">'.wp_nonce_field('gad_ag','_gag',true,false).'<div class="ac-grid">';
  $h.='<div><label>Cliente</label><input type="text" name="ag_cli" required></div><div><label>WhatsApp / telefone</label><input type="text" name="ag_tel" placeholder="(15) 9...."></div>';
  $h.='<div><label>Data</label><input type="date" name="ag_data" required value="'.esc_attr($hoje).'"></div><div><label>Hora</label><select name="ag_hora"><option value="">Sem hora marcada</option>'.implode('',array_map(function($t){ return '<option value="'.$t.'">'.$t.'</option>'; },gad_ag_slots30())).'</select></div>';
  $h.='<div style="grid-column:1/-1"><label>Tipo</label><select name="ag_tipo">'; foreach(gad_agenda_tipos() as $t) $h.='<option>'.esc_html($t).'</option>'; $h.='</select></div>';
  $h.='<div style="grid-column:1/-1"><label>Observações (ambiente, produtos de interesse…)</label><textarea name="ag_obs" rows="3" style="width:100%"></textarea></div></div><p><button class="ac-btn" name="gad_ag" value="novo">Agendar</button></p></form></div>';
  $h.='<div class="gd-box"><h3>Próximos compromissos</h3>';
  if($prox){ foreach($prox as $e) $h.=gad_agenda_item($u,$e,$base); } else $h.='<p style="color:var(--m)">Nenhum compromisso à frente. Que tal chamar um cliente para visitar o showroom?</p>';
  $h.='</div></div>';
  if($pas){ $h.='<h2>Histórico</h2><div class="gd-box">'; foreach(array_slice(array_reverse($pas),0,15) as $e) $h.=gad_agenda_item($u,$e,$base); $h.='</div>'; }
  return $h.'</div>';
}
function gad_dash_painel($u,$base){
  $meu=$u->ID; $sel=array_filter(array_map('intval',(array)get_user_meta($meu,'gad_sel',true))); $selk=array_flip($sel);
  $ids=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'date','order'=>'DESC'));
  $cats=array(); $novos=array(); $pe=array(); $corte=strtotime('-14 days'); $nn=0; $total=0;
  foreach($ids as $id){
    $dono=(int)get_post_meta($id,'_gad_dono',true); if($dono&&$dono!==(int)$meu) continue; $total++;
    $t=wp_get_post_terms($id,'ga_categoria'); $cn=$t?$t[0]->name:'Outros';
    if(!isset($cats[$cn])) $cats[$cn]=array('n'=>0,'m'=>0,'p'=>array());
    $cats[$cn]['n']++; if(isset($selk[$id])||$dono) $cats[$cn]['m']++; $cats[$cn]['p'][]=$id;
    $isn=(get_post_time('U',false,$id)>=$corte); if($isn){ $nn++; } if(count($novos)<8) $novos[]=$id;
    if($dono) $pe[]=$id;
  }
  uasort($cats,function($a,$b){ return $b['n']<=>$a['n']; });
  $max=1; foreach($cats as $c) $max=max($max,$c['n']);
  $un=0; foreach($pe as $id) $un+=(int)get_post_meta($id,'_gad_qtd',true);
  $ag=gad_agenda_get($meu); $hoje=date_i18n('Y-m-d'); $hj=0; $prox=array();
  foreach($ag as $e){ if(in_array($e['st'],array('agendado','pendente'),true)&&$e['data']>=$hoje){ $prox[]=$e; if($e['data']===$hoje) $hj++; } }
  usort($prox,function($x,$y){ return gad_agenda_ts($x)<=>gad_agenda_ts($y); });
  $h=gad_dash_css().'<div class="gd"><p class="gd-dt-l">Panorama de hoje · '.esc_html(date_i18n('l, d \\d\\e F')).'</p>';
  $h.='<div class="gd-k"><div class="v"><b>'.$total.'</b><span>Produtos no catálogo</span></div><div><b>'.count($cats).'</b><span>Categorias</span></div><div><b id="gd-sel">'.count($sel).'</b><span>Selecionados na minha loja</span></div><div><b>'.$nn.'</b><span>Novidades (14 dias)</span></div><div><b>'.count(array_unique(array_merge($pe,get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_key'=>'_gad_estoque','meta_value'=>'1'))))).'</b><span>Produtos em pronta entrega</span></div><div class="v"><b>'.$hj.'</b><span>Compromissos hoje</span></div></div>';
  $h.='<div class="gd-how"><h3>Como colocar produtos na sua loja</h3><div class="gd-st"><div><b>1</b><p><b style="font-family:inherit">Abra uma categoria</b> aqui embaixo, clicando na barra (ex.: Mesas de jantar).</p></div><div><b>2</b><p>Toque em <b>“+ Colocar na loja”</b> nos produtos que você vende, ou em “Colocar todos desta categoria”. O botão fica verde ✓.</p></div><div><b>3</b><p>Pronto, já aparece na sua loja online. Envie o link: <code>'.esc_html(gad_loja_url($u)).'</code><br><a class="ac-btn ac-peq" style="text-decoration:none;margin-top:6px;display:inline-block" target="_blank" href="'.esc_url('https://wa.me/?text='.rawurlencode('Conheça minha loja de decoração: '.gad_loja_url($u))).'">Enviar por WhatsApp</a></p></div></div><p>Tem produto em estoque na loja física? Cadastre em <a href="'.esc_url(add_query_arg('aba','minha_loja',$base)).'">Minha loja de decoração</a> (pronta entrega).</p></div>';
  $h.='<div class="gd-2" style="margin-top:16px"><div class="gd-box"><h3>Produtos por categoria</h3><p style="margin:0 0 8px;color:var(--m);font-size:13px">Barra vermelha = o que já está na sua loja.</p><input type="search" id="gd-q" placeholder="Buscar produto ou referência…" style="width:100%;margin-bottom:8px">';
  $est=array(); foreach($ids as $id){ if((int)get_post_meta($id,'_gad_dono',true)) continue; if(get_post_meta($id,'_gad_estoque',true)==='1') $est[]=$id; }
  if($est){ $em=0; foreach($est as $id) if(isset($selk[$id])) $em++;
    $h.='<details data-cat="__estoque" open><summary><div class="gd-bar" style="width:100%;margin:0"><span>Produtos em estoque</span><div class="gd-t"><i style="width:100%" data-max="'.count($est).'" data-n="'.count($est).'"></i><u style="width:'.round($em/count($est)*100).'%"></u></div><em class="gd-em">'.$em.' / '.count($est).'</em></div></summary><p class="gd-cb" style="color:var(--m);font-size:13px">Produtos que a matriz tem em estoque, prontos para você colocar na sua loja.</p><div class="gd-g">';
    foreach($est as $id){ $im=get_the_post_thumbnail_url($id,'thumbnail'); $in=isset($selk[$id]);
      $h.='<figure data-t="'.esc_attr(mb_strtolower(get_the_title($id).' '.get_post_meta($id,'_gad_codigo',true))).'">'.($im?'<img loading="lazy" src="'.esc_url($im).'" alt="">':'').gad_selo_est($id).'<figcaption>'.esc_html(get_the_title($id)).'</figcaption><button type="button" class="gd-add'.($in?' on':'').'" data-p="'.$id.'"><b>+ Colocar na loja</b><i>✓ Na minha loja</i></button></figure>'; }
    $h.='</div></details>'; }
  foreach($cats as $cn=>$c){
    $h.='<details data-cat="'.esc_attr($cn).'"><summary><div class="gd-bar" style="width:100%;margin:0"><span>'.esc_html($cn).'</span><div class="gd-t"><i style="width:'.round($c['n']/$max*100).'%" data-max="'.$max.'" data-n="'.$c['n'].'"></i><u style="width:'.round($c['m']/$max*100).'%"></u></div><em class="gd-em">'.$c['m'].' / '.$c['n'].'</em></div></summary>';
    $h.='<p class="gd-cb"><a class="ac-btn ac-peq" style="background:#141414;color:#fff;text-decoration:none" href="'.esc_url(add_query_arg(array('aba'=>'catalogo','cat'=>array($cn)),$base)).'">📄 Criar catálogo em PDF desta categoria</a> <button type="button" class="ac-btn ac-peq gd-all" data-on="1">+ Colocar todos desta categoria na loja</button> <button type="button" class="ac-btn ac-peq ac-sec gd-all" data-on="0">Tirar todos</button></p><div class="gd-g">';
    foreach($c['p'] as $id){ $im=get_the_post_thumbnail_url($id,'thumbnail'); $d=(int)get_post_meta($id,'_gad_dono',true); $in=isset($selk[$id]);
      $h.='<figure data-t="'.esc_attr(mb_strtolower(get_the_title($id).' '.get_post_meta($id,'_gad_codigo',true))).'">'.($im?'<img loading="lazy" src="'.esc_url($im).'" alt="">':'').gad_selo_est($id).(get_post_time('U',false,$id)>=$corte?'<span class="gd-n">NOVO</span>':($d?'<span class="gd-n gd-s">PRONTA</span>':'')).'<figcaption>'.esc_html(get_the_title($id)).'</figcaption>'
        .($d?'<span class="gd-ps">Já está na loja</span>':'<button type="button" class="gd-add'.($in?' on':'').'" data-p="'.$id.'"><b>+ Colocar na loja</b><i>✓ Na minha loja</i></button>').'</figure>'; }
    $h.='</div></details>';
  }
  $h.='<p style="margin:12px 0 0"><a class="ac-btn ac-peq" style="text-decoration:none" href="'.esc_url(home_url('/catalogo-decoracao/')).'">Ver catálogo completo</a></p></div>';
  $h.='<div><div class="gd-box"><h3>Agenda — próximos</h3>';
  if($prox){ foreach(array_slice($prox,0,4) as $e) $h.=gad_agenda_item($u,$e,$base); } else $h.='<p class="gd-vz">Sem compromissos marcados.</p>';
  $h.='<p style="margin:10px 0 0"><a class="ac-btn ac-peq" style="text-decoration:none" href="'.esc_url(add_query_arg('aba','agenda',$base)).'">Abrir agenda</a></p></div>';
  $h.='<div class="gd-box" style="margin-top:16px"><h3>Pronta entrega (showroom)</h3>';
  if($pe||$est) $h.='<p style="margin:0 0 10px"><a class="ac-btn ac-peq" style="text-decoration:none" href="'.esc_url(add_query_arg(array('aba'=>'catalogo','cat'=>array('Pronta entrega')),$base)).'">📄 Catálogo da pronta entrega</a></p>';
  if($pe){ foreach($pe as $id){ $q=(int)get_post_meta($id,'_gad_qtd',true); $h.='<div class="gd-pe"><span>'.esc_html(get_the_title($id)).'</span><em style="color:'.($q<=1?'#b71c22':'#0a7d3b').'">'.$q.' un.'.($q<=1?' · acabando':'').'</em></div>'; } }
  else $h.='<p class="gd-vz">Nada cadastrado ainda. Cadastre em "Minha loja de decoração".</p>';
  $mz=array_diff(get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC','meta_key'=>'_gad_estoque','meta_value'=>'1')),$pe);
  if($mz){ $h.='<p style="margin:12px 0 6px;font-weight:700;font-size:12px;letter-spacing:.4px;text-transform:uppercase;color:#6b6258">Estoque da matriz</p>'; foreach($mz as $id){ $q=(int)get_post_meta($id,'_gad_estoque_qtd',true); $h.='<div class="gd-pe"><span>'.esc_html(get_the_title($id)).'</span><em style="color:#0a7d3b">'.($q?$q.' un.':'em estoque').'</em></div>'; } }
  $h.='</div></div></div>';
  $h.='<h2>Novidades no catálogo</h2><div class="gd-box"><div class="gd-g gd-nov">';
  foreach($novos as $id){ $im=get_the_post_thumbnail_url($id,'thumbnail'); $cod=get_post_meta($id,'_gad_codigo',true); $dn=(int)get_post_meta($id,'_gad_dono',true); $h.='<figure>'.($im?'<img loading="lazy" src="'.esc_url($im).'" alt="">':'').gad_selo_est($id).(get_post_time('U',false,$id)>=$corte?'<span class="gd-n">NOVO</span>':'').'<figcaption><b>'.esc_html(get_the_title($id)).'</b>'.($cod?'<br>Ref. '.esc_html($cod):'').'</figcaption>'.($dn?'<span class="gd-ps">Já está na loja</span>':'<button type="button" class="gd-add'.(isset($selk[$id])?' on':'').'" data-p="'.$id.'"><b>+ Colocar na loja</b><i>✓ Na minha loja</i></button>').'</figure>'; }
  $nn_=wp_create_nonce('gad_t'); $aj_=admin_url('admin-ajax.php');
  $h.='<script>(function(){var N="'.esc_js($nn_).'",AJ="'.esc_js($aj_).'";
function post(d,cb){var f=new FormData();for(var k in d)f.append(k,d[k]);fetch(AJ,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success)cb(j.data)})}
function recount(){var tot=0;document.querySelectorAll(".gd details[data-cat]").forEach(function(d){var on=d.querySelectorAll(".gd-add.on").length,ps=d.querySelectorAll(".gd-ps").length,all=d.querySelectorAll("figure").length,m=on+ps;d.querySelector(".gd-em").textContent=m+" / "+all;var i=d.querySelector(".gd-t i"),u=d.querySelector(".gd-t u");u.style.width=Math.round(m/i.dataset.max*100)+"%";});var sd={};document.querySelectorAll(".gd details[data-cat] .gd-add.on").forEach(function(x){sd[x.dataset.p]=1});tot=Object.keys(sd).length;var e=document.getElementById("gd-sel");if(e)e.textContent=tot}
document.querySelectorAll(".gd-add").forEach(function(b){b.onclick=function(){var on=!b.classList.contains("on"),p=b.dataset.p;b.disabled=true;post({action:"gad_toggle",n:N,p:p,on:on?"1":"0"},function(){document.querySelectorAll(".gd-add[data-p=\""+p+"\"]").forEach(function(x){x.classList.toggle("on",on)});recount()});setTimeout(function(){b.disabled=false},600)}});
document.querySelectorAll(".gd-all").forEach(function(b){b.onclick=function(){var d=b.closest("details"),on=b.dataset.on==="1";b.disabled=true;post({action:"gad_toggle_cat",n:N,cat:d.dataset.cat,on:on?"1":"0"},function(r){(r.ids||[]).forEach(function(id){document.querySelectorAll(".gd-add[data-p=\""+id+"\"]").forEach(function(x){x.classList.toggle("on",on)})});recount();b.disabled=false})}});
var q=document.getElementById("gd-q");if(q)q.oninput=function(){var t=q.value.toLowerCase().trim();document.querySelectorAll(".gd details[data-cat]").forEach(function(d){var v=0;d.querySelectorAll("figure").forEach(function(f){var ok=!t||(f.dataset.t||"").indexOf(t)>-1;f.style.display=ok?"":"none";if(ok)v++});d.style.display=v?"":"none";if(t&&v)d.open=true})};
})();</script>';
  return $h.'</div></div></div>';
}

/* Foto única: se um lado não tem foto, usa a do outro (Alta Conexão = ac_foto, loja de decoração = gad_foto). */
add_filter('get_user_metadata',function($v,$uid,$key,$single){
  static $em=false;
  if($em||$v!==null||!$single||($key!=='ac_foto'&&$key!=='gad_foto')) return $v;
  $em=true; $o=(int)get_user_meta($uid,$key==='ac_foto'?'gad_foto':'ac_foto',true); $em=false;
  return $o?$o:$v;
},10,4);

add_action('wp_ajax_gad_toggle_cat',function(){
  if(!is_user_logged_in()||!check_ajax_referer('gad_t','n',false)) wp_send_json_error();
  $uid=get_current_user_id(); $cat=sanitize_text_field(wp_unslash($_POST['cat']??'')); $on=(($_POST['on']??'')==='1');
  $args=array('post_type'=>'ga_produto','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(array('key'=>'_gad_dono','compare'=>'NOT EXISTS')));
  if($cat==='Outros'){ $args['tax_query']=array(array('taxonomy'=>'ga_categoria','operator'=>'NOT EXISTS')); }
  else $args['tax_query']=array(array('taxonomy'=>'ga_categoria','field'=>'name','terms'=>$cat));
  $ids=array_map('intval',get_posts($args)); $s=array_map('intval',(array)get_user_meta($uid,'gad_sel',true));
  $s=$on?array_values(array_unique(array_merge($s,$ids))):array_values(array_diff($s,$ids));
  update_user_meta($uid,'gad_sel',$s); wp_send_json_success(array('on'=>$on,'total'=>count($s),'ids'=>$ids));
});

/* Vendedor de decoração logado: o catálogo e a área do vendedor antigos abrem DENTRO do painel da Alta Conexão. */
add_action('template_redirect',function(){
  if(!is_user_logged_in()||!is_singular('page')||!class_exists('AC_Acesso')) return;
  $u=wp_get_current_user(); if(!gad_so_deco($u)) return;
  $po=get_queried_object(); if(!$po) return;
  $go=in_array($po->post_name,array('catalogo-decoracao','vendedor-decoracao'),true)||has_shortcode($po->post_content,'gad_catalogo')||has_shortcode($po->post_content,'gad_vendedor');
  if(!$go) return;
  wp_safe_redirect(add_query_arg('aba','painel',AC_Acesso::url_painel())); exit;
},5);

/* Vendedores de decoração = quem tem o papel ga_vendedor OU uma unidade de decoração (caso do Vasco, que também é vendedor da Alta Conexão). */
function gad_vendedores($extra=array()){
  $a=get_users(array_merge(array('role'=>'ga_vendedor'),$extra));
  $b=get_users(array_merge(array('meta_key'=>'gad_unidade','meta_compare'=>'EXISTS'),$extra));
  $m=array(); foreach(array_merge($a,$b) as $u){ if(get_user_meta($u->ID,'gad_unidade',true)!==''||in_array('ga_vendedor',(array)$u->roles,true)) $m[$u->ID]=$u; }
  if(isset($extra['orderby'])&&$extra['orderby']==='registered'){ uasort($m,function($x,$y){ return strcmp($y->user_registered,$x->user_registered); }); }
  return array_values($m);
}

/* ===== Catálogo em PDF por categoria, com layouts salvos por vendedor ===== */
function gad_layouts_padrao(){
  return array(
    'classico'=>array('nome'=>'Clássico','por'=>6,'capa'=>'escura','fundo'=>'grao','cor'=>'#FF4D00','ref'=>1,'titulo'=>'','sub'=>'','cta'=>'','pad'=>1),
    'vitrine' =>array('nome'=>'Vitrine (4 por página)','por'=>4,'capa'=>'clara','fundo'=>'grao','cor'=>'#303B3E','ref'=>0,'titulo'=>'','sub'=>'','cta'=>'Peça sua cotação','pad'=>1),
    'compacto'=>array('nome'=>'Compacto (9 por página)','por'=>9,'capa'=>'vermelha','fundo'=>'madeira','cor'=>'#FF4D00','ref'=>1,'titulo'=>'','sub'=>'','cta'=>'','pad'=>0),
  );
}
function gad_layouts_get($uid){ $s=get_user_meta($uid,'gad_layouts',true); return is_array($s)?$s:array(); }
/* capas/texturas: lista os jpg e ignora (e apaga) os que foram removidos em versoes novas */
function gad_capas_lista(){ $d=plugin_dir_path(__FILE__).'assets/capas/'; foreach(array('tex-metal-azul.jpg') as $x){ if(file_exists($d.$x)) @unlink($d.$x); } return array_values(array_filter((array)glob($d.'*.jpg'),function($f){ return basename($f)!=='tex-metal-azul.jpg'; })); }
function gad_capas_minhas($uid){ $o=array(); foreach(array_filter(array_map('intval',(array)get_user_meta($uid,'gad_capas_up',true))) as $id){ $x=wp_get_attachment_image_url($id,'large'); if($x) $o['u'.$id]=$x; } return $o; }
function gad_layout_limpa($l){
  return array('nome'=>mb_substr(sanitize_text_field($l['nome']??'Meu layout'),0,40)?:'Meu layout','por'=>in_array((int)($l['por']??6),array(4,6,9),true)?(int)$l['por']:6,
    'capa'=>in_array($l['capa']??'',array('escura','clara','vermelha'),true)?$l['capa']:'escura','img'=>preg_match('/^([a-z0-9-]+\.jpg|u[0-9]+)$/',$l['img']??'')?$l['img']:'','fundo'=>in_array($l['fundo']??'',array('lisa','grao','madeira'),true)?$l['fundo']:'grao','cor'=>preg_match('/^#[0-9a-fA-F]{6}$/',$l['cor']??'')?$l['cor']:'#FF4D00',
    'ref'=>empty($l['ref'])?0:1,'num'=>array_key_exists('num',$l)&&empty($l['num'])?0:1,'wa'=>array_key_exists('wa',$l)&&empty($l['wa'])?0:1,'pad'=>empty($l['pad'])?0:1,'titulo'=>mb_substr(sanitize_text_field($l['titulo']??''),0,60),'sub'=>mb_substr(sanitize_text_field($l['sub']??''),0,80),'cta'=>mb_substr(sanitize_text_field($l['cta']??''),0,40));
}
add_action('wp_ajax_gad_layout_save',function(){
  check_ajax_referer('gad_lay','n'); $u=wp_get_current_user(); if(!gad_eh_vendedor_deco($u)&&!current_user_can('ac_ver_tudo')) wp_send_json_error();
  $l=gad_layout_limpa(json_decode(wp_unslash($_POST['l']??'{}'),true)?:array()); $s=gad_layouts_get($u->ID); $id=sanitize_key($_POST['id']??'');
  if(!$id||!isset($s[$id])) $id='l'.substr(md5(uniqid('',true)),0,6); $s[$id]=$l; update_user_meta($u->ID,'gad_layouts',$s); wp_send_json_success(array('id'=>$id,'l'=>$l));
});
add_action('wp_ajax_gad_capa_up',function(){
  check_ajax_referer('gad_lay','n'); $u=wp_get_current_user(); if(!gad_eh_vendedor_deco($u)&&!current_user_can('ac_ver_tudo')) wp_send_json_error('Sem permissão.');
  if(empty($_FILES['capa'])) wp_send_json_error('Escolha uma imagem.');
  $ck=wp_check_filetype_and_ext($_FILES['capa']['tmp_name'],$_FILES['capa']['name']); if(!in_array($ck['ext'],array('jpg','jpeg','png','webp'),true)) wp_send_json_error('Use JPG, PNG ou WEBP.');
  require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/media.php';
  $id=media_handle_upload('capa',0); if(is_wp_error($id)) wp_send_json_error($id->get_error_message());
  $m=(array)get_user_meta($u->ID,'gad_capas_up',true); $m=array_values(array_filter(array_map('intval',$m))); $m[]=$id; $m=array_slice(array_unique($m),-12); update_user_meta($u->ID,'gad_capas_up',$m);
  wp_send_json_success(array('k'=>'u'.$id,'url'=>wp_get_attachment_image_url($id,'large')));
});
add_action('wp_ajax_gad_layout_del',function(){
  check_ajax_referer('gad_lay','n'); $u=wp_get_current_user(); $s=gad_layouts_get($u->ID); unset($s[sanitize_key($_POST['id']??'')]); update_user_meta($u->ID,'gad_layouts',$s); wp_send_json_success();
});
add_action('template_redirect',function(){
  if(!isset($_GET['gad_cat_pdf'])&&!isset($_GET['gad_cat'])) return;
  $pub=false; $snap=null;
  if(isset($_GET['gad_cat'])){
    $tk=sanitize_text_field(wp_unslash($_GET['gad_cat'])); $uid=(int)strtok($tk,'-'); $own=$uid?get_user_by('id',$uid):null; $all=$own?get_user_meta($uid,'gad_cats',true):null;
    $snap=(is_array($all)&&isset($all[$tk]))?$all[$tk]:null; if(!$snap||!gad_eh_vendedor_deco($own)) wp_die('Catálogo não encontrado.','',404);
    $pub=true; $u=$own; $_GET['gad_cat_pdf']=implode('|',$snap['cats']);
  } else {
    if(!is_user_logged_in()||!wp_verify_nonce($_GET['n']??'','gad_pdf')) wp_die('Acesso negado. Entre no painel e tente de novo.',403);
    $u=wp_get_current_user(); if(!gad_eh_vendedor_deco($u)&&!current_user_can('ac_ver_tudo')) wp_die('Acesso negado.',403);
  }
  $cats=array_values(array_filter(array_map('sanitize_text_field',explode('|',wp_unslash($_GET['gad_cat_pdf'])))));
  if(!$cats) wp_die('Escolha uma categoria.'); $cat=implode(' + ',$cats);
  $args=array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC');
  $pe_on=in_array('Pronta entrega',$cats,true); $cats_t=array_values(array_diff($cats,array('Pronta entrega')));
  if($cats_t===array('Outros')) $args['tax_query']=array(array('taxonomy'=>'ga_categoria','operator'=>'NOT EXISTS')); elseif($cats_t) $args['tax_query']=array(array('taxonomy'=>'ga_categoria','field'=>'name','terms'=>$cats_t)); else $args['post__in']=array(0);
  $ids=get_posts($args); if($pe_on){ $ids=array_values(array_unique(array_merge($ids,gad_pe_ids($u->ID)))); } $meus=array_flip(array_filter(array_map('intval',(array)get_user_meta($u->ID,'gad_sel',true)))); $it=array(); $pe=array();
  foreach($ids as $id){ $d=(int)get_post_meta($id,'_gad_dono',true); if($d&&$d!==(int)$u->ID) continue; $ct=''; if($pe_on&&($d||get_post_meta($id,'_gad_estoque',true)==='1')) $ct='Pronta entrega'; else foreach((array)get_the_terms($id,'ga_categoria') as $tt){ if($tt&&!is_wp_error($tt)&&in_array($tt->name,$cats,true)){ $ct=$tt->name; break; } } if($ct==='') $ct=$cats_t[0]??'Pronta entrega'; $r=array('c'=>$ct,'id'=>$id,'t'=>get_the_title($id),'img'=>get_the_post_thumbnail_url($id,'large'),'cod'=>get_post_meta($id,'_gad_codigo',true),'pe'=>$d?(int)get_post_meta($id,'_gad_qtd',true):0,'loja'=>($d||isset($meus[$id]))); if($d) $pe[]=$r; else $it[]=$r; }
  $it=array_merge($pe,$it); usort($it,function($x,$y) use($cats){ return array_search($x['c'],$cats,true)<=>array_search($y['c'],$cats,true); });
  $un=get_user_meta($u->ID,'gad_unidade',true)?:'prime'; $logo=gad_logo_url($un);
  $nome=$u->display_name; $loja=get_user_meta($u->ID,'gad_loja',true); $cargo=get_user_meta($u->ID,'gad_cargo',true)?:'Vendedor Decoração';
  $wh=get_user_meta($u->ID,'gad_whats',true); $tel=get_user_meta($u->ID,'gad_tel',true); $em=get_user_meta($u->ID,'gad_email',true); $end=get_user_meta($u->ID,'gad_end',true); $cid=get_user_meta($u->ID,'gad_cidade',true); $ig=get_user_meta($u->ID,'gad_ig',true);
  $foto=gad_foto_url($u);
  $l=array(); if($wh) $l[]='WhatsApp '.$wh; if($tel) $l[]=$tel; if($em) $l[]=$em;
  $contato='<b>'.esc_html($nome).'</b> · '.esc_html($cargo).($l?'<br>'.esc_html(implode(' · ',$l)):''); $e=trim($end.' '.$cid); if($e) $contato.='<br>'.esc_html($e); if($ig) $contato.='<br>'.esc_html($ig);
  $lay=array_merge(gad_layouts_padrao(),gad_layouts_get($u->ID)); $ult=get_user_meta($u->ID,'gad_layout_ult',true); if(!isset($lay[$ult])) $ult='classico';
  $prods=array(); foreach($it as $r) $prods[]=array('c'=>$r['c'],'i'=>$r['id'],'t'=>$r['t'],'img'=>$r['img'],'cod'=>$r['cod'],'pe'=>$r['pe'],'l'=>$r['loja']?1:0,'q'=>(get_post_meta($r['id'],'_gad_estoque',true)==='1'?(int)get_post_meta($r['id'],'_gad_estoque_qtd',true):0),'pv'=>(get_post_meta($r['id'],'_gad_preco',true)!==''?gad_brl(get_post_meta($r['id'],'_gad_preco',true)):''),'pd'=>(get_post_meta($r['id'],'_gad_preco_de',true)!==''?gad_brl(get_post_meta($r['id'],'_gad_preco_de',true)):''));
  $d=preg_replace('/\D/','',(string)$wh); if($d&&strlen($d)<=11) $d='55'.$d; $cfg=array('wa'=>$d,'cat'=>$cat,'nome'=>$nome,'loja'=>$loja?:'Decoração que inspira','data'=>date_i18n('F \d\e Y'),'logo'=>$logo,'foto'=>$foto,'contato'=>$contato,'prods'=>$prods,'lay'=>$lay,'ult'=>$ult,'padrao'=>array_keys(gad_layouts_padrao()),
    'capas'=>array_map('basename',gad_capas_lista()),'capasUrl'=>plugins_url('assets/capas/',__FILE__),'minhas'=>gad_capas_minhas($u->ID),'ajax'=>admin_url('admin-ajax.php'),'n'=>wp_create_nonce('gad_lay'));
  $cfg['pub']=$pub?1:0; $cfg['cats']=$cats; $cfg['sel']=null;
  if($pub){ $cfg['n']=''; $cfg['sel']=array_map('intval',$snap['ids']); $cfg['lay']['snap']=$snap['lay']+array('nome'=>'Catálogo'); $cfg['ult']='snap'; }
  nocache_headers(); header('Content-Type: text/html; charset=utf-8');
  echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Catálogo - '.esc_html($nome).' - '.esc_html($cat).'</title><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Roboto:wght@300;400&display=swap" rel="stylesheet"><style>
*{box-sizing:border-box}body{margin:0;background:#F7F7F7;font-family:Roboto,system-ui,sans-serif;color:#303B3E}
.bar{position:sticky;top:0;z-index:5;background:#303B3E;color:#fff;padding:12px 20px;display:flex;gap:14px;align-items:center;flex-wrap:wrap}.bar b{font-family:Poppins,sans-serif;font-weight:700;font-size:24px;letter-spacing:0}
.bar button,.btn{background:#FF4D00;color:#fff;border:0;border-radius:8px;padding:10px 18px;font:600 14px Poppins,sans-serif;cursor:pointer}.btn.s{background:#fff;color:#303B3E;border:1px solid #cfc8bd;padding:8px 14px}.btn.d{background:#fff;color:#FF4D00;border:1px solid #FF4D00;padding:8px 14px}
.box{max-width:1000px;margin:14px auto;background:#fff;border-radius:12px;padding:14px 18px}.box h4{font-family:Poppins,sans-serif;font-weight:700;font-size:20px;letter-spacing:0;margin:0 0 10px}
.lay{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.lay button{border:2px solid #e7e1d8;background:#F7F7F7;border-radius:10px;padding:8px 14px;font:600 13px Poppins;cursor:pointer}.lay button.on{border-color:#FF4D00;background:#fff1ea}.lay small{font-weight:400;color:#6b6560;display:block}
.cf{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px 14px;font-size:13px}.cf label{display:flex;flex-direction:column;gap:3px}.cf input[type=text],.cf select{padding:7px 9px;border:1px solid #cfc8bd;border-radius:7px;font:13px Poppins}.cf .ck{flex-direction:row;align-items:center;gap:8px}
.cp{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}.cp button{border:2px solid #e5e5e5;background:#fff;border-radius:10px;padding:3px;cursor:pointer;font:600 11px Poppins}.cp button.on{border-color:#FF4D00}.cp img{display:block;width:70px;height:98px;object-fit:cover;border-radius:7px}.cp .nn{width:70px;height:98px;display:flex;align-items:center;justify-content:center;color:#6b6560}.sv{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:12px}.sv input{padding:8px 10px;border:1px solid #cfc8bd;border-radius:7px;font:13px Poppins;min-width:200px}.ok{color:#0a7d3b;font-size:13px}
.ls{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;font-size:12px}.ls label{position:relative;display:flex;flex-direction:column;gap:6px;border:2px solid #e5e5e5;border-radius:12px;padding:8px;cursor:pointer;background:#fff;font-weight:600}.ls label:has(input:checked){border-color:#FF4D00;background:#fff1ea}.ls img{width:100%;height:110px;object-fit:contain;border-radius:8px;background:#F7F7F7}.ls input{position:absolute;top:10px;left:10px;width:20px;height:20px;accent-color:#FF4D00}.tl{display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap;font-size:13px}
.pg{width:210mm;height:296mm;overflow:hidden;margin:16px auto;background:#fff;padding:12mm 12mm 10mm;display:flex;flex-direction:column;box-shadow:0 2px 14px rgba(0,0,0,.15);break-after:page}
.cv{padding:0;justify-content:space-between}.cv .t{padding:16mm 16mm 0}.cv img.lg{height:22mm;width:auto}
.cv h1{font-family:Poppins,sans-serif;font-weight:700;font-size:54pt;line-height:.95;letter-spacing:0;margin:34mm 0 6mm}.cv h1 span{display:block;color:var(--c)}.cv .sb{font-size:13pt;opacity:.85}
.cv .b{padding:12mm 16mm;display:flex;gap:8mm;align-items:center}.cv .b img{width:30mm;height:30mm;border-radius:50%;object-fit:cover;border:2px solid #fff}.cv .b div{font-size:11pt;line-height:1.5}
.cv.grao{background-image:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'220\' height=\'220\'%3E%3Cfilter id=\'n\'%3E%3CfeTurbulence type=\'fractalNoise\' baseFrequency=\'.8\' numOctaves=\'3\'/%3E%3CfeColorMatrix values=\'0 0 0 0 1 0 0 0 0 1 0 0 0 0 1 0 0 0 .13 0\'/%3E%3C/filter%3E%3Crect width=\'100%25\' height=\'100%25\' filter=\'url(%23n)\'/%3E%3C/svg%3E")}.cv.clara.grao{background-image:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'220\' height=\'220\'%3E%3Cfilter id=\'n\'%3E%3CfeTurbulence type=\'fractalNoise\' baseFrequency=\'.8\' numOctaves=\'3\'/%3E%3CfeColorMatrix values=\'0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 .10 0\'/%3E%3C/filter%3E%3Crect width=\'100%25\' height=\'100%25\' filter=\'url(%23n)\'/%3E%3C/svg%3E")}.cv.madeira{background-image:repeating-linear-gradient(90deg,rgba(255,255,255,.06) 0 2px,transparent 2px 9px,rgba(0,0,0,.10) 9px 10px,transparent 10px 24px)}.cv.clara.madeira{background-image:repeating-linear-gradient(90deg,rgba(0,0,0,.035) 0 2px,transparent 2px 9px,rgba(0,0,0,.06) 9px 10px,transparent 10px 24px)}.cv .b{background-image:none!important}.cv.escura{background:#303B3E;color:#fff}.cv.escura .b{background:var(--c)}.cv.escura h1 span{color:#FF4D00}
.cv.clara{background:#F7F7F7;color:#303B3E}.cv.clara .b{background:#303B3E;color:#fff}
.cv.vermelha{background:var(--c);color:#fff}.cv.vermelha .b{background:#303B3E}.cv.vermelha h1 span{color:#fff;opacity:.85}
.hd{display:flex;justify-content:space-between;border-bottom:2px solid var(--c);padding-bottom:4mm;margin-bottom:6mm;font-family:"Bebas Neue",sans-serif;font-size:18pt;letter-spacing:0}.hd small{font:400 9pt Poppins;color:#6b6560;align-self:flex-end}
.gr{display:grid;gap:5mm;flex:1;min-height:0}.gr.c2{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:repeat(2,minmax(0,1fr))}.gr.c6{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:repeat(3,minmax(0,1fr))}.gr.c9{grid-template-columns:repeat(3,minmax(0,1fr));grid-template-rows:repeat(3,minmax(0,1fr))}
.pr{border:1px solid #e7e1d8;border-radius:3mm;padding:4mm;display:flex;flex-direction:column;position:relative;min-height:0;min-width:0;overflow:hidden}.pr .im{flex:1 1 0;position:relative;min-height:0}.pr img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain}
.pr .pv{margin:1mm 0 2mm;font:500 9pt Poppins,sans-serif;color:#6b6560}.pr .pv s{margin-right:1mm}.pr .pv b{color:#0a7d3b;font-size:12pt}.pr .nb{z-index:5;position:absolute;top:3mm;right:3mm;background:var(--c);color:#fff;border-radius:99px;min-width:9mm;text-align:center;font:700 10pt Poppins,sans-serif;padding:1mm 3mm}.pr .zap svg{width:4mm;height:4mm;flex:none}.pr .zap{display:flex;align-items:center;justify-content:center;gap:2mm;margin-top:3mm;background:#303B3E;color:#fff!important;text-decoration:none;text-align:center;font:600 9pt Poppins,sans-serif;border-radius:99px;padding:2.2mm 3mm}.gr.c9 .zap{font-size:7.5pt;padding:1.6mm 2mm;margin-top:2mm}.pr h3{font-family:Poppins,sans-serif;font-weight:700;font-size:17pt;margin:3mm 0 0;letter-spacing:0}.gr.c9 h3{font-size:13pt}.pr p{margin:1mm 0 0;font-size:9pt;color:#6b6560}.pr .pe{z-index:5;position:absolute;top:3mm;left:3mm;background:#0a7d3b;color:#fff;border-radius:99px;font-size:8pt;font-weight:600;padding:1mm 3mm}
.ft{margin-top:5mm;border-top:1px solid #e7e1d8;padding-top:3mm;font-size:8.5pt;color:#444;line-height:1.5}
body.pub .box,body.pub #blink{display:none!important}#linkout{display:inline-flex;gap:8px;align-items:center;flex-wrap:wrap}#linkout a,#linkout button{background:#fff;color:#303B3E;border:0;border-radius:8px;padding:8px 14px;font:600 13px Poppins,sans-serif;text-decoration:none;cursor:pointer}
@page{size:A4;margin:0}@media print{.pg:last-child{break-after:auto}body{background:#fff}.bar,.box{display:none!important}.pg{margin:0;box-shadow:none}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head><body class="'.($pub?'pub':'').'"><div class="bar"><b>Catálogo · '.esc_html($cat).'</b><button onclick="gadPrint()">Baixar PDF</button><button id="blink" style="background:#fff;color:#303B3E">🔗 Salvar e gerar link</button><span id="linkout"></span><span style="font-size:12px;color:#d9d4cb">Na janela que abrir, escolha “Salvar como PDF” em Destino.</span></div>
<div class="box"><h4>Layouts salvos</h4><div class="lay" id="lays"></div>
<div class="cf"><label>Modelo da capa<select id="f-capa"><option value="escura">Escura</option><option value="clara">Clara</option><option value="vermelha">Colorida</option></select></label>
<label>Fundo da capa<select id="f-fundo"><option value="lisa">Liso</option><option value="grao">Textura (grão)</option><option value="madeira">Textura (madeira)</option></select></label><label>Produtos por página<select id="f-por"><option>4</option><option>6</option><option>9</option></select></label>
<label>Cor de destaque<input type="color" id="f-cor"></label>
<label>Título da capa<input type="text" id="f-titulo" placeholder="Catálogo"></label>
<label>Subtítulo<input type="text" id="f-sub" placeholder="nome da loja"></label>
<label>Texto abaixo do produto<input type="text" id="f-cta" placeholder="(opcional)"></label>
<label class="ck"><input type="checkbox" id="f-ref"> Mostrar Ref.</label><label class="ck"><input type="checkbox" id="f-num"> Numerar produtos</label><label class="ck"><input type="checkbox" id="f-wa"> Botão WhatsApp em cada produto</label><label class="ck"><input type="checkbox" id="f-pad"> Rodapé com contato</label><label class="ck"><input type="checkbox" id="so"> Só produtos da minha loja</label></div>
<div id="capas" style="margin-top:12px"></div><div class="sv"><input type="text" id="nomelay" placeholder="Nome do layout"><button class="btn" id="bsalva">Salvar como novo layout</button><button class="btn s" id="batual" hidden>Atualizar este layout</button><button class="btn d" id="bdel" hidden>Excluir</button><span class="ok" id="msg"></span></div></div>
<div class="box"><h4>Escolha os produtos</h4><div class="tl"><button class="btn s" id="tdos">Marcar todos</button><button class="btn s" id="tnen">Desmarcar todos</button><b id="cont"></b></div><div class="ls" id="lp"></div></div><div id="paginas"></div>
<script>var D='.wp_json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP).';
var gadT="Catálogo - "+D.nome+" - "+D.cat,gadPT=null;window.gadPrint=function(){try{if(D.pub)throw 0;var q=new FormData();q.append("action","gad_cat_conta");q.append("n",D.n);q.append("cat",D.cat);q.append("q",window.gadN||0);fetch(D.ajax,{method:"POST",body:q,credentials:"same-origin",keepalive:true})}catch(e){}var o=document.title;document.title=gadT;try{if(parent!==window){gadPT=parent.document.title;parent.document.title=gadT}}catch(e){}window.onafterprint=function(){document.title=o;try{if(gadPT!==null)parent.document.title=gadPT}catch(e){}};window.print()};
(function(){var $=function(i){return document.getElementById(i)},P=$("paginas"),cur=D.ult,cl=function(){return JSON.parse(JSON.stringify(D.lay[cur]))};
function esc(s){var d=document.createElement("div");d.textContent=s==null?"":s;return d.innerHTML}
var ck={};D.prods.forEach(function(p){ck[p.i]=(D.sel&&D.sel.indexOf(p.i)<0)?0:1});
$("lp").innerHTML=D.prods.map(function(p){return "<label><input type=checkbox data-i="+p.i+(ck[p.i]?" checked":"")+">"+(p.img?"<img src=\""+esc(p.img)+"\">":"<img>")+esc(p.t)+"</label>"}).join("");
[].forEach.call($("lp").querySelectorAll("input"),function(c){c.onchange=function(){ck[c.dataset.i]=c.checked?1:0;monta()}});function tudo(v){[].forEach.call($("lp").querySelectorAll("input"),function(c){c.checked=v;ck[c.dataset.i]=v?1:0});monta()}$("tdos").onclick=function(){tudo(true)};$("tnen").onclick=function(){tudo(false)};
var IMG="";function capaUrl(v){return /^u\d+$/.test(v)?((D.minhas||{})[v]||""):D.capasUrl+v}function capasUi(){var h="<b style=\"font-size:13px\">Imagem de fundo da capa</b><div class=cp style=\"margin-top:6px\"><button data-f=\"\" class=\""+(IMG===""?"on":"")+"\"><span class=nn>Nenhuma</span></button>";Object.keys(D.minhas||{}).forEach(function(f){h+="<button data-f=\""+esc(f)+"\" class=\""+(IMG===f?"on":"")+"\"><img src=\""+esc(D.minhas[f])+"\"></button>"});D.capas.forEach(function(f){h+="<button data-f=\""+esc(f)+"\" class=\""+(IMG===f?"on":"")+"\"><img src=\""+esc(D.capasUrl+f)+"\"></button>"});if(!D.pub)h+="<button type=button id=capaimp><span class=nn>+ Importar capa</span></button><input type=file id=capafile accept=\"image/*\" hidden>";$("capas").innerHTML=h+"</div><div id=capamsg style=\"font-size:12px;margin-top:6px;color:#666\"></div>";if($("capaimp")){$("capaimp").onclick=function(){$("capafile").click()};$("capafile").onchange=function(){var f=this.files[0];if(!f)return;if(f.size>8*1024*1024){$("capamsg").textContent="Imagem muito grande (máx. 8 MB).";return}$("capamsg").textContent="Enviando…";var fd=new FormData();fd.append("action","gad_capa_up");fd.append("n",D.n);fd.append("capa",f);fetch(D.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success){D.minhas=D.minhas||{};D.minhas[j.data.k]=j.data.url;IMG=j.data.k;capasUi();monta()}else{$("capamsg").textContent=(j&&j.data)||"Não foi possível enviar."}}).catch(function(){$("capamsg").textContent="Falha no envio."})}}[].forEach.call($("capas").querySelectorAll("button[data-f]"),function(b){b.onclick=function(){IMG=b.dataset.f;capasUi();monta()}})}function ler(){return {nome:$("nomelay").value||"Meu layout",por:+$("f-por").value,capa:$("f-capa").value,img:IMG,fundo:$("f-fundo").value,cor:$("f-cor").value,ref:$("f-ref").checked?1:0,num:$("f-num").checked?1:0,wa:$("f-wa").checked?1:0,pad:$("f-pad").checked?1:0,titulo:$("f-titulo").value,sub:$("f-sub").value,cta:$("f-cta").value}}
function poe(l){$("f-por").value=l.por;$("f-capa").value=l.capa;IMG=l.img||"";capasUi();$("f-fundo").value=l.fundo||"grao";$("f-cor").value=l.cor;$("f-ref").checked=!!l.ref;$("f-num").checked=l.num!==0;$("f-wa").checked=l.wa!==0;$("f-pad").checked=!!l.pad;$("f-titulo").value=l.titulo||"";$("f-sub").value=l.sub||"";$("f-cta").value=l.cta||"";$("nomelay").value=l.nome||""}
function botoes(){var h="";Object.keys(D.lay).forEach(function(k){h+="<button data-k=\""+k+"\" class=\""+(k===cur?"on":"")+"\">"+esc(D.lay[k].nome)+"<small>"+(D.padrao.indexOf(k)>-1?"modelo pronto":"salvo por você")+"</small></button>"});$("lays").innerHTML=h;
[].forEach.call($("lays").querySelectorAll("button"),function(b){b.onclick=function(){cur=b.dataset.k;poe(D.lay[cur]);botoes();monta()}});
var salvo=D.padrao.indexOf(cur)<0;$("batual").hidden=!salvo;$("bdel").hidden=!salvo}
function monta(){var l=ler(),ids=D.prods.filter(function(p){return ck[p.i]&&(!$("so").checked||p.l)}),c="--c:"+l.cor;
var h="<section class=\"pg cv "+l.capa+" "+(l.fundo||"grao")+"\" style=\""+c+(l.img?";background-image:linear-gradient(rgba(20,24,26,.55),rgba(20,24,26,.78)),url("+capaUrl(l.img)+");background-size:cover;background-position:center;color:#fff":"")+"\"><div class=t>"+(D.logo?"<img class=lg src=\""+esc(D.logo)+"\">":"<b style=\"font-family:Poppins;font-weight:700;font-size:28pt\">ALTA LINHA</b>")+"<h1>"+esc(l.titulo||"Catálogo")+"<span>"+esc(D.cat)+"</span></h1><div class=sb>"+esc(l.sub||D.loja)+" · "+esc(D.data)+"</div></div><div class=b>"+(D.foto?"<img src=\""+esc(D.foto)+"\">":"")+"<div>"+D.contato+"</div></div></section>";
var n=l.por,g=n==4?"c2":n==9?"c9":"c6";
var gs=[],base=0;ids.forEach(function(p){var z=gs[gs.length-1];if(!z||z.c!==p.c)gs.push({c:p.c,a:[]});gs[gs.length-1].a.push(p)});gs.forEach(function(G){G.b=base;base+=G.a.length;for(var i=0;i<G.a.length;i+=n){h+="<section class=pg style=\""+c+"\"><div class=hd>"+esc(G.c||D.cat)+"<small>"+esc(D.nome)+"</small></div><div class=\"gr "+g+"\">"+G.a.slice(i,i+n).map(function(p,j){var nu=G.b+i+j+1,nn=(nu<10?"0":"")+nu,msg="Olá, "+D.nome+"! Quero saber mais deste produto do catálogo: nº "+nn+" - "+p.t+(p.cod?" (Ref. "+p.cod+")":"")+(p.img?"\n"+p.img:"");return "<div class=pr>"+(l.num?"<span class=nb>"+nn+"</span>":"")+(p.pe?"<span class=pe>PRONTA ENTREGA"+(p.pe>0?" · "+p.pe+" un.":"")+"</span>":(p.q?"<span class=pe>EM ESTOQUE · "+p.q+" un.</span>":""))+"<div class=im>"+(p.img?"<img src=\""+esc(p.img)+"\">":"")+"</div><h3>"+esc(p.t)+"</h3>"+(p.pv?"<div class=pv>"+(p.pd?"<s>de "+esc(p.pd)+"</s> ":"")+"<b>por "+esc(p.pv)+"</b></div>":"")+((l.ref&&p.cod)||l.cta?"<p>"+(l.ref&&p.cod?"Ref. "+esc(p.cod)+(l.cta?" · ":""):"")+esc(l.cta)+"</p>":"")+(l.wa&&D.wa?"<a class=zap target=_blank href=\"https://wa.me/"+D.wa+"?text="+encodeURIComponent(msg)+"\"><svg viewBox=\"0 0 24 24\" fill=\"#fff\"><path d=\"M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z\"/></svg>Quero este</a>":"")+"</div>"}).join("")+"</div>"+(l.pad?"<div class=ft>"+D.contato+"</div>":"")+"</section>"}});
window.gadN=ids.length;P.innerHTML=h;$("cont").textContent=ids.length+" de "+D.prods.length+" produtos no catálogo"}
function aviso(t){$("msg").textContent=t;setTimeout(function(){$("msg").textContent=""},3000)}
function post(a,id,l,f){var x=new FormData();x.append("action",a);x.append("n",D.n);x.append("id",id||"");if(l)x.append("l",JSON.stringify(l));fetch(D.ajax,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(f).catch(function(){aviso("Não foi possível salvar. Tente de novo.")})}
$("bsalva").onclick=function(){var l=ler();post("gad_layout_save","",l,function(r){if(r.success){D.lay[r.data.id]=r.data.l;cur=r.data.id;botoes();aviso("Layout salvo!")}})};
$("batual").onclick=function(){post("gad_layout_save",cur,ler(),function(r){if(r.success){D.lay[cur]=r.data.l;botoes();aviso("Layout atualizado!")}})};
$("bdel").onclick=function(){if(!confirm("Excluir este layout?"))return;post("gad_layout_del",cur,null,function(){delete D.lay[cur];cur="classico";poe(D.lay[cur]);botoes();monta();aviso("Layout excluído.")})};
["f-por","f-capa","f-fundo","f-num","f-wa","f-cor","f-ref","f-pad","so"].forEach(function(i){$(i).onchange=monta});["f-titulo","f-sub","f-cta"].forEach(function(i){$(i).oninput=monta});
$("blink").onclick=function(){var ids=D.prods.filter(function(p){return ck[p.i]&&(!$("so").checked||p.l)}).map(function(p){return p.i});if(!ids.length){aviso("Marque ao menos um produto.");return}var x=new FormData();x.append("action","gad_cat_salva");x.append("n",D.n);x.append("cats",JSON.stringify(D.cats));x.append("ids",JSON.stringify(ids));x.append("l",JSON.stringify(ler()));fetch(D.ajax,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){if(!r.success){aviso("Não foi possível gerar o link.");return}var u=r.data.url,o=$("linkout");o.innerHTML="";var i=document.createElement("input");i.value=u;i.readOnly=true;i.style.cssText="padding:7px 10px;border-radius:7px;border:0;width:250px;font:13px Poppins";var c=document.createElement("button");c.textContent="Copiar link";c.onclick=function(){i.select();try{navigator.clipboard.writeText(u)}catch(e){document.execCommand("copy")}c.textContent="Copiado!"};var w=document.createElement("a");w.href="https://wa.me/?text="+encodeURIComponent("Veja o catálogo que preparei para você: "+u);w.target="_blank";w.textContent="Enviar por WhatsApp";o.appendChild(i);o.appendChild(c);o.appendChild(w)}).catch(function(){aviso("Sem conexão. Tente de novo.")})};
poe(D.lay[cur]);botoes();monta()})();</script></body></html>';
  exit;
},1);

/* Aba "Catálogos em PDF" dentro do painel do vendedor: escolhe a categoria e monta o catálogo ali mesmo. */
function gad_pe_ids($uid){
  $a=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC','meta_key'=>'_gad_dono','meta_value'=>$uid));
  $b=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC','meta_query'=>array('relation'=>'AND',array('key'=>'_gad_estoque','value'=>'1'),array('key'=>'_gad_dono','compare'=>'NOT EXISTS'))));
  return array_values(array_unique(array_merge($a,$b)));
}
function gad_catalogo_painel($u,$base){
  $terms=get_terms(array('taxonomy'=>'ga_categoria','hide_empty'=>true,'orderby'=>'name'));
  if(is_wp_error($terms)) $terms=array();
  $sel=isset($_GET['cat'])?array_map('sanitize_text_field',(array)wp_unslash($_GET['cat'])):array(); $sel=array_values(array_filter($sel));
  $msg=''; if(!empty($_POST['gad_cat_del'])&&wp_verify_nonce($_POST['_gcd']??'','gad_cd')){ $al=get_user_meta($u->ID,'gad_cats',true); if(is_array($al)){ unset($al[sanitize_text_field(wp_unslash($_POST['gad_cat_del']))]); update_user_meta($u->ID,'gad_cats',$al); $msg='<div class="ac-msg ac-ok"><b>Catálogo excluído.</b></div>'; } }
  $h=gad_dash_css().'<div class="gd">'.$msg.'<div class="gd-how"><h3>Catálogo em PDF para o cliente</h3><p style="margin:0 0 6px;color:#6b6560;font-size:13px">Catálogos que você já gerou: <b>'.(int)get_user_meta($u->ID,'gad_cat_n',true).'</b></p><p style="margin:0">1) Marque <b>uma ou mais categorias</b> (ex.: Mesas de jantar + Poltronas). 2) Clique em <b>Montar catálogo</b>. 3) Marque os produtos, ajuste o layout e clique em <b>Baixar PDF</b> para enviar ao cliente.</p></div>';
  $h.='<form method="get" action="'.esc_url($base).'" style="margin:14px 0"><input type="hidden" name="aba" value="catalogo"><div style="display:flex;gap:8px;flex-wrap:wrap">';
  $npe=count(gad_pe_ids($u->ID));
  $lista=array(); if($npe){ $o=new stdClass; $o->name='Pronta entrega'; $o->count=$npe; $lista[]=$o; } foreach($terms as $t) $lista[]=$t;
  foreach($lista as $t){ $on=in_array($t->name,$sel,true); $h.='<label style="display:inline-flex;gap:6px;align-items:center;border:2px solid '.($on?'#FF4D00':'#e5e5e5').';background:'.($on?'#fff1ea':'#fff').';border-radius:99px;padding:6px 14px;cursor:pointer;font-size:13px;font-weight:600"><input type="checkbox" name="cat[]" value="'.esc_attr($t->name).'" style="accent-color:#FF4D00"'.($on?' checked':'').'>'.esc_html($t->name).' <small style="font-weight:400">('.(int)$t->count.')</small></label>'; }
  $h.='</div><p style="margin:12px 0 0"><button type="submit" class="ac-btn">Montar catálogo</button></p></form>';
  if($sel){ $src=add_query_arg(array('gad_cat_pdf'=>implode('|',$sel),'n'=>wp_create_nonce('gad_pdf'),'emb'=>1),home_url('/'));
    $h.='<iframe src="'.esc_url($src).'" style="width:100%;height:min(1500px,calc(100vh - 220px));min-height:700px;border:1px solid #e5e5e5;border-radius:12px;background:#F7F7F7"></iframe>';
  } else $h.='<p style="color:#6b6560">Marque as categorias acima e clique em Montar catálogo.</p>';
  return $h.gad_cat_lista_vendedor($u).'</div>';
}

/* ===== Agendar visita pela loja online (sanfona) -> cai na agenda do vendedor ===== */
function gad_visita_horas($uid=0){ return $uid?gad_ag_cfg($uid)['horas']:array('09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00'); }
function gad_visita_dias_opts($u){
  $cfg=gad_ag_cfg($u->ID); $tk=array(); foreach(gad_agenda_get($u->ID) as $e){ if(in_array(($e['st']??''),array('agendado','pendente'),true)&&!empty($e['hora'])) $tk[$e['data'].' '.$e['hora']]=1; }
  $nd=array('Dom','Seg','Ter','Qua','Qui','Sex','Sáb'); $now=current_time('timestamp'); $hoje=date('Y-m-d',$now); $ag=date('H:i',$now); $o='';
  for($i=0;$i<=60;$i++){ $t=strtotime('+'.$i.' days',$now); $d=date('Y-m-d',$t); $w=(int)date('w',$t);
    if(!in_array($w,$cfg['dias'],true)||in_array($d,$cfg['bloq'],true)) continue;
    $livre=0; foreach($cfg['horas'] as $h){ if(isset($tk[$d.' '.$h])) continue; if($d===$hoje&&$h<=$ag) continue; $livre++; }
    if(!$livre) continue;
    $o.='<option value="'.esc_attr($d).'">'.esc_html($nd[$w].' '.date('d/m',$t)).'</option>'; }
  return $o?:'<option value="" disabled>Sem dias livres</option>';
}
function gad_visita_form($u,$pid=0){
  if(!gad_ag_cfg($u->ID)['ativo']) return '';
  $hoje=date_i18n('Y-m-d'); $max=date_i18n('Y-m-d',strtotime('+60 days',current_time('timestamp')));
  return '<details class="vis"><summary>📅 Agendar visita</summary><form class="gv" data-p="'.(int)$pid.'" novalidate onsubmit="return false"><input name="nome" required maxlength="80" autocomplete="name" placeholder="Seu nome" aria-label="Seu nome"><input name="tel" required inputmode="tel" maxlength="20" autocomplete="tel" placeholder="Seu WhatsApp" aria-label="Seu WhatsApp"><div class="r2"><select name="data" required aria-label="Dia"><option value="">Dia</option>'.gad_visita_dias_opts($u).'</select><select name="hora" required aria-label="Horário"><option value="">Horário</option>'.implode('',array_map(function($h){ return '<option value="'.$h.'">'.$h.'</option>'; },gad_visita_horas($u->ID))).'</select></div><textarea name="obs" rows="1" maxlength="300" placeholder="Observação (opcional)" aria-label="Observação"></textarea><input type="text" name="site" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true"><button type="submit">Confirmar visita</button><div class="vpb" aria-hidden="true"><i></i></div><p class="vm" role="status"></p></form></details>';
}
/* Sanfona da lateral + CSS e script (uma vez só) que atendem todos os formulários .gv da loja */
function gad_visita_html($u){
  $cfg=gad_ag_cfg($u->ID); if(!$cfg['ativo']) return '';
  $ocup=array(); foreach(gad_agenda_get($u->ID) as $e){ if(in_array(($e['st']??''),array('agendado','pendente'),true)&&!empty($e['hora'])) $ocup[]=$e['data'].' '.$e['hora']; }
  $hoje=date_i18n('Y-m-d');
  $j=function($v){ return wp_json_encode($v,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); };
  $o='<style>.gl .vis{margin-top:12px;background:#fff;border:1px solid var(--ln);border-radius:14px;overflow:hidden}.gl .card .vis{margin-top:10px}.gl .vis summary{cursor:pointer;list-style:none;padding:10px 12px;font-size:14px;font-weight:700;display:flex;justify-content:space-between;align-items:center}.gl .vis summary::-webkit-details-marker{display:none}.gl .vis summary:after{content:"+";font-size:22px;color:var(--gold)}.gl .vis[open] summary:after{content:"\2212"}.gl .vis form{padding:0 12px 12px;display:grid;gap:6px}.gl .vis .r2{display:grid;grid-template-columns:1fr 1fr;gap:6px}.gl .vis label{display:grid;gap:2px;font-size:11px;font-weight:600;color:var(--mut);min-width:0}.gl .vis input,.gl .vis select,.gl .vis textarea{width:100%;min-width:0;border:1px solid var(--ln);border-radius:8px;padding:7px 8px;font:13px Poppins,system-ui,sans-serif;background:#fff;color:var(--fg)}.gl .vis textarea{resize:none}.gl .vis button{border:0;border-radius:10px;padding:10px;font:700 14px Poppins,system-ui,sans-serif;cursor:pointer;background:linear-gradient(180deg,var(--gold2),var(--gold));color:var(--goldfg)}.gl .vis .vpb{display:none;height:6px;border-radius:99px;background:#eadfd3;overflow:hidden}.gl .vis .vpb i{display:block;height:100%;width:0;border-radius:99px;background:linear-gradient(90deg,var(--gold2),var(--gold));transition:width .25s ease}.gl .vis button:disabled{opacity:.75;cursor:wait}.gl .vis .vm{margin:0;font-size:13px}.gl .vis .vm a{display:inline-block;margin-top:6px;background:#303B3E;color:#fff;border-radius:10px;padding:9px 14px;text-decoration:none;font-weight:600}</style>';
  $o.=gad_visita_form($u,0);
  $o.='<script>(function(){var T='.$j($ocup).',H='.$j($cfg['horas']).',DIAS='.$j($cfg['dias']).',BLOQ='.$j($cfg['bloq']).',HJ='.$j($hoje).',AG='.$j(date_i18n('H:i')).',AJ='.$j(admin_url('admin-ajax.php')).',V='.$j($u->user_nicename).';'
  .'function el(f,n){return f.elements[n]}'
  .'function slots(f){var d=el(f,"data").value,s=el(f,"hora");if(!d){s.innerHTML="<option value=\"\">Horário</option>";return}if(DIAS.indexOf(new Date(d+"T12:00:00").getDay())<0||BLOQ.indexOf(d)>-1){s.innerHTML="<option value=\"\">Sem atendimento</option>";return}s.innerHTML="<option value=\"\">Horário</option>";var ok=0;H.forEach(function(h){var o=document.createElement("option"),tk=T.indexOf(d+" "+h)>-1,pa=(d===HJ&&h<=AG);o.value=h;o.textContent=h+(tk?" ocupado":"");if(tk||pa)o.disabled=true;else ok++;s.appendChild(o)});if(!ok)s.options[0].textContent="Sem vagas"}'
  .'function ehData(e){var f=e.target&&e.target.form;return f&&f.classList&&f.classList.contains("gv")&&e.target.name==="data"?f:null}'
  .'document.addEventListener("change",function(e){var f=ehData(e);if(f)slots(f)},true);document.addEventListener("input",function(e){var f=ehData(e);if(f)slots(f)},true);'
  .'document.addEventListener("submit",function(e){var f=e.target;if(!f.classList||!f.classList.contains("gv"))return;e.preventDefault();var m=f.querySelector(".vm");m.style.color="";if(!el(f,"nome").value.trim()||el(f,"tel").value.replace(/\D/g,"").length<10||!el(f,"data").value||!el(f,"hora").value){m.style.color="#b71c22";m.textContent="Preencha nome, WhatsApp, dia e horário.";return}var b=f.querySelector("button");b.disabled=true;var pb=f.querySelector(".vpb"),pi=pb.firstChild,w=8,tm;b.dataset.t=b.textContent;b.textContent="Enviando…";pb.style.display="block";pi.style.width="8%";tm=setInterval(function(){w+=(90-w)*.12;pi.style.width=w+"%"},250);function fim(ok,fn){clearInterval(tm);pi.style.width="100%";setTimeout(function(){pb.style.display="none";pi.style.width="0";b.textContent=b.dataset.t;b.disabled=false;fn()},ok?550:250)}var x=new FormData(f);x.append("action","gad_visita");x.append("v",V);x.append("prod",f.dataset.p||"0");'
  .'fetch(AJ,{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){fim(!!(r&&r.success),function(){if(r&&r.success){T.push(el(f,"data").value+" "+el(f,"hora").value);m.style.color="#0a7d3b";m.textContent=r.data.msg+" ";if(r.data.wa){var a=document.createElement("a");a.href=r.data.wa;a.target="_blank";a.rel="noopener";a.textContent="Avisar no WhatsApp";m.appendChild(document.createElement("br"));m.appendChild(a)}f.reset();slots(f)}else{m.style.color="#b71c22";m.textContent=(r&&r.data&&r.data.msg)||"Não foi possível agendar. Tente de novo."}})}).catch(function(){fim(false,function(){m.style.color="#b71c22";m.textContent="Sem conexão. Tente de novo."})})},true);})();</script>';
  return $o;
}
function gad_visita_ajax(){
  $err=function($t){ wp_send_json_error(array('msg'=>$t)); };
  if(!empty($_POST['site'])) $err('Não foi possível agendar.');
  $u=get_user_by('slug',sanitize_title(wp_unslash($_POST['v']??''))); if(!$u||!gad_eh_vendedor_deco($u)) $err('Loja não encontrada.');
  $cfg=gad_ag_cfg($u->ID); if(!$cfg['ativo']) $err('O agendamento online está fechado no momento. Fale pelo WhatsApp.');
  $ip=md5($_SERVER['REMOTE_ADDR']??'x'); $k='gad_vis_'.$ip; $n=(int)get_transient($k); if($n>=5) $err('Muitos pedidos seguidos. Tente mais tarde ou fale pelo WhatsApp.'); set_transient($k,$n+1,HOUR_IN_SECONDS);
  $nome=mb_substr(sanitize_text_field(wp_unslash($_POST['nome']??'')),0,80); $tel=preg_replace('/[^0-9+() -]/','',(string)($_POST['tel']??'')); $data=sanitize_text_field($_POST['data']??''); $hora=sanitize_text_field($_POST['hora']??'');
  $obs=mb_substr(sanitize_textarea_field(wp_unslash($_POST['obs']??'')),0,300); $pid=(int)($_POST['prod']??0); $pt=''; if($pid&&get_post_type($pid)==='ga_produto'&&get_post_status($pid)==='publish'){ $cd=get_post_meta($pid,'_gad_codigo',true); $pt=get_the_title($pid).($cd?' (Ref. '.$cd.')':''); $obs=trim('Produto de interesse: '.$pt.($obs!==''?"\n".$obs:'')); }
  if($nome===''||strlen(preg_replace('/\D/','',$tel))<10) $err('Informe seu nome e WhatsApp.');
  if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$data)||!in_array($hora,$cfg['horas'],true)) $err('Escolha um dia e horário válidos.');
  $ts=strtotime($data.' '.$hora,current_time('timestamp')); if(!$ts||$ts<=current_time('timestamp')||$ts>strtotime('+61 days',current_time('timestamp'))||!in_array((int)date('w',$ts),$cfg['dias'],true)||in_array($data,$cfg['bloq'],true)) $err('Esse dia ou horário não está disponível.');
  $a=gad_agenda_get($u->ID); foreach($a as $e){ if(in_array(($e['st']??''),array('agendado','pendente'),true)&&$e['data']===$data&&$e['hora']===$hora) $err('Esse horário acabou de ser ocupado. Escolha outro.'); }
  $a[]=array('id'=>wp_generate_password(8,false),'cli'=>$nome,'tel'=>$tel,'data'=>$data,'hora'=>$hora,'tipo'=>'Visita ao showroom','obs'=>$obs,'st'=>$cfg['aprova']?'pendente':'agendado','origem'=>'loja');
  update_user_meta($u->ID,'gad_agenda',$a);
  $quando=date_i18n('d/m/Y',$ts).' às '.$hora;
  if($u->user_email) wp_mail($u->user_email,'Nova visita agendada pela loja online','Cliente: '.$nome."\nWhatsApp: ".$tel."\nQuando: ".$quando.($obs!==''?"\nObs.: ".$obs:'')."\n\nVeja na sua agenda do painel.");
  wp_send_json_success(array('msg'=>($cfg['aprova']?'Pedido de visita enviado para ':'Visita agendada para ').$quando.'! O vendedor vai confirmar com você.','wa'=>gad_wa($u,'Olá '.$u->display_name.'! Sou '.$nome.' e agendei uma visita pela sua loja para '.$quando.'.'.($pt?' Quero ver: '.$pt.'.':''))));
}
add_action('wp_ajax_nopriv_gad_visita','gad_visita_ajax'); add_action('wp_ajax_gad_visita','gad_visita_ajax');

/* ===== Configuração do atendimento online (controlada pelo vendedor) ===== */
function gad_ag_cfg($uid){
  $c=get_user_meta($uid,'gad_ag_cfg',true); if(!is_array($c)) $c=array();
  $hoje=date_i18n('Y-m-d'); $bl=array(); foreach((array)($c['bloq']??array()) as $d){ if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)&&$d>=$hoje) $bl[]=$d; } sort($bl);
  return array('ativo'=>array_key_exists('ativo',$c)?(empty($c['ativo'])?0:1):1,'aprova'=>empty($c['aprova'])?0:1,
    'dias'=>isset($c['dias'])?array_values(array_unique(array_map('intval',(array)$c['dias']))):array(1,2,3,4,5,6),
    'horas'=>!empty($c['horas'])?array_values((array)$c['horas']):array('09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00'),'bloq'=>$bl);
}
function gad_ag_horas_todas(){ return array('08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00'); }
function gad_ag_cfg_salva($u){
  $dias=array(); foreach((array)($_POST['cf_dias']??array()) as $d){ $d=(int)$d; if($d>=0&&$d<=6) $dias[]=$d; }
  $horas=array_values(array_intersect(gad_ag_horas_todas(),array_map('sanitize_text_field',(array)($_POST['cf_horas']??array()))));
  $c=gad_ag_cfg($u->ID); $bl=$c['bloq'];
  foreach((array)($_POST['cf_bloq_rm']??array()) as $d) $bl=array_values(array_diff($bl,array(sanitize_text_field($d))));
  $novo=sanitize_text_field($_POST['cf_bloq_add']??''); if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$novo)&&$novo>=date_i18n('Y-m-d')) $bl[]=$novo;
  update_user_meta($u->ID,'gad_ag_cfg',array('ativo'=>empty($_POST['cf_ativo'])?0:1,'aprova'=>empty($_POST['cf_aprova'])?0:1,'dias'=>array_values(array_unique($dias)),'horas'=>$horas?:array('09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00'),'bloq'=>array_values(array_unique($bl))));
  return '<div class="ac-msg ac-ok"><b>Atendimento online salvo.</b>'.($horas?'':' Nenhum horário marcado: usei o padrão.').'</div>';
}
function gad_ag_cfg_form($u){
  $c=gad_ag_cfg($u->ID); $nd=array('Dom','Seg','Ter','Qua','Qui','Sex','Sáb');
  $chip=function($nm,$val,$lb,$on){ return '<label style="display:inline-flex;gap:5px;align-items:center;border:1px solid #e5e5e5;border-radius:99px;padding:5px 11px;font-size:13px;cursor:pointer;background:'.($on?'#fff1ea':'#fff').'"><input type="checkbox" name="'.$nm.'" value="'.esc_attr($val).'"'.($on?' checked':'').' style="accent-color:#FF4D00">'.esc_html($lb).'</label> '; };
  $h='<details class="gd-box" style="margin-top:16px"'.(isset($_POST['gad_ag'])&&$_POST['gad_ag']==='cfg'?' open':'').'><summary style="cursor:pointer;font-weight:700;font-size:16px">⚙️ Meu atendimento online (dias, horários e bloqueios)</summary><form method="post" style="margin-top:12px">'.wp_nonce_field('gad_ag','_gag',true,false);
  $h.='<p style="margin:0 0 10px"><label><input type="checkbox" name="cf_ativo" value="1"'.($c['ativo']?' checked':'').'> Receber agendamentos de visita pela minha loja online</label><br><label><input type="checkbox" name="cf_aprova" value="1"'.($c['aprova']?' checked':'').'> Eu quero aprovar cada pedido antes de confirmar</label></p>';
  $h.='<p style="margin:0 0 4px"><b>Dias em que atendo</b></p><p style="margin:0 0 10px">'; foreach($nd as $i=>$n) $h.=$chip('cf_dias[]',$i,$n,in_array($i,$c['dias'],true)); $h.='</p>';
  $h.='<p style="margin:0 0 4px"><b>Horários disponíveis</b></p><p style="margin:0 0 10px">'; foreach(gad_ag_horas_todas() as $x) $h.=$chip('cf_horas[]',$x,$x,in_array($x,$c['horas'],true)); $h.='</p>';
  $h.='<p style="margin:0 0 4px"><b>Dias bloqueados</b> (folga, feriado, viagem)</p><p style="margin:0 0 10px">';
  foreach($c['bloq'] as $d) $h.=$chip('cf_bloq_rm[]',$d,date_i18n('d/m/Y',strtotime($d)).' ✕ (remover)',false);
  $h.='<input type="date" name="cf_bloq_add" min="'.esc_attr(date_i18n('Y-m-d')).'"> <small>escolha uma data para bloquear</small></p>';
  return $h.'<p><button class="ac-btn" name="gad_ag" value="cfg">Salvar meu atendimento</button></p></form></details>';
}

/* ===== Contador e histórico de catálogos gerados (visível para a diretoria) ===== */
function gad_cat_registra($u,$cat,$q,$tp,$tk=''){
  $lg=get_user_meta($u->ID,'gad_cat_log',true); if(!is_array($lg)) $lg=array();
  $lg[]=array('t'=>current_time('timestamp'),'c'=>mb_substr($cat,0,120),'q'=>max(0,min(999,(int)$q)),'tp'=>$tp,'k'=>$tk);
  update_user_meta($u->ID,'gad_cat_log',array_slice($lg,-100)); update_user_meta($u->ID,'gad_cat_n',(int)get_user_meta($u->ID,'gad_cat_n',true)+1);
}
function gad_cat_url($tk){ return add_query_arg('gad_cat',$tk,home_url('/')); }
add_action('wp_ajax_gad_cat_conta',function(){
  check_ajax_referer('gad_lay','n'); $u=wp_get_current_user(); if(!gad_eh_vendedor_deco($u)&&!current_user_can('ac_ver_tudo')) wp_send_json_error();
  gad_cat_registra($u,sanitize_text_field(wp_unslash($_POST['cat']??'')),(int)($_POST['q']??0),'pdf'); wp_send_json_success();
});
add_action('wp_ajax_gad_cat_salva',function(){
  check_ajax_referer('gad_lay','n'); $u=wp_get_current_user(); if(!gad_eh_vendedor_deco($u)&&!current_user_can('ac_ver_tudo')) wp_send_json_error();
  $cats=array_values(array_filter(array_map('sanitize_text_field',(array)json_decode(wp_unslash($_POST['cats']??'[]'),true)))); $ids=array_values(array_filter(array_map('intval',(array)json_decode(wp_unslash($_POST['ids']??'[]'),true))));
  if(!$cats||!$ids) wp_send_json_error();
  $lay=gad_layout_limpa(json_decode(wp_unslash($_POST['l']??'{}'),true)?:array()); $all=get_user_meta($u->ID,'gad_cats',true); if(!is_array($all)) $all=array();
  $tk=$u->ID.'-'.wp_generate_password(10,false,false); $all[$tk]=array('t'=>current_time('timestamp'),'cats'=>array_slice($cats,0,6),'ids'=>array_slice($ids,0,300),'lay'=>$lay);
  if(count($all)>50) $all=array_slice($all,-50,null,true); update_user_meta($u->ID,'gad_cats',$all);
  gad_cat_registra($u,implode(' + ',$cats),count($ids),'link',$tk); wp_send_json_success(array('url'=>gad_cat_url($tk)));
});
function gad_cat_log_html($cl){
  if(!$cl) return '<details style="margin-top:22px"><summary style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;list-style:none"><h2 style="margin:0">Catálogos gerados</h2><span style="font-weight:700;color:#B71C22;white-space:nowrap">Abrir / fechar ▾</span></summary><p class="lead" style="margin-top:12px">Nenhum catálogo gerado ainda.</p></details>';
  usort($cl,function($a,$b){ return $b['t']<=>$a['t']; }); $h='<details style="margin-top:22px"><summary style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;list-style:none"><h2 style="margin:0">Catálogos gerados <small>(últimos 15)</small></h2><span style="font-weight:700;color:#B71C22;white-space:nowrap">Abrir / fechar ▾</span></summary><table style="margin-top:12px"><tr><th>Quando</th><th>Vendedor</th><th>Categorias</th><th>Produtos</th><th>Ação</th></tr>';
  foreach(array_slice($cl,0,15) as $g) $h.='<tr><td>'.esc_html(date_i18n('d/m/Y H:i',$g['t'])).'</td><td>'.esc_html($g['u']).'</td><td>'.esc_html($g['c']).'</td><td class="n">'.(int)$g['q'].'</td><td>'.((($g['tp']??'')==='link'&&!empty($g['k']))?'<a target="_blank" href="'.esc_url(gad_cat_url($g['k'])).'">Link · abrir</a>':'PDF').'</td></tr>';
  return $h.'</table></details>';
}

function gad_cat_lista_vendedor($u){
  $all=get_user_meta($u->ID,'gad_cats',true); if(!is_array($all)||!$all) return '<h2>Catálogos criados</h2><div class="gd-box"><p class="gd-vz">Nenhum link de catálogo ainda. No catálogo aberto, clique em “🔗 Salvar e gerar link”.</p></div>';
  $h='<h2>Catálogos criados</h2><div class="gd-box">';
  foreach(array_reverse($all,true) as $tk=>$c){ $url=gad_cat_url($tk);
    $h.='<div class="gd-pe" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><span style="flex:1 1 220px;min-width:0"><b>'.esc_html(implode(' + ',$c['cats'])).'</b><br><small>'.esc_html(date_i18n('d/m/Y H:i',$c['t'])).' · '.count($c['ids']).' produtos</small></span>'
      .'<a class="ac-btn ac-peq" style="text-decoration:none" target="_blank" href="'.esc_url($url).'">Abrir</a>'
      .'<button type="button" class="ac-btn ac-peq ac-sec" data-u="'.esc_attr($url).'" onclick="navigator.clipboard.writeText(this.dataset.u);this.textContent=\'Copiado!\'">Copiar link</button>'
      .'<a class="ac-btn ac-peq ac-sec" style="text-decoration:none" target="_blank" href="'.esc_url('https://wa.me/?text='.rawurlencode('Veja o catálogo que preparei para você: '.$url)).'">WhatsApp</a>'
      .'<form method="post" style="margin:0">'.wp_nonce_field('gad_cd','_gcd',true,false).'<button class="ac-btn ac-peq ac-sec" name="gad_cat_del" value="'.esc_attr($tk).'" onclick="return confirm(\'Excluir este catálogo?\')">Excluir</button></form></div>';
  }
  return $h.'</div>';
}

function gad_ag_slots30(){ $o=array(); for($m=7*60;$m<=20*60;$m+=30) $o[]=sprintf('%02d:%02d',intdiv($m,60),$m%60); return $o; }

/* ===== Artes para redes sociais: o vendedor escolhe o produto e a arte sai com os dados dele (nome, WhatsApp, QR code) + legenda pronta ===== */
function gad_artes_painel($u){
  $sel=array_flip(array_filter(array_map('intval',(array)get_user_meta($u->ID,'gad_sel',true))));
  $ids=get_posts(array('post_type'=>'ga_produto','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC'));
  $p=array();
  foreach($ids as $id){
    $dono=(int)get_post_meta($id,'_gad_dono',true); if($dono&&$dono!==(int)$u->ID) continue;
    $img=get_the_post_thumbnail_url($id,'large'); if(!$img) continue;
    $t=wp_get_post_terms($id,'ga_categoria'); $pv=get_post_meta($id,'_gad_preco',true); $pd=get_post_meta($id,'_gad_preco_de',true);
    $p[]=array('i'=>$id,'n'=>html_entity_decode(get_the_title($id),ENT_QUOTES,'UTF-8'),'img'=>$img,'c'=>($t&&!is_wp_error($t))?$t[0]->name:'','m'=>(isset($sel[$id])||$dono)?1:0,'p'=>$pv!==''?gad_brl($pv):'','d'=>($pv!==''&&$pd!=='')?gad_brl($pd):'');
  }
  $un=get_user_meta($u->ID,'gad_unidade',true)?:'prime'; $un_n=gad_unidades()[$un]??'Alta Linha';
  $whats=preg_replace('/\D+/','',(string)get_user_meta($u->ID,'gad_whats',true)); $wa_base=''; $tel=(string)get_user_meta($u->ID,'gad_whats',true);
  if($whats){ if(strlen($whats)<=11) $whats='55'.$whats; $wa_base='https://wa.me/'.$whats.'?text='; }
  $ig=(string)get_user_meta($u->ID,'gad_ig',true); $ig=trim(preg_replace('#^https?://(www\.)?instagram\.com/#i','',$ig),'/@ ');
  $v=array('nome'=>$u->display_name,'cargo'=>(string)get_user_meta($u->ID,'gad_cargo',true)?:'Vendedor Decoração','tel'=>$tel,'wa'=>$wa_base,'ig'=>$ig,'cidade'=>(string)get_user_meta($u->ID,'gad_cidade',true),'end'=>(string)get_user_meta($u->ID,'gad_end',true),'loja'=>gad_loja_url($u),'logo'=>gad_logo_url($un),'foto'=>(get_user_meta($u->ID,'gad_foto',true)?gad_foto_url($u):''),'un'=>$un_n);
  $j=wp_json_encode(array('prods'=>$p,'v'=>$v,'capas'=>array_map(function($f){return plugins_url('assets/capas/'.basename($f),__FILE__);},gad_capas_lista()),'minhas'=>array_values(gad_capas_minhas($u->ID))),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
  $b=plugin_dir_url(__FILE__).'assets/';
  $css='<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@500;600&display=swap" rel="stylesheet"><style>.gar{font-family:inherit}.gar-top{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:0 0 14px}.gar-top input[type=search]{flex:1;min-width:200px;padding:10px 14px;border:1px solid #e5e5e5;border-radius:99px;font-size:14px}.gar-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px}.gar-c{display:flex;flex-direction:column;gap:4px;text-align:left;background:#fff;border:1px solid #e7e1d8;border-radius:14px;padding:8px;cursor:pointer;font:inherit}.gar-c:hover{border-color:#B71C22}.gar-im{display:block;aspect-ratio:1;background:#f4f1ec;border-radius:10px;overflow:hidden}.gar-im img{width:100%;height:100%;object-fit:contain;display:block}.gar-c b{font-size:13px;line-height:1.25;color:#141414}.gar-c small{color:#6b6560;font-size:12px}.gar-c em{font-style:normal;font-weight:700;font-size:12px;color:#fff;background:#B71C22;border-radius:99px;padding:5px 10px;align-self:flex-start;margin-top:2px}#gar-m{position:fixed;inset:0;background:#fff;z-index:99999;display:none;align-items:stretch;justify-content:stretch;padding:0}.gar-box{background:#fff;border-radius:0;max-width:none;width:100%;height:100vh;height:100dvh;max-height:none;overflow:hidden;padding:12px;box-sizing:border-box;display:grid;grid-template-columns:minmax(0,3fr) minmax(320px,1fr);grid-template-rows:minmax(0,1fr);gap:14px}.gar-prev{background:#eee8dd;border-radius:12px;display:flex;align-items:center;justify-content:center;padding:12px;min-height:0;min-width:0;overflow:hidden}.gar-ct{min-height:0;overflow-y:auto;padding:0 6px 24px 2px}.gar-cw{position:relative;display:flex;line-height:0;max-width:100%}#gar-cv{max-width:100%;max-height:calc(100vh - 56px);max-height:calc(100dvh - 56px);width:auto;height:auto;border-radius:6px;box-shadow:0 6px 24px rgba(0,0,0,.18);touch-action:none;cursor:default}#gar-sel{position:absolute;display:none;border:2px dashed #FF4D00;box-sizing:border-box;border-radius:6px;pointer-events:none;z-index:3;box-shadow:0 0 0 1px rgba(255,255,255,.7)}.gar-hint{font-size:13px;color:#6b6560;margin:10px 0 0;line-height:1.4}.gar-ct label{display:block;font-weight:700;font-size:13px;margin:10px 0 4px}.gar-ct select,.gar-ct input[type=text],.gar-ct textarea{width:100%;box-sizing:border-box;padding:9px 12px;border:1px solid #d9d2c6;border-radius:10px;font:inherit;font-size:14px}.gar-ct textarea{min-height:170px}.gar-ck{display:flex;gap:14px;flex-wrap:wrap;margin:10px 0}.gar-ck label{display:inline-flex;gap:6px;align-items:center;font-weight:600;margin:0}.gar-bt{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.gar-bt button{border:0;border-radius:99px;padding:11px 18px;font-weight:700;cursor:pointer;font-size:14px;background:#B71C22;color:#fff}.gar-bt button.s{background:#fff;color:#141414;border:1px solid #d9d2c6}#gar-x{position:fixed;right:18px;top:14px;background:#fff;border:1px solid #d9d2c6;border-radius:99px;width:38px;height:38px;font-size:20px;cursor:pointer;z-index:2}.gar-wrap{position:relative;max-width:none;width:100%;height:100%}@media(max-width:820px){.gar-box{grid-template-columns:1fr;grid-template-rows:minmax(0,46%) minmax(0,1fr);overflow:hidden}#gar-cv{max-height:40vh}}</style>';
  $h=$css.'<div class="gar"><div class="gd-how" style="background:#fff8ec;border:1px solid #f0c987;border-radius:12px;padding:12px 16px;margin:0 0 14px"><b>Artes para redes sociais</b><br>Escolha um produto: a arte sai pronta com o seu nome, WhatsApp e QR code, em formato Story, Feed ou quadrado, mais a legenda para copiar e colar.</div>';
  $h.='<div class="gar-top"><input type="search" id="gar-q" placeholder="Buscar produto ou categoria"><select id="gar-cat" style="padding:10px 14px;border:1px solid #e5e5e5;border-radius:99px;font-size:14px;max-width:100%"><option value="">Todas as categorias</option></select><label style="display:inline-flex;gap:6px;align-items:center;font-size:13px;font-weight:600"><input type="checkbox" id="gar-so" checked> Só os da minha loja</label><span id="gar-n" style="font-size:13px;color:#6b6560"></span></div><div class="gar-g" id="gar-g"></div></div>';
  $h.='<div id="gar-m"><div class="gar-wrap"><button type="button" id="gar-x" aria-label="Fechar">×</button><div class="gar-box"><div class="gar-prev"><div class="gar-cw"><canvas id="gar-cv" width="1080" height="1920"></canvas><div id="gar-sel"></div></div></div><div class="gar-ct"><h3 id="gar-tit" style="margin:0 0 4px;font-size:17px"></h3>'
   .'<label for="gar-pp">Produto da arte (pode trocar a qualquer momento)</label><select id="gar-pp"></select>'
   .'<label for="gar-f">Formato</label><select id="gar-f"><option value="story">Story / Reels (1080×1920)</option><option value="feed">Feed (1080×1350)</option><option value="quad">Quadrado (1080×1080)</option></select>'
   .'<label>Produtos na arte</label><div id="gar-r2" style="display:none;gap:6px;align-items:center;margin-bottom:6px"><select id="gar-p2" style="flex:1;min-width:0"></select><button type="button" class="s gar-rm" data-n="2" title="Excluir este produto">Excluir</button></div><div id="gar-r3" style="display:none;gap:6px;align-items:center;margin-bottom:6px"><select id="gar-p3" style="flex:1;min-width:0"></select><button type="button" class="s gar-rm" data-n="3" title="Excluir este produto">Excluir</button></div><button type="button" id="gar-add" class="s" style="margin:0 0 8px">+ Inserir produto</button>'
   .'<label for="gar-lg">Logo</label><select id="gar-lg"><option value="auto">Logo automático (pelo fundo)</option><option value="branco">Logo branco</option><option value="preto">Logo preto</option><option value="campanha">Logo da campanha (importar)</option></select><div id="gar-lcw" style="display:none;margin:4px 0"><input type="file" id="gar-lc" accept="image/*"> <small id="gar-lcn"></small></div>'
   .'<label for="gar-fd">Fundo da arte</label><select id="gar-fd"><option value="cor">Cor lisa com a foto em quadro</option><option value="foto">Foto do produto em tela cheia</option></select>'
   .'<div id="gar-dgw" style="display:none"><label for="gar-dg">Degradê (intensidade): <span id="gar-dgv">95</span>%</label><input type="range" id="gar-dg" min="0" max="100" value="95" style="width:100%"><label for="gar-dc">Cor do degradê</label><input type="color" id="gar-dc" value="#0a0a0a" style="width:100%;height:38px;padding:2px;border:1px solid #d9d2c6;border-radius:10px;background:#fff"></div>'
   .'<label for="gar-e">Estilo (cor)</label><select id="gar-e"><option value="escuro">Escuro (padrão Alta Linha)</option><option value="claro">Claro</option><option value="vermelho">Vermelho</option></select>'
   .'<label for="gar-bgc">Cor do fundo</label><input type="color" id="gar-bgc" value="#39393B" style="width:100%;height:40px;padding:2px"><label for="gar-tx">Textura do fundo</label><select id="gar-tx"><option value="lisa">Liso</option><option value="grao">Textura (grão)</option><option value="madeira">Textura (madeira)</option></select><label>Imagem de fundo</label><div id="gar-bgs" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px"></div><input type="file" id="gar-bgf" accept="image/*" hidden>'
   .'<div class="gar-ck"><label id="gar-prl"><input type="checkbox" id="gar-pr" checked> Mostrar preço</label><label><input type="checkbox" id="gar-qr" checked> QR code</label></div>'
   .'<label for="gar-qd">O QR code leva para</label><select id="gar-qd"><option value="loja">A minha loja online</option><option value="whats">Meu WhatsApp (com o produto)</option></select>'
   .'<p class="gar-hint"><b>Arraste</b> qualquer item da arte para mudar de lugar. Toque nele para ajustar o tamanho.</p><div id="gar-szw" style="display:none"><label for="gar-sz">Tamanho: <span id="gar-szn"></span></label><input type="range" id="gar-sz" min="30" max="250" value="100" style="width:100%"><button type="button" id="gar-del" class="s" style="margin:6px 0">Excluir este item</button></div><div id="gar-zw" style="display:none"><label for="gar-z">Zoom da foto dentro do quadro: <span id="gar-zv">100</span>%</label><input type="range" id="gar-z" min="100" max="300" value="100" style="width:100%"></div>'
   .'<label for="gar-t">Chamada extra na legenda (opcional)</label><input type="text" id="gar-t" placeholder="Ex.: Promoção só até domingo!">'
   .'<label for="gar-leg">Legenda para copiar</label><textarea id="gar-leg"></textarea>'
   .'<div class="gar-bt"><button type="button" id="gar-bx">⬇ Baixar arte</button><button type="button" id="gar-bs" class="s">Compartilhar</button><button type="button" id="gar-bc" class="s">Copiar legenda</button><button type="button" id="gar-bl" class="s">Refazer legenda</button><button type="button" id="gar-rs" class="s">Restaurar posições</button></div><p id="gar-msg" style="min-height:20px;margin:8px 0 0;font-weight:700;color:#1a7f37"></p></div></div></div></div>';
  $h.='<script>var GAR='.$j.';</script><script src="'.esc_url($b.'qrcode.js?v='.GAD_V).'"></script><script src="'.esc_url($b.'artes.js?v='.filemtime(__DIR__.'/assets/artes.js')).'"></script>';
  return $h;
}
