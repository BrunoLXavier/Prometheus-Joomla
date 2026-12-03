---
name: joomla-prometheus
description: Use ao criar, alterar ou revisar qualquer extensão Joomla do Prometheus (componente, módulo, plugin, template, override, tabela, arquivo de idioma ou pacote pkg_prometheus), ou ao escrever PHP, XML de manifesto, formulário ou SQL para o Joomla 6. Gatilhos - provider.php, services, MVCFactory, FormController, AdminModel, Table, access.xml, config.xml, SubscriberInterface, onContent*, onWorkflowBeforeTransition, com_workflow, check-out, joomla.asset.json, templateDetails.xml, Cassiopeia, Atum, .ini, pkg_*.xml, #__ prefixo, ParameterType.
---

# Desenvolvimento Joomla no Prometheus

Skill própria do repositório (ADR 0003). Junta o que presta das skills da comunidade, conferido contra o manual oficial e o código do Joomla, e as regras do `AGENTS.md`. O que foi descartado e por quê está em [fontes-e-descartes.md](fontes-e-descartes.md): não reintroduza nada daquela lista.

**Alvo:** Joomla 6 na versão intermediária (minor) atual, hoje a 6.2 (ADR 0004), com PHP 8.3 ou superior (8.4 recomendado) e MariaDB 10.6 ou superior (12.0 recomendado) ou MySQL 8.0.13 ou superior. Código que roda sem o plugin "Behaviour - Backward Compatibility 6", que vem desligado em instalação nova.

**Hierarquia:** lei e LGPD (Lei Geral de Proteção de Dados) > requisitos (`docs/requisitos/`) > especificação > `AGENTS.md` > esta skill > manual do Joomla > skills da comunidade. Se esta skill contrariar o `AGENTS.md`, vale o `AGENTS.md` e a skill está com defeito: corrija-a no mesmo PR (pull request).

## Antes de escrever código

1. Especificação e plano aprovados pelo Bruno (`AGENTS.md`, seção 4). Sem isso, pare.
2. O Joomla já faz? Confira o mapeamento (`docs/migracao/mapeamento.md`): nativo, extensão da comunidade ou desenvolver. Desenvolver é a última opção.
3. Nunca altere o núcleo do Joomla (ADR 0006). Todo componente, módulo, plugin, template, biblioteca, idioma e pacote segue o padrão oficial de extensões do Joomla 6; o que faltar entra por extensão, override em template filho ou plugin. Código só em `extensoes/<extensão>/`; o CI recusa o resto (`ferramentas/verificar-nucleo-intocado.sh`).
4. Leia o arquivo de referência do tipo de extensão que vai mexer (tabela abaixo) e o [regras-sensiveis.md](regras-sensiveis.md) sempre.

## Arquivos de referência

| Vai mexer em | Leia |
| --- | --- |
| Componente (MVC, Clean Architecture, ACL, check-out, workflow) | [componente.md](componente.md) |
| Módulo | [modulo.md](modulo.md) |
| Plugin (eventos, auditoria, filtro, workflow) | [plugin.md](plugin.md) |
| Template filho, override de tela, layout | [template-e-override.md](template-e-override.md) |
| Tabela, SQL de instalação e atualização, consultas | [banco.md](banco.md) |
| Arquivo de idioma `.ini`, texto de interface | [idiomas.md](idiomas.md) |
| Pacote `pkg_prometheus`, manifesto, script de instalação, atualização | [pacote.md](pacote.md) |
| Qualquer coisa que toque dado, permissão ou saída para a empresa | [regras-sensiveis.md](regras-sensiveis.md) |
| Origem de cada orientação e o que foi descartado | [fontes-e-descartes.md](fontes-e-descartes.md) |

## Regras que valem para toda extensão

| Regra | Como |
| --- | --- |
| Nome e namespace (ADR 0005) | Componente `com_prometheus_<capacidade>`, namespace `Prometheus\Component\<Capacidade>`; plugin `plg_<grupo>_prometheus<função>`, `Prometheus\Plugin\<Grupo>\<Função>`; módulo `mod_prometheus_<função>`, `Prometheus\Module\<Função>`; biblioteca `lib_prometheus`, `Prometheus\Biblioteca`. No manifesto, `<namespace path="src">…</namespace>` (PSR-4); nunca o prefixo `Joomla\`, que é do núcleo. Lista das extensões na especificação do plano (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`, seção 2). |
| Dependência entre extensões (ADR 0005) | Um componente usa outro só pelo serviço público dele (`bootComponent()`), nunca pelas tabelas nem por classe interna; quem está abaixo pergunta a quem está acima pelos eventos `onPrometheusRequisitosDaTransicao` e `onPrometheusAbasDaFicha`. Conferido pelo Deptrac no CI. |
| Ponto de entrada | `services/provider.php` devolve `new class () implements ServiceProviderInterface`; nada de arquivo `mod_x.php` ou `com_x.php` legado. |
| Toda classe em `src/`, com `\defined('_JEXEC') or die;` | Arquivo PHP solto (tmpl, layout, provider) começa com essa linha. |
| API moderna | Usuário: `$this->app->getIdentity()` no controlador, `$this->getCurrentUser()` no modelo e na visão. Banco: `$this->getDatabase()` ou `DatabaseInterface` injetado; consulta com `$db->createQuery()`. Entrada: `$this->input` (`Joomla\Input\Input`). Erro: exceção, nunca `setError()` em modelo. |
| Proibido (removido, legado ou só com o plugin de compatibilidade) | `Factory::getUser()`, `Factory::getDbo()`, `Factory::getConfig()`, `Factory::getCache()`, `getQuery(true)`, `JHtml`, `JRoute`, `JText`, `JLayoutHelper` e demais apelidos `J*`, `JLoader::register`, `jimport`, `CMSObject`, `Joomla\CMS\Filesystem`, `Joomla\CMS\Input`, `$_GET` e `$_POST`. |
| Texto de interface | Sempre chave de idioma, nos três idiomas ([idiomas.md](idiomas.md)); nunca texto fixo no PHP, no XML ou no JavaScript. |
| Saída | Escape em toda saída: `$this->escape()` na visão, `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')` fora dela. URL interna com `Route::_()`. |
| CSS e JavaScript | Só pelo Web Asset Manager (`joomla.asset.json` em `media/<extensão>/`); nada de `<script>` ou `<link>` à mão. |
| Limites de código (`AGENTS.md`, seção 7) | Arquivo até 300 linhas, função até 40, complexidade até 10, até 4 parâmetros. |
| Padrão de código | PSR-12 no PHPCS, como o `ruleset.xml` do núcleo (não o pacote `joomla/coding-standards`, que é o padrão antigo) e análise estática (PHPStan); Deptrac para a regra de dependência e PHP Mess Detector para os limites; comandos na seção 8 do `AGENTS.md`. |

## Mudanças da 6.1 para a 6.2 que afetam o Prometheus

Conferidas nas notas de atualização do manual (`updates/61-62`) e no código da etiqueta 6.2.2.

- **6.2.1, serviços web:** a interface REST (API) passou a exigir a permissão `core.api` do componente, distinta de `core.manage`; rota pública só com `'public' => true`; `ApiController::delete()` confere cada registro e sobrescritas de `allowDelete()` devem aceitar `($data = [], $key = 'id')`. O Prometheus não expõe API hoje; se um dia expuser, declare `core.api` no `access.xml` e leia [regras-sensiveis.md](regras-sensiveis.md) (RN-18).
- **6.2.0, idiomas:** cadeia de queda de idioma configurável nas opções do `com_languages` (ou no `<fallback>` do `langmetadata.xml`). É o que atende a RF-I18N-003 (sem tradução, cair para PT-BR); detalhe em [idiomas.md](idiomas.md).
- **6.2.0, fábrica do MVC:** o provedor `MVCFactory` ganhou os métodos protegidos `getNamespace()`, `createMVCFactory()` e `injectServicesIntoFactory()`, que permitem estender a fábrica para injetar serviços. Na prova de conceito não foi necessária: o `boot()` da extensão recebe o contêiner com os casos de uso ([componente.md](componente.md)).
- **6.2.0, sem efeito para nós:** nova montagem dos ativos do próprio núcleo (`media_source/`) e seletor de mídia e de links no TinyMCE.
- **Desde a 6.1:** plugins podem ser carregados sob demanda com `$container->lazy()` (efetivo no PHP 8.4; no 8.3 vira a fábrica comum, sem erro).

A cada minor nova: leia `updates/<x>-<y>/` no repositório `joomla/Manual`, atualize esta seção e a linha "Alvo" no mesmo PR que testa a minor.

## Como conferir uma orientação

O contêiner na nuvem não abre `manual.joomla.org`. Use o repositório do manual e o código por etiqueta:

```bash
git clone --depth 1 https://github.com/joomla/Manual.git _scratch/manual          # versioned_docs/version-6.2 e updates/61-62
git clone --depth 1 --branch 6.2.2 --filter=blob:none --sparse \
  https://github.com/joomla/joomla-cms.git _scratch/cms && cd _scratch/cms \
  && git sparse-checkout set --no-cone /libraries/src/ /plugins/system/
```

O código da etiqueta vence o manual quando os dois divergem (há exemplos do manual com erro; ver [fontes-e-descartes.md](fontes-e-descartes.md)).

## Sinais de alerta: pare e corrija

- Vai editar arquivo dentro de `administrator/components/com_*` do núcleo, `libraries/` ou `templates/cassiopeia/` ou `atum/` originais.
- Controlador com tarefa nova sem `$this->checkToken()` e sem `authorise()`.
- `->delete(`, `Table::delete()` ou a tarefa `delete` padrão em registro de negócio.
- Gravação em registro sem conferir o check-out de quem grava.
- Visão, layout, e-mail ou documento do portal que lê HH (homem-hora), Risco de P&D (pesquisa e desenvolvimento) ou custo por natureza sem passar pelo filtro da RN-18.
- Número de regra, lista de opções ou texto escrito no código.
- `float`, `DOUBLE` ou `round()` em dinheiro.
- Classe de `Dominio/` ou `Aplicacao/` com `use Joomla\...` ou `Factory::`; regra de negócio no `save()` do modelo ou no `check()` da tabela.
- Controlador ou modelo de componente `com_prometheus_*` sem `$option` (e o da ficha sem `$view_list`), fora da classe-base da `lib_prometheus`.
- Modelo com fluxo de trabalho que deixa `workflowstage_id` nos `$batch_commands`.
- Script de instalação que lança exceção ou aborta no `postflight`.
- Teste novo no Git antes da verificação humana (`AGENTS.md`, seção 9).
