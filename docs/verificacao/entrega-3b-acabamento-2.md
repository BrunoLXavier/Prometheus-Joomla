# Roteiro de verificação do segundo acabamento da rodada 3b (pacote 1.3.2)

## 1. Objetivo

Conferir na AL_XAVIER se o pacote 1.3.2 faz o que a especificação do segundo acabamento da 3b pede (`docs/especificacoes/2026-12-18-acabamento-3b-2.md`, Critérios de aceite), com as suas respostas de 18/12/2026 (1A 2B 3A 4B 5B 6B 7B 8B 9B 10B 11A 12D 13A, ADR 0021):

- cancelar a vigência do ano seguinte do ticket médio não passa a anterior de 31/12;
- a delegação da execução não se faz ao próprio responsável atual;
- o Histórico mostra a troca do responsável pela execução com rótulo próprio;
- a empresa principal nunca é também vinculada nem parceira de pesquisa, desenvolvimento e inovação (PD&I);
- "Só as minhas" traz também as prospecções que a conta registrou;
- o aviso do ticket médio se marca por pessoa;
- "Encerrar a prospecção" é só do Líder Responsável e da Coordenação;
- a cláusula de propriedade intelectual (PI) com o potencial em Não aparece como "Não se aplica".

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

As mesmas das verificações da 3b (seção 2.2 de `entrega-3b.md`), com a senha que você digitou nelas. Nenhuma conta nova.

| Conta | Nome | Grupo | Uso nesta rodada |
| --- | --- | --- | --- |
| `admin.teste@exemplo.invalid` | Administrador Fictício | Administrador do sistema | versões, permissões, parâmetros, e-mail na Configuração Global, grupos de `pmo.teste` |
| `coord.teste@exemplo.invalid` | Coordenação Fictícia | Coordenação | exceções da preparação, delegação da execução, e-mail do ticket |
| `lider1.teste@exemplo.invalid` | Líder Fictício Um | Líder Responsável | Líder das prospecções S-1 a S-3; responsável pela execução da S-3 antes da troca |
| `lider2.teste@exemplo.invalid` | Líder Fictício Dois | Líder Responsável | novo responsável pela execução da S-3; Líder da S-4 |
| `pmo.teste@exemplo.invalid` | PMO Fictício | PMO de PDI | conta sem colaborador que registra a S-4; grupo sem "Encerrar a prospecção"; Coordenação por um tempo nos passos T-03 e T-04 |
| `leitor.teste@exemplo.invalid` | Leitor Fictício | Leitor | conta sem colaborador e sem demanda registrada |

### 2.3 Dados fictícios (preparar antes dos passos, depois da atualização)

Na instalação de 18/12/2026, a AL_XAVIER tinha 0 prospecções: os dados abaixo se criam do zero. Valores em reais; textos livres em frases curtas como "Teste fictício de verificação". Nenhum documento, CPF ou dado pessoal real.

Como `admin.teste`:

1. Prometheus › Cadastros › Empresas: confira que existem a ABI e a GDT. Se faltar alguma, crie como na seção 2.3 de `entrega-3b.md`.
2. Prometheus › Cadastros › Colaboradores: confira que `lider1.teste`, `lider2.teste` e `coord.teste` têm colaborador ativo, apto a conduzir e a executar, com a área SCF como principal (se faltar, crie como na seção 2.3 de `entrega-3b.md`), e que `pmo.teste` e `leitor.teste` **não** têm colaborador.

Como `lider1.teste`, em Entrada › Registrar demanda, registre **três** demandas: porta 1, data de hoje, empresa ABI, descrição "Demanda fictícia da verificação do segundo acabamento da 3b". Anote o código de cada uma com o apelido da tabela abaixo.

Como `pmo.teste`, registre **uma** demanda do mesmo jeito, com a empresa GDT. A tela pede o "Líder Responsável", porque a conta não tem colaborador: escolha Líder Fictício Dois. Essa é a **S-4**.

Como `coord.teste`, leve cada uma ao status da tabela pelo botão **Mudar como exceção** do quadro, com o motivo "Preparação da verificação do segundo acabamento da 3b (fictício)":

| Apelido | Registrada por | Status depois da preparação | Para que serve |
| --- | --- | --- | --- |
| **S-1** | `lider1.teste` | Demanda(s) identificada(s) | aviso do ticket por pessoa |
| **S-2** | `lider1.teste` | Proposta em elaboração | cláusula "Não se aplica" e quem encerra |
| **S-3** | `lider1.teste` | Aceita | delegação ao responsável atual e troca no Histórico |
| **S-4** | `pmo.teste` (Líder: `lider2.teste`) | fica em Triagem | "Só as minhas" de quem registrou |

Ainda como `coord.teste`, na S-3: "Delegar a execução", área SCF, "Designar" na linha de Líder Fictício Um (o Sugerido). Como `lider1.teste`, em Minhas delegações, aceite. A S-3 fica Aceita com a execução com Líder Fictício Um.

### 2.4 Menu

Igual ao do primeiro acabamento. Nada de menu novo.

## 3. Passos

### 3.1 Atualização

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| U-01 (`RR-03`) | Como `admin.teste`: Sistema › Gerenciar › Extensões, filtre por "prometheus". | Pacote Prometheus 1.3.2; Prospecções 1.4.2, Regras 1.4.2, Delegação 1.1.2, Auditoria 1.2.3, biblioteca 1.2.4; as outras como no 1.3.1. Tudo ativo. || Passou (agente, 21/12/2026), com a conta Super Users: o `admin.teste` (Administrador do sistema) recebe 403 em Extensões, porque o núcleo nega o `com_installer` ao grupo Administrator (texto do roteiro). Versões como o esperado, todas ativas. |
| U-02 (`RN-21`) | Na lista de Prospecções, botão da engrenagem no canto direito da barra ("Opções", ou "Options"), aba das permissões. Olhe a ação "Encerrar a prospecção" em cada grupo. | Permitida só para o Líder Responsável e a Coordenação; nos outros grupos, não permitida (herdado). Se a seção 4 disser que a regra estava mudada antes da atualização, ela fica como estava, e o log o registra (seção 5, pergunta 3). || Passou (agente, 21/12/2026): permitida só para Líder Responsável e Coordenação ("Allowed"); nos outros grupos "Not Allowed (Inherited)". |
| U-03 (`RR-03`) | Prometheus › Regras › Parâmetros › `prospeccao.ticket_medio_referencia`. | As vigências estão como antes da atualização (a de 2026, e a de 2027 se você a criou na verificação anterior). || Passou (agente, 21/12/2026): só a de 2026 (R$ 400.000,00, até 2026-12-31), sem mudança na atualização (`modified` da instalação do 1.3.1). |

### 3.2 Vigência anual (decisão 2B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| V-01 (`RN-11`) | Como `admin.teste`, no parâmetro do ticket médio: se não houver vigência agendada para 01/01/2027, "Nova vigência" de R$ 420.000,00 a partir de 01/01/2027, motivo "Vigência fictícia de 2027", e salve. Olhe a coluna "Até" da de 2026. Depois cancele a de 2027 (na linha da agendada), com o motivo "Cancelamento fictício". | Com a de 2027 agendada, a de 2026 vai até 31/12/2026. Depois do cancelamento: "A vigência de 01/01/2027 foi cancelada. A de 2026 continua até 31/12/2026; em 01/01/2027 a cópia automática cria a do ano novo, se ninguém criar antes." A de 2026 continua até 31/12/2026, não até o fim da cancelada (seção 5, pergunta 8). || Passou (agente, 21/12/2026): com a de 2027 agendada, a de 2026 vai até 2026-12-31; a mensagem do cancelamento é a esperada e a de 2026 continua até 2026-12-31. O cancelamento fica no bloco "Cancelar vigência agendada" abaixo da tabela, não na linha (texto do roteiro); datas em AAAA-MM-DD no Joomla descartável (pt-BR copiado do en-GB). |
| V-02 (`RN-11`) | Parâmetro `bloqueio.expira_minutos` (sem a marca anual): "Nova vigência" com o valor 20, a partir de 01/03/2027; salve; depois cancele-a. No fim, nada fica diferente do que era. | Ao agendar, a vigência que vale passa a ir até a véspera de 01/03/2027. Ao cancelar: "Vigência cancelada." e a anterior volta a valer sem fim ("Até" vazio), como antes do 1.3.2. || Passou (agente, 21/12/2026): agendada, a atual vai até 2027-02-28; cancelada, "Vigência cancelada." e "Até" vazio. |
| V-03 (`RN-11`, opcional, em 02/01/2027 ou depois) | Abra o parâmetro do ticket, se a AL_XAVIER estiver ligada na virada do ano e ninguém criou a de 2027. | Existe a vigência de 01/01/2027 a 31/12/2027 com o valor de 31/12/2026, motivo "Cópia automática da vigência de 2026", "Por" Sistema. A cópia com a data forjada foi conferida pelo agente (seção 4). || Simulado (agente, 21/12/2026): a rotina anual chamada por um script em `cli/` com hoje = 01/01/2027 criou a vigência de 01/01/2027 a 31/12/2027, R$ 400.000,00, "Cópia automática da vigência de 2026", Por Sistema. |

### 3.3 Cláusula de PI (decisão 10B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| Q-01 (`RF-PRO-014`) | Como `lider1.teste`, abra a S-2 (Proposta em elaboração, Proposta ainda vazia) e olhe o quadro "Para chegar a Em avaliação". | O "Potencial de PI" e a "Cláusula de propriedade intelectual acordada" estão pendentes (seção 5, pergunta 5); "Mudar para Em avaliação" fica desabilitado. || Passou (agente, 21/12/2026): 0 de 5, o potencial e a cláusula pendentes, "Mudar para Em avaliação" desabilitado. |
| Q-02 (`RF-PRO-014`) | Na S-2, Proposta, "Editar": prazo 8, bolsistas 0, potencial de PI "Não", link `https://exemplo.invalid/registro/s2`; salve. Olhe o quadro. | A cláusula aparece entre os feitos, com a etiqueta "Não se aplica" e a linha "O potencial de propriedade intelectual é Não.", e conta no "N de M feitos" (seção 5, pergunta 2). || Passou (agente, 21/12/2026): 5 de 5, a cláusula nos feitos com "Não se aplica" e "O potencial de propriedade intelectual é Não.". |
| Q-03 (`RF-PRO-014`) | Proposta de novo: potencial "Sim", sem cláusula; salve. Depois escreva a cláusula ("Cláusula fictícia de PI") e salve. | Com "Sim" e sem a cláusula, ela fica pendente, com "Preencher", e "Mudar para Em avaliação" fica desabilitado. Com a cláusula, ela vai aos feitos com o texto. Não mude o status: a S-2 continua em Proposta em elaboração para o passo E-01. || Passou (agente, 21/12/2026): com Sim e sem cláusula, 4 de 5, a cláusula pendente com "Preencher" e o botão desabilitado; com a cláusula, 5 de 5 com o texto. Status não mudou. |

### 3.4 Quem encerra (decisão 9B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| E-01 (`RN-21`) | Como `pmo.teste`, abra a S-2. Olhe o quadro. Depois abra pela URL direta `index.php?option=com_prometheus_prospeccoes&task=prospeccao.edit&layout=secao&secao=encerramento&para=desistencia&tmpl=component&id=<número da S-2>`. | O PMO edita as seções, mas não vê "Registrar desistência" no quadro. A URL direta volta à ficha com "Você não tem permissão para esta mudança de status." e não grava nada. || Passou (agente, 21/12/2026): o PMO abre as seções, não vê "Registrar desistência"; a URL direta volta à ficha com "Você não tem permissão para esta mudança de status." e nada muda. |
| E-02 (`RN-21`) | Como `lider1.teste` e depois como `coord.teste`, abra a S-2. Clique em "Registrar desistência" e feche a janela sem confirmar. | Os dois veem o "Registrar desistência", e a janela abre. Nada muda na S-2. || Passou (agente, 21/12/2026): os dois veem o botão e a janela abre; fechada sem confirmar, a S-2 continua em Proposta em elaboração, sem check-out. |

### 3.5 Delegação da execução (decisões 4B e 5B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| D-01 (`RN-35`) | Como `coord.teste`, na S-3 (Aceita, execução com `lider1.teste`): "Delegar a execução", área SCF. Olhe a fila. | Aviso "A execução está com Líder Fictício Um desde <data>. Uma nova delegação aceita troca o responsável."; campo "Motivo da troca do responsável". A linha de Líder Fictício Um tem "Responsável atual", a carga e, no lugar do "Designar", "Já é o responsável: não se escolhe de novo". Ela também tem "Sugerido", e as outras linhas dizem "Exige justificativa" (seção 5, pergunta 7). || Passou (agente, 21/12/2026), com ressalva: entrando pelo botão da ficha, a S-3 (sem área, porque chegou à Aceita pela preparação) mostra "Sistemas Ciberfísicos Avançados" já escolhida, mas a fila sai sem área, só com Líder Fictício Um; é preciso escolher outra área e voltar à SCF. Com a SCF, tudo como o esperado (aviso, campo do motivo, "Responsável atual", "Sugerido", "Já é o responsável…", os outros com "Exige justificativa"). |
| D-02 (`RN-35`, opcional) | Na mesma tela, escreva o motivo e a justificativa. Com F12 (Elementos), no botão "Designar" da linha de Líder Fictício Dois, troque o `value` pelo número do colaborador de Líder Fictício Um (coluna ID de Prometheus › Cadastros › Colaboradores) e clique nele. | Recusa no alto: "Esta pessoa já é o responsável pela execução desta prospecção: escolha outra pessoa da fila." Nada é delegado. || Passou (agente, 21/12/2026): recusa "Esta pessoa já é o responsável pela execução desta prospecção: escolha outra pessoa da fila."; nenhuma delegação nova. |
| D-03 (`RN-35`, `RF-DEL-007`) | Recarregue a tela. Motivo "Troca fictícia: o responsável saiu de férias longas", justificativa qualquer, "Designar" Líder Fictício Dois. Como `lider2.teste`, Minhas delegações, aceite. Abra o Histórico da S-3. | Delegação feita; e-mail a `lider2.teste`. Depois do aceite, o cabeçalho da S-3 mostra Líder Fictício Dois na execução. O Histórico tem **uma** linha "Troca do responsável pela execução: Líder Fictício Um → Líder Fictício Dois", com o motivo na coluna Motivo, e nenhuma linha "Alteração" do responsável para essa troca. || Passou (agente, 21/12/2026): delegada, e-mail a `lider2.teste` no Mailpit; depois do aceite, "Execução Líder Fictício Dois"; uma linha "Troca do responsável pela execução: Líder Fictício Um → Líder Fictício Dois" com o motivo e nenhuma "Alteração" na troca. O Histórico foi aberto como `coord.teste` (o Líder não tem o botão Histórico). |
| D-04 (`RN-35`) | Como `admin.teste`, Prometheus › Auditoria (trilha): filtre a Ação por "Troca do responsável pela execução" e abra a linha. | A linha da S-3 aparece; o detalhe mostra o motivo e a "Pessoa" antes (Líder Fictício Um) e depois (Líder Fictício Dois). || Passou (agente, 21/12/2026): a linha da S-3 aparece; o detalhe tem o motivo e Pessoa Líder Fictício Um → Líder Fictício Dois. |

### 3.6 Empresa da prospecção (decisão 6B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| P-01 (`C21`) | Como `lider1.teste`, na S-2, abra a seção Empresa ("Editar"). | Não há campo para trocar a empresa principal (só o papel dela). A recusa ao gravar como principal uma vinculada ou parceira foi conferida pelo agente (seção 4 e seção 6, desvio 1). || Passou (agente, 21/12/2026): a seção Empresa só tem "Papel da empresa" (o botão era "Preencher", porque o papel estava vazio). |

### 3.7 Filtro "Minhas" (decisão 7B)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| L-01 (`RF-ACO-001`) | Como `pmo.teste` (sem colaborador), lista de Prospecções: "Minhas" = "Só as minhas", Situação "Todas". | Aparece a S-4, que ele registrou, e só ela (seção 5, pergunta 1). || Passou (agente, 21/12/2026): só a S-4. |
| L-02 (`RF-ACO-001`) | Como `lider2.teste`, "Só as minhas" com Situação "Todas". | Aparecem a S-3 (responsável pela execução desde o D-03) e a S-4 (Líder). || Passou (agente, 21/12/2026): a S-3 e a S-4. |
| L-03 (`RF-ACO-001`) | Como `leitor.teste`, "Só as minhas". | Lista vazia com "Nenhuma prospecção em que você seja o Líder, o responsável pela execução ou quem registrou a demanda. Tire o filtro Minhas para ver todas." || Passou (agente, 21/12/2026): lista vazia com o texto esperado. |
| L-04 (`RF-ACO-001`, 12D) | Qualquer conta, lista de Prospecções sem mexer nos filtros. | A Situação padrão continua "Em andamento". || Passou (agente, 21/12/2026): "Em andamento" para `lider1`, `coord` e `leitor`. |

### 3.8 Aviso do ticket por pessoa (decisão 8B)

Antes deste bloco, apague as mensagens do Mailpit.

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| T-01 (`RN-11`) | Como `admin.teste`: Sistema › Configuração global › Servidor › "Enviar e-mail" = Não. Como `lider1.teste`, na S-1, Solução técnica: faixa mínima R$ 380.000,00, faixa máxima R$ 520.000,00, prazo 10 meses; salve. | A gravação fica. A ficha diz que a faixa passa do ticket "mas o aviso por e-mail não saiu para a única pessoa da Coordenação" (ou "para N das N pessoas", se o grupo tiver mais contas ativas) e que será tentado de novo. Nenhum e-mail no Mailpit. || Passou (agente, 21/12/2026) (a Configuração global foi mudada com Super Users: o `admin.teste` recebe 403 nela, texto do roteiro): gravou, aviso "não saiu para a única pessoa da Coordenação", nenhum e-mail. |
| T-02 (`RN-11`) | "Enviar e-mail" = Sim. Na S-1, abra a Solução técnica e salve sem mudar nada. | Sai o aviso a cada conta ativa da Coordenação ("…: estimativa acima do ticket médio" no Mailpit); a ficha diz que a Coordenação recebeu o aviso, e o Histórico tem "Sistema · Aviso por e-mail". || Passou (agente, 21/12/2026): um e-mail a `coord.teste` ("AEI-001/2026: estimativa acima do ticket médio"), "a Coordenação recebeu o aviso", Histórico com "Sistema · Aviso por e-mail". |
| T-03 (`RN-11`) | Como `admin.teste`, ponha `pmo.teste` também no grupo Coordenação (Usuários › `pmo.teste` › Grupos atribuídos). Como `lider1.teste`, salve a Solução técnica da S-1 de novo, sem mudar a faixa. | Só `pmo.teste` recebe o e-mail: quem já recebeu não recebe de novo a mesma faixa (seção 5, pergunta 4). || Passou (agente, 21/12/2026): só `pmo.teste` recebeu (o `admin.teste` mudou os grupos sem problema). |
| T-04 (`RN-11`) | Na S-1, faixa máxima R$ 600.000,00; salve. Depois salve de novo sem mudar. No fim, como `admin.teste`, tire `pmo.teste` do grupo Coordenação. | Na faixa maior, todas as contas da Coordenação (`coord.teste` e `pmo.teste`) recebem de novo. Na gravação seguinte, nenhum e-mail. || Passou (agente, 21/12/2026): na faixa de R$ 600.000,00, `coord.teste` e `pmo.teste` receberam; na gravação seguinte, nenhum e-mail. |

### 3.9 Celular

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| M-01 (`RI-10`) | A 360 px, no claro e no escuro: "Delegar a execução" da S-3; o Histórico da S-3; a ficha da S-2 com a cláusula "Não se aplica"; a lista com "Só as minhas"; a ficha do parâmetro do ticket depois do cancelamento. | Nenhuma tela rola na horizontal. || Passou (agente, 21/12/2026): as cinco telas a 360 px, claro e escuro, com `scrollWidth` 345 (≤ 360). |

## 4. Conferido pelo agente

| Critério | Como foi conferido |
| --- | --- |
| Tarefas 3.35 a 3.39 (Joomla descartável) | Cada tarefa foi conferida num Joomla 6.2.2 descartável (MariaDB 11.8, pt-BR por cópia do en-GB, fuso America/Sao_Paulo), com o pacote 1.3.1 (SHA-256 `b27f0b6d…aa68`) instalado e o código da tarefa por cima, com Playwright a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal; relatórios em `.superpowers/sdd/2026-12-18-acabamento-3b-2/task-3.3*-report.md`. 3.35: "Só as minhas" com o Líder, com quem só registrou, com a conta sem colaborador que registrou e com a que não registrou nada (texto novo); cláusula "Não se aplica" com o potencial Não (5 de 5, e a mudança para Em avaliação passa), pendente com Sim sem cláusula e com o potencial vazio; recusas da parceira que é a principal ou vinculada e da vinculada que é parceira; o `empresa_id` forjado nas seções Empresa e Proposta ignorado (a principal não muda). 3.36: com um SMTP falso que recusa uma pessoa, as outras ficam marcadas e a ficha diz "não saiu para 1 das 3 pessoas"; a gravação seguinte manda só a quem faltou; a mesma faixa não manda nada; a faixa maior manda a todos; duas gravações simultâneas mandam um e-mail por pessoa; Coordenação vazia e com uma pessoa só; faixa avisada no 1.3.1 sem marcas não reenvia. 3.37: instalação limpa com o Encerrar só nos grupos 11 e 12; atualização do 1.3.1 sem mudança do Administrador tira os outros grupos, uma vez só; com a regra mudada à mão (Leitor negado, ou Mercado tirado), a regra fica e o log registra; tela de permissões nos dois casos. 3.38: o responsável atual sem "Designar"; o POST forjado para ele recusado, com e sem motivo; a troca com uma linha só na trilha, "Troca do responsável pela execução: … → …", também em en-US e es-ES; o filtro da Auditoria pela ação nova. 3.39: cancelar a de 2027 deixa a de 2026 até 31/12/2026 com a mensagem nova; a rotina em 01/01/2027 cria a cópia; o parâmetro sem a marca cancela como antes; os casos-limite do domínio (cancelada no meio do ano, outra depois da cancelada, cancelada sem fim, anterior de vários anos). |
| `RR-03`, atualização 1.3.1 → 1.3.2 (Joomla descartável novo `conf340`, 21/12/2026) | Pacote 1.3.1 de `_scratch`, SHA-256 `b27f0b6d7481bc916cb2feca16c0bbe7c130fb0b2dda8cd09f5a3afc04d7aa68` (o do `5d291f5`, instalado na AL_XAVIER). Contas criadas pela CLI antes do pacote e postas nos grupos por SQL; SMTP no Mailpit. Pela tela, com Playwright: as empresas ABI e GDT, três colaboradores (os dois Líderes e a Coordenação, aptos a conduzir e executar, área SCF) e três demandas da ABI registradas pelo Líder, levadas pela exceção da Coordenação a Em avaliação, Demanda(s) identificada(s) e Proposta em elaboração. Na primeira: Solução técnica de R$ 380.000,00 a R$ 540.000,00 (aviso enviado e faixa marcada), Comercial com a fonte igual ao Valor, Proposta com PI Sim e cláusula, aceite (Aceita), contrato com as receitas de 2026 e 2027, delegação da execução ao Líder e o aceite dele. Na segunda (etapa 3): faixa de R$ 420.000,00 a R$ 560.000,00, acima do ticket, aviso enviado. Na terceira: Proposta com PI Não. Atualização para o 1.3.2 pela CLI (www-data, `umask 022`): "Extension installed successfully". Foto do banco antes e depois (`mariadb-dump --skip-extended-insert --order-by-primary --no-create-info` por tabela, 126 antes e 127 depois, comparadas por `comm`): mudou só o previsto, na tabela da seção "Comparação" abaixo. Instalar o 1.3.2 de novo por cima: contagens iguais em todas as 127 tabelas; só mudam o id da biblioteca (274 → 275), os `params` do pacote (data do registro da instalação) e os itens do menu de componentes recriados; nenhuma marca nem semente duplicada. |
| Passeio depois da atualização (mesmo Joomla descartável) | A Aceita mostra "Execução Líder Fictício Um"; a da etapa 3 tem "4 de 4 feitos" e o aviso "foi avisada por e-mail em …"; gravar de novo a Solução técnica dela não manda e-mail (a faixa avisada no 1.3.1 conta como avisada a todos, pergunta 6) e não grava marca; a de PI Não tem "5 de 5", com a cláusula "Não se aplica"; "Delegar a execução" da Aceita mostra o Líder como "Responsável atual" e "Sugerido", sem "Designar", e os outros dois com "Designar"; "Só as minhas" do Líder traz as três, e a conta sem colaborador nem demanda vê o texto novo. Fichas a 1280 e 360 px, claro e escuro, sem rolagem horizontal. |
| Checks do repositório (commit do pacote) | `php -l` sem erro, phpcs 0, PHPStan sem erros, Deptrac (0 violações, 0 sem cobertura), PHPMD 0 (cache apagado), `verificar-*` (núcleo intocado, linhas, idiomas, telas com 0 exceções, manifestos, atualizações SQL de 10 componentes), `composer audit` sem avisos, `montar-pacote.sh 1.3.2` e testes de unidade (461) verdes. A integração fica com o CI: o código não mudou nesta tarefa. Pacote 1.3.2: SHA-256 `65f8487d926848f319f8573ed03aa07618338f958af490443fa1beab689b6c94`, o mesmo em duas montagens. |
| Verificação dos passos pelo agente (Joomla descartável, Playwright) | Em 21/12/2026, a pedido do Bruno, num Joomla 6.2.2 descartável novo (projeto `verif132`: MariaDB 11.8, Mailpit, pt-BR por cópia do en-GB, `guidedtours` desligado, fuso America/Sao_Paulo). As seis contas da seção 2.2 criadas pela CLI antes do pacote, com senha aleatória fora do repositório, e postas nos grupos por SQL; pacote 1.3.1 (SHA-256 `b27f0b6d…aa68`) e atualização para o 1.3.2 (SHA-256 `65f8487d…6c94`) pela CLI. Dados da seção 2.3 pela tela, com Playwright: empresas, colaboradores, quatro demandas e as exceções. Diferença da preparação: a exceção da Coordenação não leva à Aceita (RN-72 e RN-77, só pelo aceite), então a S-3 foi a Em avaliação pela exceção e à Aceita pelo aceite (Solução técnica, Comercial, aceite e contrato), antes da delegação. Cada passo pela tela, com a conta indicada; o D-02 trocando o `value` do botão no DOM; o V-03 simulado. Capturas a 1280 e 360 × 800 px fora do repositório. Resultado: 24 passaram e 1 simulado; achados na coluna Resultado (U-01, T-01 e T-02 com Super Users; ressalva no D-01). No log, avisos do PHP do filtro da Auditoria (`SqlField` sem `key_field` e `value_field`). |

### Comparação do banco, 1.3.1 → 1.3.2 (Joomla descartável)

| Tabela | O que mudou |
| --- | --- |
| `#__extensions` | Versões do pacote (1.3.2), das Prospecções (1.4.2), das Regras (1.4.2), da Delegação (1.1.2) e da Auditoria (1.2.3); a biblioteca reinstalada em 1.2.4 com outro id (254 → 274); os `params` do pacote com o registro da instalação novo. |
| `#__schemas` | As 4 versões de componente acima. |
| `#__menu` | 16 itens do menu de componentes recriados com ids novos (inclusive os da Busca inteligente e dos campos dos Contatos, do núcleo, com o `path` remontado). |
| `#__assets` | Só o ativo das Prospecções: `prometheus.encerrar` de `{11…20}` para `{"11":1,"12":1}`; as outras ações iguais. |
| `#__prometheus_prospeccoes_semeado` | 1 linha nova: `acl:prometheus.encerrar:lider_e_coordenacao`. |
| `#__prometheus_prospeccoes_ticket_aviso` | Tabela nova, vazia, com a chave única (prospecção, pessoa, faixa) e a chave estrangeira para a prospecção. |
| Todas as outras | Nenhuma linha mudou: prospecções (inclusive `faixa_avisada`), histórico de status, auditoria, delegações, empresas, colaboradores, filas, vigências e requisitos. |

### 4.1 Instalação na AL_XAVIER (21/12/2026)

| Item | Resultado |
| --- | --- |
| Commit instalado e SHA-256 do pacote 1.3.2 | `main` em `28d1629` (PR 100), sem alteração local; pacote montado na AL_XAVIER com SHA-256 `65f8487d926848f319f8573ed03aa07618338f958af490443fa1beab689b6c94`, igual ao esperado (21/12/2026). Antes de instalar, só leitura: 0 prospecções, 0 parceiros, 186 linhas em `#__prometheus_prospeccoes_semeado`. |
| Cópia antes (banco e arquivos) | `C:\Projetos\Prometheus-Joomla-copias\2026-12-21_1632`: `bd.sql` (1.065.376 bytes, termina em "Dump completed") e `site.tgz` (29.548.727 bytes, lido de volta sem erro), com as fotos do banco antes e depois e a saída da instalação. |
| Regra do Encerrar antes da atualização | Ativo das Prospecções (119): `prometheus.encerrar` permitido para os grupos 11 a 20, nenhum negado; o registro da instalação (params do pacote) dá esses ids aos dez perfis internos que editam. A regra era a que o pacote gravou: a atualização a restringiu. |
| Atualização pela CLI (saída) | "Extension installed successfully", sem avisos (www-data, `umask 022`). |
| Comparação do núcleo com o Joomla oficial | Joomla 6.2.0, soma oficial conferida: 0 alterados, 0 faltando, 0 sobrando; núcleo intocado. |
| Versões das extensões depois | Pacote 1.3.2, Prospecções 1.4.2, Regras 1.4.2, Delegação 1.1.2, Auditoria 1.2.3, biblioteca 1.2.4 (id 287 → 288); as outras sem mudança, todas ligadas. |
| Foto do banco antes e depois (o que mudou) | Só o previsto: versões (6 linhas em `#__extensions`, 4 em `#__schemas`); 10 itens do menu de componentes recriados; tabela nova `#__prometheus_prospeccoes_ticket_aviso`, vazia; no ativo das Prospecções (119), `prometheus.encerrar` só para os grupos 11 (Líder Responsável) e 12 (Coordenação); uma anotação nova em `#__prometheus_prospeccoes_semeado` (187); `instalado_em` nos params do pacote; 2 sessões das requisições da conferência. |
| Site e administração respondem; log sem erro | `/` e `/administrator/` respondem 200; log do contêiner sem erro desde a instalação. |
## 5. Para você responder

Responda no formato "1A 2B…". Nenhuma pergunta impede o roteiro. As letras A são o que o sistema faz hoje.

**Respostas do Bruno (21/12/2026): 1A 2A 3A 4A 5A 6A 7B 8A.** Fica como está, salvo a 7: a sugestão da fila da execução pula o responsável atual (PEN-222, no pacote 1.3.3).

### Escolhas do agente da especificação

1. **Quem registrou, em "Minhas" (escolha 1, passos L-01 a L-03).** "Quem registrou" é a conta que criou a prospecção (o registro da demanda), e não o colaborador. Por isso a conta sem colaborador que registrou a demanda (como o PMO, que escolheu outro Líder) passa a vê-la em "Só as minhas".
   - **A)** Manter: a conta que registrou. Pró: vale também para quem não é colaborador, que é quem mais registra para outro Líder. Contra: se a mesma pessoa tiver duas contas, cada uma vê só as suas.
   - **B)** Pelo colaborador da conta que registrou. Pró: liga a demanda à pessoa do cadastro. Contra: a conta sem colaborador nunca vê o que registrou.
   - **C)** As duas: a conta ou o colaborador dela. Pró: cobre os dois casos. Contra: consulta mais complexa (~20 linhas) para um caso raro.
   - **D)** Quem registrou só até a primeira delegação aceita da condução. Pró: a lista não cresce com o tempo. Contra: regra nova e mais difícil de explicar.
   - Recomendação: **A**, porque é a leitura literal da 7B e cobre a conta sem colaborador.
2. **"Não se aplica" conta como feito (escolha 2, passo Q-02).** Com o potencial de PI em Não, a cláusula aparece com "Não se aplica" e entra no "N de M feitos" (5 de 5).
   - **A)** Manter. Pró: não barra a mudança, como no mockup; o quadro tem sempre o mesmo tamanho. Contra: conta como "feito" um item que ninguém fez.
   - **B)** Mostrar, mas fora da conta (4 de 4 com a cláusula à parte). Pró: o número diz só o que se cumpriu. Contra: o total muda com a resposta do potencial.
   - **C)** Contar como feito e mostrar num grupo próprio "Não se aplica". Pró: separa de relance. Contra: grupo novo no quadro e no padrão de telas.
   - **D)** Esconder de novo, como no 1.3.1. Pró: quadro mais curto. Contra: volta atrás da 10B.
   - Recomendação: **A**, porque segue a especificação e o mockup aprovados.
3. **Encerrar na atualização (escolha 3, passo U-02).** A ação só saiu dos outros grupos porque a regra ainda era a que o 1.3.1 gravou (exatamente os grupos dos dez perfis internos que editam, Líder Responsável a Apoio Administrativo, pelos ids que o registro da instalação guarda, todos permitidos e nenhum outro grupo, permitido ou negado). Se o Administrador a tivesse mudado, ficaria, com uma linha no log.
   - **A)** Manter. Pró: não desfaz decisão do Administrador, como na evidência do aceite (11A). Contra: numa instalação mexida, a 9B pode ficar sem efeito.
   - **B)** Tirar sempre dos outros grupos. Pró: a 9B vale em toda instalação. Contra: desfaz o que o Administrador escolheu.
   - **C)** Tirar sempre e avisar o Administrador na tela da próxima entrada. Pró: ele fica sabendo. Contra: aviso novo para um caso de uma vez só.
   - **D)** Não mexer nunca na atualização; só a instalação limpa segue a 9B. Pró: a atualização nunca muda permissão. Contra: a AL_XAVIER e a produção ficariam com os dez grupos.
   - Recomendação: **A**, porque na AL_XAVIER a regra era a gravada pelo 1.3.1 (seção 4.1) e sai.
4. **Aviso marcado por pessoa e por faixa (escolha 4, passos T-03 e T-04).** A marca é da pessoa e da faixa máxima: a mesma faixa não vai duas vezes à mesma pessoa; uma faixa maior avisa de novo a todos; quem entra na Coordenação depois recebe na próxima gravação com a faixa acima.
   - **A)** Manter. Pró: ninguém recebe duas vezes a mesma faixa e ninguém da Coordenação fica sem aviso. Contra: quem entrou na Coordenação recebe um aviso de uma faixa antiga.
   - **B)** Marcar por pessoa e por prospecção, sem a faixa. Pró: um e-mail por pessoa por prospecção. Contra: a faixa que sobe muito não avisa ninguém de novo.
   - **C)** Avisar de novo só quando a faixa sobe mais que um percentual (parâmetro). Pró: menos e-mails em ajustes pequenos. Contra: parâmetro novo e regra nova.
   - **D)** Não avisar quem entrou na Coordenação depois do primeiro envio da faixa. Pró: ninguém recebe aviso velho. Contra: a pessoa nova não sabe da faixa acima do ticket.
   - Recomendação: **A**, porque é a 8B como a especificação a descreve.

### Escolhas do agente nas tarefas

5. **Cláusula com o potencial de PI vazio (passo Q-01).** Antes do 1.3.2, com o potencial ainda não respondido, a cláusula ficava escondida e contava como cumprida. Agora o "Não se aplica" vale só com o potencial em Não; com o potencial vazio, a cláusula aparece pendente, ao lado do próprio potencial, também pendente. A mudança já era barrada pelo potencial, então nada passa a ser recusado por isso.
   - **A)** Manter: pendente com o potencial vazio. Pró: o quadro diz a verdade (ainda não se sabe se se aplica) e tem sempre 5 itens. Contra: dois pendentes para uma só resposta.
   - **B)** "Não se aplica" também com o potencial vazio. Pró: um pendente só. Contra: diz que não se aplica antes de alguém responder.
   - **C)** Esconder a cláusula até o potencial ser respondido. Pró: quadro mais curto no começo. Contra: o total muda de 4 para 5 depois da resposta.
   - **D)** Mostrar a cláusula como "Depende do potencial de PI", nem feita nem pendente. Pró: explica o porquê. Contra: estado novo no quadro e no padrão de telas.
   - Recomendação: **A**, porque não afirma nada que ninguém respondeu e não muda o que a transição exige.
6. **Faixa já avisada no 1.3.1 (passeio da seção 4).** O 1.3.1 marcava a faixa avisada na prospecção, sem saber quem recebeu. Na atualização, uma faixa já avisada conta como avisada a todos: ninguém recebe de novo. Quem entrou na Coordenação depois desse aviso só recebe quando a faixa mudar.
   - **A)** Manter. Pró: ninguém recebe de novo o que já recebeu. Contra: a pessoa nova na Coordenação fica sem o aviso daquela faixa.
   - **B)** Na atualização, gravar as marcas para a Coordenação de hoje. Pró: o estado fica igual ao do 1.3.2. Contra: marca como avisado quem talvez não tenha recebido.
   - **C)** Ignorar o aviso do 1.3.1 e mandar de novo a todos na próxima gravação. Pró: todos recebem com certeza. Contra: e-mail repetido a quem já recebeu.
   - **D)** Mandar só a quem entrou na Coordenação depois da data do aviso antigo. Pró: o mais preciso. Contra: depende da data de entrada no grupo, que o Joomla não guarda.
   - Recomendação: **A**, porque a AL_XAVIER tem poucas faixas avisadas e a próxima mudança de faixa avisa todos.
7. **Sugerido quando o Líder é o responsável atual (passo D-01, PEN-222).** A fila da execução sugere o Líder primeiro (decisão 4A). Se o Líder já é o responsável atual, a linha dele fica sem "Designar" (4B), mas continua com "Sugerido": ninguém escolhível é o sugerido, e toda troca pede a justificativa do desvio da fila, além do motivo da troca.
   - **A)** Manter. Pró: a regra da sugestão não muda. Contra: toda troca, nesse caso, pede dois textos.
   - **B)** A sugestão pula o responsável atual e cai no primeiro da fila pela regra de sempre. Pró: a troca normal não pede justificativa. Contra: ~15 a 30 linhas na regra da fila (palpite), mais os testes.
   - **C)** Sem sugerido nesse caso, e sem pedir a justificativa. Pró: um texto só, o motivo. Contra: perde a ordem da fila como referência.
   - **D)** Pedir só o motivo da troca, que já explica a escolha, sempre que houver responsável atual. Pró: um texto só em toda troca. Contra: a justificativa do desvio da fila deixa de existir na troca.
   - Recomendação: **B**, porque a decisão 4B tirou o responsável atual da escolha, e a sugestão deveria acompanhar.
8. **Até onde a anterior volta no cancelamento anual (passo V-01).** A especificação diz que a anterior volta até 31/12 do ano dela, "nunca além do início da cancelada". O agente leu como "nunca além do **fim** da cancelada": a anterior vai a 31/12 do ano dela, mas não passa de onde a cancelada terminava. Nos casos da especificação (cancelar a de 2027 inteira) dá o mesmo; muda só num caso raro, uma vigência agendada para o meio do ano e cancelada, em que a outra leitura deixaria um intervalo sem vigência.
   - **A)** Manter: limitada pelo fim da cancelada. Pró: nunca fica intervalo sem vigência. Contra: difere da letra da especificação.
   - **B)** Limitada pelo início da cancelada. Pró: a letra da especificação. Contra: no caso raro, a anterior termina onde a cancelada começaria e fica um buraco até a seguinte.
   - **C)** Sempre 31/12 do ano da anterior, sem limite. Pró: regra mais simples. Contra: pode passar por cima de uma vigência agendada depois da cancelada.
   - **D)** Proibir cancelar vigência anual que não comece em 01/01. Pró: o caso raro deixa de existir. Contra: recusa nova; perde o desfazer de um erro.
   - Recomendação: **A**, porque dá o resultado da especificação nos casos dela e evita o buraco no caso raro.

## 6. Desvios conhecidos

Já listados, para não contarem como falha; se algum incomodar, vira achado.

1. **Recusa da principal sem tela (6B).** Nenhuma tela troca a empresa principal, e o `empresa_id` forjado nas seções é descartado antes de chegar à regra. A conferência fica no domínio, usada pela Proposta e pelas Empresas; no caminho da principal (a criação) ela nunca recusa, porque a prospecção nova não tem vinculada nem parceira. As mensagens "Empresa principal: … não pode ser também a principal" não aparecem em nenhuma tela hoje.
2. **Falha do e-mail para uma pessoa só** não se simula com o Mailpit, que aceita tudo: os passos T-01 a T-04 conferem a falha de todos e o envio a quem falta. A falha de uma pessoa foi conferida pelo agente com um servidor de e-mail falso (seção 4).
3. **Troca do responsável feita no 1.3.1** continua no Histórico como "Alteração", como foi gravada; não há migração de dados.
4. **"Quem saiu → quem entrou" só no Histórico da ficha.** A lista geral da Auditoria e o CSV mostram só o rótulo da ação; o detalhe do evento tem os nomes.
5. **Nome gravado no evento da troca.** Se o nome do colaborador mudar no cadastro depois, a trilha mostra o nome do dia da troca.
6. **Item do handoff e valores de domínio no Histórico** pelo código, não pelo nome (PEN-220, sem decisão).
7. **Linha "Aviso por e-mail" do Histórico só quando todos receberam.** Numa tentativa em que o aviso do ticket sai só para parte da Coordenação, os e-mails que saíram ficam registrados só na marca de cada pessoa (com a hora do envio), sem linha na trilha; a linha "Sistema · Aviso por e-mail" entra quando a última pessoa recebe.
8. **Os desvios 3, 5 e 6 do roteiro do primeiro acabamento** continuam (tarefa do agendador criada pelo plugin da ficha; lista de erros repetida na recusa do parceiro; tarefa dos bloqueios sem o prefixo "Prometheus:").

## 7. O que ainda não é cobrado

Igual à seção 7 de `entrega-3b-acabamento.md`.

## 8. Artigos do manual que mudaram (PEN-199)

O markdown do manual foi atualizado nas tarefas 3.35 a 3.40 e vale como a nota da versão para a carga da wiki:

- `docs/processo/04-subprocessos.md`: a estimativa rápida da etapa 3 (o aviso do ticket marcado por pessoa e por faixa: só quem faltou recebe de novo, a ficha diz para quantas pessoas não saiu, e uma faixa maior avisa todos de novo); a seção Proposta da etapa 5 (a cláusula de PI com "Não se aplica" e contada como feita com o potencial em Não, e pendente com o potencial sem resposta); Quadro 35 (Encerrar a prospecção só do Líder Responsável e da Coordenação);
- `docs/processo/05-processos-de-apoio.md`: Quadro 39 (delegar o responsável pela execução sem o responsável atual, e a troca no Histórico);
- `docs/processo/07-artefatos-e-ferramentas.md`: o filtro "Minhas" da lista de Prospecções (Líder, responsável pela execução ou a conta que registrou a demanda) e o item 8 dos Parâmetros (renovação anual do ticket médio e o cancelamento da versão do ano seguinte, que devolve a anterior só até 31/12 do ano dela).

## 9. Ao terminar

Responda na conversa com os números que falharam e o que viu, e as respostas da seção 5 no formato "1A 2B…". Os passos que passarem viram testes na tarefa 3.28, com os da 3b e do primeiro acabamento.
