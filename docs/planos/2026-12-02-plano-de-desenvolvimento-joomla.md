# Desenvolvimento e instalação do Prometheus em Joomla: plano

Data: 2026-12-02 · Especificação: `docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`

> **Para agentes:** cada tarefa roda em contexto novo (subagente ou conversa nova) e vira um PR por componente ou por tarefa, sem teto de linhas, separado em commits legíveis (ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla, `superpowers:subagent-driven-development` (ou `executing-plans`, se o Bruno escolher) para executar, e `verification-before-completion` antes de dizer pronto. Os passos usam caixas (`- [ ]`) para o andamento.

**Objetivo:** entregar o `pkg_prometheus` em dez entregas (0 a 9), da prova de conceito à IA, instaladas na AL_XAVIER ao fim de cada uma.

**Arquitetura:** pacote de extensões no padrão oficial do Joomla 6, sem tocar no núcleo; 25 componentes com Clean Architecture, ligados por serviços públicos e eventos próprios, mais o `com_achados` compartilhado (ADR 0014); biblioteca comum; plugins para o que o Joomla resolve por evento; templates filhos do Atum e do Cassiopeia.

**Pilha:** Joomla 6.2 (minor atual), PHP 8.4 e MariaDB 11.8 (os do `compose.yaml`), Docker na AL_XAVIER; Composer só para ferramentas de desenvolvimento (PHP_CodeSniffer, PHPStan, Deptrac, PHP Mess Detector, PHPUnit); Cypress com `joomla-cypress` na AL_XAVIER; GitHub Actions nos runners gratuitos.

## Restrições globais

Valem para toda tarefa, sem repetir em cada uma:

- Nenhum arquivo do núcleo do Joomla alterado; tudo em `extensoes/`, no padrão oficial (ADR 0006).
- Domínio e casos de uso sem classe do Joomla; um componente não lê tabela de outro (ADR 0005).
- Arquivo ≤ 300 linhas, função ≤ 40, complexidade ≤ 10, ≤ 4 parâmetros.
- Nenhum texto de interface no código: chave nos três idiomas (pt-BR, en-US, es-ES; skill, `idiomas.md`).
- Dinheiro em decimal com moeda; nada de ponto flutuante. Número de regra vem de parâmetro com vigência.
- Ninguém apaga, só inativa; escrita só com o bloqueio de edição; `authorise()` em todo controlador.
- Tudo que sai à empresa passa pelo filtro da RN-18.
- Testes só depois da verificação do Bruno, citando o ID do requisito; PR de teste separado.
- Dados fictícios com o domínio `exemplo.invalid`; segredo nunca no repositório.
- Nada na versão congelada, no projeto Docker `prometheus-v2` nem na VM do Azure até a liberação do Bruno.

## Pontos de atenção da revisão

Situações que a especificação implica e que nenhuma tarefa cobre sozinha; a tarefa dona de cada uma ganha a conferência:

1. **Atualização sobre dados existentes:** instalar a versão N+1 do pacote sobre a N com dados não pode perder nem duplicar registro; todo componente tem os scripts de atualização SQL em `sql/updates/mysql/` desde o primeiro PR (tarefa 1.4 cria a conferência no build; a instalação de cada entrega a exercita).
2. **Componente desligado:** desligar um componente satélite não pode quebrar a ficha, a transição nem o menu (tarefas 0.3 e 3.2).
3. **Endereço digitado sem permissão:** abrir pela URL uma tela ou tarefa sem a permissão dá recusa, não a tela (tarefa 1.4, semente da ACL; teste de tela da ACL na entrega 7).
4. **Bloqueio vencido:** quem perdeu o bloqueio por expiração e tenta gravar recebe a recusa com quem edita agora, sem perder o que digitou na tela (tarefa 1.8).
5. **Celular nas telas nativas:** nenhuma tela rola na horizontal; nas nativas, a camada de CSS do `tpl_prometheus_admin` faz as tabelas largas rolarem por dentro e põe reticência nos títulos longos; override de lista nativa só onde o Bruno pedir (ADR 0012). Cada minor nova do Joomla pode desfazer o CSS ou um override: a conferência a 360 px das telas medidas na tarefa 0.5 roda antes de instalar a minor (tarefa 1.12 e seção "Riscos").

---

## Implementação

| Arquivo ou objeto | Mudança |
| --- | --- |
| `extensoes/` | Todas as extensões do pacote, uma pasta por extensão (especificação, seção 3) |
| `ferramentas/` | Checks do CI, build do pacote, comparação do núcleo |
| `.github/workflows/ci.yml` | CI do repositório |
| `composer.json`, `phpcs.xml`, `phpstan.neon`, `deptrac.yaml`, `phpmd.xml`, `phpunit.xml` | Configuração das ferramentas de desenvolvimento |
| `testes/` | Testes de unidade, integração e tela, só depois da verificação humana |
| `docs/` | Especificação e plano de cada entrega; requisitos e regras atualizados em cada PR que muda comportamento |

### Entrega 0: prova de conceito

Objetivo: provar o desenho antes de escrever o resto. Sai um relatório (`docs/migracao/prova-de-conceito.md`) com o que funcionou, o que não funcionou e o que muda na especificação. A prova não vai para o pacote final: `com_prometheus_poc` e `com_prometheus_pocsatelite` são desinstalados ao fim.

#### Tarefa 0.1: esqueleto do repositório e CI mínimo

**Arquivos:** criar `composer.json`, `phpcs.xml`, `ferramentas/verificar-nucleo-intocado.sh`, `.github/workflows/ci.yml`; modificar `.gitignore` (`vendor/`, `_scratch/`, `build/`).

**Produz:** o job `ci` com os passos `nucleo-intocado` e `padrao-de-codigo`, que as tarefas seguintes ampliam.

- [x] `composer.json` com `squizlabs/php_codesniffer` em `require-dev` e o padrão PSR-12 no `phpcs.xml` (ADR 0012; o `joomla/coding-standards` é o padrão antigo); nenhuma dependência de produção.
- [x] `ferramentas/verificar-nucleo-intocado.sh <ref-base>`: lista os arquivos do diff (`git diff --name-only <ref-base>...HEAD`) e sai com 1 se algum estiver fora de `extensoes/`, `ferramentas/`, `testes/`, `docs/`, `.github/`, `.claude/` e dos arquivos da raiz já versionados; e se alguma pasta de `extensoes/` não começar por `pkg_`, `lib_`, `com_prometheus_`, `plg_`, `mod_prometheus_` ou `tpl_prometheus_`.
- [x] `ci.yml`: em `pull_request` e `push` no `main`, PHP 8.4, cache do Composer, os dois passos; `timeout-minutes: 10`.
- [x] Conferir: um PR de teste que cria `libraries/src/x.php` falha no passo `nucleo-intocado`; o PR real passa.

#### Tarefa 0.2: componente mínimo com Clean Architecture e workflow

**Arquivos:** criar `extensoes/com_prometheus_poc/` com manifesto `prometheus_poc.xml`, `administrator/services/provider.php`, `administrator/src/{Dominio,Aplicacao,Aplicacao/Porta,Infraestrutura,Controller,Model,View,Table,Extension}/`, `administrator/tmpl/`, `administrator/sql/install.mysql.utf8.sql`, `administrator/sql/updates/mysql/0.0.1.sql`, `administrator/language/{pt-BR,en-US,es-ES}/`, `access.xml`, `config.xml`.

**Produz:** o molde de componente que a skill passa a ensinar; o caso de uso `MudarSituacao` chamado pelo controlador; a entidade `Item` com `situacao` ligada ao `com_workflow`.

- [x] Manifesto com `<namespace path="src">Prometheus\Component\Poc</namespace>`; nome `com_prometheus_poc`; conferir que o instalador aceita, que rota, menu, idioma (`COM_PROMETHEUS_POC_*`) e a aba de Permissões funcionam com o sublinhado.
- [x] `PocComponent` implementa `WorkflowServiceInterface` (com `WorkflowServiceTrait`); a lista e a edição usam check-out nativo.
- [x] `Dominio/Item.php` e `Aplicacao/MudarSituacao.php` sem `use Joomla\…`; `Aplicacao/Porta/RepositorioDeItens.php` (interface); `Infraestrutura/RepositorioDeItensJoomla.php` a implementa; ligação no `provider.php`.
- [ ] Conferir na AL_XAVIER: criar, editar com bloqueio, mudar status por transição. Conferido pela tela na nuvem; na AL_XAVIER fica para a verificação do Bruno, que digita a senha do Administrador (relatório da prova).

#### Tarefa 0.3: eventos entre componentes e regra das transições

**Arquivos:** criar `extensoes/com_prometheus_pocsatelite/` (mínimo), `extensoes/plg_workflow_prometheus/`, `extensoes/plg_system_prometheusficha/`.

**Interfaces produzidas:**
- Evento `onPrometheusRequisitosDaTransicao`, argumentos `contexto` (string), `idDoRegistro` (int), `transicao` (int); cada ouvinte acrescenta ao resultado itens `{origem, descricao, cumprido: bool, link}`.
- Evento `onPrometheusAbasDaFicha`, argumentos `contexto`, `idDoRegistro`; cada ouvinte devolve `{chave, titulo (chave de idioma), ordem, html}`.

- [x] `plg_workflow_prometheus` ouve `onWorkflowBeforeTransition`, dispara `onPrometheusRequisitosDaTransicao` e recusa a transição (`$event->setStopTransition()` ou o equivalente da etiqueta 6.2, conferido no código do `joomla-cms`) quando algum item não está cumprido, com a mensagem do que falta.
- [x] A ficha do `com_prometheus_poc` monta as abas pelo evento; o satélite devolve uma aba e um requisito.
- [x] Conferir: com o satélite ligado, a transição é recusada enquanto o requisito não se cumpre; com ele desligado, a ficha abre sem a aba e a transição passa.

#### Tarefa 0.4: pacote, instalação e comparação do núcleo

**Arquivos:** criar `extensoes/pkg_prometheus/pkg_prometheus.xml`, `extensoes/pkg_prometheus/script.php`, `ferramentas/montar-pacote.sh`, `ferramentas/comparar-nucleo.sh`, `docs/operacao/instalacao-do-pacote.md`.

- [x] `montar-pacote.sh <versao>`: compacta cada extensão e monta `build/pkg_prometheus-<versao>.zip`; sai com 1 se algum manifesto faltar.
- [x] `comparar-nucleo.sh <versao-do-joomla> <pasta-instalada>`: baixa o pacote completo oficial da versão (página de lançamentos do `joomla/joomla-cms`), confere a soma SHA-256 publicada, compara arquivo a arquivo, ignora `configuration.php`, `images/`, `tmp/`, `administrator/logs/`, `cache/` e as pastas das extensões instaladas que não são do núcleo, e lista as diferenças; sai com 1 se houver.
- [x] Instalação na AL_XAVIER pelo Remote Control: cópia antes (guia de `docs/operacao/`), instalação do zip, comparação do núcleo, desinstalação da prova ao fim. Guia em `docs/operacao/instalacao-do-pacote.md`.

#### Tarefa 0.5: telas nativas no celular e menu da administração

**Arquivos:** criar `docs/migracao/prova-de-conceito.md`.

- [x] Abrir a 360 px, no Atum da 6.2, as telas nativas que os internos usam: usuários, grupos, níveis de acesso, permissões globais, idiomas e sobreposições, modelos de e-mail, agendador, workflows, artigos e categorias, check-in global, privacidade. Registrar, por tela, o que rola na horizontal ou some, e se CSS basta ou precisa de override.
- [x] Conferir se o menu da administração próprio ("Prometheus", em grupos) é instalável pelo pacote e se esconde o que a pessoa não pode usar.
- [x] Relatório com o resultado das tarefas 0.1 a 0.5 e as mudanças propostas à especificação; o Bruno decide se segue para a entrega 1.

### Entrega 1: Base

Antes: alta fidelidade das telas da Base e do `tpl_prometheus_admin`, com a identidade da Firjan SENAI e a versão de 360 px; especificação e plano da entrega aprovados. Especificação: `docs/especificacoes/2026-12-03-entrega-1-base.md`; plano: `docs/planos/2026-12-03-entrega-1-base.md`. As tarefas abaixo são a divisão em PRs; o plano da entrega detalha interfaces e passos.

| Tarefa | Conteúdo |
| --- | --- |
| 1.1 | CI completo: PHPStan (nível 6), Deptrac (camadas por componente e componentes entre si), PHP Mess Detector e script de linhas, script dos idiomas, script do padrão de telas com a lista de exceções, `xmllint` dos manifestos, `composer audit`, build do pacote; tudo em ≤ 10 min |
| 1.2 | `lib_prometheus`: `Dinheiro`, `Moeda`, `Cotacao`, `Parametro` com vigência, `Dominio`, `Relogio` (fuso America/Sao_Paulo na exibição, UTC na gravação, PEN-200) |
| 1.3 | `lib_prometheus`: portas e adaptadores de `Auditoria`, `Bloqueio`, `Inativacao`, `ExclusaoDefinitiva` e `FiltroDaEmpresa` (RN-18); campos de formulário comuns (dinheiro, domínio, relação com busca) |
| 1.4 | `pkg_prometheus` definitivo: script de instalação e atualização, semente dos grupos e da ACL pela matriz RACI, conferência dos scripts de atualização SQL no build |
| 1.5 | `com_prometheus_configuracao` |
| 1.6 | `com_prometheus_regras` |
| 1.7 | `com_prometheus_auditoria` e `plg_content_prometheusauditoria` |
| 1.8 | `plg_system_prometheusbloqueio` (sinal de vida, expiração, recusa de gravação sem bloqueio) |
| 1.9 | `com_prometheus_termos` |
| 1.10 | `plg_user_prometheusgrupos` e `plg_user_prometheussenha` |
| 1.11 | `plg_system_prometheusficha` e `plg_workflow_prometheus` definitivos, a partir da prova |
| 1.12 | `tpl_prometheus_admin`: paleta, fonte livre servida pelo sistema, tema claro e escuro, camada responsiva das telas nativas, overrides listados na prova, versão do pacote no menu do usuário |
| 1.13 | Instalação na AL_XAVIER, verificação do Bruno, depois o PR dos testes da entrega |

Passos que as decisões da prova de conceito acrescentam (ADR 0012; relatório em `docs/migracao/prova-de-conceito.md`), além do que o plano da entrega detalhar:

**Tarefa 1.1**
- [x] Passo `sintaxe` no CI: `php -l` em todo PHP de `extensoes/` e `ferramentas/`, antes do build do pacote.
- [ ] Deptrac: além das camadas e dos componentes entre si, `Model/` e `Table/` não dependem de `Dominio/` nem de `Aplicacao/`; regra de negócio só se alcança por caso de uso, chamado pelo controlador (CRUD simples no ciclo nativo).

**Tarefa 1.2**
- [ ] Classe-base dos controladores e modelos com `$option` e `$view_list` declarados a partir do componente, em vez da dedução do núcleo pelo namespace e pelo inflector inglês.
- [ ] Classes dos eventos `onPrometheusAbasDaFicha` e `onPrometheusRequisitosDaTransicao`, objetos de resultado e interfaces dos ouvintes, trazidos do `plg_system_prometheusficha` da prova; contextos `com_prometheus_<capacidade>.<entidade>` como constantes. Interfaces e resultados sem guarda `_JEXEC`.

**Tarefa 1.3**
- [ ] Trait do fluxo de trabalho sem categoria: `getStageForNewItem()` pelo fluxo padrão do contexto, `workflowBeforeSave()`/`workflowAfterSave()` no `save()`, rótulos próprios no lugar de `COM_CONTENT_WORKFLOW_STAGE`, `COM_CONTENT_RUN_TRANSITION` e `COM_CONTENT_ERROR_UPDATE_STAGE`, `workflowstage_id` fora dos `$batch_commands`.
- [ ] Leitura dos padrões do `config.xml` (campos com `default`, fora as permissões) para o script do pacote.

**Tarefa 1.4**
- [ ] Script do pacote, só no que a instalação criou: grava os padrões das Opções de cada componente, liga os plugins e marca `plg_workflow_prometheus` e `plg_system_prometheusficha` como protegidos; a atualização respeita o que o Administrador mudou. Conferir na prática que `protected` impede desligar pelo Gerenciador de Extensões e não impede desinstalar o pacote (pelo código da 6.2.2, a desinstalação confere `locked`).
- [ ] O script nunca aborta no `postflight`: avisa com chave de idioma e deixa tentar de novo pela atualização.
- [ ] Menu "Prometheus": preset com um `heading` por grupo (Base, Cadastros, Processo, Gestão, Portal, Apoio) e os itens das telas da entrega; o script cria o módulo `mod_menu` na posição `menu` com o preset e o remove na desinstalação. Opções na barra de ferramentas de cada componente.
- [ ] Conferir com usuárias fictícias de permissões diferentes que o menu esconde o que cada uma não pode abrir e que a tela recusa pela URL.

**Tarefa 1.11**
- [ ] Ponte: falha no `bootComponent()` de um componente é registrada no log, a aba dele sai com aviso e a transição é recusada ("não foi possível conferir os requisitos de X").
- [ ] Ponte: carrega o `.sys.ini` do componente dono quando `option=com_workflow&extension=com_prometheus_*` (as 12 linhas da prova).
- [ ] Aviso de saúde no painel quando `plg_workflow_prometheus` ou `plg_system_prometheusficha` estiver desligado.
- [ ] Todo modelo com fluxo usa o trait da 1.3 (lote sem `workflowstage_id`); o controlador da ficha recusa a tarefa `batch` com 403, não 500.
- [ ] Medir o custo da ponte com os componentes da entrega e uma simulação de 26; guardar a lista de ouvintes nos parâmetros da ponte só se pesar.

**Tarefa 1.12**
- [ ] Camada de CSS das telas nativas medida na prova (títulos com reticência, tabelas largas rolando por dentro, `position: relative` na tabela); conferir a 360 px as 12 telas que rolavam e as que não rolavam.
- [x] Override de lista nativa só se o Bruno pedir; Usuários fica sem override (decisão da entrega 1, 3A).

### Entregas 2 a 9

Mesmo ciclo: alta fidelidade, especificação e plano da entrega, um PR por extensão, sem teto de linhas (ADR 0011), instalação na AL_XAVIER, verificação do Bruno, PR dos testes.

| Entrega | Tarefas (um PR cada, no mínimo) |
| --- | --- |
| 2. Cadastros | `com_prometheus_empresas`; `com_prometheus_contatos`; `com_prometheus_colaboradores` (filas e cargas); `plg_privacy_prometheus`; instalação e verificação; testes |
| 3. Entrada | `com_prometheus_demandas` (questionário versionado); `com_prometheus_prospeccoes` em partes: ficha e seções, workflow e quadro da etapa, APR, TEC, COM, SIM, ENC; `com_prometheus_delegacao`; instalação e verificação; testes |
| 4. Levantamento | `com_prometheus_nda`; `com_prometheus_canvas`; `com_prometheus_arquivos` (armazém fora da área pública, 08_Restrito); `com_prometheus_pedidos`; instalação e verificação; testes |
| 5. Proposta | `com_prometheus_custos`; `com_prometheus_embrapii`; `com_prometheus_propostas`; `com_prometheus_documentos` (sempre pelo filtro da RN-18); `com_prometheus_emails` sobre o `com_mails`; instalação e verificação; testes |
| 6. Gestão | `com_prometheus_acompanhamento`; `com_prometheus_funil`; `com_prometheus_paineis`; os 5 módulos; `plg_task_prometheus`; instalação e verificação; testes |
| 7. Portal | instalar e ler SimpleLogin, Brute Force Stop e Akeeba Backup Core; backup conferido por restauração; `com_prometheus_portal` (admin e site); `tpl_prometheus_portal`; instalação e verificação; testes de tela dos fluxos sensíveis (RN-18, portal, ACL) |
| 8. Wiki | `com_prometheus_wiki`; carga inicial de `docs/processo/` e dos tutoriais; páginas das regras geradas do catálogo; regra da PEN-199 decidida; instalação e verificação; testes |
| 9. IA e bugs | `com_prometheus_ia` (provedor e modelo decididos na especificação da entrega); adoção do `com_achados` compartilhado (ADR 0014): especificação curta com as decisões da PEN-202, forma de instalação, ACL dos perfis e lugar do botão no `tpl_prometheus_admin`; instalação e verificação; testes |

Depois da entrega 7 e da liberação do Bruno: homologação externa na VM do Azure (ADR 0002). Depois da entrega que o Bruno escolher como mínima: produção na VM do Azure pelo crédito pessoal, com `claude-security` antes e o ok explícito dele.

## Como testar

- Checks do CI (especificação, seção 5) verdes em todo PR, com o link da execução no PR.
- Ao fim de cada entrega: instalação na AL_XAVIER com cópia antes, comparação do núcleo sem diferença, testes de tela dos fluxos sensíveis (a partir da entrega 7) e o roteiro de verificação da entrega para o Bruno, com os critérios de aceite da especificação dela.
- Testes automatizados (unidade, integração, tela) só depois da verificação do Bruno, num PR próprio, citando o ID do requisito.

## Riscos e volta atrás

- **O desenho não se sustenta** (sublinhado no nome, evento entre componentes, workflow com regras próprias): a entrega 0 existe para isso; o relatório propõe a mudança, e a especificação é revista antes da entrega 1.
- **Minor nova quebra override ou o workflow:** cada minor é instalada primeiro numa cópia da AL_XAVIER, com os testes e a conferência das telas nativas a 360 px.
- **Instalação falha na AL_XAVIER:** restaura-se a cópia do banco e dos arquivos feita antes (guia de `docs/operacao/`).
- **CI passa de 10 minutos:** os testes de integração rodam em paralelo por componente; se não bastar, só os componentes tocados pelo PR.
- **Identidade muda com o manual oficial:** as cores e a fonte ficam em variáveis do template filho; trocar é um PR pequeno.
- **Feedback da equipe muda o escopo:** entra na especificação da entrega afetada (PEN-201), sem reabrir esta divisão sem o Bruno pedir.

## Andamento

- [x] Especificação e plano aprovados (Bruno, 02/12/2026)
- [x] Entrega 0: prova de conceito e relatório (decisões do Bruno sobre o relatório em 03/12/2026: ADRs 0011 e 0012)
- [ ] Entrega 1: Base
- [ ] Entrega 2: Cadastros
- [ ] Entrega 3: Entrada
- [ ] Entrega 4: Levantamento
- [ ] Entrega 5: Proposta
- [ ] Entrega 6: Gestão
- [ ] Entrega 7: Portal
- [ ] Entrega 8: Wiki
- [ ] Entrega 9: IA e bugs
- [ ] Homologação externa
- [ ] Produção
