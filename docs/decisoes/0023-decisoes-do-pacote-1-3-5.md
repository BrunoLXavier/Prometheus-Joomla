# Registro de decisão de arquitetura (ADR) 0023: decisões que sobraram do pacote 1.3.3 (pacote 1.3.5)

Data: 2026-12-29 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

A regressão do pacote 1.3.3 na AL_XAVIER (22 a 29/12/2026) e a instalação do 1.3.4 deixaram dez perguntas que só o Bruno decide: um caso da fila da execução que a especificação não tratou, a ordem e a busca das listas das Regras (PEN-225), a mensagem da prospecção Aceita (passo ACT-01), o motivo do fim da sessão na segunda aba (PEN-226), as datas nas telas do próprio Joomla (passo DAT-07), o rótulo dos eventos do Histórico gravados antes do 1.3.3, a hora das novas tentativas da confirmação de privacidade, a unidade dos parâmetros de tempo, a atualização do Joomla da AL_XAVIER e os dados fictícios da regressão. O Bruno respondeu em 29/12/2026: 1A 2C 3A 4B 5B 6C 7B 8A 9A 10A.

## Decisão

1. **Fila "esgotada" só com o responsável atual abaixo do limite (A):** conta como esgotada, como hoje. A RN-35 ganha a frase; o sistema não muda.
2. **Regras e Requisitos (C):** as colunas de nome das listas de Parâmetros e de Requisitos da transição ordenam e buscam pelo nome no idioma de quem vê (PEN-225).
3. **Prospecção Aceita (A):** só Observações continua editável nos Dados da prospecção, e a janela mostra a mensagem de que as outras seções estão travadas.
4. **Motivo do fim da sessão (B):** corrigido já, no pacote seguinte (PEN-226).
5. **Datas nas telas do Joomla (B):** override de template no `tpl_prometheus_admin` nas listas de Pedidos de privacidade, Usuários e Tarefas agendadas, com o formato do Prometheus; sem tocar o núcleo e sem substituição de idioma.
6. **Eventos antigos no Histórico (C):** "Mudança da temperatura" continua o rótulo, e os eventos gravados antes do 1.3.3 que são a mesma coisa (mudança e recálculo da temperatura, delegação da condução, exceção da fila esgotada) passam a aparecer com o rótulo novo. Leitura do agente, a confirmar pelo Bruno na aprovação da especificação: a reclassificação se faz na exibição, sem reescrever a trilha (especificação do 1.3.5, "Leitura da decisão 6C").
7. **Novas tentativas da confirmação (B):** a mensagem mostra sempre dia e hora.
8. **Unidade dos parâmetros de tempo (A):** o valor sai com a unidade ("15 minutos") nas telas das Regras.
9. **Joomla da AL_XAVIER (A):** atualizar de 6.2.0 para 6.2.2, com cópia antes e comparação do núcleo depois. Feito em 29/12/2026, antes do 1.3.4 (cópia `C:\Projetos\Prometheus-Joomla-copias\2026-12-29_1455_joomla622`).
10. **Dados fictícios da regressão (A):** ficam na AL_XAVIER como base das próximas rodadas.

As decisões 2 a 8 entram num pacote 1.3.5, com a correção do passo REG-11 achada na AL_XAVIER no mesmo dia; depois vem a tarefa 3.28 (testes).

## Alternativas descartadas

- Fila: o responsável atual volta a ser o Sugerido (recomendada pelo agente), um terceiro estado da fila e adiar.
- Regras: manter, ordenar só pelo nome em pt-BR e adiar.
- Aceita: liberar as seções do handoff na Aceita, aceitar sem a mensagem e adiar.
- Sessão: deixar na PEN-226 (recomendada pelo agente), fechar sem corrigir e mensagem genérica em toda volta à entrada.
- Datas nativas: aceitar o formato do pt-BR oficial, relatar ao time de tradução (recomendada pelo agente) e override de idioma feito à mão na AL_XAVIER.
- Histórico: manter os antigos como estão (recomendada pelo agente), o texto do mockup com ou sem a reclassificação.
- Tentativas: dia só na virada da meia-noite (recomendada pelo agente), só a hora e "em N minutos".
- Unidade: só o número, a unidade no ⓘ e voltar ao tipo minutos aceitando 0.
- Joomla: atualizar sozinho em outra janela, esperar o 6.3 e não atualizar.
- Dados fictícios: inativar, excluir de vez e restaurar a cópia de antes da rodada.

## Consequências

- O `tpl_prometheus_admin` passa a ter três overrides de telas do núcleo, revistos a cada versão do Joomla (o rastreador de overrides do Joomla os aponta depois de cada atualização).
- A Auditoria aprende a reconhecer os eventos antigos pelo conteúdo gravado, numa classe só da biblioteca, usada na tela e na consulta; a trilha gravada não muda.
- As Regras ganham a unidade do parâmetro, dada pela semente de quem o semeia.
- PEN-225 e PEN-226 se resolvem no 1.3.5.
