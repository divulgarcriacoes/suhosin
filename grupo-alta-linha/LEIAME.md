# Grupo Alta Linha — plugin ga-decoracao

- `ga-decoracao/` — código-fonte do plugin (v2.5.6). `ga-decoracao-v2.5.6.zip` — pronto para instalar (Plugins > Enviar plugin).
- v2.5.6: "Estoque geral" no painel da diretoria (aba Decoração do /painel/ E no Painel de cada vendedor de decoração; qualquer vendedor pode editar, não só diretor): lista todos os produtos, busca, filtro por categoria e "só em estoque"; marcar abre a quantidade e salva na hora (ajax gad_estoque_set); vale para todos os vendedores. NÃO testado no site.
- v2.5.6: caixa "Estoque" no produto (Em estoque + quantidade que abre ao marcar; metas _gad_estoque e _gad_estoque_qtd) e selo "EM ESTOQUE · N un." na loja. NÃO testado no site.
- v2.5.6: botão "+ Importar capa" no catálogo (envia JPG/PNG/WEBP, fica salva na lista do vendedor, meta gad_capas_up, funciona também no link público); foto do card do vendedor (.vd img) sem recorte (contain). corrigido: botão Importar capa agora clica. NÃO testado no site.
- v2.5.2: catálogo PDF dentro do painel do vendedor: menu "Catálogos em PDF" + botão em cada categoria do Painel; escolhe categoria, marca produtos (entram na hora), layouts prontos/salvos (user meta gad_layouts), Baixar PDF. Estilo Divulgar (#FF4D00, Poppins/Roboto). Ainda não testado no site.
- v2.5.2: barra de progresso e botão "Enviando…" ao confirmar a visita na loja (testado com Playwright).
- v2.5.2: campos dos formulários do painel do vendedor modernizados (data, hora em lista de 30 em 30 min, listas, foco laranja).
- v2.5.2: contador e histórico de catálogos na Diretoria (Gestão de vendedores: total, coluna por vendedor, últimos 15 com PDF/Link); botão "Salvar e gerar link" no catálogo (link público ?gad_cat=TOKEN com os produtos e o layout salvos) e lista "Catálogos criados" para o vendedor (abrir, copiar, WhatsApp, excluir). Metas gad_cats, gad_cat_log, gad_cat_n. NÃO testado no site (só sintaxe PHP/JS).
- v2.5.2: botão antigo "Gerar catálogo (PDF)" (loja inteira) em Minha loja de decoração agora leva ao novo "Catálogos em PDF".
- v2.5.2: atendimento online controlado pelo vendedor (aba Agenda de clientes > "Meu atendimento online"): liga/desliga, dias da semana (ex.: sem domingo), horários, dias bloqueados, aprovar cada pedido (status pendente com Aprovar/Recusar). A loja só oferece os dias livres escolhidos por ele (lista de dias, sem dias cheios). Meta gad_ag_cfg.
- v2.5.2: formulário de visita reescrito para funcionar em qualquer ordem de carregamento (eventos no documento) e com horários já na lista; testado no navegador (Playwright).
- v2.5.2: formulário de visita nunca recarrega a página (trava o envio nativo); só envia pelo script.
- v2.5.2: corrige horários que não apareciam nos formulários de visita dos cartões de produto (script rodava antes dos cartões existirem).
- v2.5.2: "Agendar visita" também em cada produto da loja (grava "Produto de interesse" na agenda) e formulário mais compacto (todos os campos com o título escrito dentro (sem rótulo em cima), dia e horário lado a lado).
- v2.5.2: removido o texto "Consulte-nos" dos produtos da loja e do catálogo (campo "Texto abaixo do produto" agora vem vazio).
- v2.5.2: sanfona "Agendar visita" na loja online (nome, WhatsApp, dia, horário livre; sem domingo; 60 dias): grava na agenda do vendedor (tipo Visita ao showroom, selo "pedido pela loja online"), avisa por e-mail e oferece link de WhatsApp ao cliente. Horários 09-12 e 14-17 fixos (gad_visita_horas).
- v2.5.2: corrige quebra de página do catálogo (botão/rodapé caíam na página seguinte): página A4 de altura fixa, imagem do produto flexível, sem página em branco no fim.
- v2.5.2: nome do arquivo ao salvar o PDF = "Catálogo - Vendedor - Categorias" (troca o título da página antes de imprimir).
- v2.5.2: botão do WhatsApp do catálogo em cinza escuro (#303B3E) com o logo do WhatsApp e texto "Quero este".
- v2.5.2: catálogo com várias categorias de uma vez (ex.: Mesas de jantar + Poltronas, numeração contínua, seções por categoria) e categoria "Pronta entrega" (itens do showroom do vendedor) no catálogo e no painel.
- v2.5.2: catálogo com numeração dos produtos (01, 02…) e botão "Quero este · WhatsApp" em cada produto (abre conversa com o vendedor com nº, nome, Ref. e link da foto). Opções ligáveis/desligáveis no layout.
- v2.5.2: fundo da capa (liso/grão/madeira) e escolha de imagem de capa (pasta ga-decoracao/assets/capas/*.jpg, as 5 capas de Natal geradas no Magnific já estão na pasta).
- `pacotes-importacao/` — ZIPs de produtos/fotos (Catálogo > Importar). Usar: `pacote-heitor-nomes-reais-v1` (86 produtos com Ref.), `pacote-fotos-decoracao-v2-sem-genericos`, `pacote-correcao-fotos-recortadas-v1` (marcar "Trocar fotos"). Os `styllus` são de outros fornecedores; o `fotos-decoracao-v1` é antigo (recria nomes genéricos, não usar).

## Estado
- v2.5.2: menu do Vasco = Minha loja + Meu perfil (completo: foto, banner, contatos, endereço, redes) + Sair; aba "Minha loja de decoração" no /painel/ da Alta Conexão (sem editar o plugin dela), vendedor só de decoração (Vasco) não vê indicações/prêmios; showroom de pronta entrega (selo, quantidade, só na loja dele). Ainda NÃO instalada nem testada no site real.
- v2.5.2: menu do vendedor de decoração = Painel (dashboard: KPIs, produtos por categoria, novidades, pronta entrega), Agenda de clientes (WhatsApp, Google Agenda), Minha loja, Meu perfil. Dados da agenda em user meta gad_agenda.
- v2.5.2: painel do diretor da decoração fica na aba "Decoração" do painel da Alta Conexão (quem tem ac_ver_tudo); a página do admin só tem aviso e atalhos. Vendedores = papel ga_vendedor OU meta gad_unidade.
- O site bloqueia edição de arquivos (DISALLOW_FILE_EDIT): instalar sempre por ZIP.

## Pendências
- (Conferido em 03/12 no banco do site) Todos os produtos publicados já têm foto e nenhum tem nome numerado: Cama/Conjunto/Modular/Cabeceira 01–xx genéricos estão na lixeira e já foram substituídos pelos nomes reais. Falta só conferir Poltrona Eva duplicada (ID 290).
- REGRA DO DONO (03/12): subir dos catálogos só o que NÃO existe no site (mesmo nome + mesma categoria = pula; nunca duplicar). TODOS os catálogos já foram importados (pacotes em pacotes-importacao/, total ~1.300 produtos): Mempra 2025, Herval, Criativa, Molufan, Buriti, Rivatti, Rudnick, Manuela, Pollo Decor + Pollo 2026, Legfatto, Zomer, Matos e Lopes, Jowanel, Artizo, Art Ferro, VIP, Ease, Marcobin, RPS. Mempra 2024 = mesmo fornecedor do 2025 (pulado). Novas categorias criadas: Cadeiras de escritório, Área externa, Infantil, Estantes e escritório, Homes e painéis de TV, Espelhos. Sobras opcionais: biombos/painéis da Pollo, puffs/cadeiras da Criativa, sofás Herval, nomes comerciais dos códigos MH.
- PRÓXIMOS: revisão final de TODAS as fotos com o dono (ambiente/recortes ruins/resquícios de texto: Zomer, Jowanel, VIP, Pollo Felicitá/Ágata/Prosperitá/Pavarotti, Aparador Veredas; o dono edita as ruins); depois recurso "Ver no meu ambiente" nas Poltronas (sobrepor poltrona recortada na foto do cliente).
- Catálogos de fornecedores (25 PDFs) foram enviados ao Drive em 03/12; só o Herval (Estofados_Catalogo_2026) traz camas/cabeceiras. Categoria Camas tem apenas 6 produtos publicados.
- QR code (mapa ou loja online?), ícones de categoria (Magnific, enviar SVGs).
- Conferir se o Vasco aparece onde não deve no painel da diretoria da Alta Conexão.

### v2.5.6 (ajuste de lugar)
Estoque geral: card "Estoque geral" na coluna da direita do painel do vendedor (acima de Pronta entrega) e item "Estoque geral" no menu da esquerda, que abre a tabela. Na diretoria continua no fim da página Decoração.

### v2.5.6 (marca no estoque)
Tabela do Estoque geral ganhou coluna **Marca** (editável, salva na hora) e filtro por marca. Meta `_gad_marca` (uso interno; NUNCA exibida no site público). Na 1ª abertura do painel, `gad_marcas_aplicar()` preenche as marcas a partir de `ga-decoracao/marcas.csv` (1.309 produtos, gerado dos ZIPs por fornecedor; produtos dos pacotes heitor/fotos-decoracao/correção ficam sem marca). Também há campo "Marca" na edição do produto. NÃO testado no site.
- v2.5.6: selo verde 'EM ESTOQUE · N un.' (canto direito) nos cards do painel do vendedor (categorias e novidades), ao montar a loja. NÃO testado.

### v2.5.7
Mesmo conteúdo do 2.5.6 final (estoque só no painel geral + marca + selo nos cards do vendedor); só trocou o número para não confundir com os ZIPs anteriores.

### v2.5.8
Card do painel do vendedor: 'Produtos em pronta entrega' (conta produtos, não unidades).

### v2.5.9
Card 'Produtos em pronta entrega' = produtos em estoque geral + showroom cadastrado pelo vendedor (sem contar duplicado).

### v2.5.10
Card 'Pronta entrega' da diretoria: produtos (showrooms de todos os vendedores + estoque geral da matriz, sem duplicar).

### v2.5.11
Box 'Pronta entrega (showroom)' do painel do vendedor lista também 'Estoque da matriz' (produtos em estoque geral com a quantidade), além do showroom do vendedor.

### v2.5.12
Painel do vendedor: 1º grupo 'Produtos em estoque' dentro de 'Produtos por categoria' (aberto), com os produtos do estoque da matriz e botão + Colocar na loja. Contador 'Selecionados' conta produtos distintos.

### v2.5.13
Estoque geral (painel da diretoria) em sanfona (fechada por padrão).

### v2.5.14
Links 'Importar catálogo / Importar PDF / Novo produto / Gerenciar produtos / Vendedores' no topo do painel da diretoria viraram botões legíveis (antes texto preto sobre fundo escuro).

### v2.5.15
Botões do topo da diretoria com letras brancas (fundo escuro translúcido); 'Importar catálogo' continua vermelho.

### v2.5.26
- Painel do diretor: primeira linha "Pronta entrega" (showrooms + estoque da matriz) em Produtos por categoria.

### v2.5.25
- Painel do diretor: clicar na barra vermelha de cada categoria abre os produtos (foto, nome, selo Em estoque e preço; admin clica no nome para editar).

### v2.5.24
- Painel geral: "Catálogos gerados" em sanfona (fechada por padrão).

### v2.5.23
- Loja do vendedor: preço (de/por) nos cards dos produtos que têm preço. A observação (com marca do fornecedor) não aparece.

### v2.5.22
- Loja do vendedor: clicar na foto do produto abre ampliada (foto grande, fecha clicando fora, no X ou Esc).

### v2.5.21
- Selos (nº e Pronta entrega/Em estoque) sempre na frente da foto no catálogo PDF.

### v2.5.20
- Catálogo em PDF: mostra preço (de/por) e selo "EM ESTOQUE · N un." nos cards.

### v2.5.19
- Catálogo em PDF "Pronta entrega" = showroom do vendedor + estoque da matriz (antes só showroom). Botão do catálogo aparece também só com estoque da matriz.

### v2.5.18
- Corrige o Sofá VP 06: já existia no site (ID 3329); o preço agora vai nele e a foto do ZIP não é usada.

### v2.5.17 (Natal 2026 – faltantes)
- Novo `ofertas-natal-novos.csv`: preço, "de", Em estoque e 2 un. aplicados por nome+categoria nos produtos novos (16) assim que existirem. Rodar a importação de `pacote-natal-faltantes-v1.zip` (sem "Trocar fotos") e abrir Decoração > Estoque geral.
- Não achados nos catálogos enviados: Bar London, Banqueta Haruki, Banqueta Lins baixa, Mesa lateral Half, Puff Half, Painel Home 108, Poltrona Clean/Maori, Home Ripado Slim, Console Sabrina, Artes Estofados, conjuntos Florida/Betania/Daiana, Poltrona Anna, Poltrona Costela.

### v2.5.16 (Natal 2026)
Catálogo Natal 2026 (PDF, 89 ofertas) cruzado com o site: 24 produtos casaram (41 ofertas; conjuntos mesa+cadeiras viram 1 produto com o menor preço e obs. com as variações). ofertas-natal.csv (id;preco;preco_de;obs) é aplicado UMA vez ao abrir o Estoque geral: grava _gad_preco/_gad_preco_de/_gad_preco_obs e marca Em estoque com 2 un. (só se ainda não tinha quantidade). Coluna Preço no estoque + campos de preço na edição do produto. Preço NÃO aparece no site público. Fotos do PDF não usadas. cruzamento-natal-2026.xlsx = 89 ofertas com SIM/NÃO. 48 ofertas não estão no site (IMCAL, Volttoni, Artes Estofados, Star Bella etc.): aguardam PDFs dos fornecedores. NÃO testado no site.
