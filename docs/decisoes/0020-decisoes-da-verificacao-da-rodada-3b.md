# Registro de decisão de arquitetura (ADR) 0020: decisões da verificação da rodada 3b da entrega 3

Data: 2026-12-16 · Situação: Aceito · Decidido por: Bruno Xavier (respostas à seção 5 do roteiro `docs/verificacao/entrega-3b.md`: 1B 2A 3C 4C 5A 6B 7D 8B 9D 10D)

## Contexto

A rodada 3b (ADR 0019), instalada na AL_XAVIER como pacote 1.3.0, deixou quatro pendências abertas (PEN-216 a PEN-219) e seis escolhas do agente para o Bruno confirmar. As respostas mudam o comportamento em oito pontos e viram o acabamento da 3b (pacote 1.3.1, `docs/especificacoes/2026-12-16-acabamento-3b.md`). Dois deles mexem na arquitetura: a permissão própria das janelas de status final e a primeira rotina do agendador nativo que mexe em dado de regra.

## Decisão

1. **Parceiros de PD&I (1B, PEN-216):** a empresa principal e as vinculadas não podem ser parceiras de pesquisa, desenvolvimento e inovação; a regra da empresa nova fica como está (conta pela data da decisão do aceite).
2. **Fontes na Aceita (2A, PEN-217):** fica a nova conferência do valor por fonte na saída Em Avaliação → Aceita.
3. **Minhas prospecções (3C, PEN-218):** filtro "Minhas" na lista de Prospecções, já no acabamento.
4. **Troca do responsável pela execução (4C, PEN-219):** nova delegação da execução depois do aceite só com motivo, gravado na delegação e na trilha da prospecção.
5. **Causa sugerida de "Encaminhar ou coexecutar" (5A):** "Outro", como está.
6. **Aviso do ticket que falha (6B):** a faixa só se marca como avisada depois do envio; a próxima gravação tenta de novo.
7. **Vigência do ticket (7D):** ano civil, com cópia automática para o ano seguinte por uma rotina diária do agendador nativo do Joomla (`com_scheduler`), que chama o serviço das Regras; a marca "renovação anual" é do parâmetro.
8. **Dispensa no aceite (8B):** a evidência do aceite não tem grupo de dispensa; os outros requisitos do aceite continuam com a Coordenação.
9. **Itens do quadro (9D):** o item "Valor da prospecção" na saída da etapa 3 e a cláusula de PI acordada como item próprio da saída da etapa 5.
10. **Permissão de encerrar (10D):** ação nova `prometheus.encerrar` ("Encerrar a prospecção") na ACL das Prospecções, para as janelas que gravam e mudam para status final (aceite e encerramento), junto com a permissão da transição e sem exigir "Editar".

## Alternativas descartadas

1. **Parceiros:** manter os dois como estavam (A), contar a empresa nova pela entrada em Aceita (C) e as duas mudanças juntas (D).
2. **Fontes:** liberar o Comercial na Aceita (B), comparar com o valor final (C) e travar a Solução técnica depois da etapa 4 (D).
3. **Minhas prospecções:** tirar a frase da especificação (A), esperar o painel da entrega 6 (B, a recomendação) e item de menu próprio (D).
4. **Troca do responsável:** manter sem motivo (A), proibir (B) e só pela Coordenação (D).
5. **Causa sugerida:** sem sugestão (B), "Capacidade do ISI" (C) e valor novo no domínio (D).
6. **Aviso do ticket:** marcar antes, como estava (A, a recomendação), tentar pela rotina da entrega 6 (C) e botão de reenvio (D).
7. **Vigência:** aberta, como estava (A, a recomendação), ano civil sem cópia (B) e alerta em janeiro (C).
8. **Dispensa:** manter (A), tirar dos três (C) e só o Administrador (D).
9. **Itens do quadro:** manter a tabela da especificação (A, a recomendação) e cada mudança sozinha (B, C).
10. **Permissão:** só quem edita (A, a recomendação), botão para todos com recusa ao gravar (B) e dar a edição a quem executa a transição (C).

## Consequências

- A ACL das Prospecções ganha `prometheus.encerrar`. O pacote a concede aos grupos que já executam a transição, também no componente instalado, uma vez; o Administrador separa quem encerra de quem edita. A edição das seções do aceite e do encerramento deixa de pedir `core.edit`.
- O `com_scheduler` passa a ter uma segunda rotina do Prometheus, no `plg_system_prometheusficha`; a rotina diária da entrega 6 segue o mesmo caminho.
- O parâmetro das Regras ganha a marca `renovacao_anual`. A cópia da vigência fica na auditoria como do Sistema.
- A Delegação grava o motivo da troca (`motivo_da_troca`) e o passa às Prospecções no evento do aceite.
- RN-11, RN-21, RN-35, RN-77, RF-TEC-003, RF-DEL-007, RF-ENC-001, RF-ENC-003, RF-PRO-014 e o dado C21 mudam; as pendências PEN-216 a PEN-219 se resolvem.
- A tarefa 3.28 (testes) vem depois do acabamento e da verificação dele, e a atualização no CI parte do 1.3.0.
