# Segundo acabamento da rodada 3b da entrega 3 (Entrada): plano

Data: 2026-12-18 · Especificação: `docs/especificacoes/2026-12-18-acabamento-3b-2.md` · Situação: aprovado pelo Bruno em 21/12/2026

> **Para agentes:** execute com `superpowers:subagent-driven-development`, como o plano do primeiro acabamento da 3b: cada tarefa em contexto novo, um PR por tarefa, sem teto de linhas, em commits legíveis (ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla e `verification-before-completion` antes de dizer pronto. **Testes automatizados não entram nos PRs das tarefas 3.35 a 3.40** (AGENTS.md, seção 9). A conferência de cada tarefa usa os checks e um Joomla descartável no contêiner (AGENTS.md, seção 15), com o pacote 1.3.1 instalado antes. Os testes vêm na tarefa 3.28, depois da verificação do Bruno, e cobrem a 3b e os dois acabamentos. Leia junto a especificação, o ADR 0021 e o mockup (`docs/especificacoes/mockups/2026-12-14-entrada-3b.html`, versão 3, grupo "Acabamento 2" e as telas que a nota marca como mudadas).

**Objetivo:** pacote `pkg_prometheus` 1.3.2 com as decisões do Bruno de 18/12/2026 (ADR 0021), instalado na AL_XAVIER sobre o 1.3.1 e verificado pelo Bruno; depois, a tarefa 3.28.

**Arquitetura:** a mesma da 3b. Regra nova em domínio e caso de uso (a empresa da prospecção, o aviso por pessoa, a recusa ao responsável atual, o cancelamento anual); tela em visão e layout; um componente pergunta a outro só pelo serviço público ou por evento (a Delegação passa a troca às Prospecções no evento do aceite, e as Prospecções gravam a linha com a ação nova da Auditoria, que vem da biblioteca).

**Pilha:** Joomla 6.2, PHP 8.4, MariaDB 11.8; Composer só para ferramentas; GitHub Actions nos runners gratuitos.

## Restrições globais

As dos planos da 3a, da 3b e do primeiro acabamento da 3b, mais:

- **Versões:** pacote 1.3.2; a primeira tarefa que muda uma extensão sobe a versão de correção dela e cria o `sql/updates/mysql/<versão>.sql` (vazio, se o banco não muda); as tarefas seguintes acrescentam ao mesmo arquivo, sem subir de novo.
- Nada que a semente já gravou muda só pela semente: a retirada do Encerrar dos outros grupos é um método explícito, idempotente e anotado em `#__prometheus_prospeccoes_semeado`, que só age sobre a regra que o 1.3.1 gravou (grupos 11 a 20 permitidos, nenhum negado); o que o Administrador mudou fica, com uma linha no log.
- Texto novo nos três `.ini`, com o `_DICA` de todo campo e coluna novos; nenhum código da documentação na tela (ADR 0016).
- Toda recusa nova vale também pela URL direta e pelo POST forjado.
- Conferência a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal.

| Extensão | Versão hoje | Versão nova | Tarefa que sobe |
| --- | --- | --- | --- |
| `pkg_prometheus` | 1.3.1 | 1.3.2 | 3.40 |
| `com_prometheus_prospeccoes` | 1.4.1 | 1.4.2 | 3.35 |
| `com_prometheus_regras` | 1.4.1 | 1.4.2 | 3.39 |
| `com_prometheus_delegacao` | 1.1.1 | 1.1.2 | 3.38 |
| `com_prometheus_auditoria` | 1.2.2 | 1.2.3 | 3.38 (rótulo da ação nova) |
| `lib_prometheus` | 1.2.3 | 1.2.4 | 3.37 (`AclDoPacote`; a 3.38 acrescenta a `AcaoAuditada`) |

## Pontos de atenção

1. **A principal é fixa** (3.35): `empresa_id` está em `ProspeccaoTable::FIXOS` e só se grava na criação (`CriarProspeccao`). A conferência nova vai no domínio, num lugar só, e a usam a Proposta, a janela Empresas e o caminho que grava a principal; a criação não tem vinculada nem parceira, então ali ela só passa.
2. **Aviso por pessoa** (3.36): a marca de cada pessoa se grava depois do envio dela, fora da transação da gravação da seção e dentro da `PosseTemporaria` (como no primeiro acabamento); duas gravações seguidas não mandam duas vezes à mesma pessoa (índice único em prospecção, pessoa e faixa; a inserção que perde a corrida não reenvia).
3. **Encerrar na atualização** (3.37): conferir a regra exata do ativo antes de tirar; o 1.3.1 da AL_XAVIER gravou os grupos 11 a 20 (relatório da instalação de 18/12/2026).
4. **Troca no Histórico** (3.38): a linha da trilha sai na mesma transação do aceite, com a ação nova; a linha antiga de mudança de campo do responsável deixa de ser gravada para a troca (só uma linha por troca).
5. **Cancelamento anual** (3.39): a anterior volta ao fim de 31/12 do ano dela (01/01 seguinte, 03:00 em UTC), sem passar do fim da cancelada (resposta 8A); a rotina anual de 01/01 cria a cópia como antes.

## Implementação

### Tarefa 3.35: Prospecções, empresa da prospecção, "Minhas" e cláusula (6B, 7B, 10B)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `Dominio/` (classe nova, por exemplo `EmpresasDaProspeccao`) | uma conferência só: a principal não é vinculada nem parceira de PD&I ativa; devolve o nome da que colide |
| `Aplicacao/RegistrarProposta.php`, `GravarLigacoes.php` e o caminho que grava a principal | passam a usar a conferência do domínio, sem regra repetida |
| `Extension/MinhasNaConsulta.php` | "Só as minhas" inclui `a.created_by` igual à conta; a conta sem colaborador vê as que registrou |
| idiomas | o vazio de "Minhas" com "quem registrou a demanda" |
| `Extension/RequisitosDasTransicoes.php` e `FechamentoNaTela.php` | a cláusula com o potencial em Não sai de `OCULTOS_QUANDO_NAO_SE_APLICAM`, aparece com a etiqueta "Não se aplica" e conta como feita |
| `sql/updates/mysql/1.4.2.sql` | vazio |

Conferência: a conferência do domínio pelos três caminhos, com um POST forjado; "Só as minhas" com o Líder, com quem registrou e com uma conta sem colaborador; quadro da etapa 5 com PI em Sim sem cláusula, com cláusula e em Não.

### Tarefa 3.36: aviso do ticket por pessoa (8B)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `sql/updates/mysql/1.4.2.sql` e o `install` | tabela `#__prometheus_prospeccoes_ticket_aviso` (`prospeccao_id`, `user_id`, `faixa` `DECIMAL(20,4)`, `enviado_em`), chave única nos três primeiros |
| `Dominio/AvisoDoTicket.php`, `Aplicacao/AvisarTicket.php`, porta e adaptador | o aviso vai a quem da Coordenação ativa não tem a marca da faixa; cada envio que sai grava a marca; com todos marcados, grava `faixa_avisada` e a trilha, como hoje |
| mensagem da ficha | "não saiu para N das M pessoas da Coordenação; será tentado de novo para quem faltou", nos três idiomas |

Conferência: SMTP falso que recusa uma pessoa e aceita as outras; a gravação seguinte manda só a ela; faixa maior manda a todos; duas gravações simultâneas não repetem o envio.

### Tarefa 3.37: "Encerrar a prospecção" só do Líder e da Coordenação (9B)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `lib_prometheus`, `AclDoPacote` | `prometheus.encerrar` só para o Líder Responsável e a Coordenação na instalação limpa |
| `Extension/PermissaoDoEncerrar.php` | método novo que, com a regra do ativo igual à do 1.3.1, a reduz aos dois grupos, uma vez só (marca própria em `#__prometheus_prospeccoes_semeado`); com outra regra, só a linha no log |

Conferência: instalação limpa (só os dois grupos); atualização do 1.3.1 sem mudança (os outros perdem); com o Administrador tendo mudado a regra antes (fica, com o log); reinstalar por cima não muda nada.

### Tarefa 3.38: Delegação, o responsável atual e a troca no Histórico (4B, 5B)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `com_prometheus_delegacao`: caso de uso de delegar | recusa a execução ao responsável atual (pergunta às Prospecções pelo serviço público), com a mensagem própria; `sql/updates/mysql/1.1.2.sql` vazio |
| `tmpl/delegar/default.php` | a linha do responsável atual sem "Designar", com "Já é o responsável: não se escolhe de novo" |
| `lib_prometheus`, `AcaoAuditada` | ação nova da troca do responsável pela execução |
| `com_prometheus_auditoria`: `Model/Rotulos.php` e `.ini` | rótulo "Troca do responsável pela execução" nos três idiomas; `sql/updates/mysql/1.2.3.sql` vazio |
| `ProspeccoesService::gravarResponsavelPelaExecucao()` e `CasosDoComponente` | na troca, a linha da trilha com a ação nova, quem saiu, quem entrou e o motivo |

Conferência: a tela com a execução aceita; POST forjado ao responsável atual; aceite da pessoa nova e o Histórico; a primeira delegação da execução sem mudança.

### Tarefa 3.39: Regras, cancelar a vigência do ano seguinte (2B)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `Aplicacao/CancelarVigencia.php` (ou a regra do domínio que ele usa) | com a marca `renovacao_anual`, a anterior volta ao fim de 31/12 do ano dela (`RenovacaoAnual`), sem passar do que valia; sem a marca, como antes |
| mensagem e idiomas | até quando a anterior vale e que a cópia vem em 01/01 |
| `sql/updates/mysql/1.4.2.sql` | vazio |

Conferência: cancelar a de 2027 do ticket médio (a de 2026 fica até 31/12/2026); rodar a rotina com o relógio em 01/01/2027 (cria a cópia); cancelar num parâmetro sem a marca.

### Tarefa 3.40: pacote 1.3.2, instalação e roteiro

- [x] Pacote 1.3.2; `verificar-atualizacoes-sql.sh` verde; versões conferidas contra a tabela acima.
- [x] Conferência da atualização no Joomla descartável: montar o 1.3.1 do commit `5d291f5` (SHA-256 `b27f0b6d…`, o instalado na AL_XAVIER), criar pela tela os dados (uma prospecção na etapa 3 com faixa acima do ticket, uma Aceita com execução aceita), atualizar, foto do banco antes e depois por tabela (só versões, menu de componentes, a tabela nova, a regra do Encerrar e a anotação da semente podem mudar), reinstalar por cima sem duplicar.
- [ ] Revisão final do ramo inteiro (SDD) e a onda de correção.
- [ ] Instalar na AL_XAVIER pelo Remote Control: cópia do banco e dos arquivos antes, comparação do núcleo depois; falhou, restaura com o ok do Bruno.
- [ ] Roteiro `docs/verificacao/entrega-3b-acabamento-2.md`: um passo por critério de aceite da especificação, a seção "Conferido pelo agente" e as quatro escolhas do agente para o Bruno confirmar; entregar com o questionário clicável.

### Tarefa 3.28: testes (depois da verificação deste acabamento)

O conteúdo do plano do primeiro acabamento (`docs/planos/2026-12-16-acabamento-3b.md`, tarefa 3.28), mais:

- [ ] Unidade: a conferência da empresa da prospecção; o aviso por pessoa (falha parcial, faixa maior); a recusa ao responsável atual; o cancelamento anual; a rotina anual com posse válida, vencida e sem prazo.
- [ ] Integração: "Minhas" com quem registrou; a retirada do Encerrar na atualização (com e sem mudança do Administrador); a tabela do aviso; a linha da troca no Histórico; a atualização a partir do **1.3.1**: o `ferramentas/montar-pacote-anterior.sh` monta o 1.3.1 (`5d291f5`).
- [ ] Cada teste cita o requisito; PR próprio.

## Como testar

- Checks do projeto (AGENTS.md, seção 8), com a evidência em cada PR.
- Conferência de cada tarefa num Joomla descartável com o 1.3.1 instalado e atualizado pela tarefa, com Playwright a 1280 e 360 × 800 px, claro e escuro.
- Verificação do Bruno na AL_XAVIER pelo roteiro `docs/verificacao/entrega-3b-acabamento-2.md`.
- Testes automatizados só na tarefa 3.28.

## Riscos e volta atrás

- **Encerrar retirado sem querer** (3.37): a retirada só age sobre a regra exata do 1.3.1; qualquer outra fica, com o log. O Administrador devolve a ação a um grupo pela tela de Permissões.
- **Aviso repetido** (3.36): o índice único impede a segunda marca; a ordem é marcar depois de enviar, então o pior caso é a pessoa receber de novo depois de uma falha do banco entre o envio e a marca, nunca ficar sem.
- **Instalação na AL_XAVIER falha:** restaurar a cópia feita antes (`docs/operacao/instalacao-do-pacote.md`), com o ok do Bruno.
- Cada tarefa é um PR: desfazer é reverter o PR.

## Andamento

- [x] Especificação, plano e mockup aprovados (Bruno, 21/12/2026)
- [x] 3.35 Empresa da prospecção, "Minhas" e cláusula
- [x] 3.36 Aviso do ticket por pessoa
- [x] 3.37 "Encerrar a prospecção" só do Líder e da Coordenação
- [x] 3.38 Responsável atual e troca no Histórico
- [x] 3.39 Cancelar a vigência do ano seguinte
- [ ] 3.40 Pacote 1.3.2, instalação e roteiro (pacote, conferência da atualização e rascunho do roteiro feitos em 21/12/2026; faltam a revisão final e a instalação na AL_XAVIER)
- [ ] Verificado pelo Bruno
- [ ] 3.28 Testes da 3b e dos dois acabamentos
