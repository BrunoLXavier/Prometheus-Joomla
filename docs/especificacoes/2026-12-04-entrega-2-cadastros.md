# Entrega 2, os Cadastros: especificação

Data: 2026-12-04 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 04/12/2026)

## Objetivo

Põe de pé os cadastros de que a prospecção depende: as empresas (atendidas e parceiras), pela raiz do CNPJ, com unidades, sigla, CNAE, porte e contratos anteriores; os contatos das empresas, com a finalidade do tratamento e a anonimização a pedido do titular; e a equipe do ISI SVP, com áreas, perfil, aptidões, carga e as filas de cada área. Ao fim, a equipe cadastra empresas e contatos, a Coordenação mantém os colaboradores e as filas, e o Administrador atende o pedido de privacidade de um contato, tudo auditado e com bloqueio de edição, no computador e no celular. A entrega 3 (Entrada) usa esses cadastros na prospecção e na delegação.

Base: especificação do plano (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`), seções 2 (Cadastros, Plugins) e 4; especificação da entrega 1 (`docs/especificacoes/2026-12-03-entrega-1-base.md`), cujo padrão de lista e edição vale aqui sem repetição; manual do processo, seções 7.2.16 (cadastro de equipe), 7.4 (cadastro de empresas, contatos e contratos anteriores) e 7.4.1 (domínios); D-18.

## Escopo

- Dentro:
  - `com_prometheus_empresas`: empresas, unidades, sigla da raiz, CNAE e segmento, porte, contratos anteriores, indicação de empresa nova.
  - `com_prometheus_contatos`: contatos, ligação com uma ou mais empresas, finalidade, anonimização.
  - `com_prometheus_colaboradores`: colaboradores, áreas, perfil, aptidões, vínculo com o usuário do Joomla, filas de condução e de execução por área, carga (só a moldura, ver "Fora").
  - `plg_privacy_prometheus`: exportação e remoção (anonimização) dos dados de contato pelo componente de privacidade nativo do Joomla.
  - Sementes da entrega: domínios, parâmetros, ações da ACL e itens do menu "Prometheus · Cadastros"; a lista das subclasses da CNAE 2.3 gerada do arquivo oficial da CONCLA por um script de `ferramentas/`.
  - Pacote 1.1.0, instalação na AL_XAVIER, roteiro de verificação do Bruno e, depois da verificação, o PR dos testes.
- Fora:
  - Contagem de prospecções e prospecções aceitas na ficha da empresa, a parte "prospecção Aceita" da empresa nova (RN-25), a carga calculada (RN-34, RN-35, RN-78), a delegação e o histórico de delegações: dependem das prospecções e entram na entrega 3. Nesta entrega, a carga e a última designação aparecem como "—", e a empresa nova conta só os contratos anteriores. A entrega 3 completa os cálculos por evento, sem mudar estes componentes.
  - Contas-alvo (C35, D-19): ficam no `com_prometheus_funil`, entrega 6.
  - Exportar as listas em planilha (RF-ACO-005): entra na entrega 6, para todas as listas de uma vez.
  - Consulta do CNPJ em serviço externo (Receita Federal ou terceiros): não foi pedida.
  - O feedback da equipe sobre a versão congelada (PEN-201): entra depois, num PR de ajuste (decisão 1A).
  - A versão congelada (`BrunoLXavier/Prometheus`, `C:\Projetos\Prometheus-v2`, VM do Azure).

## Decisões desta entrega

Questionário de 04/12/2026, respondido pelo Bruno no mesmo dia: **1A 2A 3A 4A 5A 6B**. Já aplicadas nos requisitos (RF-ORG-003, RF-ORG-006, RN-37, RD-04, C04 a C07, C34, D-18 e manual, seções 7.2.16 e 7.4).

| # | Pergunta | Decisão |
| --- | --- | --- |
| 1 | Feedback da equipe sobre os cadastros (PEN-201) | A: seguir agora; o feedback entra depois, num PR de ajuste |
| 2 | Colaborador sem usuário do Joomla | A: vínculo opcional, obrigatório para quem é apto a conduzir ou a executar |
| 3 | Uma ou duas filas por área | A: duas filas por área, a de condução e a de execução |
| 4 | Como a fila se ordena | A: pela data da última designação (a mais antiga primeiro), com reordenação manual pela Coordenação, com motivo e auditoria |
| 5 | Anonimização do contato e a auditoria | A: a auditoria nunca guarda nome, e-mail e telefone do contato, só que mudaram (máscara); a anonimização só altera o cadastro |
| 6 | Sigla da raiz do CNPJ | B: gerada pelo sistema, sem edição |

Escolhas do agente, que o Bruno pode corrigir. Na verificação de 05/12/2026 ele confirmou a sigla (8A), a contagem da aba Contatos só com os ativos (6A) e o colaborador sem máscara de dado pessoal (10A), e decidiu as outras como está escrito abaixo:

- **Geração da sigla:** as iniciais das palavras da razão social, sem acento, sem as palavras de ligação (de, da, do, dos, das, e) e sem as da forma jurídica (Ltda, S.A., S/A, ME, EPP, Eireli), de 2 a 4 letras; com uma palavra só, as 3 primeiras letras dela; os algarismos do começo da primeira palavra não contam ("3M do Brasil" dá "MB"), mas, quando as letras não chegam a 2 posições, a base são as 2 a 4 primeiras letras e algarismos da primeira palavra ("3M" dá "3M"); repetida, ganha 2, 3 e assim por diante. Gerada na gravação da primeira empresa da raiz e reservada para sempre, mesmo depois da exclusão definitiva da última empresa da raiz (PEN-125).
- **Contato ligado a uma ou mais empresas**, com o cargo em cada uma (tabela `contato_empresa` da especificação do plano). O manual fala de "os contatos de cada empresa"; a aba Contatos da ficha da empresa mostra os ligados a ela, e "Vincular contato existente" evita a pessoa repetida quando ela muda de empresa ou atende a duas.
- **Anonimização por dois caminhos:** a ação "Anonimizar" na ficha e na lista do contato (motivo obrigatório) e o pedido de remoção no componente de privacidade nativo (o plugin anonimiza os contatos com o e-mail do pedido). Os dois fazem a mesma coisa. A ação `prometheus.anonimizar` vai só ao Administrador.
- **Ordem da fila guardada, não recalculada:** a fila guarda a posição de cada um. Quem entra (ganhou a área ou a aptidão, ou foi reativado) vai para o fim; a designação (entrega 3) manda o designado para o fim; quem sai (perdeu a área ou a aptidão, ou foi inativado) sai, e as posições se recompactam. Isso dá a ordem pela última designação da decisão 4A, e o ajuste manual da Coordenação vale até a próxima designação da pessoa.
- **Ordem automática e fim do ajuste manual:** "Voltar à ordem automática" põe a fila pela entrada ou pela última designação de cada um, a mais recente das duas, a mais antiga primeiro; no empate, fica a ordem atual. Ao salvar uma ordem igual à automática, a tela pergunta (decisão 9C, 05/12/2026) se a fila volta à ordem automática (não guarda ajuste manual e limpa as marcas que houver) ou se a ordem fica fixada como ajuste manual da Coordenação, valendo até a próxima designação de cada um.
- **ACL dos cadastros:** consultar empresas, contatos e colaboradores: todos os perfis internos. Criar e editar empresas e contatos: todos os internos menos o Leitor. Inativar e reativar empresa e contato: Coordenação e Administrador. Contratos anteriores (criar, editar, inativar e reativar): Coordenação, PMO de PDI, Financeiro / Controladoria e Administrador. Colaboradores (criar, editar, inativar e reativar) e reordenar fila (ação `prometheus.fila_reordenar`): Coordenação e Administrador; ligar o usuário do Joomla ao colaborador (ação `prometheus.conta_ligar`, que o servidor confere ao gravar e que o plugin dos grupos só deixa conceder ao Administrador): só o Administrador ("Conta de acesso é a conta ligada pelo Administrador", manual 7.2.16). Anonimizar: Administrador. Excluir definitivamente: Administrador (como na Base). O perfil Empresa / Parceiro convidado não vê nenhum cadastro. Pedidos de privacidade: o pacote concede `core.admin` no ativo `com_privacy` ao Administrador, porque sem ele o componente responde 403 (o `com_privacy` só abre com `core.admin`); o item "Pedidos de privacidade" do menu Sistema aparece para ele por um override do módulo de menu da administração no template filho (decisão 4C, PEN-209).
- **Parâmetros semeados:** `cliente.anos_cliente_novo` = 3 (RN-25), `conducao.limite_por_lider` = 20 (RN-34) e `execucao.limite_por_responsavel` = 5 (RN-35); os dois limites só aparecem como "de 20" e "de 5" até a entrega 3.
- **`core.admin` no `com_privacy`** (decisão 5A, 05/12/2026): o `core.admin` dado ao Administrador no `com_privacy`, para ele abrir os pedidos, também passaria na gravação de permissões do `com_privacy` pelo AJAX das permissões do `com_config` (a tela de Opções do `com_privacy` não tem aba Permissões e só abre com `core.admin` global); o `plg_user_prometheusgrupos` recusa conceder esse `core.admin` a qualquer outro grupo, como já faz com as ações só do Administrador.
- **Chave estrangeira entre componentes:** a FK de `contato_empresa` para a tabela das Empresas é acoplamento de esquema entre componentes da mesma camada, aceito como rede de segurança da integridade; obriga a ordem de instalação Empresas antes de Contatos (a do manifesto do pacote).

## Comportamento

O padrão de lista e edição da entrega 1 vale em todas as telas: inativar e reativar com motivo, exclusão definitiva só do Administrador com verificação de dependências, bloqueio de edição, edição em página própria com o quadro "Registro" e a aba "Histórico", listas próprias em cartões no celular, textos nos três `.ini`, datas em America/Sao_Paulo.

### `com_prometheus_empresas`

- **CNPJ** (RF-ORG-001, manual 7.4): aceito com ou sem máscara, com espaços e em letras minúsculas; grava as 14 posições, alfanumérico (IN RFB 2.229/2024): as 12 primeiras são letras maiúsculas ou algarismos e as 2 últimas, os dígitos verificadores, sempre algarismos; confere os dígitos verificadores pelo módulo 11, em que cada posição vale o código ASCII do caractere menos 48 (o CNPJ só numérico continua válido); não muda depois de gravado; CNPJ repetido é recusado ao salvar, com o link para a empresa que já existe. Assim que o número digitado fica completo e válido, a tela consulta o servidor e mostra, sem bloquear a digitação, "Matriz encontrada" (a raiz já tem matriz; a razão social é o link) ou "Já cadastrada" (com o link). Quem não pode consultar empresas não vê aviso.
- **Raiz, matriz e unidades** (RF-ORG-002): empresas com a mesma raiz (8 primeiras posições) são uma só empresa; a matriz é a de ordem 0001; a unidade se liga à matriz da raiz, ativa ou inativa, e a matriz cadastrada depois das unidades passa a reuni-las. Na lista, a unidade aparece recuada sob a matriz. Na ficha da matriz ativa, "Nova unidade desta matriz" (para quem cria empresas) abre o formulário com a raiz, a razão social, o porte, o tipo e a CNAE da matriz; faltam as 6 posições finais e a UF. Matriz inativa: o botão some e o endereço direto é recusado.
- **Sigla da raiz** (RF-ORG-006, decisão 6B): gerada na gravação da primeira empresa da raiz (regra em "Escolhas do agente"), só leitura em todas as empresas da raiz ("Vem da raiz"), única sem diferença de maiúsculas, auditada na criação, reservada depois da exclusão definitiva.
- **Campos** (C04 a C06, RF-ORG-005, RF-ORG-007, RN-25): razão social (obrigatória), nome fantasia (até 200), tipo de empresa, porte (PME ou Grande) e a fonte do porte, UF da unidade atendida (todos obrigatórios), CNAE (subclasse, opcional, seleção com busca no servidor pelo código com ou sem máscara ou por parte da descrição, agrupada pela seção), segmento (a seção da CNAE, calculado na leitura, com o cadeado; vazio sem CNAE), observações (até 2000). A CNAE inativada continua na empresa que a usa; código fora da lista aparece com "fora da lista" até ser trocado. A lista filtra por situação, segmento (pela seção da CNAE), porte, UF e tipo, e busca por razão social, nome fantasia, CNPJ (com ou sem máscara) e sigla.
- **Empresa nova** (RN-25): calculada, só leitura no quadro "Registro": "Sim" quando nenhuma empresa da raiz tem contrato anterior ativo com data nos últimos `cliente.anos_cliente_novo` anos (nem, a partir da entrega 3, prospecção Aceita no período); "Não", com o motivo.
- **Contratos anteriores** (RF-ORG-004): aba da ficha da empresa e lista própria. Campos: número, data (não futura), natureza do serviço (domínio da C12) e origem (ISI SVP ou IST EDI), todos obrigatórios. O mesmo número não se repete na mesma empresa e origem entre os ativos (recusa com o link). Com a empresa inativa, não se cria contrato nem se reativa o inativo ("A empresa está inativa: reative-a antes de reativar este registro."). A contagem da aba considera só os ativos.
- **Registro inativo** (decisão 1B, 05/12/2026, PEN-206; manual 7.4): a empresa, o contrato anterior e o contato inativos abrem só para leitura, com o selo Inativo e, em "Mais ações" da ficha, o Reativar (para quem pode reativar) e o Excluir definitivamente (para o Administrador, com a mesma verificação de dependências, motivo e auditoria da lista), sem bloqueio de edição; o Reativar e o Excluir da lista continuam. O anonimizado também abre só para leitura, sem "Mais ações". Quem consulta mas não edita (o Leitor) abre a ficha de qualquer registro só para leitura, pelo mesmo caminho, sem "Mais ações".
- **Exclusão definitiva:** recusada enquanto houver contrato anterior, contato ligado ou (a partir da entrega 3) prospecção; a tela lista o que depende.

### `com_prometheus_contatos`

- **Campos** (RD-04, manual 7.4): nome (obrigatório), e-mail e telefone (ao menos um), finalidade do tratamento (obrigatória, domínio), observações, e as empresas a que o contato se liga, com o cargo em cada uma. Aviso fixo no formulário: CPF, documentos pessoais e dados de signatário não entram no cadastro; vão para a 08_Restrito (RN-51, RD-03).
- **Empresa inativa:** não se liga contato novo a ela nem se reativa contato só ligado a ela.
- **Auditoria** (decisão 5A): nome, e-mail, telefone e observações do contato são campos de dado pessoal; a auditoria registra que mudaram, com a máscara, nunca o valor. O cargo em cada empresa não é dado pessoal e fica em claro na trilha (decisão 2B, 05/12/2026, PEN-207). A máscara da biblioteca, que hoje cobre os campos da RN-51, passa a cobrir também esses campos.
- **Anonimização** (RD-04): pela ação "Anonimizar" (motivo obrigatório, aviso de que não se desfaz) ou pelo pedido de remoção concluído no componente de privacidade. Nome vira "Contato anonimizado nº <id>", gravado em português no cadastro, para a busca o achar (decisão 7B, 05/12/2026); e-mail, telefone, observações, finalidade e cargos ficam vazios; a situação vira "Anonimizado"; as ligações com empresas (e, depois, com prospecções) ficam. O contato anonimizado só se consulta: não se edita, não se inativa nem se reativa. A trilha registra a anonimização, quem fez e o motivo.
- **Exclusão definitiva:** recusada enquanto o contato estiver ligado a alguma prospecção (a partir da entrega 3).

### `com_prometheus_colaboradores`

- **Campos** (RF-ORG-003, D-18, C34, decisão 2A): conta de acesso (usuário do Joomla, opcional, só o Administrador liga, um usuário por colaborador, ativo, de perfil interno e fora do grupo Empresa / Parceiro convidado, conferido também no servidor; a conta já gravada continua), nome (vem do usuário quando ligado; digitado sem usuário), cargo, trilha (pesquisa ou técnica), áreas (uma principal e nenhuma ou mais de apoio), formação, competências (lista livre), setores com experiência (seções da CNAE), apto a conduzir prospecções e apto a executar projetos. Marcar uma aptidão sem conta de acesso é recusado ("Quem é apto precisa de conta de acesso para aceitar a delegação.").
- **Carga** (RN-34, RN-35, D-18): só leitura, contra o limite vigente, na ficha, na lista e na tela "Filas por área". O componente a pergunta pelo evento `onPrometheusCargaDoColaborador` (`CargaDoColaboradorEvent`, na biblioteca) a quem guarda prospecções e projetos; o que ninguém conta fica sem dado ("— de 20" e "— de 5" até a entrega 3). Se um ouvinte lança exceção, toda a carga pedida fica sem dado, o erro vai para o log e a tela segue.
- **Filas** (RN-37, decisões 3A e 4A): duas por área, a de condução (aptos a conduzir) e a de execução (aptos a executar), com quem é ativo e ligado à área, principal ou de apoio. A gravação do colaborador põe no fim, tira e recompacta (regra em "Escolhas do agente"), na mesma transação, e audita. A tela "Filas por área" mostra a fila escolhida só para leitura; "Reordenar" reserva aquela fila (o bloqueio de edição da Base), arrastar ou Subir e Descer muda a ordem, "Salvar nova ordem" pede o motivo, grava e audita, e é recusada sem mudar nada se a fila mudou desde que a tela abriu. "Voltar à ordem automática" põe a fila na ordem automática (regra em "Escolhas do agente"). Enquanto a fila está reservada, os outros a veem em edição e a gravação de um colaborador que mudaria aquela fila é recusada até a reserva acabar. A ficha do colaborador mostra a posição em cada fila.
- **Exclusão definitiva:** recusada enquanto houver prospecção, delegação ou projeto que o cite (a partir da entrega 3); sem dependência, sai também das filas.

### `plg_privacy_prometheus`

Plugin do grupo `privacy`, sobre o componente de privacidade nativo (RD-04, RS-21). O Administrador registra o pedido com o e-mail do titular. Na exportação, o arquivo nativo traz os contatos com aquele e-mail (nome, e-mail, telefone, finalidade, empresas, cargos e observações: o direito de acesso do art. 18 da LGPD cobre tudo o que o cadastro guarda do titular). Na remoção, concluir o pedido anonimiza os contatos como a ação "Anonimizar", com o número do pedido como motivo (texto de idioma, em pt-BR se faltar o do usuário), e a mensagem do resultado diz quantos foram anonimizados. Antes do clique, a tela do pedido de remoção mostra quantos contatos do Prometheus serão anonimizados, por um override da visão `request` do `com_privacy` no template filho da administração, que pergunta ao `ContatosService` (decisão 3D, 05/12/2026, PEN-208). Antes de tocar em qualquer contato, o plugin recusa o pedido se quem conclui não puder anonimizar (só o Administrador) ou se um contato estiver aberto por outra pessoa. Sem contato com o e-mail, o plugin não faz nada e diz isso.

### Sementes, menu e pacote

- **Domínios** (RD-19, manual 7.4.1): tipo de empresa (6 valores), porte (PME e Grande, protegidos), fonte do porte (Declaração da empresa, Dado público), UF (27), segmento (as 21 seções da CNAE, A a U), subclasse da CNAE (as subclasses da CNAE 2.3, não protegidas), origem do contrato anterior (ISI SVP, IST EDI), natureza do serviço (C12, protegidos), área de enquadramento (as 3 linhas de pesquisa, protegidas), trilha (pesquisa, técnica) e finalidade do tratamento do contato. Cada componente semeia os seus pela porta de semente da Base, idempotente pelo código.
- **CNAE:** um script em `ferramentas/` lê o arquivo oficial da CONCLA e gera a semente das subclasses (código de 7 dígitos, descrição e seção); a descrição é o texto oficial do IBGE, em português, nos três idiomas (não há tradução oficial); a semente fica versionada no componente de empresas.
- **Menu "Prometheus":** grupo "Cadastros" com Empresas, Contratos anteriores, Contatos, Colaboradores e Filas por área; no grupo "Sistema", o item nativo de pedidos de privacidade para quem o administra, inclusive o Administrador do Prometheus (override do módulo de menu, decisão 4C).
- **Pacote 1.1.0:** acrescenta os três componentes e o plugin; a atualização sobre a 1.0.0 da AL_XAVIER cria as tabelas novas pelos `sql/updates` dos componentes novos (instalação deles) e mantém os dados da Base.

## Regras de negócio

Esta entrega não cria regra de negócio nova; as decisões do questionário reescreveram RF-ORG-003, RF-ORG-006, RN-37, RD-04, C04 a C07 e C34, e o manual (D-18, 7.2.16 e 7.4). Implementa RF-ORG-001 a 007, RN-25 (sem a prospecção Aceita), RD-03 (aviso no contato), RD-04, RS-21 e a moldura de RN-34, RN-35 e RN-37 para a entrega 3.

## Mockups

Alta fidelidade, clicável, em computador e celular de 360 px, tema claro e escuro: <https://claude.ai/artifact/ByYR6nxRgBJTPxR2r8eiCy> (cópia em `/mnt/project-files/entrega-2/prometheus-cadastros.html`). Aprovados pelo Bruno em 04/12/2026; depois da aprovação, a versão 2 alinhou ao manual (seções 7.2.16 e 7.4) o porte (PME ou Grande, fonte "Declaração da empresa" ou "Dado público"), os campos do contrato anterior (número, data, natureza do serviço e origem), o "ao menos e-mail ou telefone" do contato e a carga como "—". As telas que mudaram com as decisões da verificação de 05/12/2026 (ficha inativa só leitura, 1B; pergunta da ordem igual à automática, 9C) estão em <https://claude.ai/artifact/KsMfceowdLaaSfCcnTNYJF> (cópia em `/mnt/project-files/entrega-2/prometheus-cadastros-v3.html`), grupo "Decisões de 05/12"; a contagem na tela do pedido (3D) e o item do menu Sistema (4C) já estavam nos mockups aprovados.

## Critérios de aceite

- [ ] `RF-ORG-001`: quando alguém digita um CNPJ com dígito verificador errado, então o formulário recusa ao salvar; com o CNPJ já cadastrado, recusa com o link da empresa existente.
- [ ] `RF-ORG-005`: quando o CNPJ digitado fica completo e é de uma raiz com matriz, então aparece "Matriz encontrada" com o link, sem bloquear a digitação.
- [ ] `RF-ORG-002`: quando a matriz é cadastrada depois de uma unidade da mesma raiz, então a unidade passa a aparecer sob a matriz.
- [ ] `RF-ORG-006`: quando a primeira empresa de uma raiz é gravada, então a sigla é gerada pelas iniciais da razão social, única, e não há campo para editá-la; sigla repetida ganha algarismo; depois da exclusão definitiva da última empresa da raiz, a sigla continua reservada.
- [ ] `RF-ORG-007`: quando a CNAE muda, então o segmento muda junto; o filtro de segmento acha a empresa pela seção da CNAE.
- [ ] `RN-25`: quando a raiz tem contrato anterior ativo com data dentro de `cliente.anos_cliente_novo` anos, então "Empresa nova" mostra "Não" com o motivo; sem contrato no período, "Sim".
- [ ] `RF-ORG-004`: quando alguém grava um contrato com data futura ou com número repetido na mesma empresa e origem, então a gravação é recusada.
- [ ] `RF-BAS-002`: quando o Administrador pede a exclusão definitiva de uma empresa com contato ou contrato, então a exclusão é recusada e a tela lista o que depende.
- [ ] `RD-04`: quando um contato é gravado sem finalidade ou sem e-mail e sem telefone, então a gravação é recusada.
- [ ] `RD-04`: quando o e-mail de um contato muda, então a trilha mostra que o e-mail mudou, com a máscara, sem o valor antigo nem o novo.
- [ ] `RD-04`: quando o Administrador conclui um pedido de remoção com o e-mail de um contato, então o contato fica anonimizado, as ligações com empresas ficam e a trilha registra a anonimização.
- [ ] `RS-21`: quando o Administrador exporta um pedido de exportação com o e-mail de um contato, então o arquivo traz os dados do contato.
- [ ] `RF-ORG-003`: quando alguém marca "Apto a conduzir" num colaborador sem conta de acesso, então a gravação é recusada com o motivo.
- [ ] `RN-37`: quando um colaborador apto a conduzir ganha uma área, então ele entra no fim da fila de condução dela; ao ser inativado, sai e as posições se recompactam; tudo na trilha.
- [ ] `RN-37`: quando a Coordenação reordena a fila e outra pessoa a reordenou antes, então a gravação é recusada sem mudar nada; sem conflito, pede o motivo e audita.
- [ ] `RF-ACL-006`: quando o Leitor abre Empresas, então consulta a lista e a ficha (só leitura) mas não tem Novo, Editar, Inativar nem Excluir, e a URL direta da edição só abre a ficha para leitura, sem bloqueio, e a gravação é recusada; o perfil Empresa / Parceiro convidado não acessa nenhum cadastro.
- [ ] `RI-10`: quando qualquer tela dos Cadastros é aberta a 360 px, então nenhuma rola na horizontal.
- [ ] `RR-03`: quando o pacote 1.1.0 é instalado na AL_XAVIER sobre o 1.0.0, então a comparação do núcleo não acha diferença e os dados da Base ficam.
