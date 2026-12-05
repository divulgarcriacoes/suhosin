# Regras fixas deste projeto

## Cache das lojas Gift (OBRIGATÓRIO)

Cada loja Gift tem o PRÓPRIO cache do WP Rocket (pasta separada por subdomínio).
Limpar o cache do divulgarcriacoes.com.br NÃO limpa as outras. O usuário já ficou
irritado várias vezes por isso: nunca mandar "dar F5" antes de limpar.

Lojas: casafinna, cast, ambient, wyda, ouromoderno (todas `*.giftbrand.com.br`) e `giftbrand.com.br`.

Toda vez que mudar produto, categoria, SKU, logo/mockup (`_dcmk`), preço ou layout que
apareça nessas lojas:

1. Limpar o cache de TODAS as lojas acima: página inicial, `/loja/` e `/produto/<slug>/`
   (função `rocket_clean_files` com as URLs de cada host).
2. Um snippet PHP ativo no site (id 122342, "SKU nas lojas da Gift") já faz isso sozinho
   ao salvar produto ou meta `_dcmk`. Mas alteração direta no banco (update-rows) NÃO dispara
   o gancho: nesse caso limpar na hora, trocando a chave da opção `dc_sku_cache_vN` (vN+1)
   no snippet e acrescentando as URLs afetadas.
3. Conferir com curl SEM `?x=` (a URL normal, que é a que o cliente vê) e olhar o
   `last-modified`. Testar só com `?x=aleatorio` engana, porque ele fura o cache.
4. Cast, Ambient e Wyda não abrem do sandbox (proxy bloqueia): dizer isso claramente.

## Outros

- Mudar a direção do logo só no produto pedido (campo `q` do `_dcmk`); nunca em regra global.
- O usuário não quer conversa de commit/GitHub repetida. Grupo Alta Linha: ignorar, a pedido dele.
