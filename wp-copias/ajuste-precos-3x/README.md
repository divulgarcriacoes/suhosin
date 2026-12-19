# Ajuste de preços +10%, 3x sem juros e Pix direto 5% (19/12/2026)

Decisão do Walter: sem taxa de parcelamento no checkout. Em vez disso, +10% nos preços do site todo (Giftbrand incluso),
divulgar "3x sem juros" (parcelado vendedor já ativo no painel do Mercado Pago, custo 9,60%) e Pix direto com 5%.

## O que mudou no site
1. **Motor de preços** (`wp-content/plugins/dc-price-engine/dc-price-omnitek.php`, função `dcprice_calculate_for_product`):
   no fim da função, antes do `return $r;`, entrou o trecho de `motor-precos-ajuste-global.patch.php`.
   Opção `dcprice_ajuste_global` (10 = +10%; 0 desliga). O plugin inteiro não está neste repositório.
2. **mu-plugin** `wp-copias/mu-plugins/dc-ajuste-10-uma-vez.php`:
   liga o ajuste, regrava os preços da loja em lotes (fila do motor), limpa o cache (WP Rocket + giftbrand),
   define `DC_CR_PIX_DESC = 5` (Pix direto, snippet 120936), acerta o título do gateway `bacs`,
   desliga o desconto nativo do Pix do Mercado Pago (para não duplicar) e mostra os avisos de 3x sem juros
   (loja, página do produto abaixo do total, vitrine Giftbrand, opção de cartão no checkout).

## Como desfazer
- Preços: opção `dcprice_ajuste_global` = 0 e rodar a regravação de preços do motor.
- Pix direto de volta a 3%: tirar o `define( 'DC_CR_PIX_DESC', 5 )` do mu-plugin e ajustar o título do `bacs`.
