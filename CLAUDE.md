# Projeto "Bom dia" · lojas de clientes da Divulgar

O usuário fala português. Não pergunte de novo o que está aqui.

# PADRÃO PARA CRIAR UMA LOJA (leia primeiro; não pergunte o que está aqui)
Primeiro identifique o tipo e siga SÓ o passo a passo dele. Pergunte apenas o que falta (nome, e-mail, telefone). Nunca invente método, nunca escreva no site fora do passo, e sempre termine com cache limpo e conferido.
| Pediu | Tipo | Onde está o passo a passo |
|---|---|---|
| "escola", "Ouro Moderno", "igual à SAYS" | A) Escola | abaixo |
| cliente com subdomínio `<cliente>.giftbrand.com.br` | B) Loja Giftbrand (Alta Linha ou Turismo) | seção "Regra de ouro ao subir um subdomínio" e "Modelos" |
| rede Franquear (Pizzarazzo, Tripin) | C) Franquear | seção Pizzarazzo / `dc-franquear*.php` |
Só no tipo B se pergunta o padrão de produtos (Alta Linha ou Turismo). No tipo A não se pergunta: são sempre os 125 do Padrão das franquias.

## A) Escola do Ouro Moderno (padrão fixo; SAYS e GNIUS, 17-18/12/2026)
Sem perguntar o padrão de produtos: escola = os 125 produtos do "Padrão das franquias" (1456), igual à SAYS. Não pergunte nada que está aqui; peça só nome, e-mail e telefone.
1. Criar o arquivo `wp-content/mu-plugins/dc-ouro-<nome>-uma-vez.php`, cópia de `dc-ouro-says-uma-vez.php` (trocar nome, e-mail, slug, telefone). Ele cria o usuário (papel `escola`, metas `omx_*`) e chama `dcom_loja_garantir_cat($uid)`, que cria a subcategoria `franquia-<slug>` sob OURO MODERNO (1450) com os 125 produtos. NÃO criar categoria solta com `create-term`, NÃO mexer em produtos, NÃO usar `dcal_lojas`. Testar com `php -l` antes de gravar.
2. Senha: o script gera uma senha aleatória que ninguém vê. O usuário define a senha em Usuários > editar > "Definir nova senha" > Atualizar usuário (o conector não troca senha).
3. Login do cliente: `https://ouromoderno.giftbrand.com.br/my-account-2/entrar-escola/`. NUNCA `wp-login.php?redirect_to=...dc-painel-comercial` (essa tela é só do administrador e dá "The requested page does not exist").
4. Logos: a escola sobe no painel dela (Minha conta > Enviar logos). Ou por script `*-logos-uma-vez.php` gravando os 6 campos `omx_logo*` (modelo: `dc-ouro-says-logos-uma-vez.php`).
5. Cache: abrir `https://ouromoderno.giftbrand.com.br/?bpurge7=<código novo>` (cada código roda uma vez; confira a opção `dc_purge7_<md5 dos 10 primeiros>` = ok). Tem que ser NO DOMÍNIO DA LOJA: no `divulgarcriacoes.com.br` não limpa a loja. Conferir com `curl` sem parâmetro: `last-modified` novo e `logo-<escola>` no HTML. O conector não limpa cache nem roda WP-CLI.
6. A loja fica em `ouromoderno.giftbrand.com.br/<slug>/`. O logo entra nas fotos dos produtos que têm molde (macro Corel, `dc-corel-molde.php`).
- SAYS: usuário 420, cat 1492. GNIUS: usuário 421 (rafael@gniusensino.com.br), cat 1494, `/gnius`.

## Onde as lojas ficam
- `giftbrand.com.br` é um domínio estacionado no WordPress do `divulgarcriacoes.com.br`. Toda loja de cliente é um **subdomínio** (`<cliente>.giftbrand.com.br`) montado **dentro desse mesmo WordPress**, pelo conector **Divulgarcriacoes**.
- **Nunca** instale WordPress nem EMCP num subdomínio novo, e não peça isso ao usuário. O conector de cada cliente não existe: tudo é feito pelo conector Divulgarcriacoes (mu-plugins em `wp-content/mu-plugins/`, páginas e produtos do site principal).
- Antes de gravar um mu-plugin, teste a sintaxe com `php -l` (um erro de sintaxe derruba o site e o conector).
- Depois de cada mudança no ar, peça a limpeza do cache (WP Rocket + giftbrand) à thread "Limpar o cache da giftbrand".

## Regra de ouro ao subir um subdomínio
**A primeira pergunta é: QUAL PADRÃO DE LOJA É?** Existem dois padrões de produtos:
1. **Padrão Alta Linha** (categoria "Padrão das franquias", ID 1456; no futuro haverá um padrão de móveis).
2. **Padrão Turismo** (categoria "Padrão · Turismo", ID 1479, para agências de turismo).

## Modelos
- **Padrão Alta Linha** → modelo `altalinhamoveis.giftbrand.com.br`, feito por `dc-altalinha-lojas.php`. Uma loja nova é uma entrada no filtro `dcal_lojas` (nome, host, slug, `cat_n`, `fr` negativo, `fonte` = categoria de produtos). O sistema cria a categoria própria, copia a página inicial da Casafinna (página 109107), e cria o painel de logos e cores (menu PAINÉIS). Exemplo: `dc-lojas-agaxtur-schunk.php` (Schunk, `fr` -6).
- **Padrão Turismo** → produtos da categoria "Padrão · Turismo" (1479). Lojas **Giftbrand** em subdomínio usam o mesmo sistema acima (`fonte` = 1479) e a página inicial é a **cópia inteira** da página da Tripin (regra do usuário, 16/12): selo "Loja oficial", grade de 4 fotos, "Personalize do seu jeito" (sacola, estojo, nécessaire, porta-moedas), as 3 faixas de vantagens, botões de categoria e as seções de produtos. Só trocam a marca e as cores. Como: a home da loja chama `dcom_vitrine_html()` (plugin dc-ouro-moderno, `includes/vitrine-escola.php`) com a conta 359 da Tripin só para marcar o segmento Turismo (ver `dcag_vitrine` em `dc-lojas-agaxtur-schunk.php`). Não use o layout Casafinna (banner, ícones, faixa de vantagens) em loja Turismo. A loja `franquear.giftbrand.com.br/tripin-viagens/` é o modelo visual e de produtos do Turismo, mas é da rede Franquear: **loja Giftbrand NÃO vira unidade da Franquear nem redireciona para `franquear.giftbrand.com.br`** (o usuário recusou, 16/12). O endereço da loja fica no subdomínio dela.

## Lojas feitas
- Schunk: padrão Alta Linha (`schunk.giftbrand.com.br`), `fr` -6.
- Agaxtur: padrão Turismo (`agaxtur.giftbrand.com.br`), `fr` -5. Mesmo arquivo: `dc-lojas-agaxtur-schunk.php`.

## Armadilha da Hostinger
Ao criar o subdomínio no hPanel, a Hostinger cria a pasta `public_html/<sub>/` com uma página "Em breve" (`default.php`) e aponta o subdomínio para ela. Enquanto for assim, o subdomínio mostra "Em breve", e a pasta também esconde o endereço `/<sub>/` no site principal.
- **Correto:** no hPanel, a pasta do subdomínio deve ser `public_html` (como Casafinna e Cast). Aí o `.htaccess` da raiz cuida de tudo.
- **Contorno (16/12, Agaxtur e Schunk):** `public_html/<sub>/index.php` que carrega o WordPress da raiz (modelo: `public_html/schunk/index.php`) **e** um `.htaccess` na mesma pasta que manda tudo que não é arquivo para o `index.php` (modelo: `lojas/htaccess-subdominio.txt` nos arquivos do projeto). Só o `index.php` deixa abrir a página inicial; sem o `.htaccess`, produto, carrinho e arquivos dão 404. Enquanto a pasta for subpasta, o mu-plugin `dc-lojas-links-subpasta.php` troca os links internos por `/?product=slug`, `/?pagename=cart` e `/?dcpn=1&prod=sacola` (personalizador) e as fotos de `/wp-content` pelo site principal, e a loja já funciona; **apague esse arquivo quando a pasta virar `public_html`**. O conector Divulgarcriacoes não grava `.htaccess` (protegido), então esse arquivo precisa ser salvo pelo Gerenciador de Arquivos da Hostinger.

## Estado em 16/12/2026 (fim do dia) e o que falta
Cópias dos arquivos do site estão em `wp-copias/` (mu-plugins e `matriz.php`); o site no ar é a fonte da verdade, estas cópias são backup. Os arquivos `*-uma-vez.php` já rodaram e podem ser apagados do site.

**Lojas Giftbrand em subdomínio:** Agaxtur (Turismo), Schunk, RVR (Alta Linha), CVC (Turismo, cabeçalho azul-marinho #0B1F5E). Pastas dos subs ainda em subpasta (`index.php` + `dc-lojas-links-subpasta.php`): quando a pasta virar `public_html`, apague esse mu-plugin e as pastas `agaxtur`, `schunk`, `cvc`, `rvr`. Não testado daqui: HTTPS de agaxtur/schunk/cvc (proxy bloqueia). O usuário NÃO quer mudar o ambiente (`update_environment`).

**Pizzarazzo (cliente da rede Franquear, Padrão Alta Linha + produtos de pizza):** conta 408, categoria 1487, cor #E36942, unidades 409 a 413 (Rio Preto, Cuiabá, Severínia, Olímpia, Franchising), logos por cor do produto (`omx_logo_p_<cor>`, `dc-ouro-logo-mockup.php`). Tudo em `giftbrand.com.br/pizzarazzo/` (nunca "franquear" no endereço): `dc-0-tripin-no-giftbrand.php` trata a requisição por dentro como Franquear, troca o domínio na saída e usa o cookie `dcpz`. Loja por unidade: `giftbrand.com.br/pizzarazzo/<unidade>/` (cookie `dcpu`, faixa com o nome, `dc-pizzarazzo-unidade.php`); o pedido grava `_dc_unidade_id`/`_dc_unidade_nome`. "Pizzarazzo Teste" (414-416) foi apagada.
- Painel da Matriz (`matriz.php`, em `wp-content/plugins/dc-ouro-moderno/includes/`): coluna "Unidades" com card por unidade (Painel, Loja, acesso, pedidos/valor). Os pedidos da unidade somam por conta dela ou por `_dc_unidade_id`. Cuidado: `wc_get_orders` com `meta_query` aqui devolveu TODOS os pedidos (causou "6 pedidos · R$ 7.360,94" repetido); confira sempre `get_meta('_dc_unidade_id')` no resultado.
- `dc-entrar-como-unidade.php`: botão Painel entra como a unidade só com Matriz/admin logado (token de uso único). Fluxo logado não testado.
- `dc-unidades-reset-email.php`: "esqueci a senha" das contas filhas vai para o `billing_email` real da unidade (logins @giftbrand não têm caixa). Envio real não testado.
- E-mails das lojas e contato comercial: sempre @giftbrand, nunca divulgar.

**Falta / conferir:** compra de teste pela loja de uma unidade (soma no painel); login e redefinição de senha das unidades; e-mail da CVC (NÃO enviar ainda, é do Walter); categoria 1484 sem uso; PNGs temporários `lojas/pizzarazzo/` já removidos do repo.

**Regra de segurança:** edição sem parêntese já derrubou o site 2 vezes. Teste com `php -l` e, no site, com um `zz-lint-tmp.php` (`token_get_all(..., TOKEN_PARSE)`, buscado com `?z=$RANDOM` e apagado depois). Se cair: renomear o arquivo para `.off` no Gerenciador de Arquivos da Hostinger.

## Erros que já custaram horas (18/12/2026, GNIUS): não repetir
- Ler este arquivo ANTES de qualquer coisa. O usuário fala português e não quer perguntas sobre o que está aqui. Respostas curtas; só faça o que foi pedido; não escreva no site sem pedido claro; "pare" é parar.
- Escola não é loja Alta Linha nem Turismo: é usuário `escola` + categoria via `dcom_loja_garantir_cat`. Eu criei categoria solta (`create-term`) e mexi nos produtos por engano; tive de desfazer (`rollback-change`).
- O usuário diz "só os produtos" = os 125 do Padrão das franquias, que a categoria da escola já traz. Não atribuir produtos à mão.
- Login que cai em "The requested page does not exist" = link com `redirect_to=...dc-painel-comercial`, não senha errada. Confirmar no Wordfence: `wp_wflogins` (`loginOK`) e `wp_wfhits` (referer).
- Cache: limpar no domínio da loja (`ouromoderno.giftbrand.com.br/?bpurge7=<código novo>`), não em `divulgarcriacoes.com.br`. A página sem parâmetro pode estar velha mesmo com `?z=$RANDOM` mostrando certo: sempre conferir SEM parâmetro (`last-modified` e `logo-<escola>` no HTML). Dizer "limpei" só depois de conferir.
- Não afirmar o que a tela do usuário mostra sem ver a imagem ou testar (eu disse que o "G" ainda aparecia quando era cache velho). Playwright já vem instalado e abre `ouromoderno.giftbrand.com.br` para conferir a loja.
- Os logos faltando (vertical colorido para fundos claros, vertical branco) não impediram o logo de entrar nas fotos.
