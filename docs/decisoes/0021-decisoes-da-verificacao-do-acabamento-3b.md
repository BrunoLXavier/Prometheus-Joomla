# Registro de decisão de arquitetura (ADR) 0021: decisões da verificação do acabamento da rodada 3b

Data: 2026-12-18 · Situação: Aceito · Decidido por: Bruno Xavier (respostas à seção 5 do roteiro `docs/verificacao/entrega-3b-acabamento.md`: 1A 2B 3A 4B 5B 6B 7B 8B 9B 10B 11A 12D 13A)

## Contexto

O acabamento da 3b (ADR 0020, pacote 1.3.1) foi instalado na AL_XAVIER e verificado pelo Bruno em 18/12/2026: os 32 passos passaram. As 13 perguntas da seção 5 do roteiro confirmavam escolhas do agente. Em oito delas o Bruno escolheu mudar o comportamento, e em uma (12D) o mockup. As mudanças viram o segundo acabamento da 3b (pacote 1.3.2, `docs/especificacoes/2026-12-18-acabamento-3b-2.md`). Duas mexem na arquitetura: a marca do aviso do ticket passa a ser por pessoa, numa tabela nova, e a troca do responsável ganha uma ação própria na Auditoria.

## Decisão

1. **Ano civil (1A):** ficam as três mudanças do agente: a semente reconhecida pelo valor e pelo motivo, "Até" com o último dia em todos os parâmetros e o fim em 31/12 na nova vigência anual.
2. **Cancelar a vigência do ano seguinte (2B):** no parâmetro anual, o cancelamento devolve à vigência anterior só até 31/12 do ano dela; a cópia automática vem em 01/01.
3. **"Por" da semente (3A):** fica como está.
4. **Delegar ao responsável atual (4B):** o responsável atual fica na fila, sem a opção de escolha, e o servidor recusa a delegação a ele.
5. **Troca no Histórico (5B):** rótulo próprio "Troca do responsável pela execução", com quem saiu, quem entrou e o motivo.
6. **Troca da empresa principal (6B, PEN-221):** conferência ao gravar a empresa da prospecção, contra as vinculadas e as parceiras de PD&I ativas.
7. **"Minhas" (7B):** inclui as prospecções que a conta registrou.
8. **Aviso do ticket (8B):** marcado por pessoa da Coordenação; a próxima gravação manda só a quem faltou.
9. **Encerrar a prospecção (9B):** a ação `prometheus.encerrar` só para o Líder Responsável e a Coordenação.
10. **Cláusula de PI (10B):** com o potencial em Não, o item aparece como "Não se aplica" e conta como feito.
11. **Evidência na atualização (11A):** fica como está.
12. **Nome da Situação (12D):** "Em andamento", no sistema e no mockup.
13. **Agendador (13A):** o executor por visitas do Joomla. Na AL_XAVIER ele já estava ligado, nos padrões do núcleo; nada mudou.

## Alternativas descartadas

1. Só "Até" nos anuais (B), semente pelo início (C) e vigência anual sem fim (D).
2. Manter a regra comum do cancelamento (A, a recomendação), proibir o cancelamento (C) e criar a cópia ao cancelar (D).
3. Semente sempre do Sistema (B), "Conta excluída" (C) e "Instalação" (D).
4. Manter (A), recusar só no servidor (C) e tirar o responsável da fila (D).
5. "Alteração" como estava (A, a recomendação), nome no motivo (C) e a troca só no quadro (D).
6. Nada agora (A, a recomendação), serviço único dos papéis (C) e regra no banco (D).
7. Líder e responsável (A, a recomendação), só o Líder (C) e as delegações pendentes (D).
8. Marcar com o envio a todos (A, a recomendação), com a maioria (C) e pela rotina diária (D).
9. Os grupos que tinham a transição (A, a recomendação), também na Triagem (C) e a ninguém (D).
10. Sumir com Não (A, a recomendação), sem dispensa (C) e o Valor dispensável pela trilha (D).
11. Tirar sempre (B), com e-mail (C) e travado (D).
12. "Em andamento" e mockup como estava (A), "Abertas" (B) e as duas palavras (C).
13. Tarefa agendada do Windows (B), cron no contêiner (C) e investigar primeiro (D).

## Consequências

- As Prospecções ganham a tabela da marca do aviso do ticket por pessoa e faixa; a coluna `faixa_avisada` continua como o resumo da ficha (todas avisadas).
- A Auditoria ganha a ação "Troca do responsável pela execução", que o Histórico mostra com o motivo.
- Na atualização do 1.3.1, a ação `prometheus.encerrar` sai dos grupos que não são o Líder Responsável nem a Coordenação, só se a regra continua a que a instalação gravou (o que o Administrador mudou fica, com uma linha no log). Na instalação limpa, o pacote já a concede só aos dois.
- RN-11, RN-21, RN-35, RF-ACO-001, RF-PRO-014 e o dado C21 mudam; a PEN-221 se resolve.
- A tarefa 3.28 (testes) vem depois deste segundo acabamento e da verificação dele, e a atualização no CI parte do 1.3.1 (`5d291f5`), o pacote instalado na AL_XAVIER.

## Respostas da verificação do 1.3.2 (21/12/2026)

O Bruno respondeu às oito perguntas do roteiro `docs/verificacao/entrega-3b-acabamento-2.md` com 1A 2A 3A 4A 5A 6A 7B 8A. As escolhas do agente ficam como estão, com duas consequências:

- **7B:** na delegação da execução, a sugestão da fila pula o responsável atual e cai no primeiro da fila pela regra de sempre (PEN-222), no pacote 1.3.3.
- **8A:** no cancelamento da vigência anual, a anterior vai a 31/12 do ano dela sem passar do fim da cancelada; a especificação e o plano do segundo acabamento passam a dizer isso.
