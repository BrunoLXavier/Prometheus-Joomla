# Roteiro de verificação da rodada 3b da entrega 3 (pacote 1.3.0)

## 1. Objetivo

Conferir na AL_XAVIER se o pacote 1.3.0 faz o que a especificação da rodada 3b pede (`docs/especificacoes/2026-12-14-entrega-3b-entrada.md`, Critérios de aceite): as etapas 3 a 6 da prospecção (Solução técnica, Comercial, Proposta e aceite), o Valor calculado, a trilha simplificada, o aviso do ticket médio, o encerramento sem conversão, a Aceita com o contrato e o handoff e a delegação da execução. O roteiro parte dos dados que as verificações da 3a e do acabamento deixaram e não as repete.

Cada linha é um passo: faça a ação, compare com o esperado e marque **Passou** ou **Falhou**. O que falhar vira achado e correção. Só o que passar ganha teste automatizado, na tarefa 3.28.

A seção 4 traz o que o agente já conferiu sozinho. A seção 5 traz as perguntas desta rodada: as pendências abertas e as escolhas do agente que você confirma ou corrige. A seção 6 lista os desvios conhecidos, para você não marcá-los como falha à toa. A seção 7 lista o que ainda não é cobrado.

## 2. Antes de começar

### 2.1 Endereços

| O quê | Endereço |
| --- | --- |
| Administração | <http://localhost:8080/administrator/> |
| Caixa de e-mails de teste (Mailpit) | <http://localhost:8026/> |

Use o Chrome ou o Edge. Para ter duas pessoas ao mesmo tempo, abra um segundo navegador ou uma janela anônima. Para o celular, use as ferramentas do desenvolvedor (F12, modo dispositivo, largura 360). Antes de começar, apague as mensagens antigas do Mailpit, para contar só as desta rodada.

### 2.2 Contas de teste

As que já existem na AL_XAVIER, com a senha que você digitou nelas (seção 2.2 de `entrega-3a.md`). Nenhuma conta nova.

| Conta | Nome | Grupo | Uso nesta rodada |
| --- | --- | --- | --- |
| `admin.teste@exemplo.invalid` | Administrador Fictício | Administrador do sistema | parâmetros, colaboradores, Configuração Global |
| `coord.teste@exemplo.invalid` | Coordenação Fictícia | Coordenação | exceções, decisão da Triagem, delegação da execução, e-mail do ticket |
| `leitor.teste@exemplo.invalid` | Leitor Fictício | Leitor | consulta |
| `lider1.teste@exemplo.invalid` | Líder Fictício Um | Líder Responsável | Líder das prospecções desta rodada e responsável pela execução |
| `lider2.teste@exemplo.invalid` | Líder Fictício Dois | Líder Responsável | Líder de outra prospecção (não marca o handoff da P-1) |
| `empresa.teste@exemplo.invalid` | Empresa Fictícia | Empresa / Parceiro convidado | não entra na administração |
| `pmo.teste@exemplo.invalid` | PMO Fictício | PMO de PDI | handoff |
| `semprosp.teste@exemplo.invalid` | Conta sem acesso às Prospecções | grupo próprio (passo M-05 do acabamento) | não abre a ficha |

### 2.3 Dados fictícios (preparar antes dos passos)

Os dados das verificações anteriores ficam como estão: empresas ABI e GDT, o contrato `CA-2025-07`, os contatos e as prospecções da 3a e do acabamento.

Como `admin.teste`:

1. Prometheus › Cadastros › Colaboradores: abra o de `lider1.teste` e marque **Apto a executar projetos**; faça o mesmo com o de `lider2.teste`. Assim os dois entram na fila de execução das suas áreas.
2. Prometheus › Regras › Parâmetros: confira que existem `prospeccao.ticket_medio_referencia` (R$ 400.000,00), `proposta.valor_minimo_sem_justificativa` (R$ 200.000,00), `trilha_simplificada.valor_maximo` (R$ 200.000,00), `trilha_simplificada.prazo_maximo_meses` (6) e `execucao.limite_por_responsavel` (5). Não mude nada agora.

Como `lider1.teste`, em Entrada › Registrar demanda, registre **sete** demandas: porta 1, data de hoje, empresa ABI, descrição "Demanda fictícia da verificação da 3b". Cada uma vira uma prospecção em Triagem, com `lider1.teste` como Líder. Anote o código de cada uma (ABI-NNN/2026) com o apelido abaixo.

Como `coord.teste`, leve cada uma ao status da tabela pelo botão **Mudar como exceção** do quadro, com o motivo "Preparação da verificação da 3b (fictício)":

| Apelido | Status depois da preparação | Para que serve |
| --- | --- | --- |
| **P-1** | Demanda(s) identificada(s) | o caminho completo, da etapa 3 à Aceita, com o contrato, a execução e o handoff |
| **P-2** | Demanda(s) identificada(s) | a trilha simplificada e a justificativa estratégica |
| **P-3** | Definir fomento | encerramento por Desistência e o Cancelar da janela |
| **P-4** | Proposta em elaboração | exceção da Coordenação para Recusada |
| **P-5** | Em avaliação | encerramento por Recusada |
| **P-6** | Apresentação | encerramento por Desistência na Apresentação |
| **P-7** | Triagem (não mude) | decisão da Coordenação "Fora do perfil" com a causa |

Valores e textos: tudo em reais (moeda base). Textos livres: frases curtas como "Teste fictício de verificação". Nenhum documento, CPF ou dado pessoal real em nenhum campo.

### 2.4 Menu

Igual ao da 3a e do acabamento. Nada de menu novo: as telas novas são seções e janelas da ficha da prospecção e o botão "Delegar a execução" na barra da ficha da Aceita.

## 3. Passos

### 3.1 Atualização

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| U-01 (`RR-03`) | Sistema › Gerenciar › Extensões, filtre por "prometheus". | Pacote Prometheus 1.3.0; Prospecções 1.4.0, Regras 1.4.0, Delegação 1.1.0, biblioteca 1.2.2, Configuração 1.3.2, Auditoria 1.2.2, Empresas 1.3.2, Demandas 1.2.2, plugin de fluxo de trabalho do Prometheus 1.1.2, template da administração 1.1.2; as outras como no 1.2.1. Tudo ativo. | |
| U-02 (`RR-03`) | Sistema › Fluxos de trabalho › Prospecção › Transições. Depois abra a lista de Prospecções com o filtro Situação em "Todas". | As transições da 3a continuam; entraram as novas: "Mudar para Definir fomento", "Mudar para Proposta em elaboração", "Mudar para Em avaliação", "Registrar o aceite", "Registrar a recusa" (das etapas 3 e 6) e "Registrar desistência" (das etapas 3 a 6). As prospecções da 3a e do acabamento estão no mesmo status de antes, com o mesmo Líder e o mesmo Histórico. | |
| U-03 (`RR-03`) | Prometheus › Regras › Requisitos da transição. Ordene pela coluna "Dispensável pela trilha". | A coluna nova existe, com o ⓘ. Os requisitos da 3a continuam; entraram os das etapas 3 a 6 e os do encerramento (causa principal e data da decisão). Só "Visita e ambientes" e "Data da apresentação formal" estão marcados como dispensáveis pela trilha. | |
| U-04 (`RD-19`) | Prometheus › Configuração › Domínios. | Domínios novos: Modelo de contratação, Fonte de receita, Causa principal da não conversão, Tipo da evidência do aceite, Tipo do parceiro de PD&I e Item do handoff. Têm cadeado: "A definir", "Contratação direta" e "EMBRAPII"; as três fontes; "Fora de perfil" e "Outro"; "E-mail" e "Ata"; "Responsável pela execução delegado". | |

### 3.2 Solução técnica, Valor e aviso do ticket (etapa 3)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| V-01 (`RN-76`) | Como `lider1.teste`, na P-1: no quadro, "Preencher" da Estimativa rápida. Faixa mínima R$ 380.000,00, faixa máxima R$ 520.000,00, prazo 10 meses, data da apresentação formal de hoje. Olhe o Valor antes de salvar; salve. No cabeçalho da ficha, clique no Valor. | Ao digitar, o Valor mostra R$ 450.000,00, só leitura. Depois de salvar, o cabeçalho mostra "Valor da prospecção R$ 450.000,00"; a janela "Valor da prospecção" mostra a origem ("Ponto médio da estimativa rápida"), as duas faixas e a conta "(R$ 380.000,00 + R$ 520.000,00) ÷ 2". | |
| V-02 (`RN-11`) | No mesmo passo V-01: repare no aviso da janela ao digitar a faixa máxima. Depois de salvar, abra o Mailpit. | Ao digitar uma faixa máxima acima de R$ 400.000,00, a janela avisa que a Coordenação vai receber um e-mail; abaixo, o aviso some. Depois de salvar, a ficha mostra que a faixa passa do ticket e que a Coordenação foi avisada em <data> às <hora>. No Mailpit, um e-mail "ABI-NNN/2026: estimativa acima do ticket médio" para cada conta ativa do grupo Coordenação (pelo menos `coord.teste`), com a faixa, o ticket e o link da ficha. O Histórico da P-1 tem a linha "Sistema · Aviso por e-mail". | |
| V-03 (`RN-11`) | Abra a Solução técnica de novo e salve sem mudar nada. Depois mude a faixa máxima para R$ 530.000,00 e salve. | Regravar a mesma faixa não manda e-mail novo. A faixa nova manda um e-mail novo à Coordenação. | |
| V-04 (`RN-11`, falha no envio) | Como `admin.teste`: Sistema › Configuração global › Servidor › "Enviar e-mail" = Não. Como `lider1.teste`, mude a faixa máxima da P-1 para R$ 540.000,00 e salve. Depois volte "Enviar e-mail" = Sim. | A gravação fica (a faixa nova aparece na ficha, e o Valor da P-1 passa a R$ 460.000,00, o ponto médio de R$ 380.000,00 e R$ 540.000,00) e a mensagem diz que o aviso por e-mail à Coordenação não saiu e pede para avisá-la por outro meio. Nenhum e-mail chega. Com o e-mail ligado de novo, regravar R$ 540.000,00 não manda o e-mail (escolha do agente, seção 5, pergunta 6). | |
| V-05 (`RN-12`) | Na P-1, abra "Feitos" no quadro. Depois, na P-2: Solução técnica com faixa R$ 100.000,00 a R$ 150.000,00, prazo 5 meses, sem a data da apresentação formal; salve e olhe o quadro. | Na P-1 (Valor acima de R$ 200.000,00), a "Justificativa estratégica" aparece entre os feitos com "Não se aplica: o Valor não fica abaixo do mínimo". Na P-2 (Valor R$ 125.000,00), ela é uma pendência; nenhum e-mail sai (faixa abaixo do ticket). | |

### 3.3 Trilha simplificada

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| T-01 (`RN-67`) | Na P-2, abra "Dados da prospecção". Em Comercial, "Editar": Contratação "Contratação direta", sem fontes; salve. Em Proposta, "Editar": prazo 5, bolsistas 0, potencial de propriedade intelectual "Não", link `https://exemplo.invalid/registro/2`; salve. Olhe o cabeçalho e clique no selo da trilha. | O cabeçalho mostra o selo "Simplificada"; a janela "Trilha" mostra os quatro critérios (Valor e faixa máxima, modelo de contratação, propriedade intelectual e prazo), com o valor na prospecção, o limite e "Atende" em cada um. Antes de gravar a contratação e o potencial, a trilha era "Completa" ("Ainda sem dado"). | |
| T-02 (`RN-67`) | No quadro da P-2, procure a "Data da apresentação formal". Escreva a justificativa estratégica ("Preencher" na pendência). | A data aparece entre os feitos como "Dispensado pela trilha simplificada"; com a justificativa, o quadro fica pronto e "Mudar para Definir fomento" está liberado. **Não mude ainda.** | |
| T-03 (`RN-67`) | Na Solução técnica da P-2, mude o prazo para 8 meses e salve. Olhe o selo e o quadro. Depois volte o prazo a 5, salve e clique em "Mudar para Definir fomento". | Com 8 meses, o selo vira "Completa", a janela da trilha mostra o prazo como "Não atende" e a data da apresentação formal volta a ser pendência. Com 5 meses, volta a "Simplificada", e a mudança para Definir fomento acontece sem a data. | |
| T-04 (`RN-67`, `RN-76`) | Lista de Prospecções: colunas Valor e Trilha; ordene por Valor nos dois sentidos; filtre por Trilha "Simplificada" e pela Etapa. | A P-1 mostra R$ 460.000,00 e "Completa"; a P-2, R$ 125.000,00 e o selo "Simplificada". O Valor ordena como número; as sem faixa mostram "a calcular". O filtro Trilha e o filtro Etapa funcionam. | |

### 3.4 Comercial (etapa 4)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| C-01 | Na P-1 (justificativa "Não se aplica" e data formal preenchida), clique em "Mudar para Definir fomento". | A P-1 vai para Definir fomento; o quadro passa a "Para chegar a Proposta em elaboração", com Contratação, Papel de cada empresa e Valor por fonte de receita. | |
| C-02 (`RN-28`) | Em Comercial ("Preencher"): Contratação "A definir"; acrescente a fonte "Indústria/mercado" com R$ 459.999,99. Olhe a linha da soma antes de salvar; salve. Olhe o quadro. | Ao digitar, a soma diz "Faltam R$ 0,01". A seção grava. No quadro, "Contratação definida" e "Valor por fonte de receita" continuam pendentes e "Mudar para Proposta em elaboração" fica desabilitado. | |
| C-03 (`RN-28`) | Contratação "Contratação direta" e a fonte com R$ 460.000,00; salve. Se o "Papel de cada empresa" estiver pendente, "Preencher" e escolha o papel da ABI. Mude para Proposta em elaboração. | O quadro fica 3 de 3 e a mudança acontece. Uma fonte repetida na lista é recusada ao salvar. | |

### 3.5 Proposta (etapa 5)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| R-01 (`RN-71`) | Na P-1, Proposta: prazo 10, bolsistas 0, potencial de propriedade intelectual "Sim". Olhe o campo da cláusula; salve sem ela. Olhe o quadro. | Com "Sim", a cláusula acordada aparece; a seção grava, mas "Potencial de propriedade intelectual" continua pendente e "Mudar para Em avaliação" não fica liberado. | |
| R-02 (`RN-71`) | Escreva a cláusula; acrescente um parceiro de PD&I (empresa GDT, tipo "ISI de outro DR", repasse R$ 50.000,00); link `https://exemplo.invalid/registro/1`; salve. Depois troque o potencial para "Não" e veja a cláusula; volte para "Sim" com a cláusula e salve. Mude para Em avaliação. | Com "Não", a cláusula some (e não fica gravada se você salvar assim). Com "Sim" e a cláusula, os quatro itens ficam feitos e a P-1 vai para Em avaliação. O parceiro aparece na seção. | |

### 3.6 Aceite (etapa 6)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| A-01 (`RN-77`) | Na P-1, no quadro "Para chegar a Aceita", clique em "Aceita". Na janela, deixe a evidência vazia e clique em "Confirmar e mudar para Aceita". | A janela "Mudar ABI-NNN/2026 para Aceita?" traz o aviso de status final, o valor final sugerido (R$ 460.000,00, o Valor da prospecção) e a data de hoje. Sem a evidência, a barra no alto da janela diz o que falta ("Faltam: Tipo da evidência, Evidência do aceite"), com "→ Ir", e a janela não envia; o status não muda. Se faltasse um item do quadro (o valor por fonte, por exemplo), a recusa diria "O aceite não foi gravado." e, abaixo, o que falta, com "→ Ir". O quadro tem quatro itens: valor final, evidência, data da decisão e valor por fonte (seção 5, perguntas 2 e 9). | |
| A-02 (`RN-77`, `RN-51`) | Na janela: troque o valor final sugerido por R$ 540.000,00 (o K-03 confere as receitas contra ele), tipo "E-mail", evidência "E-mail fictício de hoje, assunto Aceite da proposta"; tente colar um texto de mais de 500 caracteres na evidência; procure um campo de anexo. Confirme. | A evidência aceita no máximo 500 caracteres e não há anexo. Confirmar grava e muda para Aceita de uma vez: mensagem "Aceite gravado: a prospecção mudou para Aceita", e o Histórico tem a mudança em nome de `lider1.teste`. | |

### 3.7 Encerramento sem conversão

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| E-01 (`RN-21`) | Como `lider1.teste`, na P-6 (Apresentação): "Registrar desistência". Na janela, tente confirmar sem a causa principal. Depois: causa "Sem retorno", data de hoje, lições "Teste fictício"; confirme. | A janela traz o aviso de status final e a data de hoje. Sem a causa, nada muda. Com a causa, a P-6 vai para Desistência, a ficha fica só para leitura, e o cabeçalho mostra "Causa principal Sem retorno" e "Decidida em". | |
| E-02 (`RN-21`) | Na P-6, clique em "Encerramento". | A janela só de leitura mostra o status, a causa, a data, as lições e "Registrado por" (Líder Fictício Um, com data e hora). Nenhuma seção tem Editar, menos as Observações. | |
| E-03 (`RN-21`) | Na P-3 (Definir fomento): "Registrar desistência", escolha uma causa e clique em Cancelar. Depois repita e confirme com a causa "Mudança de prioridade da empresa". | Cancelar não grava nada: a P-3 continua em Definir fomento, sem causa. Confirmando, vai para Desistência com a causa. | |
| E-04 (`RN-21`) | Na P-5 (Em avaliação): "Registrar a recusa", causa "Preço/orçamento"; confirme. | A P-5 vai para Recusada, com a causa no cabeçalho. | |
| E-05 (`RN-21`, exceção) | Como `coord.teste`, na P-4 (Proposta em elaboração): "Mudar como exceção" para Recusada, com o motivo, sem a causa. Depois com a causa "Escopo/solução técnica". | Ao escolher Recusada, a causa principal, a data da decisão e as lições aparecem, e a causa e a data vêm marcadas como obrigatórias (com outro status, somem e deixam de ser); sem a causa, a janela não envia e aponta o campo. Com a causa, a P-4 vai para Recusada, com a causa gravada. | |
| E-06 (`RN-21`, PEN-215) | Como `coord.teste`, na P-7 (Triagem): seção Triagem, decisão "Fora do perfil". Olhe os campos que aparecem; salve. Repare também, sem salvar, no que muda com "Encaminhar ou coexecutar". | Com "Fora do perfil", aparecem a causa principal, já com "Fora de perfil", a data de hoje e as lições; o botão passa a "Salvar e encerrar como Não aderente". Com "Encaminhar ou coexecutar", a causa sugerida é "Outro" (seção 5, pergunta 5). Ao salvar, a P-7 vai para Não aderente com a causa "Fora de perfil" no cabeçalho. | |
| E-07 (escolha do agente) | Como `leitor.teste`, abra a P-1 (Em avaliação, antes do aceite, ou outra em andamento). | O leitor não vê os botões das saídas para status final (Aceita, Registrar a recusa, Registrar desistência): eles só aparecem para quem edita a prospecção (seção 5, pergunta 10). | |

As prospecções encerradas antes da atualização mostram a causa principal como "Não registrada: encerrada antes da versão 1.3.0" (no cabeçalho e na janela Encerramento) e "Decidida em —": a causa e a data não existiam.

### 3.8 Aceita: trava, contrato, execução e handoff

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| K-01 (`RN-72`) | Como `lider1.teste`, abra a P-1 (Aceita) e "Dados da prospecção". Depois abra pela URL direta `index.php?option=com_prometheus_prospeccoes&task=prospeccao.edit&layout=secao&secao=comercial&tmpl=component&id=<número da P-1>` (o número está na URL da ficha). | A ficha avisa "Prospecção Aceita: os dados das etapas anteriores ficam travados…". Em Dados da prospecção, só Contrato e Observações têm Editar. A URL direta é recusada com a mesma mensagem; nada é gravado. O Histórico continua abrindo. | |
| K-02 (`RN-30`) | Ainda sem o contrato: olhe a barra da ficha da P-1. Como `coord.teste`, abra `index.php?option=com_prometheus_delegacao&view=delegar&tipo=execucao&prospeccao=<número da P-1>`. | A barra não tem "Delegar a execução" (tem "Handoff"). A URL direta volta à ficha com "A passagem à execução ainda não está completa: faltam a data de assinatura, o valor por fonte ou a receita por ano." | |
| K-03 (`RN-30`) | Como `lider1.teste`, no quadro "Para concluir a passagem à execução", "Preencher" do contrato: data de assinatura de hoje e número `CT-2026-0001`. Veja os anos sugeridos; ponha valores que somem R$ 539.999,99; salve. Depois acerte para somar R$ 540.000,00 e salve. | Os anos vêm sugeridos pelo prazo (10 meses) a partir da assinatura. A soma diz "Faltam R$ 0,01" e grava, mas a receita por ano continua pendente no quadro. Com a soma igual ao valor final, contrato e receitas ficam feitos e a barra passa a ter "Delegar a execução". | |
| K-04 (`RN-35`, `RF-DEL-007`) | Como `coord.teste`: "Delegar a execução". Olhe a ordem da lista e a carga; clique em "Designar" na linha de `lider1.teste` (Líder). Abra o Mailpit e a ficha. | Título "Delegar a execução: ABI-NNN/2026". O Líder vem primeiro, com o selo "Líder desta prospecção" e "Sugerido", carga "0 de 5"; depois vem a fila de execução da área. O e-mail a `lider1.teste` diz que a execução foi delegada. No quadro, "Responsável pela execução" mostra "Delegada a Líder Fictício Um em <data>; aguarda o aceite" com "Ver a delegação", e o cabeçalho, "Execução … Aguarda o aceite". | |
| K-05 (`RF-DEL-007`) | Como `lider1.teste`: Minhas delegações. Filtre por Tipo. Recuse com o motivo "Teste fictício". Como `coord.teste`, delegue de novo a `lider1.teste`; como `lider1.teste`, aceite. | A coluna "O quê" diz "Execução"; o filtro Tipo tem Condução e Execução. A recusa manda e-mail à Coordenação ("recusou a execução…") e a ficha volta a oferecer "Delegar a execução". Depois do aceite: mensagem "Delegação aceita: você é o responsável pela execução da prospecção"; o cabeçalho mostra o responsável pela execução e a linha "Responsável pela execução" do quadro fica feita, com a data. | |
| K-06 (`RN-35`) | Como `admin.teste`, em Regras › Parâmetros, crie uma vigência de hoje para `execucao.limite_por_responsavel` = 1. Como `coord.teste`, abra "Delegar a execução" da P-1 de novo, clique em "Designar" na linha do Líder sem justificativa. Clique em Cancelar sem delegar. No fim, volte o limite a 5. | O Líder (que agora tem 1 execução) aparece com "1 de 1", "Cheia" e "Exige justificativa", e o "Sugerido" passa ao próximo da fila de execução (`lider2.teste`, se for da área). Sem a justificativa, a designação é recusada com "→ Ir". Não conclua a delegação (seção 5, pergunta 4). Em Colaboradores › Filas por área, na fila de execução, a carga de `lider1.teste` conta a execução. | |
| K-07 (`RN-40`, `RN-51`) | Como `pmo.teste`, na P-1: botão "Handoff" da barra. Marque um item com data futura; depois marque os seis com a data de hoje e uma observação curta (por exemplo, "E-mail ao Financeiro de hoje"). Procure um campo de anexo. | A data futura é recusada e a observação volta. A janela lista os seis itens (o responsável pela execução conta sozinho), com "Feito em" e "Por". Não há anexo; a observação aceita no máximo 2.000 caracteres. Com tudo marcado, o quadro vira "Handoff concluído em <data>", com a borda verde. | |
| K-08 (`RN-40`) | Na lista de Prospecções, filtro padrão (Situação "Em andamento") e depois "Encerradas". Volte ao Handoff, desmarque um item com o motivo "Teste fictício", e olhe a lista e o quadro. | Com o handoff concluído, a P-1 sai de "Em andamento" e aparece em "Encerradas". Desmarcar pede o motivo; o item volta a pendente, o quadro volta a "Para concluir a passagem à execução" e a P-1 volta a "Em andamento". Marque o item de novo ao fim. | |
| K-09 | Como `coord.teste` e como `lider2.teste`, abra o Handoff da P-1. | Os dois veem os itens, mas sem "Marcar" nem "Desmarcar" (só o Líder da prospecção, o PMO de PD&I e o Administrador marcam). | |

### 3.9 Permissões e celular

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| P-01 | Como `leitor.teste`: a P-1 (Aceita) e a P-6 (Desistência), com as janelas Valor, Trilha, Encerramento e Handoff. | Consulta tudo; não vê Editar, Confirmar, Marcar, Delegar a execução nem os botões das saídas. | |
| P-02 | Como `semprosp.teste`, abra a ficha da P-1 pela URL. Entre como `empresa.teste`. | A conta sem acesso às Prospecções é recusada. A empresa não entra na administração. | |
| M-01 (`RI-10`) | A 360 px, no claro e no escuro: a ficha da P-1 na Aceita e com o handoff concluído; as seções Solução técnica, Comercial (com duas fontes), Proposta (com o parceiro) e Contrato (com três anos); as janelas do aceite, do encerramento, Valor, Trilha, Encerramento e Handoff; Delegar a execução; a lista de Prospecções. | Nenhuma tela rola na horizontal; as listas embutidas (fontes, parceiros, receitas) viram cartões; os botões da barra vão para o menu do Atum. | |

## 4. Conferido pelo agente

| Critério | Como foi conferido |
| --- | --- |
| Tarefas 3.20 a 3.26 (Joomla descartável) | Cada tarefa foi conferida num Joomla 6.2.2 descartável (MariaDB 11.8, Mailpit ou SMTP falso, pt-BR por cópia do en-GB), atualizado do 1.2.1 para o código da tarefa, com Playwright a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal nem chave crua; relatórios em `.superpowers/sdd/2026-12-14-entrega-3b-entrada/task-3.2*-report.md`. 3.20: transições criadas no workflow já instalado, sem mexer nas prospecções; a semente roda duas vezes sem repetir nada, e a transição que o Administrador excluir não volta. 3.21: faixa de R$ 380.000,00 a R$ 520.000,00 dá R$ 450.000,00 ao digitar, no banco e no cabeçalho; justificativa abaixo do mínimo; trilha com prazo 5 e 8; dólar com a PTAX de um servidor falso. 3.22: e-mail uma vez por faixa, SMTP recusando e e-mail desligado (a gravação fica, a mensagem avisa), e-mail no idioma de quem recebe; soma das fontes com "Faltam R$ 0,01" e recusa da etapa 4 com a soma e o Valor. 3.23: cláusula com PI Sim; aceite sem evidência recusado, com tudo grava e muda de uma vez; empresa nova pela Aceita. 3.24: as cinco saídas pelo quadro, Cancelar, Triagem com a causa sugerida, exceção com a causa, POST forjado na encerrada. 3.25: contrato com os anos sugeridos e a soma, handoff (marcar, data futura, desmarcar, item novo do domínio entra pendente, Líder de outra prospecção recebe 403), trava da Aceita por URL e por POST forjado, handoff concluído fora de "Em andamento". 3.26: botão só com a passagem completa, URL direta recusada, Líder primeiro, Líder cheio com o limite em 1, dois cliques em paralelo criam uma só delegação, recusa e aceite com e-mails, condução da 3a igual. |
| `RR-03`, atualização 1.2.1 → 1.3.0 (Joomla descartável novo, 16/12/2026) | Pacote 1.2.1 montado do `ba3d8ac` (SHA-256 `162d88bfbc3c53c733b2f67d442060d49075266aeec692365b819b37fa58f39e`, o instalado na AL_XAVIER); empresas, contratos, contatos, colaboradores e seis demandas pela tela, levadas pela exceção da Coordenação a Triagem, Apresentação, Demanda(s) identificada(s), Proposta em elaboração, Em avaliação e Desistência. Atualização para o 1.3.0 pela CLI: "Extension installed successfully", versões como no passo U-01. Foto do banco antes e depois (`mariadb-dump` por tabela, comparada por `comm`): nenhuma linha de negócio sumiu nem mudou de valor; as associações do workflow, o histórico de status, a auditoria, as delegações, as empresas, os contatos e os colaboradores ficaram iguais. Mudou só o que deve: as versões e o `#__schemas`; os itens do menu de componentes e a biblioteca reinstalada (o Joomla os refaz); 10 transições novas no workflow e os 10 ativos delas, com o deslocamento do conjunto aninhado; a ação `prometheus.handoff` concedida ao Líder, ao PMO e ao Administrador do Prometheus no ativo das Prospecções; 6 domínios e 44 valores (os 43 dos domínios novos e "Execução" no tipo de delegação); 4 parâmetros com vigência; 39 requisitos novos e a coluna `dispensavel_pela_trilha` (0) nos 12 antigos; o modelo de e-mail do ticket e as marcas `{TIPO}` nos quatro modelos da Delegação; as marcas de semeado; o índice da delegação aberta passou a `(aberta_de, tipo)`; 31 colunas novas, nulas, na prospecção; 4 tabelas novas e vazias (fontes, parceiros, receitas e handoff). Instalar o 1.3.0 de novo por cima: as contagens de todas as tabelas ficam iguais. |
| Passeio pelo roteiro no descartável (16/12/2026) | Depois da atualização: as fichas de cada etapa abrem com o quadro certo ("Para chegar a Definir fomento", "… a Aceita" com 4 itens), as seções Solução técnica, Comercial, Proposta, aceite, encerramento e Contrato abrem pela URL; Solução técnica de R$ 380.000,00 a R$ 520.000,00 dá R$ 450.000,00 ao digitar, avisa o ticket e manda um e-mail à Coordenação, e a ficha mostra a data do aviso; a "Justificativa estratégica" aparece como "Não se aplica: o Valor não fica abaixo do mínimo"; o aceite sem fontes é recusado pela reconferência (PEN-217) e, com a fonte, grava e muda para Aceita; a Aceita mostra o quadro "Para concluir a passagem à execução" (10 itens), recusa a Solução técnica pela URL, sugere os anos 2026 a 2028 para 18 meses, e só depois do contrato oferece "Delegar a execução"; a URL direta da delegação da execução numa prospecção fora da Aceita volta à ficha com a mensagem da passagem; a encerrada na 3a mostra a causa como "Não registrada: encerrada antes da versão 1.3.0". Ficha e lista a 360 px sem rolagem horizontal. |
| Correções da revisão final (Joomla descartável novo, 16/12/2026) | 1.2.1 → 1.3.0 de novo, com a mesma foto do banco (só o que deve mudou). Barra da Solução técnica com as faixas vazias: "Faltam: Faixa mínima, Faixa máxima, Prazo (meses)". Caminho da P-1 com 380.000,00 a 540.000,00: Valor R$ 460.000,00 ao digitar; fonte de 459.999,99 deixa o quadro pendente e o botão desabilitado (a recusa forjada diz "a soma (R$ 459.999,99) é menor que o Valor (R$ 460.000,00)"); fonte de 460.000,00 e o papel liberam a Proposta; a Proposta sem parceiro grava (defeito achado aqui e corrigido: a seção com zero linhas era recusada); Em avaliação; aceite sem evidência barrado na janela; valor final sugerido R$ 460.000,00; com R$ 540.000,00 grava e muda para Aceita. Aceite com pendência do quadro: "O aceite não foi gravado. O status não mudou: falta cumprir…", sem repetir. Janela da exceção: causa e data obrigatórias só com Recusada, Desistência ou Não aderente, e a janela não envia sem a causa. Encerrada na 1.2.1: "Não registrada: encerrada antes da versão 1.3.0" no cabeçalho e na janela Encerramento. 360 px sem rolagem horizontal. |
| Checks do repositório (commit do pacote) | `php -l`, phpcs, PHPStan, Deptrac (0 violações, 0 sem cobertura), PHPMD, `verificar-*` (núcleo intocado, linhas, idiomas, telas, manifestos, atualizações SQL), `composer audit`, `montar-pacote.sh 1.3.0`, testes de unidade e de integração (atualização a partir do 1.2.0) verdes. Pacote 1.3.0: SHA-256 `d2fc492b165332df9999df0497041e0f2e20eee8533dcec60081ba9dfef7f1fd`, o mesmo em duas montagens. |

### Instalação na AL_XAVIER (preenchido pelo agente)

| Item | Resultado |
| --- | --- |
| Commit instalado e SHA-256 do pacote 1.3.0 | `main` em `b9611e2` (PR 84); pacote montado no contêiner `joomla:6.2-php8.4-apache`, SHA-256 `d2fc492b165332df9999df0497041e0f2e20eee8533dcec60081ba9dfef7f1fd`, igual ao do repositório na primeira montagem (16/12/2026). |
| Cópia antes (banco e arquivos) | `C:\Projetos\Prometheus-Joomla-copias\2026-12-16_0531`: `bd.sql` (termina em "-- Dump completed"), `site.tgz` (lido de volta sem erro), `foto-antes.tgz`, `foto-depois.tgz` e `saida-instalacao.txt`. |
| Atualização pela CLI (saída) | "[OK] Extension installed successfully.", sem avisos; como www-data com `umask 022`, depois do `chown` do zip. |
| Comparação do núcleo com o Joomla oficial | Joomla 6.2.0, soma oficial conferida: alterados 0, faltando 0, sobrando 0 ("núcleo intocado"); as 34 pastas de extensão ignoradas são as mesmas de antes. |
| Versões das extensões depois | Pacote 1.3.0; Prospecções 1.4.0, Regras 1.4.0, Delegação 1.1.0, biblioteca 1.2.2 (reinstalada, id 285 → 286), Configuração 1.3.2, Auditoria 1.2.2, Empresas 1.3.2, Demandas 1.2.2, `plg_workflow_prometheus` 1.1.2, `tpl_prometheus_admin` 1.1.2; as outras sem mudança. Todas ligadas. |
| Foto do banco antes e depois (o que mudou) | Por tabela, com `comm`: versões em `#__extensions` (11 linhas) e `#__schemas` (7); os 10 itens do menu de componentes recriados (ids 150–159); +10 transições e +10 ativos (outros 4 ativos só com `lft`/`rgt`); `prometheus.handoff` no ativo das Prospecções para os grupos 11, 15 e 22; +6 domínios e +44 valores; +4 parâmetros e +4 vigências; requisitos 12 → 51, com `dispensavel_pela_trilha` (os 12 antigos iguais, com 0); modelo do e-mail do ticket e as marcas `{TIPO}` nos 4 modelos da Delegação; marcas de semeado (+111 nas Prospecções, +1 na Delegação); índice da delegação aberta `(aberta_de, tipo)`; 31 colunas novas nulas na prospecção; 4 tabelas novas vazias. Nenhuma tabela sumiu; nenhuma outra linha mudou. |
| Transições novas no workflow e prospecções da 3a no mesmo status | Workflow das Prospecções: 14 → 24 transições. A AL_XAVIER não tinha prospecção nenhuma antes nem depois (os dados da preparação se criam no passo de preparação deste roteiro). |
| Site e administração respondem; log sem erro | `/` e `/administrator/` respondem 200; o log do contêiner desde a instalação não tem erro; os logs do Joomla não mudaram. |

## 5. Para você responder

Responda no formato "1A 2B…". Nenhuma pergunta impede o roteiro. As letras A são o que o sistema faz hoje.

### Pendências abertas nesta rodada

1. **Parceiro e empresa nova (PEN-216).** (a) Qualquer empresa ativa pode ser parceira de PD&I, uma vez por prospecção, inclusive a empresa principal ou uma vinculada. (b) A "empresa nova" (RN-25) conta as prospecções Aceitas da raiz pela data da decisão do aceite e só pela empresa principal; a versão congelada usava a data de entrada em Aceita no histórico.
   - **A)** Manter os dois como estão. Pró: nada muda. Contra: a principal como parceira passa sem aviso.
   - **B)** Recusar a principal e as vinculadas como parceiras; manter a regra da empresa nova. Pró: evita parceiro sem sentido. Contra: ~30 linhas e uma recusa nova.
   - **C)** Manter os parceiros; contar a empresa nova pela data de entrada em Aceita, como a congelada. Pró: igual à versão congelada. Contra: o histórico pode ter a data de uma exceção.
   - **D)** B e C juntas.
   - Recomendação: **B**, porque a principal não é parceira dela mesma, e a data do aceite é a decisão da empresa.
2. **Valor por fonte na Aceita (PEN-217).** As fontes se conferem com o Valor na saída de Definir fomento, mas o Valor ainda pode mudar nas etapas 5 e 6 e, na Aceita, o Comercial fica travado: a passagem à execução nunca completaria. Hoje a saída para Aceita confere de novo as fontes (por isso o quadro de Em avaliação tem quatro itens).
   - **A)** Manter a reconferência na saída para Aceita. Pró: nunca chega à Aceita com as fontes erradas. Contra: um item a mais no aceite, fora do mockup.
   - **B)** Liberar o Comercial para edição na Aceita. Pró: corrige depois do aceite. Contra: abre uma exceção à trava da RN-72.
   - **C)** Comparar as fontes com o valor final, como as receitas. Pró: segue o mockup ("valor final"). Contra: muda a RN-28 na etapa 4.
   - **D)** Travar a Solução técnica (o Valor) depois da etapa 4. Pró: o Valor não muda mais. Contra: renegociação de preço na proposta fica sem caminho.
   - Recomendação: **A**, porque não muda regra e já está pronta.
3. **"Minhas prospecções" (PEN-218).** A especificação diz que a prospecção com o handoff concluído sai de "Minhas prospecções", mas essa lista não existe nesta versão; hoje ela só sai do filtro padrão da lista de Prospecções.
   - **A)** Tirar a frase da especificação. Pró: custo nenhum. Contra: nada.
   - **B)** Criar "Minhas prospecções" na entrega 6 (Meu painel). Pró: junta com o painel. Contra: espera.
   - **C)** Criar agora, como um filtro "Minhas" na lista. Pró: logo. Contra: ~60 linhas fora da especificação aprovada.
   - **D)** Criar agora como item de menu próprio. Pró: atalho. Contra: mais menu e mais custo.
   - Recomendação: **B**, porque a lista pessoal pertence ao painel da entrega 6.
4. **Nova delegação com a execução já aceita (PEN-219).** Com a execução aceita, "Delegar a execução" continua na barra, e uma nova delegação aceita troca o responsável, com auditoria.
   - **A)** Manter a troca. Pró: cobre a troca de responsável. Contra: sem motivo registrado.
   - **B)** Esconder o botão e recusar depois do aceite. Pró: simples. Contra: a troca de responsável fica sem caminho.
   - **C)** Permitir só com motivo, gravado na delegação e na trilha. Pró: troca rastreada. Contra: ~30 a 60 linhas.
   - **D)** Permitir só à Coordenação, sem motivo. Pró: quem decide a troca é quem delega. Contra: o Líder com `prometheus.delegar` perde a ação.
   - Recomendação: **C**, porque a troca de responsável é rara e merece o porquê.

### Escolhas do agente

5. **Causa sugerida de "Encaminhar ou coexecutar".** A especificação só dá o exemplo de "Fora do perfil" ("Fora de perfil"). Hoje a sugestão é "Outro".
   - **A)** "Outro" (hoje). Pró: neutro e editável. Contra: pouco informativo.
   - **B)** Sem sugestão. Pró: força a escolha. Contra: um passo a mais.
   - **C)** "Capacidade do ISI". Pró: o encaminhamento costuma ser por capacidade. Contra: nem sempre é.
   - **D)** Um valor novo no domínio, "Encaminhada a parceiro". Pró: exato. Contra: valor novo e protegido.
   - Recomendação: **A**, porque a pessoa troca quando souber a causa.
6. **E-mail do ticket que falha.** A faixa fica marcada como avisada antes do envio: se o envio falha, o e-mail não se repete na próxima gravação da mesma faixa (a mensagem pede para avisar a Coordenação por outro meio).
   - **A)** Manter (hoje). Pró: nunca e-mail repetido. Contra: a falha depende de a pessoa avisar.
   - **B)** Marcar só depois do envio. Pró: a próxima gravação tenta de novo. Contra: com envio parcial, quem já recebeu recebe de novo.
   - **C)** Marcar antes e tentar de novo pela rotina diária (entrega 6). Pró: sem depender da pessoa. Contra: espera a rotina.
   - **D)** Botão "Reenviar o aviso" na ficha. Pró: controle de quem grava. Contra: botão novo.
   - Recomendação: **A**, porque a regra é "uma vez por faixa" e a mensagem já avisa.
7. **Vigência do ticket.** A semente criou uma vigência aberta, sem fim; a Coordenação cria a do ano seguinte quando revisar o ticket.
   - **A)** Aberta (hoje). Pró: o aviso não para sozinho. Contra: o ticket velho vale até alguém mudar.
   - **B)** Vigência do ano civil, até 31/12. Pró: força a revisão anual. Contra: a partir de 01/01/2027 o aviso para sem ninguém saber.
   - **C)** Aberta, com um alerta em janeiro (entrega 6). Pró: lembra a revisão. Contra: espera a rotina.
   - **D)** Ano civil com cópia automática para o ano seguinte. Pró: nunca fica sem ticket. Contra: a cópia esconde a falta de revisão.
   - Recomendação: **A**, até o plano anual da entrega 6 calcular o ticket.
8. **Requisitos do aceite dispensáveis pela Coordenação (RN-77).** Como todo requisito da 3a, os do aceite (valor final, evidência, data) têm a Coordenação como grupo de dispensa; a dispensa é auditada e com motivo.
   - **A)** Manter. Pró: igual aos outros requisitos. Contra: a evidência do aceite pode ser dispensada.
   - **B)** Tirar o grupo de dispensa só da evidência. Pró: a RN-77 fica sem atalho. Contra: o Administrador o recoloca nas Regras.
   - **C)** Tirar dos três. Pró: aceite sempre completo. Contra: perde a saída para o caso raro.
   - **D)** Só o Administrador dispensa os três. Pró: dispensa rara e de alto nível. Contra: muda o grupo semeado.
   - Recomendação: **B**, porque a evidência é a prova do aceite.
9. **Itens do quadro diferentes do mockup.** (a) O item "Valor da prospecção" do quadro da etapa 3 não foi semeado como requisito (a especificação não o lista; o Valor sai da estimativa rápida). (b) A cláusula de PI fica dentro do requisito do potencial de PI, não num item à parte. (c) O aceite tem três requisitos (valor final, evidência e data), mais o valor por fonte da pergunta 2; o mockup mostra dois.
   - **A)** Manter como está (os requisitos da tabela da especificação). Pró: nada muda. Contra: o quadro difere do mockup aprovado nesses três pontos.
   - **B)** Acrescentar o item "Valor da prospecção" na etapa 3. Pró: igual ao mockup. Contra: repete a estimativa rápida.
   - **C)** Separar a cláusula num item próprio. Pró: a pendência fica explícita. Contra: item condicional a mais.
   - **D)** B e C.
   - Recomendação: **A**, porque o item "Valor da prospecção" repetiria a estimativa rápida, de onde o Valor sai, e a cláusula já pesa no item do potencial de PI; o mockup e a especificação divergem aqui, e a escolha é sua.
10. **Botões das saídas finais só para quem edita.** A janela do aceite e a de encerramento gravam campos, e a gravação exige editar a prospecção; por isso quem só executa a transição, sem editar, não vê esses botões (passo E-07).
    - **A)** Manter. Pró: coerente com o bloqueio de edição, e nenhum perfil atual perde a ação. Contra: um perfil criado depois com a transição e sem a edição não vê os botões.
    - **B)** Mostrar a todos que executam a transição e recusar ao gravar. Pró: botão visível. Contra: botão que falha.
    - **C)** Dar a edição a quem executa a transição. Pró: os dois andam juntos. Contra: mexe na ACL.
    - **D)** Separar uma ação "encerrar" na ACL. Pró: controle fino. Contra: ação nova.
    - Recomendação: **A**, porque a janela grava campos da prospecção, e gravar exige editar.

**Resultado da verificação do Bruno (16/12/2026):** os 39 passos passaram. **Respostas do Bruno (16/12/2026):** 1B 2A 3C 4C 5A 6B 7D 8B 9D 10D. Registradas no ADR 0020 e aplicadas no acabamento da 3b (`docs/especificacoes/2026-12-16-acabamento-3b.md`).

## 6. Desvios conhecidos

Já listados, para não contarem como falha; se algum incomodar, vira achado.

1. **Item do handoff no Histórico.** O Histórico mostra o item marcado ou desmarcado pelo código (por exemplo, `financeiro_informado`), não pelo nome. É assim em todo campo de domínio desde a 3a; a correção na Auditoria está na PEN-220.
2. **"Delegar a execução" continua depois do aceite.** Ver a pergunta 4 (PEN-219).

## 7. O que ainda não é cobrado

Estes itens do manual não fazem parte da 3b e não barram nenhuma mudança de status até chegarem:

- NDA (entrega 4);
- Canvas completo (entrega 4);
- arquivos da prospecção, inclusive o anexo da evidência do aceite, que até lá é só a referência ou o link (entrega 4);
- cronograma de custos e validação do PMO; com o cronograma, o Valor passa a vir dele (entrega 5);
- versões da proposta e proposta enviada (entrega 5);
- submissões e decisão de não submeter (entrega 5);
- participação da Gerência e validação interna acima do ticket antes do envio (entrega 5);
- campos EMBRAPII e Valor rel. ISI SVP (entrega 5);
- proposta de Desistência automática e data do último contato (entrega 6); a Desistência é só manual.

## 8. Artigos do manual que mudaram (PEN-199)

Os artigos da wiki ainda não existem no Joomla; o markdown do manual foi atualizado nesta rodada e vale como a nota da versão para a carga da wiki:

- `docs/processo/04-subprocessos.md`: seções 4.3 (Solução técnica e Valor), 4.4 (Comercial), 4.5 (Proposta), 4.7 (encerramento, aceite, Aceita e handoff) e 4.8 (trilha simplificada), cada uma com um parágrafo "Na versão em Joomla (pacote 1.3.0)";
- `docs/processo/05-processos-de-apoio.md`: seção 5.1 (delegação da execução), depois do quadro 39;
- `docs/processo/07-artefatos-e-ferramentas.md`: seção 7.2.1, passos 3 e 6 e regra de uso 2.

## 9. Ao terminar

Responda na conversa com os números que falharam e o que viu, e as respostas da seção 5 no formato "1A 2B…". Os passos que passarem viram testes na tarefa 3.28.
