# Roteiro de verificação da entrega 2 (Cadastros)

## 1. Objetivo

Conferir na AL_XAVIER se os Cadastros do Prometheus em Joomla fazem o que a especificação aprovada pede (`docs/especificacoes/2026-12-04-entrega-2-cadastros.md`, Critérios de aceite). Cada linha é um passo: faça a ação, compare com o esperado e marque **Passou** ou **Falhou**. O que falhar vira achado e correção. Só o que passar ganha teste automatizado, no PR de testes da tarefa 2.7 (AGENTS.md, seção 9).

A seção 4 traz o que o agente já conferiu sozinho, com a evidência. A seção 5 lista as decisões que esperam por você; nenhuma impede a verificação.

## 2. Antes de começar

### 2.1 Endereços

| O quê | Endereço |
| --- | --- |
| Administração | <http://localhost:8080/administrator/> |
| Site (só para confirmar os pedidos de privacidade) | <http://localhost:8080/> |
| Caixa de e-mails de teste (Mailpit) | <http://localhost:8026/> |

Use o Chrome ou o Edge. Para ter duas pessoas ao mesmo tempo, abra um segundo navegador ou uma janela anônima. Para o celular, use as ferramentas do desenvolvedor (F12, modo dispositivo, largura 360).

### 2.2 Contas de teste

As três contas da entrega 1 continuam. Crie as outras em Usuários › Gerenciar › Novo, com senhas que você mesmo digita, de 12 caracteres ou mais (a AL_XAVIER precisa de internet para a consulta de senhas vazadas).

| Conta | Grupo | Já existe? |
| --- | --- | --- |
| `admin.teste@exemplo.invalid` | Administrador do sistema | Sim (entrega 1) |
| `coord.teste@exemplo.invalid` | Coordenação | Sim (entrega 1) |
| `leitor.teste@exemplo.invalid` | Leitor (se o passo G-04 da entrega 1 o deixou em Equipe técnica, volte-o para Leitor) | Sim (entrega 1) |
| `lider1.teste@exemplo.invalid`, nome "Líder Fictício Um" | Líder Responsável | Criar |
| `lider2.teste@exemplo.invalid`, nome "Líder Fictício Dois" | Líder Responsável | Criar |
| `empresa.teste@exemplo.invalid` | Empresa / Parceiro convidado | Criar |

O seu usuário (Super Users) vale para tudo. Onde o passo pede um perfil, entre com a conta dele.

### 2.3 Dados fictícios

Todos inventados; os CNPJs têm dígitos verificadores válidos e não são de empresa real.

| Uso | CNPJ | Razão social | Sigla esperada |
| --- | --- | --- | --- |
| Matriz com contratos e contatos | `11.222.333/0001-81` | Alfa Beta Indústria Ltda | ABI |
| Unidade da matriz acima | `11.222.333/0002-62` | (vem da matriz) | ABI |
| Sigla repetida | `44.555.666/0001-81` | Alfa Beta Inovação S.A. | ABI2 |
| Unidade cadastrada antes da matriz | `77.888.999/0002-62` e depois `77.888.999/0001-81` | Epsilon Componentes Ltda | EC |
| CNPJ alfanumérico | `A1.B2C.3D4/0001-93` | Gama Delta Tecnologia Ltda | GDT |
| Sigla reservada depois da exclusão | `99.000.111/0001-65` e depois `55.666.777/0001-81` | Zeta Ômega Ltda e Zeta Ômega S.A. | ZO e ZO2 |
| CNPJ com dígito errado | `11.222.333/0001-82` | — | — |

Contatos: "Contato Fictício Um" (`contato.um@exemplo.invalid`) e "Contato Fictício Dois" (`contato.dois@exemplo.invalid`), telefone `(21) 90000-0001`. CNAE: `2930-1/01` (Fabricação de cabines, carrocerias e reboques para caminhões, seção C) e `6201-5/01` (Desenvolvimento de programas de computador sob encomenda, seção J).

### 2.4 Menu

As telas novas ficam no menu lateral **Prometheus**, grupo **Cadastros**: Empresas, Contratos anteriores, Contatos, Colaboradores e Filas por área. Os pedidos de privacidade ficam em Prometheus › Sistema › Pedidos de privacidade, também para o Administrador do Prometheus (decisão 4C), e, para o Super Users, também em Usuários › Privacidade › Pedidos.

## 3. Passos

### 3.1 Atualização (o que a entrega 1 deixou)

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| U-01 (`RR-03`) | Abra Sistema › Gerenciar › Extensões e filtre por "prometheus". | O pacote Prometheus (pkg_prometheus) aparece na versão 1.1.0 e os componentes e plugins dos Cadastros estão ativos. | |
| U-02 (`RR-03`) | Prometheus › Configuração › Domínios: abra o domínio "Teste de verificação" da entrega 1 e os valores dele. Depois Regras › Parâmetros e Auditoria › Trilha de auditoria. | Os valores, as ordens e as situações que você deixou na entrega 1 continuam; os parâmetros mantêm as vigências; a trilha mantém os eventos antigos. Há domínios novos (Tipo de empresa, Porte, UF, Subclasse da CNAE e outros). | |
| U-03 (`RR-03`) | Prometheus: configuração › Opções › Permissões e Prometheus: regras › Opções › Permissões. | Ficaram como você as deixou na entrega 1 (inclusive a recusa do G-03). | |
| U-04 | Abra o menu Prometheus. | Grupo Cadastros com Empresas, Contratos anteriores, Contatos, Colaboradores e Filas por área. | |

### 3.2 Empresas

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| C-01 (`RF-ORG-001`) | Como `coord.teste`: Cadastros › Empresas › Novo. CNPJ `11.222.333/0001-82`, razão social "Alfa Beta Indústria Ltda", tipo Empresa privada, porte PME, fonte Declaração da empresa, UF RJ. Salvar. | Recusado: "CNPJ inválido: confira as 14 posições e os dígitos verificadores." O digitado continua na tela. | |
| C-02 (`RF-ORG-006`) | Corrija o CNPJ para `11.222.333/0001-81`, escolha a CNAE `2930-1/01` (busque por "2930" ou por "carrocerias") e salve. | Gravada. No quadro "Registro", a sigla ABI, só leitura ("Vem da raiz"), sem campo para editar; Segmento "Indústrias de transformação" (seção C), com cadeado. Na Trilha de auditoria, a criação traz a sigla. | |
| C-03 (`RF-ORG-001`) | Empresas › Novo, CNPJ `11.222.333/0001-81` de novo e salve. | Recusado: "Este CNPJ já está cadastrado", com o link para a empresa da C-02. | |
| C-04 (`RF-ORG-005`) | Empresas › Novo. Digite devagar `11.222.333/0002-62`. | Assim que o número fica completo, aparece "Matriz encontrada", com a razão social da C-02 como link, sem travar a digitação. | |
| C-05 (`RF-ORG-002`) | Na ficha da matriz da C-02, use "Nova unidade desta matriz". Preencha o fim do CNPJ (`0002-62`) e a UF SP e salve. | O formulário veio com a raiz, a razão social, o porte, o tipo e a CNAE da matriz. A unidade grava com a sigla ABI; na lista, aparece recuada sob a matriz. | |
| C-06 (`RF-ORG-006`) | Empresas › Novo: CNPJ `44.555.666/0001-81`, razão social "Alfa Beta Inovação S.A.", demais campos à vontade. Salvar. | Sigla ABI2 (as iniciais repetem a ABI, que já existe). | |
| C-07 (`RF-ORG-002`) | Empresas › Novo: primeiro a unidade `77.888.999/0002-62`, "Epsilon Componentes Ltda", salve. Depois a matriz `77.888.999/0001-81`, mesma razão social, salve. | A unidade gravou com a sigla EC. A matriz herda a EC (não gera outra) e, na lista, a unidade passa a aparecer recuada sob ela. | |
| C-08 (`RF-ORG-001`) | Empresas › Novo: digite o CNPJ alfanumérico em minúsculas e com espaços, ` a1.b2c.3d4/0001-93 `, razão social "Gama Delta Tecnologia Ltda". Salvar. | Aceito e gravado como `A1.B2C.3D4/0001-93`, sigla GDT. Na lista, a busca por `a1b2c3d4` acha a empresa. | |
| C-09 (`RF-ORG-007`) | Abra a matriz ABI, troque a CNAE para `6201-5/01` e salve. Na lista, filtre Segmento = Informação e comunicação; depois Indústrias de transformação. | O segmento da ficha passou para "Informação e comunicação". O primeiro filtro acha a ABI; o segundo não acha mais. Volte a CNAE para `2930-1/01`. | |
| C-10 (`RF-ORG-006`) | Como `admin.teste`: Empresas › Novo, `99.000.111/0001-65`, "Zeta Ômega Ltda", salve (sigla ZO). Marque-a na lista › Excluir definitivamente, com motivo. Depois Novo com outra raiz, `55.666.777/0001-81`, "Zeta Ômega S.A.". | A exclusão pede motivo e entra na trilha. A empresa da outra raiz recebe ZO2: a ZO continua reservada à raiz excluída (cadastrada de novo, a `99.000.111` volta a ter a ZO). | |
| C-11 (`RF-BAS-001`, decisão 1B) | Como `coord.teste`: Empresas, marque a "Alfa Beta Inovação S.A." (ABI2) › Inativar, com o motivo "Teste da ficha inativa". Filtre Situação = Inativos e abra a ABI2 pelo nome. | A ficha abre só para leitura, com o nome da empresa no título: campos travados, sem Salvar; aviso "Empresa inativa desde <data e hora>, por <nome do `coord.teste`>: “Teste da ficha inativa”. Só consulta: reative para editar."; no quadro Registro, o selo Inativo e "Inativada em". A barra tem só "Mais ações" (com Reativar) e Fechar; como `admin.teste`, "Mais ações" também tem Excluir definitivamente. Em Auditoria › Bloqueios ativos (como `admin.teste`), a ABI2 não aparece. Como `leitor.teste`, nos inativos, a ABI2 abre a mesma ficha só para leitura, mas sem "Mais ações" (só Fechar). | |
| C-12 (`RF-BAS-001`, decisão 1B) | Como `coord.teste`, na ficha da C-11, Mais ações › Reativar, com motivo. | O diálogo do motivo é o mesmo da lista; a empresa volta a ativa e a ficha volta a abrir para edição. | |
| C-13 (`RF-BAS-002`, decisão 1B, manual 7.4) | Como `admin.teste`: crie "Teta Exemplo Ltda" (`33.444.555/0001-81`), inative-a com motivo e abra a ficha. Mais ações › Excluir definitivamente, com motivo. | O diálogo pede o motivo; a Teta é excluída, a trilha registra a exclusão com o motivo e a tela volta à lista. A verificação de dependências é a mesma da lista (N-06). Como `coord.teste`, a ficha inativa não tem Excluir definitivamente. | |

### 3.3 Contratos anteriores e empresa nova

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| K-01 (`RN-25`) | Abra a matriz ABI (`11.222.333/0001-81`), quadro "Registro". | "Empresa nova: Sim: sem contrato anterior nos últimos 3 anos." | |
| K-02 | Como `coord.teste`, aba Contratos anteriores › Novo contrato anterior: número `CA-2020-01`, data 10/01/2020, natureza PD&I, origem ISI SVP. Salvar. | Gravado; a aba mostra (1). A empresa continua "Sim" (o contrato é de mais de 3 anos). | |
| K-03 (`RN-25`) | Novo contrato: número `CA-2025-07`, data 15/07/2025, natureza Serviço tecnológico, origem ISI SVP. Salvar e voltar à empresa. | "Empresa nova: Não: contrato anterior de 15/07/2025, dentro dos últimos 3 anos." A unidade `0002-62` da mesma raiz também mostra "Não". | |
| K-04 (`RF-ORG-004`) | Novo contrato com data de amanhã. | Recusado: "A data do contrato não pode ser futura." | |
| K-05 (`RF-ORG-004`) | Novo contrato, de novo `CA-2025-07`, mesma empresa, origem ISI SVP, data 01/08/2025. | Recusado: "Já há contrato ativo com este número nesta empresa e origem", com o link do contrato da K-03. Com a origem IST EDI, o mesmo número grava. | |
| K-06 | Cadastros › Contratos anteriores (lista própria). | Os contratos aparecem com a empresa e a sigla; os filtros por situação, origem, período e empresa funcionam. | |
| K-07 (decisão 1B) | Inative o contrato `CA-2020-01`, com motivo, e abra-o pela lista (filtro Inativos) e pela aba Contratos anteriores da ABI. | Abre só para leitura, com o número no título, o aviso de quem inativou, quando e o motivo, e "Mais ações" › Reativar e Fechar. Reative-o por Mais ações: a ficha volta a abrir para edição. | |

### 3.4 Contatos

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| N-01 (`RD-04`) | Como `coord.teste`: Cadastros › Contatos › Novo. Nome "Contato Fictício Um", e-mail `contato.um@exemplo.invalid`, sem finalidade. Salvar. | Recusado: "Escolha a finalidade do tratamento." O formulário mostra o aviso fixo de que CPF, documentos pessoais e dados de signatário não entram no cadastro. | |
| N-02 (`RD-04`) | Escolha a finalidade "Prospecção e relacionamento", apague o e-mail e deixe o telefone vazio. Salvar. | Recusado: "Informe o e-mail ou o telefone: ao menos um." | |
| N-03 | Volte o e-mail `contato.um@exemplo.invalid`, ligue a empresa ABI com o cargo "Gerente de Inovação" e salve. | Gravado. Na ficha da ABI, a aba Contatos (1) mostra o contato e o cargo. | |
| N-04 (`RD-04`) | Abra o contato, troque o e-mail para `contato.um.novo@exemplo.invalid` e salve. Na Trilha de auditoria (como `admin.teste`), abra o evento. | A trilha diz que o e-mail mudou, com "[dado pessoal]" no antes e no depois; nenhum dos dois e-mails aparece. | |
| N-05 | Crie "Contato Fictício Dois", `contato.dois@exemplo.invalid`, telefone `(21) 90000-0001`, finalidade Prospecção e relacionamento, ligado à ABI com o cargo "Diretora". | Gravado; a aba Contatos da ABI mostra (2). | |
| N-06 (`RF-BAS-002`) | Como `admin.teste`: Empresas, marque a matriz ABI › Excluir definitivamente, com motivo. | Recusado; a tela lista o que depende: os contratos anteriores e os contatos ligados, cada um com o número. | |
| N-07 (decisão 1B, manual 7.4) | Crie "Contato Fictício Três", `contato.tres@exemplo.invalid`, ligado só à ABI2. Inative-o, com motivo; inative também a ABI2. Abra o contato pela lista (filtro Inativos) e use Mais ações › Reativar, com motivo. | A ficha do contato abre só para leitura, com o aviso de quem inativou, quando e o motivo; como `coord.teste`, Mais ações tem só Reativar (Anonimizar é do Administrador). O Reativar é recusado: "A empresa está inativa: reative-a antes de reativar este registro." Reative a ABI2 e depois o contato: grava, e a ficha volta a abrir para edição. | |

### 3.5 Privacidade

Os pedidos são do componente de privacidade do próprio Joomla. O titular confirma cada pedido pelo link do e-mail, que cai no Mailpit.

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| R-01 | Como Super Users: Usuários › Privacidade › Pedidos › Novo: e-mail `contato.um.novo@exemplo.invalid`, tipo Exportação. Salvar. No Mailpit, abra o e-mail e siga o link de confirmação (no site, cole o código se ele pedir). Nota: o agente não ensaiou este passo na tela. | O pedido passa para Confirmado. | |
| R-02 (`RS-21`) | Abra o pedido e use Exportar dados. | O arquivo XML traz o grupo "Prometheus: contatos" com nome, e-mail, telefone, finalidade, observações, empresas e cargos do Contato Fictício Um; nada do Contato Fictício Dois. | |
| R-03 | Novo pedido: e-mail `contato.dois@exemplo.invalid`, tipo Remoção. Confirme pelo Mailpit como na R-01. Nota: o agente não ensaiou este passo na tela. | Pedido Confirmado. | |
| R-04 (`RD-04`, decisões 3D, 4C e 7B) | Como `admin.teste`, abra Prometheus › Sistema › Pedidos de privacidade e o pedido da R-03. Antes de clicar, leia o quadro "O que será removido". Depois use Excluir dados (Delete Data). Por fim, em Contatos, busque "anonimizado". | O item do menu aparece para o `admin.teste`. O quadro diz "1 contato do Prometheus com este e-mail será anonimizado: nome, e-mail, telefone e observações serão apagados; as ligações com empresas ficam." (no pedido de exportação, o quadro não aparece). Ao excluir: mensagem "1 contato do Prometheus anonimizado." O contato vira "Contato anonimizado nº <número>", gravado assim no cadastro (a busca o acha), situação Anonimizado, sem e-mail, telefone, observações, finalidade e cargo; abre só para consulta. A ficha da ABI continua listando-o na aba Contatos. A trilha registra a anonimização, quem fez e o motivo "Pedido de privacidade nº <número>". | |
| R-05 | Contatos › marque o Contato Fictício Um › Anonimizar. | Pede motivo e avisa que não se desfaz. Cancele: o passo só confere o diálogo (o contato fica para a 3.7). | |

### 3.6 Colaboradores e filas

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| L-01 (`RF-ORG-003`) | Como `admin.teste`: Cadastros › Colaboradores › Novo. Sem conta de acesso, nome "Colaborador Fictício Sem Conta", área principal IA Cognitiva, marque "Apto a conduzir prospecções". Salvar. | Recusado: "Quem é apto precisa de conta de acesso para aceitar a delegação." Desmarcando a aptidão, grava. | |
| L-02 | Novo colaborador com a conta `lider1.teste`, área principal IA Cognitiva, apto a conduzir. Salvar. Depois Filas por área › IA Cognitiva, fila de condução. | O nome vem da conta. A carga aparece como "— de 20". A fila de condução de IA Cognitiva tem o Líder Fictício Um na posição 1. | |
| L-03 | Novo colaborador com a conta `lider2.teste`, área principal Modelagem e Simulação, apto a conduzir. Salvar. | Entra na posição 1 da fila de condução de Modelagem e Simulação; a fila de IA Cognitiva não muda. | |
| L-04 (`RN-37`) | Abra o Líder Fictício Dois e acrescente a área de apoio IA Cognitiva. Salvar. | Ele entra no fim da fila de condução de IA Cognitiva (posição 2). A ficha mostra a posição dele em cada fila. A trilha registra a entrada na fila. | |
| L-05 (`RN-37`) | Inative o Líder Fictício Um, com motivo. | Ele sai da fila de IA Cognitiva e o Líder Fictício Dois sobe para a posição 1. A trilha registra a saída. Reative o Líder Fictício Um: ele volta no fim (posição 2). | |
| L-06 | Como `coord.teste`, abra Colaboradores › Novo e tente escolher a conta de acesso. | O campo Conta de acesso fica só leitura (só o Administrador liga). | |
| L-07 (`RN-37`) | Duas sessões. Sessão 1 (`coord.teste`): Filas por área › IA Cognitiva, condução › Reordenar; use Descer no primeiro, sem salvar. Sessão 2 (`admin.teste`): abra a mesma fila. | A sessão 2 vê "Em reordenação por <nome do `coord.teste`> desde <hora>". | |
| L-08 (`RN-37`) | Sessão 2: Auditoria › Bloqueios ativos › encerre a reserva da fila, com motivo. Abra a fila › Reordenar › mude a ordem › Salvar nova ordem, com motivo › Concluir. Sessão 1: Salvar nova ordem, com motivo. Nota: o agente não ensaiou este passo na tela. Se a reserva da fila não aparecer em Bloqueios ativos para encerrar, espere o tempo do bloqueio (parâmetro `bloqueio.expira_minutos`) e siga com a sessão 1. | Sessão 1 recusada: "A fila mudou desde que você a abriu: nada foi gravado." A fila fica na ordem da sessão 2. | |
| L-09 (`RN-37`) | Sessão 1: feche, abra Reordenar de novo, mude a ordem e Salvar nova ordem com o motivo "Teste de reordenação". | Pede o motivo; grava; a trilha mostra a ordem antes e depois e o motivo. "Voltar à ordem automática" devolve a ordem pela entrada ou pela última designação. | |
| L-10 | Enquanto a sessão 1 está em Reordenar, a sessão 2 abre o Líder Fictício Dois e tira a área de apoio IA Cognitiva. Salvar. | Recusado: a fila está sendo reordenada por outra pessoa; nada foi gravado. | |
| L-11 (`RN-37`, decisão 9C) | Sessão 1: Reordenar › Voltar à ordem automática › Salvar nova ordem. No diálogo "Esta ordem é igual à automática", use Cancelar; depois Salvar nova ordem › Fixar esta ordem, com motivo. Por fim, Reordenar › Voltar à ordem automática › Salvar nova ordem › Manter automática, com motivo. | O diálogo diz o nome da fila e pergunta entre Cancelar, Fixar esta ordem e Manter automática; Cancelar não grava nada. Fixar pede o motivo, grava, e todos da fila ficam com a marca "Ajuste manual"; a trilha mostra a ordem antes e depois. Manter pede o motivo, grava e tira as marcas. | |

### 3.7 Permissões

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| A-01 (`RF-ACL-006`) | Como `leitor.teste`: Cadastros › Empresas; abra uma empresa pela lista. Faça o mesmo em Contratos anteriores e Contatos. | Consulta a lista e a ficha, que abre só para leitura (título com o nome, campos travados, só Fechar na barra); não há Novo, Editar, Inativar nem Excluir definitivamente. | |
| A-02 (`RF-ACL-006`) | Ainda como Leitor, abra o endereço `index.php?option=com_prometheus_empresas&task=empresa.edit&id=<número da ABI>`. | Abre a mesma ficha só para leitura, sem bloqueio (em Auditoria › Bloqueios ativos, como `admin.teste`, a ABI não aparece); nada abre para edição. | |
| A-03 (`RF-ACL-006`) | Entre na administração como `empresa.teste`. | Não entra: o perfil Empresa / Parceiro convidado não acessa a administração nem nenhum cadastro. | |
| A-04 | Como `coord.teste`: Contatos, marque o Contato Fictício Um. | Não há Anonimizar (só o Administrador). Inativar e Reativar, com motivo, funcionam. | |

### 3.8 Celular

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| M-01 (`RI-10`) | Em 360 px: Empresas (lista e ficha da ABI, com as abas Dados, Unidades, Contratos anteriores e Contatos), Nova empresa, Contratos anteriores, Contatos (lista, ficha, o contato inativo e o anonimizado), a ficha da empresa inativa com Mais ações aberto, Colaboradores (lista e ficha), Filas por área e Reordenar (com o diálogo da ordem igual à automática), o menu com Pedidos de privacidade e o pedido de privacidade com o quadro "O que será removido". | Nenhuma tela rola na horizontal; as listas próprias viram cartões; as abas da ficha viram sanfona; o diálogo do motivo cabe na tela. | |
| M-02 (`RI-10`) | Em 360 px, repita o C-04 (aviso "Matriz encontrada") e o L-07 (Subir e Descer). | O aviso e os botões cabem na tela, sem rolagem horizontal. | |

## 4. Conferido pelo agente

| Critério | Como foi conferido |
| --- | --- |
| `RR-03`, ponto de atenção 6 (Joomla descartável) | Num Joomla 6.2.2 descartável com MariaDB 11.8, em 05/12/2026: pacote 1.0.0 montado do commit `ba5737a` (o `main` da entrega 1, antes do PR #35) instalado; criados um domínio com três valores (um inativo), uma vigência nova de `bloqueio.expira_minutos` e permissões alteradas nas Opções de Configuração e de Regras; atualizado para o 1.1.0 deste ramo. Uma foto do banco antes e depois (domínios e valores, parâmetros e vigências, `params` e permissões dos componentes da Base, grupos, usuários e grupos, módulo do menu, níveis de acesso, moedas e termos) não mudou em nenhuma linha. Os três componentes novos e o plugin de privacidade se instalaram, ligados, com as 14 tabelas, os 11 domínios (1.332 subclasses da CNAE, 21 seções, 27 UF; porte, natureza e área protegidos), os 3 parâmetros novos, a ACL da especificação e o `core.admin` no `com_privacy` para o Administrador; o menu Prometheus ganhou o grupo Cadastros. Os arquivos da Base foram trocados pela versão nova (os componentes da Base continuam em 1.0.0: nenhum banco deles mudou). Comparação do núcleo com o pacote oficial 6.2.2: saída 0, sem arquivo alterado, faltando ou sobrando; as pastas ignoradas são só as do Prometheus e o pt-BR de teste. |
| Telas da entrega 1 com a biblioteca 1.1.0 | No mesmo Joomla, como Administrador, a 1280 e a 360 px: lista e ficha de Domínios e lista de Valores sem rolagem horizontal; a ficha não tem "Salvar como cópia" e a tarefa enviada à mão responde 403 sem criar domínio; Fechar devolve a posse (`checked_out` vazio); inativar com motivo grava e audita, e o título do diálogo mostra "Alfa $& $1 teste" como foi digitado (correção do `motivo.js`); a reordenação dos valores grava a ordem nova e audita. |
| `RR-03` na AL_XAVIER | Em 04/12/2026, 21h48 (Brasília), pelo Remote Control: Joomla 6.2.0 com o pacote 1.0.0 da entrega 1; cópia do banco e dos arquivos em `C:\Projetos\Prometheus-Joomla-copias\2026-12-04_2148` (dump completo, arquivo lido de volta sem erro); pacote 1.1.0 montado do commit `708de5d`, SHA-256 `66f9edd8f71aa8164f5143b946d9b952228b6e2349cbedebf65c38dc5b13a6b9`, instalado como www-data com `umask 022`. Ficaram ativos os três componentes novos e o plugin de privacidade; a Base continua em 1.0.0; `configuration.php` sem mudança; 11 domínios novos com 1.402 valores (1.332 subclasses da CNAE); tabelas de negócio novas vazias. Comparação do núcleo com o pacote oficial 6.2.0 (soma da API do GitHub): nenhum arquivo alterado, faltando ou sobrando, saída 0. Às 22h02, com as correções da revisão final (PR #42): cópia em `C:\Projetos\Prometheus-Joomla-copias\2026-12-04_2202`; pacote 1.1.0 montado do commit `a216e4a`, SHA-256 `9f4782d5d61a3e87bcc12137237a7035f704a1a6c849319cd724069c5cd5fbe1`, instalado por cima (o instalador atualiza os arquivos dos componentes na mesma versão); `configuration.php` sem mudança; arquivos novos conferidos no contêiner; núcleo comparado de novo, saída 0. Às 23h26, com as decisões da verificação (PR #45): cópia em `C:\Projetos\Prometheus-Joomla-copias\2026-12-04_2326`; pacote 1.1.0 montado do commit `bfc4cb9`, SHA-256 `398420617f1d02f4bcb5d3b3fc3c6e93fc3896c4704bdcc3d77ed231c18c2612`, instalado por cima; `configuration.php` sem mudança; overrides e biblioteca novos conferidos no contêiner; núcleo comparado de novo, saída 0. |
| Decisões de 05/12/2026 (1B, 3D, 4C, 5A, 7B, 9C) | Num Joomla 6.2.2 descartável com MariaDB 11.8, em 05/12/2026, com o pacote 1.1.0 deste ramo, a 360 px e a 1280 px (Playwright), com Coordenação, Leitor e um Administrador do Prometheus que não é Super Users. 1B: empresa, contrato anterior e contato inativos abrem só para leitura, sem bloqueio de edição (`checked_out` vazio), com o nome no título, o aviso de quem inativou, quando e o motivo, "Inativado em" no quadro Registro e Mais ações (Reativar; no contato, também Anonimizar só para o Administrador) e Fechar; gravar no inativo pela tarefa, à mão, é recusado; o Reativar do contato com a empresa inativa recusa com "A empresa está inativa: reative-a antes de reativar este registro."; o Leitor não tem link para a ficha e a URL de edição é recusada; nenhuma tela rola na horizontal. 3D: o pedido de remoção mostra "1 contato do Prometheus com este e-mail será anonimizado…" (e "Nenhum contato…" para e-mail sem contato); o de exportação não mostra o quadro. 4C: o item Prometheus › Sistema › Pedidos de privacidade aparece para o Administrador e não para a Coordenação. 7B: Excluir dados grava "Contato anonimizado nº 2" no cadastro, e a busca por "anonimizado" o acha. 5A: as Opções do `com_privacy` não têm aba Permissões e só abrem para quem tem `core.admin` global (o núcleo, `ConfigHelper::canChangeComponentConfig()`), então não há passo de tela; o pedido ao AJAX das permissões (`com_config`, `application.store`) que daria `core.admin` no `com_privacy` à Coordenação foi recusado com a mensagem do plugin, tanto para o Administrador quanto para o Super Users, e as regras do ativo não mudaram. 9C: com a ordem igual à automática, Salvar nova ordem abre a pergunta; Cancelar não grava; Fixar grava todos com ajuste manual (trilha `1,2,3` → `1*,2*,3*`); Manter tira as marcas; com a ordem diferente, vai direto ao motivo. |
| `RQ-MAN-07` | O Deptrac roda com `--fail-on-uncovered` em todo PR; Contatos e Colaboradores só usam Empresas pelo serviço público. |

## 5. Decisões pendentes

Pendências abertas desta entrega (e a última da entrega 1) em `docs/requisitos/pendencias.md`. Responda quando quiser; nenhuma bloqueia este roteiro.

- **PEN-204** (entrega 1): dispensa de requisito da transição — quem concede, por quanto tempo e se se inativa.
- **PEN-205**: a ficha de um valor de domínio aberta antes de uma reordenação grava de volta a ordem antiga.

As decisões de 05/12/2026 (PEN-206 a PEN-209 e as escolhas do agente) estão aplicadas na especificação e neste roteiro.

## 6. Ao terminar

Responda na conversa com os números que falharam e o que viu. Os que passaram viram testes no PR da tarefa 2.7.
