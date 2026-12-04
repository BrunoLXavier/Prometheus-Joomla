# Entrega 1, a Base: especificação

Data: 2026-12-03 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 03/12/2026)

## Objetivo

Põe de pé o que todas as outras entregas usam: a biblioteca comum (dinheiro, parâmetros, domínios, auditoria, bloqueio, inativação, filtro da RN-18, relógio, base do MVC), os quatro componentes da Base (Configuração, Regras, Auditoria e Termos), os plugins transversais, o pacote definitivo com a semente dos perfis e da ACL, o menu "Prometheus" e o tema da administração com a identidade da Firjan SENAI. Ao fim, o Administrador mantém domínios, moedas, cotações, parâmetros, termos e requisitos das transições pela tela, tudo auditado e com bloqueio de edição, no computador e no celular.

Base: especificação do plano (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`), seções 1, 2 (Base, Biblioteca, Plugins, `tpl_prometheus_admin`), 5 e 10; ADRs 0005 a 0012; relatório da prova de conceito (`docs/migracao/prova-de-conceito.md`).

## Escopo

- Dentro:
  - CI completo (especificação do plano, seção 5), em até 10 minutos.
  - `lib_prometheus`: valores e portas comuns, adaptadores Joomla, campos de formulário comuns, base do MVC, trait do fluxo de trabalho, eventos próprios e leitura dos padrões do `config.xml`.
  - `com_prometheus_configuracao`, `com_prometheus_regras`, `com_prometheus_auditoria` e `com_prometheus_termos`, com as telas do mockup.
  - `plg_content_prometheusauditoria`, `plg_system_prometheusbloqueio`, `plg_user_prometheusgrupos`, `plg_user_prometheussenha`, e as versões definitivas de `plg_system_prometheusficha` e `plg_workflow_prometheus`.
  - `pkg_prometheus` definitivo: instalação e atualização, semente dos grupos (perfis) e da ACL da Base, semente dos domínios, moedas e parâmetros que a Base usa, menu "Prometheus".
  - `tpl_prometheus_admin`: paleta, fonte, tema claro e escuro, camada responsiva das telas nativas, versão do pacote no menu do usuário, tela de entrada.
  - Instalação na AL_XAVIER, roteiro de verificação do Bruno e, depois da verificação, o PR dos testes.
- Fora:
  - Componentes de Cadastros, Processo, Gestão, Portal e Apoio, com os domínios, parâmetros e requisitos de transição deles (cada entrega semeia os seus). A tela "Requisitos da transição" nasce vazia: os requisitos chegam com os componentes que sabem conferi-los (entrega 3 em diante).
  - Os módulos do painel (entregas 3 e 6), o ícone da IA e o botão de achado no cabeçalho (entrega 9; o tema já reserva o lugar).
  - Busca da PTAX no Banco Central (RD-16, RD-17): a cotação é digitada; a integração entra quando o Bruno pedir (PEN nova, se ele quiser).
  - O aviso de fim de sessão no cabeçalho com "Continuar conectado" (RS-03, segunda metade): as telas de edição do Joomla mantêm a sessão viva enquanto abertas (keepalive), o que briga com a contagem da inatividade; vai para a PEN-203, a decidir com o Bruno.
  - Página da regra na wiki atualizada pela mudança de parâmetro (RF-REG-003, segunda metade): a wiki é a entrega 8; até lá, a mudança só é auditada.
  - A versão congelada (`BrunoLXavier/Prometheus`, `C:\Projetos\Prometheus-v2`, VM do Azure).

## Decisões desta entrega

Questionário de 03/12/2026, respondido pelo Bruno no mesmo dia: **1A 2A 3A 4A 5A**.

| # | Pergunta | Decisão |
| --- | --- | --- |
| 1 | Fonte do sistema | A: Figtree, servida pelo sistema (SIL OFL) |
| 2 | Manual oficial da marca | A: o tema segue com as cores medidas no site; quando o manual oficial chegar, um PR ajusta as variáveis |
| 3 | Lista de Usuários no celular | A: sem override; a tabela rola por dentro |
| 4 | Fuso das datas (PEN-200) | A: gravar em UTC (`DATETIME`, `Factory::getDate()->toSql()`) e exibir em America/Sao_Paulo; fecha a PEN-200 |
| 5 | Quando começar o código | A: a tarefa 1.1 (CI) começa antes da aprovação desta especificação, como exceção só para ela |

Escolhas do agente, que o Bruno pode corrigir:

- **Preset do menu** no `com_prometheus_configuracao` (`administrator/components/com_prometheus_configuracao/presets/prometheus.xml`), não no template: o menu continua certo se o Administrador trocar o template da administração. A especificação do plano deixava a escolha para esta entrega.
- **Grupos (perfis) semeados:** os 13 perfis de `docs/requisitos/02-partes-interessadas.md`, seção 2, como grupos do Joomla. Os internos ficam sob um grupo pai comum "Prometheus: interno" (RF-ADM-007), filho de Registered; "Empresa / Parceiro convidado" fica fora dele, sem acesso à administração. Administrador do sistema é filho do grupo Administrator do Joomla, não Super User. O código acha os três perfis de que depende pela escolha nas Opções do `com_prometheus_configuracao`, nunca pelo nome (RF-ADM-006).
- **Nível de acesso Special para os internos** (decisão do Bruno, 03/12/2026): a instalação põe "Prometheus: interno" no nível Special uma vez só (não reaplica se o Administrador tirar), porque a Barra, o Título e o Menu da administração são módulos Special e sem eles os internos que não são Administrador não teriam botões nem título. O site só serve ao portal, e o grupo da empresa fica fora; pôr os perfis sob Manager daria `core.manage` em componentes do núcleo.
- **ACL da Base:** só o Administrador tem as ações da Base (gerir domínios, moedas, parâmetros, regras, termos e encerrar bloqueio), com uma exceção: a ação `cotacao.criar` também vai à Coordenação e ao Financeiro / Controladoria, que lidam com proposta e receita (RD-17). Consultar a trilha de auditoria: Administrador e Coordenação. A RACI do manual (seção 3.2) não fala da Base; ela entra na semente dos componentes do processo, nas entregas deles.

## Comportamento

### Padrão de lista e edição (todos os componentes da Base)

Barra de ferramentas, busca, filtros, ordenação, paginação e cadeado do check-out são os do Atum. O que o Prometheus muda:

- **Sem Lixeira e sem Excluir.** No lugar, Inativar e Reativar, ambos com motivo obrigatório num diálogo (RF-BAS-001, RD-10). O inativo sai das listas e seleções; a lista tem o filtro "Situação" para vê-lo. Inativo não se edita: reativa-se antes.
- **Excluir definitivamente** só aparece ao Administrador (ação `prometheus.excluir_definitivo`, que a semente e o `plg_user_prometheusgrupos` não deixam conceder a outro grupo; RF-ACL-001). Verifica referências e regras de integridade (porta `ExclusaoDefinitiva` de cada componente); havendo dependência, recusa e lista o que depende, com o link; sem dependência, pede motivo, apaga numa transação e audita (RF-BAS-002, RD-14).
- **Valor protegido** (RD-19): não se inativa nem se exclui; só o rótulo muda. Marcado na lista.
- **Bloqueio de edição** (RF-BAS-003 a 007): abrir para editar bloqueia; a lista mostra o cadeado com "Em edição por <nome> desde <hora>". Quem abre registro bloqueado vê os dados só para leitura, a faixa com quem edita e "Tentar de novo"; o Administrador vê também "Encerrar bloqueio", com motivo, que avisa quem editava e entra na auditoria. A tela em edição manda sinal de vida; sem sinal por `bloqueio.expira_minutos` (semente 15), o bloqueio se encerra. Gravar depois disso: se ninguém mudou nem bloqueou, grava; senão, recusa, mostra os valores atuais e mantém o que foi digitado. Toda escrita (edição, inativação, ação em massa, transição) exige o bloqueio de quem escreve.
- **Edição em página própria**, uma coluna no celular, quadro "Registro" com situação, criação, última alteração e onde é usado; aba "Histórico" com a auditoria do registro (RD-12).
- **Listas próprias viram cartões no celular**, com o rótulo de cada campo vindo do `.ini` (ADR 0012).
- Todo texto de tela em chave de idioma nos três `.ini`; datas exibidas em America/Sao_Paulo; dinheiro sempre com moeda.

### `com_prometheus_configuracao`

- **Domínios** (lista e edição): nome por idioma, código estável, onde é usado, quantidade de valores, protegido, situação (RF-ADM-003, RF-BAS-009).
- **Valores do domínio** (lista e edição): a exclusão definitiva pergunta aos componentes que usam o valor pelo evento próprio `onPrometheusUsoDoValor` (quem está abaixo não lê tabela de quem está acima); código estável, rótulo nos três idiomas (o traço marca falta e alimenta Traduções pendentes), descrição, ordem, protegido, situação; Reordenar; Inativar; Excluir definitivamente com a lista do que depende.
- **Moedas** (lista e edição): código ISO 4217, nome, símbolo, casas decimais, situação (RD-15). A moeda base é o parâmetro `moeda_base` (semente BRL), com a trava da RD-15.
- **Cotações** (lista e edição): moeda, data, valor em decimal exato, fonte, quem registrou (RD-17). Mudar a tabela não altera registros antigos (RD-16).
- **Opções do componente:** os três grupos de que o código depende (RF-ADM-006) e as Permissões.
- **Preset do menu "Prometheus"** (ver Escolhas).
- Semente: moedas BRL, USD e EUR; nenhum domínio de negócio (cada entrega semeia os seus).

### `com_prometheus_regras`

- **Parâmetros** (lista): nome por idioma, código, regra de origem (RN ou RF), valor que vale hoje, desde quando, próxima vigência agendada (RF-ADM-002, RF-REG-001, RD-07).
- **Parâmetro** (edição): nova vigência com valor, início e motivo obrigatórios; tabela das vigências; cancelar uma vigência futura antes de começar. Nada se apaga nem se sobrescreve: mudar é criar vigência. Toda mudança é auditada (RF-REG-003). Tipos: inteiro, decimal, dinheiro (com moeda), dias, minutos, texto curto.
- **Requisitos da transição** (lista e edição): escolhe-se o workflow e a transição do `com_workflow`; cada requisito diz quem o confere (o componente que o oferece pelo evento `onPrometheusRequisitosDaTransicao`) e quem pode dispensar; "Dispensas concedidas" lista as dispensas com quem, quando e motivo (RF-REG-002, RN-71). Componente desligado tira os requisitos dele, com aviso (RF-TEM-003). Nasce vazia nesta entrega.
- Semente: os parâmetros que a Base usa (`bloqueio.expira_minutos` = 15, `moeda_base` = BRL, `sessao.horas_maximas` do `plg_user_prometheussenha`), com vigência desde a instalação.

### `com_prometheus_auditoria`

- **Trilha de auditoria** (lista, só leitura): quando, quem, ação, registro; filtros por período, pessoa, ação e componente; Exportar (CSV). Sem botão de excluir nem de expurgar (RD-05, RS-08).
- **Detalhe do evento** (página): dados do evento e tabela campo a campo com antes e depois (RD-12); dado da RN-51 (documento societário, CPF, signatário) sempre mascarado.
- **Bloqueios ativos** (lista): registro, com quem, desde, último sinal, aviso de expiração; Encerrar com motivo (RF-BAS-006).
- Ações auditadas: criação, alteração (antes e depois), inativação, reativação, exclusão definitiva, encerramento de bloqueio, mudança de status, mudança de permissão (RF-ACL-003) e de parâmetro. Login e falha de login continuam no registro de ações nativo do Joomla.
- Tabelas `auditoria` e `status_historico`, escritas só pela biblioteca e pelos plugins; o histórico de status não se edita (RN-73).

### `com_prometheus_termos`

- **Dicionário** (lista e edição): nome no código estável, termo nos três idiomas, sinônimos proibidos por idioma, definição, situação (RF-I18N-006).
- **Traduções pendentes** (lista): por idioma e origem (valor de domínio, nome de moeda, arquivo de idioma, modelo de e-mail nativo), as faltas de tradução e os textos que usam sinônimo proibido, cada um com o link de onde se traduz: o registro, a sobreposição nativa de idioma ou o modelo de e-mail nativo (RF-I18N-004). Sem tradução, a tela cai para o pt-BR (RF-I18N-003).
- **Importar e exportar** (página): exportar gera o `dicionario.json` e os arquivos de idioma com as sobreposições, para virar PR; importar mostra a prévia e nunca apaga o que foi criado na tela (RF-I18N-005).
- Semente: o `docs/termos/dicionario.json` vigente.

### Plugins

- `plg_content_prometheusauditoria`: grava antes e depois em toda gravação dos componentes do Prometheus e audita o encerramento de bloqueio (RD-05, RD-12, RF-BAS-006).
- `plg_system_prometheusbloqueio`: sinal de vida das telas de edição, expiração pelo parâmetro, aviso a quem editava, recusa de gravação sem o bloqueio (RF-BAS-005, 007).
- `plg_user_prometheusgrupos`: recusa excluir os três grupos protegidos e grupo com usuário, listando os usuários (RF-ADM-006, 009, 011); recusa conceder `prometheus.excluir_definitivo` a grupo que não seja o Administrador; grava na trilha, como mudança de permissão, a entrada e a saída de um usuário dos grupos (antes e depois), pela ficha do usuário e pelo lote da lista (RS-08); grava na trilha, como exclusão definitiva, cada grupo excluído, com o id, o título e o pai, um registro por grupo da árvore que o núcleo exclui junto (RF-ADM-011).
- `plg_user_prometheussenha`: recusa senha vazada (consulta por prefixo de hash, sem mandar a senha; se a consulta não responder, recusa a troca) e encerra a sessão que passa de `sessao.horas_maximas`, contadas da entrada (RS-02, RS-03). Mínimo de 12 caracteres e o algoritmo de senha são os nativos do Joomla, configurados pela semente nas Opções de Usuários. A inatividade é o tempo de sessão nativo da Configuração Global.
- `plg_system_prometheusficha` e `plg_workflow_prometheus` definitivos (ADR 0012): falha ao iniciar um componente registra no log, tira a aba dele com aviso e recusa a transição ("não foi possível conferir os requisitos de X"); carrega o `.sys.ini` do componente dono nas telas do `com_workflow`; ambos protegidos pelo script do pacote; aviso de saúde no painel, para quem administra os plugins, quando um deles está desligado (o da ponte desligada também diz que as regras dos plugins de usuário que dependem dela deixam de valer); custo da ponte medido com os componentes da entrega e com 26 simulados. O `plg_workflow_prometheus` lê os requisitos da transição pelo serviço do `com_prometheus_regras`, tira os que o registro tem dispensados (só o requisito dispensável, com dispensa ativa; o resto da regra da dispensa é a PEN-204), pergunta pela ponte só aos componentes que conferem os outros e recusa a transição quando as Regras, a ponte, a Auditoria ou um componente não respondem; grava o histórico de status (`status_historico`) e a mudança de status na trilha pelo serviço do `com_prometheus_auditoria` na mesma transação da mudança de estágio: se o histórico falha, o estágio volta (RN-73). Nenhuma ficha aceita a tarefa de lote (403), e todo modelo com fluxo usa o trait da biblioteca, sem `workflowstage_id` no lote.

### Pacote e tema

- `pkg_prometheus`: instala e atualiza tudo; o script grava os padrões das Opções, liga os plugins, protege os dois plugins da regra, cria os grupos, a ACL da Base, o menu "Prometheus" (módulo `mod_menu` com o preset) e as sementes, só no que a própria instalação criou; nunca aborta no `postflight`; a atualização respeita o que o Administrador mudou; o build confere os scripts de atualização SQL.
- `tpl_prometheus_admin` (filho do Atum): cores da Firjan SENAI em variáveis (destaque `#00ABE5` só como fundo, com texto `#212529`; link `#00729A` no claro e `#5CC9F2` no escuro), fonte Figtree servida pelo sistema, tema claro e escuro com contraste AA, cabeçalho com a linha do destaque e a trama de pontos, menu lateral escuro com o item ativo marcado, tela de entrada, versão e data da instalação do pacote no menu do usuário, camada responsiva das telas nativas (as cinco regras medidas na prova).

## Regras de negócio

Esta entrega não cria regra de negócio. Implementa RD-05 a RD-08, RD-10, RD-12, RD-14 a RD-19, RF-BAS-001 a 009, RF-ADM-002 a 004, 006, 009, 011, RF-ACL-001, 003, 005, 006, RF-REG-001, 002, 004, 005 e RF-REG-003 (sem a wiki), RF-I18N-001, 003 a 006, RF-TEM-002, RS-02, RS-03, RS-08, RI-31 e RI-32. A PEN-200 fecha com a resposta 4A do questionário (RD-06 reescrito). A integração da PTAX fica fora até o Bruno pedir.

## Mockups

Alta fidelidade, clicável, em computador e celular de 360 px, tema claro e escuro e as três fontes candidatas: <https://claude.ai/artifact/YURHLJXMyKQKJcQ3MjfMSd> (cópia em `/mnt/project-files/entrega-1/prometheus-base.html`). Aprovada pelo Bruno em 03/12/2026. Baixa fidelidade, aprovada em 02/12/2026: <https://claude.ai/artifact/VRvxpCvz5cBUZtewentFXw>.

## Critérios de aceite

- [ ] `RQ-MAN-04`: quando um PR é aberto, então todos os checks da seção 5 da especificação do plano rodam e terminam em até 10 minutos.
- [ ] `RQ-MAN-07`: quando um modelo ou uma tabela usa classe de `Dominio/` ou `Aplicacao/`, então o Deptrac falha.
- [ ] `RF-BAS-001`: quando o Administrador inativa um valor de domínio com motivo, então ele some das seleções, aparece com o filtro "Inativos" e a auditoria guarda o motivo.
- [ ] `RD-19`: quando alguém tenta inativar ou excluir um valor protegido, então a ação é recusada com o motivo.
- [ ] `RF-BAS-002`: quando o Administrador pede a exclusão definitiva de um valor em uso, então a exclusão é recusada e a tela lista quem usa; sem uso, ela pede motivo, apaga e audita.
- [ ] `RF-ACL-001`: quando o Administrador tenta conceder a exclusão definitiva a outro grupo, então a gravação é recusada.
- [ ] `RF-BAS-004`: quando um segundo usuário abre um registro em edição, então vê "Em edição por <nome> desde <hora>", consulta só para leitura e tem "Tentar de novo".
- [ ] `RF-BAS-005`: quando a tela de edição fica sem sinal além de `bloqueio.expira_minutos` e outra pessoa altera o registro, então a gravação de quem perdeu o bloqueio é recusada, com os valores atuais na tela e o digitado preservado.
- [ ] `RF-BAS-006`: quando o Administrador encerra um bloqueio com motivo, então quem editava é avisado e o encerramento entra na trilha.
- [ ] `RD-07`: quando o Administrador agenda nova vigência de um parâmetro, então o valor de hoje não muda, a lista mostra a próxima vigência e a mudança é auditada.
- [ ] `RD-16`: quando uma cotação da tabela muda, então nenhum registro que já gravou cotação muda.
- [ ] `RD-12`: quando um registro é alterado, então o detalhe do evento mostra cada campo com antes e depois.
- [ ] `RN-51`: quando a auditoria mostra campo de documento societário, CPF ou signatário, então o valor aparece mascarado.
- [ ] `RF-I18N-004`: quando um rótulo de domínio não tem tradução em es-ES, então ele aparece em Traduções pendentes com o link do registro.
- [ ] `RF-I18N-005`: quando o Administrador importa o dicionário versionado, então termos novos entram e nenhum termo criado na tela some.
- [ ] `RF-ADM-009`: quando alguém tenta excluir o grupo Coordenação, então a exclusão é recusada com o motivo.
- [ ] `RF-ACL-006`: quando um usuário sem `core.manage` de um componente da Base abre a administração, então o item não aparece no menu e a URL direta é recusada.
- [ ] `RF-TEM-003`: quando o `plg_system_prometheusficha` está desligado, então o painel mostra o aviso de saúde e as transições do Prometheus são recusadas.
- [ ] `RI-10`: quando qualquer tela da Base ou as telas nativas medidas na prova são abertas a 360 px, então nenhuma rola na horizontal.
- [ ] `RI-22`: quando o tema claro ou o escuro é usado, então texto tem contraste ≥ 4,5:1 e componentes ≥ 3:1.
- [ ] `RR-03`: quando o pacote é instalado na AL_XAVIER, então a comparação do núcleo não acha diferença.
- [ ] Atualização: quando o pacote 1.0.1 é instalado sobre o 1.0.0 com dados, então nada se perde nem se duplica e o que o Administrador mudou nas Opções fica.
