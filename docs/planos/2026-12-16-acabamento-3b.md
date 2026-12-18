# Acabamento da rodada 3b da entrega 3 (Entrada): plano

Data: 2026-12-16 · Especificação: `docs/especificacoes/2026-12-16-acabamento-3b.md` · Situação: aprovado pelo Bruno em 17/12/2026

> **Para agentes:** execute com `superpowers:subagent-driven-development`, como os planos da 3b e do acabamento da 3a: cada tarefa em contexto novo, um PR por tarefa, sem teto de linhas, em commits legíveis (ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla e `verification-before-completion` antes de dizer pronto. **Testes automatizados não entram nos PRs das tarefas 3.29 a 3.34** (AGENTS.md, seção 9). A conferência de cada tarefa usa os checks e um Joomla descartável no contêiner (AGENTS.md, seção 15), com o pacote 1.3.0 instalado antes. Os testes vêm na tarefa 3.28, depois da verificação do Bruno, e cobrem a 3b e este acabamento. Leia junto a especificação e o mockup (`docs/especificacoes/mockups/2026-12-14-entrada-3b.html`, versão 2, grupo "Acabamento"): a nota acima de cada tela diz o comportamento.

**Objetivo:** pacote `pkg_prometheus` 1.3.1 com as decisões do Bruno de 16/12/2026 (ADR 0020), instalado na AL_XAVIER sobre o 1.3.0 e verificado pelo Bruno; depois, a tarefa 3.28.

**Arquitetura:** a mesma da 3b.

- Regra nova vai em domínio e caso de uso:
  - parceiro que não é principal nem vinculada;
  - requisitos novos e condicionais;
  - aviso do ticket depois do envio;
  - renovação anual da vigência;
  - motivo da troca do responsável.
- Tela, em visão, formulário de filtro e layout.
- Um componente pergunta a outro só pelo serviço público ou por evento: o filtro "Minhas" pede o colaborador da conta aos Colaboradores; a rotina do plugin chama o serviço das Regras; a Delegação passa o motivo às Prospecções no evento do aceite.

**Pilha:** Joomla 6.2, PHP 8.4, MariaDB 11.8; Composer só para ferramentas; GitHub Actions nos runners gratuitos.

## Restrições globais

As dos planos da 3a, do acabamento da 3a e da 3b, mais:

- **Versões:**
  - pacote 1.3.1;
  - a primeira tarefa que muda uma extensão sobe a versão de correção dela e cria o `sql/updates/mysql/<versão>.sql` (vazio, se o banco não muda);
  - as tarefas seguintes acrescentam ao mesmo arquivo, sem subir de novo.
- Nada que a semente já gravou muda só pela semente: requisito novo, grupo de dispensa, ação da ACL, marca de renovação e fim da vigência se acertam por método explícito e idempotente do serviço dono, chamado pelo script do componente, e só sobre o valor que a semente gravou (o que o Administrador mudou fica, com uma linha no log).
- Texto novo nos três `.ini`, com o `_DICA` de todo campo e coluna novos; nenhum código da documentação na tela (ADR 0016).
- Toda ação nova do servidor confere a ACL e o token; a recusa vale também pela URL direta e pelo POST forjado.
- Conferência a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal.

| Extensão | Versão hoje | Versão nova | Tarefa que sobe |
| --- | --- | --- | --- |
| `pkg_prometheus` | 1.3.0 | 1.3.1 | 3.34 |
| `com_prometheus_prospeccoes` | 1.4.0 | 1.4.1 | 3.29 |
| `com_prometheus_delegacao` | 1.1.0 | 1.1.1 | 3.32 |
| `com_prometheus_regras` | 1.4.0 | 1.4.1 | 3.29 (a 3.33 acrescenta ao mesmo `1.4.1.sql`) |
| `plg_system_prometheusficha` | 1.3.1 | 1.3.2 | 3.33 |
| `lib_prometheus` | 1.2.2 | 1.2.3 | 3.31 (`AclDoPacote`, a ação nova na instalação limpa) |

## Pontos de atenção

1. **Requisito sem grupo de dispensa** (3.29): o motor já recusa a dispensa de requisito sem grupo; conferir que o quadro esconde "Dispensar" pela mesma informação, não por uma lista nas Prospecções.
2. **Marca do aviso depois do `save()`** (3.29): o núcleo faz o check-in antes de devolver; a marca corre dentro da `PosseTemporaria` (AGENTS.md, seção 15), e a falha do e-mail não deixa escrita pela metade.
3. **Permissão sem `core.edit`** (3.31): o `allowEdit` e o `allowSave` do `FormController` do núcleo conferem `core.edit`; para as seções do aceite e do encerramento, o controlador das Prospecções troca a conferência pela ação nova mais a transição, sem abrir as outras seções. O check-out e o bloqueio continuam os do ciclo nativo.
4. **Vigência copiada** (3.33): a cópia e a busca da vigência que cobre o 01/01 vão numa transação; duas execuções simultâneas da rotina não criam duas vigências (releitura travada do parâmetro).
5. **Rotina no agendador** (3.33): o script cria a tarefa só se não existe, como o do `plg_system_prometheusbloqueio`; desinstalar o pacote a tira.

## Implementação

### Tarefa 3.29: Prospecções, parceiros, aviso do ticket e requisitos (1B, 6B, 8B, 9D)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `Aplicacao/RegistrarProposta.php` | recusa o parceiro que é a principal ou uma vinculada, com o nome da empresa, na transação da gravação |
| `Aplicacao/GravarLigacoes.php` | recusa vincular uma empresa que já é parceira de PD&I |
| `Dominio/RequisitosDaSolucaoTecnica.php` | requisito `valor_da_prospeccao`, cumprido quando o `ValorDaProspeccao` se calcula |
| `Dominio/RequisitosDaProposta.php` | requisito `clausula_de_pi`, em `naoSeAplicam()` com o potencial fora de Sim; `potencial_de_pi` cumprido com Sim ou Não |
| `Extension/SementeDosRequisitos.php` e `FluxoDaSemente.php` | os dois requisitos novos, com a Coordenação como grupo de dispensa, acrescentados ao fluxo instalado; a evidência do aceite sem grupo de dispensa na instalação limpa e, na atualização, só se o grupo é o semeado |
| quadro (`QuadroDaEtapa`, layout do quadro) | ação "Valor" no item novo da etapa 3; "Dispensar" só em requisito com grupo de dispensa |
| `Aplicacao/AvisarTicket.php`, porta e adaptador | `marcar()` vira `pedeAviso()` (só decide, na transação); depois do `commit`, envia e, saindo a todos, grava a faixa e a trilha dentro da `PosseTemporaria`; mensagem nova "será tentado de novo" nos três idiomas |
| `sql/updates/mysql/1.4.1.sql` | vazio, se nenhuma coluna mudar |

Conferência:

- Proposta com a principal, com uma vinculada e com outra empresa;
- vincular uma parceira de PD&I;
- quadro das etapas 3 e 5 (com PI em Sim sem cláusula, com cláusula e em Não);
- evidência sem "Dispensar" e a dispensa pela URL direta recusada;
- SMTP falso que recusa no `DATA` e depois aceita, com duas gravações seguidas;
- atualização sobre o 1.3.0: requisitos novos uma vez só, grupo da evidência tirado, e mantido se o Administrador o mudou antes.

### Tarefa 3.30: filtro "Minhas" (3C)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `forms/filter_prospeccoes.xml` | filtro `minhas` (Todas, Só as minhas), com o ⓘ |
| `Model/ProspeccoesModel.php` | com "Só as minhas", restringe ao Líder ou ao responsável pela execução igual ao colaborador da conta (`ColaboradoresService::doUsuario()`); sem colaborador, nenhuma linha |
| visão da lista | o vazio com a explicação própria quando o filtro está ligado |
| idiomas | rótulos, dica e o texto do vazio |

Conferência: o Líder, o responsável pela execução e uma conta sem colaborador; a combinação com Situação; a etiqueta ×; a 360 px.

### Tarefa 3.31: ação "Encerrar a prospecção" (10D)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `access.xml` e idiomas | ação `prometheus.encerrar`, título e explicação |
| `lib_prometheus`, `AclDoPacote` | a ação nos grupos que hoje têm `core.execute.transition`, na instalação limpa |
| `Extension/PermissaoDoEncerrar.php` (como a `PermissaoDoHandoff`) | concede a ação no componente já instalado, uma vez, anotada em `#__prometheus_prospeccoes_semeado` |
| `Controller/ProspeccaoController.php` e `SecaoNaFicha.php` | para as seções do aceite e do encerramento, `edit` e `save` conferem `prometheus.encerrar` e a transição, em vez de `core.edit` |
| `View/Ficha/HtmlView.php` e layout do quadro | os botões das saídas finais pela ação nova e pela transição |

Se a `lib_prometheus` mudar, ela sobe para 1.2.3 nesta tarefa, e a tabela de versões ganha a linha.

Conferência: um grupo de teste com Encerrar e a transição, sem Editar (grava as janelas); outro com Editar sem Encerrar (sem botões, URL direta recusada); a decisão da Triagem continua com "Decidir a aderência".

### Tarefa 3.32: motivo da troca do responsável (4C)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `com_prometheus_delegacao`: `sql/updates/mysql/1.1.1.sql` e o `install` | coluna `motivo_da_troca` (`TEXT NULL`) |
| caso de uso de delegar | com execução já aceita na prospecção (pergunta às Prospecções pelo serviço público), exige o motivo e o grava |
| tela de delegar | aviso do responsável atual, o campo acima da fila e a etiqueta "Responsável atual"; recusa com "→ Ir" e o digitado de volta |
| evento do aceite e `ProspeccoesService::gravarResponsavelPelaExecucao()` | o motivo segue para a linha da trilha da prospecção |

Conferência: primeira delegação da execução (sem o campo); troca com e sem motivo; POST forjado sem motivo; o Histórico da prospecção depois do aceite.

### Tarefa 3.33: ticket médio por ano civil (7D)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `com_prometheus_regras`: `1.4.1.sql` e o `install` | coluna `renovacao_anual` (`TINYINT`, padrão 0) no parâmetro |
| serviço das Regras | `marcarRenovacaoAnual(string $codigo)`, `encerrarVigenciaDaSemente(string $codigo, string $valor)` (o fim é 31/12 do ano de hoje; a vigência da semente se reconhece pelo valor e pelo motivo da semente) e `renovarVigenciasAnuais(\DateTimeImmutable $hoje)`, idempotentes |
| nova vigência das Regras (`AgendarVigencia`) | com a marca, a nova termina em 31/12 do ano em que começa, ou antes da seguinte (`RenovacaoAnual::agendar()`); sem a marca, como antes |
| tela do parâmetro | a marca só para leitura, com o ⓘ |
| semente das Prospecções | marca o ticket e acerta o fim da vigência da semente, uma vez só (anotada em `#__prometheus_prospeccoes_semeado`) |
| `plg_system_prometheusficha` | rotina do agendador "renovar as vigências anuais" (`TaskPluginTrait`) e a criação da tarefa diária no script |

Conferência:

- rodar a rotina com o relógio em 01/01/2027 (só a de 2026; de novo; com a de 2027 já criada; com a vigência aberta);
- a auditoria da cópia como do Sistema;
- a tarefa no agendador depois da instalação limpa e da atualização;
- duas execuções simultâneas.

### Tarefa 3.34: pacote 1.3.1, instalação e roteiro

- [ ] Pacote 1.3.1; `verificar-atualizacoes-sql.sh` verde; versões conferidas contra a tabela acima.
- [ ] Conferência da atualização no Joomla descartável:
  - montar o 1.3.0 do commit `b9611e2` (SHA-256 `d2fc492b…`, o instalado na AL_XAVIER);
  - criar pela tela os dados da verificação (uma prospecção em cada etapa de 3 a 6, uma Aceita com execução aceita);
  - atualizar para o 1.3.1;
  - foto do banco antes e depois, por tabela (só versões, menu de componentes, as colunas novas, os requisitos novos, o grupo da evidência, a ação, a marca e o fim da vigência podem mudar);
  - reinstalar por cima sem duplicar.
- [ ] Revisão final do ramo inteiro (SDD) e a onda de correção.
- [ ] Instalar na AL_XAVIER pelo Remote Control: cópia do banco e dos arquivos antes, comparação do núcleo depois; falhou, restaura com o ok do Bruno.
- [ ] Roteiro `docs/verificacao/entrega-3b-acabamento.md`:
  - um passo por critério de aceite da especificação, com as contas da verificação da 3b;
  - a seção "Conferido pelo agente";
  - as escolhas do agente para o Bruno confirmar.
  Entregar ao Bruno, com o questionário clicável dos passos.

### Tarefa 3.28: testes (depois da verificação do acabamento)

O conteúdo do plano da 3b (`docs/planos/2026-12-14-entrega-3b-entrada.md`, tarefa 3.28), mais:

- [ ] Unidade:
  - parceiro principal ou vinculado recusado (dos dois lados);
  - requisitos novos e a cláusula condicional;
  - aviso do ticket marcado só com o envio a todos;
  - renovação anual (sem vigência no ano, com vigência criada, com vigência aberta);
  - motivo da troca obrigatório só com execução aceita.
- [ ] Integração:
  - filtro "Minhas";
  - a ação "Encerrar a prospecção" sem `core.edit`;
  - a cópia da vigência auditada como do Sistema;
  - a coluna `motivo_da_troca` e a linha da trilha;
  - a atualização a partir do **1.3.0**: o `ferramentas/montar-pacote-anterior.sh` monta o 1.3.0 (`b9611e2`).
- [ ] Cada teste cita o requisito; PR próprio.

## Como testar

- Checks do projeto (AGENTS.md, seção 8), com a evidência em cada PR.
- Conferência de cada tarefa num Joomla descartável com o 1.3.0 instalado e atualizado pela tarefa (AGENTS.md, seção 15), com Playwright a 1280 e 360 × 800 px, claro e escuro.
- Verificação do Bruno na AL_XAVIER pelo roteiro `docs/verificacao/entrega-3b-acabamento.md`.
- Testes automatizados só na tarefa 3.28.

## Riscos e volta atrás

- **Permissão sem editar** (3.31): se o ciclo nativo da seção não abrir sem `core.edit` sem mexer em outras seções, as janelas do aceite e do encerramento passam a um controlador próprio, com o mesmo bloqueio e a mesma transação. A troca fica registrada no relatório da tarefa.
- **Agendador parado** (3.33): o agendador do Joomla roda pelas visitas à administração ou pelo cron do contêiner; se não rodar no 01/01, a cópia sai na primeira execução depois, e até lá a prospecção não tem ticket (o aviso não sai, sem bloquear nada). O roteiro mostra onde ver a última execução.
- **Instalação na AL_XAVIER falha:** restaurar a cópia feita antes (`docs/operacao/instalacao-do-pacote.md`), com o ok do Bruno.
- Cada tarefa é um PR: desfazer é reverter o PR.

## Andamento

- [x] Especificação, plano e mockup aprovados (Bruno, 17/12/2026)
- [x] 3.29 Parceiros, aviso do ticket e requisitos
- [x] 3.30 Filtro "Minhas"
- [x] 3.31 Ação "Encerrar a prospecção"
- [x] 3.32 Motivo da troca do responsável
- [x] 3.33 Ticket médio por ano civil
- [x] 3.34 Pacote 1.3.1, instalação e roteiro
- [x] Verificado pelo Bruno (18/12/2026, os 32 passos passaram; as respostas às 13 perguntas viram o segundo acabamento, `docs/planos/2026-12-18-acabamento-3b-2.md`)
- [ ] 3.28 Testes da 3b e dos acabamentos (no plano do segundo acabamento)
