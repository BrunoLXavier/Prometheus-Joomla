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

Os nomes `Dominio`, `Aplicacao`, `Porta` e `Infraestrutura` são os da especificação do plano (seção 3), usados na prova de conceito. Classes de `Dominio/`, `Aplicacao/` e `Porta/` não levam a guarda `_JEXEC`: são PHP puro, carregadas por autoload, e o PHPUnit sem Joomla (ADR 0007) as carrega sem definir a constante.

## Clean Architecture dentro do componente (ADR 0004, decisão 7, e ADR 0012)

| Camada | Pode usar | Não pode usar |
| --- | --- | --- |
| `Dominio` | PHP puro, outras classes do domínio | qualquer `Joomla\...`, `Factory`, banco, sessão, `Text` |
| `Aplicacao` (casos de uso e portas) | `Dominio`, as próprias portas | qualquer `Joomla\...` |
| `Infraestrutura` (adaptadores) | portas, `Dominio`, API do Joomla (`DatabaseInterface`, `Table`, `MailTemplate`) | `Controller`, `View` |
| `Controller` | casos de uso, `Infraestrutura`, API do Joomla | regra de negócio própria |
| `Model`, `View`, `Table` | `Infraestrutura`, API do Joomla | `Dominio`, `Aplicacao`, regra de negócio própria |

- Regra de negócio (RN), cálculo e validação de transição vivem em `Dominio` ou `Aplicacao`, e o controlador os alcança só pelo caso de uso.
- **CRUD simples fica no ciclo nativo** (ADR 0012): criar, editar e gravar campos sem regra de negócio segue `AdminModel → Table`, sem caso de uso. O bloqueio de edição é exigido pelo `PosseDaFicha` do `ControladorDeFicha` (abaixo). Se a gravação tem regra (por exemplo, um campo só muda em certo status), a regra vai para um caso de uso, chamado pelo controlador; não a escreva no `save()` do modelo nem no `check()` da tabela.
- `Model/` e `Table/` não dependem de `Dominio/` nem de `Aplicacao/`: o Deptrac recusa.
- O caso de uso recebe um objeto de comando com os dados já filtrados e o identificador de quem age (inteiro), nunca o objeto `User` do Joomla.
- Mensagens de erro do domínio são códigos (por exemplo `PROSPECCAO_SEM_RESPONSAVEL`); a camada MVC os traduz em chave de idioma.
- Verificação rápida da regra de dependência, até o Deptrac entrar no CI (tarefa 1.1):

```bash
grep -rnE 'Joomla\\|Factory::' administrator/src/Dominio administrator/src/Aplicacao && echo "VIOLAÇÃO" || echo "ok"
```

### Como o MVC chega ao caso de uso

O `provider.php` registra portas, adaptadores e casos de uso no contêiner de injeção de dependência (DI) do componente. A classe `Extension` recebe esse contêiner em `boot()` (o Joomla a chama logo depois de criar a extensão, com o contêiner filho onde o provider registrou os serviços) e expõe só o que o MVC precisa. Conferido na prova de conceito; a extensão da `MVCFactory` (6.2) não foi necessária. Todo componente registra o `MVCFactory`, mesmo sem telas: o despachante do núcleo o pede, e sem ele o `bootComponent()` falha.

```php
<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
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
    public const OPCAO = 'com_prometheus_exemplo';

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

- `MVCComponent` não tem `setRegistry()` (vem do `HTMLRegistryAwareTrait`, que ele não usa): chamá-lo é erro fatal.
- No controlador: `$this->app->bootComponent($this->option)->inativarRegistro()->executar($comando)`.

### Opção e lista: `$option` e `$view_list`

O MVC do núcleo deduz a opção do namespace (`Prometheus\Component\Exemplo` vira `com_exemplo`, sem o prefixo `prometheus_`) e o plural da lista pelo inflector inglês (`item` não vira `itens`). Sem declarar, o `FormController` redireciona para `option=com_exemplo` (404). Todo controlador e modelo herda da classe-base da `lib_prometheus` (`Prometheus\Biblioteca\Joomla\Mvc`, ADR 0012), que fixa as duas no construtor a partir de constantes da subclasse; constante faltando lança `LogicException`:

```php
class RegistroController extends ControladorDeFicha        // ou ControladorDeLista (AdminController)
{
    protected const string OPCAO = ExemploComponent::OPCAO;
    protected const string LISTA = 'registros';           // a lista para onde a ficha volta
}

class RegistroModel extends ModeloDeFicha                   // ou ModeloDeLista (ListModel): só OPCAO
{
    protected const string OPCAO = ExemploComponent::OPCAO;
}
```

O `DisplayController` (`BaseController`) não tem base: declara `protected $option` ele mesmo.

## Controlador: ACL e token em toda ação

O despachante da administração já nega quem não tem `core.manage` no componente. Isso não basta: **toda tarefa que lê dado restrito ou grava confere a ação específica** (`AGENTS.md`, seção 12). Esconder botão não é controle.

- `FormController` (um registro) já confere `core.create` em `allowAdd()` e `core.edit` em `allowEdit()`. Sobrescreva `allowEdit()` quando houver `core.edit.own` ou regra por registro.
- `AdminController` (lista) confere o token nas tarefas padrão e delega a permissão ao `AdminModel` (`canEditState()`, `canDelete()`). Sobrescreva `canDelete()` para negar ([regras-sensiveis.md](regras-sensiveis.md), inativação).
- Inativar, reativar e excluir definitivamente já vêm do `ControladorDeLista` (trait `TarefasComMotivo`): a subclasse declara `CONTEXTO`, a classe `Extension` implementa `CasosDeUsoComuns` (o `provider.php` monta `Inativar`, `Reativar` e `ExcluirDefinitivamente` com `RepositorioInativavelJoomla`, `BloqueioJoomla`, `AuditoriaJoomla`, `TransacaoJoomla` e o `VerificadorDeDependencias` do componente), a visão da lista chama `DialogoDeMotivo::botoes($barra, OPCAO, lista, $situacaoDoFiltro)` (Inativar na lista de ativos, Reativar na de inativos; Excluir definitivamente só para quem a `PermissaoComMotivo` libera: ação concedida e perfil Administrador pela `PerfilAdministrador` do `com_prometheus_configuracao`) e a tela imprime `DialogoDeMotivo::html()` dentro do `adminForm`, com `data-prometheus-nome` em cada linha. Molde em `extensoes/com_prometheus_poc/`.
- Outra tarefa nova escrita por nós segue este molde:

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
<access component="com_prometheus_exemplo">
    <section name="component">
        <action name="core.admin" title="JACTION_ADMIN" />
        <action name="core.manage" title="JACTION_MANAGE" />
        <action name="core.create" title="JACTION_CREATE" />
        <action name="core.edit" title="JACTION_EDIT" />
        <action name="core.edit.own" title="JACTION_EDITOWN" />
        <action name="core.edit.state" title="JACTION_EDITSTATE" />
        <action name="prometheus.inativar" title="COM_PROMETHEUS_EXEMPLO_ACAO_INATIVAR" />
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

### Exigir o bloqueio ao gravar

O núcleo não confere, ao salvar, se o `checked_out` é de quem grava. No Prometheus isso já vem do `ControladorDeFicha` (trait `PosseDaFicha` da `lib_prometheus`, tarefa 1.8); não reescreva no controlador:

- **Abrir** (`attemptCheckout`): se outra pessoa tem a posse, a ficha abre só para leitura (o `plg_system_prometheusbloqueio` põe a faixa "Em edição por…", "Tentar de novo" e os campos `readonly`), sem a recusa do núcleo, e sem o `.data` digitado antes noutra ficha do mesmo contexto. Posse vencida de outra pessoa é encerrada e auditada no check-out (`ModeloDeFicha::checkout()`).
- **Fechar** (`attemptCheckin`): não devolve a posse de outra pessoa.
- **Gravar** (`save()` → `retomarPosse($id)`): só segue com a posse viva de quem grava, o mesmo critério do `BloqueioJoomla::exigir()` dos casos de uso (posse dele e não vencida por `bloqueio.expira_minutos`). Sem ela, refaz o check-out se a coluna `modified` ainda é a que a sessão guardou quando a ficha abriu; senão recusa com "Em edição por <nome> desde <hora>" ou "Outra pessoa alterou…", os valores atuais (`RecusaSemPosse`) e o digitado de volta na ficha. Tabela sem `modified` só grava com a posse viva.
- **Ação própria do controlador que grava** (por exemplo, `cancelarVigencia()` das Regras): chame `if (!$this->retomarPosse($id)) { return false; }` antes do caso de uso, para os dois caminhos (CRUD nativo e caso de uso) concordarem. O `allowSave()` das fichas (Configuração, Regras) continua conferindo `checked_out` de quem grava, como última barreira depois do `retomarPosse()`.
- **Contrato do bloqueio:** `BloqueioJoomla::de()` mostra a posse como está no banco; `exigir()` recusa a de outra pessoa e a própria vencida; `prazo()` lê o parâmetro (sem as Regras, nada vence). A liberação (`LiberacaoDoBloqueioJoomla`) recebe a posse lida e só solta se ela não mudou (mesma pessoa, mesmo `checked_out_time`, nenhum sinal mais novo).

## Modelo e tabela

- `AdminModel` para um registro, `ListModel` para lista. Ciclo de gravação: `save()` → `prepareTable()` → `Table::bind()` → `check()` → `store()`. Regra de negócio não fica em `check()` nem no `save()`: fica no caso de uso; `check()` só garante integridade técnica.
- Campo que aparece ou some conforme o registro se decide no `getForm()`, não no `preprocessForm()`: ao gravar, o `FormController` chama `getForm($data, false)` e o `preprocessForm()` recebe dados vazios, e o campo some da validação sem erro. No `getForm()`, o id vem em `$data` ao gravar e no formulário preenchido ao exibir: `$data['id'] ?? $form->getValue('id')`.
- `Table` que usa `$this->getCurrentUser()` (por exemplo, para `created_by` e `modified_by` no `store()`) implementa `Joomla\CMS\User\CurrentUserInterface` e usa `CurrentUserTrait`; sem a interface, a fábrica não injeta o usuário. Tabela com `checked_out` aceitando `NULL` liga `$this->_supportNullValue = true` no construtor, antes do `parent::__construct()`.
- `getItem()` devolve `stdClass` no Joomla 6: acesse propriedade direto (`$item->titulo`), sem `->get()`.
- O modelo dispara `onContentBeforeSave` e `onContentAfterSave` com o contexto `com_<nome>.<entidade>`; a auditoria com antes e depois é um plugin que escuta esses eventos ([plugin.md](plugin.md)).

## Status pelo workflow nativo (ADR 0004, decisão 3; ADR 0012)

O status só muda por transição; nunca grave a coluna de estágio direto. As regras das transições (RN-71 a RN-73) ficam no `plg_workflow_prometheus`, que escuta `onWorkflowBeforeTransition` e recusa com `$event->setStopTransition(true)`; o histórico é tabela nossa ([plugin.md](plugin.md)). Molde conferido na prova de conceito (`extensoes/com_prometheus_poc/`):

**Extensão.** Implementa `WorkflowServiceInterface` com `WorkflowServiceTrait` (cobre `supportFunctionality`, `getModelName`, `isWorkflowActive` e `getConditions`) e escreve os outros quatro: `getWorkflowContexts()` (contexto → rótulo), `getCategoryWorkflowContext()` (o contexto, já que não há categoria), `getWorkflowTableBySection()` (a tabela da entidade) e `filterTransitions()` (só as que saem do estágio atual ou de qualquer um, `from_stage_id` -1). `protected $supportedFunctionality = []` deixa de fora os plugins de publicação e destaque: o status é só o estágio. O `boot()` carrega o `.sys.ini` do componente, onde ficam os títulos do fluxo, dos estágios e das transições. O fluxo só fica ativo com o parâmetro `workflow_enabled` ligado, que o script do pacote grava ([pacote.md](pacote.md)).

**Modelo: fluxo sem categoria.** O fluxo do núcleo supõe `catid` e o `com_content`. O modelo da ficha `implements WorkflowModelInterface`, usa o trait `Prometheus\Biblioteca\Joomla\Fluxo\FluxoSemCategoria` (ADR 0012) e chama `$this->setUpWorkflow(<contexto>)` no construtor; o trait faz o que segue (não reescreva no modelo):

- usa o `WorkflowBehaviorTrait` do núcleo.
- `getStageForNewItem()` devolve `$this->workflow->getDefaultStageByCategory(0)` (fluxo padrão do contexto); a do núcleo exige `catid` e, sem ele, a associação nasce quebrada.
- `save()` tira `transition` dos dados, chama `$this->workflowBeforeSave()`, depois `parent::save()` e, se deu certo, `$this->workflowAfterSave($data)`: o `AdminModel::save()` não chama o fluxo sozinho.
- `preprocessForm()` chama `$this->workflowPreprocessForm($form, $data)`; o campo `transition` vira o `TransicaoField` da biblioteca, com o rótulo `LIB_PROMETHEUS_FLUXO_STATUS` e o grupo `LIB_PROMETHEUS_FLUXO_EXECUTAR_TRANSICAO` no lugar das chaves do `com_content`; `executeTransition()` roda pela `TransicaoComHistorico` (transação com o histórico de status, [plugin.md](plugin.md)) e avisa com `LIB_PROMETHEUS_FLUXO_ERRO_TRANSICAO` só se a regra das transições não disse por que recusou. O adaptador do caso de uso que muda o status chama `TransicaoComHistorico::executar()`, nunca o `Workflow::executeTransition()` direto: fora dela, o `plg_workflow_prometheus` recusa.
- **Lote fechado:** `enableWorkflowBatch()` vazio deixa `workflowstage_id` fora dos `$batch_commands`. O `batchWorkflowStage()` do núcleo muda o estágio sem disparar `onWorkflowBeforeTransition` e furaria as regras.

Fica no modelo: item novo não mostra o campo `transition` (decidido no `getForm()`, acima) e entra no estágio inicial.

**Controlador da ficha: transição depois de gravar, sob o bloqueio.** O `FormController::save()` faz o check-in logo depois de gravar, e o caso de uso da transição exige o bloqueio de quem age. O ponto certo é a sobrescrita de `attemptCheckin()`:

```php
protected function preSaveHook(BaseDatabaseModel $model, array $validData = []): array
{
    $this->transicaoPendente = (int) ($validData['transition'] ?? 0);
    unset($validData['transition']);

    return $validData;
}

protected function attemptCheckin(BaseDatabaseModel $model, $recordId, $urlVar): bool
{
    // Roda só se a gravação deu certo (senão o núcleo não chama attemptCheckin) e antes do check-in.
    if ($this->transicaoPendente !== 0) {
        $this->mudarSituacao((int) $recordId, $this->transicaoPendente);   // chama o caso de uso; guarda a recusa
        $this->transicaoPendente = 0;
    }

    return parent::attemptCheckin($model, $recordId, $urlVar);
}
```

- Se o caso de uso recusa, o `postSaveHook()` mostra a recusa (`enqueueMessage(..., 'error')`), bloqueia de novo o registro para quem age (`holdEditId()` e `$model->checkout($id)`) e volta à ficha. A gravação fica: não há transação comum entre gravar e transitar.
- O controlador traduz o código de recusa do domínio por um mapa explícito para a chave de idioma (`private const MENSAGENS`), sem concatenar.
- A tarefa `batch` da ficha é recusada com 403 limpo (o núcleo dá 500) pelo próprio `ControladorDeFicha` da biblioteca, que lança `NotAllowed` com `JERROR_ALERTNOAUTHOR`: não sobrescreva `batch()` na ficha. O controlador da lista recusa toda tarefa que o componente não usa (na prova, o `execute()` só aceita `checkin`).

## Site (portal)

- Só o que a empresa convidada vê. Toda visão do site lê os dados pelo filtro da RN-18 ([regras-sensiveis.md](regras-sensiveis.md)).
- Nível de acesso e grupo do convidado são nativos; a visão confere o vínculo do usuário com a prospecção e a data limite em toda requisição.
- Página pública sem login (a confirmação do pedido de privacidade, `com_prometheus_contatos`, tarefa 3.43): despachante do site que só deixa passar a visão e a tarefa dela (404 no resto), formulário com `form.token` e `checkToken()`, a mesma mensagem para toda recusa, limite de tentativas por IP e por e-mail gravado antes da conferência, nada do que se digitou na URL nem no log, e o caso de uso e a conferência em `Dominio/` e `Aplicacao/`, chamados pelo serviço do componente (`casos()`).
- Roteador de URL amigável (SEF) só se o plano pedir; se pedir, são três partes (classe do roteador, `RouterServiceInterface` na `Extension` e `RouterFactory` no provider).
