# Entrega 3, rodada 3b, a Entrada (etapas 3 a 7): especificação

Data: 2026-12-14 · Pedido por: Bruno Xavier · Situação: aprovada (mockups em 14/12/2026; especificação e plano em 15/12/2026, com as escolhas do agente)

## Objetivo

Leva a prospecção da etapa 3 (Demanda(s) Identificada(s)) até o Encerramento, com o handoff e a delegação da execução. Ao fim, o Líder registra a estimativa rápida e a data da apresentação formal, define a contratação e o valor por fonte de receita, preenche os dados da proposta que são da ficha e registra o aceite com a evidência. Quando a empresa não converte, ele encerra com a causa principal. Na Aceita, ele completa o contrato e as receitas por ano, delega a execução e marca o checklist de handoff. Tudo funciona no computador e no celular, com o padrão de telas da 3a (ADR 0016 e 0018). O Valor da prospecção passa a ser calculado, e a trilha simplificada aparece na ficha.

Base:

- especificação do plano (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`), seção 2;
- especificação da 3a (`docs/especificacoes/2026-12-11-entrega-3a-entrada.md`) e do acabamento da 3a (`docs/especificacoes/2026-12-14-acabamento-3a.md`), cujo comportamento vale aqui sem repetição;
- manual do processo:
  - seções 4.3 (Solução técnica), 4.4 (Comercial), 4.7 (Encerramento e handoff) e 4.8 (Trilha simplificada);
  - campos C19 a C31 da seção 7.4;
  - D-15 (checklist de handoff) e D-26 (estimativa rápida);
- ADR 0017 (decisões da entrega 3) e ADR 0019 (decisões da 3b).

## Escopo

- Dentro:
  - **Workflow:** as transições da etapa 3 em diante, no workflow já instalado:
    - 3 → 4, 4 → 5, 5 → 6 e 6 → Aceita;
    - as saídas para Recusada (das etapas 3 e 6) e para Desistência (das etapas 3 a 6);
    - os requisitos de cada uma.
  - **Etapa 3, Solução técnica (TEC):**
    - estimativa rápida: faixa mínima e máxima, em dinheiro com moeda, e prazo em meses;
    - data da apresentação formal;
    - justificativa estratégica, obrigatória só abaixo do valor mínimo;
    - aviso acima do ticket médio de referência, na tela e por e-mail à Coordenação.
  - **Valor da prospecção (RN-76):** calculado, só leitura, na moeda base, com a janela da origem. A lista ganha a coluna Valor.
  - **Etapa 4, Comercial (COM):**
    - contratação (modelo) e Agente da DICAP;
    - valor por fonte de receita, numa lista embutida com a soma ao vivo.
    - O papel de cada empresa já existe (janela Empresas, 3a) e vira requisito da saída.
  - **Trilha simplificada (SIM):**
    - selo no cabeçalho e janela dos critérios;
    - coluna e filtro na lista;
    - dispensas da trilha no quadro.
  - **Etapa 5, Proposta (campos da ficha):**
    - prazo, bolsistas previstos e potencial de propriedade intelectual (PI), com a cláusula acordada;
    - parceiros de PD&I com o tipo e o valor de repasse, numa lista embutida;
    - link do registro nos sistemas corporativos.
  - **Etapa 6, Aceite:** a janela do aceite, com o valor final, o tipo e a referência da evidência, a data da decisão e as lições aprendidas. Ela grava e muda para Aceita de uma vez.
  - **Encerramento sem conversão (ADR 0019, decisão 3A):**
    - a janela de encerramento em toda transição para Recusada, Desistência e Não aderente, inclusive as saídas da Triagem e da Apresentação da 3a;
    - a janela "Encerramento" na ficha encerrada, só leitura.
  - **Aceita (decisão 5C):**
    - o quadro "Para concluir a passagem à execução";
    - a seção Contrato: data de assinatura, número e receita prevista por ano em lista embutida com a soma ao vivo;
    - o checklist de handoff (marcar e desmarcar com motivo);
    - o estado "Handoff concluído".
  - **Delegação da execução (decisão 4A):**
    - na mesma tela da condução, com a sugestão do Líder primeiro;
    - a carga de execução (RN-35);
    - Minhas delegações com o filtro Tipo;
    - os e-mails da condução, com o tipo no texto.
  - **Sementes:** domínios, valores protegidos, parâmetros, requisitos das transições e o modelo de e-mail do ticket. Os que já existem na AL_XAVIER se acertam por métodos idempotentes na atualização.
  - **Entrega:** pacote 1.3.0, instalação na AL_XAVIER sobre o 1.2.1, roteiro de verificação do Bruno e, depois da verificação, o PR dos testes.
- Fora:
  - **Componentes da entrega 4 e os requisitos deles:**
    - NDA, Canvas completo e arquivos da prospecção. A saída da etapa 3 não os cobra até lá (ADR 0017, decisão 8A);
    - o anexo da evidência do aceite, que até lá é só a referência ou o link (RN-51).
  - **Componentes da entrega 5 e os requisitos deles:**
    - cronograma de custos e validação do PMO;
    - versões da proposta e proposta enviada;
    - submissões e decisão de não submeter (RF-COM-002, RN-31);
    - participação da Gerência (RN-66) e validação interna acima do ticket antes do envio (RN-11, primeira parte);
    - campos EMBRAPII (C27) e Valor rel. ISI SVP (C19).
    - Com o cronograma, o Valor passa a vir dele (RN-76).
  - **Entrega 6:**
    - proposta de Desistência e data do último contato (RF-ENC-004, RN-23, RN-75, C28; decisão 7A);
    - plano anual com o ticket médio calculado (RN-11, D-20);
    - Meus alertas e Meu painel.
  - Próximos passos do quadro (RF-PRO-014): entrega 4, como na 3a.
  - Artigos da wiki: entrega 8. Até lá, o ⓘ mostra o resumo dos termos.
  - A versão congelada (`BrunoLXavier/Prometheus`, `C:\Projetos\Prometheus-v2`, VM do Azure).

## Decisões desta entrega

Questionário de 14/12/2026. O Bruno aprovou os mockups, que mostram as recomendações: **1A 2A 3A 4A 5C 6A 7A 8A** (ADR 0019). O agente disse a ele que leu assim. Já aplicadas nos requisitos (RN-11, RN-21, RN-35, RN-40, RN-67, RN-76, RF-PRO-009, RF-PRO-014, RF-TEC-003, RF-ENC-001, RF-ENC-004, RF-DEL-007) e nas pendências (PEN-215 resolvida).

| # | Pergunta | Decisão |
| --- | --- | --- |
| 1 | Alcance da 3b | A: todas as transições até o Encerramento, com os campos da ficha das etapas 5 e 6 |
| 2 | Valor da prospecção | A: calculado, só leitura, ponto médio da faixa até a entrega 5 |
| 3 | Campos do encerramento | A: a janela de encerramento no botão da transição, que grava e muda de uma vez |
| 4 | Delegação da execução | A: como a condução, com o Líder sugerido primeiro e o limite por parâmetro |
| 5 | Quadro na Aceita | C: "Para concluir a passagem à execução", com contrato, receitas, execução e handoff |
| 6 | Aviso acima do ticket | A: na tela e por e-mail à Coordenação, por modelo do `com_mails` |
| 7 | Proposta de Desistência | A: adiada para a entrega 6; Desistência só manual |
| 8 | Trilha simplificada | A: selo no cabeçalho, janela dos critérios e dispensas no quadro |

Escolhas do agente, aprovadas pelo Bruno com a especificação (15/12/2026):

- **Causa na decisão da Coordenação que encerra (PEN-215, opção b):** ao gravar "Fora do perfil" ou "Encaminhar ou coexecutar" na Triagem, a mesma janela pede a causa principal, a data e as lições. Assim a decisão não fica recusada por falta da causa noutra seção. A causa vem sugerida pela decisão ("Fora do perfil" sugere "Fora de perfil"), e a pessoa pode trocar.
- **Primeiro item do handoff:** "Responsável pela execução delegado" conta sozinho quando a delegação da execução é aceita. Não se marca à mão. O handoff mostra os outros seis itens.
- **Ticket médio por parâmetro até a entrega 6:** `prospeccao.ticket_medio_referencia`, com vigência anual, semente R$ 400.000,00. Quando o plano anual chegar, o ticket passa a ser o calculado (RN-11).
- **E-mail do ticket uma vez por faixa:** sai quando a faixa máxima gravada fica acima do ticket e é diferente da última avisada. Regravar a mesma faixa não manda de novo.
- **Anos da receita sugeridos:** a lista da receita por ano vem com os anos civis do prazo, a partir da data de assinatura, e a pessoa ajusta.
- **Desmarcar item do handoff:** é inativar a marca, com motivo, como a RN-40 já diz. Marcar de novo cria uma marca nova.

## Comportamento

O padrão de telas da 3a e do acabamento vale em todas as telas novas:

- ⓘ em todo campo e coluna, e nenhum código na tela;
- barra de preenchimento e lista de erros com "→ Ir";
- área única de mensagens e blocos recolhíveis;
- janelas com minimizar, maximizar e fechar;
- uma coluna e rolagem única;
- listas com busca, filtros, ordenação e Colunas;
- listas embutidas sem caixa de seleção, em cartões no celular;
- textos nos três `.ini`.

A edição de cada seção é a página da seção na janela nativa (ADR 0017, 2B), com o bloqueio de edição e a validação da prospecção inteira.

### `com_prometheus_prospeccoes`: workflow e quadro

- **Transições novas:** de cada etapa saem as do mockup.

  | De | Para |
  | --- | --- |
  | Demanda(s) Identificada(s) | Definir fomento, Recusada, Desistência |
  | Definir fomento | Proposta em elaboração, Desistência |
  | Proposta em elaboração | Em Avaliação, Desistência |
  | Em Avaliação | Aceita, Recusada, Desistência |

  A transição de exceção da Coordenação (RF-PRO-012, já na 3a) alcança as etapas novas. Para status final, ela também exige a causa (RN-21).
- **Requisitos por transição:** as pendências do quadro e a recusa da transição vêm do motor (RN-71). O roteiro lista o que ainda não é cobrado.

  | Transição | Requisitos |
  | --- | --- |
  | 3 → 4 | faixa mínima e máxima, prazo, Valor da prospecção calculado (acabamento, ADR 0020, 9D), data da apresentação formal (dispensável pela trilha) e justificativa estratégica (só com o Valor abaixo de `proposta.valor_minimo_sem_justificativa`, RN-12) |
  | 4 → 5 | contratação diferente de "A definir" (RN-28), papel de cada empresa e valor por fonte de receita com a soma igual ao Valor, sem tolerância (RN-28) |
  | 5 → 6 | prazo, bolsistas previstos (zero vale), potencial de PI, a cláusula acordada como item próprio só quando Sim (acabamento, ADR 0020, 9D), e link dos sistemas corporativos |
  | 6 → Aceita | valor final, tipo e referência da evidência (RN-77, sem grupo de dispensa: acabamento, ADR 0020, 8B), data da decisão e a nova conferência do valor por fonte (PEN-217, decisão 2A) |
  | toda saída para Recusada, Desistência e Não aderente | causa principal e data da decisão (RN-21) |
- **Mudança de status pela janela (decisão 3A):**
  - os botões das saídas para status final abrem a janela, e não mudam o status direto: encerramento para Recusada, Desistência e Não aderente; aceite para a Aceita;
  - Confirmar grava os campos e muda o status numa transação só, com a mesma conferência de requisitos e o mesmo histórico da mudança pelo quadro;
  - a recusa aparece no alto da janela, com "→ Ir", e volta com o digitado;
  - Cancelar não grava nada.
- **Triagem (PEN-215, b):** na seção Triagem, as decisões "Fora do perfil" e "Encaminhar ou coexecutar" levam à Não aderente (acabamento, 3C). Ao gravar, a janela pede junto a causa, a data e as lições. O acabamento faz a gravação e a transição numa transação só; a 3b acrescenta a causa à mesma transação.
- **Ficha encerrada (RN-72, acabamento 6C):**
  - o cabeçalho mostra a causa (sem conversão);
  - a ação "Encerramento" abre a janela só de leitura: status, causa, data, lições e quem registrou;
  - Histórico e Observações continuam como no acabamento.
- **Aceita (decisão 5C):**
  - o quadro "Para concluir a passagem à execução" tem as linhas:
    - data de assinatura e número do contrato;
    - receita prevista por ano;
    - responsável pela execução (delegação aceita; enquanto pendente, mostra quem e "aguarda o aceite", com "Ver a delegação");
    - um item por valor ativo do domínio `item_handoff`, menos o do responsável, que é a linha anterior.
  - Com tudo feito, vira "Handoff concluído", com a borda de sucesso. A prospecção sai das listas de trabalho (filtro padrão da lista, Situação em Abertas, também com o filtro "Minhas" do acabamento, ADR 0020, 3C).
  - Os dados das etapas 1 a 6 ficam travados (RN-72). Só mudam o Contrato, o handoff, a delegação da execução, o Histórico e as Observações.
- **Lista:**
  - colunas Valor (moeda base, ordena como número) e Trilha (selo);
  - filtros Etapa e Trilha (Simplificada ou Completa);
  - Encerradas fica fora do filtro padrão, como na 3a.

### `com_prometheus_prospeccoes`: etapas 3 a 6

- **Solução técnica (etapa 3):**
  - faixa mínima e máxima são campos de dinheiro (`DinheiroField`). Fora da moeda base, levam cotação, data da cotação e "Buscar na PTAX" (RD-16);
  - a máxima não fica abaixo da mínima, comparadas na moeda base;
  - o Valor aparece só para leitura e é recalculado ao digitar.
  - Faixa máxima acima do ticket mostra o aviso na janela. Ao gravar, a mensagem fica na área de mensagens da ficha enquanto a faixa estiver acima, e o e-mail sai (seção abaixo).
- **Valor (RN-76, decisão 2A):**
  - o ponto médio da faixa, `(mínima + máxima) ÷ 2` na moeda base, em decimal, arredondado em centavos;
  - nunca gravado como dado digitado: o cálculo é do domínio e se faz a cada leitura;
  - a janela "Valor da prospecção" mostra a origem ("Ponto médio da estimativa rápida"), as duas faixas convertidas e a conta.
  - Sem faixa, o Valor fica "a calcular" e não conta nas somas.
  - Na entrega 5, a fonte muda para o cronograma validado e a versão vigente da proposta, sem mudar a tela.
- **Comercial (etapa 4):**
  - contratação vem do domínio `modelo_contratacao`, com "A definir", "Contratação direta" e "EMBRAPII" protegidos;
  - Agente da DICAP é um colaborador, pelo campo de relação;
  - valor por fonte de receita é a lista embutida `prospeccao_fonte_receita`: fonte do domínio `fonte_receita` (sem repetir) e valor em dinheiro;
  - a linha de soma compara com o Valor na moeda base, ao vivo, e diz quanto falta ou sobra. A conferência de verdade é do servidor, em decimal.
- **Trilha simplificada (RN-67, decisão 8A):** calculada a cada leitura pelo domínio, nunca gravada nem escolhida.
  - Critérios:
    - Valor e faixa máxima abaixo de `trilha_simplificada.valor_maximo` (semente R$ 200.000,00);
    - contratação "Contratação direta";
    - potencial de PI "Não";
    - prazo até `trilha_simplificada.prazo_maximo_meses` (semente 6).
  - Antes de existir o dado de um critério, a prospecção é Completa.
  - O selo "Simplificada" abre a janela com cada critério, o valor na prospecção, o limite e "Atende" ou "Não atende".
  - Na trilha, os requisitos marcados como dispensáveis por ela aparecem no quadro como feitos, com "Dispensado pela trilha simplificada", e não barram a transição: a visita e os ambientes (2 → 3) e a data da apresentação formal (3 → 4).
  - Ao deixar de atender, a prospecção volta ao fluxo completo na etapa em que está (os requisitos voltam a contar).
- **Proposta (etapa 5, decisão 1A):**
  - prazo, que vem da estimativa rápida e se ajusta;
  - bolsistas previstos (inteiro, zero vale);
  - potencial de PI (Sim ou Não), com a cláusula acordada visível e obrigatória só com Sim;
  - parceiros de PD&I, a lista embutida `prospeccao_parceiro`: empresa pelo campo de relação, tipo do domínio `tipo_parceiro_pdi` e valor de repasse em dinheiro;
  - link do registro nos sistemas corporativos (URL `https`).
- **Aceite (etapa 6):**
  - a janela traz o aviso de status final;
  - campos:
    - valor final (dinheiro);
    - tipo da evidência (domínio `tipo_evidencia_aceite`, protegido: e-mail, ata);
    - evidência (texto curto: assunto e data do e-mail, número da ata ou link, nunca o documento, RN-51);
    - data da decisão (hoje, não futura);
    - lições aprendidas (opcionais).
  - Confirmar grava e muda para Aceita de uma vez.

### `com_prometheus_prospeccoes`: encerramento, contrato e handoff

- **Encerramento (RN-21, decisão 3A):**
  - a janela tem a causa principal (domínio `motivo_nao_conversao`), a data da decisão (hoje, editável, não futura) e as lições aprendidas (opcionais);
  - os campos são da prospecção (C30);
  - quem registrou e quando ficam na auditoria e no histórico de status.
- **Contrato (seção da Aceita):**
  - data de assinatura (não futura) e número do contrato;
  - receita prevista por ano, a lista embutida `prospeccao_receita_ano`: ano civil (sem repetir) e valor em dinheiro;
  - a soma das receitas, ao vivo, comparada ao valor final;
  - os anos se sugerem pelo prazo a partir da assinatura.
  - A passagem à execução exige data de assinatura, valor por fonte (com a soma igual ao Valor) e receita por ano (RN-30). A delegação da execução pergunta isso ao serviço das Prospecções.
- **Handoff (RN-40, D-15):**
  - a janela lista os itens ativos do domínio `item_handoff` (menos o do responsável), com "Feito em", "Por" e Marcar ou Desmarcar;
  - Marcar pede a data (não futura) e uma observação curta (resumo ou link, nunca documento, RN-51). A marcação é a tabela `handoff_item`: item, data, observação, autor, instante e ativo;
  - Desmarcar inativa a marca, com o diálogo do motivo;
  - escrevem o Líder (nas suas), o PMO de PD&I e o Administrador. A ação nova `prometheus.handoff` vai no `access.xml`, concedida pelo pacote a esses grupos.
  - Item novo no domínio entra pendente nas Aceitas sem handoff concluído. Item inativado deixa de contar.
- **Handoff concluído:**
  - calculado: execução aceita, contrato e receitas completos e todos os itens ativos marcados;
  - sem status novo;
  - a ficha mostra "Handoff concluído em <data da última marca>".

### `com_prometheus_prospeccoes`: aviso do ticket médio (RN-11, RF-TEC-003, decisão 6A)

- Modelo novo do `com_mails` (`com_prometheus_prospeccoes.ticket`), nos três idiomas, gravado pelo `TemplateModel` do núcleo como os da Delegação (AGENTS.md, seção 15).
  - Variáveis: código e nome da prospecção, empresa, Líder, faixa, ticket e link da ficha.
  - Vai a cada usuário ativo do grupo Coordenação, no idioma da administração de cada um.
- Sai depois da gravação confirmada, quando a faixa máxima na moeda base passa do ticket vigente na data e é diferente da última avisada. A prospecção guarda a última faixa avisada.
- Falha no envio vai ao log e não desfaz a gravação. A mensagem da tela diz que o aviso não saiu.

### `com_prometheus_delegacao`: execução (RN-35, RF-DEL-007, decisão 4A)

- **Tipo da delegação:** `conducao` ou `execucao`, do código e protegido. O índice único de delegação aberta passa a ser por prospecção e tipo.
- **Delegar a execução:**
  - aparece na Aceita, para quem tem `prometheus.delegar`, e só quando a passagem à execução está completa. Fora disso, o botão não aparece, e a URL direta recusa com a mensagem da RN-30;
  - a tela é a da condução;
  - a sugestão é o Líder primeiro, se apto a executar e abaixo de `execucao.limite_por_responsavel` (semente 5), e depois a fila da área;
  - a carga mostra a execução aceita mais a pendente (RN-35);
  - carga cheia ou escolha fora da sugestão exige justificativa; fila esgotada, a exceção da gestão, como na condução.
- **Aceitar a execução:** grava o responsável e a data da delegação da execução (C31) pelo serviço das Prospecções, dentro da transação do aceite (`onPrometheusRegistroMudou`).
- **Recusar e cancelar:** como na condução. A recusa devolve a delegação à Coordenação, que delega de novo.
- **Minhas delegações:** a lista ganha a coluna e o filtro Tipo (Condução, Execução).
- **E-mails:** os modelos da condução ganham a variável do tipo, sem modelo novo.
- **Carga de execução nas Filas por área (Colaboradores):** a coluna de execução, que os Colaboradores já pedem pelo evento `onPrometheusCargaDoColaborador`; a Delegação passa a responder com a execução aceita e a pendente.

### Sementes, permissões, menu e pacote

- **Domínios novos ou acertados:**

  | Domínio | Valores |
  | --- | --- |
  | `modelo_contratacao` | protegidos: `a_definir`, `contratacao_direta`, `embrapii` |
  | `fonte_receita` | todos protegidos: `industria_mercado`, `programas_de_financiamento`, `sistema_industria` |
  | `motivo_nao_conversao` | os dez da versão congelada, com `fora_de_perfil` e `outro` protegidos |
  | `tipo_evidencia_aceite` | protegidos: `email`, `ata` |
  | `tipo_parceiro_pdi` | `isi_de_outro_dr`, `outra_instituicao` |
  | `item_handoff` | os sete do D-15, `responsavel_delegado` protegido |

  Os valores e a ordem saem de `src/base/dominios/sementes.ts` da versão congelada.
- **Parâmetros novos (com vigência):**

  | Parâmetro | Semente |
  | --- | --- |
  | `prospeccao.ticket_medio_referencia` | dinheiro, R$ 400.000,00 |
  | `proposta.valor_minimo_sem_justificativa` | R$ 200.000,00, se ainda não existir |
  | `trilha_simplificada.valor_maximo` | R$ 200.000,00 |
  | `trilha_simplificada.prazo_maximo_meses` | 6 |
  | `execucao.limite_por_responsavel` | 5 (já semeado pelos Colaboradores na entrega 2; a Delegação passa a usá-lo) |
- **Requisitos das transições:**
  - os da tabela acima, com o grupo de dispensa de cada um (Coordenação, como na 3a) e a marca "dispensável pela trilha" onde couber;
  - a marca é uma coluna nova do requisito nas Regras, mostrada na lista de requisitos.
- **Atualização sobre o 1.2.1:** o workflow, os domínios, os parâmetros, os requisitos, a ACL nova e o modelo de e-mail já instalados se acertam por métodos explícitos e idempotentes dos serviços donos, chamados pelo script do componente. A semente não refaz o que gravou (AGENTS.md, seção 15).
- **Pacote 1.3.0:** instalação na AL_XAVIER sobre o 1.2.1, com cópia antes e comparação do núcleo depois.

## Regras de negócio

As regras do catálogo que esta rodada implementa ou muda. Os textos de `docs/requisitos/` já estão atualizados.

- **Mudam pela decisão:**
  - RN-11 e RF-TEC-003: e-mail à Coordenação, com o ticket por parâmetro até a entrega 6 (6A);
  - RN-21 e RF-ENC-001: janela de encerramento, também na Triagem e na Apresentação (3A);
  - RN-35 e RF-DEL-007: limite por parâmetro e Líder sugerido primeiro (4A);
  - RN-40: primeiro item automático pela delegação aceita (escolha do agente);
  - RN-67: dispensas da trilha no quadro (8A);
  - RN-76 e RF-PRO-009: Valor calculado (2A);
  - RF-PRO-014: quadro da Aceita (5C);
  - RF-ENC-004: adiado para a entrega 6 (7A).
- **Implementadas como estão:**
  - RN-12 (justificativa abaixo do mínimo), RN-28 (contratação definida e soma das fontes) e RN-30 (passagem à execução);
  - RN-62 e RN-65 (estimativa rápida e apresentação formal);
  - RN-72 (status final travado) e RN-77 (evidência do aceite);
  - RN-25 (a empresa nova vira cliente na Aceita: o ouvinte da 3a já responde);
  - RN-51 (nada de documento em campo).
- **PEN-215:** resolvida pela opção (b), escolha do agente.

## Mockups

`docs/especificacoes/mockups/2026-12-14-entrada-3b.html`: 22 telas e 17 janelas, no computador e no celular, claro e escuro, cada uma com a nota do comportamento. É a cópia do artefato <https://claude.ai/artifact/9itzwTfj5FcNnkbwNnB2BF>, aprovado pelo Bruno em 14/12/2026.

## Critérios de aceite

- [ ] `RN-76`: quando o Líder grava a faixa de R$ 380.000,00 a R$ 520.000,00, então o Valor mostra R$ 450.000,00, só leitura, e a janela do Valor mostra a conta.
- [ ] `RN-12`: quando o Valor fica abaixo de `proposta.valor_minimo_sem_justificativa`, então a saída da etapa 3 exige a justificativa estratégica; acima, a linha aparece como "Não se aplica".
- [ ] `RN-11`: quando a faixa máxima gravada passa do ticket médio, então a ficha mostra o aviso e cada pessoa ativa da Coordenação recebe um e-mail; regravar a mesma faixa não manda de novo; com o envio falhando, a gravação fica e a mensagem diz que o aviso não saiu.
- [ ] `RN-28`: quando a contratação está em "A definir" ou a soma das fontes difere do Valor em um centavo, então a saída da etapa 4 é recusada com a pendência e "→ Ir".
- [ ] `RN-67`: quando a prospecção tem Valor e faixa abaixo de R$ 200.000,00, contratação direta, sem PI e prazo de até 6 meses, então o selo "Simplificada" aparece, a data da apresentação formal fica "Dispensado pela trilha simplificada" e a etapa 3 sai sem ela; ao mudar o prazo para 8 meses, o selo some e a data volta a ser cobrada.
- [ ] `RN-71`: quando o potencial de PI é Sim, então a cláusula aparece e é obrigatória para sair da etapa 5; com Não, ela some.
- [ ] `RN-77`: quando alguém clica em Aceita sem a evidência, então a janela recusa no alto, com "→ Ir", e o status não muda; com tudo, Confirmar grava e muda para Aceita numa transação só.
- [ ] `RN-21`: quando alguém clica em Recusada, Desistência ou Não aderente (em qualquer etapa, inclusive Triagem e Apresentação), então a janela de encerramento pede a causa; sem causa, nada muda; com causa, a ficha vira só leitura e o cabeçalho mostra a causa.
- [ ] `RN-21` (PEN-215): quando a Coordenação grava "Fora do perfil" na Triagem, então a mesma janela pede a causa, que vem sugerida como "Fora de perfil", e a prospecção vai para Não aderente com a causa gravada.
- [ ] `RN-72`: quando a prospecção está Aceita, então só o Contrato, o handoff, a delegação da execução, o Histórico e as Observações se editam, também pela URL direta.
- [ ] `RN-30`: quando falta a data de assinatura, a receita por ano ou a soma das fontes, então "Delegar a execução" não aparece e a URL direta recusa com a mensagem da regra.
- [ ] `RN-35`: quando o Líder já tem 5 execuções (aceitas e pendentes), então a sugestão começa pela fila da área, e escolher o Líder exige a justificativa de carga cheia.
- [ ] `RF-DEL-007`: quando o designado aceita a execução, então o responsável e a data da delegação da execução aparecem na ficha e a linha do quadro fica feita.
- [ ] `RN-40`: quando todos os itens ativos do handoff estão marcados, a execução foi aceita e o contrato está completo, então o quadro vira "Handoff concluído" e a prospecção sai das listas de trabalho; desmarcar um item, com motivo, a devolve.
- [ ] `RN-51`: quando o handoff ou a evidência recebem texto, então o campo é curto (resumo ou link) e nenhum anexo é aceito.
- [ ] `RI-10`: quando qualquer tela da 3b é aberta a 360 px, então nenhuma rola na horizontal, inclusive as listas embutidas em cartão.
- [ ] `RR-03`: quando o pacote 1.3.0 é instalado na AL_XAVIER sobre o 1.2.1, então a comparação do núcleo não acha diferença, as transições novas aparecem no workflow já instalado e os dados da 3a ficam.
