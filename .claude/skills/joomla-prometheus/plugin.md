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
- Plugin de usuário (`user`) e de conteúdo só são carregados pelo núcleo em certos caminhos (entrada, saída, `User::save()`, o modelo que os importa). O que precisa ouvir em toda requisição (sessão, gravação da ACL pelo AJAX das permissões, lote de usuários) é carregado pelo `plg_system_prometheusficha` no `onAfterInitialise` (`Ficha::CARREGADOS`), e escuta de `onAfterRoute` em diante.
- `onTableBeforeStore` e `onUserBeforeSave` não aceitam recusa pelo resultado: a recusa é uma exceção com a mensagem em chave de idioma, que chega a quem gravou (`User::save()`, `AdminModel::save()`, o AJAX das permissões). O botão Salvar das Opções do `com_config` perde a mensagem (`Text::_` com dois argumentos no `ComponentController::save()` da 6.2.2): ali ponha o motivo também na fila; a tarefa na entrada já é `apply`/`save`.
- O plugin carrega também na linha de comando (`cli/joomla.php`) e no agendador: lá não há documento, identidade nem `getDocument()`. Confira `$this->getApplication()->isClient('administrator')` ou `'site'` antes de usar algo da web.
- `Log::add()` numa categoria não registrada é descartado em silêncio: registre a categoria com `Log::addLogger()` antes.
- `CMSPlugin` com `SubscriberInterface` não recebe o despachante (o `PluginHelper` só o entrega no caminho legado). Para disparar um evento de dentro do plugin, use `$this->getApplication()->getDispatcher()`, como o `Workflow` do núcleo.
- Erro de compilação num plugin de sistema derruba a administração **e a linha de comando do Joomla** (o `extension:install` também carrega os plugins de sistema); só se conserta trocando o arquivo no disco. O CI roda `php -l` antes do build. Armadilha vista na prova: redeclarar numa classe de evento uma propriedade que o trait já declara (`$preventSetArgumentResult`) é erro de compilação.

## Plugins previstos no Prometheus

| Plugin | Evento | Regra |
| --- | --- | --- |
| Auditoria | `onContentBeforeSave`, `onContentAfterSave`, `onTableAfterCheckin`, `onAfterCheckin` e as tarefas próprias | [regras-sensiveis.md](regras-sensiveis.md), auditoria e bloqueio |
| Grupos (`plg_user_prometheusgrupos`) | `onUserBeforeDeleteGroup` (recusa com `addResult(false)` e a mensagem na fila; senão lê a árvore) e `onUserAfterDeleteGroup`, `onTableBeforeStore` do `Asset` (recusa com exceção), `onUserBeforeSave` e `onUserAfterSave`, `onAfterRoute` e `onContentCleanCache` (lote de usuários) | Administrador, Coordenação e Empresa / Parceiro convidado (pelas Opções do `com_prometheus_configuracao`) e grupo com usuário não se excluem, conferindo a árvore abaixo do grupo, que o núcleo exclui junto (ADR 0004, RF-ADM-009, 011); `prometheus.excluir_definitivo`, `prometheus.anonimizar`, `prometheus.conta_ligar` e o `core.admin` do ativo `com_privacy` só para o grupo do Administrador (RF-ACL-001; decisão 5A da entrega 2; no `com_privacy`, os grupos com `core.admin` global seguem o núcleo); entrada e saída de usuário dos grupos na trilha; exclusão de cada grupo da árvore na trilha (`EXCLUSAO_DEFINITIVA`, id, título e pai): o núcleo exclui a árvore pelo `lft`/`rgt` e só dispara o evento do grupo escolhido, por isso a árvore é lida antes e comparada depois |
| Senha e sessão (`plg_user_prometheussenha`) | `onUserBeforeSave` (recusa com exceção), `onUserAfterLogin`, `onAfterRoute` | Senha vazada por k-anonimato, com falha fechada; `sessao.horas_maximas` desde a entrada, na administração (RS-02, RS-03) |
| Regras das transições (`plg_workflow_prometheus`) | `onWorkflowBeforeTransition` (recusa com `$event->setStopTransition(true)`) e `onWorkflowAfterTransition` (histórico, pelo `AuditoriaService::registrarMudancaDeStatus()`) | RN-71 a RN-73, RF-TEM-003; protegido (abaixo) |
| Ponte (`plg_system_prometheusficha`) | `onPrometheusAbasDaFicha`, `onPrometheusRequisitosDaTransicao`, `onPrometheusUsoDoValor`, `onPrometheusDinheiroEmOutraMoeda`, `onAfterInitialise`, `onAfterRoute` (idioma do fluxo e aviso de saúde) | RF-TEM-003; protegido (abaixo) |
| Bloqueio (`plg_system_prometheusbloqueio`) | `onAfterRoute` (aviso de saúde, para sair com a ponte desligada), `onAjaxPrometheusbloqueio` (sinal de vida, com token, só de quem tem a posse), `onContentPrepareForm` (ficha só leitura), `onAfterDispatch` (faixa e barra), `onTaskOptionsList` e `onExecuteTask` (rotina `prometheus.bloqueio.expirar`, com `TaskPluginTrait`) | RF-BAS-003 a 005; a tarefa é criada pelo script do plugin na instalação e removida na desinstalação ([componente.md](componente.md), bloqueio) |
| Privacidade (`plg_privacy_prometheus`) | `onPrivacyCanRemoveData`, `onPrivacyRemoveData`, `onPrivacyExportRequest` (sobre o `PrivacyPlugin` do `com_privacy`) | RD-04, RS-21; os contatos pelo e-mail do pedido, só pelo `ContatosService` (`porEmail()`, `exportar()`, `impedimentoParaAnonimizar()`, `anonimizar()`); motivo é o número do pedido, nunca dado pessoal; quem conclui o pedido precisa poder anonimizar (só o Administrador) |
| Tarefas | grupo `task`, no agendador (`com_scheduler`) | alertas e prazos (RN-23, 45, 50, 59, 70, 75) |

Evento `onPrometheusCargaDoColaborador` (`CargaDoColaboradorEvent`, na `lib_prometheus`, desde a tarefa 2.5): o `com_prometheus_colaboradores` pergunta a carga de uma lista de colaboradores (`getIds()`) a quem guarda prospecções e projetos, acima dos Cadastros. Cada ouvinte responde com `addResult([id => ['conducao' => n, 'execucao' => m]])`, só com o que conta (conducao: prospecções abertas, a partir de Apresentação, em que é Líder; execucao: projetos em execução de que é Responsável); `cargas()` junta as respostas, e o que ninguém contou fica `null` ("—" na tela). Falha: se um ouvinte lança exceção, o `CargaPorEvento` grava no log (categoria `prometheus`) e toda a carga pedida fica sem dado (`null`); a tela não cai. Até a entrega 3 ninguém ouve; o componente que for responder entra na ponte (`plg_system_prometheusficha`), como os outros eventos entre componentes.

A lista completa dos 8 plugins está na especificação do plano (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`, seção 2).

## Regra das transições e ponte entre componentes (ADR 0005 e ADR 0012)

Versões definitivas (tarefa 1.11): `extensoes/plg_workflow_prometheus/` e `extensoes/plg_system_prometheusficha/`.

- **Evento do núcleo.** `onWorkflowBeforeTransition` chega como `WorkflowTransitionEvent` (argumentos `subject`, `extension` com o contexto, `pks`, `transition` com `id`, `from_stage_id`, `to_stage_id`), depois de `PluginHelper::importPlugin('workflow')` em `Workflow::executeTransition()`. O evento não leva mensagem: quem recusa a enfileira, com o que falta e o link.
- **Componente não ouve evento.** O Joomla só assina plugins no despachante. A ponte lista os componentes ligados (`ComponentHelper::getComponents()` só traz os ligados), filtra pelo prefixo `com_prometheus_`, inicia cada um com `bootComponent()` e chama quem implementa a interface do ouvinte. Desligar um componente tira a aba e os requisitos dele sem código no satélite.
- **Classes dos eventos na `lib_prometheus`** (`AbasDaFichaEvent`, `RequisitosDaTransicaoEvent`, os resultados `AbaDaFicha` e `RequisitoDaTransicao`, as interfaces dos ouvintes e os contextos como constantes): em plugin, desinstalá-lo quebraria a ficha. Classe de evento estende `AbstractImmutableEvent` com `ResultAwareInterface` e confere o tipo do resultado; interfaces e resultados não têm guarda `_JEXEC`. O autoload do Joomla vem dos manifestos no disco, não do `enabled`.
- **Requisitos pelas Regras.** O `plg_workflow_prometheus` lê os requisitos da transição pelo `RegrasService::requisitos()` (código e componente que confere, só de componente ligado) e dispara um `RequisitosDaTransicaoEvent` por registro, com esses pedidos. A ponte inicia só os componentes pedidos e marca quem vai responder (`respondendo()`, limpo depois de cada um), para que a resposta só conte para o par componente e código pedido; resposta sem quem responde não conta; cada um responde só aos códigos de `$event->codigosDe(<opção>)` que sabe conferir (o desconhecido fica sem resposta e a transição é recusada) com `new RequisitoDaTransicao($codigo, $descricao, $cumprido, $link)`. A transição é recusada quando há pendente (`pendentes()`), quando um código ficou sem resposta ou o componente falhou (`semConferencia()`), quando a ponte não passou pelo evento (`passouPelaPonte()`, a ponte desligada), quando as Regras não respondem ou quando a Auditoria não pode gravar o histórico. Requisito ativo e dispensável (`grupo_dispensa` diferente de 0) com dispensa ativa para o registro sai dos pedidos (`RegrasService::dispensados()`); quem concede e por quanto tempo ainda não está decidido (PEN-204).
- **Histórico de status (RN-73), junto com a mudança de estágio.** Toda transição de registro do Prometheus passa pela `Prometheus\Biblioteca\Joomla\Fluxo\TransicaoComHistorico::executar()` (o `executeTransition()` do trait `FluxoSemCategoria` e os casos de uso já a usam): o `Workflow::executeTransition()` do núcleo roda numa transação, e o `plg_workflow_prometheus` recusa a transição que chega fora dela (`emAndamento()`). No `onWorkflowAfterTransition`, o histórico é gravado pelo `AuditoriaService::registrarMudancaDeStatus(MudancaDeStatus)` (linha em `#__prometheus_auditoria_status_historico` e mudança de status na trilha); se falhar, o plugin lança `HistoricoNaoGravado` e a mudança de estágio é desfeita. A `TransacaoJoomla` usa ponto de salvamento quando já há transação aberta: um `START TRANSACTION` aninhado confirmaria a de fora. O estágio anterior é lido no `onWorkflowBeforeTransition` (`Workflow::getAssociation()`), guardado pela chave contexto, transição e registros, porque a transição pode partir de "qualquer estágio" (`from_stage_id` -1). Quando a regra recusa com mensagem própria, marca `TransicaoComHistorico::avisarRecusa()`, e quem chamou não soma a mensagem genérica (`recusaAvisada()`). Nenhuma tela edita o histórico.
- **Falha de um componente** no `bootComponent()` ou no ouvinte não derruba a ficha nem abre a regra:

```php
// Ficha::iniciar(): toda falha vai para o log (categoria registrada antes) e devolve null.
try {
    $componente = $this->getApplication()->bootComponent($opcao);
} catch (\Throwable $erro) {
    Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
    Log::add('ponte: ' . $opcao . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');
    return null;
}
// quem chamou anota: $event->registrarFalha($opcao);
```

  Na ficha (`AbasDaFichaEvent::registrarFalha()`), a aba do componente que falhou sai e a ponte avisa (`PLG_SYSTEM_PROMETHEUSFICHA_ABA_INDISPONIVEL`); na transição (`RequisitosDaTransicaoEvent::registrarFalha()`), a falha vira "não foi possível conferir os requisitos de X" e o `plg_workflow_prometheus` recusa. Nas perguntas de uso (`onPrometheusUsoDoValor`, `onPrometheusDinheiroEmOutraMoeda`), a falha lança exceção: sem a resposta, a exclusão ou a troca da moeda é recusada. O nome do componente na mensagem vem do `.sys.ini` dele (`NomeDoComponente::de()` da biblioteca).
- **Idioma do fluxo.** As telas do `com_workflow` traduzem os títulos sem carregar o idioma da extensão dona. A ponte, em `onAfterRoute`, só na administração com `option=com_workflow`, confere `extension` por `^com_prometheus_[a-z0-9_]+$` antes de montar o caminho e carrega o `.sys.ini` do componente.
- **Custo (medido na tarefa 1.11).** As abas iniciam todos os componentes do Prometheus ligados; a transição, só os que conferem algum requisito dela. Num Joomla 6.2 com opcache, em duas medições, a ponte levou na mediana de 2,8 a 3,4 ms nas abas com os 6 componentes da conferência e de 4,1 a 4,4 ms com 26 (20 simulados), e até 0,9 ms (p90) na transição com 21 requisitos de 21 componentes; a página da ficha variou mais entre as medições (68 a 74 ms com 6, 70 a 78 ms com 26) do que entre 6 e 26. Não pesa: a lista de ouvintes não foi para os parâmetros da ponte.
- **Plugins protegidos.** Desligar `plg_workflow_prometheus` ou a ponte desliga a regra em silêncio. O script do pacote os marca `protected` ([pacote.md](pacote.md)), o que impede desligá-los pelo Gerenciador de Extensões; a tela de Plugins (`com_plugins`) não confere a marca, então um aviso de saúde no painel acusa se algum estiver desligado: `Prometheus\Biblioteca\Joomla\Saude\AvisoDeSaude`, chamado no `onAfterRoute` pela ponte e pelo `plg_system_prometheusbloqueio` (para sair com a ponte desligada), uma vez por requisição, para quem tem `core.manage` no `com_plugins`. Sem `option` na URL, a administração só põe `com_cpanel` na entrada no `dispatch()`: no `onAfterRoute`, opção vazia também é o painel. Com a ponte desligada, os plugins de usuário perdem o carregamento em toda requisição (`Ficha::CARREGADOS`), e o aviso diz isso.
- O HTML que cada componente devolve na aba é escapado por ele ([template-e-override.md](template-e-override.md), segurança na saída).

## Tarefa do agendador

- Plugin do grupo `task` com `TaskPluginTrait`, declarando as rotinas em `TASKS_MAP` e o formulário de parâmetros. Cada rotina tem um `langConstPrefix` (por exemplo `PLG_TASK_SESSIONGC`), ao qual o agendador acrescenta `_TITLE` e `_DESC` para achar as chaves de idioma; copie o padrão de um plugin de `plugins/task/` da etiqueta, como `sessiongc`.
- Rotina sem identidade de usuário: quem age é o sistema, e a auditoria registra isso.
