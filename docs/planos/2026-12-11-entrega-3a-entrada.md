# Entrega 3, rodada 3a, a Entrada (Triagem e Apresentação): plano

Data: 2026-12-11 · Especificação: `docs/especificacoes/2026-12-11-entrega-3a-entrada.md` · Situação: aprovado (Bruno, 11/12/2026)

> **Para agentes:** execute com `superpowers:subagent-driven-development`, como o plano de desenvolvimento já prevê (cada tarefa em contexto novo, um PR por componente ou tarefa, sem teto de linhas, commits legíveis; ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla e `verification-before-completion` antes de dizer pronto. **Testes automatizados não entram nos PRs das tarefas 3.1 a 3.9** (AGENTS.md, seção 9): a conferência de cada tarefa é feita pelos checks e num Joomla descartável no contêiner (AGENTS.md, seção 15); os testes vêm na tarefa 3.10, depois da verificação do Bruno. Os passos usam caixas (`- [ ]`). Leia junto a especificação e os mockups aprovados (`docs/especificacoes/mockups/2026-12-11-entrada-3a.html`): a nota acima de cada tela diz o comportamento esperado.

**Objetivo:** entregar a rodada 3a do `pkg_prometheus` (padrão de telas da Entrada, dispensas, PTAX, aviso de sessão, demandas, prospecções nas etapas 1 e 2 e delegação da condução), instalada na AL_XAVIER e verificada pelo Bruno.

**Arquitetura:** os três componentes novos seguem o molde das entregas 1 e 2: CRUD no ciclo nativo `AdminModel → Table` com as bases da `lib_prometheus`; regra (questionário, requisitos da transição, temperatura, carga, fila, dispensa) em domínio e caso de uso, sem classe do Joomla; adaptadores em `Infraestrutura/`. Prospecções usa Empresas, Contatos e Colaboradores pelo serviço público; Demandas e Delegação usam Prospecções pelo serviço público dela; os Cadastros perguntam a Prospecções e a Delegação por evento (carga, prospecções aceitas, dependências). O padrão de telas vive no `tpl_prometheus_admin` (CSS, scripts, overrides de layout) e na `lib_prometheus` (layouts de campo), para todas as telas.

**Pilha:** Joomla 6.2, PHP 8.4, MariaDB 11.8; Composer só para ferramentas; GitHub Actions nos runners gratuitos.

## Restrições globais

As do plano da entrega 2 (`docs/planos/2026-12-04-entrega-2-cadastros.md`, "Restrições globais"), mais:

- Namespaces `Prometheus\Component\Demandas`, `Prometheus\Component\Prospeccoes` e `Prometheus\Component\Delegacao`; tabelas `#__prometheus_demandas_*`, `#__prometheus_prospeccoes_*`, `#__prometheus_delegacao_*`; componentes novos em 1.0.0, com `sql/updates/mysql/1.0.0.sql`; pacote e biblioteca 1.2.0; componentes já instalados que mudam sobem a versão menor.
- Nenhum código de requisito ou da documentação (RN, RF, C01 a C37, D-xx, E-xx, M0 a M5, decisão, entrega, rodada) em `.ini`, layout ou mensagem (ADR 0016).
- Todo campo e toda coluna novos têm a chave do resumo do ⓘ nos três idiomas, com o sufixo `_DICA`.
- Uma coluna em toda tela; nenhuma tela rola na horizontal a 360 px.
- Menu: cada tarefa de componente acrescenta os itens dela ao preset `prometheus`, no grupo "Entrada", no grupo "Questionário" (Versões do questionário) ou no grupo "Regras" (Dispensas), como no mockup.
- Dados fictícios com e-mails `@exemplo.invalid`.

## Pontos de atenção

1. **Edição da seção na janela nativa** (tarefa 3.6): a página `tmpl=component` precisa do bloqueio de edição, do token e da volta à ficha ao salvar ou cancelar; fechar a janela pelo × libera o bloqueio (o `checkin` do Cancelar).
2. **Duas pessoas mudam a mesma prospecção de status** (tarefa 3.6): a conferência dos requisitos lê o registro gravado na transação da transição, não o da tela.
3. **Delegação em corrida** (tarefa 3.8): duas delegações pendentes para a mesma prospecção não coexistem; o aceite que chega depois do cancelamento é recusado sem mudar o Líder.
4. **E-mail fora do ar** (tarefa 3.8): a delegação grava mesmo sem envio; o erro vai para o log.
5. **PTAX sem resposta** (tarefa 3.3): tempo limite curto (5 s), mensagem com o motivo, campo continua digitável; nada de erro do PHP na tela.
6. **Sessão com várias abas** (tarefa 3.2): "Continuar conectado" numa aba renova a contagem das outras (lida do servidor a cada resposta).
7. **Pacote sobre o 1.1.0 da AL_XAVIER** (tarefa 3.9): componentes novos se instalam com as tabelas e o workflow; os dados das entregas 1 e 2 ficam.

## Implementação

### Tarefa 3.1: padrão de telas da Entrada (template, biblioteca e telas existentes)

- [ ] `lib_prometheus`: layout de campo com o ⓘ (`layouts/prometheus/campo/rotulo.php`), que lê a chave `<RÓTULO>_DICA` e monta o link com `title`, `aria-label` e o resumo (`role="tooltip"`, `aria-describedby`); sem link até a wiki (entrega 8). Cabeçalho de coluna com o ⓘ pelo mesmo resumo.
- [ ] `tpl_prometheus_admin`: scripts `barra-de-preenchimento.js` (lê `[required]` do `form.form-validate`, "N de M obrigatórios preenchidos · Faltam … · → Ir"), `lista-de-erros.js` (transforma a lista de erros do formulário em itens com "→ Ir" que rola e põe o foco), `blocos.js` (recolher e expandir pelo título, `aria-expanded`, escolha no `localStorage` por tela), `janela.js` (minimizar, maximizar só acima de 768 px, fechar, sobre o `joomla-dialog`); CSS da área de mensagens abaixo da barra de botões, com × em cada mensagem, dos filtros abertos no computador e recolhidos no celular, das etiquetas × dos filtros ativos e do "→ Ir" em pílula.
- [ ] Rolagem única (RI-58): CSS do `tpl_prometheus_admin` com a barra vertical sempre visível e sem rolagem vertical interna em tabela, bloco ou lista.
- [ ] Consulta de outro registro em janela (RI-09, ADR 0018): `lib_prometheus` com o layout do link para registro (abre a leitura na janela padrão, com "Abrir como página"); visão de leitura em janela (`tmpl=component`) de empresa, contato, colaborador e prospecção; ligar nas referências das telas da 3a e das entregas 1 e 2.
- [ ] Referências e links (chamados A66 e A77): ícone e texto no link que abre em nova aba ou em janela; toda referência a registro é link para consultá-lo, conforme a ACL.
- [ ] Escolha de colunas: conferir no código da etiqueta 6.2 do `joomla/joomla-cms` o seletor nativo (`table.columns`); se existir, ligar em todas as listas do Prometheus; se não, script do template com a escolha por usuário e lista.
- [ ] `ferramentas/verificar-padrao-de-telas`: recusa código de requisito ou da documentação nos `.ini` e nos layouts (expressão para `RN-`, `RF-`, `RI-`, `C\d\d`, `D-\d`, `E-\d`, `M[0-5]\b`), com lista de exceções que só diminui; `verificar-idiomas.php` exige o `_DICA` de todo rótulo de campo e de coluna.
- [ ] Telas das entregas 1 e 2: trocar os textos que hoje mostram código, acrescentar os `_DICA`, ligar os scripts; sem mudar regra.
- [ ] Conferir: as telas de Empresas, Colaboradores, Parâmetros e Cotações a 1280 e 360 px, claro e escuro; o check novo verde.

### Tarefa 3.2: aviso de sessão (decisão 7B)

- [ ] `plg_user_prometheussenha`: devolve os prazos da sessão (fim por inatividade e fim do dia) num atributo do `body` ou num pedido AJAX com token; tarefa `continuarConectado` que passa pela conferência do servidor e renova só a inatividade, sem passar do limite do dia. O keepalive nativo não conta como uso (o plugin não renova a contagem própria na requisição do keepalive).
- [ ] `tpl_prometheus_admin`: `sessao.js` conta no navegador e, `sessao.minutos_aviso` antes do fim, põe o aviso na área de mensagens (no alto da janela aberta, se houver); com o botão pela inatividade, sem ele pelo limite do dia; ao vencer, vai para a entrada.
- [ ] Semente do parâmetro `sessao.minutos_aviso` (5) pelo serviço das Regras.
- [ ] Conferir: ponto de atenção 6; os dois avisos com prazos curtos no Joomla descartável.

### Tarefa 3.3: PTAX (decisão 6B)

- [ ] `lib_prometheus`: porta `CotacaoExterna` (`venda(Moeda $moeda, \DateTimeImmutable $data): ?Cotacao`) e adaptador `PtaxDoBancoCentral` (serviço OData público do Banco Central, último boletim de fechamento até a data, tempo limite de 5 s; URL base no parâmetro `cotacao.ptax_url`).
- [ ] `DinheiroField` e `dinheiro.js`: "Buscar na PTAX" quando a moeda não é a base, a base é BRL e `cotacao.ptax_ligada` está ligado; preenche cotação e data; falha mostra o motivo na área de mensagens.
- [ ] `com_prometheus_configuracao`, tela Cotações: o mesmo botão; grava com a fonte PTAX.
- [ ] Sementes: `cotacao.ptax_ligada` (ligado), `cotacao.ptax_url`.
- [ ] Conferir: ponto de atenção 5 com um servidor falso (`php -S`) que responde, demora e falha; a conferência contra o Banco Central fica para a AL_XAVIER (o contêiner pode não alcançar o site: palpite).

### Tarefa 3.4: dispensas no `com_prometheus_regras` (decisão 5B)

- [ ] Domínio e casos de uso: `ConcederDispensa` (confere o grupo de dispensa do requisito, motivo obrigatório, uma ativa por prospecção e requisito), `EncerrarDispensa` (quem concedeu ou o Administrador, motivo), `EncerrarDispensasDaEtapa` (chamado pela transição: encerra as ativas da prospecção que sai da etapa).
- [ ] Tabela `#__prometheus_regras_dispensa` (já existe): acrescentar concedida por, concedida em, encerrada por, encerrada em, motivo do encerramento, pelo `sql/updates`.
- [ ] `RegrasService`: `dispensar(int $requisitoId, string $contexto, int $registroId, string $motivo): void`, `podeDispensar(int $requisitoId): bool`, `encerrarDaEtapa(string $contexto, int $registroId): void`.
- [ ] Tela Dispensas L (filtros situação, requisito e quem concedeu), diálogo do motivo; item no menu, no grupo Regras, depois de Requisitos da transição.
- [ ] Conferir: conceder, a pendência some, encerrar pela transição e à mão; quem não é do grupo recebe recusa pela URL direta.

### Tarefa 3.5: `com_prometheus_demandas`

- [ ] Domínio: `Questionario` (versão, perguntas, opções, pontos por dimensão, um papel por versão), `ResultadoDoQuestionario` (aderência, área principal, áreas de apoio, natureza, níveis de maturidade a partir dos pontos), `PortaDeEntrada` (porta 4 exige anterior encerrada; porta 5 sem conta-alvo até a entrega 6).
- [ ] Casos de uso: `RegistrarDemanda` (cria a prospecção pelo `ProspeccoesService::criar()`, da tarefa 3.6, com o Líder igual a quem registra), `ResponderQuestionario` (grava a resposta com o texto da versão e preenche a qualificação pelo `ProspeccoesService::qualificar()`), `PublicarVersao` (arquiva a anterior). O `DecidirAderencia` foi absorvido pela seção Triagem da ficha (tarefa 3.6): o campo da decisão só se grava com `prometheus.decidir_aderencia`, lê do domínio `decisao_coordenacao` (sem "Avaliar na reunião semanal") e o requisito `decisao_da_coordenacao` da transição só se cumpre com uma decisão desse domínio. Gravar o questionário também preenche o TRL inicial vazio da prospecção (RF-DEM-014).
- [ ] Tabelas: `demanda`, `questionario_versao`, `pergunta`, `opcao`, `resposta`, `resposta_item`.
- [ ] Telas do mockup: Registrar demanda (com o erro), Responder o questionário (janela, progresso fixo, "→ Ir"), Revisar respostas, Versões do questionário L, Editar a versão (rascunho; publicada só leitura).
- [ ] Escolhida a empresa, em qualquer porta, as prospecções anteriores da mesma raiz aparecem no bloco da empresa, com link (chamado A56, RF-DEM-007).
- [ ] Semente da versão 2: converter as 16 perguntas de `src/componentes/questionario/semente.ts` da versão congelada (ler por `add_repo` de `BrunoLXavier/Prometheus`, só leitura) num arquivo de semente do componente, idempotente pelo código da versão.
- [ ] Domínios porta de entrada, resultado da aderência, papel da pergunta e decisão da Coordenação; ACL; pacote e menu.
- [ ] Conferir: critérios de RF-PRO-001, RF-DEM-008, 012 e 013 no Joomla descartável, a 360 px.

Esta tarefa depende do `ProspeccoesService` da tarefa 3.6: faça a 3.6 antes, ou as duas no mesmo ramo, nesta ordem de commits.

### Tarefa 3.6: `com_prometheus_prospeccoes`, ficha, workflow e Triagem

- [ ] Domínio: `Prospeccao` (código `PROS-AAAA-NNNN`, identificação `SIGLA-NNN/AAAA` pelo sequencial da empresa no ano, Líder único), `RequisitosDaTriagem` e `RequisitosDaApresentacao` (lista da especificação, "Requisitos"), `Etapas` (as 7, com nomes dos termos).
- [ ] Casos de uso: `CriarProspeccao`, `Qualificar`, `MudarDeStatus` (pela transição do `com_workflow`, com a conferência do `plg_workflow_prometheus`, a dispensa do `RegrasService` e o encerramento das dispensas da etapa), `TransicaoForaDoQuadro` (Coordenação, motivo, exceção no histórico), `EditarSecao` (só os campos da seção, validação da prospecção inteira).
- [ ] `ProspeccoesService`: `criar(array $dados): int`, `qualificar(int $id, array $resultado): void`, `prospeccao(int $id): ?array`, `trocarLider(int $id, int $colaboradorId): void`, `cargaDeConducao(array $colaboradorIds): array`.
- [ ] Tabelas: `prospeccao`, `prospeccao_sequencia`, `prospeccao_pessoa` (grupo, ponto focal), `prospeccao_empresa`; o workflow "Prospecção" no `com_workflow` com os 7 estágios e as transições das etapas 1 e 2 e de encerramento, e os requisitos em `#__prometheus_regras_requisito_transicao`.
- [ ] Telas do mockup: Prospecções L, Ficha (régua, cabeçalho, quadro), janelas Dados da prospecção, Empresas, Histórico, etapa já feita, Preencher (página `layout=secao&secao=<x>&tmpl=component`), Transição recusada.
- [ ] Campo de relação da `lib_prometheus` (chamados A54 e A55): busca (empresa também por CNPJ), "Novo" em janela que volta com o registro escolhido e "Consultar" em janela, conforme a ACL; usado nas pessoas e na empresa da prospecção e, na 3.5, no Registrar demanda.
- [ ] Tags da seção Enquadramento aceitam termo novo (chamado A67, RD-19).
- [ ] Ouvintes por evento: `onPrometheusCargaDoColaborador` (condução, a partir da Apresentação, RN-78, mais as pendentes, pela Delegação), `onPrometheusDependenciasDoRegistro` (empresa, contato e colaborador citados), `onPrometheusProspeccoesAceitasDaRaiz` (evento novo na biblioteca, `ProspeccoesAceitasDaRaizEvent`, que o adaptador da porta `ProspeccoesAceitasDaRaiz` das Empresas passa a disparar; responde zero até a 3b).
- [ ] Domínios temperatura e etapas; ACL (inclui `prometheus.enquadrar` e `prometheus.transicao_excecao`); pacote e menu.
- [ ] Conferir: pontos de atenção 1 e 2; critérios de RF-PRO-004, 012, 013, RN-71 (dispensa) e RI-10 (régua a 360 px).

### Tarefa 3.7: `com_prometheus_prospeccoes`, Apresentação e temperatura

- [ ] Domínio: `Temperatura` (seis questões, pontos, fator de tempo, Quente a partir de `temperatura.minimo_quente`), `RegistroDaApresentacao` (marca de atraso quando as percepções são gravadas depois do dia da reunião).
- [ ] Casos de uso: `RegistrarApresentacao`, `AvaliarTemperatura` (chamado ao completar o registro e em `MudarDeStatus`).
- [ ] Colunas da C15 e da C16 e as respostas da avaliação; o quadro da etapa 2 (apresentação, pasta e canal, Líder, temperatura).
- [ ] Telas do mockup: Ficha na Apresentação, janelas Registrar a apresentação e Temperatura.
- [ ] Parâmetros `temperatura.minimo_quente` e `temperatura.fator_tempo` (valores do manual, D-28); domínio formato da apresentação.
- [ ] Conferir: critérios de RF-APR-001 e RN-70.

### Tarefa 3.8: `com_prometheus_delegacao` (condução)

- [ ] Domínio: `SugestaoDaFila` (primeiro com carga abaixo do limite), `Delegacao` (pendente, aceita, recusada, cancelada; uma pendente por prospecção), `Redirecionamento`.
- [ ] Casos de uso: `Delegar` (carga cheia exige justificativa; fila esgotada grava a exceção com o domínio `decisao_fila_esgotada`; o designado vai ao fim da fila pelo `ColaboradoresService::designar()`), `Aceitar` (troca o Líder pelo `ProspeccoesService::trocarLider()`), `Recusar`, `Cancelar`, `AssumirRedirecionamento`.
- [ ] `ColaboradoresService` (entrega 2) ganha `designar(int $colaboradorId, string $area, string $tipo): void`: fim da fila e última designação, na mesma transação, com auditoria.
- [ ] Tabelas: `delegacao`, `delegacao_resposta`.
- [ ] Modelos do `com_mails` (`com_prometheus_delegacao.recebida`, `.recusada`, `.cancelada`) nos três idiomas, enviados no idioma de quem recebe; falha vai para o log.
- [ ] Telas do mockup: Delegar a condução, Minhas delegações (contagem no item do menu), Responder, Redirecionamento na ficha; Filas por área com carga e última designação de verdade.
- [ ] Ouvinte de `onPrometheusCargaDoColaborador` para as pendentes; ACL; pacote e menu.
- [ ] Conferir: pontos de atenção 3 e 4; critérios de RF-DEL-002, 008, 009 e RN-78; o e-mail no Mailpit do Joomla descartável.

### Tarefa 3.9: pacote 1.2.0, instalação e roteiro

- [ ] Pacote 1.2.0 com tudo acima; `verificar-atualizacoes-sql.sh` verde.
- [ ] Conferir no Joomla descartável: instalar 1.1.0, criar dados fictícios das entregas 1 e 2, atualizar para 1.2.0 (ponto de atenção 7).
- [ ] Instalar na AL_XAVIER pelo Remote Control: cópia do banco e dos arquivos antes, comparação do núcleo depois; falhou, restaura com o ok do Bruno.
- [ ] Roteiro `docs/verificacao/entrega-3a.md` (com um passo em que um usuário de PMO de PDI acha onde cadastrar empresa, chamado do Azure), um passo por critério de aceite, com dados fictícios, e a lista dos requisitos de componentes ainda não instalados (decisão 8A); entregar ao Bruno.

### Tarefa 3.10: testes (depois da verificação do Bruno)

> Desde 14/12/2026 (decisão 13A), a 3.10 roda depois do acabamento da 3a e cobre também ele; a atualização testada no CI parte do 1.2.0. Ver `docs/planos/2026-12-14-acabamento-3a.md`, tarefa 3.10.

- [ ] Unidade: `Questionario`, `ResultadoDoQuestionario`, `RequisitosDaTriagem`, `RequisitosDaApresentacao`, `Temperatura`, `RegistroDaApresentacao`, `SugestaoDaFila`, `Delegacao`, dispensa, casos de uso com dublês; meta de 80% das linhas de `Dominio/` e `Aplicacao/`.
- [ ] Integração: tabelas, sementes (questionário versão 2, workflow, requisitos), transição recusada e aceita, dispensa, delegação com troca de Líder e fila, carga pelo evento, atualização do 1.1.0 para o 1.2.0.
- [ ] Ajustes pendentes da entrega 2: `COMMIT` e `VERSAO` de `ferramentas/montar-pacote-anterior.sh` para o 1.1.0; foto da versão anterior chaveada por id; grupo 8 fixo trocado pela busca do grupo; asserção `'31'` fraca reforçada.
- [ ] Cada teste cita o requisito; PR próprio.

## Como testar

- Checks do projeto (AGENTS.md, seção 8), com a evidência em cada PR.
- Conferência de cada tarefa num Joomla descartável no contêiner (AGENTS.md, seção 15), com Playwright a 1280 e 360 × 800 px, claro e escuro.
- Verificação do Bruno na AL_XAVIER pelo roteiro `docs/verificacao/entrega-3a.md`; achados pelo sistema de achados.
- Testes automatizados só na tarefa 3.10.

## Riscos e volta atrás

- **Seletor de colunas nativo ausente na 6.2** (palpite: existe desde a 4.2, não conferido): script próprio do template, custo de meio dia.
- **Página da seção dentro do `joomla-dialog`** (não provado na prova de conceito): se o ciclo nativo não fechar bem dentro da janela, a edição abre em página própria com volta à ficha, e o Bruno decide.
- **Padrão de telas mexe nas entregas 1 e 2** (tarefa 3.1): os testes de integração das entregas 1 e 2 rodam no CI e acusam regressão.
- **Banco Central inacessível do contêiner**: conferência com servidor falso; a de verdade na AL_XAVIER.
- **Instalação na AL_XAVIER falha:** restaurar a cópia feita antes (`docs/operacao/instalacao-do-pacote.md`), com o ok do Bruno.
- Cada tarefa é um PR: desfazer é reverter o PR.

## Andamento

- [x] Especificação e plano aprovados
- [x] 3.1 Padrão de telas
- [x] 3.2 Aviso de sessão
- [x] 3.3 PTAX
- [x] 3.4 Dispensas
- [x] 3.5 Demandas
- [x] 3.6 Prospecções: ficha, workflow e Triagem
- [x] 3.7 Prospecções: Apresentação e temperatura
- [x] 3.8 Delegação
- [x] 3.9 Pacote, instalação e roteiro
- [x] Verificado pelo Bruno (14/12/2026; respostas do questionário em `docs/verificacao/entrega-3a.md`, seção 5)
- [ ] Acabamento da 3a (tarefas 3.11 a 3.19): `docs/especificacoes/2026-12-14-acabamento-3a.md` e `docs/planos/2026-12-14-acabamento-3a.md` (decisão 13A: o acabamento vem antes dos testes)
- [x] 3.10 Testes, depois do acabamento e da verificação dele, cobrindo também o acabamento (tarefa 3.10 do plano do acabamento) (PRs 74 e 75, 16/12/2026)
