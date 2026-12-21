# Roteiro de verificação do acabamento da rodada 3b (pacote 1.3.1)

## 1. Objetivo

Conferir na AL_XAVIER se o pacote 1.3.1 faz o que a especificação do acabamento da 3b pede (`docs/especificacoes/2026-12-16-acabamento-3b.md`, Critérios de aceite), com as suas respostas de 16/12/2026 (1B 2A 3C 4C 5A 6B 7D 8B 9D 10D, ADR 0020):

- a empresa principal e as vinculadas não podem ser parceiras de pesquisa, desenvolvimento e inovação (PD&I);
- o filtro "Minhas" na lista de Prospecções;
- o motivo da troca do responsável pela execução;
- o aviso do ticket médio que falha e se tenta de novo;
- o ticket médio por ano civil, com a cópia automática para o ano seguinte;
- a evidência do aceite sem dispensa;
- os itens "Valor da prospecção" (etapa 3) e "Cláusula de propriedade intelectual (PI) acordada" (etapa 5) no quadro;
- a permissão própria "Encerrar a prospecção".

O roteiro parte dos dados que a verificação da 3b deixou e não a repete.

Cada linha é um passo: faça a ação, compare com o esperado e marque **Passou** ou **Falhou**. O que falhar vira achado e correção. Só o que passar ganha teste automatizado, na tarefa 3.28.

A seção 4 traz o que o agente já conferiu sozinho. A seção 5 traz as perguntas desta rodada: as escolhas do agente que você confirma ou corrige. A seção 6 lista os desvios conhecidos, para você não marcá-los como falha à toa.

## 2. Antes de começar

### 2.1 Endereços

| O quê | Endereço |
| --- | --- |
| Administração | <http://localhost:8080/administrator/> |
| Caixa de e-mails de teste (Mailpit) | <http://localhost:8026/> |

Use o Chrome ou o Edge. Para ter duas pessoas ao mesmo tempo, abra um segundo navegador ou uma janela anônima. Para o celular, use as ferramentas do desenvolvedor (F12, modo dispositivo, largura 360). Antes de começar, apague as mensagens antigas do Mailpit.

### 2.2 Contas de teste

As mesmas da verificação da 3b (seção 2.2 de `entrega-3b.md`), com a senha que você digitou nelas. Nenhuma conta nova.

| Conta | Nome | Grupo | Uso nesta rodada |
| --- | --- | --- | --- |
| `admin.teste@exemplo.invalid` | Administrador Fictício | Administrador do sistema | permissões, parâmetros, tarefas agendadas, e-mail na Configuração Global, requisitos |
| `coord.teste@exemplo.invalid` | Coordenação Fictícia | Coordenação | exceções da preparação, dispensas, troca do responsável, e-mail do ticket |
| `lider1.teste@exemplo.invalid` | Líder Fictício Um | Líder Responsável | Líder das prospecções desta rodada; responsável pela execução da P-1 antes da troca |
| `lider2.teste@exemplo.invalid` | Líder Fictício Dois | Líder Responsável | novo responsável pela execução da P-1 |
| `leitor.teste@exemplo.invalid` | Leitor Fictício | Leitor | conta sem colaborador, para o filtro "Minhas" |
| `pmo.teste@exemplo.invalid` | PMO Fictício | PMO de PDI | conta sem colaborador, se o leitor tiver um |

### 2.3 Dados fictícios (preparar antes dos passos)

Ficam como estão os dados das verificações anteriores: empresas ABI e GDT, o contrato `CA-2025-07`, os contatos e as prospecções da 3a, do acabamento da 3a e da 3b. A **P-1** da 3b (Aceita, execução aceita por `lider1.teste`, handoff concluído) é usada no passo D-01.

**Atenção:** na instalação de 18/12/2026, o banco da AL_XAVIER tinha 0 prospecções. Se a P-1 não existir, crie-a antes dos passos: uma quinta demanda registrada por `lider1.teste` (como as de baixo), levada por `coord.teste` a **Aceita** pelo "Mudar como exceção"; depois, como `coord.teste`, "Delegar a execução" a `lider1.teste`, que aceita em Minhas delegações. No passo U-02, confira só as prospecções que existirem.

Como `admin.teste`:

1. Prometheus › Cadastros › Empresas › Novo: CNPJ `33.444.555/0001-81`, razão social "Parceira Exemplo Instituto", tipo Instituição de pesquisa, porte e fonte do porte quaisquer, UF RJ. Salve.
2. Prometheus › Cadastros › Colaboradores: confira que `leitor.teste` não tem colaborador. Se tiver, use `pmo.teste` no passo L-03 (e confira que ele também não tem).

Como `lider1.teste`, em Entrada › Registrar demanda, registre **quatro** demandas: porta 1, data de hoje, empresa ABI, descrição "Demanda fictícia da verificação do acabamento da 3b". Anote o código de cada uma com o apelido abaixo.

Como `coord.teste`, leve cada uma ao status da tabela pelo botão **Mudar como exceção** do quadro, com o motivo "Preparação da verificação do acabamento da 3b (fictício)":

| Apelido | Status depois da preparação | Para que serve |
| --- | --- | --- |
| **Q-1** | Proposta em elaboração | parceiros e vinculadas, cláusula de PI, aceite e empresa nova |
| **Q-2** | Demanda(s) identificada(s) | item "Valor da prospecção" e aviso do ticket |
| **Q-3** | Em avaliação | quem encerra sem "Editar" |
| **Q-4** | Em avaliação | quem edita sem "Encerrar a prospecção"; evidência sem dispensa |

Ainda como `lider1.teste`, na **Q-1**, abra "Dados da prospecção":

- Solução técnica, "Editar": faixa mínima R$ 200.000,00, faixa máxima R$ 300.000,00, prazo 8 meses; salve (Valor R$ 250.000,00, abaixo do ticket: nenhum e-mail).
- Comercial, "Editar": Contratação "Contratação direta"; fonte "Indústria/mercado" com R$ 250.000,00; salve.

Valores e textos: tudo em reais. Textos livres: frases curtas como "Teste fictício de verificação". Nenhum documento, CPF ou dado pessoal real.

### 2.4 Menu

Igual ao da 3b. Nada de menu novo: o filtro "Minhas" fica na lista de Prospecções, e a tarefa nova aparece em Sistema › Tarefas agendadas.

## 3. Passos

### 3.1 Atualização

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| U-01 (`RR-03`) | Como `admin.teste`: Sistema › Gerenciar › Extensões, filtre por "prometheus". | Pacote Prometheus 1.3.1; Prospecções 1.4.1, Regras 1.4.1, Delegação 1.1.1, biblioteca 1.2.3, plugin "Prometheus: ficha" 1.3.2; as outras como no 1.3.0. Tudo ativo. | |
| U-02 (`RR-03`) | Lista de Prospecções com Situação "Todas". Abra a P-1 da 3b e o Histórico dela. | As prospecções da 3a, do acabamento da 3a e da 3b estão no mesmo status, com o mesmo Líder, o mesmo responsável pela execução e o mesmo Histórico de antes. | |
| U-03 (`RN-77`, `RF-PRO-014`) | Prometheus › Regras › Requisitos da transição. Procure a evidência do aceite, o "Valor da prospecção" e a "Cláusula de PI acordada". | A evidência do aceite (Em avaliação → Aceita) está sem grupo de dispensa. Entraram "Valor da prospecção" (Demanda(s) identificada(s) → Definir fomento) e "Cláusula de PI acordada" (Proposta em elaboração → Em avaliação), os dois dispensáveis pela Coordenação. Os outros requisitos estão como antes. | |
| U-04 (`RN-11`) | Prometheus › Regras › Parâmetros › `prospeccao.ticket_medio_referencia`. | A ficha mostra "Renovação: Anual: copiada para o ano seguinte se ninguém criar a do ano", com o ⓘ. A vigência de R$ 400.000,00 vai até 31/12/2026 (coluna "Até"), e a coluna "Por" mostra "Sistema" com a data e a hora da instalação do 1.3.0: na AL_XAVIER o pacote se instala pela linha de comando, sem conta (seção 5, pergunta 3). | |
| U-05 (`RN-11`) | Sistema › Gerenciar › Tarefas agendadas. | Existe a tarefa "Prometheus: renovar as vigências anuais", ativa, diária, com a próxima execução às 00:05 (horário de Brasília) do dia seguinte. Só uma. A cópia só acontece se o agendador do Joomla rodar: pelas visitas ao site ou à administração (o executor por visitas, ligado no padrão) ou pela CLI (`scheduler:run`) ou pelo webcron. | |
| U-06 (`RN-21`) | Na lista de Prospecções, botão da engrenagem no canto direito da barra ("Opções", ou "Options" se a administração estiver em inglês), aba das permissões ("Permissões" ou "Permissions"). O nome exato depende do pacote de idioma do núcleo instalado. Olhe a ação "Encerrar a prospecção" em cada grupo. | A ação existe, com a explicação. Está Permitida para os mesmos grupos que têm "Executar a transição" (Líder Responsável, Coordenação, Mercado / Negócios, Gerência, PMO de PDI, NIT e Jurídico, DICAP, Financeiro, Equipe técnica, Apoio Administrativo) e não para o Leitor. | |

### 3.2 Parceiros e vinculadas (decisão 1B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| C-01 (`C21`) | Como `lider1.teste`, na Q-1: Proposta, "Editar". Prazo 8, bolsistas 0, potencial de PI "Não", link `https://exemplo.invalid/registro/q1`; acrescente o parceiro de PD&I **ABI** (tipo qualquer, repasse R$ 10.000,00). Salve. | Recusa no alto da janela: "Parceiros de PD&I: ABI … é a empresa principal desta prospecção e não pode ser também parceira de PD&I.", com "→ Ir". O digitado volta; nada é gravado. | |
| C-02 (`C21`) | Feche a janela. Em "Empresas", vincule a **GDT** (papel qualquer) e salve. Volte à Proposta e troque o parceiro para a GDT; salve. | A GDT fica vinculada. A Proposta é recusada: "… já é uma empresa vinculada a esta prospecção e não pode ser também parceira de PD&I.", com "→ Ir", e o digitado volta. | |
| C-03 (`C21`) | Na Proposta, troque o parceiro para a **Parceira Exemplo Instituto** e salve. Depois, em "Empresas", tente vincular a Parceira Exemplo Instituto. | A Proposta grava com a parceira. A janela Empresas recusa: "Empresas vinculadas: Parceira Exemplo Instituto já é parceira de PD&I desta prospecção e não pode ser também vinculada.", com "→ Ir"; a vinculação não é gravada. | |

### 3.3 Itens do quadro (decisão 9D)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| Q-01 (`RF-PRO-014`) | Como `lider1.teste`, abra a Q-2 (sem faixa). Olhe o quadro "Para chegar a Definir fomento"; clique em "Preencher" do "Valor da prospecção". | O item "Valor da prospecção" está pendente, sem "Dispensar" para o Líder (a Coordenação vê o "Dispensar"). "Preencher" abre a Solução técnica. Não salve ainda: siga para o passo T-01. | |
| Q-02 (`RF-PRO-014`) | Na Q-1, Proposta: potencial de PI "Sim", sem cláusula; salve. Olhe o quadro "Para chegar a Em avaliação". Depois potencial "Não"; salve e olhe o quadro. | Com "Sim" e sem cláusula, "Cláusula de PI acordada" está pendente e "Mudar para Em avaliação" fica desabilitado; o "Potencial de PI" está feito ("Sim."). Com "Não", o item da cláusula some do quadro, e o potencial fica feito ("Não."). | |
| Q-03 (`RF-PRO-014`) | Volte o potencial a "Sim", escreva a cláusula ("Cláusula fictícia de PI") e salve. Clique em "Mudar para Em avaliação". | Os itens ficam todos feitos, a cláusula entre os feitos com o texto, e a Q-1 vai para Em avaliação. | |

### 3.4 Aviso do ticket (decisão 6B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| T-01 (`RN-11`) | Como `admin.teste`: Sistema › Configuração global › Servidor › "Enviar e-mail" = Não. Como `lider1.teste`, na Q-2, Solução técnica: faixa mínima R$ 380.000,00, faixa máxima R$ 520.000,00, prazo 10 meses; salve. | A gravação fica. A ficha diz que a faixa passa do ticket, "mas o aviso por e-mail à Coordenação não saiu. Ele será tentado de novo na próxima vez que a Solução técnica for salva…". Nenhum e-mail no Mailpit. No quadro, "Valor da prospecção" está feito: "R$ 450.000,00, ponto médio da faixa." com "Ver a conta", que abre a janela Valor. | |
| T-02 (`RN-11`) | Volte "Enviar e-mail" = Sim. Na Q-2, abra a Solução técnica e salve sem mudar nada. Abra o Mailpit. | Agora sai o aviso: a mensagem diz que a Coordenação recebeu o aviso por e-mail, o Mailpit tem um e-mail "…: estimativa acima do ticket médio" para cada conta ativa da Coordenação, e o Histórico tem "Sistema · Aviso por e-mail". | |
| T-03 (`RN-11`) | Salve a Solução técnica da Q-2 de novo, sem mudar a faixa. | Nenhum e-mail novo no Mailpit: a faixa já foi avisada. | |

### 3.5 Quem encerra (decisão 10D) e evidência sem dispensa (decisão 8B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| E-01 (`RN-21`) | Como `admin.teste`, na tela de permissões do passo U-06 (lista de Prospecções, engrenagem da barra, aba das permissões), grupo Líder Responsável: "Editar" = Negado; salve. Como `lider1.teste`, abra a Q-3 (Em avaliação). No quadro "Para chegar a Aceita", clique em "Registrar desistência", causa "Sem retorno", confirme. | Sem "Editar", o Líder não vê Editar nas seções, mas vê no quadro os botões "Aceita" (o verde, que abre a janela do aceite), "Registrar a recusa" e "Registrar desistência". A janela abre e grava: a Q-3 vai para Desistência com a causa. | |
| E-02 (`RN-21`) | Como `admin.teste`: "Editar" do Líder Responsável de volta a Permitido; "Encerrar a prospecção" = Negado; salve. Como `lider1.teste`, abra a Q-4 (Em avaliação). Depois abra pela URL direta `index.php?option=com_prometheus_prospeccoes&task=prospeccao.edit&layout=secao&secao=aceite&tmpl=component&id=<número da Q-4>`. No fim, como `admin.teste`, volte "Encerrar a prospecção" a Permitido. | Na ficha, o Líder edita as seções, mas não vê no quadro os botões "Aceita", "Registrar a recusa" nem "Registrar desistência", nem o "Preencher" do "Valor final", da "Evidência do aceite" e da "Data da decisão"; o "Valor por fonte de receita" continua com "Preencher", que abre o Comercial. A URL direta volta à ficha com "Você não tem permissão para esta mudança de status." e não grava nada. | |
| E-03 (`RN-77`) | Como `coord.teste`, abra a Q-4. Olhe o quadro "Para chegar a Aceita". Depois copie o endereço do "Dispensar" do "Valor final", troque o número depois de `requisito=` pelo da evidência do aceite (o ID em Regras › Requisitos da transição) e abra; tente gravar a dispensa com um motivo. | A "Evidência do aceite" não tem "Dispensar"; o valor final, a data da decisão e o valor por fonte têm. A janela da dispensa da evidência pela URL abre, mas a gravação é recusada com "Este requisito não se dispensa: ele está inativo ou não tem grupo de dispensa."; nada é dispensado. | |
| E-04 (`RN-25`) | Como `lider1.teste`, na Q-1 (Em avaliação): botão verde "Aceita" do quadro; na janela, valor final R$ 250.000,00, tipo "E-mail", evidência "E-mail fictício de hoje"; "Confirmar e mudar para Aceita". Depois, em Entrada › Registrar demanda, escolha a empresa Parceira Exemplo Instituto e veja "Empresa nova"; troque para a ABI e veja de novo. Clique em Cancelar sem registrar. | A Q-1 vai para Aceita. A Parceira Exemplo Instituto continua "Sim" (ser parceira de uma Aceita não conta); a ABI continua "Não", como antes da atualização (a empresa nova conta as Aceitas da empresa principal, pela data da decisão do aceite). | |

### 3.6 Troca do responsável pela execução (decisão 4C)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| D-01 (`RN-35`) | Como `coord.teste`, na P-1 da 3b (Aceita, execução com `lider1.teste`): "Delegar a execução". Olhe o alto da tela e a fila. | Aviso "A execução está com Líder Fictício Um desde <data>. Uma nova delegação aceita troca o responsável."; campo "Motivo da troca do responsável", obrigatório, com o ⓘ, acima da Área e da fila; `lider1.teste` na fila com a etiqueta "Responsável atual" (seção 5, pergunta 7). | |
| D-02 (`RN-35`) | Escreva uma justificativa qualquer (se a tela pedir) e clique em "Designar" na linha de `lider2.teste`, **sem** o motivo. | Recusa: "Motivo da troca do responsável: obrigatório para delegar a execução que já foi aceita por alguém.", com "→ Ir", que leva ao campo. A escolha de `lider2.teste` e o texto da justificativa voltam. Nada é delegado. | |
| D-03 (`RN-35`, `RF-DEL-007`) | Escreva o motivo "Troca fictícia: o responsável saiu de férias longas" e "Designar" `lider2.teste`. Como `lider2.teste`, Minhas delegações, aceite. Abra o Histórico da P-1. | Delegação feita; e-mail a `lider2.teste`. Depois do aceite, o cabeçalho da P-1 mostra `lider2.teste` como responsável pela execução. O Histórico tem uma linha "Alteração" com o motivo da troca; o detalhe mostra o responsável antes e depois (seção 5, pergunta 8). | |
| D-04 | Como `lider1.teste`, na Q-1 (Aceita desde o E-04): "Preencher" do contrato, data de assinatura de hoje, número `CT-2026-0002`, receitas somando R$ 250.000,00; salve. Como `coord.teste`, "Delegar a execução" da Q-1; saia sem delegar. | Nem o aviso nem o campo do motivo aparecem: a primeira delegação da execução é como na 3b. | |

### 3.7 Filtro "Minhas" (decisão 3C)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| L-01 (`RF-PRO-002`) | Como `lider1.teste`, lista de Prospecções: filtro "Minhas" = "Só as minhas", Situação padrão (Em andamento). Depois Situação "Todas". | Em andamento: só as prospecções abertas em que `lider1.teste` é o Líder (as da 3a e desta rodada que não estão encerradas). A P-1, com o handoff concluído, não aparece. Com "Todas", entram as encerradas dele, a P-1 inclusive (ele continua Líder dela). O filtro combina com os outros e com a ordenação; a 360 px aparece a etiqueta "Minhas: Só as minhas" com o ×. | |
| L-02 (`RF-PRO-002`) | Como `lider2.teste`, "Só as minhas" com Situação "Todas". | Aparecem a P-1 (ele é o responsável pela execução desde o D-03) e as prospecções em que ele é o Líder. | |
| L-03 (`RF-PRO-002`) | Como `leitor.teste` (ou `pmo.teste`, seção 2.3), "Só as minhas". | Lista vazia com "Nenhuma prospecção em que você seja o Líder ou o responsável pela execução. Tire o filtro Minhas para ver todas." | |

### 3.8 Ticket médio por ano civil (decisão 7D)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| A-01 (`RN-11`) | Como `admin.teste`, Sistema › Tarefas agendadas: na linha de "Prometheus: renovar as vigências anuais", clique no botão amarelo com o triângulo ▶ (em inglês, "Run Task"; o texto em português depende do pacote de idioma do núcleo instalado) e feche a janela do resultado. | A tarefa roda sem erro e não cria vigência (o 01/01/2027 ainda não chegou). O parâmetro do ticket continua com uma vigência só. | |
| A-02 (`RN-11`) | No parâmetro do ticket, "Nova vigência": R$ 420.000,00, a partir de 01/01/2027, motivo "Vigência fictícia de 2027". Salve e olhe as vigências. | A de 2026 continua até 31/12/2026; a nova fica agendada de 01/01/2027 até 31/12/2027, com você na coluna "Por" (seção 5, pergunta 1). | |
| A-03 (`RN-11`) | Cancele a vigência de 2027 (na linha da agendada) e olhe as vigências. | A agendada some e a de 2026 passa a valer até 31/12/2027 (seção 5, pergunta 2). Para voltar ao ano civil, crie de novo a de 01/01/2027 com R$ 400.000,00. | |
| A-04 (`RN-11`, opcional, em 02/01/2027 ou depois) | Abra o parâmetro do ticket, se a AL_XAVIER estiver ligada na virada do ano. | Se ninguém criou a vigência de 2027, existe uma de 01/01/2027 a 31/12/2027 com o valor de 31/12/2026, motivo "Cópia automática da vigência de 2026", "Por" Sistema. A cópia com a data forjada foi conferida pelo agente (seção 4). | |
| A-05 | Qualquer outro parâmetro com vigência encerrada (por exemplo, `execucao.limite_por_responsavel`, que o passo K-06 da 3b mudou). | "Até" mostra o último dia em que a vigência valeu, a véspera da seguinte (seção 5, pergunta 1). | |

### 3.9 Celular

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| M-01 (`RI-10`) | A 360 px, no claro e no escuro: a lista de Prospecções com "Só as minhas"; as fichas da Q-2 e da Q-4; a Proposta com a recusa do parceiro; "Delegar a execução" da P-1 com a recusa do motivo; a ficha do parâmetro do ticket. | Nenhuma tela rola na horizontal; as recusas mostram o "→ Ir". | |

## 4. Conferido pelo agente

| Critério | Como foi conferido |
| --- | --- |
| Tarefas 3.29 a 3.33 (Joomla descartável) | Cada tarefa foi conferida num Joomla 6.2.2 descartável (MariaDB 11.8, SMTP falso ou Mailpit, pt-BR por cópia do en-GB), com o pacote 1.3.0 do `b9611e2` instalado e depois o código da tarefa por cima, com Playwright a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal; relatórios em `.superpowers/sdd/2026-12-16-acabamento-3b/task-3.2*-report.md` e `task-3.3*-report.md`. 3.29: a principal e a vinculada recusadas como parceiras e a parceira recusada como vinculada, sem gravar nada; o feito do "Valor da prospecção" com "Ver a conta"; os quatro casos do potencial de PI; o aviso do ticket com o SMTP recusando (nada marcado, "será tentado de novo"), depois aceitando (2 e-mails, faixa marcada) e numa terceira gravação (nenhum e-mail); a evidência sem "Dispensar" e a dispensa pela URL recusada; o grupo da evidência mudado pelo Administrador fica, com uma linha no log. 3.30: "Só as minhas" com o Líder, o responsável pela execução, a conta sem colaborador e o colaborador inativo; com Situação Em andamento, Todas e Encerradas; valor forjado na URL ignorado; etiqueta × a 360 px. 3.31: a ação concedida aos grupos que tinham a transição, uma vez só, sem desfazer a regra que o Administrador mudou; instalação limpa com a ação; grupo com Encerrar e sem Editar grava o aceite, a recusa e a não aderência; grupo com Editar e sem Encerrar não vê os botões, e a URL direta e o POST forjado (inclusive pela mudança de status do quadro) são recusados; a decisão da Triagem continua com "Decidir a aderência". 3.32: primeira delegação sem o campo; troca com o aviso, o campo e a etiqueta; recusa sem o motivo pela tela e pelo POST forjado (vazio e só espaços); com o motivo, delegada; no aceite, o Histórico com "Alteração" e o motivo. 3.33: a marca e o fim da semente na atualização (uma vez só, mesmo com três instalações); a rotina em 01/01/2027 cria uma cópia, de novo nada, com a de 2027 criada nada, com a vigência aberta nada, com uma agendada para 01/03 corta a cópia nela; duas execuções simultâneas criam uma só; `scheduler:run` sem erro; nova vigência no meio do ano e em dezembro para 01/01; parâmetro sem a marca como antes; instalação limpa e desinstalação (a tarefa sai). |
| `RR-03`, atualização 1.3.0 → 1.3.1 (Joomla descartável novo, 18/12/2026) | Pacote 1.3.0 montado do `b9611e2` (SHA-256 `d2fc492b165332df9999df0497041e0f2e20eee8533dcec60081ba9dfef7f1fd`, o instalado na AL_XAVIER). Pela tela, com Playwright: as empresas ABI e GDT, três colaboradores (os dois Líderes e a Coordenação, aptos a conduzir e executar, área SCF), seis demandas da ABI registradas pelo Líder e levadas pela exceção da Coordenação a Em avaliação, Demanda(s) identificada(s), Definir fomento, Proposta em elaboração e Em avaliação (uma ficou na Triagem); na primeira, Solução técnica de R$ 380.000,00 a R$ 540.000,00 (aviso do ticket enviado e marcado), Comercial com a fonte, Proposta com PI Sim e cláusula, aceite (Aceita), contrato com as receitas de 2026 e 2027, delegação da execução ao Líder e o aceite dele; na segunda, faixa de R$ 100.000,00 a R$ 150.000,00; na quarta, Proposta com PI Sim e sem cláusula. Atualização para o 1.3.1 pela CLI (www-data, `umask 022`): "Extension installed successfully". Foto do banco antes e depois (`mariadb-dump --skip-extended-insert --order-by-primary --no-create-info` por tabela, comparada por `comm`): nenhuma linha de negócio sumiu nem mudou de valor (prospecções, histórico de status, auditoria, empresas, colaboradores, filas, vigências fora a do ticket, dispensas). Mudou só o que deve: versões em `#__extensions` (pacote, Prospecções, Regras, Delegação, plugin da ficha; a biblioteca reinstalada com outro id, 254 → 274) e em `#__schemas` (3); os 30 itens do menu de componentes recriados com ids novos; a coluna `renovacao_anual` (0 em todos os parâmetros, 1 só no ticket); a coluna `motivo_da_troca`, nula, na delegação; o grupo de dispensa da evidência do aceite de 12 (Coordenação) para 0; os requisitos novos `valor_da_prospeccao` (transição 13) e `clausula_de_pi` (transição 18), dispensáveis pela Coordenação; a vigência da semente do ticket com fim `2027-01-01 03:00:00` (31/12/2026 em Brasília), mesmo valor e motivo; `prometheus.encerrar` concedida aos grupos 11 a 20 no ativo das Prospecções (os mesmos de `core.execute.transition`); 5 linhas novas em `#__prometheus_prospeccoes_semeado` (a ação, a renovação, os dois requisitos e a dispensa da evidência); a tarefa "Prometheus: renovar as vigências anuais" no agendador, diária às 03:05 UTC, com o ativo dela (+1 em `#__assets`; outros 51 ativos só com `lft`/`rgt` deslocados). Instalar o 1.3.1 de novo por cima: as contagens de todas as tabelas ficam iguais; só a biblioteca (id) e os itens do menu de componentes mudam, e a tarefa continua uma só. |
| Passeio depois da atualização (mesmo Joomla descartável) | A Aceita com execução aceita mostra "Execução Líder Fictício Um" e o quadro "Para concluir a passagem à execução"; a da etapa 3 com faixa tem "Valor da prospecção" entre os feitos (2 de 4); a da etapa 5 com PI Sim e sem cláusula tem "Cláusula de propriedade intelectual acordada" pendente (4 de 5); a de Em avaliação, para a Coordenação, mostra "Evidência do aceite" sem "Dispensar" e os outros três com; "Só as minhas" do Líder traz as seis, a Aceita inclusive (handoff não concluído), e as contas sem colaborador veem a explicação; a ficha do parâmetro mostra "Renovação: Anual…", a vigência até 2026-12-31 e "Por: Sistema" (instalação pela CLI). Fichas a 1280 e 360 px, claro e escuro, sem rolagem horizontal. |
| Rotina anual e bloqueio de edição (revisão final, Joomla descartável da integração, 18/12/2026) | Com o parâmetro do ticket aberto por outra conta (check-out de agora), a rotina com a data de 01/01/2027 não copia nada e deixa no `prometheus.php` "a vigência de prospeccao.ticket_medio_referencia fica para amanhã: o parâmetro está aberto para edição". Com o check-out de 30 minutos atrás (prazo de 15), a rotina de 02/01/2027 copia de 01/01/2027 a 31/12/2027 (fim `2028-01-01 03:00:00`), motivo "Cópia automática da vigência de 2026", do Sistema. Fechado, a de 01/01/2027 copia do mesmo jeito; rodando de novo, nada muda. |
| Checks do repositório (commit do pacote) | `php -l`, phpcs sem `-n`, PHPStan, Deptrac (0 violações, 0 sem cobertura), PHPMD, `verificar-*` (núcleo intocado, linhas, idiomas, telas com 0 exceções, manifestos, atualizações SQL de 10 componentes), `composer audit` sem avisos, `montar-pacote.sh 1.3.1`, testes de unidade (461) e de integração (103, com a atualização a partir do 1.2.0) verdes. Pacote 1.3.1: SHA-256 `b27f0b6d7481bc916cb2feca16c0bbe7c130fb0b2dda8cd09f5a3afc04d7aa68`, o mesmo em duas montagens. |

### Instalação na AL_XAVIER (preenchido pelo coordenador)

| Item | Resultado |
| --- | --- |
| Commit instalado e SHA-256 do pacote 1.3.1 | `main` em `5d291f5` (PR 92), sem alteração local; pacote montado na AL_XAVIER com SHA-256 `b27f0b6d7481bc916cb2feca16c0bbe7c130fb0b2dda8cd09f5a3afc04d7aa68`, igual ao esperado (18/12/2026). Antes de instalar, só leitura: 0 prospecções com parceiro que é a principal ou uma vinculada; 0 dispensas ativas do Potencial de PI. |
| Cópia antes (banco e arquivos) | `C:\Projetos\Prometheus-Joomla-copias\2026-12-18_1541`: `bd.sql` (1.074.273 bytes, termina em "Dump completed") e `site.tgz` (29.461.734 bytes, lido de volta sem erro), com as fotos do banco antes e depois e a saída da instalação. |
| Atualização pela CLI (saída) | "Extension installed successfully", sem avisos (www-data, `umask 022`). |
| Comparação do núcleo com o Joomla oficial | Joomla 6.2.0, soma oficial conferida: 0 alterados, 0 faltando, 0 sobrando; núcleo intocado. |
| Versões das extensões depois | Pacote 1.3.1, Prospecções 1.4.1, Regras 1.4.1, Delegação 1.1.1, plugin da ficha 1.3.2, biblioteca 1.2.3 (id 286 → 287); as outras sem mudança, todas ligadas. |
| Foto do banco antes e depois (o que mudou) | Só o previsto: versões (6 linhas em `#__extensions`, 3 em `#__schemas`); 10 itens do menu de componentes recriados; ativo novo da tarefa do agendador (157) e `prometheus.encerrar` no ativo das Prospecções (119) para os grupos 11 a 20, os outros 51 ativos só com `lft`/`rgt`; coluna `renovacao_anual` (1 só no ticket médio) e `motivo_da_troca`; vigência 17 do ticket (R$ 400.000,00) com fim `2027-01-01 03:00:00` UTC; requisitos 51 → 53 (`valor_da_prospeccao` e `clausula_de_pi`) e a evidência do aceite sem grupo de dispensa; 5 marcas da semente; tarefa 5 "Prometheus: renovar as vigências anuais", diária, próxima em 19/12 03:05. Nenhuma tabela nova ou sumida, nenhuma linha de negócio mudada. |
| Dados da verificação da 3b no mesmo estado | A AL_XAVIER não tem prospecções, parceiros nem dispensas (0 em cada): os dados da seção 2.3 precisam ser criados antes dos passos. |
| Site e administração respondem; log sem erro | `/` e `/administrator/` respondem 200; log do contêiner sem erro desde a instalação. As tarefas 2, 3 e 4 do agendador estavam com a próxima execução em 4 e 5/12; conferido depois (18/12): o executor por visitas já estava ligado (plugin e "Lazy Scheduler" nos padrões do núcleo) e só não rodava porque ninguém abriu o Joomla de 5 a 18/12 (a checagem por `curl` não o dispara). Na verificação do Bruno, todas rodaram. |

## 5. Para você responder

Responda no formato "1A 2B…". Nenhuma pergunta impede o roteiro. As letras A são o que o sistema faz hoje.

### Ticket médio por ano civil (decisão 7D)

1. **Mudanças do agente na escolha 4 da especificação.** Para a renovação anual funcionar, o agente fez três coisas que a especificação não detalhava: (a) na atualização, a vigência da semente só passa a terminar em 31/12 se continua com o valor e o motivo que a semente gravou (o início não serve, porque é o instante da instalação); (b) a coluna "Até" mostra o último dia em que a vigência vale, em **todos** os parâmetros (antes mostrava o dia em que a seguinte começava); (c) nos parâmetros com a marca anual (hoje só o ticket), a nova vigência termina em 31/12 do ano em que começa, ou na véspera da seguinte, e a que valia termina onde ela começa (passos A-02 e A-05).
   - **A)** Manter as três. Pró: a renovação fecha o ano sem ninguém mexer; "Até" lê como a dica do campo já dizia. Contra: os outros parâmetros também mudaram de "Até".
   - **B)** Manter (a) e (c); "Até" com o último dia só nos parâmetros anuais. Pró: os outros parâmetros ficam como estavam. Contra: duas leituras de "Até" na mesma tela de parâmetros.
   - **C)** Reconhecer a semente também pelo dia do início (a data da instalação do 1.3.0). Pró: mais estrito. Contra: depende de uma data que cada instalação tem diferente.
   - **D)** Nova vigência anual sem fim, como os outros parâmetros, e a rotina corta no 01/01. Pró: uma regra só para todos. Contra: a vigência criada em dezembro para o ano seguinte não teria fim até a rotina rodar.
   - Recomendação: **A**, porque as três juntas são o que faz a vigência valer por ano civil sem trabalho manual.
2. **Cancelar a vigência do ano seguinte (passo A-03).** O cancelamento devolve à vigência anterior o fim da cancelada: cancelar a de 2027 faz a de 2026 valer até 31/12/2027, e a cópia automática só vem em 01/01/2028. O valor é o mesmo que a cópia teria em 01/01/2027.
   - **A)** Manter. Pró: regra do cancelamento igual para todos os parâmetros. Contra: a vigência passa do ano civil.
   - **B)** No parâmetro anual, o cancelamento devolve só até 31/12 do ano dela. Pró: o ano civil fica certo e a cópia vem em 01/01. Contra: ~20 linhas e um caso a mais no cancelamento.
   - **C)** Proibir o cancelamento da vigência anual agendada; só se cria outra por cima. Pró: simples. Contra: perde o desfazer de um erro de digitação.
   - **D)** Cancelar e já criar a cópia do valor anterior para o ano seguinte. Pró: o ano seguinte nunca fica descoberto. Contra: cria vigência sem ninguém pedir.
   - Recomendação: **B**, porque o ano civil é a decisão 7D e a correção é pequena.
3. **Coluna "Por" da vigência semeada (passo U-04).** A coluna mostra quem criou a vigência. A da semente foi criada na instalação: pela linha de comando (como na AL_XAVIER) mostra "Sistema"; instalada pela administração, mostraria o nome de quem instalou. O mockup mostra "Sistema". Uma vigência criada por uma conta que depois foi excluída também aparece como "Sistema".
   - **A)** Manter. Pró: nada muda; na AL_XAVIER já sai "Sistema". Contra: instalada pela tela, sai o nome de quem instalou.
   - **B)** A semente grava sempre como do Sistema. Pró: igual ao mockup em qualquer instalação. Contra: ~10 linhas na semente; não muda as vigências já gravadas.
   - **C)** B, e a conta excluída aparece como "Conta excluída". Pró: não confunde exclusão com o Sistema. Contra: texto novo nos três idiomas.
   - **D)** Mostrar "Instalação" para a vigência da semente. Pró: diz a origem. Contra: termo novo, fora do mockup.
   - Recomendação: **A**, porque a AL_XAVIER e a produção instalam pela linha de comando.

### Troca do responsável pela execução (decisão 4C)

4. **Delegar a execução ao próprio responsável atual (passo D-01).** A fila mostra o responsável atual com a etiqueta "Responsável atual" e deixa designá-lo de novo: com o motivo, nasce uma delegação para a mesma pessoa, que, se aceita, grava a "troca" para ela mesma.
   - **A)** Manter. Pró: nada muda; o caso é raro. Contra: troca sem sentido na trilha.
   - **B)** Tirar o "Designar" da linha do responsável atual, e recusar no servidor. Pró: a troca é sempre para outra pessoa. Contra: ~15 linhas e uma recusa nova.
   - **C)** Deixar o botão e recusar só no servidor. Pró: a regra vale também para o POST forjado. Contra: botão que falha.
   - **D)** Tirar o responsável atual da fila. Pró: lista mais curta. Contra: a Coordenação não vê a carga dele ao decidir.
   - Recomendação: **B**, porque delegar a quem já é responsável não troca nada.
5. **Linha da troca no Histórico (passo D-03).** O Histórico mostra a troca do responsável como "Alteração", com o motivo na coluna Motivo; o antes e o depois estão no detalhe. Não há um rótulo próprio "Troca do responsável".
   - **A)** Manter. Pró: igual a toda alteração auditada. Contra: a troca não se destaca na lista.
   - **B)** Rótulo próprio "Troca do responsável pela execução". Pró: a troca se acha de relance. Contra: ação nova na Auditoria e nos três idiomas (~30 linhas).
   - **C)** Manter "Alteração" e pôr o nome do novo responsável no motivo. Pró: sem ação nova. Contra: mistura dado e motivo no mesmo campo.
   - **D)** Mostrar a troca só no quadro da passagem, fora do Histórico. Pró: perto de onde se olha. Contra: o Histórico perde a linha.
   - Recomendação: **A**, porque o motivo já aparece e o detalhe mostra quem saiu e quem entrou.

### Parceiros (decisão 1B)

6. **Trocar a empresa principal por uma parceira ou vinculada (PEN-221).** As recusas da decisão 1B estão na Proposta e na janela Empresas. Hoje a empresa principal só se grava na criação da prospecção; nenhuma tela a troca. Quando alguma tela deixar trocar, a troca precisa das mesmas conferências.
   - **A)** Nada agora; a tarefa que criar a troca leva as conferências. Pró: custo zero hoje. Contra: depende de lembrar.
   - **B)** Conferência ao gravar a empresa da prospecção, contra as vinculadas e as parceiras. Pró: fecha o furo de vez. Contra: ~20 a 30 linhas para um caminho que não existe.
   - **C)** Um serviço único "papel da empresa na prospecção", usado pelos três caminhos. Pró: uma regra num lugar só. Contra: ~50 a 80 linhas e mexe no que já funciona.
   - **D)** Regra no banco que recusa a mesma empresa em dois papéis. Pró: vale para qualquer caminho. Contra: a recusa sai como erro do banco, que é preciso traduzir.
   - Recomendação: **A**, porque não há como trocar a principal hoje.

### Escolhas do agente da especificação

7. **Quem entra em "Minhas" (escolha 1, passos L-01 a L-03).** "Só as minhas" traz as prospecções em que o colaborador da conta é o Líder ou o responsável pela execução. Quem registrou a demanda e não é mais Líder fica fora. Conta sem colaborador, ou com o colaborador inativo, vê a lista vazia com a explicação.
   - **A)** Manter. Pró: são as duas pessoas que respondem pela prospecção. Contra: quem registrou perde de vista a demanda que passou a outro Líder.
   - **B)** Incluir quem registrou. Pró: quem trouxe a demanda acompanha. Contra: a lista cresce para quem só registrou.
   - **C)** Só o Líder. Pró: a lista mais curta. Contra: o responsável pela execução não acha a Aceita dele.
   - **D)** Incluir também quem tem delegação pendente. Pró: mostra o que espera resposta. Contra: Minhas delegações já faz isso.
   - Recomendação: **A**, porque a lista pessoal completa é do painel da entrega 6.
8. **"Avisada" só com o envio a todos (escolha 3, passos T-01 a T-03).** A faixa só se marca como avisada quando o e-mail sai para todas as pessoas da Coordenação. Com falha parcial, nada se marca, e a próxima gravação manda de novo a todos, inclusive a quem já recebeu. Raro: se o e-mail sair e o bloqueio da prospecção tiver passado a outra pessoa antes da marca, a próxima gravação também manda de novo.
   - **A)** Manter. Pró: nunca fica alguém sem aviso. Contra: e-mail repetido em falha parcial.
   - **B)** Marcar por pessoa. Pró: ninguém recebe duas vezes. Contra: tabela nova (~60 linhas).
   - **C)** Marcar com a maioria. Pró: menos repetição. Contra: quem falhou fica sem aviso.
   - **D)** Repetir só pela rotina diária da entrega 6. Pró: sem depender de nova gravação. Contra: espera a rotina.
   - Recomendação: **A**, porque falha parcial de e-mail é rara e o aviso repetido é inofensivo.
9. **Quem recebe "Encerrar a prospecção" e a mudança pelo quadro (escolha 5, passos U-06, E-01 e E-02).** O pacote concedeu a ação aos grupos que tinham a permissão da transição no componente. Além das janelas do aceite e do encerramento, toda mudança de status para um status final pede a ação, também a que chega por um endereço forjado. A decisão da Coordenação na Triagem ("Fora do perfil") continua com "Decidir a aderência", sem a ação nova.
   - **A)** Manter. Pró: nenhum perfil perdeu nem ganhou nada; a regra vale em todos os caminhos. Contra: o Administrador precisa negar a ação grupo a grupo para separar quem encerra.
   - **B)** Conceder só ao Líder Responsável e à Coordenação. Pró: encerrar fica com quem conduz. Contra: os outros grupos perdem uma ação que tinham.
   - **C)** Exigir a ação também na decisão da Triagem. Pró: todo encerramento pela mesma ação. Contra: a Coordenação precisaria das duas ações para decidir a aderência.
   - **D)** Não conceder a ninguém e deixar o Administrador decidir. Pró: escolha explícita. Contra: ninguém encerra até ele configurar.
   - Recomendação: **A**, porque mantém o que cada perfil fazia e fecha o caminho forjado.
10. **Itens novos do quadro (escolha 7, passos Q-01 a Q-03).** "Valor da prospecção" está feito quando o Valor se calcula (faixa completa e convertível à moeda base) e não se dispensa pela trilha simplificada. "Cláusula de PI acordada" só aparece com o potencial de PI em Sim; com Não, some do quadro. Os dois se dispensam pela Coordenação.
    - **A)** Manter. Pró: igual ao mockup. Contra: o "Valor da prospecção" repete a estimativa rápida.
    - **B)** Cláusula visível com Não, como "Não se aplica". Pró: o quadro tem sempre o mesmo tamanho. Contra: item que nunca se cumpre ocupa espaço.
    - **C)** Sem dispensa nos dois. Pró: o Valor e a cláusula são a base da proposta. Contra: perde a saída do caso raro.
    - **D)** "Valor da prospecção" dispensável pela trilha. Pró: a trilha simplificada fica mais curta. Contra: a trilha depende do Valor para existir.
    - Recomendação: **A**, porque segue o mockup aprovado.
11. **Evidência sem dispensa na atualização (escolha 8, passo U-03).** O grupo de dispensa da evidência só saiu porque continuava o que a semente gravou (Coordenação). Se o Administrador o tivesse mudado, ficaria, com uma linha no log.
    - **A)** Manter. Pró: não desfaz decisão do Administrador. Contra: a regra 8B pode ficar sem efeito numa instalação mexida.
    - **B)** Tirar sempre. Pró: a 8B vale em toda instalação. Contra: desfaz o que o Administrador escolheu.
    - **C)** Tirar sempre e avisar o Administrador por e-mail. Pró: ele fica sabendo. Contra: e-mail novo para um caso de uma vez só.
    - **D)** Tirar sempre e impedir o Administrador de recolocá-lo. Pró: a 8B fica fixa. Contra: a regra deixa de ser editável, contra o RF-REG-005.
    - Recomendação: **A**, porque na AL_XAVIER o grupo é o semeado e sai.
12. **Nome do filtro Situação.** A lista mostra a Situação padrão como "Em andamento"; o mockup do filtro "Minhas" diz "Abertas".
    - **A)** Manter "Em andamento". Pró: igual desde a 3a. Contra: difere do mockup.
    - **B)** Trocar para "Abertas". Pró: igual ao mockup. Contra: muda o texto que você já conhece.
    - **C)** "Em andamento (abertas)". Pró: as duas palavras. Contra: rótulo longo a 360 px.
    - **D)** Mudar o mockup para "Em andamento". Pró: nada muda no sistema. Contra: o mockup aprovado muda depois da aprovação, e "Em andamento" inclui a Aceita sem o handoff concluído, o que "Abertas" talvez diga melhor.
    - Recomendação: **D**, porque "Em andamento" já está nas telas e no manual.

### Agendador do Joomla na AL_XAVIER

13. **O agendador não está rodando.** Na instalação de 18/12, as tarefas do agendador do Joomla (limpeza das sessões, aviso de atualização e a dos bloqueios do Prometheus) estavam com a próxima execução parada em 4 e 5/12. Sem o agendador, a cópia do ticket médio não sai em 01/01. O passo A-04 não depende disso, porque a tarefa se roda à mão.
    - **A)** Ligar o executor por visitas do Joomla (o "Lazy Scheduler" das Opções do agendador e o plugin dele). Pró: sem nada fora do Joomla; roda a cada página aberta. Contra: sem ninguém usando o sistema, não roda.
    - **B)** Tarefa agendada do Windows que chama `scheduler:run` no contêiner a cada hora. Pró: roda mesmo sem visitas. Contra: mais uma peça fora do Joomla, na AL_XAVIER.
    - **C)** Cron dentro do contêiner do Joomla. Pró: tudo no Docker, igual à produção. Contra: a imagem oficial não tem cron; precisa de outro serviço no `compose.yaml`.
    - **D)** Investigar primeiro por que parou e só depois escolher. Pró: entende a causa. Contra: até lá, nada roda.
    - Recomendação: **A**, porque resolve na AL_XAVIER em minutos e se desfaz nas Opções; a produção decide o seu na entrega dela.

## 6. Desvios conhecidos

Já listados, para não contarem como falha; se algum incomodar, vira achado.

1. **Item do handoff e valores de domínio no Histórico** pelo código, não pelo nome (PEN-220, sem decisão).
2. **Janela "Dispensar" da evidência pela URL direta** abre; só a gravação é recusada (passo E-03). O controle é do servidor.
3. **Tarefa do agendador criada pelo script do plugin da ficha**, e não pelo script do pacote, como a especificação diz. O efeito é o mesmo: a atualização a cria se não existe, e a desinstalação do pacote (que desinstala o plugin) a apaga.
4. **Motivo da troca pelo serviço das Prospecções**, e não pelo evento do aceite, como a especificação diz: não há evento do aceite da execução; o aceite já chamava o serviço.
5. **Recusa do parceiro com a lista de erros repetida.** Na recusa da Proposta e das Empresas, a lista de erros do formulário também diz "Corrija os campos (1): Parceiro" (ou "Empresa"). O "→ Ir" leva ao campo certo.
6. **Tarefa "Encerrar bloqueios de edição sem sinal de vida"** aparece sem o prefixo "Prometheus:", como desde a entrega 1.
7. **Dispensa do "Potencial de PI" concedida antes do 1.3.1** não cobre o item novo "Cláusula de propriedade intelectual acordada": com o potencial em Sim e sem a cláusula, o item novo aparece pendente, e pede a cláusula ou uma dispensa própria.
8. **Parâmetro aberto para edição na hora da rotina anual:** a cópia fica para o dia seguinte (uma linha no log `prometheus.php`), e sai do mesmo jeito, desde 01/01.

## 7. O que ainda não é cobrado

Igual à seção 7 de `entrega-3b.md`. Também a lista pessoal completa ("Meu painel", com alertas e carga) e o alerta da revisão anual do ticket, da entrega 6.

## 8. Artigos do manual que mudaram (PEN-199)

O markdown do manual foi atualizado nas tarefas 3.29 a 3.33 e vale como a nota da versão para a carga da wiki:

- `docs/processo/04-subprocessos.md`: seções 4.3 (Valor da prospecção no quadro, aviso do ticket depois do envio, ticket por ano civil), 4.5 (parceiros, cláusula de PI) e 4.7 (evidência sem dispensa, "Encerrar a prospecção");
- `docs/processo/05-processos-de-apoio.md`: seção 5.1 (motivo da troca do responsável);
- `docs/processo/07-artefatos-e-ferramentas.md`: a permissão "Encerrar a prospecção".

## Resultado da verificação (18/12/2026)

O Bruno percorreu o roteiro em 18/12/2026: os 32 passos passaram. Respostas às 13 perguntas da seção 5: **1A 2B 3A 4B 5B 6B 7B 8B 9B 10B 11A 12D 13A**. As mudanças viram o segundo acabamento da 3b (ADR 0021, `docs/especificacoes/2026-12-18-acabamento-3b-2.md`). A 13A já estava assim: nada mudou na AL_XAVIER.

## 9. Ao terminar

Responda na conversa com os números que falharam e o que viu, e as respostas da seção 5 no formato "1A 2B…". Os passos que passarem viram testes na tarefa 3.28, com os da 3b.
