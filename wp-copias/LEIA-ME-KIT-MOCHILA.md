# Cópia dos arquivos do kit mochila + camiseta (19/12)

O site no ar (divulgarcriacoes.com.br, wp-content) é a fonte oficial. Esta pasta é só uma cópia para uso em outro computador.

## Arquivos
- mu-plugins/dc-turismo-sacola.php: personalizador (kit, mochila, tamanhos, preço por faixa, medidas da camiseta)
- mu-plugins/dc-turismo-compra.php: compra e carrinho (produto KITMOCHILA, mínimo 10, soma dos tamanhos = quantidade)
- mu-plugins/dc-altalinha-painel.php: cartões de informação do kit/mochila e bloco de telefone/Instagram
- mu-plugins/dc-personalize-home.php, dc-ouro-produtos-coluna.php, dc-ouro-painel-extras.php: cartão e coluna do kit
- plugins/dc-min-order-qty-v2/dc-min-order-qty-v2.php: editado com o filtro `dc_moq_min_qty` antes do return em `min_qty_for_product`. Se o plugin for atualizado, refazer.

## Como o kit funciona
- Produto WooCommerce 123875, SKU KITMOCHILA, oculto, faixas 10/25/50 un = R$ 30,41 / 27,37 / 26,00.
- Cores: união da Spot (92910) e XBZ (BP0001), estoque >= 10, cor repetida (mesmo hex) fica uma só.
- Tamanhos IP/IM/IG/IGG e P/M/G/GG; a quantidade é a soma dos tamanhos.
- Depois de qualquer mudança no site: limpar WP Rocket e cache da giftbrand.
