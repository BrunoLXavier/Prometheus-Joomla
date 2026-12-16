# Entrega 3, rodada 3b, a Entrada (etapas 3 a 7): plano

Data: 2026-12-14 · Especificação: `docs/especificacoes/2026-12-14-entrega-3b-entrada.md` · Situação: aprovado (Bruno, 15/12/2026)

> **Para agentes:** execute com `superpowers:subagent-driven-development`, como os planos da 3a e do acabamento: cada tarefa em contexto novo, um PR por tarefa, sem teto de linhas, em commits legíveis (ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla e `verification-before-completion` antes de dizer pronto. **Testes automatizados não entram nos PRs das tarefas 3.20 a 3.27** (AGENTS.md, seção 9). A conferência de cada tarefa usa os checks e um Joomla descartável no contêiner (AGENTS.md, seção 15), com o pacote 1.2.1 instalado antes. Os testes vêm na tarefa 3.28, depois da verificação do Bruno. Leia junto a especificação e o mockup (`docs/especificacoes/mockups/2026-12-14-entrada-3b.html`): a nota acima de cada tela diz o comportamento.

**Objetivo:** pacote `pkg_prometheus` 1.3.0 com as etapas 3 a 7, instalado na AL_XAVIER sobre o 1.2.1 e verificado pelo Bruno; depois, a tarefa 3.28 (testes).

**Quando começa:** depois do acabamento da 3a (pacote 1.2.1, tarefas 3.11 a 3.19) e da tarefa 3.10 (testes da 3a), que correm no thread "Executar a entrega 3 do Prometheus". A 3b parte do `main` com o 1.2.1 mesclado. Se o acabamento mudar alguma versão ou classe citada aqui, vale a do `main`.

**Arquitetura:** a mesma da 3a.

- Regra nova vai em domínio e caso de uso das Prospecções e da Delegação:
  - Valor;
  - trilha simplificada;
  - requisitos condicionais;
  - soma das fontes e das receitas;
  - encerramento e aceite com transição;
  - passagem à execução;
  - handoff concluído;
  - sugestão da execução.
- Tela, em visão, layout e script do template.
- A Delegação pergunta às Prospecções pelo serviço público (passagem completa, gravação do responsável pela execução), nunca pelas tabelas.
- A soma ao vivo das listas embutidas é só ajuda de tela; o servidor confere em decimal.

**Pilha:** Joomla 6.2, PHP 8.4, MariaDB 11.8; Composer só para ferramentas; GitHub Actions nos runners gratuitos.

## Restrições globais

As do plano da 3a (`docs/planos/2026-12-11-entrega-3a-entrada.md`) e do acabamento (`docs/planos/2026-12-14-acabamento-3a.md`), mais:

- **Versões:**
  - pacote 1.3.0;
  - a primeira tarefa que muda uma extensão sobe a versão intermediária dela e cria o `sql/updates/mysql/<versão>.sql` (vazio, se o banco não muda);
  - as tarefas seguintes acrescentam ao mesmo arquivo, sem subir de novo;
  - a tabela abaixo parte das versões do acabamento; confira no `main` antes da primeira tarefa.
- **Nada que a semente já gravou muda só pela semente:**
  - transição nova no workflow já instalado, requisito novo, valor protegido, parâmetro novo, regra da ACL e modelo de e-mail se acertam por método explícito do serviço dono, chamado pelo script do componente na atualização;
  - cada método é idempotente e roda também na instalação limpa;
  - a regra da ACL de um componente já instalado não chega pelo `AclDoPacote` (AGENTS.md, seção 15): a ação nova `prometheus.handoff` se concede por método próprio.
- **Dinheiro:** todo campo de dinheiro usa o `DinheiroField` e grava quatro colunas (valor `DECIMAL(20,4)`, moeda, cotação `DECIMAL(20,8)`, data da cotação). Toda conta é em decimal na moeda base, pela cotação gravada (RD-15 a RD-18), nunca em `float`.
- **Status:** só muda pela transição do `com_workflow` com a conferência do motor (RN-71 a RN-73). A janela que grava e muda usa o mesmo caso de uso da mudança pelo quadro, numa transação só (`transactionStart(true)`).
- **Texto:** texto novo nos três `.ini`, com o `_DICA` de todo campo e coluna novos; nenhum código da documentação na tela (ADR 0016).
- **Servidor:** toda ação nova confere a ACL e o token. A trava da Aceita (RN-72) vale também pela URL direta.
- **Conferência:** a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal.

| Extensão | Versão no `main` antes da 3b | Versão nova | Tarefa que sobe |
| --- | --- | --- | --- |
| `pkg_prometheus` | 1.2.1 | 1.3.0 | 3.27 |
| `com_prometheus_prospeccoes` | 1.3.2 (1.3.1 na AL_XAVIER) | 1.4.0 | 3.20 |
| `com_prometheus_regras` | 1.3.1 | 1.4.0 | 3.20 (marca "dispensável pela trilha") |
| `com_prometheus_delegacao` | 1.0.2 (1.0.1 na AL_XAVIER) | 1.1.0 | 3.26 |
| `lib_prometheus` | 1.2.1 | 1.2.2 | 3.21 (`DinheiroField` no primeiro uso, formato único do dinheiro) |
| `com_prometheus_configuracao` | 1.3.1 | 1.3.2 | 3.21 (símbolo da moeda) |
| `com_prometheus_auditoria` | 1.2.1 | 1.2.2 | 3.22 (ação "Aviso por e-mail") |
| `plg_workflow_prometheus` | 1.1.1 | 1.1.2 | 3.22 (recusa com o detalhe do requisito) |
| `com_prometheus_empresas` | 1.3.1 | 1.3.2 | 3.23 (empresa nova pela prospecção Aceita) |
| `com_prometheus_demandas` | 1.2.1 | 1.2.2 | 3.23 (empresa nova pela prospecção Aceita) |
| `tpl_prometheus_admin` | 1.1.1 | 1.1.2 | 3.23 (rótulo do grupo de rádios na barra de preenchimento) |
| `com_prometheus_colaboradores` | 1.3.1 | 1.3.1 | não subiu: a coluna de execução das Filas já existia |

## Pontos de atenção

1. **Workflow já instalado** (tarefa 3.20):
   - o `FluxoDaSemente` só cria as transições das etapas 1 e 2 e, com o workflow existente, só acerta os títulos;
   - as transições novas entram por um método idempotente (procura por estágio de origem e destino, cria o que falta, nunca apaga nem renumera) chamado no `postflight` da atualização e da instalação;
   - na AL_XAVIER, o workflow tem as prospecções da verificação da 3a: a conferência mostra que elas ficam onde estavam.
2. **Nome da trilha** (tarefa 3.21): já existe `Aplicacao\TrilhaDaProspeccao`, que é o contexto da auditoria e não tem relação com a trilha simplificada. A classe nova se chama `Dominio\TrilhaSimplificada`, para não confundir.
3. **Primeiro uso do `DinheiroField`** (tarefas 3.21 e 3.22):
   - quatro colunas por campo, conversão na moeda base pela cotação gravada;
   - comparação da faixa mínima com a máxima depois da conversão;
   - PTAX no botão, como em Cotações.
   - O que o campo não fizer certo se corrige na biblioteca (1.2.2), não na tela.
4. **Requisito condicional** (tarefa 3.21): a justificativa estratégica só é requisito com o Valor abaixo do parâmetro; a cláusula, só com PI Sim. O requisito fica cadastrado e o conferente (caso de uso das Prospecções) diz "não se aplica", que o quadro mostra como feito, com o motivo.
5. **Dispensa pela trilha** (tarefas 3.20 e 3.21):
   - a marca é do requisito, nas Regras;
   - a conferência é das Prospecções: na trilha, o requisito marcado conta como feito, com o texto próprio, sem criar dispensa (a dispensa da 3a continua sendo outra coisa, com motivo e auditoria).
6. **Janela que grava e muda** (tarefas 3.24 e 3.23):
   - gravação dos campos e transição numa transação só;
   - a recusa desfaz e volta com o digitado no alto da janela;
   - nunca `UPDATE` direto do status;
   - a decisão da Coordenação na Triagem (acabamento, 3.15) ganha a causa na mesma transação, sem duplicar o caso de uso.
7. **Aceita travada** (tarefa 3.25): o `ModeloDeFicha` recusa gravar seção das etapas 1 a 6 numa prospecção Aceita (RN-72), também por POST forjado; só Contrato, handoff, Histórico e Observações passam. A recusa do status final do acabamento (6C) é a base.
8. **Delegação por tipo** (tarefa 3.26):
   - o índice único `aberta_de` passa a ser por prospecção e tipo (coluna gerada nova com o tipo), sem perder a recusa da corrida;
   - a migração confere antes que não há duas abertas;
   - a passagem completa se pergunta às Prospecções dentro da releitura travada, como o resto da delegação.
9. **E-mail que falha** (tarefa 3.22): o envio sai depois do `commit`, nunca dentro da transação; a falha vai ao log e à mensagem da tela. Na conferência, o SMTP falso em Python (AGENTS.md, seção 15) e um com falha forçada.

## Implementação

### Tarefa 3.20: workflow e requisitos das etapas 3 a 7

| Arquivo ou objeto | Mudança |
| --- | --- |
| `com_prometheus_prospeccoes`: `Extension/FluxoDaSemente.php` (ou classe nova ao lado, se passar de 300 linhas) | método idempotente que acrescenta as transições da tabela da especificação ao workflow existente, com os títulos nos três idiomas; chamado no `postflight` (instalação e atualização) |
| `com_prometheus_prospeccoes`: `Extension/SementeDasProspeccoes.php` | requisitos das transições novas, com o componente que confere e o grupo de dispensa; método idempotente para a atualização |
| `com_prometheus_regras`: tabela `requisito_transicao`, `sql/updates/mysql/1.4.0.sql` | coluna `dispensavel_pela_trilha` (`TINYINT`, padrão 0); lista e edição dos requisitos mostram a marca, com ⓘ |
| `com_prometheus_regras`: serviço | o requisito devolvido ao motor traz a marca |
| `com_prometheus_prospeccoes`: `Dominio/Etapas.php` | as saídas de cada etapa (para o quadro e a janela) |

Conferência:

- instalação limpa e atualização sobre o 1.2.1 no Joomla descartável; nos dois casos, as transições aparecem no `com_workflow` e no quadro;
- rodar o `postflight` duas vezes não duplica nada;
- as prospecções da 3a ficam no estágio em que estavam.

### Tarefa 3.21: Valor, trilha simplificada e Solução técnica (etapa 3)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `sql/updates/mysql/1.4.0.sql` e `install.mysql.utf8.sql` das Prospecções | faixa mínima e máxima (dinheiro, 4 colunas cada), prazo em meses, data da apresentação formal, justificativa estratégica, última faixa avisada (para o e-mail) |
| `Dominio/ValorDaProspeccao.php` | ponto médio em decimal na moeda base, com a origem; "a calcular" sem faixa |
| `Dominio/TrilhaSimplificada.php` | os quatro critérios, cada um com valor, limite e situação |
| `Dominio/RequisitosDaSolucaoTecnica.php` | requisitos da 3 → 4, com a justificativa condicional e a data dispensável pela trilha |
| `forms/prospeccao.xml` | seção `solucao_tecnica` (layout `secao`), com o `DinheiroField` |
| visão e layouts da ficha | Valor e selo no cabeçalho; janelas "Valor da prospecção" e "Trilha simplificada"; linhas "Dispensado pela trilha simplificada" no quadro (também a visita e os ambientes da 2 → 3) |
| lista e `filter_prospeccoes.xml` | colunas Valor (ordena como número) e Trilha; filtros Etapa e Trilha |
| parâmetros (semente e método da atualização) | `trilha_simplificada.valor_maximo`, `trilha_simplificada.prazo_maximo_meses`, `proposta.valor_minimo_sem_justificativa` (se não existir) |

Conferência:

- os casos da especificação (faixa 380 a 520 mil, Valor 450 mil; Valor abaixo de 200 mil pede justificativa);
- a trilha entra e sai mudando o prazo;
- a faixa em dólar com a PTAX do servidor falso.

### Tarefa 3.22: aviso do ticket médio e Comercial (etapa 4)

| Arquivo ou objeto | Mudança |
| --- | --- |
| SQL das Prospecções | contratação (código do domínio), Agente da DICAP (colaborador); tabela `prospeccao_fonte_receita` (prospecção, fonte, valor em dinheiro, ativo; única por prospecção e fonte) |
| domínios (semente e método) | `modelo_contratacao` e `fonte_receita` com os protegidos da especificação |
| `Dominio/RequisitosDoComercial.php` | contratação definida, papel de cada empresa e soma das fontes igual ao Valor, sem tolerância |
| seção `comercial` | lista embutida das fontes (subformulário com layout próprio, AGENTS.md, seção 15), soma ao vivo por script, conferência no servidor |
| `Aplicacao/AvisarTicket.php` e porta de e-mail | decide se avisa (faixa acima do ticket vigente e diferente da última avisada) e grava a última avisada |
| modelo `com_prometheus_prospeccoes.ticket` | pelo `TemplateModel` do `com_mails`, nos três idiomas; método idempotente na atualização |
| parâmetro `prospeccao.ticket_medio_referencia` | dinheiro, vigência anual, semente R$ 400.000,00 |

Conferência:

- o e-mail sai uma vez por faixa, a cada pessoa ativa da Coordenação, no idioma dela;
- com o SMTP desligado, a gravação fica e a mensagem diz que o aviso não saiu;
- a soma com um centavo de diferença recusa a saída da etapa 4.

### Tarefa 3.23: Proposta (etapa 5) e aceite (etapa 6)

| Arquivo ou objeto | Mudança |
| --- | --- |
| SQL das Prospecções | bolsistas, potencial de PI, cláusula, link dos sistemas corporativos, valor final (dinheiro), tipo e referência da evidência, data da decisão, lições aprendidas; tabela `prospeccao_parceiro` (prospecção, empresa, tipo, repasse em dinheiro, ativo) |
| domínios | `tipo_parceiro_pdi`, `tipo_evidencia_aceite` (protegidos) |
| `Dominio/RequisitosDaProposta.php`, `Dominio/RequisitosDoAceite.php` | requisitos da 5 → 6 (cláusula condicional) e da 6 → Aceita |
| seção `proposta` | campos e lista embutida dos parceiros (campo de relação da empresa) |
| `Aplicacao/Aceitar.php` | grava os campos do aceite e muda para Aceita numa transação, pelo mesmo caminho da `MudarDeStatus` |
| janela do aceite | formulário próprio na janela, com a recusa no alto e "→ Ir" |

Conferência: o aceite sem evidência não muda nada; com evidência, grava e muda; o ouvinte da RN-25 (empresa nova vira cliente) responde na Aceita.

### Tarefa 3.24: encerramento sem conversão (decisão 3A, PEN-215)

| Arquivo ou objeto | Mudança |
| --- | --- |
| SQL das Prospecções | causa principal (código do domínio), data da decisão e lições aprendidas (as do aceite servem às duas janelas) |
| domínio `motivo_nao_conversao` | os dez valores, `fora_de_perfil` e `outro` protegidos |
| `Aplicacao/Encerrar.php` | grava a causa, a data e as lições e muda para Recusada, Desistência ou Não aderente numa transação |
| requisitos (semente e método) | causa principal e data em toda saída para status final sem conversão, também da Triagem e da Apresentação e na transição de exceção |
| quadro e barra | os botões das saídas finais abrem a janela de encerramento |
| seção Triagem (acabamento, 3.15) | "Fora do perfil" e "Encaminhar ou coexecutar" pedem a causa na mesma janela, com a sugestão pela decisão |
| ficha encerrada | causa no cabeçalho; janela "Encerramento" só leitura |

Conferência: as cinco saídas (Triagem, Apresentação, etapas 3, 4 e 6) e a exceção da Coordenação; Cancelar não grava; a ficha encerrada recusa POST forjado.

### Tarefa 3.25: Aceita, contrato e handoff (decisão 5C)

| Arquivo ou objeto | Mudança |
| --- | --- |
| SQL das Prospecções | data de assinatura, número do contrato, responsável e data da delegação da execução (C31); tabelas `prospeccao_receita_ano` (prospecção, ano, valor em dinheiro, ativo; única por prospecção e ano) e `handoff_item` (prospecção, item, data, observação, autor, instante, ativo) |
| domínio `item_handoff` | os sete do D-15, `responsavel_delegado` protegido |
| `Dominio/PassagemAExecucao.php` | data de assinatura, fontes (soma) e receitas (soma igual ao valor final); usado pelo quadro e pelo serviço público |
| `Dominio/Handoff.php` | concluído = execução aceita + passagem completa + todos os itens ativos marcados (menos o do responsável) |
| `Aplicacao/MarcarItemDoHandoff.php`, `DesmarcarItemDoHandoff.php` | marcar com data e observação; desmarcar inativa com motivo; ACL `prometheus.handoff` (Líder nas suas, PMO de PD&I, Administrador) |
| `access.xml` e método da ACL | ação nova `prometheus.handoff`, concedida também no componente já instalado |
| quadro da Aceita, seção `contrato`, janela Handoff | como no mockup; receita por ano com a sugestão dos anos |
| `ModeloDeFicha` das Prospecções | trava das seções das etapas 1 a 6 na Aceita (RN-72) |
| lista | "Handoff concluído" sai do filtro padrão e de Minhas prospecções |
| `ProspeccoesService` | `passagemCompleta(id)` e `gravarResponsavelPelaExecucao(id, colaborador, data)` para a Delegação |

Conferência: o quadro conta 10 linhas no exemplo do mockup; desmarcar devolve; item novo no domínio entra pendente; o Líder de outra prospecção não marca.

### Tarefa 3.26: delegação da execução (decisão 4A)

| Arquivo ou objeto | Mudança |
| --- | --- |
| `sql/updates/mysql/1.1.0.sql` da Delegação | índice único de aberta por prospecção e tipo, com a conferência antes |
| `Dominio` da Delegação | sugestão da execução: o Líder primeiro (apto a executar, abaixo de `execucao.limite_por_responsavel`), depois a fila de execução da área; carga = execução aceita + pendente |
| `Aplicacao` da Delegação | delegar, aceitar, recusar e cancelar com o tipo; o aceite da execução grava o C31 pelo serviço das Prospecções na mesma transação |
| tela Delegar | a mesma, com o tipo; "Delegar a execução" só na Aceita com a passagem completa (botão e recusa pela URL direta) |
| Minhas delegações | coluna e filtro Tipo |
| modelos de e-mail | variável do tipo nos três idiomas |
| ouvinte da carga | responde à execução no `onPrometheusCargaDoColaborador` (Filas por área) |

Conferência: o Líder com 5 execuções cai para a fila; a recusa devolve à Coordenação; dois cliques rápidos não criam duas abertas; a condução da 3a segue igual.

### Tarefa 3.27: pacote 1.3.0, instalação e roteiro

| Arquivo ou objeto | Mudança |
| --- | --- |
| `pkg_prometheus.xml`, versões | 1.3.0 e as versões da tabela |
| `docs/verificacao/entrega-3b.md` | roteiro com a preparação (prospecções fictícias em cada etapa, `@exemplo.invalid`), um passo por critério de aceite e a lista do que ainda não é cobrado (NDA, Canvas, arquivos, cronograma, propostas, submissões, Gerência, EMBRAPII, Desistência automática) |
| AL_XAVIER | instalação pelo Remote Control sobre o 1.2.1: cópia do banco e dos arquivos antes, comparação do núcleo depois, foto do banco antes e depois (só versões, menu e o que a 3b acrescenta mudam) |
| `AGENTS.md` | estado da entrega e armadilhas novas na seção 15 |

### Tarefa 3.28: testes (depois da verificação do Bruno)

Passa para depois do acabamento da 3b (`docs/planos/2026-12-16-acabamento-3b.md`, tarefas 3.29 a 3.34) e da verificação dele; o plano do acabamento acrescenta o que cobrir, e a atualização no CI parte do 1.3.0.


- Unidade: `ValorDaProspeccao`, `TrilhaSimplificada`, requisitos condicionais, somas, `PassagemAExecucao`, `Handoff`, sugestão da execução; cada teste com o ID do requisito.
- Integração:
  - transições novas no workflow instalado e na atualização;
  - aceite e encerramento numa transação (a recusa desfaz);
  - trava da Aceita por POST;
  - índice da delegação por tipo;
  - e-mail do ticket uma vez por faixa;
  - atualização do 1.2.1 para o 1.3.0 (o `montar-pacote-anterior.sh` passa a montar o 1.2.1).

## Como testar

- Checks do projeto (AGENTS.md, seção 8) em cada PR, com a evidência.
- Conferência de cada tarefa num Joomla descartável com o 1.2.1, a 1280 e 360 px, claro e escuro.
- Verificação humana: o roteiro `docs/verificacao/entrega-3b.md`, na AL_XAVIER.
- Testes automatizados só na tarefa 3.28, depois da verificação.

## Riscos e volta atrás

- **Transições num workflow em uso:** se o método idempotente falhar no meio, a atualização para com erro e o workflow fica como estava (transação). Volta: restaurar a cópia feita antes, com o ok do Bruno.
- **`DinheiroField` nunca usado numa tabela:** pode precisar de correção na biblioteca (1.2.2); custo estimado de meio dia.
- **Janela que grava e muda dentro do `joomla-dialog`:** se o formulário próprio na janela não fechar bem, o aceite e o encerramento abrem em página própria com volta à ficha, e o Bruno decide.
- **E-mail na AL_XAVIER:** vai ao Mailpit; nenhum e-mail real sai na verificação.
- **Acabamento atrasado:** a 3b espera o 1.2.1 e a 3.10; os PRs não começam antes.
- Cada tarefa é um PR: desfazer é reverter o PR.

## Andamento

- [x] Mockups aprovados (14/12/2026)
- [x] Especificação e plano aprovados (15/12/2026)
- [x] 3.20 Workflow e requisitos
- [x] 3.21 Valor, trilha e Solução técnica
- [x] 3.22 Ticket médio e Comercial
- [x] 3.23 Proposta e aceite
- [x] 3.24 Encerramento
- [x] 3.25 Aceita, contrato e handoff
- [x] 3.26 Delegação da execução
- [x] 3.27 Pacote e roteiro (instalação na AL_XAVIER a seguir)
- [ ] Verificado pelo Bruno
- [ ] 3.28 Testes
