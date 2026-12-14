# Roteiro de verificação da entrega 3, rodada 3a (Entrada: Triagem e Apresentação)

## 1. Objetivo

Conferir na AL_XAVIER se a rodada 3a do Prometheus em Joomla (pacote 1.2.0) faz o que a especificação aprovada pede (`docs/especificacoes/2026-12-11-entrega-3a-entrada.md`, Critérios de aceite). Cada linha é um passo: faça a ação, compare com o esperado e marque **Passou** ou **Falhou**. O que falhar vira achado e correção. Só o que passar ganha teste automatizado, no PR de testes da tarefa 3.10 (AGENTS.md, seção 9).

A seção 4 traz o que o agente já conferiu sozinho, com a evidência. A seção 5 lista as perguntas para você decidir enquanto verifica, e a seção 6, os requisitos que esta rodada ainda não cobra porque os componentes deles não chegaram (decisão 8A).

## 2. Antes de começar

### 2.1 Endereços

| O quê | Endereço |
| --- | --- |
| Administração | <http://localhost:8080/administrator/> |
| Caixa de e-mails de teste (Mailpit) | <http://localhost:8026/> |

Use o Chrome ou o Edge. Para ter duas pessoas ao mesmo tempo, abra um segundo navegador ou uma janela anônima. Para o celular, use as ferramentas do desenvolvedor (F12, modo dispositivo, largura 360).

### 2.2 Contas de teste

O Joomla da AL_XAVIER tinha, em 12/12/2026, só a conta `admin` (Super Users): as contas e os dados da verificação da entrega 2 não estão lá. As contas abaixo são criadas pela linha de comando com uma senha aleatória que ninguém vê. Antes de começar, entre como `admin` e, em Usuários › Gerenciar, abra cada uma e digite a senha nova (12 caracteres ou mais).

| Conta | Nome | Grupo |
| --- | --- | --- |
| `admin.teste@exemplo.invalid` | Administrador Fictício | Administrador do sistema |
| `coord.teste@exemplo.invalid` | Coordenação Fictícia | Coordenação |
| `leitor.teste@exemplo.invalid` | Leitor Fictício | Leitor |
| `lider1.teste@exemplo.invalid` | Líder Fictício Um | Líder Responsável |
| `lider2.teste@exemplo.invalid` | Líder Fictício Dois | Líder Responsável |
| `empresa.teste@exemplo.invalid` | Empresa Fictícia | Empresa / Parceiro convidado |
| `pmo.teste@exemplo.invalid` | PMO Fictício | PMO de PDI |

### 2.3 Dados fictícios (preparar antes dos passos)

Como `admin.teste`, em Prometheus › Cadastros:

1. Colaboradores › Novo, três vezes, todos aptos a conduzir: conta `lider1.teste`, área principal IA Cognitiva; conta `lider2.teste`, área principal Modelagem e Simulação e apoio em IA Cognitiva; conta `coord.teste`, área principal IA Cognitiva (só colaborador ativo registra demanda, PEN-211).

Como `coord.teste`, em Prometheus › Cadastros:

2. Empresas › Novo: "Alfa Beta Indústria Ltda", sigla ABI, CNPJ `11.222.333/0001-81`; e "Gama Delta Tecnologia Ltda", sigla GDT, CNPJ `A1.B2C.3D4/0001-93`.
3. Contratos anteriores › Novo: número `CA-2025-07`, data 15/07/2025, natureza Serviço tecnológico, origem ISI SVP, empresa ABI (por isso a ABI mostra "Empresa nova: Não").
4. Contatos › Novo: "Contato Fictício Um", `contato.um@exemplo.invalid`, finalidade Prospecção e relacionamento, ligado à ABI.

Textos livres: use frases curtas como "Demanda fictícia de verificação".

### 2.4 Menu

As telas novas ficam no menu lateral **Prometheus**: grupo **Entrada** (Prospecções, Registrar demanda), grupo **Delegação** (Minhas delegações, com o número das pendentes), grupo **Questionário** (Versões do questionário, só o Administrador) e, no grupo **Regras**, Dispensas, depois de Requisitos da transição.

## 3. Passos

### 3.1 Atualização (o que as entregas 1 e 2 deixaram)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| U-01 (`RR-03`) | Sistema › Gerenciar › Extensões, filtre por "prometheus". | O pacote Prometheus aparece na versão 1.2.0; Prometheus: demandas, prospecções e delegação estão instalados e ativos. | |
| U-02 (`RR-03`) | Cadastros › Empresas, Contratos anteriores, Contatos, Colaboradores e Filas por área. Depois Configuração › Domínios ("Teste de verificação"), Regras › Parâmetros e Auditoria › Trilha de auditoria. | Tudo o que você deixou nas entregas 1 e 2 continua: empresas, siglas, contratos, contatos (o anonimizado também), colaboradores, a ordem das filas, os valores do domínio, as vigências e os eventos antigos da trilha. | |
| U-03 (`RR-03`) | Opções › Permissões de Configuração, Regras, Empresas e Contatos. | Ficaram como você as deixou. | |
| U-04 | Abra o menu Prometheus como `coord.teste`. | Grupos Entrada, Delegação, Cadastros, Configuração, Auditoria e Regras (com Dispensas), como na seção 2.4. | |
| U-05 (chamado do Azure) | Entre como `pmo.teste`. Sem ajuda, procure onde cadastrar uma empresa e cadastre "Delta Épsilon Ltda", `55.666.777/0001-81`, tipo Empresa privada, porte PME, fonte Declaração da empresa, UF RJ. | O caminho é Prometheus › Cadastros › Empresas › Novo; a empresa grava com a sigla DE (ou DE2, se a sigla já existir). Anote quanto tempo levou e se o nome do menu ajudou. | |

### 3.2 Padrão de telas

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| T-01 (`RI-12`) | Abra Prospecções, Registrar demanda, a ficha de uma prospecção e, das entregas 1 e 2, Empresas (lista e ficha), Colaboradores e Regras › Parâmetros. Passe o mouse e depois toque no ⓘ de campos, colunas e títulos. | Todo campo e toda coluna têm o ⓘ, um só, azul e circular; o resumo aparece ao passar o mouse ou focar, não some quando o mouse entra nele e fecha no Esc. Nenhum código (RN-, RF-, C01, D-…, M2, "decisão", "entrega", "rodada") aparece em rótulo, dica, mensagem ou título. Até a wiki (entrega 8), o ⓘ não abre link. | |
| T-02 (`RI-08`) | Registrar demanda: observe a barra no alto antes de preencher; depois salve com tudo vazio. | A barra mostra "N de M obrigatórios preenchidos · Faltam … · → Ir" e muda ao digitar. Ao salvar, a mensagem lista cada campo pelo rótulo com "→ Ir", que rola até ele e põe o foco; o campo fica com a borda de erro. | |
| T-03 (`RI-06`) | Prospecções no computador: filtre por etapa, por Líder e por "Atualizada desde"; clique em cada cabeçalho duas vezes; use "Colunas" para esconder e mostrar a coluna Temperatura. Depois a mesma lista a 360 px. | Filtros abertos no computador, uma etiqueta × por filtro ativo (o × tira só aquele); toda coluna ordena nos dois sentidos; "Colunas" esconde e mostra. No celular, os filtros vêm recolhidos e a lista vira cartões. | |
| T-04 (`RI-40`, `RI-57`, `RI-53`) | Numa ficha, abra a janela "Dados da prospecção": recolha e expanda um bloco pelo triângulo; minimize, restaure, maximize e feche a janela. | Mensagens ficam numa área só, abaixo da barra de botões (no alto, dentro da janela), cada uma com ×. O bloco recolhido continua recolhido ao reabrir a tela. A janela minimiza para a barra no canto, maximiza (só no computador) e fecha. | |

### 3.3 Demanda e questionário

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| D-01 (`RF-PRO-001`) | Como `lider1.teste`: Entrada › Registrar demanda. Porta 1, data do contato de ontem, empresa ABI (busque por `11222333`), descrição "Demanda fictícia de verificação". Salvar, sem responder o questionário. | O bloco da empresa mostra UF, porte, "Empresa nova: Não…" e as prospecções anteriores da mesma raiz. Grava e abre a ficha: prospecção em Triagem, identificação `ABI-NNN/2026`, Líder Fictício Um como Líder, sem campo de título. | |
| D-02 (`RF-DEM-001`, `RN-22`) | Registrar demanda, porta 4, empresa ABI, sem escolher a prospecção anterior. Salvar. | Recusado: a prospecção anterior encerrada é obrigatória na porta 4. | |
| D-03 (`RF-DEM-012`) | Na ficha da D-01, quadro "Para chegar a Apresentação", "Responder" do questionário. Responda só as perguntas 1 e 2. | O alto da janela mostra "2 de 16 respondidas · Faltam K: 3, 4, … · → Ir"; o "→ Ir" leva à pergunta 3; as sem resposta ficam tracejadas. | |
| D-04 (`RF-DEM-013`) | Responda todas (na 1, "Modelo de IA, visão computacional…"; nas outras, a primeira opção), "Revisar respostas" e grave. Abra "Dados da prospecção". | A revisão mostra aderência "Dentro do perfil" (em verde), área principal IA Cognitiva, áreas de apoio, natureza PD&I e os níveis de maturidade. Na seção Qualificação: a área, as áreas de apoio, a natureza, o resultado, a versão 2 e quem respondeu. | |
| D-05 (`RF-DEM-008`) | Como `admin.teste`: Questionário › Versões do questionário › Nova versão. Mude o enunciado da pergunta 1 e use "Publicar esta versão". Volte à ficha da D-01 › Dados da prospecção › Qualificação (ou a resposta gravada). | A versão 3 fica em uso e a 2, arquivada (só leitura). A resposta da D-04 continua mostrando o texto da versão 2. | |
| D-06 (`RN-60`) | Crie outra demanda (ABI, porta 2) e responda o questionário de modo que o resultado seja "Avaliar na reunião semanal" (por exemplo, na 1, "Software unicamente digital…"). Veja o quadro. Como `lider1.teste`, tente preencher a decisão; depois como `coord.teste`, na seção Triagem, grave "Seguir com a prospecção". | Enquanto não há decisão, o quadro pede a decisão da Coordenação; o Líder não consegue gravá-la; a Coordenação grava, e a pendência some. | |

### 3.4 Ficha, edição por seção e status

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| F-01 (`RF-PRO-013`) | Ficha da D-01, pendência "Ponto focal da empresa" › Preencher. Com a janela aberta, abra a mesma ficha como `lider2.teste` e tente editar uma seção. Na primeira sessão, acrescente o Contato Fictício Um, marque ponto focal e salve. | A janela traz só os campos das pessoas. A segunda sessão vê quem edita e desde quando e não edita. Salvar fecha a janela e o quadro passa a contar a pendência como feita. Fechar a janela pelo × (sem salvar) libera a prospecção. | |
| F-02 (`RF-PRO-004`, ponto de atenção 2) | Faça depois do G-04, antes do G-06, quando a D-01 tem tudo feito na Triagem. Duas sessões na D-01. Sessão 1 (`coord.teste`): abra a ficha e não clique. Sessão 2 (`lider1.teste`): Pessoas › desmarque o ponto focal e salve. Sessão 1: "Mudar para Apresentação". Depois volte a marcar o ponto focal. | Recusada: a mensagem lista a pendência "Ponto focal da empresa" pelo rótulo, com "→ Ir" e o ⓘ da regra; a prospecção fica em Triagem. | |
| F-02b | Numa prospecção em Triagem com pendência, olhe o quadro. | "Mudar para Apresentação" desabilitado; "N de M feitos" e a barra mostram o que falta. | |
| F-03 (`RF-PRO-012`) | Como `coord.teste`, noutra prospecção em Triagem: "Mudar como exceção" › Apresentação, motivo "Empresa pediu a apresentação antes (fictício)". Depois abra Histórico. Como `lider1.teste`, procure a ação; abra `index.php?option=com_prometheus_prospeccoes&view=ficha&layout=excecao&id=<número>&tmpl=component` e tente gravar. | A mudança acontece; o Histórico a mostra como exceção, com o motivo. O Líder não vê a ação, e a gravação pela URL é recusada. | |
| F-04 (`RN-71`, dispensa) | Como `coord.teste` (grupo de dispensa dos requisitos), numa prospecção em Triagem: "Dispensar" na pendência "Área e natureza", com motivo. Mude a prospecção para Apresentação e abra Regras › Dispensas. | A pendência deixa de contar para aquela prospecção; a dispensa aparece Ativa e, depois da mudança de etapa, Encerrada. Como `lider1.teste`, "Dispensar" não aparece. | |
| F-04b (`RN-71`, encerrar a dispensa) | Como `coord.teste`, conceda uma dispensa (como no F-04) numa prospecção em Triagem; em Regras › Dispensas, marque-a e use "Encerrar", com motivo. Depois conceda outra e, como `admin.teste`, encerre-a. Por fim, como outra pessoa do grupo de dispensa que não concedeu, tente encerrar uma dispensa da `coord.teste`. | Encerrar pede o motivo e a pendência volta a contar no quadro da prospecção; só quem concedeu e o Administrador encerram (a terceira tentativa é recusada com mensagem); a dispensa já encerrada não encerra de novo. | |
| F-04c (`RN-71`, filtros da lista) | Em Regras › Dispensas: use a busca (código do requisito, registro ou motivo) e os filtros Situação (Ativas, Encerradas, Todas), Requisito e Concedida por; ordene por cada cabeçalho. | A lista mostra só o que o filtro pede, a ordenação funciona nas duas direções e o filtro se mantém ao voltar à lista. | |
| F-05 (`RI-52`, `RI-10`) | Ficha a 360 px, depois clique numa etapa já feita da régua. | A régua vira "Etapa N de 7" com o nome e a data, com um botão por etapa feita e sem rolagem horizontal; o botão da etapa feita abre a janela só de leitura com os campos dela e a data de saída, a mesma do computador. | |
| F-06 (RD-19, tags) | Seção Enquadramento › Tags: digite "Indústria fictícia de verificação" e use "Incluir a tag". Salve. Repita noutra prospecção digitando o mesmo texto. | A tag nova grava; na segunda vez, o sistema usa a tag existente (não cria outra). | |

### 3.5 Delegação

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| G-01 (`RF-DEL-002`) | Como `coord.teste`, na ficha da D-01: "Delegar a condução". | A fila de condução de IA Cognitiva, com a carga de cada um contra o limite (`conducao.limite_por_lider`) e o alinhamento ao tema; o primeiro com carga abaixo do limite vem marcado como sugerido. | |
| G-02 (`RF-DEL-002`) | Em Regras › Parâmetros, ponha uma vigência de `conducao.limite_por_lider` = 1, a partir de agora. Leve uma prospecção do Líder Fictício Um à Apresentação (ou use a da F-03). Volte a "Delegar a condução" de outra prospecção de IA Cognitiva e escolha o Líder Fictício Um sem justificativa; depois com a justificativa "Conhece a empresa (fictício)". No fim, volte o parâmetro ao valor anterior. | Sem justificativa, recusado (carga cheia); com ela, grava. | |
| G-03 (`RF-DEL-008`) | Delegue a D-01 ao sugerido. Abra o Mailpit. | O designado vai para o fim da fila (Filas por área). Chega o e-mail "Condução da prospecção ABI-NNN/2026 aguarda sua resposta" para o designado, no idioma da administração dele. Para conferir o idioma, ponha o inglês na conta dele (Usuários › Editar › Configurações básicas › Idioma da administração), se o inglês estiver instalado, e delegue de novo depois do cancelamento (G-05). | |
| G-04 (`RF-DEL-008`) | Como o designado: Delegação › Minhas delegações (o número aparece no item do menu) › Responder › Aceitar. Como `coord.teste`, abra a ficha. | A tela de resposta mostra o resumo da prospecção. Ao aceitar, o designado vira Líder; a data da delegação fica marcada; a pendência "Líder com delegação aceita" fica feita e a Coordenação vê o novo Líder no cabeçalho e no Histórico. | |
| G-05 | Noutra prospecção, delegue e, como `coord.teste`, cancele a pendente com motivo. Depois delegue de novo e, como o designado, recuse com motivo. | Cancelar e recusar pedem motivo; quem delegou recebe o e-mail da recusa; o designado recebe o do cancelamento; o Líder não muda. | |
| G-06 (`RN-78`) | Leve a D-01 da Triagem à Apresentação ("Mudar para Apresentação", com tudo feito). Abra Filas por área › IA Cognitiva e "Delegar a condução" de outra prospecção. | O Líder da D-01 passa a ter carga 1 nas duas telas. | |
| G-07 (`RF-DEL-009`) | Registre uma demanda como `lider1.teste` (ABI, porta 2) e, no questionário, escolha na pergunta 1 "Simulação, gêmeo digital…" (área principal Modelagem e Simulação). Abra a ficha como `lider1.teste` e como `lider2.teste`. Como `lider2.teste`, "Assumir a condução". | A ficha mostra o redirecionamento: o Líder Fictício Um vê o aviso sem o botão; o Líder Fictício Dois (apto em Modelagem e Simulação) vê "Assumir a condução" e, ao assumir, vira Líder. | |
| G-08 (`RN-38`, fila esgotada) | Ponha `conducao.limite_por_lider` = 1 (como no G-02) e deixe todos os da fila de IA Cognitiva com carga cheia (uma prospecção em Apresentação para cada um, ou uma delegação pendente). Em "Delegar a condução" de outra prospecção de IA Cognitiva, escolha qualquer pessoa. No fim, volte o parâmetro. | A tela avisa que a fila está esgotada e que a decisão é da gestão; a delegação pede a decisão da fila esgotada e a justificativa, quer designe alguém, quer não; a exceção fica registrada. | |

### 3.6 Apresentação e temperatura

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| A-01 (`RF-APR-001`) | Na D-01, já em Apresentação: "Registrar a apresentação", formato Na empresa, data da apresentação de anteontem, percepções "Perdas no envase; interesse em visão computacional (fictício)". Salvar. | Grava; o registro mostra a marca de atraso (gravado depois do dia da reunião), que fica no registro. | |
| A-02 | "Preencher" da pasta e do canal: `https://arquivos.exemplo.invalid/pasta` e `https://canal.exemplo.invalid/canal`. | O quadro conta pasta e canal como feitos. | |
| A-03 (`RN-70`) | "Avaliar a temperatura": responda as seis questões e salve. Procure um campo para escolher a temperatura. Depois mude a prospecção para Demanda(s) identificada(s). | A temperatura (Quente ou Fria) vem calculada pelos pontos e pelo fator de tempo, com o detalhe na janela; não há campo para escolhê-la. Ao mudar de etapa, ela é recalculada (veja o Histórico). | |

### 3.7 Base: PTAX e sessão

A PTAX se confere só em Cotações (B-01 e B-02): nenhum formulário desta rodada usa o campo de dinheiro, que também a oferece.

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| B-01 (`RD-16`) | Como `coord.teste`: Configuração › Moedas e cotações › Nova cotação, moeda USD, data de ontem (dia útil), "Buscar na PTAX". | Contra o Banco Central de verdade (a conferência na nuvem não alcança o servidor dele): cotação de venda e data do boletim preenchidas, fonte PTAX; grava. Em fim de semana ou feriado, vem o último boletim até a data. | |
| B-02 (`RD-16`) | Como `admin.teste`, ponha em `cotacao.ptax_url` uma vigência com `https://ptax.exemplo.invalid/odata`. Repita o B-01. Depois volte o parâmetro. | Em até uns 5 segundos, a mensagem diz o motivo (o serviço do Banco Central fora do ar, ou a consulta impossível agora), sem erro do PHP; a cotação continua digitável e grava digitada. | |
| B-03 (`RS-03`) | Como `admin.teste`, ponha o tempo de sessão da Configuração Global em 7 minutos (`sessao.minutos_aviso` é 5). Entre como `lider1.teste`, abra uma seção da ficha e digite sem clicar em nada por 3 minutos. | Aos 2 minutos sem pedido ao servidor, aparece "Sua sessão termina em 5 minutos por falta de uso.", com "Continuar conectado": digitar não conta como uso. "Continuar conectado" renova a contagem. | |
| B-04 (`RS-03`, várias abas) | Com duas abas abertas da mesma conta, espere o aviso nas duas e use "Continuar conectado" numa só. | Na outra aba, o aviso some logo, sem sair. Sem clicar em nada, ao vencer, as duas voltam à entrada com a mensagem do motivo. Volte o tempo de sessão ao valor anterior. | |
| B-05 (`RS-03`, limite do dia) | Opcional: com `sessao.horas_maximas` em 1 hora, fique conectado perto do limite. | O aviso vem sem "Continuar conectado", só para salvar. O agente conferiu este caso com prazos curtos (seção 4). | |

### 3.8 Permissões

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| P-01 | Como `leitor.teste`: Entrada › Prospecções e a ficha da D-01. | Consulta lista e ficha; não vê Registrar demanda, Preencher, Mudar, Dispensar, Delegar nem Minhas delegações. | |
| P-02 | Entre como `empresa.teste`. | Não entra na administração; nada da Entrada. | |
| P-03 | Como `lider1.teste`, abra `index.php?option=com_prometheus_demandas&view=versoes`. | Recusado: versões do questionário são só do Administrador. | |

### 3.9 Celular

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| M-01 (`RI-10`) | A 360 px: Prospecções, Registrar demanda (com o erro), o questionário e a revisão, a ficha na Triagem e na Apresentação (régua), cada janela (Dados da prospecção, Empresas, Histórico, Apresentação, Temperatura, Preencher), Delegar a condução, Minhas delegações, Responder, Dispensas e Versões do questionário. | Nenhuma tela rola na horizontal, inclusive a régua; uma coluna só; a janela ocupa a tela; os botões da barra ficam no menu "Barra de ferramentas" do Atum. | |

## 4. Conferido pelo agente

| Critério | Como foi conferido |
| --- | --- |
| `RR-03`, ponto de atenção 7 (Joomla descartável) | Em 12/12/2026, num Joomla 6.2.2 descartável com MariaDB 11.8 e Mailpit: pacote 1.1.0 montado do commit `9829a43` (o `main` com o 1.1.0; SHA-256 `398420617f1d02f4bcb5d3b3fc3c6e93fc3896c4704bdcc3d77ed231c18c2612`, o mesmo instalado na AL_XAVIER em 04/12, 23h26), fuso America/Sao_Paulo, sete contas fictícias nos grupos do Prometheus. Dados das entregas 1 e 2 criados pela tela, com Playwright: domínio "Teste de verificação" com três valores e uma cotação (Administrador), três empresas com as siglas ABI e GDT, dois contratos anteriores e dois contatos (Coordenação), quatro colaboradores com as filas (Administrador); mais uma vigência nova de `bloqueio.expira_minutos`, uma regra alterada nas Opções da Configuração e um contato inativo. Foto do banco antes e depois (cada linha das tabelas do Prometheus, usuários, grupos, níveis de acesso, ativos da ACL, extensões, módulos, menu, workflow, modelos de e-mail e esquemas): nenhuma linha de negócio mudou nem sumiu (auditoria, empresas, contatos, colaboradores, filas, domínios, vigências e cotações iguais); só entraram linhas novas (20 domínios com 64 valores, 7 parâmetros, 10 requisitos de transição, o fluxo "Prospecção" com 10 estágios e 14 transições, 16 perguntas e 61 opções da versão 2 do questionário, 3 modelos de e-mail, os ativos da ACL dos três componentes) e mudaram só a versão das extensões e os itens do menu de componentes, que o Joomla recria ao atualizar. A atualização pela CLI saiu sem erro nem aviso; os esquemas ficaram nas versões dos manifestos (inclusive o `plg_system_prometheusbloqueio` em 1.1.0, com o `sql/updates` vazio que esta tarefa acrescentou). Reinstalar o 1.2.0 por cima: sem aviso, nenhuma linha duplicada (só a biblioteca reinstalada e os itens do menu de componentes recriados). Comparação do núcleo com o pacote oficial 6.2.2 (soma conferida pelo SHA-512 da imagem, armadilha da seção 15): saída 0, "núcleo intocado". |
| Fluxo ponta a ponta no 1.2.0 atualizado | No mesmo Joomla, com Playwright, a 1280 px (prospecção ABI-001/2026) e a 360 px (ABI-002/2026): registrar a demanda como Líder; ponto focal pela janela de Preencher; questionário com revisão ("Dentro do perfil", IA Cognitiva, PD&I, TRL 5) e gravação; delegação pela Coordenação ao sugerido da fila; e-mail no Mailpit ("Condução da prospecção ABI-00N/2026 aguarda sua resposta"); aceite em Minhas delegações; "Mudar para Apresentação"; registro da apresentação, pasta e canal e temperatura (Quente, 12 pontos, fator 1,0), com o quadro em "4 de 4 feitos". Na segunda delegação, a fila já punha o primeiro Líder no fim, com carga 1 (`RN-78`). Telas de todos os componentes (entregas 1, 2 e 3a) abertas como Administrador a 1280 e 360 px: resposta 200, sem aviso do PHP, sem chave de idioma crua e sem rolagem horizontal. Menu: a Coordenação e o PMO veem Entrada, Delegação e Cadastros; o Leitor vê Entrada só com Prospecções. |
| Pontos de atenção 1 a 6 | Conferidos nas tarefas 3.2 a 3.8 (relatórios em `.superpowers/sdd/2026-12-11-entrega-3a-entrada/`), num Joomla descartável: bloqueio e × da janela da seção, corrida de transição, corrida de delegação, e-mail fora do ar (a delegação grava e o erro vai ao log), PTAX com servidor falso (resposta, demora de 5 s e falha), sessão com várias abas e o limite do dia com prazos curtos. |
| `RR-03` na AL_XAVIER | Em 12/12/2026, pelo Remote Control: `main` no commit `0a54990`; pacote 1.2.0 montado na AL_XAVIER com o SHA-256 `6ed9ac8e9d0431dd70565636cee174c583e8902f30d8c4020296c1670852b9e5`, o mesmo da nuvem (depois de refazer o `docs/termos/dicionario.json`, que estava com CRLF). Cópia antes em `C:\Projetos\Prometheus-Joomla-copias\2026-12-11_2217` (dump completo, `site.tgz` lido de volta). Atualização do 1.1.0 para o 1.2.0 pela CLI sem erro nem aviso; administração e site respondem 200. Comparação do núcleo com o Joomla 6.2.0 oficial: 0 alterados, 0 faltando, 0 sobrando, "núcleo intocado". |

## 5. Perguntas para você decidir ao verificar

Responda quando quiser; nenhuma impede o roteiro. Cada uma aponta a pendência em `docs/requisitos/pendencias.md`, quando há.

1. **PEN-210, o resto da RS-03.** Hoje digitar não conta como uso: quem digita por mais tempo que o da sessão sem clicar em "Continuar conectado" perde o que digitou ao salvar. Falta (1) o parâmetro próprio de inatividade, (2) a contagem no cabeçalho, (3) o rascunho no navegador e (4) o "Sair" que fecha as outras abas. Quais entram e quando?
2. **PEN-211:** só quem tem colaborador ativo registra demanda (o Administrador sem colaborador é recusado). Manter, ou devolver a escolha do Líder a quem não é colaborador, como no manual?
3. **PEN-212:** valores do domínio "decisão da Coordenação" (Seguir com a prospecção, Fora do perfil, Encaminhar ou coexecutar) e se qualquer decisão libera a passagem para a Apresentação (hoje até "Fora do perfil" libera) ou só "Seguir com a prospecção".
4. **PEN-213:** ao fim da etapa 2, basta formato, data e percepções (como está), ou visita, ambientes e o resumo à empresa também ficam obrigatórios?
5. **Herança do grupo de dispensa:** quem está num grupo filho do grupo de dispensa do requisito também dispensa (herança da ACL do Joomla). Confirma?
6. **Prospecção encerrada:** hoje a edição de seção ainda é aceita numa prospecção encerrada. A ficha encerrada deve ficar só leitura?
7. **Campo de relação:** os botões "Consultar" e "Novo" ficam acima do campo (o mockup não mostrava a posição). Está bom assim?
8. **Temperatura:** na janela Temperatura, quem edita vê "Responder às questões" (o mockup a mostrava só leitura). Mantém?
9. **Delegar a condução:** a escolha da pessoa é um botão de rádio em cada linha da fila. Está claro assim?
10. **Cancelamento automático da delegação:** quando a prospecção se encerra ou a área principal muda, a delegação pendente é cancelada sem e-mail ao designado e sem motivo gravado na resposta. O designado deve ser avisado?

### 5.1 Diferenças conhecidas do mockup

O mockup aprovado e a tela divergem nestes pontos, que ficaram de fora desta rodada; diga quais quer que se corrijam.

- Cabeçalho da ficha: a empresa aparece só pelo nome; o mockup mostra "Nome (SIGLA) · UF".
- Quadro da etapa: falta a linha de explicação de cada pendência ou item feito.
- Janela Dispensar: o título é só "Dispensar", sem o nome do requisito e sem dizer até quando a dispensa vale.
- Janela Preencher (Pessoas): o Líder não aparece só para leitura.
- Dispensa ou exceção recusada: o motivo digitado se perde e precisa ser digitado de novo.

### 5.2 Respostas do Bruno (14/12/2026)

Resposta ao questionário de 14/12/2026: **1A 2B 3C 4C 5A 6C 7A 8C 9B 10A 11A 12B 13A**. Cada uma vira comportamento no acabamento da 3a (`docs/especificacoes/2026-12-14-acabamento-3a.md`, plano `docs/planos/2026-12-14-acabamento-3a.md`), verificado pelo roteiro `docs/verificacao/entrega-3a-acabamento.md`.

| # | Resposta |
| --- | --- |
| 1 (PEN-210) | Digitar conta como uso e o cabeçalho mostra a contagem; o parâmetro próprio, o rascunho e o "Sair" de todas as abas não se fazem |
| 2 (PEN-211) | Quem não tem colaborador ativo escolhe o Líder entre os aptos a conduzir |
| 3 (PEN-212) | Só "Seguir com a prospecção" libera a Apresentação; "Fora do perfil" e "Encaminhar ou coexecutar" encerram (status Não aderente, escolha do agente a confirmar) |
| 4 (PEN-213) | Fora do on-line, visita e ambientes obrigatórios; o resumo à empresa exigido para sair da Apresentação |
| 5 | Herança do grupo de dispensa confirmada |
| 6 | Prospecção encerrada só leitura, menos Observações (seção nova, escolha do agente a confirmar) e o Histórico, que é só consulta |
| 7 | "Consultar" e "Novo" continuam acima do campo |
| 8 | "Responder às questões" da temperatura só para o Líder |
| 9 | Botão "Designar" em cada linha da fila |
| 10 | E-mail ao designado e motivo automático no cancelamento automático |
| 11 (5.1) | As cinco diferenças do mockup corrigidas |
| 12 (PEN-214) | Todos os menores agora, antes dos testes |
| 13 | Acabamento, depois a tarefa 3.10; a rodada 3b em paralelo |

## 6. Requisitos de componentes ainda não instalados (decisão 8A)

As transições da Triagem e da Apresentação passam sem estes requisitos; cada componente os traz pelo evento dos requisitos da transição quando chegar.

| Requisito | O que ainda não é cobrado | Chega na |
| --- | --- | --- |
| C17, RF-NDA-001 a 006, RN-06, RN-50 | NDA da prospecção (situação, assinatura, vigência), começado na Apresentação e exigido ao sair da etapa 3 | Entrega 4 (`com_prometheus_nda`) |
| C18, RF-CAN-001 a 008, RN-54 | Canvas completo | Entrega 4 (`com_prometheus_canvas`) |
| C15 (pasta), RF-SHP-001 a 005, RN-51 | A pasta de trabalho no armazém do sistema; até lá, a pasta é só um link | Entrega 4 (`com_prometheus_arquivos`) |
| RF-PRO-014 (Próximos passos) | As ações do quadro da etapa além de "Dados da ficha" | Entrega 4, com o Canvas |
| C25, C26, RF-PRP-001 a 008 | Propostas (etapas 4 a 6) | Entrega 5 (`com_prometheus_propostas`) |
| C19, RN-76, RF-PRO-009 | Valor da prospecção | Rodada 3b e entrega 5 (cronograma) |
| C31, RN-35, RF-DEL-007 | Delegação da execução e carga de execução | Rodada 3b |
| C28, C32 | Data do último contato e datas dos marcos (exigidos em todas as etapas pelo manual) | Entrega 6 (acompanhamento e funil) |
| C03, C35, RF-DEM-001 | Conta-alvo da porta 5; até lá, a porta 5 grava sem ela | Entrega 6 (contas-alvo) |
| RN-53, RN-23, RN-59, RN-75 | Alertas (resumo da apresentação em 1 dia útil e os outros) | Entrega 6 (`plg_task_prometheus`) |
| RF-EXT-001 a 010 | O que a empresa vê no portal e o pedido à empresa | Entrega 7 (portal) |

## 7. Ao terminar

Responda na conversa com os números que falharam e o que viu, e as respostas da seção 5 (no formato "1A 2B…" ou em texto). Os passos que passarem viram testes no PR da tarefa 3.10.
