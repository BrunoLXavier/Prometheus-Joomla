<?php

namespace Prometheus\Component\Auditoria\Administrator\View\Evento;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;
use Prometheus\Component\Auditoria\Administrator\Extension\LeituraDoHistorico;
use Prometheus\Component\Auditoria\Administrator\Extension\MotivoNoHistorico;
use Prometheus\Component\Auditoria\Administrator\Model\EventoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Detalhe do evento (RD-12): quando, quem, ação, registro, motivo e a tabela campo a campo com antes e depois.
 */
class HtmlView extends BaseHtmlView
{
    public \stdClass $evento;

    /**
     * @var list<array{campo: string, antes: string, depois: string}>
     */
    public array $linhas = [];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var EventoModel $model */
        $model  = $this->getModel();
        $evento = $model->evento(Factory::getApplication()->getInput()->getInt('id', 0));

        if ($evento === null) {
            throw new \RuntimeException(Text::_('COM_PROMETHEUS_AUDITORIA_EVENTO_INEXISTENTE'), 404);
        }

        // O despachante deixa o detalhe passar sem core.manage (o link da aba Histórico): a recusa é por evento.
        if (!LeituraDoHistorico::permiteOEvento($this->getCurrentUser(), $evento)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $usuario = $this->getCurrentUser();

        if (!LeituraDoHistorico::consultaATrilha($usuario) && MotivoNoHistorico::esconde($evento, $usuario)) {
            $evento->motivo = '';
        }

        $this->evento = $evento;
        $this->linhas = $model->linhas($evento);

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();

        ToolbarHelper::title(Text::sprintf('COM_PROMETHEUS_AUDITORIA_EVENTO_TITULO', (int) $this->evento->id), 'eye');

        // Quem chegou pela aba Histórico, sem consultar a trilha, não tem para onde voltar nela.
        if (!LeituraDoHistorico::consultaATrilha($this->getCurrentUser())) {
            return;
        }

        $documento->getToolbar()->linkButton('voltar', 'COM_PROMETHEUS_AUDITORIA_VOLTAR_A_TRILHA')
            ->url(Route::_('index.php?option=' . AuditoriaComponent::OPCAO . '&view=eventos', false))
            ->icon('icon-arrow-left')
            ->buttonClass('btn btn-primary');
    }
}
