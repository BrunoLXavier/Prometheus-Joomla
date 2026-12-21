# Segundo acabamento da rodada 3b da entrega 3 (Entrada): especificação

Data: 2026-12-18 · Pedido por: Bruno Xavier · Situação: aprovado pelo Bruno em 21/12/2026

## Objetivo

Aplica as respostas do Bruno às 13 perguntas da verificação do acabamento da 3b (pacote 1.3.1, roteiro `docs/verificacao/entrega-3b-acabamento.md`, seção 5), antes dos testes automatizados (tarefa 3.28). Ao fim:

- cancelar a vigência do ano seguinte de um parâmetro anual não passa a anterior do ano civil;
- a delegação da execução não se faz ao próprio responsável atual;
- o Histórico mostra a troca do responsável pela execução com rótulo próprio;
- a empresa principal nunca é uma vinculada nem uma parceira de PD&I, também ao gravar a empresa da prospecção;
- "Minhas" inclui as prospecções que a conta registrou;
- o aviso do ticket se marca por pessoa, e só quem faltou recebe de novo;
- "Encerrar a prospecção" é só do Líder Responsável e da Coordenação;
- a cláusula de propriedade intelectual (PI) com o potencial em Não aparece como "Não se aplica".

Tudo num pacote 1.3.2, instalado na AL_XAVIER sobre o 1.3.1.

Base: especificações da rodada 3b e do primeiro acabamento (`docs/especificacoes/2026-12-14-entrega-3b-entrada.md` e `docs/especificacoes/2026-12-16-acabamento-3b.md`), cujo comportamento vale aqui sem repetição; ADR 0019, 0020 e 0021.

## Escopo

- Dentro:
  - Prospecções: empresa da prospecção (6B), "Minhas" (7B), aviso do ticket por pessoa (8B), ação "Encerrar a prospecção" (9B) e cláusula "Não se aplica" (10B).
  - Delegação: o responsável atual sem a escolha (4B) e a troca no Histórico (5B), com a ação nova da Auditoria.
  - Regras: cancelamento da vigência anual (2B).
  - Pacote 1.3.2, conferência num Joomla descartável, instalação na AL_XAVIER e um roteiro curto de verificação.
- Fora:
  - O que fica como está, por decisão: as três mudanças do ano civil (1A), o "Por" da semente (3A), a evidência na atualização (11A) e o agendador (13A, já ligado na AL_XAVIER).
  - A PEN-220 (Histórico com o código do valor de domínio), ainda sem decisão.
  - Os testes automatizados: tarefa 3.28, depois deste acabamento e da verificação dele.

## Decisões desta rodada

Respostas do Bruno de 18/12/2026: **1A 2B 3A 4B 5B 6B 7B 8B 9B 10B 11A 12D 13A**. Registradas no ADR 0021.

| # | Pergunta | Decisão |
| --- | --- | --- |
| 1 | Mudanças do ano civil | A: manter as três |
| 2 | Cancelar a vigência do ano seguinte | B: no parâmetro anual, devolver só até 31/12 do ano da anterior |
| 3 | "Por" da semente | A: manter |
| 4 | Delegar ao responsável atual | B: sem a escolha na tela e recusa no servidor |
| 5 | Troca no Histórico | B: rótulo próprio "Troca do responsável pela execução" |
| 6 | Trocar a empresa principal (PEN-221) | B: conferência ao gravar a empresa da prospecção |
| 7 | Quem entra em "Minhas" | B: incluir quem registrou |
| 8 | Marca do aviso do ticket | B: por pessoa |
| 9 | Quem recebe "Encerrar a prospecção" | B: só Líder Responsável e Coordenação |
| 10 | Cláusula com o potencial em Não | B: visível como "Não se aplica" |
| 11 | Evidência na atualização | A: manter |
| 12 | Nome da Situação | D: "Em andamento"; muda o mockup |
| 13 | Agendador | A: executor por visitas (já ligado) |

### Escolhas do agente, que o Bruno pode corrigir na verificação

1. **Quem registrou** (7B): é a conta que criou a prospecção (o registro da demanda), pelo `created_by` dela, e não pelo colaborador; por isso uma conta sem colaborador que registrou uma demanda passa a ver essa prospecção em "Minhas". Por quê: o registro é da conta, e a demanda pode ter sido registrada por quem não é colaborador.
2. **Cláusula "Não se aplica"** (10B): conta como feita no "N de M feitos". Por quê: não barra a mudança, como no mockup.
3. **Encerrar na atualização** (9B): a ação sai dos outros grupos só se a regra do ativo ainda é a que o 1.3.1 gravou (grupos 11 a 20 permitidos e nenhum negado); senão fica, com uma linha no log. Por quê: a mesma regra da evidência do aceite (8B), que não desfaz o que o Administrador mudou.
4. **Aviso por pessoa** (8B): a marca é da pessoa e da faixa máxima; uma faixa nova (maior) avisa de novo a todos. Quem entrou na Coordenação depois do aviso recebe na próxima gravação com a faixa acima. Por quê: "ninguém recebe duas vezes o aviso da mesma faixa" e ninguém da Coordenação fica sem ele.

## Comportamento

### Regras: cancelar a vigência do ano seguinte (2B, RN-11)

- No parâmetro com a marca de renovação anual, cancelar uma vigência agendada devolve à vigência anterior o fim de 31/12 do ano dela (01/01 seguinte, 03:00 em UTC), sem passar do fim da cancelada (resposta 8A do Bruno, 21/12/2026: assim nunca fica intervalo sem vigência).
- Se a anterior já terminava antes disso, nada muda nela.
- Nos parâmetros sem a marca, o cancelamento continua como antes.
- A mensagem depois do cancelamento diz até quando a anterior vale e que a cópia automática vem em 01/01 (mockup "Parâmetro: cancelar a vigência do ano seguinte").

### Delegação: o responsável atual (4B, 5B, RN-35, RF-DEL-007)

- Na tela de delegar a execução com a execução já aceita, a linha do responsável atual continua na fila, com a etiqueta "Responsável atual" e a carga, mas sem o botão "Designar".
- O caso de uso recusa a delegação da execução ao responsável atual, também pelo POST forjado, com a mensagem própria.
- Quando a pessoa nova aceita, a linha da trilha da prospecção é da ação "Troca do responsável pela execução" (ação nova da Auditoria, nos três idiomas), com quem saiu, quem entrou e o motivo. O Histórico a mostra com esse rótulo.
- A primeira delegação da execução (sem execução aceita) fica como está.

### Prospecções: empresa da prospecção (6B, C21, PEN-221)

- Gravar a empresa principal da prospecção (hoje só na criação) recusa a empresa que é uma vinculada ativa ou uma parceira de PD&I ativa da mesma prospecção.
- A conferência fica num lugar só do domínio, usado pela Proposta, pela janela Empresas e pela gravação da principal.
- Hoje nenhuma tela troca a principal: a conferência vale para o caminho que vier e para o POST forjado.

### Prospecções: "Minhas" (7B, RF-ACO-001)

- "Só as minhas" traz as prospecções em que o colaborador da conta é o Líder ou o responsável pela execução, ou que a conta registrou.
- A conta sem colaborador vê as que registrou; sem nenhuma, a lista vazia diz "Nenhuma prospecção em que você seja o Líder, o responsável pela execução ou quem registrou a demanda."
- A Situação padrão continua "Em andamento" (12D).

### Prospecções: aviso do ticket por pessoa (8B, RN-11, RF-TEC-003)

- Ao gravar a Solução técnica com a faixa máxima acima do ticket, o aviso vai a cada pessoa ativa da Coordenação que ainda não o recebeu para essa faixa.
- Cada envio que sai marca a pessoa e a faixa; o que falha não marca.
- A mensagem da ficha diz para quantas pessoas o aviso não saiu e que será tentado de novo para elas.
- Quando todas receberam, a faixa fica avisada na ficha, como hoje.
- A falha nunca desfaz a gravação da prospecção.

### Prospecções: "Encerrar a prospecção" (9B, RN-21)

- Na instalação limpa, a ação se concede só ao Líder Responsável e à Coordenação.
- Na atualização do 1.3.1, sai dos outros grupos só se a regra do ativo ainda é a que o 1.3.1 gravou (escolha 3 do agente), uma vez só.
- O resto da ação fica como no primeiro acabamento.

### Prospecções: cláusula de PI (10B, RF-PRO-014)

- Com o potencial de PI em Não, o item "Cláusula de propriedade intelectual acordada" aparece no quadro com a etiqueta "Não se aplica" e conta como feito.
- Com Sim e sem cláusula, fica pendente e barra a mudança, como hoje.

## Regras de negócio

Já atualizadas no catálogo, com a decisão de 18/12/2026:

- **RN-11:** o aviso por pessoa (8B) e o cancelamento da vigência anual (2B).
- **RN-21:** "Encerrar a prospecção" só do Líder Responsável e da Coordenação (9B).
- **RN-35:** sem delegação ao responsável atual (4B) e a troca com rótulo próprio no Histórico (5B).
- **RF-ACO-001:** "Minhas" com quem registrou (7B).
- **RF-PRO-014:** a cláusula "Não se aplica" (10B).
- **C21 (dados):** a principal também não pode ser vinculada nem parceira ao gravar a empresa da prospecção (6B).

Pendência resolvida: PEN-221.

## Mockups

Versão 3 do mockup da rodada 3b, no mesmo arquivo: `docs/especificacoes/mockups/2026-12-14-entrada-3b.html`, cópia do artefato <https://claude.ai/artifact/9itzwTfj5FcNnkbwNnB2BF>. Telas novas, no grupo "Acabamento 2":

- Ficha: cláusula de PI que não se aplica;
- Histórico: troca do responsável;
- Parâmetro: cancelar a vigência do ano seguinte.

Telas que mudaram, com o que mudou na nota: "Lista: só as minhas" (quem registrou; a Situação "Em andamento"), "Delegar a execução: troca do responsável" (sem a escolha na linha do responsável atual), "Ficha: o aviso do ticket não saiu" (por pessoa), "Permissões: Encerrar a prospecção" (só os dois grupos) e a lista de prospecções (Situação "Em andamento", 12D).

Aprovados pelo Bruno em 21/12/2026, junto com esta especificação.

## Critérios de aceite

- [ ] `RN-11` (2B): quando a Coordenação cancela a vigência de 2027 do ticket médio, então a de 2026 vale até 31/12/2026, e a rotina em 01/01/2027 cria a cópia; num parâmetro sem a marca, o cancelamento faz o que fazia.
- [ ] `RN-35` (4B): quando a Coordenação abre "Delegar a execução" com a execução aceita, então a linha do responsável atual não tem "Designar"; o POST forjado para ele é recusado.
- [ ] `RN-35` (5B): quando a pessoa nova aceita a execução, então o Histórico mostra "Troca do responsável pela execução" com quem saiu, quem entrou e o motivo.
- [ ] `C21` (6B): quando se grava como principal uma empresa que já é vinculada ou parceira da prospecção (pelo serviço, já que nenhuma tela a troca), então a gravação é recusada.
- [ ] `RF-ACO-001` (7B): quando uma conta marca "Só as minhas", então vê também as prospecções que registrou, mesmo sem ser o Líder; a conta sem colaborador vê as que registrou.
- [ ] `RN-11` (8B): quando o envio falha para uma pessoa da Coordenação, então as outras ficam marcadas, a ficha diz para quantas não saiu, e a próxima gravação com a faixa acima manda só a ela; uma faixa maior avisa de novo a todos.
- [ ] `RN-21` (9B): quando o 1.3.2 se instala limpo, então só o Líder Responsável e a Coordenação têm "Encerrar a prospecção"; na atualização do 1.3.1 sem mudança do Administrador, os outros grupos a perdem; com mudança, a regra fica e o log registra.
- [ ] `RF-PRO-014` (10B): quando o potencial de PI é Não, então o item da cláusula aparece "Não se aplica" e conta como feito; com Sim e sem cláusula, fica pendente.
- [ ] `RR-03`: quando o pacote 1.3.2 é instalado na AL_XAVIER sobre o 1.3.1, então a comparação do núcleo não acha diferença e os dados ficam.
