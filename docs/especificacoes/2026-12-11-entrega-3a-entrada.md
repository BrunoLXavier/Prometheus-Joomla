# Entrega 3, rodada 3a, a Entrada (Triagem e Apresentação): especificação

Data: 2026-12-11 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 11/12/2026); verificada em 14/12/2026, com o acabamento em `docs/especificacoes/2026-12-14-acabamento-3a.md`, que prevalece onde diverge daqui

## Objetivo

Põe de pé a primeira prospecção: o registro da demanda com o questionário de qualificação, a ficha da prospecção sem abas, com a régua das etapas e o quadro da etapa atual, a mudança de status pelo `com_workflow` com o que falta para a próxima etapa, e a delegação da condução, com aviso por e-mail. Ao fim, a equipe registra uma demanda, responde o questionário, a Coordenação delega a condução, o designado aceita e vira Líder, e a prospecção vai da Triagem à Apresentação, com o registro da apresentação e a temperatura, no computador e no celular. A rodada traz também o padrão de telas da Entrada para todo o sistema (ADR 0016), a dispensa de requisito, a cotação pela PTAX e o aviso de sessão (ADR 0017).

Base: especificação do plano (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`), seções 2 (Processo) e 4; especificações das entregas 1 e 2, cujo padrão de lista e edição vale aqui sem repetição, com as mudanças do ADR 0016; manual do processo, seções da Triagem e da Apresentação, D-23 (questionário de aderência) e D-28 (temperatura); ADR 0016 (padrão de telas da Entrada) e ADR 0017 (decisões da entrega 3).

## Escopo

- Dentro:
  - **Padrão de telas (ADR 0016)** no `tpl_prometheus_admin` e na `lib_prometheus`, aplicado também às telas das entregas 1 e 2, sem mudar regra: o ícone ⓘ em todo campo, coluna e título que precise de contexto; a barra de preenchimento dos formulários; a lista de erros com "→ Ir"; a área única de mensagens com ×; os blocos recolhíveis; os controles da janela (minimizar, maximizar, fechar); as listas com busca, filtros, ordenação e escolha de colunas; uma coluna só; nenhum código na tela.
  - `com_prometheus_demandas`: registrar a demanda (cria a prospecção em Triagem), o questionário de qualificação versionado (versões, rascunho, publicação, resposta, revisão antes de gravar) e a semente da versão 2.
  - `com_prometheus_prospeccoes`, etapas 1 e 2: lista, ficha sem abas (régua, cabeçalho curto, quadro da etapa), janelas (dados da prospecção, empresas, histórico, etapa já feita, apresentação, temperatura), edição por seção, status pelo `com_workflow` com os requisitos da Triagem para a Apresentação e da Apresentação para a etapa 3, recusa da transição, transição fora do quadro, registro da apresentação (APR), links da pasta e do canal, temperatura (D-28).
  - `com_prometheus_delegacao`, só a condução: delegar pela fila da área com a carga, justificativa de carga cheia, exceção da fila esgotada, Minhas delegações, aceitar, recusar e cancelar, redirecionamento pela área, aviso por modelos do `com_mails`.
  - O que a entrega 2 deixou por evento: a carga de condução (RN-34, RN-78), a última designação na fila (RF-DEL-005), a prospecção nas dependências da exclusão definitiva das empresas, contatos e colaboradores, e a "prospecção Aceita" da empresa nova (RN-25; a Aceita só existe na 3b, mas o ouvinte já responde).
  - Dispensa de requisito no `com_prometheus_regras` (decisão 5B, fecha a PEN-204).
  - "Buscar na PTAX" no campo de dinheiro e em Cotações (decisão 6B).
  - Aviso de sessão com "Continuar conectado" (decisão 7B, fecha a PEN-203).
  - Sementes, menu, pacote 1.2.0, instalação na AL_XAVIER, roteiro de verificação do Bruno e, depois da verificação, o PR dos testes, com os quatro ajustes pendentes da entrega 2.
- Fora:
  - **Rodada 3b:** etapas 3 a 7 (solução técnica, comercial, trilha simplificada, encerramento e handoff), a delegação da execução e a carga de execução (RN-35, RF-DEL-007), o Valor da prospecção (RN-76, RF-PRO-009), que só existe a partir da etapa 3. Começa pelos mockups.
  - **Próximos passos do quadro da etapa (RF-PRO-014):** chegam na entrega 4, com o primeiro tipo de ação (o Canvas). Até lá, o quadro tem só "Dados da ficha".
  - **Requisitos de componentes ainda não instalados** (NDA, Canvas, arquivos, propostas): cada componente traz os seus quando chega (decisão 8A); o roteiro lista o que ainda não é cobrado.
  - **Conta-alvo da porta 5** (RF-DEM-001, C35): o campo só aparece com as contas-alvo, na entrega 6. Até lá, a porta 5 grava sem conta-alvo.
  - **Alertas** (resumo da apresentação em 1 dia útil, RN-53, e os outros), Meu painel e os módulos da administração: entrega 6.
  - **Artigos da wiki:** entrega 8. Até lá, o ⓘ mostra o resumo que vem dos termos e não abre link.
  - Exportar as listas em planilha (RF-ACO-005): entrega 6.
  - Os chamados da versão congelada (PEN-201): tratados num thread próprio; o que tocar a 3a entra nesta especificação antes da aprovação.
  - A versão congelada (`BrunoLXavier/Prometheus`, `C:\Projetos\Prometheus-v2`, VM do Azure).

## Decisões desta entrega

Questionário de 05/12/2026, respondido pelo Bruno no mesmo dia: **1A 2B 3B 4A 5B 6B 7B 8A** (ADR 0017). Regras de tela pedidas na revisão dos mockups, de 05/12 a 11/12/2026: ADR 0016. Já aplicadas nos requisitos (RI-06, RI-08, RI-09, RI-12, RI-33, RI-35, RI-40, RI-52, RF-PRO-004, RF-PRO-013, RF-PRO-014, RF-DEM-012, RF-DEM-014) e nas pendências (PEN-203 e PEN-204 resolvidas).

| # | Pergunta | Decisão |
| --- | --- | --- |
| 1 | Como fatiar a entrega 3 | A: duas rodadas, 3a (Triagem e Apresentação) e 3b (etapas 3 a 7), cada uma com mockups, especificação, plano, pacote, instalação e verificação |
| 2 | Edição da ficha por seção | B: a página de edição só com a seção, no ciclo nativo, aberta na janela nativa do Joomla |
| 3 | Aviso da delegação | B: na lista "Minhas delegações" e por e-mail, com modelos do `com_mails` |
| 4 | Semente do questionário | A: a versão 2 com as 16 perguntas da versão congelada |
| 5 | Dispensa de requisito | B: por prospecção e requisito, até a prospecção sair da etapa, concedida pelo grupo de dispensa |
| 6 | Cotação pela PTAX | B: já nesta entrega, no campo de dinheiro e em Cotações |
| 7 | Aviso de sessão | B: desenvolvido, com "Continuar conectado" |
| 8 | Requisitos de componentes futuros | A: a transição passa sem eles; cada componente traz os seus |

Escolhas do agente, que o Bruno pode corrigir:

- **Designado ao fim da fila na delegação**, não no aceite, como na versão congelada (RF-DEL-005): a recusa não devolve a posição.
- **Dispensa e mudança do grupo:** se o grupo de dispensa do requisito mudar depois, a dispensa já concedida continua valendo até encerrar.
- **Porta 5 sem conta-alvo** até a entrega 6, em vez de um campo provisório.
- **ⓘ sem link até a wiki:** o resumo vem dos termos (`.ini`) nos três idiomas; na entrega 8, o mesmo ícone passa a abrir o artigo.
- **Pacote 1.2.0** para a 3a; a 3b será o 1.3.0.
- **Evento das abas mantém o nome:** `onPrometheusAbasDaFicha` continua; na ficha da prospecção, o que os componentes devolvem vira ação do quadro que abre uma janela.

## Comportamento

O padrão de lista e edição das entregas 1 e 2 vale em todas as telas (inativar e reativar com motivo, exclusão definitiva só do Administrador com verificação de dependências, bloqueio de edição, auditoria, listas próprias em cartões no celular, textos nos três `.ini`, datas em America/Sao_Paulo), com o padrão de telas abaixo por cima.

### Padrão de telas (ADR 0016)

- **ⓘ** (RI-12, RI-35): layout de campo da `lib_prometheus` e override dos campos e dos cabeçalhos de lista no `tpl_prometheus_admin`. Um ícone só, link azul circular, em todo campo (formulário, leitura e filtro), toda coluna e todo título que precise de contexto. Ao passar o mouse ou focar, o resumo (`role="tooltip"`, `aria-describedby`, fecha no Esc, não some quando o mouse entra, abre no toque); o nome do artigo no `title` e no `aria-label`. Cada campo e cada coluna ganha a chave do resumo nos três idiomas; o `verificar-idiomas.php` confere.
- **Nenhum código na tela:** nada de RN, RF, C01 a C37, D-xx, E-xx, decisão, entrega, rodada ou marco (M0 a M5) em rótulo, dica, mensagem ou título. O `verificar-padrao-de-telas` ganha a conferência nos `.ini` e nos layouts, com lista de exceções que só diminui.
- **Barra de preenchimento** (RI-08): no alto de todo formulário, "N de M obrigatórios preenchidos · Faltam … · → Ir", atualizada ao digitar, por um script do template que lê os campos `required` do formulário.
- **Lista de erros com "→ Ir"** (RI-08, RF-PRO-004): a recusa do servidor lista cada campo pelo rótulo; o "→ Ir" rola até ele e põe o foco (o destino no `title` e no `aria-label`); o campo fica com a borda de erro e o motivo abaixo.
- **Mensagens** (RI-40, RI-35): a área nativa do Joomla (`enqueueMessage`), posta logo abaixo da barra de botões pelo CSS e pelo layout do template; nas janelas, no alto da janela; cada mensagem com ×.
- **Blocos recolhíveis** (RI-57): todo bloco com título expande e retrai pelo triângulo, com `aria-expanded`; a escolha fica no navegador por tela.
- **Janelas** (RI-09, RI-53): script do template sobre o `joomla-dialog` nativo acrescenta minimizar (barra no canto, com restaurar e fechar), maximizar (só no computador) e fechar; no celular, a janela ocupa a tela.
- **Listas** (RI-06): toda lista tem busca e filtros pelas ferramentas de busca nativas (`filter_*.xml`), abertos no computador e recolhidos no celular, com uma etiqueta × por filtro ativo; toda coluna ordena nos dois sentidos; "Colunas" escolhe as visíveis (o seletor nativo de colunas da lista da 6.2; se não existir, script do template, gravado por usuário e por lista). Lista embutida num formulário ou numa janela fica sem caixa de seleção e vira cartão no celular.
- **Uma coluna** (RI-33): formulários, fichas, janelas e quadros em uma coluna, sem campos lado a lado nem quadro lateral.
- **Rolagem única** (RI-58, ADR 0018): só a página rola na vertical, com a barra sempre visível (`scrollbar-gutter: stable` e `overflow-y: scroll` no `html` pelo CSS do template); nenhuma tabela, bloco ou lista com rolagem vertical própria.
- **Consulta de outro registro em janela** (RI-09, ADR 0018): de dentro de uma ficha ou formulário, o link para outro registro (empresa, contato, colaborador, prospecção) abre a leitura dele na janela padrão, com "Abrir como página"; menu e listas abrem na página. Vale para as referências das telas da 3a e das entregas 1 e 2.
- **Referências e links** (chamados da versão anterior): toda referência a registro do sistema numa tela é link para consultá-lo, conforme a ACL; todo link que abre em nova aba ou em janela mostra o ícone que diz isso, com o texto no `title` e no `aria-label`.
- **Campo de relação** (chamados da versão anterior): todo campo que aponta para outro cadastro (empresa, contato, colaborador) busca também pelo CNPJ quando é empresa, oferece "Novo" quando a busca não acha (o cadastro abre em janela e, salvo, volta escolhido) e tem "Consultar", que abre a leitura do escolhido em janela; os dois só para quem tem a permissão.
- **Telas das entregas 1 e 2:** passam a usar as mesmas peças, sem mudar regra; o roteiro da 3a confere uma tela de cada componente.

### `com_prometheus_demandas`

- **Registrar demanda** (RF-PRO-001, RF-DEM-001, 002, 007, RN-01, 02, 03, 22, 25): uma tela só, em blocos: porta de entrada (1 a 5), empresa (seleção com busca; "Nova empresa" abre o cadastro da entrega 2 em janela), empresa nova e UF só leitura, vindas do cadastro; pessoas da prospecção, com o ponto focal (C02, C09); descrição da demanda; Líder (quem registra, só leitura; a conta sem colaborador ativo escolhe o Líder: acabamento, decisão 2B). A prospecção não tem título (C01). Em qualquer porta, escolhida a empresa, o bloco dela mostra as prospecções anteriores da mesma raiz, com link (RF-DEM-007); na porta 4, a prospecção anterior encerrada é obrigatória (C36, RN-22). Salvar cria a prospecção em Triagem, com o código interno `PROS-AAAA-NNNN` e a identificação `SIGLA-NNN/AAAA` (RN-04). O questionário pode ser respondido aqui ("Responder o questionário" abre a janela; "Usar estas respostas" leva o resultado ao formulário) ou depois, na ficha.
- **Questionário** (RF-DEM-008 a 013, RN-60, RN-33, RN-26): o Administrador mantém versões; só o rascunho muda; publicar põe a versão em uso e arquiva a anterior; a resposta guarda o texto da versão em que foi dada. Cada pergunta: enunciado, ajuda (até 500 caracteres), papel opcional (um por versão), opções com sigla (até 12) e pontos por dimensão (aderência, área, natureza). A tela de resposta tem, fixa no alto, "N de T respondidas · Faltam K: … · → Ir"; a pergunta sem resposta fica tracejada. "Revisar respostas" mostra o resumo na mesma janela, com o resultado da aderência (verde quando "Dentro do perfil"), a área, as áreas de apoio, a natureza e os níveis de maturidade; gravar preenche esses campos da prospecção e o TRL inicial vazio (RF-DEM-014). Se a área principal não for a do Líder, ao gravar abre o redirecionamento (RF-DEL-009).
- **Semente (decisão 4A):** o pacote publica a versão 2 com as 16 perguntas de `src/componentes/questionario/semente.ts` da versão congelada, nos textos em português, idempotente pelo código da versão.
- **Decisão da Coordenação** (RN-60, C37): quando o resultado é "Avaliar na reunião semanal", só quem tem a ação `prometheus.decidir_aderencia` grava a decisão, na seção Triagem. Acabamento (decisão 3C): só "Seguir com a prospecção" libera a Apresentação; "Fora do perfil" e "Encaminhar ou coexecutar" encerram como Não aderente.

### `com_prometheus_prospeccoes` (etapas 1 e 2)

- **Lista** (RF-PRO-001, 002, RN-04, RN-78): identificação, empresa, etapa, Líder, temperatura, área, atualizada em; filtros por etapa, Líder, área, temperatura, empresa, porta e situação; busca por identificação, empresa e Líder.
- **Ficha sem abas** (RI-33, RI-52, RF-PRO-007): a régua das 7 etapas (a 7 se chama "Encerramento"), sem rolagem horizontal; no celular, "Etapa N de 7" com o nome e a data. Abaixo, um cabeçalho curto (identificação, empresa, Líder, temperatura) e o quadro da etapa atual. Clicar numa etapa já feita abre a janela só de leitura com os campos dela e a data de saída.
- **Janelas da ficha** (RI-09): "Dados da prospecção" (o antigo Resumo, seção por seção, com a Qualificação, RF-DEM-014), "Empresas", "Histórico" (status, exceções, dispensas, delegações e a auditoria campo a campo, RF-PRO-006, RN-73), "Apresentação" e "Temperatura". O que outros componentes devolvem pelo `onPrometheusAbasDaFicha` vira ação do quadro.
- **Edição por seção** (RF-PRO-013, decisão 2B): o "Editar" de cada seção e o "Preencher" de cada pendência abrem a página de edição só com os campos daquela seção (`layout=secao&secao=<x>&tmpl=component`) na janela nativa, no ciclo `AdminModel → Table`, com o bloqueio de edição da prospecção e a validação da prospecção inteira; salvar fecha a janela e atualiza o quadro. O Líder não se troca na edição: só pelo aceite da delegação (RF-DEL-008). Acabamento (decisão 6C): em status final, só a seção nova Observações se edita.
- **Quadro da etapa** (RF-PRO-014, RF-PRO-007): "Para chegar a <próxima etapa>", "N de M feitos" e a barra; as pendências da regra (RN-71), cada uma com o ⓘ da regra e "Preencher", "Responder" (o questionário) ou "Escolher" (Líder e pessoas); "Feitos (N)" recolhido; no pé, "Mudar para <próxima etapa>" (desabilitado enquanto faltar pendência), as outras transições da etapa e, para quem é do grupo de dispensa, "Dispensar" em cada pendência dispensável. Com nada faltando, "Pronto para <próxima etapa>".
- **Status** (RF-PRO-002, 003, 004, 006, RN-71 a 73): pelo `com_workflow`, com os requisitos de cada transição no `#__prometheus_regras_requisito_transicao` e a conferência do `plg_workflow_prometheus`. A recusa lista cada pendência pelo rótulo, com "→ Ir" e o ⓘ da regra. A transição fora do quadro (RF-PRO-012) só a Coordenação autoriza, com motivo, e vai ao histórico como exceção.
- **Requisitos da Triagem para a Apresentação** (manual, seção 7.4): empresa, porte e UF (do cadastro), ao menos um ponto focal do grupo Empresa e parceiros (C09), o questionário respondido, a área principal e a natureza (RN-33, RN-26), a decisão da Coordenação quando o resultado for "Avaliar na reunião semanal" (C37) e o Líder com delegação aceita (C14). As outras transições da Triagem são as de encerramento (Não aderente, Desistência). **Da Apresentação para Demanda(s) Identificada(s):** a apresentação ou visita registrada (C16), os links da pasta e do canal (C15), o Líder designado e a temperatura calculada. Acabamento (decisão 4C): fora do on-line, a visita e os ambientes; e o resumo à empresa, como requisito próprio. Os de componentes não instalados não somam (decisão 8A).
- **Apresentação** (RF-APR-001, RN-53, C16): data da apresentação ou visita e percepções; gravadas depois do dia da reunião, ganham a marca de atraso, que fica no registro.
- **Temperatura** (RF-PRO-010, RN-70, D-28): calculada pelas seis questões da avaliação (respondidas só pelo Líder, acabamento, decisão 8C), nunca escolhida, ao completar o registro e a cada mudança de etapa; Quente com a pontuação mínima do parâmetro depois do fator de tempo.
- **Natureza** (RF-PRO-011, RN-26): vem do questionário; só quem tem `prometheus.enquadrar` troca à mão, na seção Qualificação.
- **Tags** (RD-19, chamados da versão anterior): o campo Tags da seção Enquadramento aceita incluir termo novo ("Incluir a tag"), para quem registra ou edita a prospecção, com as regras da RD-19 (texto igual a uma tag existente usa essa tag).

### `com_prometheus_delegacao` (condução)

- **Delegar** (RF-DEL-001 a 006, RN-34, 36 a 38, RN-78): a fila de condução da área principal, com a carga de cada um (prospecções a partir da Apresentação em que é Líder, mais as delegações pendentes para ele) contra `conducao.limite_por_lider`; sugere o primeiro com carga abaixo do limite; escolher alguém com carga cheia exige justificativa (acabamento, decisão 9B: um botão "Designar" em cada linha, com a justificativa acima da fila); fila esgotada registra a decisão da gestão como exceção, com justificativa e o valor do domínio `decisao_fila_esgotada`. Ao delegar, o designado vai para o fim da fila e recebe o aviso.
- **Minhas delegações** (RF-DEL-008): as pendentes para mim e o histórico; o número das pendentes no item do menu. A Coordenação e o Administrador cancelam a pendente, com motivo; a prospecção que se encerra a cancela sozinha (acabamento, decisão 10A: com motivo automático e e-mail ao designado).
- **Responder:** aceitar torna a pessoa Líder e marca a data da delegação (RN-02); recusar exige motivo e avisa quem delegou. O resumo da prospecção aparece na tela.
- **Aviso por e-mail** (decisão 3B): modelos do `com_mails` nos três idiomas, editáveis pelo Administrador em Sistema › Modelos de e-mail, no idioma de quem recebe: delegação recebida, recusa e cancelamento (para quem delegou). Falha no envio não desfaz a delegação; vai para o log e a lista continua mostrando a pendente.
- **Redirecionamento** (RF-DEL-009, RN-33): se a área principal não for a do Líder, a ficha mostra a sugestão aos aptos da área; o primeiro que assumir, com carga abaixo do limite, vira Líder; a troca manual da área fecha a sugestão aberta.
- **Carga e última designação:** o componente responde ao `onPrometheusCargaDoColaborador` da entrega 2 e atualiza a posição na fila pela designação, na mesma transação, com auditoria.

### `com_prometheus_regras`: dispensas (decisão 5B)

- Na pendência dispensável do quadro, "Dispensar" pede o motivo e grava a dispensa para a prospecção e o requisito, com auditoria; o servidor confere que quem concede está no grupo de dispensa do requisito.
- A dispensa vale até a prospecção sair da etapa; depois fica Encerrada. Quem concedeu ou o Administrador a encerra antes, com motivo.
- Lista "Dispensas": prospecção, requisito, concedida por, motivo, situação; filtros por situação, requisito e quem concedeu.

### Base: PTAX e aviso de sessão

- **PTAX** (RD-16, RD-17, decisão 6B): "Buscar na PTAX" no campo de dinheiro (quando a moeda não é a base) e na tela de Cotações consulta a cotação de venda do Banco Central para a moeda e a data (o último boletim até a data) e grava com a fonte PTAX. Só com a moeda base BRL e o parâmetro `cotacao.ptax_ligada`. Fora do ar, sem boletim ou moeda sem PTAX: a mensagem diz o motivo e a cotação continua digitável. A integração fica atrás de uma porta da biblioteca, e o sistema funciona com ela desligada.
- **Aviso de sessão** (RS-03, decisão 7B): o `plg_user_prometheussenha` devolve os prazos da sessão (inatividade e limite do dia); um script do `tpl_prometheus_admin` conta no navegador e, `sessao.minutos_aviso` antes do fim, mostra o aviso na área de mensagens: pela inatividade, com "Continuar conectado", que renova a sessão pela conferência do servidor; pelo limite do dia, sem o botão, só o aviso para salvar. O keepalive nativo das telas de edição não conta como uso. Ao vencer, volta à entrada.

### Sementes, menu e pacote

- **Domínios** (RD-19): porta de entrada (1 a 5), resultado da aderência (protegido o "Dentro do perfil"), papel da pergunta do questionário (protegidos), decisão da Coordenação, decisão da fila esgotada, situação da delegação, situação da dispensa, temperatura (Quente e Fria, protegidos).
- **Parâmetros:** `temperatura.*` (pontuação mínima e fator de tempo, D-28), `sessao.minutos_aviso`, `cotacao.ptax_ligada`.
- **Workflow:** o fluxo da prospecção no `com_workflow` com os 7 estágios e as transições das etapas 1 e 2 (e as de encerramento a partir delas), com os requisitos semeados.
- **ACL:** registrar demanda e responder o questionário: internos menos o Leitor; delegar e cancelar: Coordenação e Administrador; decidir a aderência e enquadrar: Coordenação e Administrador; transição fora do quadro: Coordenação; versões do questionário: Administrador; dispensar: o grupo de dispensa de cada requisito; lista Dispensas: quem tem acesso às Regras e quem está no grupo de dispensa de algum requisito (este só encerra as que concedeu; o Administrador encerra qualquer uma); o perfil Empresa / Parceiro convidado não vê nada da Entrada.
- **Menu "Prometheus":** grupo "Entrada" com Prospecções e Registrar demanda; Minhas delegações num grupo próprio, "Delegação" (como no mockup); Versões do questionário num grupo próprio, "Questionário", ao lado dos grupos do processo; Dispensas no grupo "Regras", depois de Requisitos da transição (como no mockup).
- **Pacote 1.2.0:** acrescenta os três componentes; a atualização sobre o 1.1.0 da AL_XAVIER cria as tabelas novas e mantém os dados das entregas 1 e 2.

## Regras de negócio

Esta rodada não cria regra de negócio nova; as decisões do ADR 0017 resolveram a PEN-203 e a PEN-204, e as regras de tela do ADR 0016 reescreveram RI-06, RI-08, RI-09, RI-12, RI-33, RI-35, RI-40, RI-52, RF-PRO-004, RF-PRO-013, RF-PRO-014, RF-DEM-012 e RF-DEM-014. Implementa RF-PRO-001 a 008, 010 a 014 (sem os Próximos passos), RF-DEM-001 a 014 (porta 5 sem conta-alvo), RF-DEL-001 a 006, 008 e 009, RF-APR-001, RN-01 a 04, 22, 25 (parte da prospecção), 26, 33, 34, 36 a 38, 53 (sem o alerta), 60, 70 a 73 e 78, RD-16, RD-17 e RS-03.

## Mockups

Alta fidelidade, clicável, 26 telas em computador e celular de 360 px, tema claro e escuro, nos cinco estados: <https://claude.ai/artifact/XpFxQoYzAqLs6FNbuRA2BT> (versão 8; cópia em `docs/especificacoes/mockups/2026-12-11-entrada-3a.html` e em `/mnt/project-files/entrega-3/prometheus-entrada-3a.html`). Aprovados pelo Bruno em 11/12/2026, depois das regras de tela do ADR 0016 pedidas entre 05/12 e 11/12.

## Critérios de aceite

- [ ] `RI-12`: quando qualquer tela da Entrada ou das entregas 1 e 2 é aberta, então todo campo e toda coluna têm o ⓘ com o resumo, e nenhum código de requisito ou da documentação aparece na tela, nem na dica.
- [ ] `RI-08`: quando alguém salva um formulário com obrigatório vazio, então a mensagem lista o campo com "→ Ir", que leva a ele; antes de salvar, a barra mostra "N de M obrigatórios preenchidos".
- [ ] `RI-06`: quando a lista de prospecções é aberta no computador, então os filtros estão abertos, cada filtro ativo tem a etiqueta ×, toda coluna ordena e "Colunas" esconde e mostra colunas; no celular, os filtros vêm recolhidos.
- [ ] `RF-PRO-001`: quando alguém registra uma demanda, então nasce uma prospecção em Triagem, com a identificação `SIGLA-NNN/AAAA` e quem registrou como Líder.
- [ ] `RF-DEM-012`: quando o questionário tem pergunta sem resposta, então o alto da janela mostra "Faltam K" e o "→ Ir" leva à primeira.
- [ ] `RF-DEM-013`: quando o questionário é gravado na ficha, então a área, as áreas de apoio, a natureza e o resultado da aderência aparecem na seção Qualificação, com a versão e quem respondeu.
- [ ] `RF-DEM-008`: quando o Administrador publica a versão 3, então a 2 fica arquivada e as respostas já gravadas continuam mostrando o texto da versão 2.
- [ ] `RF-PRO-013`: quando alguém clica em "Preencher" numa pendência, então abre a janela só com os campos daquela seção, a prospecção fica bloqueada para os outros e salvar atualiza o quadro.
- [ ] `RF-PRO-004`: quando alguém tenta mudar para Apresentação com pendência, então a mudança é recusada e cada pendência aparece pelo rótulo, com "→ Ir".
- [ ] `RF-PRO-012`: quando a Coordenação autoriza a transição fora do quadro com motivo, então a mudança acontece e o histórico a mostra como exceção; outro perfil não vê a ação e a URL direta é recusada.
- [ ] `RN-71` (dispensa): quando alguém do grupo de dispensa dispensa um requisito com motivo, então a pendência deixa de contar para aquela prospecção; quando a prospecção sai da etapa, a dispensa fica Encerrada.
- [ ] `RF-DEL-002`: quando a Coordenação abre "Delegar a condução", então o sistema sugere o primeiro da fila com carga abaixo do limite; escolher alguém com carga cheia exige justificativa.
- [ ] `RF-DEL-008`: quando o designado aceita, então ele vira Líder, a data da delegação é marcada e quem delegou vê a mudança; na delegação, o designado recebe o e-mail no idioma dele (no Mailpit da AL_XAVIER).
- [ ] `RN-78`: quando uma prospecção vai da Triagem para a Apresentação, então ela passa a contar na carga do Líder em Filas por área e na tela de delegar.
- [ ] `RF-DEL-009`: quando a área principal gravada não é a do Líder, então a ficha mostra o redirecionamento; o primeiro apto que assume vira Líder.
- [ ] `RF-APR-001`: quando as percepções são gravadas depois do dia da apresentação, então o registro mostra a marca de atraso.
- [ ] `RN-70`: quando o registro se completa ou a etapa muda, então a temperatura é recalculada pela avaliação, e não há campo para escolhê-la.
- [ ] `RD-16`: quando alguém clica em "Buscar na PTAX" num campo em dólar, então a cotação de venda e a data do boletim são preenchidas; com o serviço fora do ar, a mensagem diz o motivo e a cotação continua digitável.
- [ ] `RS-03`: quando faltam `sessao.minutos_aviso` minutos para o fim por inatividade, então o aviso aparece com "Continuar conectado", que renova a sessão; pelo limite do dia, o aviso vem sem o botão.
- [ ] `RI-10`: quando qualquer tela da Entrada é aberta a 360 px, então nenhuma rola na horizontal, inclusive a régua de etapas.
- [ ] `RR-03`: quando o pacote 1.2.0 é instalado na AL_XAVIER sobre o 1.1.0, então a comparação do núcleo não acha diferença e os dados das entregas 1 e 2 ficam.
