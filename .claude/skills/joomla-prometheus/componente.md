# Componente

O grosso do Prometheus. Os internos trabalham na administração (template Atum); o site serve só ao portal da empresa (ADR 0004). Leia também [regras-sensiveis.md](regras-sensiveis.md).

## Estrutura

```
com_<nome>/
├── <nome>.xml                     manifesto (ver pacote.md)
├── script.php                     script de instalação, se precisar de semente
├── administrator/
│   ├── access.xml                 ações da lista de controle de acesso (ACL)
│   ├── config.xml                 opções e aba de permissões
│   ├── forms/                     formulários XML (edição e filtros)
│   ├── language/{pt-BR,en-US,es-ES}/
│   ├── services/provider.php
│   ├── sql/install.mysql.utf8.sql e sql/updates/mysql/<versão>.sql
│   ├── tmpl/<visão>/default.php e edit.php
│   └── src/
│       ├── Dominio/               entidades, valores, regras: PHP puro
│       ├── Aplicacao/             casos de uso e Porta/ (interfaces): PHP puro
│       ├── Infraestrutura/        adaptadores das portas (banco, relógio, auditoria)
│       ├── Extension/  Controller/  Model/  View/  Table/  Field/  Service/
├── site/                          só se o componente aparece no portal
│   └── src/ tmpl/ language/
└── media/                         joomla.asset.json, css/, js/
```

Os nomes `Dominio`, `Aplicacao`, `Porta` e `Infraestrutura` são a proposta desta skill; o plano da migração confirma ou troca, e esta tabela muda junto.

## Clean Architecture dentro do componente (ADR 0004, decisão 7)

| Camada | Pode usar | Não pode usar |
| --- | --- | --- |
| `Dominio` | PHP puro, outras classes do domínio | qualquer `Joomla\...`, `Factory`, banco, sessão, `Text` |
| `Aplicacao` (casos de uso e portas) | `Dominio`, as próprias portas | qualquer `Joomla\...` |
| `Infraestrutura` (adaptadores) | portas, `Dominio`, API do Joomla (`DatabaseInterface`, `Table`, `MailTemplate`) | `Controller`, `View` |
| MVC do Joomla (`Controller`, `Model`, `View`, `Table`) | casos de uso, `Infraestrutura`, API do Joomla | regra de negócio própria |

- Regra de negócio (RN), cálculo e validação de transição vivem em `Dominio` ou `Aplicacao`. O controlador e o modelo só traduzem a requisição, chamam o caso de uso e devolvem a resposta.
- O caso de uso recebe um objeto de comando com os dados já filtrados e o identificador de quem age (inteiro), nunca o objeto `User` do Joomla.
- Mensagens de erro do domínio são códigos (por exemplo `PROSPECCAO_SEM_RESPONSAVEL`); a camada MVC os traduz em chave de idioma.
- Verificação provisória da regra de dependência, até o plano escolher a ferramenta do CI:

```bash
grep -rnE 'Joomla\\|Factory::' administrator/src/Dominio administrator/src/Aplicacao && echo "VIOLAÇÃO" || echo "ok"
```

### Como o MVC chega ao caso de uso

O `provider.php` registra portas, adaptadores e casos de uso no contêiner de injeção de dependência (DI) do componente. A classe `Extension` recebe esse contêiner em `boot()` (o Joomla a chama logo depois de criar a extensão, com o contêiner filho onde o provider registrou os serviços) e expõe só o que o MVC precisa. Padrão proposto; a prova de conceito do plano confirma ou troca pela extensão da `MVCFactory` (6.2).

```php
<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Component\Exemplo\Administrator\Aplicacao\InativarRegistro;
use Prometheus\Component\Exemplo\Administrator\Extension\ExemploComponent;
use Prometheus\Component\Exemplo\Administrator\Infraestrutura\RepositorioDeRegistrosJoomla;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Exemplo'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Exemplo'));

        $container->share(
            InativarRegistro::class,
            fn (Container $c) => new InativarRegistro(new RepositorioDeRegistrosJoomla($c->get(DatabaseInterface::class)))
        );

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new ExemploComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setRegistry($c->get(Registry::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
```

```php
<?php
namespace Prometheus\Component\Exemplo\Administrator\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Prometheus\Component\Exemplo\Administrator\Aplicacao\InativarRegistro;
use Psr\Container\ContainerInterface;

class ExemploComponent extends MVCComponent implements BootableExtensionInterface
{
    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;
    }

    public function inativarRegistro(): InativarRegistro
    {
        return $this->container->get(InativarRegistro::class);
    }
}
```

No controlador: `$this->app->bootComponent('com_exemplo')->inativarRegistro()->executar($comando)`.

## Controlador: ACL e token em toda ação

O despachante da administração já nega quem não tem `core.manage` no componente. Isso não basta: **toda tarefa que lê dado restrito ou grava confere a ação específica** (`AGENTS.md`, seção 12). Esconder botão não é controle.

- `FormController` (um registro) já confere `core.create` em `allowAdd()` e `core.edit` em `allowEdit()`. Sobrescreva `allowEdit()` quando houver `core.edit.own` ou regra por registro.
- `AdminController` (lista) confere o token nas tarefas padrão e delega a permissão ao `AdminModel` (`canEditState()`, `canDelete()`). Sobrescreva `canDelete()` para negar ([regras-sensiveis.md](regras-sensiveis.md), inativação).
- Tarefa nova escrita por nós segue este molde:

```php
public function inativar(): void
{
    $this->checkToken();

    $id = $this->input->getInt('id');

    if (!$this->app->getIdentity()->authorise('prometheus.inativar', $this->option . '.registro.' . $id)) {
        throw new \Joomla\CMS\Access\Exception\NotAllowed($this->app->getLanguage()->_('JERROR_ALERTNOAUTHOR'), 403);
    }

    $motivo = $this->input->getString('motivo');
    $this->app->bootComponent($this->option)->inativarRegistro()
        ->executar(new ComandoInativar($id, $motivo, (int) $this->app->getIdentity()->id));

    $this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=' . $this->option . '&view=registros', false));
}
```

- Requisição de AJAX (resposta JSON) também confere token (`$this->checkToken('get')` ou `'post'`) e permissão.
- Ações próprias (`prometheus.inativar` acima é exemplo) são declaradas no `access.xml`, com rótulo em chave de idioma. A lista real de ações sai da especificação de cada capacidade; não invente ação.

```xml
<access component="com_exemplo">
    <section name="component">
        <action name="core.admin" title="JACTION_ADMIN" />
        <action name="core.manage" title="JACTION_MANAGE" />
        <action name="core.create" title="JACTION_CREATE" />
        <action name="core.edit" title="JACTION_EDIT" />
        <action name="core.edit.own" title="JACTION_EDITOWN" />
        <action name="core.edit.state" title="JACTION_EDITSTATE" />
        <action name="prometheus.inativar" title="COM_EXEMPLO_ACAO_INATIVAR" />
    </section>
</access>
```

Sem `core.delete` na lista para registro de negócio: a exclusão definitiva é uma ação própria, concedida só ao Administrador ([regras-sensiveis.md](regras-sensiveis.md)). Declare `core.api` só se o componente expuser serviços web (6.2.1).

## Lista e edição

- Link da lista para a edição usa `task=<entidade>.edit&id=N`, nunca `view=<entidade>&layout=edit`: só a tarefa faz o check-out ([regras-sensiveis.md](regras-sensiveis.md), bloqueio).
- Na lista, registro bloqueado por outro mostra `HTMLHelper::_('jgrid.checkedout', ...)` com o nome de quem edita (junte `#__users` pelo `checked_out`) e não vira link.
- `ListModel`: filtros declarados em `forms/filter_<lista>.xml`, ordenação permitida em `filter_fields` no construtor, `getStoreId()` incluindo cada filtro novo.
- Formulário de edição carrega o ativo `form.validate` e grava com o token (`HTMLHelper::_('form.token')`).
- Barra de ferramentas pela API do documento (`$this->getDocument()->getToolbar()`), cada botão condicionado à mesma permissão que o controlador confere.

## Modelo e tabela

- `AdminModel` para um registro, `ListModel` para lista. Ciclo de gravação: `save()` → `prepareTable()` → `Table::bind()` → `check()` → `store()`. Regra de negócio não fica em `check()`: fica no caso de uso; `check()` só garante integridade técnica.
- `getItem()` devolve `stdClass` no Joomla 6: acesse propriedade direto (`$item->titulo`), sem `->get()`.
- O modelo dispara `onContentBeforeSave` e `onContentAfterSave` com o contexto `com_<nome>.<entidade>`; a auditoria com antes e depois é um plugin que escuta esses eventos ([plugin.md](plugin.md)).

## Status pelo workflow nativo (ADR 0004, decisão 3)

- O componente implementa `WorkflowServiceInterface` na classe `Extension` para usar o `com_workflow`. O status só muda por transição; nunca grave a coluna de estágio direto.
- As regras das transições (RN-71 a RN-73) ficam num plugin do grupo `workflow` que escuta `onWorkflowBeforeTransition` e recusa com `$event->setStopTransition(true)`; o histórico das transições é tabela nossa ([plugin.md](plugin.md)).
- O workflow nativo é ligado por categoria e tem manual incompleto: nada disso se implementa antes da prova de conceito prevista no plano.

## Site (portal)

- Só o que a empresa convidada vê. Toda visão do site lê os dados pelo filtro da RN-18 ([regras-sensiveis.md](regras-sensiveis.md)).
- Nível de acesso e grupo do convidado são nativos; a visão confere o vínculo do usuário com a prospecção e a data limite em toda requisição.
- Roteador de URL amigável (SEF) só se o plano pedir; se pedir, são três partes (classe do roteador, `RouterServiceInterface` na `Extension` e `RouterFactory` no provider).
