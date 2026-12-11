<?php

namespace Prometheus\Component\Delegacao\Administrator\View\Responder;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Responder a delegação (mockup "Responder a delegação"): o resumo para decidir sem abrir a ficha, Aceitar e Recusar
 * (com o motivo). Só o designado a vê; a já respondida aparece sem os botões.
 */
class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed>  TelaDaDelegacao::resumo(). */
    public array $resumo = [];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @throws  \RuntimeException  Delegação que não existe ou não é de quem vê (404).
     */
    public function display($tpl = null): void
    {
        $componente = Factory::getApplication()->bootComponent(DelegacaoComponent::OPCAO);
        $id         = Factory::getApplication()->getInput()->getInt('id', 0);
        $resumo     = $componente instanceof DelegacaoComponent
            ? $componente->tela()->resumo($id, (int) $this->getCurrentUser()->id) : null;

        if ($resumo === null) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $this->resumo = $resumo;
        $this->getDocument()->getWebAssetManager()->useScript('form.validate');
        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $toolbar   = $documento->getToolbar();

        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        ToolbarHelper::title(
            Text::sprintf('COM_PROMETHEUS_DELEGACAO_RESPONDER_TITULO', $this->resumo['prospeccao']),
            'users'
        );

        if ($this->resumo['pendente']) {
            $toolbar->standardButton('aceitar', 'COM_PROMETHEUS_DELEGACAO_ACEITAR', 'delegacao.aceitar')
                ->icon('icon-check')
                ->buttonClass('btn btn-primary');
            $toolbar->standardButton('recusar', 'COM_PROMETHEUS_DELEGACAO_RECUSAR', 'delegacao.recusar')
                ->icon('icon-times');
        }

        $toolbar->linkButton('fechar', 'JTOOLBAR_CLOSE')
            ->url(Route::_('index.php?option=' . DelegacaoComponent::OPCAO . '&view=minhas', false))
            ->icon('icon-times');
    }
}
