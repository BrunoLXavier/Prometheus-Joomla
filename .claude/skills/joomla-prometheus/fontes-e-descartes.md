# Fontes e descartes

Como esta skill foi montada (01/12/2026) e o que ficou de fora. Serve para não reintroduzir orientação descartada. Ao incorporar skill nova da comunidade, acrescente aqui o que entrou, o que saiu e por quê (ADR 0003: skill de terceiro não se instala direto).

## Fontes

| Fonte | Versão lida | Uso |
| --- | --- | --- |
| Manual oficial (`joomla/Manual`, pasta `versioned_docs/version-6.2` e `updates/61-62`) | `main` de 01/12/2026 | referência de prosa |
| Código do Joomla (`joomla/joomla-cms`) | etiqueta 6.2.2 | desempate quando o manual diverge ou cala |
| `joomla-framework/database` e `joomla-framework/di` | ramo padrão de 01/12/2026 | assinatura de `bind()`, `ParameterType`, `lazy()` |
| `joomla` (Joomla-Bible-Study/joomla-skills, `skills/joomla/SKILL.md`, 452 linhas) | commit de 04/09/2026 | lida inteira; base de componente, provider, nomes e roteamento da administração |
| `joomla-conventions` (zb-ss/opencode-workflows, 255 linhas) | commit de 29/11/2026 | lida inteira |
| `joomla-module-development`, `joomla-plugin-development`, `joomla-template-overrides`, `joomla-database-queries`, `joomla-custom-fields` (nicolasflores9/skills, 334 + 773 + 519 + 753 + 325 linhas) | commit de 06/03/2026 | lidas inteiras |
| Prova de conceito do Prometheus (`docs/migracao/prova-de-conceito.md` e o código da entrega 0 em `extensoes/`), no Joomla 6.2.2 | 03/12/2026 | moldes conferidos na prática: `$option` e `$view_list`, fluxo sem categoria, transição em `attemptCheckin()`, lote fechado, `Table` com `CurrentUserInterface`, ponte de eventos, script do pacote, preset do menu, CSS das telas nativas a 360 px (ADR 0012) |

Das referências da Joomla-Bible-Study (`references/*.md`, cerca de 7.900 linhas), li só `admin-routing.md` e os títulos de `gotchas.md`; o que entrou delas está marcado abaixo.

## O que entrou

- Provider como classe anônima que devolve `ServiceProviderInterface`, com os provedores `MVCFactory`, `ComponentDispatcherFactory`, `RouterFactory` (Bible-Study, conferido no núcleo).
- Tabela de nomes de controlador, modelo, visão e tabela no singular e no plural (Bible-Study).
- Link da lista para a edição por `task=`, por causa do check-out, e o `jgrid.checkedout` com o nome de quem edita (Bible-Study, `admin-routing.md`; conferido no `FormController`).
- `getItem()` devolvendo `stdClass` no Joomla 6, `createQuery()`, `Joomla\Input\Input`, exceção no lugar de `setError()` em modelo (Bible-Study).
- Plugin com `SubscriberInterface`, eventos tipados e prioridade por evento (nicolasflores9, corrigido pelo manual).
- Módulo com despachante e `HelperFactory` (nicolasflores9, corrigido pelo manual).
- Consulta com `quoteName()`, `bind()` e `ParameterType`, `bindArray()` (nicolasflores9 e zb-ss, corrigidos pelo pacote `joomla/database`).
- Caminhos de override por tipo de extensão e o `LayoutHelper` (nicolasflores9, corrigidos).
- Chaves de plural `_1`, `_MORE` e afins, `Text::script()` para JavaScript, `Log::add()` em categoria não registrada, plugin carregado na linha de comando (zb-ss e títulos de `gotchas.md`, conferidos no manual).

## O que foi descartado

### Desatualizado

| Orientação | Onde | Por quê |
| --- | --- | --- |
| `JHtml`, `JRoute`, `JUri`, `JLayoutHelper` e demais apelidos `J*` | template-overrides | Na 6.2.2 só existem no `plg_behaviour_compat6`, desligado em instalação nova |
| `JLoader::register('FieldsHelper', ...)` e classe `PlgSystemX` sem namespace | custom-fields | Carga legada; o Joomla 6 usa namespace e PSR-4 |
| Caminho `components/com_content/views/<visão>/tmpl/` | template-overrides | Estrutura do Joomla 3; hoje é `components/com_x/tmpl/<visão>/` |
| Provider de plugin e de módulo como classe com nome (`class ServiceProvider`, `class Provider`) | plugin-development, module-development | O núcleo e o manual exigem `return new class () implements ServiceProviderInterface` |
| `new Extension($c->get('dispatcher'), $config)` no plugin | plugin-development | Passar o despachante ao `CMSPlugin` está obsoleto e para no Joomla 7; o núcleo passa só a configuração e chama `setApplication()` |
| Arquivo de entrada `mod_<nome>.php` com `require ModuleHelper::getLayoutPath(...)` | module-development | Modo legado; com provider, o despachante renderiza |
| `$db->getQuery(true)` em todos os exemplos | database-queries, custom-fields, conventions, module, plugin | Substituído por `createQuery()` |
| `Factory::getUser()`, `Factory::getConfig()`, `Factory::getCache()` | plugin-development, template-overrides | Obsoletos desde a 4.3, saem no 7.0 |
| `Event\System\AfterInitialiseEvent` | plugin-development | A classe é `Event\Application\AfterInitialiseEvent`; `Event\System\` não existe na 6.2.2 |
| `getDbo()` "removido no Joomla 5" e `$this->getIdentity()` em visão e controlador | Bible-Study | Impreciso: `Factory::getDbo()` está obsoleto até o 7.0; `getIdentity()` é da aplicação (`$this->app->getIdentity()`), e visão e modelo usam `getCurrentUser()` |
| "Joomla 5 e 6 só mudam por dentro" | module-development | Falso: o 6 removeu `CMSObject` em `getItem()`, `Joomla\CMS\Input` e os apelidos `J*` |
| Pastas de idioma do Joomla 4 e skill marcada "Joomla 4/5" | conventions | Não cita o 6; o que vale foi conferido no manual 6.2 |

### Errado ou inseguro

| Orientação | Onde | Por quê |
| --- | --- | --- |
| `bind(':state', 1, ...)` com literal | database-queries (e exemplos do próprio manual) | `bind()` recebe por referência: literal dá erro fatal no PHP 8 |
| `ParameterType::FLOAT` | database-queries | Não existe; os tipos são `STRING`, `INTEGER`, `BOOLEAN`, `NULL`, `LARGE_OBJECT` |
| `->limit()->offset()` | database-queries | Só existem no construtor de consulta do PostgreSQL |
| `htmlspecialchars($busca)` antes de gravar ou consultar | database-queries | Escape de HTML é na saída; antes corrompe o dado |
| `$_GET['id']`, `InputFilter::getInstance()->clean($_GET[...])` | database-queries, plugin-development | Entrada só por `$this->input` |
| `where('id = ' . (int) $id)` e `$db->quote()` concatenado; alias `vf` trocado por `fv` | custom-fields | Concatenação na SQL e consulta quebrada |
| `INSERT` direto em `#__content` e em `#__fields_values` | database-queries, custom-fields | Pula `Table`, ativos e eventos; quebra auditoria e ACL |
| `$component->setRegistry(...)` no provider do componente | versão de 01/12/2026 desta skill | `MVCComponent` não tem o método (vem do `HTMLRegistryAwareTrait`): erro fatal, visto na prova de conceito |
| `joomla/coding-standards` como padrão de código | levantamento `docs/migracao/skills-e-boas-praticas.md` | Só existe em alfa de 2020, é o padrão antigo e recusa nomes que o núcleo obriga; o núcleo 6.x segue PSR-12 (ADR 0012) |
| "DELETE em cascata" e exclusão por categoria | database-queries | Contraria "ninguém apaga, só inativa" (RD-10) |
| `date('Y-m-d H:i:s')` em gravação | database-queries | Fuso do servidor; o Joomla grava em UTC (`Factory::getDate()->toSql()`) |
| `echo $field->rawvalue`, `$item->text` e `$field->name` sem escape | template-overrides, custom-fields | Saída sem escape abre XSS (injeção de script) |
| Layout de módulo com `$displayData` e `$this->params`, e `#__articles` | module-development | No layout de módulo as variáveis são `$module`, `$params` e as de `getLayoutData()`; a tabela não existe |
| Despachante de módulo com construtor próprio | module-development | Quebra o construtor do `AbstractModuleDispatcher` |
| Prioridade "número menor roda antes" | plugin-development | É o contrário: `Priority::HIGH` (maior) roda antes |
| `<targetPlatform>` no manifesto de plugin | plugin-development | Elemento do servidor de atualização, não do manifesto |
| Namespace `Joomla\Component\...` e `Joomla\Module\...` em extensão de terceiro | conventions, module-development | O prefixo `Joomla\` é do núcleo; risco de colisão |
| `chmod 755` e cópia de pastas como passo de manutenção | template-overrides | Operação no servidor fora do pacote; a instalação é pelo instalador do Joomla |
| Campos personalizados para dado de negócio | custom-fields | Texto sem decimal, moeda, domínio com vigência e auditoria (RD-08, RD-19, RD-12) |

### Contraria o `AGENTS.md`

| Orientação | Onde | Regra |
| --- | --- | --- |
| Textos fixos em template e formulário (`"Read more"`, `"No items available"`, `label="Enable plugin"`, `<label>Username</label>`) | module, plugin, template-overrides | Nenhum texto de interface no código (seção 7) |
| Tarefa `delete` padrão e lixeira | Bible-Study (fluxo CRUD padrão) | Ninguém apaga, só inativa (seção 12) |
| Toda a lógica no `AdminModel` e no `Table` | Bible-Study | Clean Architecture: regra no domínio e nos casos de uso (ADR 0004) |
| Testes PHPUnit e Jest como parte de cada entrega | Bible-Study | Teste só depois da verificação humana; estratégia sai do plano (seção 9) |
| Override do Cassiopeia gravado em `templates/cassiopeia/html` | template-overrides | Nada no template original; template filho (seção 6) |

### Fora do escopo do Prometheus

Helix, SP Page Builder e integração de front-end (outras skills da coleção nicolasflores9, não listadas no levantamento); serviços web e API REST, roteador SEF, editor e botões XTD, comandos de console e Jest (referências da Bible-Study): entram só se o plano pedir, e então se leem e filtram como estas.

## Erros encontrados no manual oficial

- Exemplos de `bind()` com literal (`general-concepts/database/delete-data.md`, `update-data.md`).
- Exemplo de provider de plugin com `);` sobrando (`building-extensions/plugins/basic-content-plugin.md`).
- No exemplo de pacote, `id="helloworld"` para o módulo, quando a regra do próprio texto pede o `element` (`mod_helloworld`).
