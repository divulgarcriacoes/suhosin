# Projeto "Bom dia" · lojas de clientes da Divulgar

O usuário fala português. Não pergunte de novo o que está aqui.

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
