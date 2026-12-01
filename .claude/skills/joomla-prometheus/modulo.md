# Módulo

Bloco de tela numa posição do template: painéis e alertas da administração, blocos do portal. Não grava dado; lê pelo caso de uso ou pelo modelo do componente dono, com a mesma ACL. Fonte: tutorial de módulo do manual 6.2 (passos 8 e 10) e `libraries/src/Extension/Module.php`.

## Estrutura

```
mod_<nome>/
├── mod_<nome>.xml
├── services/provider.php
├── src/Dispatcher/Dispatcher.php
├── src/Helper/<Nome>Helper.php        só se houver lógica de leitura
├── tmpl/default.php
└── language/{pt-BR,en-US,es-ES}/mod_<nome>.ini e .sys.ini
```

Módulo da administração tem `client="administrator"` no manifesto e o namespace termina em `\Administrator\`; do site, `client="site"` e `\Site\`. Não há arquivo `mod_<nome>.php`: o ponto de entrada é o provider.

## Manifesto

```xml
<?xml version="1.0" encoding="UTF-8"?>
<extension type="module" client="administrator" method="upgrade">
    <name>MOD_PROMETHEUS_ALERTAS</name>
    <author>ISI SVP</author>
    <version>0.1.0</version>
    <description>MOD_PROMETHEUS_ALERTAS_XML_DESCRIPTION</description>
    <namespace path="src">Prometheus\Module\Alertas</namespace>
    <files>
        <folder module="mod_prometheus_alertas">services</folder>
        <folder>src</folder>
        <folder>tmpl</folder>
        <folder>language</folder>
    </files>
    <config>
        <fields name="params">
            <fieldset name="advanced">
                <field name="layout" type="modulelayout" label="JFIELD_ALT_LAYOUT_LABEL" class="form-select" />
            </fieldset>
        </fields>
    </config>
</extension>
```

## provider.php

```php
<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\Prometheus\\Module\\Alertas'));
        $container->registerServiceProvider(new HelperFactory('\\Prometheus\\Module\\Alertas\\Administrator\\Helper'));
        $container->registerServiceProvider(new Module());
    }
};
```

Os nomes `ModuleDispatcherFactory` e `HelperFactory` existem como provedor de serviço e como fábrica: confira o `use`.

## Despachante

```php
<?php
namespace Prometheus\Module\Alertas\Administrator\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();
        $data['alertas'] = $this->getHelperFactory()
            ->getHelper('AlertasHelper')
            ->alertasDe($this->getApplication()->getIdentity());

        return $data;
    }
}
```

- Não sobrescreva o construtor do despachante: ele recebe módulo, aplicação e entrada do núcleo. O auxiliar entra pela `HelperFactory`.
- O auxiliar recebe o banco com `DatabaseAwareInterface` e `DatabaseAwareTrait` (a fábrica injeta) e lê com `createQuery()` e parâmetros vinculados ([banco.md](banco.md)).
- O auxiliar confere a ACL de quem vê: módulo visível não é permissão.

## tmpl/default.php

```php
<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array $alertas  vem de getLayoutData() */
if (!$alertas) {
    echo '<p>' . Text::_('MOD_PROMETHEUS_ALERTAS_NENHUM') . '</p>';

    return;
}
?>
<ul class="list-unstyled">
    <?php foreach ($alertas as $alerta) : ?>
        <li><?php echo htmlspecialchars($alerta->titulo, ENT_QUOTES, 'UTF-8'); ?></li>
    <?php endforeach; ?>
</ul>
```

- O layout recebe as chaves de `getLayoutData()` como variáveis (`$module`, `$params`, `$app` e as nossas). Não existe `$displayData` nem `$this->params` no layout de módulo.
- Escape em toda saída; texto só por chave de idioma.
- No site, o módulo que mostra dado de prospecção passa pelo filtro da RN-18 ([regras-sensiveis.md](regras-sensiveis.md)).
- Cache do módulo só para dado sem ACL por usuário; painel com dado por perfil fica sem cache.
