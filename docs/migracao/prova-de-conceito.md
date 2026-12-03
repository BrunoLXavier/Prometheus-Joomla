# Prova de conceito do Prometheus em Joomla (entrega 0)

Relatório das tarefas 0.1 a 0.5 do plano (`docs/planos/2026-12-02-plano-de-desenvolvimento-joomla.md`), feitas de 02 a 03/12/2026 num Joomla 6.2.2 descartável no Docker do contêiner da nuvem (gratuito) e instaladas na AL_XAVIER ao fim. A prova não vai para o pacote final: `com_prometheus_poc` e `com_prometheus_pocsatelite` saem antes da entrega 1.

## Resultado

**O desenho da especificação se sustenta.** Tudo o que a prova precisava mostrar funcionou no Joomla 6.2.2 sem alterar o núcleo:

- componente com sublinhado no nome (`com_prometheus_poc`) com Clean Architecture: domínio e caso de uso em PHP puro, chamados pelo controlador do MVC (modelo-visão-controlador) do Joomla;
- situação controlada só pelo fluxo de trabalho nativo (`com_workflow`), com check-out nativo como bloqueio de edição;
- um componente acrescenta aba e requisito de transição a outro só por eventos, e desligá-lo tira os dois sem quebrar a ficha;
- tudo instalado por um pacote (`pkg_prometheus`), com a comparação do núcleo instalado contra o pacote oficial;
- as telas nativas a 360 px deixam de rolar na horizontal com cinco regras de CSS (folhas de estilo em cascata) no template filho;
- um menu próprio "Prometheus", em grupos, instalado com a extensão, que esconde o que a pessoa não pode abrir.

**Ressalvas**, que pedem decisão antes da entrega 1 (lista completa em [Mudanças propostas](#mudanças-propostas-à-especificação-e-à-skill)):

1. **O MVC do núcleo supõe o `com_content` e nomes em inglês.** Cada componente precisa declarar `$option` e `$view_list`, ensinar o fluxo a viver sem categoria e trocar rótulos `COM_CONTENT_*`. São contornos pequenos, mas se repetem 26 vezes: valem uma classe-base na `lib_prometheus` ou um molde na skill.
2. **A regra das transições tem duas portas abertas:** a mudança de estágio em lote do núcleo não passa pelo evento, e desligar um dos dois plugins desliga a regra em silêncio. As duas se fecham na entrega 1 (propostas 7 e 8).
3. **"Listas viram cartões" não sai só com CSS nas telas nativas.** O CSS tira a rolagem da página; cartão com rótulo em cada campo exige override do layout de cada lista nativa, a refazer a cada minor (proposta 13).
4. **O menu esconde só por componente.** O filtro nativo olha `core.manage` do componente do link; links para as Opções (`com_config`) só aparecem ao superusuário; permissão por tela exige um plugin (proposta 14).
5. **A gravação comum não passa por caso de uso.** O ciclo `AdminModel → Table` do Joomla grava sem o domínio; só a transição passa por ele. Levar toda escrita a casos de uso é reescrever o `save()` por entidade (proposta 16).

## Instalação na AL_XAVIER

Feita em 03/12/2026, às 00:53 (horário de Brasília), pelo Remote Control, seguindo `docs/operacao/instalacao-do-pacote.md` com o pacote do PR #11 (antes do menu da tarefa 0.5). **Deu certo, e o núcleo ficou intocado.**

- Joomla instalado na AL_XAVIER: **6.2.0** (a nuvem testou a 6.2.2). Atualizar para a 6.2.2 pela administração antes da entrega 1, depois de testada (AGENTS.md, seção 6).
- Pacote montado na própria AL_XAVIER com a mesma soma SHA-256 da nuvem e do CI (`4A59029F…1CF0133C`): o zip é determinístico.
- Cópia antes, conferida pelo guia: banco (o dump termina em `-- Dump completed`) e arquivos (o `tar` se lê de volta), em `C:\Projetos\Prometheus-Joomla-copias\2026-12-03_0053`.
- Instalação pela CLI: o pacote e as quatro extensões entraram ligados; o componente com o fluxo ligado; a tabela, o fluxo padrão, os três estágios e as três transições criados. Site e administração respondem sem erro.
- Comparação do núcleo: saída 0 antes de instalar, depois de instalar e depois de desinstalar (0 alterados, 0 faltando, 0 sobrando). A soma do pacote oficial veio do campo `digest` da API de lançamentos do GitHub, sem alternativa.
- A função `Conferir` e os comandos do guia funcionaram no PowerShell 5.1 como escritos.
- Desinstalação: removeu o pacote, as quatro extensões e o fluxo semeado; ficou só a tabela vazia de itens da prova (o guia dizia que o fluxo ficava; corrigido neste PR).
- **Não conferido na AL_XAVIER:** o uso pela tela (criar, editar com bloqueio, transição), porque a administração pede a senha do Administrador, que só o Bruno digita. Esse uso foi conferido pela tela na nuvem (tarefas 0.2 a 0.4); a verificação pelo Bruno na AL_XAVIER fica para quando ele quiser, com o pacote reinstalado.

## Tarefa 0.1: esqueleto do repositório e integração contínua

**Funcionou.** `composer.json` (só ferramentas de desenvolvimento), `phpcs.xml`, `ferramentas/verificar-nucleo-intocado.sh` e o job `ci` com os passos `nucleo-intocado` e `padrao-de-codigo`, em até 10 minutos (PR #8). O check recusa arquivo fora das pastas previstas e pasta de `extensoes/` com prefixo errado (conferido num ramo local descartável com `libraries/src/x.php`: saída 1).

**Não funcionou como planejado:** o padrão `joomla/coding-standards` só existe como 3.0.0-alpha (2020), é o padrão antigo (tabulação, chave em linha nova) e recusa nomes que o próprio núcleo obriga (`$default_view`, `$view_list`): 827 violações no primeiro componente. O núcleo 6.x segue PSR-12 (`ruleset.xml` do `joomla-cms`). O `phpcs.xml` passou a PSR-12 e o pacote saiu do `composer.json` (tarefa 0.2).

## Tarefa 0.2: componente mínimo com Clean Architecture e workflow

**Funcionou** (PR #9): instalação, menu, rotas `option=`, idiomas `COM_PROMETHEUS_POC_*`, aba Permissões e contexto `com_prometheus_poc.item` no `com_workflow`, todos com o sublinhado. Criar, editar com bloqueio (outra usuária vê o cadeado e não abre a ficha) e mudar a situação só por transição, pelo caso de uso `MudarSituacao`. Recusas conferidas com requisição forjada e token válido: transição fora do estágio, transição sem permissão, gravação sem o bloqueio, exclusão (até pelo superusuário), ficha aberta pela URL sem permissão. Domínio e caso de uso rodam sem nenhuma classe do Joomla carregada. Textos nos três idiomas pela cadeia de queda de idioma da 6.2.

**Achados:**

- O MVC deduz a opção do namespace (`\Component\Poc` → `com_poc`), e o `FormController` redirecionava para `option=com_poc` (404). Cada controlador e modelo declara `protected $option`.
- O inflector é inglês: o plural de `item` não dá `itens`; `$view_list` explícito.
- O fluxo de trabalho do núcleo supõe categoria: `getStageForNewItem()` exige `catid`; sobrescrito para o fluxo padrão do contexto. O `AdminModel::save()` não chama o fluxo: o modelo chama `workflowBeforeSave()`/`workflowAfterSave()`.
- Acoplamento ao `com_content`: rótulos `COM_CONTENT_WORKFLOW_STAGE`, `COM_CONTENT_RUN_TRANSITION` e a mensagem `COM_CONTENT_ERROR_UPDATE_STAGE`.
- As telas do `com_workflow` mostravam a chave crua dos estágios e transições (resolvido na 0.3 pela ponte).
- O instalador não grava os padrões do `config.xml`: o fluxo nasce desligado (resolvido na 0.4 pelo script do pacote).
- A transição roda depois de gravar e antes do check-in, pela sobrescrita de `attemptCheckin()` do `FormController`. Sem transação comum: se a transição for recusada, a gravação fica e o erro aparece.
- O `preprocessForm()` recebe dados vazios ao gravar: decisão de campo por registro fica no `getForm()`.
- Se o script da extensão abortar no `postflight`, o núcleo apaga os arquivos mas deixa o registro em `#__extensions`, menus e ativo: a extensão fica impossível de desinstalar. O script nunca aborta; avisa e deixa tentar de novo.
- Desinstalar apaga os ativos da ACL (lista de controle de acesso) do fluxo, mas não as linhas de fluxo, estágios, transições e associações, nem a tabela de itens. Reinstalar recria o fluxo; itens antigos ficam sem associação.
- A skill tem erros em `componente.md`: `$component->setRegistry()` num `MVCComponent` (erro fatal) e falta dizer que a `Table` que usa `getCurrentUser()` implementa `CurrentUserInterface`.

## Tarefa 0.3: eventos entre componentes e regra das transições

**Funcionou** (PR #10): `plg_workflow_prometheus` ouve `onWorkflowBeforeTransition` e recusa com `$event->setStopTransition(true)` (conferido em `Workflow::executeTransition()` da 6.2.2), com a mensagem do que falta e link. `plg_system_prometheusficha` é a ponte que leva `onPrometheusAbasDaFicha` e `onPrometheusRequisitosDaTransicao` aos componentes ligados. Satélite ligado: aba presente e transição recusada até o requisito se cumprir; desligado ou desinstalado: ficha sem a aba e transição livre. A regra vale para a transição da ficha e para a da lista do núcleo.

**Achados:**

- **Componente não ouve evento sozinho:** só plugins são assinados no despachante. A ponte inicia (`bootComponent`) cada `com_prometheus_*` ligado e chama quem implementa a interface. Custo: cada evento inicia todos os componentes do Prometheus; medir com 26 na entrega 1.
- **Lote fura a regra:** `batchWorkflowStage()` do núcleo muda o estágio sem o evento. Na prova o lote está fechado (403); na entrega 1, todo modelo com fluxo tira `workflowstage_id` dos comandos de lote.
- **Plugin desligado desliga a regra em silêncio.** Com `plg_workflow_prometheus` desligado, a aba avisa "pendente" e a transição passa.
- **Uma falha no `bootComponent` de um componente** derruba a ficha e a transição de todos, porque a ponte não a trata.
- As classes dos eventos ficaram no `plg_system_prometheusficha`; desinstalado, a ficha quebra. Vão para a `lib_prometheus`.
- O `html` da aba é confiado à extensão dona, que escapa a saída; a `chave` só aceita `[a-z][a-z0-9_]*` porque o `addTab` do núcleo não a escapa.
- Erro de compilação num plugin de sistema derruba a administração **e a linha de comando (CLI) do Joomla**; só se conserta trocando o arquivo no disco.
- `CMSPlugin` com `SubscriberInterface` não recebe o despachante: dispara-se pelo `$this->getApplication()->getDispatcher()`.

## Tarefa 0.4: pacote, instalação e comparação do núcleo

**Funcionou** (PR #11): `ferramentas/montar-pacote.sh` monta o pacote de forma determinística (mesma soma no host e na imagem do Joomla) e recusa manifesto faltando, extensão fora do pacote e versão diferente da do manifesto. O `script.php` do pacote recusa PHP < 8.3 e Joomla < 6.2, liga os plugins e grava os padrões das Opções só no que ele próprio criou; atualização respeita o que o Administrador mudou. `ferramentas/comparar-nucleo.sh` baixa o pacote oficial, confere a soma, compara arquivo a arquivo e acusa alterado, faltando e sobrando. Guia em `docs/operacao/instalacao-do-pacote.md`.

**Achados:**

- A soma SHA-256 do pacote oficial vem do campo `digest` da API de lançamentos do GitHub, que o proxy da nuvem bloqueia; na nuvem a autenticidade foi conferida pelo SHA-512 da imagem Docker oficial. Conferir o `digest` na AL_XAVIER.
- Sem o pacote de idioma pt-BR, en-US ou es-ES instalado, o instalador mostra chaves cruas (`PKG_PROMETHEUS`).
- `docker exec` roda com `umask 0000` na imagem do Joomla: o guia fixa `-u www-data` e `umask 022`.
- O Git para Windows grava CRLF e o bash recusa os scripts: entrou `.gitattributes` com LF.
- A comparação reconhece extensão pela convenção de pastas; pasta nova em `libraries/` passa como extensão e só aparece na lista de ignoradas, que quem homologa confere.

## Tarefa 0.5: telas nativas a 360 px e menu da administração

### Telas nativas

Medidas com Playwright a 360 × 800 px, no Atum da 6.2.2, como superusuário, em inglês (só há en-GB no contêiner), com 1 a 3 registros fictícios por lista. "Rola" é `document.documentElement.scrollWidth > clientWidth`; "some" são as colunas que o Atum esconde abaixo de 768 px (`d-none d-md-table-cell`). Capturas e scripts em `_scratch/poc05/` (fora do Git).

| Tela | Rola? (largura) | O que estoura | O que some | Diagnóstico |
| --- | --- | --- | --- | --- |
| Usuários: lista | sim (370) | tabela | nome de usuário, MFA, grupos, e-mail, última visita, cadastro, ID | CSS tira a rolagem; ver grupos e e-mail no celular exige override |
| Usuários: ficha | não | — | — | nada |
| Grupos: lista e ficha | não | — | usuários ativos e bloqueados, ID | nada |
| Níveis de acesso: lista | sim (365) | título da página | grupos com acesso, ID | CSS |
| Níveis de acesso: ficha | sim (392) | título da página | — | CSS |
| Permissões globais | não | — | nada: a tabela já empilha ação, escolha e resultado | nada; longa (5.808 px de altura) |
| Idiomas instalados | sim (410) | tabela | título nativo, versão, data, autor, e-mail, ID | CSS |
| Idiomas de conteúdo: lista | não | — | 8 colunas, inclusive código, acesso e página inicial | nada |
| Idiomas de conteúdo: ficha | sim (415) | título da página | — | CSS |
| Sobreposições: lista | sim (461) | tabela | texto, idioma, local | CSS |
| Sobreposições: ficha | não | — | — | nada (só abre depois de escolher idioma e local na lista) |
| Modelos de e-mail: lista e ficha | não | — | extensão, descrição, ID | nada |
| Agendador: lista e ficha | não | — | tipo, última e próxima execução, executar agora, prioridade, ID | nada; "executar agora" some |
| Workflows: lista e ficha | não | — | padrão, estágios, transições, gráfico, ID | nada |
| Estágios: lista | não | — | ID | nada |
| Transições: lista | sim (488) | título e tabela | ID | CSS |
| Transições: ficha | não | — | — | nada |
| Artigos: lista | não | — | destaque, acesso, autor, data, acessos, ID | nada |
| Artigos e categorias: ficha | não | — | — | nada; a barra de menus do TinyMCE rola dentro do editor |
| Categorias: lista | não | — | contagens por estado, acesso, ID | nada |
| Check-in global | sim (422) | tabela | — | CSS |
| Privacidade: pedidos | sim (763) | tabela (o layout não esconde coluna) | — | CSS |
| Privacidade: revisão do pedido | sim (455) | título e tabela de ações | — | CSS |
| Privacidade: novo pedido | sim (394) | título da página | — | CSS |
| Privacidade: capacidades | sim (365) | título da página | — | CSS |
| Privacidade: consentimentos | não | — | — | não medida com linhas (lista vazia) |
| Painel inicial | não | — | — | nada |

O que funciona sem mudança em todas as telas: a barra de ferramentas recolhe num botão (engrenagem), o menu lateral abre por um botão no rodapé como painel de largura total, formulários e abas ficam em uma coluna.

**Conferência do CSS.** Com as regras abaixo injetadas na página (sem mudar arquivo nenhum), as 12 telas que rolavam deixaram de rolar (`scrollWidth` = 360); as tabelas largas rolam só por dentro. Permissões globais, ficha de usuário, ficha de artigo e lista de grupos não mudaram.

```css
.header-title { min-width: 0; }
.header-title > .d-flex, .header-title .container-title { min-width: 0; overflow: hidden; }
.header-title .page-title { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
#content table.table { display: block; position: relative; max-width: 100%; overflow-x: auto; }
#content table.table td a { overflow-wrap: anywhere; }
```

O `position: relative` é necessário: o texto oculto dos botões de ordenação (`visually-hidden`, posição absoluta) escapava da tabela e alargava a página.

**Diagnóstico:** o CSS do template filho basta para que nenhuma tela nativa medida role na horizontal. Override de layout só é preciso para o que a especificação pede além disso: listas em cartões com rótulo em cada campo, ou mostrar no celular colunas que o Atum esconde (grupos e e-mail em Usuários; próxima execução e "executar agora" no Agendador). Cartão só com CSS perde o cabeçalho da coluna, e pôr o rótulo no CSS seria texto de interface fora dos `.ini`.

Limites da medição: interface em inglês (o pt-BR tem títulos mais longos, que a reticência cobre); poucos registros; superusuário; a barra de depuração (`debug` ligado no contêiner) cobre o botão do menu no rodapé, o que não acontece com `debug` desligado.

### Menu da administração

**É instalável pela extensão e esconde o que a pessoa não pode abrir, por componente.** Conferido no código do núcleo 6.2.2 e na prática:

- **Preset de menu.** O `com_menus` registra sozinho todo arquivo `administrator/components/<com_x>/presets/<nome>.xml` de componente ligado, com o título `<COM_X>_MENUS_PRESET_<NOME>` (`MenusHelper::getPresets()`); o template da administração também pode trazer presets em `html/com_menus/presets/`. Na prova, `com_prometheus_poc` ganhou `administrator/presets/prometheus.xml` com "Prometheus" > "Processo" (Itens) e "Configuração" (Fluxos de trabalho, Opções do satélite), e as chaves nos três `.sys.ini`.
- **Ativação.** O preset aparece em Módulos (Administrador) > "Administrator Menu" > Preset; um módulo `mod_menu` novo na posição `menu` com esse preset pôs o grupo no menu lateral, abaixo do menu do Joomla, com três níveis (Prometheus > grupo > item). Na prova o módulo foi criado pela tela; na entrega 1, o script do pacote o cria (tabela `Module` do núcleo, posição `menu`, ordem) e o apaga na desinstalação. Pelo código: um módulo cujo preset sumiu cai no preset `default` (`MenusHelper::loadPreset($nome)` com queda ligada) e duplica o menu inteiro.
- **O que esconde** (`CssMenu::preprocess()`): item cujo link é de componente sem `core.manage` da pessoa (ou `core.create`, no item de criação); item do `com_workflow` sem o fluxo ligado e sem `core.manage.workflow` do componente dono; grupo que ficou vazio.

| Usuária (fictícia, `@exemplo.invalid`) | Permissões | Grupo "Prometheus" no menu | Pela URL |
| --- | --- | --- | --- |
| `admin` (Super Users) | todas | Processo > Itens; Configuração > Fluxos de trabalho, Opções do satélite | as três telas abrem |
| `analista` (Administrator) | `core.manage` herdado da raiz | Processo > Itens; "Configuração" some inteira | Itens abre; Fluxos e Opções: 403 |
| `analista`, depois de conceder `core.manage.workflow` no componente e `core.options` no satélite | idem, mais as duas | Itens e Fluxos de trabalho; **Opções do satélite continua escondida** | as três abrem |
| `gestora` (Manager) | nenhuma em componente | grupo "Prometheus" ausente | as três: 403 |

**Limites:**

- O filtro olha só o componente do link. Uma tela que exige permissão própria (por exemplo, "ver custos") aparece para quem tem `core.manage` no componente; a tela recusa, mas o item fica. Esconder por permissão própria pede um ouvinte de `onPreprocessMenuItems`, que cabe num plugin de sistema que já existe.
- Links para `com_config`, `com_privacy` e `com_actionlogs` só aparecem ao superusuário, mesmo para quem tem `core.options` e abre a tela pela URL. As Opções de cada componente ficam no botão da barra de ferramentas do próprio componente, não no menu.
- Os atributos `access` e `permission` do preset não são lidos pelo menu lateral (`permission` só vale nos painéis do `mod_submenu`).
- Separador com título como rótulo de grupo é frágil: quando o grupo fica vazio, o núcleo apaga o segundo de dois separadores seguidos e deixa o rótulo errado. Grupos devem ser itens do tipo `heading`, como na prova.
- O menu só esconde. A tela continua conferindo a ACL (`authorise()`), como conferido pela URL.

Alternativa nativa, não testada: criar pelo `com_menus` um menu da administração "a partir do preset" (copia os itens para `#__menu`, editáveis pelo Administrador) e apontar o módulo para ele; nesse modo o núcleo oferece o "menu de recuperação" quando o menu esconde telas essenciais.

## Mudanças propostas à especificação e à skill

**O Bruno decidiu todas em 03/12/2026**, pelas recomendações, exceto a 18 (B); as decisões estão aplicadas na especificação, no plano, na skill e no `AGENTS.md`, e registradas no [ADR 0011](../decisoes/0011-tamanho-dos-prs.md) (tamanho dos PRs) e no [ADR 0012](../decisoes/0012-decisoes-da-prova-de-conceito.md) (ajustes do desenho). "Especificação" é `docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`; "plano" é `docs/planos/2026-12-02-plano-de-desenvolvimento-joomla.md`; "skill" é `.claude/skills/joomla-prometheus/`.

1. **Padrão de código PSR-12** no lugar de `joomla/coding-standards`. Arquivos: especificação, seção 5 (linha "Padrão de código"); plano, tarefa 0.1; `AGENTS.md`, seção 10 ("padrão de código do Joomla"); `docs/migracao/skills-e-boas-praticas.md`, linha 38. A skill já diz PSR-12. Custo: quatro linhas de texto. **Decidido: A.**
2. **`$option` e `$view_list` explícitos** em todo controlador e modelo, por causa do sublinhado no nome e do inflector inglês. Arquivos: skill, `componente.md` (molde); plano, tarefa 1.2 ou 1.3, se virar classe-base na `lib_prometheus`. Custo: 10 linhas na skill, ou uma classe-base de ~30 linhas. **Decidido: A.**
3. **Corrigir a skill `componente.md`:** tirar `setRegistry()` do `MVCComponent`; `Table` com `getCurrentUser()` implementa `CurrentUserInterface` e usa `CurrentUserTrait`; molde da transição pela sobrescrita de `attemptCheckin()`; campo decidido por registro no `getForm()`, não no `preprocessForm()`. Custo: ~40 linhas na skill. **Decidido: A.**
4. **Fluxo de trabalho sem categoria:** todo modelo com fluxo sobrescreve `getStageForNewItem()` (fluxo padrão do contexto) e chama `workflowBeforeSave()`/`workflowAfterSave()` no `save()`; troca os rótulos `COM_CONTENT_*` do campo de transição. Arquivos: skill, `componente.md`; plano, tarefa 1.3 (trait comum na `lib_prometheus`). Custo: trait de ~40 linhas. **Decidido: A.**
5. **Chaves cruas no `com_workflow`:** manter na `plg_system_prometheusficha` definitiva o carregamento do `.sys.ini` do dono quando `option=com_workflow&extension=com_prometheus_*`. Arquivos: especificação, seção 2 (tabela de plugins); plano, tarefa 1.11. Custo: 12 linhas, já escritas na prova. **Decidido: A.**
6. **Padrões das Opções e plugins ligados pelo script do pacote:** o instalador não grava os padrões do `config.xml` e plugins nascem desligados. Levar o que o `script.php` da prova faz para o pacote definitivo, com a leitura do `config.xml` na `lib_prometheus` (ou `<config>` nos manifestos). Arquivos: especificação, seção 1, item 4 (semente); plano, tarefa 1.4; skill, `pacote.md`. Custo: o script da prova, ~100 linhas, mudado de lugar. **Decidido: A.**
7. **Fechar o lote do fluxo:** todo modelo com fluxo tira `workflowstage_id` dos `$batch_commands`; o controlador da ficha recusa `batch` com 403 limpo (hoje dá 500). Arquivos: skill, `componente.md`; plano, tarefa 1.11. Custo: 3 linhas por modelo, ou uma no trait da proposta 4. **Decidido: A.**
8. **Plugins protegidos ou aviso de saúde:** desligar `plg_workflow_prometheus` ou `plg_system_prometheusficha` desliga a regra das transições sem aviso. Opções: (a) marcar os dois `protected` pelo script do pacote: pelo código da 6.2.2, isso impede desinstalar e desligar pelo Gerenciador de Extensões, mas a tela de Plugins (`com_plugins`) não confere a marca, então não basta sozinho (não testado na prática), e a desinstalação do pacote precisa desmarcá-los antes; (b) um aviso de saúde no painel que confere se estão ligados; (c) as duas. Recomendação: (c). Arquivos: especificação, seção 2 (plugins); plano, tarefas 1.4 e 1.11. Custo: (a) ~10 linhas; (b) um módulo ou mensagem de ~80 linhas. **Decidido: C** (protegidos e aviso de saúde). Na aplicação, o código da 6.2.2 mostrou que `protected` impede desligar pelo Gerenciador de Extensões, mas não desinstalar: a desinstalação confere a coluna `locked`.
9. **Tratar falha do `bootComponent` na ponte:** hoje um componente com erro derruba a ficha e a transição de todos. Proposta: capturar, registrar no log e seguir; aba do componente omitida com aviso; transição recusada ("não foi possível conferir os requisitos de X"), para a regra não abrir por falha. Arquivos: plano, tarefa 1.11; skill, `plugin.md`. Custo: ~15 linhas. **Decidido: A.**
10. **Classes dos eventos na `lib_prometheus`** (`AbasDaFichaEvent`, `RequisitosDaTransicaoEvent`, resultados e interfaces dos ouvintes), em vez do plugin de sistema; contextos como constantes da biblioteca. Arquivos: especificação, seção 2 (Biblioteca); plano, tarefa 1.2. Custo: mudança de lugar, ~200 linhas já escritas. **Decidido: A.**
11. **Escape do HTML das abas como convenção:** a extensão dona escapa toda saída do layout da aba; a `chave` segue `[a-z][a-z0-9_]*`; o link do requisito vem vazio para quem não pode agir. Arquivos: skill, `regras-sensiveis.md` e `template-e-override.md`. Custo: ~5 linhas. **Decidido: A.**
12. **Script de instalação nunca aborta no `postflight`, e a desinstalação não é caminho de produção** (deixa linhas de fluxo e tabelas; ativos se perdem). Arquivos: skill, `pacote.md`; `docs/operacao/instalacao-do-pacote.md`. Custo: ~10 linhas. **Decidido: A.**
13. **Telas nativas no celular:** trocar "listas viram cartões" por "nenhuma tela rola na horizontal; tabelas largas rolam por dentro; títulos longos com reticência", com a camada de CSS medida acima. Cartões só nas listas próprias do Prometheus (layouts nossos, com rótulo do `.ini`). Override de lista nativa só onde o Bruno pedir (candidata: Usuários, para grupos e e-mail). Arquivos: especificação, seção 10 ("Mobile-first"); plano, tarefa 1.12 e "Pontos de atenção", item 5. Custo: ~20 linhas de CSS; cada override é uma cópia de layout do núcleo (~150 a 300 linhas) a conferir a cada minor. **Decidido: A.** Nenhuma tela rola na horizontal; tabelas largas rolam por dentro; títulos longos com reticência; cartões só nas listas próprias; override de lista nativa só onde o Bruno pedir.
14. **Menu "Prometheus":** trocar o "palpite" da especificação pelo caminho conferido: preset no componente da Base (ou no `tpl_prometheus_admin`) com um `heading` por grupo (Base, Cadastros, Processo, Gestão, Portal, Apoio); módulo `mod_menu` criado e apagado pelo script do pacote; Opções de cada componente na barra do componente; permissão por tela, se precisar, por `onPreprocessMenuItems` num plugin de sistema existente. Arquivos: especificação, seção 2 (menu) e seção 11 (RI-37, RI-43); plano, tarefa 1.4. Custo: XML do preset (~80 linhas), ~40 linhas no script, ~30 no plugin se usado. **Decidido: A**, com o preset de um `heading` por grupo, o módulo criado e removido pelo script do pacote e as Opções na barra de cada componente.
15. **Medir a ponte com 26 componentes:** cada evento inicia todos os componentes ligados. Se pesar, guardar a lista de ouvintes nos parâmetros da ponte, gravada na instalação. Arquivo: plano, tarefa 1.11. Custo: medição; a lista, ~30 linhas. **Decidido: A.**
16. **Clean Architecture e a gravação comum:** decidir se o CRUD simples fica no ciclo `AdminModel → Table` (regras de negócio e transições em casos de uso, bloqueio exigido no `allowSave()`) ou se toda escrita passa por caso de uso (reescrever o `save()` por entidade). Recomendação: a primeira, com o Deptrac conferindo que regra de negócio não mora no modelo. Arquivos: especificação, seção 1, item 3; `AGENTS.md`, seção 6; skill, `componente.md`. Custo: texto na primeira; alto na segunda. **Decidido: A.** CRUD simples no ciclo nativo, com o bloqueio exigido no `allowSave()`; regras e transições em casos de uso; o Deptrac confere.
17. **Erro em plugin de sistema derruba a CLI:** acrescentar `php -l` de todos os PHP ao CI antes do build do pacote; o guia de homologação já prevê restaurar os arquivos. Arquivos: especificação, seção 5; plano, tarefa 1.1. Custo: um passo no CI. **Decidido: A.** O passo `sintaxe` já está no CI.
18. **Tamanho do PR:** os PRs da entrega 0 tiveram de 720 a 1.400 linhas, contra ~400. Na entrega 1, separar molde, regra e telas em PRs diferentes. Arquivo: plano da entrega 1. Custo: nenhum. **Decidido: B** (o Bruno discordou da recomendação): um PR por componente ou por tarefa do plano, sem o teto de ~400 linhas ([ADR 0011](../decisoes/0011-tamanho-dos-prs.md)).

O Bruno decide se segue para a entrega 1.
