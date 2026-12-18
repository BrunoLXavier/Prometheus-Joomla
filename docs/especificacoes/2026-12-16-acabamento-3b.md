# Acabamento da rodada 3b da entrega 3 (Entrada): especificação

Data: 2026-12-16 · Pedido por: Bruno Xavier · Situação: aprovada pelo Bruno em 17/12/2026

## Objetivo

Aplica as respostas do Bruno às dez perguntas da verificação da rodada 3b (pacote 1.3.0, roteiro `docs/verificacao/entrega-3b.md`, seção 5), antes dos testes automatizados (tarefa 3.28). Ao fim:

- a empresa principal e as vinculadas não podem ser parceiras de pesquisa, desenvolvimento e inovação (PD&I);
- a lista de Prospecções tem o filtro "Minhas";
- trocar o responsável pela execução depois do aceite exige motivo;
- o aviso do ticket médio que falha se tenta de novo;
- o ticket médio vale por ano civil e se copia sozinho para o ano seguinte;
- a evidência do aceite não se dispensa;
- o quadro da etapa 3 tem o item "Valor da prospecção" e o da etapa 5, a cláusula de propriedade intelectual (PI) como item próprio;
- as janelas do aceite e do encerramento têm uma permissão própria, "Encerrar a prospecção".

Tudo num pacote 1.3.1, instalado na AL_XAVIER sobre o 1.3.0.

Base: especificação da rodada 3b (`docs/especificacoes/2026-12-14-entrega-3b-entrada.md`), cujo comportamento vale aqui sem repetição; ADR 0019 e ADR 0020; pendências PEN-216 a PEN-219 (`docs/requisitos/pendencias.md`).

## Escopo

- Dentro:
  - Prospecções:
    - parceiros de PD&I e empresas vinculadas (1B);
    - filtro "Minhas" na lista (3C);
    - aviso do ticket marcado só depois do envio (6B);
    - evidência do aceite sem grupo de dispensa (8B);
    - itens "Valor da prospecção" e "Cláusula de PI acordada" no quadro (9D);
    - ação "Encerrar a prospecção" na lista de controle de acesso (ACL) (10D).
  - Delegação: motivo da troca do responsável pela execução (4C).
  - Regras: renovação anual do ticket médio pelo agendador nativo do Joomla (7D).
  - Pacote 1.3.1, conferência num Joomla descartável, instalação na AL_XAVIER e um roteiro curto de verificação.
- Fora:
  - O que fica como está, por decisão: a nova conferência das fontes de receita na saída para Aceita (2A), "Outro" como causa sugerida de "Encaminhar ou coexecutar" (5A) e a regra da empresa nova (1B, parte b).
  - A PEN-220 (Histórico com o código do valor de domínio), ainda sem decisão.
  - Os testes automatizados: tarefa 3.28, depois deste acabamento e da verificação dele, cobrindo a 3b e o acabamento.
  - Passo do roteiro da 3b que o Bruno marque como falho e ainda não esteja aqui: entra nesta especificação antes da aprovação.

## Decisões desta rodada

Respostas do Bruno de 16/12/2026 às perguntas da seção 5 do roteiro da 3b: **1B 2A 3C 4C 5A 6B 7D 8B 9D 10D**. Registradas no ADR 0020.

| # | Pergunta | Decisão |
| --- | --- | --- |
| 1 | Parceiro e empresa nova (PEN-216) | B: recusar a principal e as vinculadas como parceiras; manter a regra da empresa nova |
| 2 | Valor por fonte na Aceita (PEN-217) | A: manter a nova conferência na saída para Aceita |
| 3 | "Minhas prospecções" (PEN-218) | C: criar agora, como o filtro "Minhas" na lista |
| 4 | Nova delegação com a execução já aceita (PEN-219) | C: permitir só com motivo, gravado na delegação e na trilha |
| 5 | Causa sugerida de "Encaminhar ou coexecutar" | A: "Outro", como hoje |
| 6 | E-mail do ticket que falha | B: marcar a faixa como avisada só depois do envio |
| 7 | Vigência do ticket | D: ano civil, com cópia automática para o ano seguinte |
| 8 | Requisitos do aceite dispensáveis | B: tirar o grupo de dispensa só da evidência |
| 9 | Itens do quadro diferentes do mockup | D: o item "Valor da prospecção" na etapa 3 e a cláusula num item próprio |
| 10 | Botões das saídas finais | D: uma ação "encerrar" própria na ACL |

### Escolhas do agente, que o Bruno pode corrigir na verificação

1. **Quem entra em "Minhas"** (3C): as prospecções em que o colaborador da conta é o Líder ou o responsável pela execução. Quem registrou e não é mais Líder fica fora. Por quê: são as duas pessoas que respondem pela prospecção; a lista pessoal completa (alertas, carga) é do painel da entrega 6.
2. **Parceiro recusado dos dois lados** (1B): a Proposta recusa o parceiro que é a principal ou uma vinculada, e a janela Empresas recusa vincular uma empresa que já é parceira de PD&I. A empresa vinculada com o papel "Parceiro" continua possível. Por quê: sem o segundo lado, a regra se contorna mudando a ordem das gravações.
3. **"Avisada" só com o envio a todos** (6B): a faixa só se marca quando o e-mail sai para todas as pessoas da Coordenação. Com falha parcial, nada se marca, e a próxima gravação da Solução técnica com a faixa ainda acima manda de novo a todos. Por quê: é o contra que a opção B já trazia; marcar por pessoa exigiria uma tabela nova.
4. **Renovação anual** (7D):
   - o parâmetro ganha a marca "renovação anual", que a semente põe só no ticket médio e a tela mostra só para leitura;
   - uma rotina diária do agendador nativo (Sistema › Tarefas agendadas) cria, a partir de 01/01, a vigência do ano novo (01/01 a 31/12) com o valor que valia em 31/12, só quando nenhuma vigência cobre o 01/01;
   - o motivo da vigência copiada é "Cópia automática da vigência de <ano>", e a auditoria a registra como do Sistema;
   - na atualização, a vigência aberta da semente passa a terminar em 31/12 do ano da instalação, só se continua como a semente a gravou (mesmo valor e o motivo da semente, sem fim);
   - nova vigência de parâmetro com a marca (a regra fica nas Regras, pela marca; os outros parâmetros não mudam): ela termina em 31/12 do ano em que começa, ou na véspera da vigência seguinte, se esta começa antes; a que vale no início dela termina onde ela começa. Assim a do ano seguinte agendada em dezembro nasce de 01/01 a 31/12, e a criada no meio do ano vai até 31/12; a vigência agendada para depois do 01/01 corta a cópia no início dela;
   - a lista das vigências ganha a coluna "Por" (quem criou e quando; "Sistema" para a cópia), como no mockup, e "Até" mostra o último dia em que a vigência vale.
   Por quê: o agendador é do núcleo, e a rotina diária da entrega 6 usará o mesmo caminho. A rotina fica no `plg_system_prometheusficha`, como a expiração dos bloqueios ficou no plugin do bloqueio, e chama o serviço das Regras.
5. **Ação "Encerrar a prospecção"** (10D):
   - vale para as janelas que gravam e mudam para status final: o aceite (Aceita) e o encerramento (Recusada, Desistência e Não aderente pelo quadro, inclusive na Triagem e na Apresentação);
   - abrir e gravar essas janelas exige a ação nova e a permissão da transição, sem exigir "Editar"; o bloqueio de edição continua valendo, tomado durante a gravação;
   - a decisão da Coordenação na Triagem ("Fora do perfil", "Encaminhar ou coexecutar") continua com "Decidir a aderência" e "Editar";
   - o pacote concede a ação aos mesmos grupos que hoje executam a transição, também no componente já instalado (como o `prometheus.handoff`), sem mexer no que o Administrador mudou.
   Por quê: hoje nenhum perfil perde nem ganha a ação; o Administrador passa a separar quem encerra de quem edita.
6. **Motivo da troca** (4C):
   - o campo "Motivo da troca do responsável" aparece na tela de delegar a execução só quando já há execução aceita, acima da fila, obrigatório;
   - o motivo se grava na delegação nova;
   - quando a nova pessoa aceita, a troca do responsável entra na trilha da prospecção com o motivo;
   - a justificativa da carga cheia ou fora da sugestão continua à parte.
7. **Itens novos do quadro** (9D):
   - "Valor da prospecção" (3 → 4) está feito quando o Valor se calcula, isto é, com a faixa completa e convertível à moeda base; não é dispensável pela trilha;
   - "Cláusula de PI acordada" (5 → 6) só se aplica com o potencial de PI em Sim, e com Não não aparece; "Potencial de PI" passa a pedir só o Sim ou o Não;
   - os dois têm a Coordenação como grupo de dispensa, como os outros requisitos.
8. **Evidência sem dispensa** (8B): na atualização, o grupo de dispensa da evidência só sai se continua o que a semente gravou (Coordenação). Se o Administrador o mudou, fica, e o log registra.
9. **Pacote 1.3.1:** cada extensão que muda sobe a versão de correção (por exemplo, Prospecções 1.4.0 → 1.4.1), com o `sql/updates/mysql/<versão>.sql`, vazio quando o banco não muda.

## Comportamento

### Prospecções: parceiros e vinculadas (1B, C21, PEN-216)

- Ao gravar a Proposta, cada parceiro de PD&I que é a empresa principal ou uma vinculada é recusado. A recusa aparece no alto da janela, com o nome da empresa e "→ Ir" para a lista, e o digitado volta.
- Ao gravar a janela Empresas, vincular uma empresa que já é parceira de PD&I é recusado do mesmo jeito.
- A conferência é do caso de uso, na transação da gravação, lendo as vinculadas e os parceiros gravados.
- A regra da empresa nova (RN-25) fica como está: conta as Aceitas da raiz pela data da decisão do aceite.

### Prospecções: filtro "Minhas" (3C, PEN-218)

- O filtro "Minhas" (Todas ou Só as minhas) entra no `filter_prospeccoes.xml`, ao lado de Situação, com o ⓘ e a etiqueta × do padrão de telas.
- "Só as minhas": prospecções em que o colaborador da conta é o Líder ou o responsável pela execução (escolha 1). O colaborador vem do serviço dos Colaboradores (`doUsuario()`).
- Combina com os outros filtros. Com Situação em Abertas (o padrão), a Aceita com o handoff concluído sai, como já sai hoje.
- Conta sem colaborador ativo: a lista vem vazia, com a explicação "Nenhuma prospecção aberta em que você seja o Líder ou o responsável pela execução".
- A frase da especificação da 3b sobre "Minhas prospecções" passa a apontar para este filtro.

### Prospecções: aviso do ticket (6B, RN-11, RF-TEC-003)

- A gravação da Solução técnica decide, na transação, se a faixa pede o aviso (a máxima passa do ticket e é diferente da última avisada). Não marca nada.
- Depois do `commit`, o e-mail sai para cada pessoa ativa da Coordenação. Saindo a todas, a faixa se grava como a última avisada, e a trilha registra o aviso, como hoje.
- A marca é uma escrita depois da gravação. Ela corre com o bloqueio de quem gravou (`PosseTemporaria`, como as outras escritas que vêm depois do `save()`).
- Falha no envio, para alguém ou para todos: nada se marca. A mensagem da ficha diz que o aviso não saiu e será tentado de novo na próxima gravação da Solução técnica. A gravação da prospecção nunca se desfaz pela falha do e-mail.
- Duas gravações seguidas com o envio funcionando continuam mandando um e-mail só por faixa.

### Regras: ticket médio por ano civil (7D, RN-11, RF-REG-005)

- Coluna nova `renovacao_anual` em `#__prometheus_regras_parametro`, com padrão 0. A tela do parâmetro a mostra só para leitura ("Anual: copiada para o ano seguinte se ninguém criar a do ano").
- A semente das Prospecções marca `prospeccao.ticket_medio_referencia` como de renovação anual. Na atualização, a vigência aberta da semente passa a terminar em 31/12 do ano corrente (escolha 4).
- O serviço das Regras ganha `renovarVigenciasAnuais(\DateTimeImmutable $hoje)`, idempotente. Para cada parâmetro ativo com a marca, ele procura uma vigência que cubra o 01/01 do ano de `$hoje`. Se não acha nenhuma e há uma que terminou em 31/12 do ano anterior, ele cria a do ano, com o mesmo valor (e a mesma moeda), de 01/01 a 31/12. O motivo é "Cópia automática da vigência de <ano anterior>", e a auditoria a registra como do Sistema (usuário 0). O parâmetro aberto para edição por alguém, com o bloqueio ainda valendo (`bloqueio.expira_minutos` e sinal de vida), não recebe a cópia nesse dia: fica uma linha no log, e a rotina do dia seguinte copia do mesmo jeito, desde 01/01.
- A rotina "Prometheus: renovar as vigências anuais" é do `plg_system_prometheusficha` (`TaskPluginTrait`). O script do pacote a cria no agendador como tarefa diária, se ainda não existe, do mesmo jeito que o `plg_system_prometheusbloqueio` cria a dele.
- A Coordenação, ou o Administrador, revisa o ticket criando ou editando a vigência do ano. A cópia não sobrescreve vigência que alguém criou.

### Prospecções: requisitos do aceite e itens do quadro (8B, 9D)

- **8B:** o requisito da evidência do aceite (Em Avaliação → Aceita) fica sem grupo de dispensa. O quadro não mostra "Dispensar" nele, e a dispensa pela URL direta é recusada pelo motor, como em todo requisito sem grupo. Os outros requisitos do aceite continuam dispensáveis pela Coordenação.
- **9D, etapa 3:** requisito novo "Valor da prospecção" na transição Demanda(s) Identificada(s) → Definir fomento (escolha 7). Ação do item: abre a janela do Valor. Sem a faixa, "Preencher" abre a Solução técnica.
- **9D, etapa 5:** requisito novo "Cláusula de PI acordada" na transição Proposta em elaboração → Em Avaliação. Ele vem de `naoSeAplicam()` com o potencial de PI fora de Sim (escolha 7). O potencial de PI passa a se cumprir com o Sim ou o Não escolhido.
- Os requisitos novos se acrescentam ao fluxo já instalado pelo método idempotente da semente (`FluxoDaSemente`, `SementeDosRequisitos`), como na 3b.

### Prospecções: ação "Encerrar a prospecção" (10D, RN-21, RN-77)

- Ação nova `prometheus.encerrar` no `access.xml`, com título "Encerrar a prospecção" e a explicação nos três idiomas.
- A edição das seções do aceite e do encerramento (`layout=secao`) confere `prometheus.encerrar` e a permissão da transição escolhida, e não `core.edit`. Vale para o `edit` e o `save`, também pela URL direta.
- Na ficha, os botões das saídas para status final aparecem para quem tem as duas permissões.
- A semente concede a ação aos grupos que hoje executam a transição, também no componente já instalado, uma vez só (anotada em `#__prometheus_prospeccoes_semeado`, como a `PermissaoDoHandoff`).

### Delegação: motivo da troca do responsável (4C, RN-35, RF-DEL-007, PEN-219)

- Coluna nova `motivo_da_troca` (texto, nulo) na tabela das delegações.
- Na delegação da execução de uma Aceita com execução já aceita:
  - a tela mostra no alto quem é o responsável e desde quando;
  - mostra o campo "Motivo da troca do responsável", obrigatório, acima da fila;
  - o responsável atual aparece na fila com a etiqueta "Responsável atual".
- Sem o motivo, a delegação é recusada com a mensagem e "→ Ir", e o digitado volta, como na justificativa. A conferência é do caso de uso, também contra o POST forjado.
- Quando a nova pessoa aceita, as Prospecções gravam o novo responsável e a data. A linha da trilha da prospecção leva o motivo da troca. A Delegação o passa no evento que já carrega o aceite.
- Na primeira delegação da execução, sem execução aceita, nada muda.

## Regras de negócio

Já atualizadas no catálogo, com a decisão de 16/12/2026:

- **RN-11 e RF-TEC-003:** o aviso se marca só depois do envio (6B); o ticket vale por ano civil, com cópia automática (7D).
- **RN-35 e RF-DEL-007:** nova delegação da execução depois do aceite só com motivo (4C).
- **RN-77 e RF-ENC-003:** a evidência do aceite não se dispensa (8B).
- **RN-21, RF-ENC-001 e RF-ENC-003:** as janelas do aceite e do encerramento pedem a ação "Encerrar a prospecção" (10D).
- **C21 (dados):** o parceiro de PD&I nunca é a empresa principal nem uma vinculada (1B).
- **RF-PRO-014:** os itens "Valor da prospecção" (etapa 3) e "Cláusula de PI acordada" (etapa 5) (9D).

Pendências resolvidas: PEN-216 a PEN-219.

## Mockups

Versão 2 do mockup da rodada 3b, no mesmo arquivo: `docs/especificacoes/mockups/2026-12-14-entrada-3b.html`, cópia do artefato <https://claude.ai/artifact/9itzwTfj5FcNnkbwNnB2BF>. Telas novas, no grupo "Acabamento":

- Lista: só as minhas;
- Proposta: parceiro recusado;
- Delegar a execução: troca do responsável;
- Ficha: o aviso do ticket não saiu;
- Parâmetro: ticket médio (ano civil);
- Permissões: Encerrar a prospecção.

Telas que mudaram, com o que mudou na nota: lista de prospecções (filtro Minhas), ficha da etapa 5 (cláusula), janela da Proposta (parceiro do exemplo), ficha da etapa 6 (quatro itens, evidência sem dispensa, botões pela ação nova) e domínios e parâmetros (ticket anual).

Aguardam a aprovação do Bruno, junto com esta especificação.

## Critérios de aceite

- [ ] `C21` (1B): quando a Proposta grava como parceira de PD&I a empresa principal ou uma vinculada, então a gravação é recusada com o nome da empresa e "→ Ir", e o digitado volta; quando a janela Empresas vincula uma parceira de PD&I, então também é recusada.
- [ ] `RN-25` (1B): quando a prospecção vira Aceita, então a empresa nova se conta como antes (data da decisão do aceite).
- [ ] `RF-PRO-002` (3C): quando o Líder marca "Só as minhas", então a lista mostra só as prospecções em que ele é o Líder ou o responsável pela execução; a Aceita com o handoff concluído não aparece com Situação em Abertas; uma conta sem colaborador vê a lista vazia com a explicação.
- [ ] `RN-35` (4C): quando a Coordenação delega a execução de uma Aceita que já tem execução aceita, então o motivo da troca é obrigatório; sem ele, a recusa leva ao campo e mantém a escolha e o texto; com ele, ao aceite, o Histórico da prospecção mostra a troca do responsável com o motivo.
- [ ] `RN-11` (6B): quando o e-mail do ticket falha (SMTP recusando), então a ficha diz que o aviso será tentado de novo, nada fica marcado, e a próxima gravação da Solução técnica com a faixa ainda acima manda o e-mail; com o envio funcionando, uma segunda gravação da mesma faixa não manda de novo.
- [ ] `RN-11` (7D): quando a rotina "renovar as vigências anuais" roda com a data em 01/01/2027 e só existe a vigência de 2026, então nasce a de 2027 com o mesmo valor e o motivo da cópia, auditada como do Sistema; rodando de novo, nada muda; se a vigência de 2027 já existe, nada muda.
- [ ] `RN-11` (7D): quando o pacote 1.3.1 se instala sobre o 1.3.0, então a vigência da semente do ticket termina em 31/12/2026, a marca de renovação aparece no parâmetro e a tarefa diária existe no agendador.
- [ ] `RN-77` (8B): quando a prospecção está em Em Avaliação sem a evidência, então o item não tem "Dispensar", e a dispensa pela URL direta é recusada; o valor final continua dispensável pela Coordenação.
- [ ] `RF-PRO-014` (9D): quando a prospecção está na etapa 3 sem faixa, então "Valor da prospecção" está pendente; com a faixa, feito. Na etapa 5, com PI em Sim e sem cláusula, "Cláusula de PI acordada" está pendente e barra a mudança; com PI em Não, o item não aparece.
- [ ] `RN-21` (10D): quando um grupo tem "Encerrar a prospecção" e a transição, mas não "Editar", então vê Aceita, Recusada e Desistência na ficha e as grava; quando tem "Editar" sem "Encerrar a prospecção", então não vê os botões, e a janela pela URL direta é recusada.
- [ ] `RR-03`: quando o pacote 1.3.1 é instalado na AL_XAVIER sobre o 1.3.0, então a comparação do núcleo não acha diferença, os dados da verificação da 3b ficam, e os requisitos, a ação e a vigência aparecem acertados.
