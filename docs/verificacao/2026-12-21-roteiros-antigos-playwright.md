# Roteiros antigos refeitos com Playwright — AL_XAVIER, pacote 1.3.2, pt-BR oficial

Data: 21/12/2026. Contas `.teste`, dados fictícios. Cópia antes: `C:\Projetos\Prometheus-Joomla-copias\2026-12-21_2006`.

## Entrega 1 (Base) — `entrega-1.md`

| Passo | Resultado | Observação |
| --- | --- | --- |
| T-01 | Passou | Entrada com Figtree e "ISI SVP · Firjan SENAI". |
| T-02 | Passou | Menu mostra "Prometheus 1.3.2 · instalado em 21.12.26" e Joomla 6.2.0 (roteiro ainda diz 1.0.0: texto desatualizado). |
| T-03 | Passou | Claro e escuro legíveis; estilo devolvido ao padrão "segue o sistema". |
| T-04 | Falhou | 30 telas a 360 px, claro e escuro: 2 rolam na horizontal (Auditoria e Auditoria › Trilha, 387/360 px): a paginação (`ul.pagination`) passa da tela. |
| D-01 | Passou | Domínio `teste_verificacao` gravado e listado. |
| D-02 | Passou | Valores A, B, C; es-ES do C vazio (mostra célula vazia, sem traço visível no texto). |
| D-03 | Passou | Valor C em Traduções pendentes (es-ES), link abre a ficha do valor 1513. |
| D-04 | Passou | Pediu motivo; B some; aparece com Situação = Inativos. |
| D-05 | Passou | Inativação de B na trilha com o motivo. |
| D-06 | Passou | Reativação com motivo; entra na trilha. |
| D-07 | Passou | BRL: "Valor protegido: o sistema depende dele e só o rótulo pode mudar." para inativar e para excluir. |
| D-08 | Passou | Arrasto pela alça grava (`saveOrderAjax`); a ordem fica depois de recarregar. |
| E-01 | Passou | coord.teste não vê "Excluir definitivamente" (nem Novo/Inativar, só leitura). |
| E-02 | Passou com ressalva | Data de hoje pelo calendário recusada ("Campo inválido: Data da cotação", PEN-224); digitada 21.12.26, gravou com quem registrou. |
| E-03 | Passou | "Não dá para excluir: há registros que dependem deste…" com o link "Cotações desta moeda: 1". |
| E-04 | Passou | Pediu motivo, excluiu o valor A, trilha com o motivo. |
| B-01 | Passou | Feito com a Empresa nº 1 (o roteiro cita o valor C). |
| B-02 | Passou | Faixa "Em edição por Coordenação Fictícia desde…", campos só leitura, cadeado na lista. |
| B-03 | Passou | Encerrado com motivo; sai da lista; entra na trilha. |
| B-04 | Divergiu do roteiro | O roteiro espera recusa; o 1.3.2 gravou ("Registro salvo."), porque ninguém alterou o registro depois (regra atual do `PosseDaFicha`). Texto do roteiro desatualizado. |
| B-05 | Passou com ressalva | Vigência de 1 min (calendário recusado, digitada); sessão 1 sem sinal 130 s; sessão 2 gravou; sessão 1 recusada com "Outra pessoa alterou este registro…", valores atuais e o digitado na tela. Vigência devolvida a 15. |
| P-01 | Passou com ressalva | Calendário recusado ("A data de início não é válida."); digitada 22.12.26: vale hoje 16, a de 12 agendada, na trilha. |
| P-02 | Passou | Vigência cancelada; na trilha. |
| P-03 | Passou | Detalhe do evento: Rótulo (pt-BR), Valor C → Valor C alterado. |
| P-04 | Passou | Filtros de período (calendário aceitou), pessoa e ação: 8 linhas; CSV com as mesmas 8; sem botão de excluir. |
| G-01 | Não se aplica | Tentar excluir o grupo Coordenação apaga um grupo real (e os de baixo) se a proteção falhar; não rodei sem o seu ok. |
| G-02 | Não se aplica | Mesmo motivo, grupo Leitor. |
| G-03 | Passou | Recusa: "A exclusão definitiva só pode ser concedida ao grupo do perfil Administrador…"; nada gravado. Ao Salvar, a mensagem termina em "Erro: %s" (achado). |
| G-04 | Passou | Trilha: "Permissão alterada", Grupos Leitor → Equipe técnica. Devolvido a Leitor. |
| G-05 | Passou | Menu do leitor sem Regras, Configuração, Auditoria, Termos; URL direta das Regras: 403. |
| G-06 | Passou | "Esta senha aparece em vazamentos de dados conhecidos e não pode ser usada." |
| S-01 | Passou | Aviso de saúde no painel, citando as regras dos plugins de usuário. Religado. |
| S-02 | Passou | Aviso de saúde no painel. Religado. |
| I-01 | Passou | Termo fictício gravado e listado. |
| I-02 | Passou | Prévia: 0 novos, 0 com sinônimos, 1 do cadastro fica como está; sem nada a importar, não há botão Importar; o termo continua. |
| I-03 | Passou | Baixou `prometheus-termos.zip` com `docs/termos/dicionario.json`, que traz o termo de I-01 (o roteiro fala em `dicionario.json` solto). |

## Entrega 2 (Cadastros) — `entrega-2.md`

Dados já existiam (ABI e GDT da rodada anterior); onde o passo cria o que já existe, adaptei e digo como.

| Passo | Resultado | Observação |
| --- | --- | --- |
| U-01 | Não se aplica | Passo da atualização 1.0.0 → 1.1.0; e o `admin.teste` recebe 403 em Extensões (achado já relatado). O roteiro fala em 1.1.0 (desatualizado). |
| U-02 | Passou | Domínio da entrega 1, valores, vigências e trilha continuam. |
| U-03 | Passou | A exclusão definitiva continua só no grupo Administrador (`{"22":1}` no ativo). |
| U-04 | Passou | Grupo Cadastros com Empresas, Contratos anteriores, Contatos, Colaboradores, Filas por área. |
| C-01 | Passou | "CNPJ inválido: confira as 14 posições e os dígitos verificadores."; digitado continua. |
| C-02 | Passou | ABI já existia: escolhi a CNAE 2930-1/01 na ABI; sigla ABI só leitura ("Gerada pelo sistema…"); segmento Indústrias de transformação travado. |
| C-03 | Passou | "Este CNPJ já está cadastrado: abrir a empresa." com link (o link é `task=empresa.edit`, que faz check-out; ver achado). |
| C-04 | Passou | "Matriz encontrada: Alfa Beta Indústria Ltda (ABI)…" com link, durante a digitação. |
| C-05 | Passou | "Nova unidade desta matriz" veio com raiz, razão social, porte, tipo e CNAE; unidade 0002-62 com ABI, recuada na lista. |
| C-06 | Passou | Sigla ABI2. |
| C-07 | Passou | Unidade EC; a matriz herdou EC e a unidade ficou recuada sob ela. |
| C-08 | Passou (adaptado) | GDT já existia: o CNPJ em minúsculas e com espaços foi recusado como "já cadastrado" (prova a normalização); a busca `a1b2c3d4` acha a GDT. |
| C-09 | Passou | Segmento virou Informação e comunicação; os filtros acertam; CNAE devolvida. |
| C-10 | Passou | ZO excluída com motivo; a S.A. recebeu ZO2; a 99.000.111 cadastrada de novo voltou a ZO. |
| C-11 | Passou | Ficha só leitura com título, aviso exato, selo "Inativada em"; barra Mais ações (Reativar) e Fechar; admin também com Excluir definitivamente; sem bloqueio; leitor só Fechar. |
| C-12 | Passou | Mesmo diálogo; reativa; ficha volta a editar (a tela vai para a lista depois). |
| C-13 | Passou | Excluída pela ficha com motivo, trilha com o motivo, volta à lista; coord não tem Excluir. |
| K-01 | Passou (adaptado) | Na ABI o quadro diz "Não: prospecção Aceita…" (a S-3 é dela); refiz na Epsilon (EC): "Sim: sem contrato anterior nem prospecção Aceita nos últimos 3 anos." |
| K-02 | Falhou | Contrato anterior não grava com data nenhuma: a data do calendário dá a página "Ocorreu um erro. 0 Campo inválido: Data"; digitada dd.mm.aa (ou dd/mm/aaaa) dá "Data do contrato inválida." (achado). |
| K-03 | Falhou / Passou por SQL | Mesmo bloqueio. Para seguir, criei os dois contratos fictícios por SQL na EC: a matriz e a unidade passaram a "Não: contrato anterior de 15.07.25, dentro dos últimos 3 anos." |
| K-04 | Passou | "A data do contrato não pode ser futura." (com a data de amanhã do calendário; ver achado sobre a data trocada). |
| K-05 | Falhou | Bloqueado pela data; não deu para conferir a recusa do número repetido nem o IST EDI. |
| K-06 | Passou | Lista com empresa e sigla; filtros de situação, origem e busca funcionam. |
| K-07 | Passou | Só leitura com o número no título, aviso de quem/quando/motivo, Mais ações › Reativar e Fechar; reativado volta a editar. A barra de preenchimento diz "Tudo pronto para salvar" na ficha só leitura (achado menor). |
| N-01 | Passou com texto diferente | Recusa diz "Finalidade do tratamento: Uma das opções deve ser selecionada" (validação do navegador), não "Escolha a finalidade do tratamento."; o aviso de CPF aparece. |
| N-02 | Passou | "Informe o e-mail ou o telefone: ao menos um." |
| N-03 | Passou | Gravou ("Item salvo com sucesso.", mensagem diferente das outras fichas); aba Contatos (1) com o cargo. |
| N-04 | Passou | Trilha: E-mail "[dado pessoal]" antes e depois; nenhum e-mail aparece. |
| N-05 | Passou | Aba Contatos (2). |
| N-06 | Passou | Recusa listando "Contatos ligados à empresa: 2" e "Prospecções: 3", com link. |
| N-07 | Passou | Só leitura com o aviso; Mais ações só Reativar; recusa "A empresa está inativa: reative-a antes…"; depois de reativar a ABI2, reativa e volta a editar. |
| R-01 | Falhou | Pedido criado e e-mail no Mailpit, mas o link de confirmação leva ao login do site: o contato não tem conta, então não há como confirmar (achado). |
| R-02 | Falhou | Bloqueado pela R-01 (pedido Pendente; só há Invalidar). |
| R-03 | Falhou | Mesmo motivo da R-01 (não criei o segundo pedido). |
| R-04 | Falhou | Bloqueado; o item "Pedidos de privacidade" aparece no menu do `admin.teste`. |
| R-05 | Passou | Diálogo: "Não se desfaz…", pede motivo; Cancelar não muda nada. |
| L-01 | Passou | "Quem é apto precisa de conta de acesso para aceitar a delegação."; sem a aptidão, grava. O rádio mostra "Nunca/Sim" em vez de "Não/Sim" (achado). |
| L-02 | Passou (adaptado) | lider1 já tem colaborador: "Essa conta de acesso já é de outro colaborador."; com a área de apoio IA Cognitiva, o Líder Um entrou na posição 1. |
| L-03 | Passou (adaptado) | Líder Dois com apoio em Modelagem e Simulação: posição 1 dela; IA Cognitiva não mudou. |
| L-04 | Passou | Líder Dois entrou na posição 2 da IA Cognitiva; a ficha mostra "IA Cognitiva · Condução 2 de 2"; trilha "Entrada na fila". |
| L-05 | Passou | Inativado sai, o Dois sobe para 1; reativado volta no fim (2). |
| L-06 | Passou | Conta de acesso desabilitada para o coord. |
| L-07 | Passou com texto diferente | A sessão 2 vê "Em edição por Coordenação Fictícia desde…" (o roteiro diz "Em reordenação por…"). |
| L-08 | Passou | Reserva encerrada com motivo; a sessão 2 gravou; a sessão 1: "A fila mudou desde que você a abriu: nada foi gravado…". |
| L-09 | Passou | Pede motivo, grava; trilha "Ordem da fila 2,1 → 1,2" com o motivo; Voltar à ordem automática devolve a ordem. |
| L-10 | Passou | "A fila IA Cognitiva · Condução está sendo reordenada por Coordenação Fictícia desde Segunda, 21 Dezembro 2026 20:39: nada foi gravado." |
| L-11 | Passou | Diálogo com o nome da fila e Cancelar / Fixar / Manter; Cancelar não grava; Fixar põe "Ajuste manual" nos dois; Manter tira. |
| A-01 | Passou | Leitor: listas sem botões; fichas de empresa, contrato e contato só leitura com o nome no título e só Fechar. |
| A-02 | Passou | URL de edição abre só leitura, sem bloqueio. |
| A-03 | Passou | "Você não tem acesso a área administrativa deste site." |
| A-04 | Passou | Coord: Novo e Inativar, sem Anonimizar; inativar e reativar com motivo. |
| M-01 | Passou | 13 telas a 360 px, claro e escuro, nenhuma rola (sem contato anonimizado, por causa da R-04). |
| M-02 | Passou | Aviso "Matriz encontrada" e Subir/Descer cabem a 360 px. |

## Entrega 3a (Triagem e Apresentação) — `entrega-3a.md`

| Passo | Resultado | Observação |
| --- | --- | --- |
| U-01 | Passou | Pacote 1.3.2; demandas 1.2.2, prospecções 1.4.2 e delegação 1.1.2 instalados e ativos (roteiro diz 1.2.0: texto desatualizado). |
| U-02 | Não se aplica | Passo da atualização para o 1.2.0. Os dados das entregas 1 e 2 seguem em uso nesta rodada (empresas, contratos, contatos, filas, domínio, vigências). |
| U-03 | Não se aplica | Mesmo motivo do U-02 (conferência pós-atualização). |
| U-04 | Passou | Coord: Entrada, Delegação, Cadastros, Configuração, Auditoria e Regras › Dispensas. |
| U-05 | Passou | pmo achou Cadastros › Empresas pelo menu; "Delta Épsilon Ltda" gravou com sigla DE em ~3 s. CNPJ usado: 55.666.778/0001-26, porque o do roteiro já está com a Zeta Ômega S.A. (entrega 2). |
| T-01 | Falhou | Todo campo e coluna das telas testadas têm um ⓘ só; o resumo abre ao passar o mouse e fecha ao sair. Mas Regras › Parâmetros mostra o código "RN-25" na lista (o roteiro proíbe código de regra na tela). O foco por teclado no ⓘ não abriu o resumo na minha medição (a confirmar à mão). |
| T-02 | Passou | "0 de 1 obrigatórios preenchidos · Faltam: Porta de entrada Ir"; salvar vazio lista os campos com "Ir" e os marca como inválidos. |
| T-03 | Passou | Filtros abertos no computador, etiqueta "Etapa: Triagem ×" por filtro; 9 colunas, 18 ordens; "Colunas" esconde e mostra Temperatura; a 360 px, filtros recolhidos e lista em cartões. |
| T-04 | Falhou | A janela "Dados da prospecção" minimiza (barra no canto, 340×83), restaura, maximiza e fecha. Mas os blocos dela (Empresa, Pessoas, Qualificação…) não têm o triângulo para recolher (sem `data-prometheus-bloco`). Pode ser texto desatualizado do roteiro, se o acabamento tirou o recolher dessa janela. |
| D-01 | Passou | ABI-004/2026 em Triagem. Data pelo calendário recusada ("0 Campo inválido: Data do contato realizado"); dd.mm.aa gravou (achado 2). |
| D-02 | Passou | "Prospecção anterior: Uma das opções deve ser selecionada". |
| D-03 | Passou | "2 de 16 respondidas · Faltam: 3…16 Ir"; Ir foca a 3. |
| D-04 | Passou | "Respostas gravadas: a qualificação foi preenchida."; Dentro do perfil, IAC, apoio SCF e MS, PD&I. |
| D-05 | Passou | Nova versão e "Publicar esta versão" funcionam; a resposta do D-04 continua com o texto da v2. Texto original devolvido (versão 4 em uso). A versão arquivada abre sem barra nem Fechar (achado 6). |
| D-06 | Passou | "Nenhuma das anteriores" deu "Avaliar na reunião semanal" e a pendência "Decisão da Coordenação". O Líder vê a decisão travada; a Coordenação gravou "Seguir com a prospecção" e a pendência saiu. "Software unicamente digital…", o exemplo do roteiro, dá "Fora do perfil" (texto desatualizado). |
| F-01 | Passou | Com a janela aberta pelo Líder Um, o Líder Dois vê "Em edição por Líder Fictício Um desde …"; fechada a janela, libera; o ponto focal gravou. |
| F-02 | Passou | Coord tentou mudar com o ponto focal desmarcado: "O status não mudou… falta cumprir: Ponto focal da empresa Ir"; status ficou em Triagem. |
| F-02b | Passou | "Mudar para Apresentação" desabilitado e "2 de 6 feitos". |
| F-03 | Passou | "Status mudado fora do quadro; a exceção está no histórico."; Histórico: "Mudança de status fora do quadro" com o motivo. Líder não vê a ação; pela URL, 403. |
| F-04 | Passou | "Requisito dispensado nesta prospecção."; a dispensa encerra sozinha ao mudar de etapa. |
| F-04b | Passou | Coord e admin encerram com motivo ("Dispensa encerrada."); a pendência volta. O pmo (grupo da dispensa) vê a dispensa da coord sem caixa de seleção (não encerra a dos outros). |
| F-04c | Passou | Situação (ativas 1, encerradas 3), Requisito, Concedida por e ordem por motivo funcionam. A busca não acha pelo número da prospecção (ABI-007, ABI-008): só por código do requisito e motivo (achado 8). |
| F-05 | Passou | A 360 px: "Etapa 3 de 7 · Demanda(s) identificada(s) · desde 21.12.26", 2 botões de etapa feita, sem rolagem; a janela da etapa mostra "Saiu de Triagem em 21.12.26 às 21:00, por Coordenação Fictícia" e os campos. |
| F-06 | Passou | A tag nova gravou; na segunda prospecção a busca achou a existente e não criou outra (um só valor no domínio). |
| G-01 | Passou | Fila IAC com carga "N de 20", alinhamento e "Sugerido" no primeiro abaixo do limite. |
| G-02 | Passou | Limite 1: sem justificativa, "Justificativa: obrigatória para quem está com a carga cheia…"; com ela, "Condução delegada". Parâmetro devolvido a 20. |
| G-03 | Passou | Designado foi para o fim da fila; e-mail "Delegação da condução da prospecção ABI-004/2026 aguarda sua resposta" (o roteiro diz "Condução da prospecção…": texto desatualizado). Idioma inglês não testado (não troco idioma de conta). |
| G-04 | Passou | Contador "1" no menu; tela de resposta com o resumo; "Delegação aceita: você é o Líder da prospecção."; 6 de 6 feitos e o Líder novo no cabeçalho. O Histórico da ficha mostra só "Alteração", sem dizer que foi o aceite da delegação. |
| G-05 | Passou | Cancelar e recusar pedem motivo; e-mails "…cancelada" ao designado e "…recusada" a quem delegou; o Líder não mudou. A pendente da Coordenação fica na aba "Pendentes de resposta" (a aba inicial "Aguardando você" vem vazia). |
| G-06 | Passou | ABI-004 em Apresentação; Líder Dois com carga 1 em Filas por área e em Delegar. |
| G-07 | Passou | Líder Um vê o aviso do redirecionamento sem botão; Líder Dois vê "Assumir a condução" e vira Líder. |
| G-08 | Passou | Com limite 1, todos "Cheia" e "Exige justificativa"; a janela "Fila de IA Cognitiva esgotada" diz "A decisão é da gestão e fica registrada como exceção", pede Decisão e Justificativa e grava. A exceção vai à trilha, mas não ao Histórico da ficha. Parâmetro devolvido a 20. |
| A-01 | Passou | Gravou; "Percepções gravadas em 21.12.26 às 21:03. Com atraso". Datas pelo calendário recusadas; dd.mm.aa gravou. |
| A-02 | Passou | Pasta e canal contados como feitos. |
| A-03 | Passou | Quente, "12 × fator 1,0 = 12,0 (Quente a partir de 7)"; o campo Temperatura da seção Enquadramento é travado; mudou para Demanda(s) identificada(s). O Histórico não mostra o recálculo (só "Mudança de status"). A data do resumo nem pelo botão "Hoje" do calendário gravou (achado 2). |
| B-01 | Passou | PTAX real em 0,5 s: 5,6807, fechamento de 18/12/2026, fonte PTAX. Gravar com a data do calendário: "0 Campo inválido: Data da cotação"; com dd.mm.aa gravou (achado 2). |
| B-02 | Passou | Em 0,3 s: "O serviço do Banco Central não está acessível agora. Digite a cotação ou tente de novo mais tarde."; gravou digitada. Parâmetro devolvido. |
| B-03 | Não se aplica | Exige mudar o tempo de sessão da Configuração Global (`configuration.php`), proibido nesta rodada. |
| B-04 | Não se aplica | Depende do B-03. |
| B-05 | Não se aplica | Opcional e exige esperar perto de 1 hora conectado. |
| P-01 | Passou | Leitor consulta lista e ficha sem nenhum botão de ação. |
| P-02 | Passou | "Você não tem acesso a área administrativa deste site." |
| P-03 | Passou | 403 "Você não tem permissão para acessar isto." |
| M-01 | Passou | 18 telas a 360 px, claro e escuro (lista, registrar, questionário, fichas em Triagem e Apresentação, janelas, Delegar, Minhas delegações, Dispensas, Versões): nenhuma rola. Responder não entrou (não havia delegação pendente no momento). |

## Acabamento da 3a — `entrega-3a-acabamento.md`

| Passo | Resultado | Observação |
| --- | --- | --- |
| U-01 | Passou | Pacote 1.3.2, componentes ativos (o roteiro cita 1.2.1: texto desatualizado). |
| U-02 | Passou | Prospecções, delegações (aceita, canceladas, recusada), dispensas e Histórico da 3a seguem como ficaram. |
| U-03 | Passou | "Decisão da Coordenação" (código `decisao_coordenacao`) com 3 valores, os 3 protegidos. |
| U-04 | Passou | `cotacao.ptax_url` recusa `http://` e IP ("Endereço https de um site com nome (não um número de IP)…"); `temperatura.minimo_quente` recusa 100000 e aceita 7,5. Valores devolvidos (7 e o endereço do Banco Central). |
| S-01 | Não se aplica | Exige mudar o tempo de sessão da Configuração Global (`configuration.php`). |
| S-02 | Passou | O menu do usuário mostra "Sem uso: a sessão termina em 15 minutos" e "Limite de hoje: às 13:23". O limite cai amanhã (entrada às 21:2x): "de hoje" confunde depois das 8 horas da noite (achado 10). Parte opcional (1 hora) não feita. |
| R-01 | Passou | Sem campo Líder; o painel diz "Você (Líder Fictício Um), até a delegação aceita". |
| R-02 | Passou | admin.teste: sem Líder, "Líder Responsável: Uma das opções deve ser selecionada" e a descrição volta; com o Líder Dois, grava e a ficha o mostra; "Líder com delegação aceita" continua pendente. |
| E-01 | Passou | O botão vira "Salvar e encerrar como Não aderente"; grava como Não aderente, Histórico em nome da Coordenação. Não achei, além do botão, um aviso escrito de que salvar encerra (a confirmar à mão). |
| E-02 | Passou | Vazia: "A decisão não foi gravada… falta cumprir: Encaminhamento registrado na justificativa da aderência Ir", a decisão volta na janela, fica em Triagem; com texto, vai para Não aderente. |
| E-03 | Passou | Pendência "Decisão da Coordenação" antes; depois de "Seguir", some e fica em Triagem. |
| E-04 | Passou | Líder não vê o campo da decisão; fora da Triagem a decisão aparece travada para a Coordenação. |
| E-05 | Não se aplica | Não há prospecção gravada no 1.2.0 com essa decisão. |
| A-01 | Passou | "No ISI": visita e ambientes aparecem obrigatórios e o envio é barrado; "On-line": somem e grava. |
| A-02 | Passou | Linha própria "Resumo enviado à empresa"; recusa "…falta cumprir: Resumo enviado à empresa Ir"; com a data (digitada dd.mm.aa), muda. |
| X-01 | Passou | "Prospecção encerrada em 21.12.26 como Não aderente", sem Mudar; só Observações tem Editar; Histórico abre. |
| X-02 | Passou | Líder e Coordenação: "Prospecção encerrada: só as Observações se editam." |
| X-03 | Passou | Grava; quem abre ao mesmo tempo vê "Em edição por Coordenação Fictícia desde…". |
| T-01 | Passou | Coord e admin: só leitura, "Quem responde: Líder Fictício Dois, o Líder da prospecção", sem botões. |
| T-02 | Passou | Líder responde e a temperatura recalcula (12 para 10 pontos). |
| T-03 | Passou | "Só o Líder da prospecção responde às questões da temperatura." |
| G-01 | Passou | Sem botão na barra nem rádio; "Designar" no sugerido delega sem justificativa; e-mail chegou ao designado. |
| G-02 | Passou | "Exige justificativa" na linha; recusa com "Ir"; com o texto, delega; dois cliques rápidos geraram uma delegação só (conferido no banco). Não confirmei que a linha escolhida fica marcada após a recusa. |
| G-03 | Passou | E-mail "Delegação da prospecção ABI-015/2026 cancelada pelo sistema", motivo "Cancelada pelo sistema: a prospecção foi encerrada como Não aderente". O encerramento só gravou com a data digitada (achado 2). Idioma inglês não testado. |
| G-04 | Passou | Ao trocar a área para IA Cognitiva, a sugestão fechou (cancelada) e o aviso saiu da ficha; nenhum e-mail. A primeira tentativa (área principal igual a uma de apoio) foi recusada só com "Confira os campos da seção", sem dizer o campo (achado 11). |
| C-01 | Passou | "Alfa Beta Indústria Ltda (ABI) · RJ"; cada item do quadro com a linha de explicação. |
| C-02 | Passou | Texto diz até quando vale a dispensa; motivo vazio: "Informe o motivo."; o mesmo na exceção, que devolve o status escolhido. |
| C-03 | Passou | Líder só leitura no alto da janela Pessoas. |
| M-01 | Passou | A Coordenação, só com o grupo Leitor, abriu Dispensas e encerrou a dela com motivo. Grupo devolvido. |
| M-02 | Passou | Em português: UF, Valor (números em ordem, textos depois) e Empresa dos Contatos ordenam nos dois sentidos. Inglês não testado (não troquei idioma de conta). |
| M-03 | Passou | `http://` e IP recusados; com o endereço falso, "O serviço do Banco Central não está acessível agora…"; leitor na busca: "Você não tem permissão para buscar a cotação na PTAX neste cadastro." Parâmetro devolvido. |
| M-04 | Não se aplica | Nenhuma conta `.teste` abre Sistema › Fluxos de trabalho (403 para o admin.teste); mexer exige um Super User. |
| M-05 | Não se aplica | A conta `semprosp.teste` não abre Registrar demanda (volta ao painel); a preparação da seção 4 era do Joomla descartável. |
| M-06 | Passou | "Indústria!" gravou como `industria_2`, sem recusar. O caso da tag inativa não testado. |
| P-01 | Passou | Leitor: fichas encerrada e em Triagem sem Editar, Preencher, Mudar ou Designar. |
| P-02 | Passou | Não entra na administração. |
| M-07 | Passou | Fichas em Triagem, Apresentação e encerrada, janela Triagem com o aviso, Delegar ("Designar" cabe) a 360 px: nenhuma rola. A pílula da sessão não aparece com "Sessão N min" na barra inferior, só "Menu de Usuário" (a confirmar à mão). |

## Entrega 3b — `entrega-3b.md`

Preparação: sete demandas registradas por `lider1.teste` (ABI-018 a ABI-024) e levadas pela exceção da Coordenação aos status da tabela. P-1 = ABI-018 (id 19), P-2 = ABI-019, P-3 = ABI-020, P-4 = ABI-021, P-5 = ABI-022, P-6 = ABI-023, P-7 = ABI-024 (id 25). Os dois Líderes já estavam aptos a executar.

| Passo | Resultado | Observação |
| --- | --- | --- |
| U-01 | Passou | Tudo ativo. Versões de hoje: pacote 1.3.2, Prospecções 1.4.2, Regras 1.4.2, Delegação 1.1.2, Configuração 1.3.2, Empresas 1.3.2 (o roteiro cita o pacote 1.3.0: texto desatualizado). |
| U-02 | Passou | Conferido no banco: o fluxo Prospecção tem 24 transições, com Definir fomento, Proposta, Em avaliação, Recusar e Desistir. A tela Sistema › Fluxos de trabalho dá 403 ao `admin.teste` (como no acabamento da 3a). |
| U-03 | Passou | Coluna "Dispensável pela trilha" com ⓘ; só `data_apresentacao_formal` e `visita_e_ambientes` em "Sim". A coluna Requisito mostra o código (`causa_principal`), não o nome. |
| U-04 | Passou | Os seis domínios novos existem. Não conferi os cadeados um a um. |
| V-01 | Passou | Valor R$ 450.000,00, só leitura; cabeçalho e janela "Valor da prospecção" com "Ponto médio da estimativa rápida" e "(R$ 380.000,00 + R$ 520.000,00) ÷ 2". A data pelo calendário foi recusada ("Campo inválido: Data da apresentação formal"); digitada dd.mm.aa, passou (achado 2). |
| V-02 | Passou | Aviso "Ao salvar, a Coordenação recebe um aviso por e-mail" acima de R$ 400.000,00 e some abaixo; a ficha diz "A Coordenação foi avisada por e-mail em 21.12.26 às 21:25"; e-mail "ABI-018/2026: estimativa acima do ticket médio" a `coord.teste`, com faixa, ticket e link; Histórico com "Sistema · Aviso por e-mail". |
| V-03 | Passou | Regravar a mesma faixa não mandou e-mail; R$ 530.000,00 mandou o segundo. |
| V-04 | Não se aplica | Exige desligar o envio de e-mail na Configuração global (`configuration.php`). Por isso a P-1 seguiu com R$ 530.000,00 (Valor R$ 455.000,00) em vez de R$ 540.000,00. |
| V-05 | Passou | P-1: "Justificativa estratégica Não se aplica: o Valor não fica abaixo do mínimo". P-2 (R$ 125.000,00): justificativa pendente; nenhum e-mail. |
| T-01 | Passou | Antes: "Completa", com contratação e propriedade intelectual em "Ainda sem dado · Não atende". Depois: selo "Simplificada" e os quatro critérios com valor, limite e "Atende". |
| T-02 | Passou | Com a justificativa, "4 de 4 feitos · Tudo pronto" e "Mudar para Definir fomento" habilitado, sem a data formal. Não conferi o texto exato "Dispensado pela trilha simplificada". |
| T-03 | Passou | 8 meses: "Completa" e a data formal volta a pendente; 5 meses: "Simplificada" e a mudança para Definir fomento aconteceu sem a data. |
| T-04 | Passou | Valor ordena como número nos dois sentidos (R$ 125.000,00 < R$ 300.000,00 < R$ 455.000,00 < R$ 490.000,00); sem faixa, "a calcular"; filtro Trilha "Simplificada" traz só a P-2; Etapa "Definir fomento" traz P-2 e P-3. A P-1 mostra R$ 455.000,00 (ver V-04). |
| C-01 | Passou | Foi para Definir fomento; quadro com Contratação, Papel de cada empresa e Valor por fonte. |
| C-02 | Passou | A soma avisa a diferença ("Sobram R$ 4.999,99", pelo Valor de R$ 455.000,00 do V-04); grava; Contratação "A definir" e Valor por fonte seguem pendentes; Mudar desabilitado. |
| C-03 | Passou | Fonte repetida: "Cada fonte de receita entra uma vez só, escolhida entre as ativas, com o valor em dinheiro."; papel da ABI "Cliente pagante"; 3 de 3; foi para Proposta em elaboração. |
| R-01 | Passou | Com "Sim", a cláusula aparece; grava sem ela e o quadro fica 4 de 5 com "Cláusula de propriedade intelectual acordada" pendente. O link dos sistemas é exigido já no R-01 (o roteiro o põe no R-02). |
| R-02 | Passou | Com "Não", a cláusula some; com "Sim" e a cláusula, 5 de 5 e foi para Em avaliação; parceiro "Gama Delta Tecnologia Ltda (GDT) · ISI de outro DR · R$ 50.000,00" aparece. |
| A-01 | Passou | Aviso "Aceita é status final…", valor sugerido R$ 455.000,00, barra "Faltam: Tipo da evidência, Evidência do aceite" com "Ir"; o envio foi barrado e o status não mudou. O campo de data vem com "2021-12-26" (achado 13). |
| A-02 | Passou | Evidência para em 500 caracteres; sem anexo; "Aceite gravado: a prospecção mudou para Aceita."; Histórico com a mudança em nome do Líder Fictício Um. |
| E-01 | Passou | Sem causa, barrado; com "Sem retorno", Desistência, cabeçalho com a causa e "Decidida em 21.12.26"; só Observações tem Editar. Não achei a frase de status final nesta janela (a do aceite tem). |
| E-02 | Passou | Janela só leitura com status, causa, data, lições e "Registrado por Líder Fictício Um, 21.12.26 21:31". |
| E-03 | Passou | Cancelar não gravou (continua Definir fomento); confirmando, Desistência com "Mudança de prioridade da empresa". |
| E-04 | Passou | Recusada com "Preço/orçamento". |
| E-05 | Falhou | Com Recusada, causa e data aparecem obrigatórias (somem com outro status); sem a causa, barrado. Com a causa, a exceção é recusada: "O status não mudou… falta cumprir: Data da decisão Ir", com a data sugerida e com 21.12.26 e 21/12/2026 digitados. Só passou com o valor 2026-12-21 posto direto no campo (achado 12). |
| E-06 | Passou | "Encaminhar ou coexecutar" sugere "Outro"; "Fora do perfil" sugere "Fora de perfil" e o botão vira "Salvar e encerrar como Não aderente"; gravou Não aderente com a causa. |
| E-07 | Passou | O leitor não vê Aceita, Registrar a recusa nem Registrar desistência (P-1 antes do aceite e P-2). |
| K-01 | Passou | Aviso "Prospecção Aceita: os dados das etapas anteriores ficam travados…"; em Dados só Observações tem Editar; a URL direta da seção Comercial volta à ficha com a mesma mensagem. |
| K-02 | Passou | Barra só com "Handoff"; URL direta: "A passagem à execução ainda não está completa: faltam a data de assinatura, o valor por fonte ou a receita por ano." |
| K-03 | Passou | Pelo calendário, os anos 2026 e 2027 vêm sugeridos, mas a data é recusada ao salvar; com a data digitada, "Faltam R$ 0,01" grava e a receita segue pendente; somando R$ 540.000,00, feito, e a barra ganha "Delegar a execução". |
| K-04 | Passou | "Delegar a execução: ABI-018/2026"; Líder primeiro, "Líder desta prospecção", "Sugerido", "0 de 5"; na área SCF a fila só tem ele. E-mail "Delegação da execução da prospecção ABI-018/2026 aguarda sua resposta"; quadro "Delegada a Líder Fictício Um em 21.12.26; aguarda o aceite." com "Ver a delegação"; cabeçalho "Execução · Aguarda o aceite". |
| K-05 | Passou | Filtro O quê com Condução e Execução. Recusa: "Delegação recusada. Quem delegou recebe o aviso." e e-mail "Delegação da prospecção ABI-018/2026 recusada" (o roteiro espera "recusou a execução"). Após redelegar e aceitar: "Delegação aceita: você é o responsável pela execução da prospecção." |
| K-06 | Passou | Com o limite em 1, o Líder aparece "1 de 1 Cheia", "Exige justificativa", mas como "Responsável atual · Já é o responsável: não se escolhe de novo", e a tela pede "Motivo da troca do responsável": o roteiro supõe a execução ainda não aceita (texto desatualizado). Fora da área, o Líder Dois aparece também "Cheia". Limite devolvido a 5. |
| K-07 | Passou | Data futura: "A data não pode ser futura." e a observação volta; seis itens com Feito em e Por; observação até 2.000; sem anexo; "6 de 6" e quadro "Handoff concluído" com borda verde. A data que a janela já traz é recusada ("Informe uma data válida."), e a digitada dd.mm.aa também; só o calendário funciona aqui (achado 13). |
| K-08 | Passou | Concluído: sai de Em andamento e entra em Encerradas. Desmarcar sem motivo é barrado; com motivo, "Item desmarcado; ele volta a pendente." e a P-1 volta a Em andamento. Remarquei no fim. |
| K-09 | Passou | Coordenação e Líder Dois veem os itens sem Marcar nem Desmarcar. |
| P-01 | Passou | Leitor na P-1, P-6 e P-2: nenhum Editar, Confirmar, Marcar, Delegar nem saída. As janelas que não cabem no status, abertas pela URL, dão "404 JGLOBAL_RESOURCE_NOT_FOUND", com a chave sem tradução (achado 14). |
| P-02 | Passou | `semprosp.teste`: "403 Você não tem permissão para acessar isto."; `empresa.teste`: "Você não tem acesso a área administrativa deste site." |
| M-01 | Passou | 13 telas (fichas Aceita e Desistência, seções, janelas, Delegar a execução, lista) no claro e no escuro a 360 px: nenhuma rola. As receitas viram cartões (captura `e3b/M01-contrato.png`). Não conferi o menu do Atum. |

## Acabamento da 3b — `entrega-3b-acabamento.md`

Preparação: empresa "Parceira Exemplo Instituto" (CNPJ 33.444.555/0001-81, Instituição de pesquisa) criada; quatro demandas de `lider1.teste` levadas pela exceção: Q-1 = ABI-025 (id 26), Q-2 = ABI-026, Q-3 = ABI-027, Q-4 = ABI-028 (id 29). Q-1 com faixa R$ 200.000,00 a R$ 300.000,00, 8 meses, Contratação direta e Indústria/mercado R$ 250.000,00. O `leitor.teste` não tem colaborador.

| Passo | Resultado | Observação |
| --- | --- | --- |
| U-01 | Passou | Tudo ativo; versões já à frente do roteiro (pacote 1.3.2, Prospecções 1.4.2, Regras 1.4.2, Delegação 1.1.2): texto desatualizado. |
| U-02 | Passou | A P-1 da 3b continuava Aceita, com o Líder Um, a execução aceita e o Histórico da 3b antes do D-03. |
| U-03 | Passou | Evidência do aceite sem grupo de dispensa ("Ninguém"); "valor_da_prospeccao" e "clausula_de_pi" dispensáveis pela Coordenação. |
| U-04 | Passou | "Renovação: Anual: copiada para o ano seguinte se ninguém criar a do ano"; a de R$ 400.000,00 vai de 16.12.26 a 31.12.26, "Por" Sistema, 16-12-2026 05:32. |
| U-05 | Passou | Uma só tarefa "Prometheus: renovar as vigências anuais", última execução 21-12-2026 19:36, próxima 22-12-2026 00:05. |
| U-06 | Falhou | A ação "Encerrar a prospecção" existe, mas está Permitida só para Líder Responsável e Coordenação; os outros oito grupos que têm "Executar a transição" ficam em Herdado (não permitido). O título da tela é a chave crua "com_prometheus_prospeccoes_configuration" (achado 14). |
| C-01 | Passou | "Parceiros de PD&I: Alfa Beta Indústria Ltda é a empresa principal desta prospecção e não pode ser também parceira de PD&I." com "Ir"; o digitado volta. |
| C-02 | Passou | GDT vinculada; Proposta recusada: "… Gama Delta Tecnologia Ltda já é uma empresa vinculada a esta prospecção e não pode ser também parceira de PD&I." com "Ir"; o digitado volta. A coluna Principal mostra "Nunca" para a GDT (achado 4). |
| C-03 | Passou | Proposta grava com a Parceira; vincular a Parceira é recusado: "Empresas vinculadas: Parceira Exemplo Instituto já é parceira de PD&I desta prospecção e não pode ser também vinculada." com "Ir". |
| Q-01 | Passou | "Valor da prospecção" pendente; o Líder não tem Dispensar, a Coordenação tem; "Preencher" abre a Solução técnica. |
| Q-02 | Passou | "Sim" sem cláusula: 4 de 5, cláusula pendente, "Potencial … Sim." feito. "Não": 5 de 5 e o potencial "Não."; a cláusula não some, vai para os feitos como "Não se aplica: O potencial de propriedade intelectual é Não" (diferença de texto). |
| Q-03 | Passou | Todos feitos, "Cláusula … Cláusula fictícia de PI" entre os feitos; foi para Em avaliação. |
| T-01 | Não se aplica | Exige desligar o envio de e-mail na Configuração global (`configuration.php`). |
| T-02 | Não se aplica | Depende do T-01. Com o e-mail ligado, a primeira gravação da Q-2 (R$ 380.000,00 a R$ 520.000,00) avisou a Coordenação e o "Valor da prospecção" ficou feito (R$ 450.000,00). |
| T-03 | Passou | Regravar a mesma faixa não mandou e-mail novo (um só e-mail "ABI-026/2026: estimativa acima do ticket médio"). |
| E-01 | Passou | Com "Editar" negado ao Líder: no quadro da Q-3 ele ainda vê "Preencher" (3), "Aceita", "Registrar a recusa" e "Registrar desistência"; a desistência gravou ("Encerramento gravado: a prospecção mudou para Desistência."). A tela de opções diz "Configuration saved." em inglês (núcleo). |
| E-02 | Passou | Com "Encerrar" negado: na Q-4 só o "Preencher" do Valor por fonte; nada de Aceita, recusa ou desistência. A URL direta do aceite volta com "Você não tem permissão para esta mudança de status.". Permissões devolvidas (conferido no banco: mesmos grupos de antes). |
| E-03 | Passou | Evidência sem Dispensar; valor final, data e fonte têm. A janela da dispensa pela URL abre, e gravar dá "Este requisito não se dispensa: ele está inativo ou não tem grupo de dispensa."; nenhuma dispensa criada. |
| E-04 | Passou | Q-1 Aceita ("Aceite gravado…"). Registrar demanda: Parceira "Sim. Sem contrato anterior nem prospecção Aceita nos últimos 3 anos."; ABI "Não. Prospecção Aceita dentro dos 3 anos." Cancelei sem registrar. |
| D-01 | Passou | "A execução está com Líder Fictício Um desde 21.12.26. Uma nova delegação aceita troca o responsável."; "Motivo da troca do responsável *" com ⓘ acima da Área; o Líder Um como "Responsável atual". |
| D-02 | Passou | "Motivo da troca do responsável: obrigatório para delegar a execução que já foi aceita por alguém." com "Ir"; a justificativa volta; nada delegado. |
| D-03 | Passou | E-mail ao Líder Dois; aceito; cabeçalho "Execução · Líder Fictício Dois"; Histórico: "Troca do responsável pela execução: Líder Fictício Um → Líder Fictício Dois · Troca fictícia: o responsável saiu de férias longas". |
| D-04 | Passou | Contrato da Q-1 (CT-2026-0002, R$ 200.000,00 + R$ 50.000,00, data digitada); "Delegar a execução" da Q-1 sem aviso nem campo de motivo. |
| L-01 | Passou | Em andamento sem a ABI-018 (P-1); com "Todas" ela entra; combina com Trilha; a 360 px, etiquetas "Situação: Todas" e "Minhas: Só as minhas". O filtro inclui também quem registrou a demanda. |
| L-02 | Passou | ABI-018 (execução) e as dele como Líder. |
| L-03 | Passou | "Nenhuma prospecção em que você seja o Líder, o responsável pela execução ou quem registrou a demanda. Tire o filtro Minhas para ver todas." (o roteiro não tem "quem registrou a demanda": texto desatualizado). |
| A-01 | Não se aplica | O botão "Executar Tarefa" fica desabilitado para o `admin.teste` em todas as tarefas (permissão do núcleo para rodar tarefa, só do Super User). A tarefa rodou sozinha hoje às 19:36. |
| A-02 | Passou | O calendário foi recusado ("A data de início não é válida. Escolha o dia no calendário."); digitada 01.01.27, gravou: 2026 até 31.12.26; a nova "agendada" de 01.01.27 a 31.12.27, "Por" Administrador Fictício. |
| A-03 | Falhou | Cancelada; mas a de 2026 continua até 31.12.26, não até 31/12/2027. A mensagem explica: "…em 01.01.27 a cópia automática cria a do ano novo". Provável roteiro desatualizado. Recriei a de 01.01.27 com R$ 400.000,00. Já havia uma 2027 cancelada às 19:50 de hoje ("Cancelamento fictício"), anterior a esta rodada. |
| A-04 | Não se aplica | Só depois de 02/01/2027. |
| A-05 | Passou | `execucao.limite_por_responsavel`: 5 de 04.12.26 "até 21.12.26", 1 de 21.12.26 a 21.12.26, 5 de 21.12.26 sem fim. Com duas trocas no mesmo dia, o "Até" é o próprio dia, não a véspera. |
| M-01 | Passou | Lista "Só as minhas", fichas da Q-2 e da Q-4, Delegar a execução da P-1 e a ficha do parâmetro: nenhuma rola no claro nem no escuro. As telas com recusa não foram reabertas a 360 px (a Q-1 já estava Aceita); as recusas mostraram "Ir" no tamanho normal. |

## Achados

### Defeitos do sistema

1. **Paginação rola a 360 px.** Auditoria e Auditoria › Trilha medem 387/360 px; a `ul.pagination` passa da tela. Conta `admin.teste`. Causa provável: a paginação não quebra linha no tema do Atum.
2. **Data escolhida no calendário é recusada em todas as telas (família PEN-224).** Vale até para o botão "Hoje".
   - Telas: demanda, vigência, cotação, apresentação, resumo, encerramento, aceite, contrato e solução técnica.
   - Mensagens:
     - "0 Campo inválido: Data da cotação" (e o mesmo com "Data da decisão", "Data da apresentação formal" e "Data de assinatura").
     - Na vigência: "A data de início não é válida. Escolha o dia no calendário."
   - Contas: todas.
   - O dd.mm.aa digitado passa em quase todas as telas. Exceções:
     - Contrato anterior não grava com formato nenhum ("Data do contrato inválida."), o que bloqueou K-02, K-03 e K-05 da Entrega 2.
     - No handoff é o contrário: só o calendário funciona.
   - Causa provável: o idioma pt-BR oficial traz `DATE_FORMAT_FILTER_DATE="d.m.y"`. O filtro do servidor e o calendário não conversam nesse formato.
3. **Mensagem com "Erro: %s".** Ao salvar as permissões na Configuração global, a mensagem termina em "Erro: %s" (G-03 da Entrega 1). Conta `admin.teste`. Causa provável: falta o argumento do `sprintf` da mensagem.
4. **"Nunca" no lugar de "Não".**
   - Onde aparece: rádios Sim/Não (Apto a executar, Potencial de propriedade intelectual), coluna "Dispensável pela trilha" e coluna Principal das empresas da prospecção.
   - Causa provável: o pacote pt-BR traduz `JNO` como "Nunca".
5. **Confirmação do pedido de privacidade exige login no site** (R-01 a R-04 da Entrega 2). O contato não tem conta, então não confirma. Causa provável: fluxo do núcleo `com_privacy`, que pede usuário logado.
6. **Pequenos defeitos:**
   - O link do CNPJ duplicado usa `task=edit`.
   - Ficha só de leitura mostra "Tudo pronto para salvar".
   - As mensagens de sucesso variam ("Item salvo com sucesso." / "Registro salvo.").
   - O texto do aviso L-07 está desatualizado.
   - A versão arquivada do questionário abre sem barra e sem Fechar.
7. **Códigos de regra na tela.**
   - Regras › Parâmetros mostra "RN-25" e "RN-70" na coluna Regra.
   - O foco por teclado no ⓘ não abre o resumo.
   - Regras › Requisitos mostra o código (`causa_principal`) na coluna Requisito.
8. **Busca da lista de Dispensas não acha pelo número da prospecção** (ABI-NNN).
9. **O Histórico da ficha não mostra três eventos:** a delegação da condução, a exceção da fila esgotada e o recálculo da temperatura.
10. **"Limite de hoje: às 13:23" depois das 20h.** O limite cai no dia seguinte, mas o rótulo diz "hoje". Fica no menu do usuário, todas as contas.
11. **Mensagem genérica "Confira os campos da seção."** Aparece quando a área principal também está nas áreas de apoio e não diz qual campo corrigir (Qualificação, `coord.teste`).
12. **Exceção da Coordenação para Recusada nunca grava a data da decisão** (E-05 da 3b).
    - Mensagem: "O status não mudou: falta cumprir o que esta etapa pede. A transição não foi feita porque falta cumprir: Data da decisão Ir."
    - Falha com a data sugerida e com 21.12.26 ou 21/12/2026 digitados; só passou com o valor 2026-12-21 posto direto no campo.
    - Tela: janela "Mudar como exceção", conta `coord.teste`.
    - Causa provável: a janela da exceção não aplica o filtro de data que o encerramento aplica.
13. **Datas aparecem como "2021-12-26" nos campos.**
    - Campos: data sugerida de hoje e datas já gravadas, por exemplo a Data de assinatura ao reabrir o contrato. O banco tem 2026-12-21.
    - No handoff, aceitar a data que a janela já traz dá "Informe uma data válida.".
    - Contas `lider1.teste` e `pmo.teste`.
    - Causa provável: a mesma do item 2. "21.12.26" é lido como ano-mês-dia.
14. **Chaves de idioma sem tradução.**
    - Janelas da ficha que não cabem no status, abertas pela URL: "404 JGLOBAL_RESOURCE_NOT_FOUND".
    - Título das Opções do componente: "com_prometheus_prospeccoes_configuration".
    - Mensagem ao salvar as permissões: "Configuration saved." em inglês.
15. **Permissão "Encerrar a prospecção" só para Líder Responsável e Coordenação** (U-06 do acabamento da 3b). O roteiro espera os mesmos dez grupos de "Executar a transição". Pode ser escolha de instalação; conferir o `access.xml` e o script de instalação.
16. **Painel principal a 360 px:** o módulo "Logged-in Users" (núcleo) corta a coluna Data. É do núcleo; só registro.

### Texto desatualizado dos roteiros

- Versões: 1.2.0, 1.2.1, 1.3.0 e 1.3.1 nos roteiros; hoje o pacote é 1.3.2, com Prospecções e Regras em 1.4.2.
- Assuntos de e-mail:
  - "Delegação da condução…" (o roteiro diz "Condução…").
  - "Delegação da prospecção ABI-018/2026 recusada" (o roteiro diz "recusou a execução").
- O exemplo do D-06 ("Software unicamente digital") dá Fora do perfil.
- O CNPJ do U-05 da 3a já está em uso.
- T-04 da 3a: blocos com triângulo de recolher na janela "Dados da prospecção".
- R-01 da 3b: o link dos sistemas já é obrigatório.
- K-06 da 3b: o roteiro supõe a execução ainda não aceita.
- Q-02 do acabamento da 3b: a cláusula vai para os feitos como "Não se aplica" em vez de sumir.
- L-03 do acabamento da 3b: a mensagem inclui "ou quem registrou a demanda".
- A-03 do acabamento da 3b: a de 2026 fica até 31.12.26 e a cópia automática cria a de 2027. O roteiro diz 31/12/2027.
- Passos que dependem de `configuration.php` (sessão, envio de e-mail) ou de Super User (Fluxos de trabalho, rodar tarefa), que as contas `.teste` não fazem.

## Estado deixado

- Senhas das contas `.teste` devolvidas (conferido: iguais às de antes). A cópia dos hashes e o arquivo de senhas temporárias foram apagados.
- Parâmetros: `conducao.limite_por_lider` 20, `execucao.limite_por_responsavel` 5, `temperatura.minimo_quente` 7, `cotacao.ptax_url` do Banco Central. Ticket: 400.000,00 em 2026, mais a vigência de 01.01.27 com 400.000,00 pedida pelo A-03.
- Permissões do componente Prospecções iguais às de antes (conferido no banco).
- Dados fictícios novos:
  - Prospecções ABI-004 a ABI-028.
  - Empresas Delta Épsilon Ltda e Parceira Exemplo Instituto.
  - Tags `industria` e `industria_2`.
  - Cotações de USD.
  - Delegações e dispensas.
- Na ABI-018 (P-1 da 3b), a execução ficou com o Líder Dois, pelo D-03.
