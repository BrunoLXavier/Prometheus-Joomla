# Desenvolvimento e instalação do Prometheus em Joomla: especificação

Data: 2026-12-02 · Pedido por: Bruno Xavier · Situação: aprovada (Bruno, 02/12/2026)

## Objetivo

Define como o Prometheus é construído no Joomla 6 e como chega à homologação e à produção: a divisão do pacote `pkg_prometheus` em extensões, a ordem das entregas, a integração contínua (CI), a estratégia de testes, a regra de merge, a instalação na homologação, a produção e os temas. É a base do plano `docs/planos/2026-12-02-plano-de-desenvolvimento-joomla.md` e das especificações de cada entrega.

Decisões do Bruno de 02/12/2026, na entrevista do plano: **1A 2B 3C 4A 5A 6A 7A 8B 9A 10C**; na divisão: **1A (EMBRAPII à parte) 2A 3A**; na identidade: **1A 2A**; regra do núcleo intocado; temas simples, futuristas e tecnológicos, gratuitos, mobile-first, com a identidade da Firjan SENAI. Registradas nos ADRs 0005 a 0010. Decisões de 03/12/2026 sobre o relatório da prova de conceito (`docs/migracao/prova-de-conceito.md`): ADR 0011 (um PR por componente) e ADR 0012 (ajustes do desenho).

## Escopo

- Dentro: divisão em extensões e regra de dependência entre elas; estrutura do repositório; ordem das entregas 0 a 9; CI; testes; merge; instalação na AL_XAVIER e homologação externa; produção; padrão de telas, temas e identidade visual; regra do núcleo intocado; requisitos de interface reescritos para o padrão do Atum.
- Fora: o comportamento de cada capacidade (cada entrega tem a própria especificação, com os mockups de alta fidelidade); o feedback da equipe sobre a versão congelada, que ainda não chegou e entra nas especificações das entregas; a versão congelada (`BrunoLXavier/Prometheus`, `C:\Projetos\Prometheus-v2` e a VM do Azure), que não se mexe a partir deste projeto.

## 1. Regras gerais

1. **Núcleo intocado (ADR 0006).** Nenhum arquivo do núcleo do Joomla é alterado. Tudo entra como extensão no padrão oficial (manifesto XML, namespace PSR-4, `services/provider.php`, eventos do despachante), override de layout no template filho ou plugin. Vale para componente, módulo, plugin, template, biblioteca, idioma e pacote. Conferido de dois jeitos:
   - no CI, o PR só pode mudar arquivos dentro de `extensoes/`, `ferramentas/`, `testes/`, `docs/`, `.github/`, `.claude/` e os arquivos da raiz já existentes; nada no repositório reproduz pastas do núcleo (`administrator/components/com_*` fora das nossas, `libraries/src`, `media/system`);
   - a cada instalação na AL_XAVIER e na produção, os arquivos do núcleo instalado são comparados com os do pacote oficial da mesma versão; diferença para a instalação e vai ao Bruno.
2. **Nativo primeiro.** Antes de desenvolver, confere-se se o Joomla ou uma extensão mantida da comunidade já resolve (mapeamento, `docs/migracao/mapeamento.md`).
3. **Clean Architecture em cada componente** (ADR 0004 e ADR 0012): `Dominio` e `Aplicacao` em PHP puro, sem classe do Joomla; casos de uso dependem de portas; o MVC do Joomla é a interface; tabelas e banco são adaptadores. O CRUD simples (criar, editar e gravar campos sem regra de negócio) segue o ciclo nativo `AdminModel → Table`, com o bloqueio de edição exigido no `allowSave()` do controlador; toda regra de negócio e toda transição de status passam por caso de uso, que o controlador chama. O Deptrac confere que regra de negócio não mora no modelo nem na tabela: `Model/` e `Table/` não dependem de `Dominio/` nem de `Aplicacao/`; a revisão de código confere o resto.
4. **Pacote único.** Tudo é instalado e atualizado pelo `pkg_prometheus`, com versão semântica e script de instalação que roda a semente (grupos, ACL pela matriz RACI, domínios, parâmetros, workflow, menu da administração). O instalador do Joomla não grava os padrões do `config.xml` e cria plugins desligados: o script grava os padrões das Opções de cada componente novo (leitura do `config.xml` pela `lib_prometheus`), liga os plugins e marca como protegidos `plg_workflow_prometheus` e `plg_system_prometheusficha`, sempre só no que a própria instalação criou; a atualização respeita o que o Administrador mudou. O script nunca aborta no `postflight` (o núcleo deixaria a extensão registrada e impossível de desinstalar): avisa e deixa tentar de novo. A desinstalação não é caminho de produção: deixa tabelas e linhas de fluxo e apaga ativos da ACL.

## 2. Divisão em extensões (ADR 0005)

25 componentes, um por capacidade, cada um com a própria aba de Permissões, as próprias tabelas, os três idiomas e a própria Clean Architecture, mais o componente compartilhado `com_achados`, que vem de outro projeto e segue as regras de lá (ADR 0014); 1 biblioteca; 8 plugins; 5 módulos; 2 templates filhos.

- Nomes: `com_prometheus_<capacidade>`, namespace `Prometheus\Component\<Capacidade>`; plugins `plg_<grupo>_prometheus<função>`, namespace `Prometheus\Plugin\<Grupo>\<Função>`; módulos `mod_prometheus_<função>`, namespace `Prometheus\Module\<Função>`; biblioteca `lib_prometheus`, namespace `Prometheus\Biblioteca`. O sublinhado no nome do componente funciona no instalador, nas rotas, nos idiomas, na ACL e no `com_workflow` (prova de conceito); como o MVC do núcleo deduz a opção do namespace e pluraliza em inglês, todo controlador e modelo herda de uma classe-base da `lib_prometheus` que declara `$option` e `$view_list` (ADR 0012).
- **Regra de dependência entre extensões:** a dependência só aponta para cima (Base ← Cadastros ← Processo ← Gestão, Portal e Apoio; todos dependem da biblioteca). Um componente usa outro só pelo serviço público dele, obtido com `bootComponent()`, nunca pelas tabelas do outro. Quando quem está abaixo precisa saber de quem está acima, dispara um evento: `onPrometheusRequisitosDaTransicao` (cada componente devolve o que falta para a transição) e `onPrometheusAbasDaFicha` (cada componente devolve a aba dele na ficha). Desligar um componente opcional (RF-TEM-003) tira a aba e os requisitos dele sem quebrar a ficha. A regra é conferida no CI junto com a da Clean Architecture. O Joomla só entrega eventos a plugins: o `plg_system_prometheusficha` repassa os dois eventos aos componentes ligados. As classes dos eventos, as interfaces dos ouvintes e os contextos (`com_prometheus_<capacidade>.<entidade>`) ficam na `lib_prometheus`.
- Fora do pacote, instaladas à parte depois de lido o código: SimpleLogin (link mágico), Brute Force Stop, Akeeba Backup Core e os pacotes de idioma pt-BR e es-ES do Joomla.
- Menu da administração próprio, "Prometheus", por preset de menu (`administrator/presets/prometheus.xml` num componente da Base, ou `html/com_menus/presets/` no `tpl_prometheus_admin`; o plano da entrega 1 escolhe), com um item do tipo `heading` por grupo (Base, Cadastros, Processo, Gestão, Portal, Apoio) e os itens de cada componente abaixo; o script do pacote cria o módulo `mod_menu` na posição `menu` com esse preset e o remove na desinstalação (sem o preset, o módulo cairia no preset padrão e duplicaria o menu). O menu esconde o item de componente sem `core.manage` de quem vê e o grupo vazio; a tela continua conferindo a ACL. As Opções de cada componente ficam no botão da barra de ferramentas do componente, porque o menu só mostra `com_config` ao superusuário. Item que exige permissão própria, se a especificação da entrega pedir, se esconde por `onPreprocessMenuItems` num plugin de sistema já existente.

### Biblioteca

| Extensão | O que tem | Requisitos |
| --- | --- | --- |
| `lib_prometheus` | Valores e portas comuns em PHP puro: `Dinheiro` (decimal, moeda, cotação e data), `Parametro` com vigência, `Dominio` (lista com valores protegidos), `Auditoria` (antes e depois), `Bloqueio` (check-out com expiração e encerramento), `Inativacao` e `ExclusaoDefinitiva` (verificação de referências), `FiltroDaEmpresa` (RN-18), `Relogio`. Adaptadores Joomla de cada porta. Campos de formulário comuns (dinheiro, domínio, relação com busca). Base do MVC (ADR 0012): classe-base dos controladores e modelos com `$option` e `$view_list`; trait do fluxo de trabalho sem categoria (estágio inicial pelo fluxo padrão do contexto, `workflowBeforeSave()`/`workflowAfterSave()` no `save()`, rótulos próprios no lugar dos `COM_CONTENT_*`, `workflowstage_id` fora dos comandos de lote); classes dos eventos `onPrometheusAbasDaFicha` e `onPrometheusRequisitosDaTransicao`, resultados, interfaces dos ouvintes e contextos como constantes; leitura dos padrões do `config.xml` para o script do pacote. | RF-BAS-001 a 009, RD-05 a 08, RD-10, RD-12, RD-14 a 19, RN-18 |

### Componentes

Legenda das telas: **L** lista, **E** edição em página própria, **P** página especial. Todas na administração (Atum), exceto as marcadas "site".

#### Base

| Componente | Capacidade e requisitos | Tabelas principais | Telas | Ações de ACL próprias |
| --- | --- | --- | --- | --- |
| `com_prometheus_configuracao` | Domínios das listas, moedas e cotações, opções gerais (RF-ADM-003, RF-BAS-008, 009, RD-19) | dominio, dominio_valor, moeda, cotacao | Domínios L/E, Valores do domínio L/E, Moedas e cotações L/E | inativar, reativar, excluir definitivamente |
| `com_prometheus_regras` | Parâmetros com vigência e motor de regras: requisitos de cada transição, dispensas, auditoria das mudanças (RF-ADM-002, RF-REG-001 a 005) | parametro, parametro_vigencia, requisito_transicao, dispensa | Parâmetros L/E, Requisitos da transição L/E (sobre as transições do `com_workflow`) | editar regra, conceder dispensa |
| `com_prometheus_auditoria` | Consulta da auditoria com antes e depois e do histórico de status; encerramento de bloqueio auditado (RF-ADM-004, RF-ACL-003, RF-BAS-006) | auditoria, status_historico (escrita só pela biblioteca e pelo plugin) | Auditoria L e detalhe P, Bloqueios ativos L | consultar, encerrar bloqueio |
| `com_prometheus_termos` | Dicionário dos termos e traduções pendentes; as sobreposições de texto são as nativas (RF-I18N-004, 006) | termo, termo_sinonimo_proibido | Dicionário L/E, Traduções pendentes L, Importar e exportar P | importar, exportar |

Usuários, grupos (perfis), níveis de acesso, idiomas, sobreposições, modelos de e-mail, agendador, check-in global e privacidade continuam nas telas nativas do Joomla.

#### Cadastros

| Componente | Capacidade e requisitos | Tabelas principais | Telas | Ações de ACL próprias |
| --- | --- | --- | --- | --- |
| `com_prometheus_empresas` | Empresas e parceiros pela raiz do CNPJ, unidades, sigla da raiz, CNAE e segmento, porte, contratos anteriores (RF-ORG-001, 002, 004 a 007, RN-25) | empresa, sigla_raiz, contrato_anterior | Empresas L/E, Contratos anteriores L/E | inativar, reativar, excluir definitivamente |
| `com_prometheus_contatos` | Pessoas das empresas (pontos focais, signatários), com finalidade e anonimização pela LGPD (RD-03, RD-04) | contato, contato_empresa | Contatos L/E | inativar, anonimizar |
| `com_prometheus_colaboradores` | Equipe do ISI SVP: vínculo com o usuário do Joomla, áreas, competências, formação, apto a conduzir ou executar, filas e cargas calculadas (RF-ORG-003, C34) | colaborador, colaborador_area, fila, fila_posicao | Colaboradores L/E, Filas por área L/P | inativar, reativar, reordenar fila |

#### Processo

| Componente | Capacidade e requisitos | Tabelas principais | Telas | Ações de ACL próprias |
| --- | --- | --- | --- | --- |
| `com_prometheus_demandas` | Porta de entrada, primeiro registro da empresa, questionário de aderência versionado, qualificação, decisão da Coordenação; cria a prospecção (RF-DEM-001 a 014, RN-01, 03, 22, 39, 60, 78) | demanda, questionario, questionario_versao, pergunta, resposta | Demandas L/E, Questionário (responder) P, Versões do questionário L/E | registrar demanda, decidir aderência, publicar versão |
| `com_prometheus_prospeccoes` | Ficha da prospecção por seções, status pelo `com_workflow`, quadro da etapa, o que falta, transição fora do quadro, valor, temperatura, natureza; dentro da ficha ficam também apresentação (APR), solução técnica (TEC), comercial (COM), trilha simplificada (SIM) e encerramento e handoff (ENC) (RF-PRO-001 a 014, RF-APR, TEC, COM, ENC, RN-02, 04, 21, 26, 44, 53, 67, 70 a 73, 76, 77) | prospeccao, prospeccao_equipe, prospeccao_empresa, prospeccao_parceiro, prospeccao_fonte_receita, prospeccao_receita_ano, handoff_item | Prospecções L, Ficha P (seções e abas), Quadro da etapa P, Transição com motivo (modal) | mudar status (`core.execute.transition`), mudar fora do quadro, editar a própria (Líder e equipe) |
| `com_prometheus_delegacao` | Fila por área, sugestão do próximo, carga, justificativa de carga cheia, aceite, recusa, redirecionamento e delegação da execução (RF-DEL-001 a 009, RN-34 a 38) | delegacao, delegacao_resposta | Delegar P, Minhas delegações L, Responder P | delegar, aceitar, redirecionar, exceção da fila |
| `com_prometheus_embrapii` | Caminho EMBRAPII e outros fomentos: elegibilidade, TRL inicial e final, macroentregas, aportes EMBRAPII, empresa e contrapartida, unidade executora, registro no sistema EMBRAPII, prioridade entre fomentos (EMB, C27, RN-55 a 59, 61) | embrapii_projeto, embrapii_aporte | EMBRAPII P (aba da ficha) | registrar, marcar como lançado |
| `com_prometheus_nda` | NDA único por prospecção, datas, situação, alerta de vencimento, documentos sob NDA (RF-NDA-001 a 006, RN-06, 50, 80) | nda | NDA L/E (também como aba da ficha) | registrar, renovar |
| `com_prometheus_canvas` | Canvas de Levantamento (D-04): blocos, itens, versões, reunião, revisão pela empresa no portal e sugestões; calcula o "Canvas completo" (RF-CAN-001 a 008, RN-54) | canvas, canvas_versao, canvas_bloco, canvas_item, canvas_sugestao | Canvas P (quadro), Versões L, Comparar versões P | editar, publicar ao portal |
| `com_prometheus_custos` | Cronograma de custos (D-08): macroentregas, equipes, HH, Risco de P&D, preço, validação do PMO, versões. Dado interno: nunca sai à empresa (RF-CUS-001 a 006, RN-08 a 10, 13, 14, 16, 19) | cronograma, cronograma_versao, macroentrega, alocacao, despesa | Cronograma P (planilha), Versões L | editar, validar (PMO) |
| `com_prometheus_propostas` | Versões da proposta, submissões, validação interna, aprovação, participação da Gerência, concessões na renegociação (RF-PRP-001 a 008, RN-11, 12, 20, 27, 31, 63, 66, 69, 79) | proposta_versao, proposta_versao_fonte, submissao, aprovacao, concessao | Propostas L/E (aba da ficha), Submissão E | submeter, validar, aprovar concessão |
| `com_prometheus_arquivos` | Armazém fora da área pública, subpastas, 08_Restrito com download auditado, gravação da reunião, entrega só como anexo pela rota com ACL (RF-SHP-001 a 005, RN-51) | arquivo, pasta, download_restrito | Arquivos da prospecção P (aba da ficha), Gravar reunião P | enviar, baixar, baixar restrito |
| `com_prometheus_pedidos` | Sistemas externos sem integração: cadastro, página de apoio, arquivo gerado e pedido de dados e documentos à empresa, com revisão (RF-EXT-001 a 012) | sistema_externo, pedido, pedido_item | Sistemas externos L/E, Pedidos L/E, Revisar resposta P | pedir, revisar |
| `com_prometheus_documentos` | Documentos D-xx por formulário, prévia em HTML, impressão em PDF pelo navegador, versão gerada guardada, sempre pelo filtro da RN-18 (RF-DOC-001 a 004) | documento_modelo, documento_gerado | Modelos L/E, Gerar documento P, Prévia P | gerar |
| `com_prometheus_emails` | Modelos E-xx sobre o `com_mails` nativo: preenchimento, `mailto:`, registro do envio, áreas e categorias (RF-MOD-001 a 005) | email_envio, email_area | Escrever e-mail P, Envios L, Áreas L/E | registrar envio |

#### Gestão

| Componente | Capacidade e requisitos | Tabelas principais | Telas | Ações de ACL próprias |
| --- | --- | --- | --- | --- |
| `com_prometheus_acompanhamento` | Listas do Líder, carga por colaborador, prospecções paradas, último contato, pendências, filtros e exportação, meus alertas, reunião semanal com pauta, condução, ações e volta (RF-ACO-001 a 011, RN-64, 74, 75) | reuniao, reuniao_item, reuniao_acao | Minhas prospecções L, Paradas L, Pendências L, Meus alertas L, Reunião semanal P (pauta e condução) | conduzir reunião, exportar |
| `com_prometheus_funil` | Contas-alvo (D-19), plano anual, funil reverso, backlog, fechamento mensal, indicadores nacionais (D-17, D-27) (FUN, IND, RN-32, 41 a 43, 45) | conta_alvo, plano_anual, meta, fechamento | Contas-alvo L/E, Plano anual E, Funil P, Fechamento mensal P, Indicadores P | fechar mês, editar metas |
| `com_prometheus_paineis` | "Meu painel" com blocos por usuário, fontes de painel, bloco padrão, dinheiro nos blocos (RF-PAI-001 a 009) | painel_bloco, painel_fonte | Meu painel P, Montar bloco P, Fontes L/E | montar bloco, definir bloco padrão |

#### Portal

| Componente | Capacidade e requisitos | Tabelas principais | Telas | Ações de ACL próprias |
| --- | --- | --- | --- | --- |
| `com_prometheus_portal` | Administração: convites, data limite, aviso de privacidade versionado, visualizações. Site: o que o convidado vê, documento com marca-d'água por link assinado, revisão do Canvas, resposta ao pedido, feedback (RF-POR-001 a 008, RF-EXT-009, 010) | convite, aviso_privacidade, aviso_aceite, visualizacao | Admin: Convites L/E, Avisos de privacidade L/E, Visualizações L. Site: Minhas prospecções, Prospecção, Documento, Canvas para revisão, Pedido, Aceite do aviso | convidar, revogar convite |

#### Apoio

| Componente | Capacidade e requisitos | Tabelas principais | Telas | Ações de ACL próprias |
| --- | --- | --- | --- | --- |
| `com_prometheus_wiki` | Sobre os artigos nativos: carga inicial do markdown, páginas das regras geradas dos requisitos, trilhas por perfil, links e dicas das telas (RF-WIK-001 a 007, RI-35, 36) | wiki_trilha, wiki_link_tela | Carga inicial P, Trilhas L/E, Links das telas L/E | carregar, publicar regras |
| `com_prometheus_ia` | Chat com configuração institucional e por usuário, leitura com a ACL de quem pergunta, campos liberados e bloqueados, chave cifrada, sem guardar a conversa (RIA-01 a 11, RS-16, 17) | ia_config, ia_campo_liberado, ia_preferencia | Conversa P (janela flutuante), Configuração da IA E, Campos liberados L | usar, configurar (só Administrador) |
| `com_achados` (compartilhado, ADR 0014) | Captura de achado com marcação na tela, chamados com estados e conversa, retenção das capturas, limite diário (RF-BUG-001 a 005, RO-07; diferenças na PEN-202). Construído no projeto do site do Centro de Tecnologia; não segue a regra de nomes do Prometheus | do próprio componente | Relatar achado P, Meus achados L, Achados L/E | as do componente |

### Plugins

| Plugin | Evento e função | Requisitos |
| --- | --- | --- |
| `plg_workflow_prometheus` | `onWorkflowBeforeTransition`: junta os requisitos que os componentes devolvem e recusa a transição que falta algo; grava o histórico de status depois da transição. Protegido pelo script do pacote; um aviso de saúde no painel acusa se ele ou a ponte estiverem desligados (ADR 0012) | RN-71 a 73, RF-REG-002 |
| `plg_content_prometheusauditoria` | `onContentBeforeSave` e `onContentAfterSave`: grava antes e depois na auditoria; `onTableAfterCheckin` e `onAfterCheckin`: audita o encerramento de bloqueio | RD-05, RD-12, RF-BAS-006 |
| `plg_system_prometheusbloqueio` | Sinal de vida da tela em edição, expiração em minutos, aviso a quem editava, recusa de gravação sem o bloqueio | RF-BAS-005, 007 |
| `plg_system_prometheusficha` | Distribui os eventos próprios (`onPrometheusRequisitosDaTransicao`, `onPrometheusAbasDaFicha`) aos componentes ligados. Falha ao iniciar um componente: registra no log, omite a aba dele com aviso e recusa a transição, para a regra não se abrir por falha. Carrega o `.sys.ini` do componente dono nas telas do `com_workflow` (`option=com_workflow&extension=com_prometheus_*`). Protegido como o anterior | RF-TEM-003 |
| `plg_user_prometheusgrupos` | Recusa a exclusão dos grupos Administrador, Coordenação e Empresa / Parceiro convidado e de grupo com usuários | RF-ADM-006, 009, 011 |
| `plg_task_prometheus` | Rotinas do agendador nativo: vencimento do NDA, falta de retorno, prospecção parada, último contato, fechamento do funil, retenção das capturas, expiração dos bloqueios | RN-23, 45, 50, 59, 74, 75; RF-BUG-004 |
| `plg_privacy_prometheus` | Exportação e anonimização dos contatos sem quebrar a auditoria | RD-03, RD-04, RS-21 |
| `plg_user_prometheussenha` | Senha vazada e limite de horas por dia da sessão | RS-02, RS-03 |

### Módulos e templates

| Extensão | Função |
| --- | --- |
| `mod_prometheus_alertas` (admin) | Meus alertas no painel |
| `mod_prometheus_minhasprospeccoes` (admin) | Prospecções do Líder |
| `mod_prometheus_funil` (admin) | Funil e metas |
| `mod_prometheus_indicadores` (admin) | Indicadores nacionais |
| `mod_prometheus_bloco` (admin) | Bloco montado pelo usuário em Meu painel |
| `tpl_prometheus_admin` (filho do Atum) | Identidade Firjan SENAI, camada responsiva das telas nativas, logo, cores, ícone da IA no cabeçalho, lugar do botão de achado do `com_achados` (ADR 0014), versão na tela |
| `tpl_prometheus_portal` (filho do Cassiopeia) | Identidade do portal, marca-d'água, nada além do que o filtro da RN-18 deixa passar |

### Riscos da divisão

- Mais peças: 26 manifestos, 78 arquivos `.sys.ini` e 26 abas de Permissões. Mitigação: a biblioteca concentra o comum (classe-base do MVC, trait do fluxo, eventos), e o molde de componente da skill gera o esqueleto.
- Ficha montada por eventos é mais indireta; a prova de conceito a mostrou legível. Cada evento inicia todos os componentes ligados: a entrega 1 mede o custo com os 26 e só otimiza (lista de ouvintes gravada na instalação) se pesar.
- ACL espalhada: a semente pela matriz RACI (RF-ACL-004) configura 26 ativos a partir de uma só tabela, no script do pacote.

## 3. Estrutura do repositório

```
extensoes/
  pkg_prometheus/                 manifesto do pacote, script de instalação e semente
  lib_prometheus/
  com_prometheus_<capacidade>/    administrator/, site/ (só o portal), media/, manifesto
  plg_<grupo>_prometheus<função>/
  mod_prometheus_<função>/
  tpl_prometheus_admin/           filho do Atum
  tpl_prometheus_portal/          filho do Cassiopeia
ferramentas/                      build do pacote e checks do CI (PHP e shell)
testes/                           só depois da verificação humana (seção 6)
composer.json                     ferramentas de desenvolvimento, nunca dependência em produção
```

Dentro de cada componente, a pasta `administrator/src/` tem `Dominio/`, `Aplicacao/` (casos de uso e `Porta/`), `Infraestrutura/` (adaptadores) e as pastas do MVC do Joomla (`Controller/`, `Model/`, `View/`, `Table/`, `Extension/`, `Service/`).

## 4. Ordem das entregas (resposta 4A)

| Entrega | Extensões | Por que nessa ordem |
| --- | --- | --- |
| 0. Prova de conceito | componente mínimo `com_prometheus_poc` com `com_workflow`, `plg_workflow_prometheus`, nome com sublinhado, evento entre componentes, `MVCFactory` ligando casos de uso; telas nativas medidas a 360 px; menu da administração; comparação do núcleo | Decide se o desenho se sustenta antes do resto |
| 1. Base | esqueleto do pacote e do CI, `lib_prometheus`, configuração, regras, auditoria, termos, plugins de auditoria, bloqueio, grupos e senha, `plg_system_prometheusficha`, `tpl_prometheus_admin` | Tudo depende dela |
| 2. Cadastros | empresas, contatos, colaboradores, `plg_privacy_prometheus` | A prospecção aponta para eles |
| 3. Entrada | demandas, prospecções (ficha e status), delegação | Primeira prospecção de ponta a ponta |
| 4. Levantamento | NDA, Canvas, arquivos, pedidos | Etapas 2 e 3 do funil |
| 5. Proposta | custos, EMBRAPII, propostas, documentos, e-mails | Etapas 4 a 6 |
| 6. Gestão | acompanhamento, funil, painéis, os 5 módulos, `plg_task_prometheus` | Precisa do processo com dados |
| 7. Portal | portal, `tpl_prometheus_portal`, SimpleLogin, Brute Force Stop, Akeeba Backup (RR-15) | Dado da empresa só com backup |
| 8. Wiki | wiki e carga inicial do manual | O manual descreve as telas prontas |
| 9. IA e bugs | IA, bugs | Opcionais, por último |

Cada entrega começa com os mockups de alta fidelidade (resposta 2B) e uma especificação e um plano próprios, aprovados pelo Bruno; a entrega 0 é autorizada por esta especificação e pelo plano. Cada componente ou tarefa do plano vira um PR, sem teto de linhas, separado em commits legíveis (ADR 0011).

## 5. Integração contínua (ADR 0007, resposta 5A)

Só nos runners gratuitos hospedados pelo GitHub (RR-07), em todo PR e no `main`, em até 10 minutos (RQ-MAN-04). A AL_XAVIER não é runner. Os checks:

| Check | Ferramenta (livre) | Falha quando |
| --- | --- | --- |
| Núcleo intocado | script próprio em `ferramentas/` | o PR muda arquivo fora das pastas permitidas (seção 1) |
| Sintaxe | `php -l` em todo arquivo PHP de `extensoes/` e `ferramentas/`, antes do build do pacote (ADR 0012) | algum arquivo não compila (erro num plugin de sistema derruba a administração e a linha de comando do Joomla) |
| Padrão de código | PHP_CodeSniffer com PSR-12, como o `ruleset.xml` do núcleo 6.x (ADR 0012) | há violação |
| Tipos e erros | PHPStan, nível 6 no início, subindo por decisão registrada | há erro |
| Regra de dependência | Deptrac | o domínio usa algo de fora dele, um caso de uso usa classe do Joomla, o modelo ou a tabela usa domínio ou caso de uso, ou um componente usa tabela ou classe interna de outro (RQ-MAN-07) |
| Tamanho e complexidade | PHP Mess Detector e script de linhas | arquivo > 300 linhas, função > 40, complexidade ciclomática > 10 ou mais de 4 parâmetros em código novo (RQ-MAN-02) |
| Idiomas | script próprio | chave usada sem entrada nos três idiomas, texto de interface escrito no código, ou chave sobrando (RI-30) |
| Padrão de telas | script próprio | layout que monta cor, classe ou controle fora do padrão do template, salvo exceção registrada; a lista de exceções só diminui (RI-48, RQ-MAN-09) |
| Manifestos | `xmllint` com o esquema do Joomla | manifesto inválido |
| Dependências | `composer audit` | vulnerabilidade crítica ou alta sem exceção registrada (RQ-MAN-05) |
| Pacote | script de build | o `pkg_prometheus.zip` não se monta |
| Testes de unidade e de integração | PHPUnit; MariaDB como serviço do runner | algum teste falha (a partir da seção 6) |

Na entrega 0, o CI rodou o núcleo intocado, o padrão de código e o build do pacote; a sintaxe entrou com as decisões da prova; o resto entra na entrega 1 (tarefa 1.1).

## 6. Testes (ADR 0007, resposta 6A)

- Teste automatizado só entra no Git depois que o Bruno verifica o comportamento na homologação (RR-13). Todo teste cita o ID do requisito.
- **Unidade (PHPUnit, no CI):** domínio e casos de uso, sem banco, sem rede e sem carregar o Joomla (RQ-MAN-03); meta de 80% das linhas de `Dominio/` e `Aplicacao/` (proposta do agente, ajustável por decisão do Bruno).
- **Integração (PHPUnit com MariaDB, no CI):** adaptadores das portas, tabelas, semente e a instalação do pacote num Joomla limpo da minor atual.
- **Tela (Cypress com `joomla-cypress`, na AL_XAVIER):** só os fluxos sensíveis: filtro da RN-18 em tudo que sai à empresa, o portal (link mágico, prazo do convite, marca-d'água, auditoria das visualizações) e a ACL (ação negada sem permissão). Rodam na AL_XAVIER, na instalação de cada entrega, não no CI.
- Nunca se desliga teste para ficar verde.

## 7. Merge (ADR 0008, resposta 7A)

O agente mescla (squash) cada PR assim que o CI fica verde e a revisão (`code-review`; `security-review` quando toca acesso, dado pessoal ou saída de dados) não tem achado bloqueante, sem esperar o Bruno (RR-18). O Bruno verifica na homologação; o achado dele volta como PR de correção e só é marcado resolvido com o ok escrito dele.

## 8. Homologação (ADR 0008, respostas 8B e 9A)

- **AL_XAVIER:** ao fim de cada entrega, o agente instala o pacote pelo Remote Control: copia o banco e os arquivos antes (guia de `docs/operacao/`, cópia em `C:\Projetos\Prometheus-Joomla-copias`), instala o `pkg_prometheus.zip` pela administração ou pela linha de comando do Joomla, compara o núcleo com o oficial, roda os testes de tela e avisa o Bruno. Falhou, restaura a cópia. Nunca toca o projeto Docker `prometheus-v2`.
- **Homologação externa:** reaproveita a VM do Azure da versão congelada depois que a coleta do feedback da equipe terminar e o Bruno liberar ("libera"), no fluxo do ADR 0002. Até lá, nada se mexe nela.
- Antes de cada minor nova do Joomla, a minor é instalada primeiro numa cópia da AL_XAVIER, com os testes e a conferência das telas nativas (overrides), e só depois na homologação.

## 9. Produção (ADR 0009, resposta 10C)

Uma VM no Azure paga pelo crédito pessoal do Bruno, com Docker e o mesmo `compose.yaml` da AL_XAVIER ajustado (sem Mailpit; servidor de e-mail real; HTTPS), sem recurso exclusivo do provedor (RR-02). Backup pelo Akeeba Backup Core antes de abrir o portal (RR-15). Antes da primeira publicação, varredura `claude-security`. Toda publicação em produção é ação irreversível: só com o ok explícito do Bruno.

## 10. Telas, temas e identidade (ADR 0010, respostas 1A e identidade 1A 2A)

- **Padrão de telas:** o do Atum, na administração; os requisitos de interface que pressupunham o padrão próprio da versão congelada são reescritos para ele (seção 11).
- **Dois temas gratuitos, filhos dos nativos:** `tpl_prometheus_admin` (filho do Atum) e `tpl_prometheus_portal` (filho do Cassiopeia). Simples, futuristas e tecnológicos, sobretudo o portal. Sem template comercial e sem framework externo.
- **Identidade Firjan SENAI** (medida no site oficial em 02/12/2026, sem manual público): destaque azul claro `#00ABE5`, só como fundo ou destaque com texto escuro (contraste ~2,6:1 sobre branco não serve para texto); texto `#212529`; cinzas `#505153`, `#8C8D91`, `#E2E4E9`, `#F3F4F6`; logo com `#83C7E5` e `#373332`. Tema claro e escuro, com contraste AA conferido em cada um (RI-22, RI-31). Sem manual oficial por ora, o tema usa as cores medidas; quando o manual chegar, as cores se ajustam por um PR nas variáveis do template (decisão da entrega 1, 2A).
- **Fonte:** livre (licença SIL OFL), parecida com a Averta da Firjan, servida pelo próprio sistema (RI-32); a Figtree, escolhida na alta fidelidade da entrega 1 (decisão 1A). A Averta só entra se a Comunicação confirmar a licença.
- **Mobile-first em todas as telas, inclusive as nativas** (RI-07, RI-10; ADR 0012): nenhuma tela rola na horizontal. Nas telas nativas, a camada de CSS do template filho do Atum (medida na prova de conceito, `docs/migracao/prova-de-conceito.md`, tarefa 0.5) faz as tabelas largas rolarem por dentro e põe reticência nos títulos longos; a barra de ferramentas recolhe num menu e os formulários ficam em uma coluna, como o Atum já faz. Cartões com rótulo em cada campo só nas listas próprias do Prometheus (layouts nossos, rótulos nos `.ini`). Override de lista nativa só onde o Bruno pedir, conferido a cada minor; a lista de Usuários fica sem override (decisão da entrega 1, 3A).

## 11. Requisitos de interface reescritos para o Atum

| Requisito | Como fica |
| --- | --- |
| RI-37, RI-43 | Menu lateral do Atum, com o recolhimento nativo; os grupos e subgrupos são os `heading` do preset do menu "Prometheus" da administração (seção 2), e o menu esconde o que a pessoa não pode abrir por componente; o que o Atum não faz (acordeão, escolha salva por usuário) entra no template filho se a alta fidelidade da entrega 1 pedir |
| RI-40, RI-50 | Fila de mensagens do Joomla (`enqueueMessage`), na área de mensagens do Atum, fixa ao rolar pelo template filho; a dispensa dos avisos de estado fica na especificação da entrega 6 |
| RI-45, RI-46 | Gráficos em SVG gerados pelo sistema, com `role="img"` e tabela equivalente, num layout compartilhado da biblioteca, sem biblioteca externa de gráficos; as cores seguem a paleta da seção 10 |
| RI-48, RQ-MAN-09 | Verificado no CI pelo check do padrão de telas (seção 5) |
| RI-52 | Régua de etapas da ficha da prospecção num layout próprio do componente, fixa ao rolar pelo CSS do template filho; abas da ficha pelos componentes de abas nativos do Joomla |
| RI-54 | Menu do usuário do Atum (nome, editar conta, sair), com o tema claro, escuro ou do sistema nativo por usuário e a versão do pacote acrescentada pelo template filho |
| RI-56 | Navegação com recarga da página, como o Joomla faz; a regra de "sem recarregar" deixa de valer |

## Regras de negócio

Esta especificação não cria nem altera regra de negócio (RN). Altera requisitos de restrição e de interface: RR-02 (produção na VM do Azure), RR-07 (lista dos checks), RQ-MAN-02, 07 e 09 (ferramentas), RI-37, 40, 43, 45, 46, 48, 50, 52, 54 e 56 (padrão do Atum), RI-31 (identidade Firjan SENAI). O feedback da equipe sobre a versão congelada fica pendente (PEN-201).

## Mockups

Esboços de baixa fidelidade das telas que o Joomla não traz prontas, aprovados pelo Bruno em 02/12/2026: <https://claude.ai/artifact/VRvxpCvz5cBUZtewentFXw>. A alta fidelidade, com a identidade da seção 10 e a versão de 360 px, vem antes de cada entrega.

## Critérios de aceite

- [ ] `RR-03`: quando a instalação da AL_XAVIER é comparada com o pacote oficial da mesma versão do Joomla, então nenhum arquivo do núcleo difere.
- [ ] `RR-03`: quando um PR muda arquivo fora das pastas permitidas, então o CI falha.
- [ ] `RQ-MAN-07`: quando um caso de uso usa classe do Joomla ou um componente lê tabela de outro, então o CI falha.
- [ ] `RQ-MAN-02`: quando código novo passa de 300 linhas por arquivo, 40 por função, complexidade 10 ou 4 parâmetros, então o CI falha.
- [ ] `RI-30`: quando uma chave de idioma falta em um dos três idiomas, então o CI falha.
- [ ] `RQ-MAN-04`: quando um PR é aberto, então o CI termina em até 10 minutos.
- [ ] `RF-TEM-003`: quando um componente opcional é desligado, então a ficha da prospecção abre sem a aba dele e a transição não pede os requisitos dele.
- [ ] `RN-71`: quando a transição do `com_workflow` não cumpre um requisito devolvido por um componente, então ela é recusada com a mensagem do que falta (prova de conceito).
- [ ] `RI-10`: quando uma tela interna, própria ou nativa, é aberta a 360 px, então todas as funções funcionam sem rolagem horizontal.
- [ ] `RI-22`: quando o tema claro ou o escuro é usado, então texto tem contraste ≥ 4,5:1 e componentes ≥ 3:1.
- [ ] `RR-15`: quando o portal vai abrir em produção, então há backup do Akeeba conferido por restauração.
- [ ] `RR-18`: quando o CI está verde e a revisão não tem achado bloqueante, então o agente mescla o PR.
