# Registro de decisão de arquitetura (ADR) 0019: decisões da rodada 3b da entrega 3 (etapas 3 a 7)

Data: 2026-12-14 · Situação: Aceito · Decidido por: Bruno Xavier (questionário de 14/12/2026; "Aprovado" nos mockups da 3b, lido como as opções recomendadas que os mockups mostram: 1A 2A 3A 4A 5C 6A 7A 8A)

## Contexto

A rodada 3b (ADR 0017, decisão 1A) leva a prospecção da etapa 3 (Demanda(s) Identificada(s)) ao Encerramento: solução técnica, comercial, trilha simplificada, proposta e avaliação, encerramento, passagem à execução, handoff e delegação da execução. Vários requisitos dessas etapas dependem de componentes que só chegam nas entregas 4 e 5 (Canvas, NDA, arquivos, cronograma de custos, propostas, submissões), e a 3a não tem os campos de encerramento (causa principal, data da decisão, lições aprendidas). Antes dos mockups ficaram oito pontos em aberto. O Bruno respondeu "Aprovado" aos mockups, que mostram as opções recomendadas; o agente leu a resposta assim e disse isso a ele no mesmo dia.

## Decisão

1. **Alcance da 3b (1A):** todas as transições da etapa 3 até o Encerramento, com os campos da própria ficha nas etapas 5 (Proposta em elaboração) e 6 (Em avaliação): prazo, bolsistas, potencial de propriedade intelectual (PI) com a cláusula, parceiros de pesquisa, desenvolvimento e inovação (PD&I) e o link dos sistemas corporativos na etapa 5; valor final e evidência do aceite na etapa 6. Cronograma de custos, validação do Escritório de Projetos (PMO), proposta enviada, participação da Gerência e campos EMBRAPII chegam com os componentes da entrega 5 e não contam até lá (ADR 0017, decisão 8A).
2. **Valor calculado (2A):** o Valor da prospecção não se digita. É só leitura, na moeda base, calculado a cada leitura: o ponto médio da faixa da estimativa rápida até a entrega 5, quando o cronograma validado e a versão vigente da proposta passam a ser a fonte (RN-76). A janela do Valor mostra a origem e a conta.
3. **Janela de encerramento na transição (3A):** o botão de toda transição para status final sem conversão (Recusada, Desistência e Não aderente, inclusive as saídas da Triagem e da Apresentação que a 3a já tem) abre uma janela com a causa principal (obrigatória), a data da decisão (hoje, editável) e as lições aprendidas (opcionais). Confirmar grava os campos e muda o status na mesma transação. A Aceita abre a janela do aceite (valor final, tipo e referência da evidência, data da decisão, lições), com a mesma regra.
4. **Delegação da execução (4A):** a mesma tela, o mesmo fluxo e os mesmos modelos de e-mail da condução. Só na Aceita e só com a passagem à execução completa (RN-30). A sugestão é o Líder primeiro, se estiver abaixo do limite de execução (parâmetro, semente 5, RN-35), e depois a fila da área. A carga conta a execução aceita e a pendente. Carga cheia ou desvio da sugestão exige justificativa; fila esgotada, a exceção da gestão.
5. **Quadro na Aceita (5C):** a Aceita não muda de status, e o quadro da etapa continua como "Para concluir a passagem à execução": data de assinatura e número do contrato, receita prevista por ano, responsável pela execução (delegação aceita) e os itens ativos do checklist de handoff. Com tudo feito, vira "Handoff concluído" e a prospecção sai das listas de trabalho. Os dados das etapas anteriores ficam travados (RN-72).
6. **Aviso acima do ticket médio (6A):** faixa máxima acima do ticket médio de referência mostra o aviso na janela e na ficha e, ao gravar, manda um e-mail ao grupo Coordenação, por um modelo do `com_mails` nos três idiomas. Sai uma vez por faixa gravada acima do ticket; a falha no envio não desfaz a gravação e vai ao log.
7. **Proposta de Desistência adiada (7A):** a proposta automática de Desistência depois de um mês sem resposta da empresa (RN-23, RN-75, RF-ENC-004) e a data do último contato (C28) vão para a entrega 6, com os alertas e a rotina diária. Na 3b, a Desistência é só manual, pela janela de encerramento.
8. **Selo da trilha simplificada (8A):** o cabeçalho da ficha mostra o selo "Simplificada" quando a prospecção atende os quatro critérios (RN-67); o selo abre a janela com cada critério, o valor e o limite. As dispensas da trilha aparecem no quadro como "Dispensado pela trilha simplificada". A trilha é calculada a cada leitura, nunca escolhida nem gravada.

## Alternativas descartadas

1. **Alcance:**
   - parar na etapa 4 (B): a prospecção não chegaria ao Encerramento antes da entrega 5;
   - etapas 5 e 6 sem campo nenhum, só a transição (C): a Aceita sairia sem valor final nem evidência;
   - esperar a entrega 5 para as etapas 5 a 7 (D): a delegação da execução e o handoff ficariam meses sem uso.
2. **Valor:**
   - digitado, com o valor de referência ao lado, como na versão congelada (B): dois números para a mesma coisa;
   - digitado até a entrega 5 e calculado depois (C): dado a migrar e regra que muda no meio;
   - calculado, mas com ajuste manual (D): a origem do número se perde.
3. **Encerramento:**
   - seção própria preenchida antes da transição (B): dois passos, e a causa fica gravada numa prospecção que talvez não encerre;
   - causa pedida só depois, já em status final (C): fere a RN-72, que trava o status final;
   - sem causa nas saídas da 3a (D): a RN-21 ficaria pela metade.
4. **Delegação da execução:**
   - só a fila da área, sem o Líder primeiro (B): ignora quem conhece a prospecção;
   - o Líder vira responsável sem delegação (C): sem aceite e sem carga;
   - tela própria da execução (D): duas telas para o mesmo fluxo.
5. **Aceita:**
   - sem quadro, como status final comum (A): o que falta para a passagem à execução ficaria escondido nas janelas;
   - status novo "Em passagem" (B): mexe no workflow e nos relatórios por pouco;
   - lista própria de handoff fora da ficha (D): mais uma tela.
6. **Aviso do ticket:**
   - só o aviso na ficha (B): a Coordenação não fica sabendo se não abrir a prospecção;
   - alerta na lista Meus alertas (C): os alertas só chegam na entrega 6;
   - sem aviso até o plano anual (D): o RF-TEC-003 ficaria sem atender.
7. **Desistência:**
   - proposta já na 3b, com uma rotina provisória (B): código que a entrega 6 refaria;
   - só a data do último contato, sem a proposta (C): campo sem uso;
   - Desistência automática (D): contra a regra, que proíbe encerrar sozinho.
8. **Trilha:**
   - sem selo, só as dispensas no quadro (B): a pessoa não sabe por que a etapa ficou mais curta;
   - campo "trilha" escolhido pelo Líder (C): contra a RN-67, que a calcula;
   - selo sem a janela dos critérios (D): quem vê o selo não sabe o que o tiraria da trilha.

## Consequências

- A RN-76 muda: o Valor deixa de ser digitado. O RF-PRO-009 vale com o ponto médio até a entrega 5.
- A RN-11 e o RF-TEC-003 passam a avisar por e-mail. Até o plano anual (entrega 6), o ticket médio de referência é um parâmetro com vigência anual, editado pelo Administrador.
- A RN-21 vale também para as saídas da Triagem e da Apresentação, pela janela de encerramento. A decisão da Coordenação que encerra na Triagem pede a causa junto (PEN-215).
- O RF-PRO-014 ganha o quadro da Aceita. O RF-ENC-004 fica para a entrega 6.
- O workflow já instalado ganha as transições das etapas 3 a 7 por um método idempotente do componente, chamado pelo script de atualização, porque a semente não refaz o que já gravou.
- A 3b é a primeira a usar o campo de dinheiro (`DinheiroField`) numa tabela de componente.
- Pacote da 3b: 1.3.0, instalado depois do acabamento da 3a (1.2.1) e dos testes da 3a (tarefa 3.10).
