# Roteiro de verificação do acabamento da rodada 3a (pacote 1.2.1)

## 1. Objetivo

Conferir na AL_XAVIER se o pacote 1.2.1 faz o que a especificação do acabamento pede (`docs/especificacoes/2026-12-14-acabamento-3a.md`, Critérios de aceite), sobre os dados que a verificação da 3a (`docs/verificacao/entrega-3a.md`) deixou. É um roteiro curto: não reabre o da 3a. Cada linha é um passo: faça a ação, compare com o esperado e marque **Passou** ou **Falhou**. O que falhar vira achado e correção. Só o que passar ganha teste automatizado, na tarefa 3.10 (testes da 3a e do acabamento).

A seção 4 traz o que o agente já conferiu sozinho. A seção 5 lista as escolhas do agente que você confirma ou corrige. A seção 6 lista os desvios conhecidos, para você não marcá-los como falha à toa.

## 2. Antes de começar

### 2.1 Endereços

| O quê | Endereço |
| --- | --- |
| Administração | <http://localhost:8080/administrator/> |
| Caixa de e-mails de teste (Mailpit) | <http://localhost:8026/> |

Use o Chrome ou o Edge. Para ter duas pessoas ao mesmo tempo, abra um segundo navegador ou uma janela anônima. Para o celular, use as ferramentas do desenvolvedor (F12, modo dispositivo, largura 360).

### 2.2 Contas de teste

As mesmas da verificação da 3a (seção 2.2 de `entrega-3a.md`), com a senha que você digitou nelas:

| Conta | Nome | Grupo |
| --- | --- | --- |
| `admin.teste@exemplo.invalid` | Administrador Fictício | Administrador do sistema |
| `coord.teste@exemplo.invalid` | Coordenação Fictícia | Coordenação |
| `leitor.teste@exemplo.invalid` | Leitor Fictício | Leitor |
| `lider1.teste@exemplo.invalid` | Líder Fictício Um | Líder Responsável |
| `lider2.teste@exemplo.invalid` | Líder Fictício Dois | Líder Responsável |
| `empresa.teste@exemplo.invalid` | Empresa Fictícia | Empresa / Parceiro convidado |
| `pmo.teste@exemplo.invalid` | PMO Fictício | PMO de PDI |

Se alguma conta não existir mais na AL_XAVIER, crie-a como na seção 2.2 da 3a. Para o passo M-05, o agente cria uma conta a mais (seção 3.9).

### 2.3 Dados fictícios

Os dados da verificação da 3a ficam como estão: empresas ABI e GDT, o contrato `CA-2025-07`, o Contato Fictício Um, os três colaboradores e as prospecções que você criou (a D-01, ABI-001/2026, e as outras). Para os passos abaixo, você precisa de:

- uma prospecção na **Triagem** sem a decisão da Coordenação (crie outra demanda como `lider1.teste`, porta 2, empresa ABI) e que será o **P-A**;
- uma prospecção na **Triagem** com o questionário respondido de modo que o resultado seja "Avaliar na reunião semanal" (por exemplo, na pergunta 9 do questionário, "Exige investimento não previsto", e as demais como no D-04), que será o **P-B**;
- a **D-01**, em **Apresentação**, com a apresentação, a pasta, o canal e a temperatura da verificação da 3a;
- uma prospecção **encerrada** (Não aderente ou Desistência): se não houver, use o passo E-01 para criar a primeira.

Textos livres: frases curtas como "Teste fictício de verificação".

### 2.4 Menu

Igual ao da 3a (seção 2.4 de `entrega-3a.md`). Nada de menu muda.

## 3. Passos

### 3.1 Atualização

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| U-01 (`RR-03`) | Sistema › Gerenciar › Extensões, filtre por "prometheus". | O pacote Prometheus aparece na versão 1.2.1; os componentes de demandas, prospecções e delegação estão ativos (Delegação 1.0.1, Demandas 1.2.1, Prospecções 1.3.1). | |
| U-02 (`RR-03`) | Abra Prospecções, Empresas, Contatos, Colaboradores, Filas por área, Regras › Dispensas e Minhas delegações. | Tudo o que a verificação da 3a deixou continua: as prospecções com o status e o Líder que tinham, a D-01 em Apresentação com a temperatura, as delegações (a aceita e as canceladas ou recusadas), as dispensas e o Histórico de cada prospecção. | |
| U-03 (`RD-19`) | Configuração › Domínios › "Decisão da Coordenação". | Os três valores (Seguir com a prospecção, Fora do perfil, Encaminhar ou coexecutar) existem e estão protegidos (cadeado: não se inativa nem se muda o código). | |
| U-04 (`RD-16`) | Regras › Parâmetros: `cotacao.ptax_url` e `temperatura.minimo_quente`; nelas, "Nova vigência". | Os valores e as vigências de antes continuam. A `cotacao.ptax_url` pede um endereço `https://` (e recusa `http://` e IP), e a `temperatura.minimo_quente` aceita decimal entre 0 e 99.999,999. | |

### 3.2 Sessão

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| S-01 (`RS-03`) | Como `admin.teste`, ponha o tempo de sessão da Configuração Global em 7 minutos (`sessao.minutos_aviso` é 5). Entre como `lider1.teste`, abra a janela de uma seção da ficha de uma prospecção e digite, parando a cada minuto, sem clicar em nada, por 10 minutos. Olhe a pílula no cabeçalho ("Sessão N min"). | A pílula mostra "N min" e reinicia a cada vez que você digita. A sessão não vence enquanto você digita, nem avisa. Sem digitar por uns 2 minutos, a pílula muda de cor e aparece o aviso de fim de sessão. Ao terminar, volte o tempo de sessão ao valor anterior. | |
| S-02 (`RS-03`, limite do dia) | Passe o mouse (ou toque) na pílula e abra o menu do usuário. Opcional: com `sessao.horas_maximas` em 1 hora, repita perto do limite. | O texto da pílula diz qual é o prazo mais perto; o menu do usuário mostra os dois, a inatividade e o limite do dia ("Limite de hoje às HH:MM"). Digitar não renova o limite do dia: perto dele, a pílula mostra o tempo até ele. | |

### 3.3 Demandas: Líder escolhido

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| R-01 (`RF-PRO-001`) | Como `lider1.teste` (tem colaborador ativo): Entrada › Registrar demanda. | O formulário não tem o campo Líder: o painel diz que você será o Líder. | |
| R-02 (`RF-PRO-001`) | Entre com uma conta interna que tenha acesso a Registrar demanda e **não** tenha colaborador ativo (por exemplo, o Administrador Fictício, `admin.teste`, se você não o cadastrou como colaborador). Registrar demanda: preencha porta 1, data, empresa ABI, descrição, e tente salvar sem escolher o Líder. Depois escolha o Líder entre os que aparecem e salve. | O campo Líder aparece e só lista colaboradores ativos aptos a conduzir. Sem escolher, a gravação é recusada e o que você digitou volta. Com a escolha, a prospecção grava e a ficha mostra o escolhido como Líder (não só como sugestão). Para chegar à Apresentação, a delegação aceita continua exigida (`C14`). | |

### 3.4 Triagem: decisão da Coordenação

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| E-01 (`RN-60`) | Como `coord.teste`, no P-A: seção Triagem, decisão "Fora do perfil". Observe o aviso e o botão antes de salvar; salve. | Antes de salvar, aparece o aviso de que salvar encerra a prospecção e o botão passa a "Salvar e encerrar como Não aderente". Ao salvar, a prospecção vai para Não aderente, o Histórico traz a linha da mudança em nome da `coord.teste`, e a ficha fica só leitura (ver X-01). | |
| E-02 (`RN-39`) | Como `coord.teste`, noutra prospecção em Triagem: decisão "Encaminhar ou coexecutar", justificativa vazia, salvar. Depois escreva a justificativa e salve de novo. | Recusa com "Encaminhamento registrado na justificativa da aderência → Ir" (o "→ Ir" leva à justificativa); a decisão digitada volta na janela, e a prospecção continua em Triagem. Com a justificativa, vai para Não aderente. | |
| E-03 (`RN-60`) | Como `coord.teste`, no P-B (resultado "Avaliar na reunião semanal"): veja o quadro, depois grave na Triagem "Seguir com a prospecção". | Antes, o quadro tem a pendência "Decisão da Coordenação". Depois de "Seguir", a pendência some e a prospecção continua na Triagem (não encerra). | |
| E-04 | Como `lider1.teste`, abra a Triagem de uma prospecção em Triagem. Depois abra a de uma prospecção já em Apresentação, como `coord.teste`. | Quem não tem a ação de decidir a aderência não grava a decisão. Fora da Triagem, o campo da decisão aparece só leitura. | |
| E-05 (desvio conhecido, seção 6) | Se existir, abra uma prospecção que estava na Triagem com decisão "Fora do perfil" ou "Encaminhar" gravada no 1.2.0, como `coord.teste`. | A pendência "Decisão da Coordenação" aparece no quadro (a decisão que encerra não a cumpre mais). Ao gravar a Triagem de novo, a prospecção se encerra como Não aderente (ou é recusada, com a lista do que falta, se for "Encaminhar" sem justificativa). | |

### 3.5 Apresentação

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| A-01 (`RN-53`) | Na D-01 (Apresentação): "Registrar a apresentação" com formato "Na empresa" ou "No ISI", sem a data da visita e sem os ambientes. | Os campos da visita e dos ambientes aparecem e são obrigatórios; a gravação é recusada sem eles. Se o registro já estava completo no 1.2.0, "Apresentação ou visita registrada" passa a pedir a visita e os ambientes: confira o quadro. Com formato "On-line", eles somem e não se exigem. | |
| A-02 (`RN-53`) | Na D-01, com a apresentação completa e sem a data do resumo à empresa, tente "Mudar para Demanda(s) identificada(s)". Depois "Preencher" o item "Resumo enviado à empresa" e tente de novo. | O quadro tem uma linha própria, "Resumo enviado à empresa". A mudança é recusada com "Resumo enviado à empresa → Ir". Com a data, a mudança acontece. | |

### 3.6 Prospecção encerrada e Observações

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| X-01 (`RN-72`) | Abra uma prospecção em Não aderente ou Desistência. | A ficha mostra "Prospecção encerrada…" no lugar do quadro, sem botões de mudança; nenhuma seção tem "Editar", menos Observações; o Histórico continua abrindo para consulta. | |
| X-02 (`RN-72`) | Como `lider1.teste` ou `coord.teste`: abra uma seção que não seja Observações pela URL direta, `index.php?option=com_prometheus_prospeccoes&task=prospeccao.edit&layout=secao&secao=triagem&tmpl=component&id=<número>`. | Recusada, com a mensagem de que só as Observações se editam. Nada é gravado. | |
| X-03 (`RN-72`, escolha do agente) | Em Observações: Editar, escreva um texto e salve. Abra o Histórico e a Auditoria. | Grava. Há linha de alteração na auditoria. Com outra pessoa editando Observações ao mesmo tempo, o bloqueio de edição avisa quem edita. | |

### 3.7 Temperatura

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| T-01 (`RF-PRO-010`) | Na D-01, como `coord.teste` e depois como `admin.teste`, abra a janela Temperatura. | Só leitura, com a linha "Quem responde"; sem "Responder às questões" e sem "Avaliar a temperatura" no quadro. | |
| T-02 (`RF-PRO-010`) | Como o Líder da D-01, abra a janela Temperatura. | Tem "Responder às questões"; grava e a temperatura se recalcula. | |
| T-03 (`RF-PRO-010`) | Como `coord.teste`, abra a URL direta da seção da temperatura: `…&task=prospeccao.edit&layout=secao&secao=temperatura&tmpl=component&id=<D-01>`. | Recusada ("Só o Líder da prospecção responde às questões da temperatura"). | |

### 3.8 Delegação

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| G-01 (`RF-DEL-002`) | Como `coord.teste`, numa prospecção em Triagem com área definida: "Delegar a condução". Clique em "Designar" na linha do sugerido. | Não há botão "Delegar" na barra nem rádio. A delegação é feita sem justificativa, e o e-mail chega ao designado. | |
| G-02 (`RF-DEL-002`) | Em Regras › Parâmetros, ponha `conducao.limite_por_lider` = 1 por uma vigência de agora, deixe um Líder com carga cheia, e em "Delegar a condução" de outra prospecção clique em "Designar" na linha dele, sem escrever a justificativa. Depois escreva-a e clique de novo. Ao fim, volte o parâmetro. | A linha mostra a etiqueta "Exige justificativa". A recusa lista a justificativa com "→ Ir", e o que você digitou e a linha escolhida voltam. Com o texto, delega. Dois cliques rápidos em "Designar" não criam duas delegações. | |
| G-03 (`RF-DEL-008`) | Com uma delegação pendente (G-01), como `coord.teste` encerre a prospecção (Marcar como não aderente). Abra Minhas delegações, Respondidas, e o Mailpit. | A delegação aparece cancelada com "Cancelada pelo sistema: a prospecção foi encerrada como Não aderente". O designado recebe o e-mail de cancelamento, no idioma da administração dele (ponha o inglês na conta dele para conferir o idioma). | |
| G-04 (`RF-DEL-009`) | Registre uma demanda como `lider1.teste` com área principal Modelagem e Simulação (como no G-07 da 3a), para abrir a sugestão de redirecionamento; depois mude a área principal da prospecção para outra. | A sugestão se fecha com o motivo automático ("Fechada pelo sistema: a área principal mudou para …"). Nenhum e-mail sai (não há designado). Uma delegação pendente não é cancelada só por trocar a área. | |

### 3.9 Ficha, dispensa e menores

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| C-01 (`RF-PRO-014`, 11A) | Abra a ficha de uma prospecção em Triagem. | O cabeçalho mostra "Razão social (SIGLA) · UF" (por exemplo, "Alfa Beta Indústria Ltda (ABI) · RJ"); cada pendência e cada feito do quadro tem uma linha de explicação. | |
| C-02 (`RN-71`, 11A) | Como `coord.teste`: "Dispensar" numa pendência; leia o título e o texto; deixe o motivo vazio e envie. Repita em "Mudar como exceção". | O título traz o nome do requisito e o texto diz até quando vale a dispensa; a recusa devolve o motivo que você digitou. O mesmo na mudança como exceção. | |
| C-03 (`RF-PRO-013`, 11A) | Na pendência "Ponto focal da empresa" › Preencher. | Na janela, o Líder aparece só leitura, no alto, acima das pessoas da empresa. | |
| M-01 (`RN-71`, M20) | Como `admin.teste`, dê uma dispensa a uma prospecção em nome de uma conta de teste que tenha um colaborador no grupo de dispensa (por exemplo, `coord.teste` concede e depois é retirada de todos os grupos de dispensa, deixando só o grupo Leitor). Entre como essa conta e abra Regras › Dispensas. | Ainda abre a lista e vê só as dispensas dela; consegue encerrá-las (com motivo) e nenhuma de outra pessoa. | |
| M-02 (`RI-06`, M1 a M3) | Em Idioma da administração inglês e depois português: ordene Empresas pela coluna UF, Regras › Parâmetros pela coluna Valor e Contatos pela coluna Empresas, nos dois sentidos. | A ordem segue o texto exibido: a UF e o porte pelo rótulo do idioma, os números do Valor em ordem numérica (os textos depois) e as empresas dos Contatos pela razão social. | |
| M-03 (`RD-16`, M13, M16, M17) | Como `admin.teste`, grave `cotacao.ptax_url` com `http://ptax.exemplo.invalid/odata`, depois com `https://10.0.0.1/odata`, depois com `https://ptax.exemplo.invalid/odata`. Em Cotações › Nova cotação, "Buscar na PTAX" com o endereço do último. Como uma conta sem a ação de criar cotação, abra a busca. | As duas primeiras vigências são recusadas, a terceira grava. A busca com o endereço falso mostra a mensagem de serviço fora do ar ou de resposta com erro (diferentes entre si), sem erro do PHP. A conta sem a permissão é recusada. Volte o parâmetro ao fim. | |
| M-04 (`RF-PRO-012`, M19) | Em Sistema › Fluxos de trabalho › Prospecção › Transições, na transição Triagem → Não aderente, em Permissões, negue "Executar transição" à Coordenação. Como `coord.teste`, tente encerrar pelo botão "Marcar como não aderente" e pela decisão "Fora do perfil" na Triagem. Depois devolva a permissão. | Nenhum dos dois encerra; a recusa vem com a mensagem de permissão, e a decisão não fica gravada pela metade. | |
| M-05 (M18, só pelo código no descartável) | **Conta interna sem acesso às Prospecções**: crie (o agente prepara na instalação, seção 4) uma conta interna que abra Registrar demanda e Empresas mas não tenha `core.manage` em Prospecções, por um grupo próprio sem ligação com "Prometheus: interno". Como ela, Registrar demanda, empresa ABI. Depois como `lider1.teste`. | Na conta sem acesso, o bloco da empresa mostra UF, porte e contrato, mas **não lista as prospecções da raiz** ("Nenhuma prospecção desta raiz do CNPJ"). Para `lider1.teste`, a lista aparece. | |
| M-06 (M23) | Como `coord.teste`, numa prospecção, Enquadramento › Tags: digite um texto que repete o rótulo de uma tag ativa de outro código (por exemplo, "Indústria"). | O sistema usa a tag nova com o sufixo `_2` no código, sem recusar; com o rótulo igual ao de uma tag **inativa**, recusa com a mensagem do motivo. | |

### 3.10 Permissões e celular

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| P-01 | Como `leitor.teste`: ficha de uma prospecção encerrada e de uma em Triagem. | Consulta; não vê Editar, Decidir, Designar nem Observações editáveis. | |
| P-02 | Entre como `empresa.teste`. | Não entra na administração. | |
| M-07 (`RI-10`) | A 360 px: a ficha em Triagem, em Apresentação e encerrada; a janela Triagem com o aviso de encerramento; Delegar a condução com "Designar" em cada linha; o cabeçalho com a pílula da sessão. | Nenhuma tela rola na horizontal; o botão "Designar" cabe na linha; a pílula fica na barra inferior (desvio conhecido, seção 6). | |

## 4. Conferido pelo agente

| Critério | Como foi conferido |
| --- | --- |
| Tarefas 3.11 a 3.18 (Joomla descartável) | Cada tarefa foi conferida num Joomla 6.2.2 descartável (MariaDB 11.8, Mailpit ou SMTP falso, pt-BR por cópia do en-GB), com Playwright a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal; relatórios em `.superpowers/sdd/2026-12-14-acabamento-3a/task-3.1*-report.md`. 3.11: pílula e o uso por digitação com sessão de 4 minutos (digitando a cada 70 s por 8 minutos continua conectado, o limite do dia não muda; duas abas; sessão vencida recusa sem recriar). 3.12: ordenação das listas (UF, porte, natureza, origem, finalidade, Empresas dos Contatos, área principal, Valor) em pt-BR e en-US, nos dois sentidos; ⓘ das linhas clonadas. 3.13: tipos `url_https` e `limitado`, `acertarTipo` idempotente, PTAX com servidor https falso (resposta, erro 500, ilegível, lento), a busca de Cotações só com `prometheus.cotacao_criar`, a lista Dispensas para quem concedeu. 3.14: Líder escolhido (válido, inativo, não apto, POST forjado), pontos do questionário gravados, "Responder" do quadro. 3.15: decisão que encerra (transação única, recusa com o digitado de volta), ficha encerrada, Observações. 3.16: as cinco diferenças do mockup, sufixo `_2`, 404 de ficha desconhecida. 3.17: visita e ambientes na Apresentação, resumo à empresa, temperatura só do Líder (URL direta e POST forjado recusados), "Avaliada" só na primeira vez. 3.18: "Designar" por linha, justificativa e linha de volta na recusa, dois cliques em paralelo (uma grava, a outra recebe a recusa), cancelamento automático com e-mail só ao designado, M32 com gatilho de espera. |
| `RR-03`, atualização 1.2.0 → 1.2.1 (Joomla descartável novo, 15/12/2026) | Pacote 1.2.0 montado do commit `0a54990` (SHA-256 `6ed9ac8e9d0431dd70565636cee174c583e8902f30d8c4020296c1670852b9e5`, o instalado na AL_XAVIER) e instalado pela CLI; dados criados pela tela com Playwright: seis demandas (ABI-001 a ABI-006/2026), a primeira levada até Apresentação com temperatura Quente, uma com delegação pendente, uma com a decisão "Fora do perfil" gravada na Triagem, uma Não aderente, uma com dispensa ativa e uma com o resultado "Avaliar na reunião semanal" e a decisão "Fora do perfil". Atualização para o 1.2.1 (SHA-256 `3a29287cb74921a2df60bc4bf4818d7a740e93a2592f425ab08779e03b22377e`, o pacote antes das correções da revisão final) pela CLI, sem erro. O pacote 1.2.1 final, com as correções da revisão final, tem SHA-256 `162d88bfbc3c53c733b2f67d442060d49075266aeec692365b819b37fa58f39e`: as correções não mudam banco, semente nem dados (só PHP, JavaScript e textos), então a foto abaixo vale para ele, mais a versão do `plg_workflow_prometheus` (1.1.0 para 1.1.1); ele foi instalado por cima do 1.2.1 anterior no descartável, sem erro. Foto do banco antes e depois, por tabela: nenhuma linha de negócio mudou nem sumiu (prospecções, histórico de status, auditoria, delegações, respostas do questionário, empresas, contatos, colaboradores, filas, domínios, vigências e cotações iguais; o status de cada prospecção igual). Mudou só o que deve: a versão das extensões e do `#__schemas` (1.3.1, 1.2.1 e 1.0.1); a biblioteca reinstalada com outro `extension_id`; os três valores de `decisao_coordenacao` passaram a protegidos; `cotacao.ptax_url` de `texto` para `url_https` e `temperatura.minimo_quente` de `decimal` para `limitado`; a dispensa perdeu as três colunas vazias (`motivo_inativacao`, `checked_out`, `checked_out_time`, que estavam nulas); a resposta do questionário ganhou `pontos_aderencia`, `pontos_area` e `pontos_natureza` (nulas nas respostas antigas) e a prospecção ganhou `observacoes` (nula); entraram o requisito `resumo_a_empresa` (Apresentação → Demanda(s) identificada(s)), o requisito `encaminhamento_na_justificativa` (Triagem → Não aderente), o modelo de e-mail `cancelada_automatica` e as três marcas de semeado; e os itens do menu de componentes que o Joomla recria. Arquivos: 29 novos, nenhum removido, nenhum fora das pastas do Prometheus alterado. |
| O que a atualização faz aos dados antigos | Na Apresentação, a D-01 do descartável passou de "tudo pronto" para "3 de 5 feitos" ("Resumo enviado à empresa" pendente); a prospecção com decisão "Fora do perfil" gravada no 1.2.0 e com o resultado "Avaliar na reunião semanal" passou a mostrar "Decisão da Coordenação" pendente e, ao gravar a Triagem, encerrou como Não aderente ("Prospecção encerrada como Não aderente pela decisão da Coordenação"), com a linha no Histórico; a prospecção Não aderente do 1.2.0 abre como encerrada, com Observações editável; a delegação pendente e a dispensa seguiram intactas. |
| Reinstalar por cima | O mesmo pacote 1.2.1 instalado de novo sobre o 1.2.1: arquivos idênticos (mesma soma de cada um), mesmas contagens em todas as tabelas, nenhuma extensão duplicada (277 linhas em `#__extensions`, nenhum par repetido), requisitos e modelos de e-mail sem repetição; só mudaram o `extension_id` da biblioteca e os itens do menu de componentes. |
| M18 (conta sem acesso às Prospecções) | No descartável, com um grupo próprio (sem ligação com "Prometheus: interno") que abre Registrar demanda e Empresas: o bloco da empresa mostra "Nenhuma prospecção desta raiz do CNPJ", enquanto o Líder vê as seis. O passo M-05 repete isso na AL_XAVIER com a conta que o agente cria ali. |
| Correções da revisão final (Joomla descartável, 15/12/2026) | I-1: com a seção Triagem gravando "Fora do perfil" e outra conexão alterando no meio a delegação aberta (gatilho com `SLEEP(6)` na gravação da prospecção), o pacote anterior dava 1020, a mensagem "um componente que acompanha o status não respondeu" e apagava o check-out de quem editava; o final responde "Nada foi gravado: outra pessoa alterou ao mesmo tempo um dado ligado a esta prospecção, como a delegação", nada muda e o check-out fica com quem editava, com o mesmo instante. O mesmo com uma delegação nova no lugar da pendente. Com a delegação só cancelada no meio, a decisão grava e encerra (a resposta tira a delegação do índice). Pelo quadro, a posse temporária continua sendo devolvida. I-2: o `sessao.js` dividido carrega `sessao-aviso.js`, `sessao-pedidos.js` e `sessao.js`, nessa ordem; pílula no cabeçalho, uso por digitação, consulta dos prazos antes do aviso, aviso com sessão de 6 minutos, "Continuar conectado" que o tira, 360 px sem rolagem, nenhum erro de JavaScript. |
| Checks do repositório | `verificar-manifestos`, `verificar-atualizacoes-sql` (10 componentes), `verificar-linhas`, `verificar-telas` e `verificar-idiomas` verdes no commit do pacote 1.2.1; `montar-pacote.sh 1.2.1` monta o mesmo zip em duas execuções (mesma soma). |

### Instalação na AL_XAVIER (preenchido pelo agente)

| Item | Resultado |
| --- | --- |
| Commit instalado e SHA-256 do pacote 1.2.1 | 15/12/2026, `main` em `2dfae57` (filho de `ba3d8ac`, só documentos da rodada 3b; nada em `extensoes/`). Pacote montado na AL_XAVIER com SHA-256 `162d88bfbc3c53c733b2f67d442060d49075266aeec692365b819b37fa58f39e`, igual ao do contêiner da nuvem. |
| Cópia antes (banco e arquivos) | `C:\Projetos\Prometheus-Joomla-copias\2026-12-15_1807`: `bd.sql` (1.034.653 bytes, dump completo) e `site.tgz` (29.184.663 bytes, lido de volta sem erro). |
| Consulta prévia das três colunas da dispensa (devem estar vazias) | 0 dispensas com `motivo_inativacao`, `checked_out` ou `checked_out_time` preenchido. |
| Contagem prévia das prospecções na Triagem com a decisão Fora do perfil ou Encaminhar gravada no 1.2.0 | 0. O passo E-05 não se aplica na AL_XAVIER. |
| Atualização pela CLI (saída) | `[OK] Extension installed successfully.` (código 0), como www-data e `umask 022`. |
| Comparação do núcleo com o Joomla oficial | Joomla 6.2.0, soma oficial conferida: Alterados 0, Faltando 0, Sobrando 0 (34 pastas de extensão ignoradas, as mesmas do 1.2.0). Núcleo intocado. |
| Versões das extensões depois | Pacote e biblioteca 1.2.1; Prospecções 1.3.1, Demandas 1.2.1, Delegação 1.0.1; Configuração, Regras, Empresas e Colaboradores 1.3.1; Auditoria e Contatos 1.2.1; Termos 1.1.0; `plg_workflow_prometheus` 1.1.1, `plg_system_prometheusficha` 1.3.1, `plg_system_prometheusbloqueio` 1.1.1, `plg_user_prometheussenha` 1.1.1, os outros plugins 1.0.0; template 1.1.1. Tudo ativo; a biblioteca foi reinstalada com outro `extension_id` (281 → 285), como esperado. |
| Valores protegidos, tipos dos parâmetros e requisitos novos depois | Os três valores de `decisao_coordenacao` protegidos e ativos; `cotacao.ptax_url` do tipo `url_https` e `temperatura.minimo_quente` do tipo `limitado`; requisitos `resumo_a_empresa` e `encaminhamento_na_justificativa` ativos; modelo de e-mail `cancelada_automatica` gravado. |
| Conta e grupo de teste do M-05 | Não criados: criar conta na AL_XAVIER exige o seu ok. Sem eles, o M-05 fica como conferido no descartável (seção 4, M18). |
| Site e administração respondem | Site e administração com 200; log do Joomla sem erro fatal nem aviso. |

## 5. Para você confirmar (escolhas do agente)

Responda cada uma com "ok" ou com a correção. Nenhuma impede o roteiro. Elas estão na seção "Escolhas do agente" da especificação.

1. **Status final da decisão.** "Fora do perfil" e "Encaminhar ou coexecutar" levam a prospecção a **Não aderente** (é o único status final que a Triagem tem pelo quadro, e a RN-39 manda registrar o encaminhamento ao encerrar assim). Está certo, ou algum dos dois deveria ser Desistência ou outro status?
2. **Seção Observações.** É uma seção nova (texto livre de até 4.000 caracteres, sem dado pessoal sensível), editável mesmo na ficha encerrada, por quem edita a prospecção. Mantém, ou a ficha encerrada fica toda só leitura?
3. **A decisão que encerra independe do questionário.** "Fora do perfil" ou "Encaminhar" encerra a prospecção mesmo quando o questionário deu "Dentro do perfil". Está certo, ou a Coordenação só pode encerrar quando o resultado foi "Avaliar na reunião semanal"?
4. **Conta com colaborador inativo.** Quem tem só colaborador inativo é tratado como quem não tem colaborador: escolhe o Líder, como no passo R-02. Está certo?
5. **Sufixo `_2` na tag que colide.** Ao digitar um rótulo igual ao de uma tag ativa de outro código, o sistema cria a nova com o código terminado em `_2` (o código só aceita letras minúsculas, números e `_`, por isso não é `-2`). Está bom, ou a colisão deve ser recusada?

## 6. Desvios conhecidos

Já listados, para não contarem como falha; se algum incomodar, vira achado.

1. **Pílula da sessão a 360 px.** No celular, o Atum põe os itens do cabeçalho na barra inferior; a pílula fica lá, ao lado do menu do usuário, não no topo como no mockup. Mover para o topo exigiria sair do módulo do usuário.
2. **"Preencher" do resumo.** O botão "Preencher" do item "Resumo enviado à empresa" abre a janela da Apresentação, mas não põe o foco no campo da data do resumo.
3. **"Líder designado" sem data.** O feito "Líder designado" sai sem data: a data da delegação não está gravada na prospecção.
4. **Decisão que encerra gravada no 1.2.0.** Prospecções que já estavam na Triagem com "Fora do perfil" ou "Encaminhar ou coexecutar" gravada no 1.2.0 (que então não encerrava) passam a mostrar a pendência da Decisão da Coordenação e se encerram como Não aderente na próxima gravação da Triagem. O passo E-05 manda conferir isso. Se houver alguma que você não queira encerrar, mude a decisão antes de gravar.
5. **M18.** O texto do bloco da empresa para quem não pode ver as prospecções da raiz é "Nenhuma prospecção desta raiz do CNPJ", o mesmo de quando não há nenhuma; não diz que a lista foi escondida.

## 7. Ao terminar

Responda na conversa com os números que falharam e o que viu, e as respostas da seção 5 (no formato "1 ok, 2 corrigir…" ou em texto). Os passos que passarem viram testes na tarefa 3.10 (testes da 3a e do acabamento).
