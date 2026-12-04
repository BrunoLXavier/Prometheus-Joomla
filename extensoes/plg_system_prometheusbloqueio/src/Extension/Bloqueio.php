<?php

namespace Prometheus\Plugin\System\Bloqueio\Extension;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Model\PrepareFormEvent;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Prometheus\Biblioteca\Joomla\Saude\AvisoDeSaude;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Bloqueio de edição nas telas dos componentes do Prometheus (RF-BAS-003 a 007): o sinal de vida da tela de edição
 * aberta (com_ajax), a faixa "Em edição por…" com a ficha só para leitura para quem não tem a posse, e a tarefa
 * agendada (agendador nativo) que encerra a posse sem sinal além de bloqueio.expira_minutos. A recusa de gravar sem a
 * posse e a posse vencida ao abrir ficam na base do MVC da biblioteca (PosseDaFicha, ModeloDeFicha). Também mostra o
 * aviso de saúde do painel, que precisa de um plugin de sistema fora da ponte para sair quando a ponte está desligada.
 */
final class Bloqueio extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;
    use TaskPluginTrait;

    /**
     * Rotina do agendador: o prefixo das chaves de idioma ganha _TITLE e _DESC (PLG_SYSTEM_PROMETHEUSBLOQUEIO_
     * TAREFA_EXPIRAR_TITLE e _DESC).
     */
    protected const TASKS_MAP = [
        ExpiracaoAgendada::ROTINA => [
            'langConstPrefix' => 'PLG_SYSTEM_PROMETHEUSBLOQUEIO_TAREFA_EXPIRAR',
            'method'          => 'expirar',
        ],
    ];

    /**
     * @var bool
     */
    protected $autoloadLanguage = true;

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onAjaxPrometheusbloqueio' => 'sinalDeVida',
            'onContentPrepareForm'     => 'somenteLeitura',
            'onAfterRoute'             => 'avisoDeSaude',
            'onAfterDispatch'          => 'faixaDaFicha',
            'onTaskOptionsList'        => 'advertiseRoutines',
            'onExecuteTask'            => 'standardRoutineHandler',
        ];
    }

    /**
     * index.php?option=com_ajax&group=system&plugin=prometheusbloqueio&format=json, só na administração.
     */
    public function sinalDeVida(AjaxEvent $event): void
    {
        $app = $this->getApplication();

        if ($app->isClient('administrator')) {
            $event->addResult((new SinalDeVida($app, $this->getDatabase()))->registrar());
        }
    }

    /**
     * Plugins da regra das transições desligados, no painel (RF-TEM-003).
     */
    public function avisoDeSaude(): void
    {
        (new AvisoDeSaude($this->getApplication(), $this->getDatabase()))->mostrar();
    }

    /**
     * Na ficha de um registro que outra pessoa edita, todo campo fica só para leitura (RF-BAS-004).
     */
    public function somenteLeitura(PrepareFormEvent $event): void
    {
        $tela = TelaDeEdicao::da($this->getApplication(), $this->getDatabase());
        $form = $event->getForm();

        if ($tela === null || !$tela->deOutraPessoa() || !str_starts_with($form->getName(), $tela->opcao . '.')) {
            return;
        }

        // Direto no XML do formulário, que a Form usa ao montar cada campo: vale também para campo dentro de grupo.
        foreach ($form->getXml()->xpath('//field') ?: [] as $campo) {
            $campo['readonly'] = 'true';
        }
    }

    /**
     * Depois que o componente montou a ficha: a faixa e o sinal de vida de quem tem a posse, ou a faixa "Em edição
     * por…" com a barra de quem só consulta.
     */
    public function faixaDaFicha(): void
    {
        $app       = $this->getApplication();
        $documento = $app instanceof CMSWebApplicationInterface ? $app->getDocument() : null;
        $tela      = $documento instanceof HtmlDocument ? TelaDeEdicao::da($app, $this->getDatabase()) : null;

        if ($tela === null || $tela->posse() === null) {
            return;
        }

        $faixa = new FaixaDaFicha($app, $documento, $tela);

        if ($tela->deOutraPessoa()) {
            $faixa->deOutraPessoa();

            return;
        }

        $faixa->daPosse();
    }

    /**
     * Rotina da tarefa agendada (TASKS_MAP). O agendador roda na CLI ou na visita de qualquer pessoa, no idioma padrão
     * do site; sem o arquivo dele, o registro sai em pt-BR, idioma de queda do Prometheus (RF-I18N-003).
     */
    protected function expirar(ExecuteTaskEvent $event): int
    {
        $encerrados = (new ExpiracaoAgendada($this->getApplication(), $this->getDatabase()))->executar();

        $idioma = $this->getApplication()->getLanguage();

        if (!$idioma->hasKey('PLG_SYSTEM_PROMETHEUSBLOQUEIO_N_ENCERRADOS')) {
            $idioma->load('plg_system_prometheusbloqueio', JPATH_PLUGINS . '/system/prometheusbloqueio', 'pt-BR');
        }

        $this->logTask(Text::plural('PLG_SYSTEM_PROMETHEUSBLOQUEIO_N_ENCERRADOS', $encerrados));

        return Status::OK;
    }
}
