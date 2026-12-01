# Plugin

Onde entram as regras transversais: auditoria com antes e depois, proteção dos grupos, regras das transições do workflow, tarefas do agendador e o que mais a especificação pedir. A regra em si fica numa classe de `Dominio` ou `Aplicacao` do componente dono; o plugin só escuta o evento e a chama ([componente.md](componente.md)).

## Estrutura

```
plg_<grupo>_<elemento>/
├── <elemento>.xml                     manifesto
├── services/provider.php
├── src/Extension/<Elemento>.php       classe principal
└── language/{pt-BR,en-US,es-ES}/plg_<grupo>_<elemento>.ini e .sys.ini
```

Grupos que o Prometheus deve usar: `system`, `content`, `user`, `workflow`, `task` (agendador), `console` (linha de comando), `actionlog` só se o plano pedir. Não crie plugin no grupo `behaviour`: o núcleo avisa que o grupo pode ser removido.

## Manifesto

```xml
<?xml version="1.0" encoding="UTF-8"?>
<extension type="plugin" group="content" method="upgrade">
    <name>PLG_CONTENT_PROMETHEUSAUDITORIA</name>
    <author>ISI SVP</author>
    <version>0.1.0</version>
    <description>PLG_CONTENT_PROMETHEUSAUDITORIA_XML_DESCRIPTION</description>
    <namespace path="src">Prometheus\Plugin\Content\Auditoria</namespace>
    <files>
        <folder plugin="prometheusauditoria">services</folder>
        <folder>src</folder>
        <folder>language</folder>
    </files>
</extension>
```

- O atributo `plugin` vai na pasta `services` e dá o nome do elemento (coluna `element` em `#__extensions`).
- Rótulo e descrição em chave de idioma, nunca texto livre (o exemplo da comunidade com `label="Enable plugin"` foi descartado).
- O manifesto não tem `<targetPlatform>`: isso é do arquivo do servidor de atualização ([pacote.md](pacote.md)).

## provider.php

Molde do núcleo na 6.2.2 (por exemplo `plugins/system/actionlogs`):

```php
<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Plugin\Content\Auditoria\Extension\Auditoria;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(Auditoria::class, function (Container $container) {
                $plugin = new Auditoria((array) PluginHelper::getPlugin('content', 'prometheusauditoria'));
                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            })
        );
    }
};
```

- Construtor recebe só a configuração. Passar o despachante de eventos como primeiro argumento está obsoleto e deixa de funcionar no Joomla 7.
- A aplicação entra por `setApplication()` e se lê com `$this->getApplication()`; nada de propriedade `$app`, `Factory::getApplication()` dentro do plugin ou `Factory::getConfig()`.

## Classe principal

```php
<?php
namespace Prometheus\Plugin\Content\Auditoria\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

final class Auditoria extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentBeforeSave' => 'antesDeGravar',
            'onContentAfterSave'  => 'depoisDeGravar',
        ];
    }

    public function antesDeGravar(BeforeSaveEvent $event): void
    {
        if (!str_starts_with($event->getContext(), 'com_prometheus')) {
            return;
        }
        // lê o estado anterior pelo id de $event->getItem() e o guarda para depoisDeGravar
    }

    public function depoisDeGravar(AfterSaveEvent $event): void
    {
        // grava antes e depois pela porta de auditoria do componente
    }
}
```

- Sempre `SubscriberInterface` e eventos tipados (`Joomla\CMS\Event\...`). O método do evento recebe o objeto do evento; os dados vêm dos getters (`getContext()`, `getItem()`, `getIsNew()`, `getData()`), não de `getArgument('0')`.
- Filtre pelo contexto logo no começo: evento de conteúdo dispara para todo componente do site.
- Para recusar uma gravação em `onContentBeforeSave`: `$event->addResult(false)` (o `AdminModel` cancela quando algum resultado é `false`), com a mensagem em chave de idioma.
- Os nomes dos eventos e as classes ficam em `libraries/src/Event/CoreEventAware.php`. Atenção: `AfterInitialiseEvent` está em `Joomla\CMS\Event\Application\`, não em `Event\System\` (erro da skill da comunidade).
- Prioridade: `['metodo', \Joomla\Event\Priority::HIGH]`. Número maior roda antes. Use só com motivo escrito, porque passa por cima da ordem dos plugins que o Administrador define.
- Escute só os eventos de que precisa; `onAfterRender` e `onBeforeRender` rodam em toda página.
- O plugin carrega também na linha de comando (`cli/joomla.php`) e no agendador: lá não há documento, identidade nem `getDocument()`. Confira `$this->getApplication()->isClient('administrator')` ou `'site'` antes de usar algo da web.
- `Log::add()` numa categoria não registrada é descartado em silêncio: registre a categoria com `Log::addLogger()` antes.

## Plugins previstos no Prometheus

| Plugin | Evento | Regra |
| --- | --- | --- |
| Auditoria | `onContentBeforeSave`, `onContentAfterSave`, `onTableAfterCheckin`, `onAfterCheckin` e as tarefas próprias | [regras-sensiveis.md](regras-sensiveis.md), auditoria e bloqueio |
| Proteção dos grupos | `onUserBeforeDeleteGroup` | Administrador, Coordenação e Empresa / Parceiro convidado não se excluem (ADR 0004) |
| Regras das transições | `onWorkflowBeforeTransition` (recusa com `$event->setStopTransition(true)`) e `onWorkflowAfterTransition` (histórico) | RN-71 a RN-73, depois da prova de conceito |
| Tarefas | grupo `task`, no agendador (`com_scheduler`) | alertas e prazos (RN-23, 45, 50, 59, 70, 75), expiração do bloqueio |

A divisão final em extensões sai do plano da migração; esta tabela é a lista do mapeamento, não uma decisão nova.

## Tarefa do agendador

- Plugin do grupo `task` com `TaskPluginTrait`, declarando as rotinas em `TASKS_MAP` e o formulário de parâmetros. Cada rotina tem um `langConstPrefix` (por exemplo `PLG_TASK_SESSIONGC`), ao qual o agendador acrescenta `_TITLE` e `_DESC` para achar as chaves de idioma; copie o padrão de um plugin de `plugins/task/` da etiqueta, como `sessiongc`.
- Rotina sem identidade de usuário: quem age é o sistema, e a auditoria registra isso.
