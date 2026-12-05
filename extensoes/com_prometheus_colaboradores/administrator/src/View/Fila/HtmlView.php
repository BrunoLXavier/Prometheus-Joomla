<?php

namespace Prometheus\Component\Colaboradores\Administrator\View\Fila;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\Model\FilaModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A fila em reordenação (RN-37, decisão 4A): arrastar ou Subir e Descer, "Salvar nova ordem" com o motivo, "Voltar à
 * ordem automática" e "Concluir", que devolve a reserva. Reservada por outra pessoa, a faixa do bloqueio diz quem e a
 * barra só tem "Tentar de novo" e Fechar (plg_system_prometheusbloqueio).
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var \Joomla\CMS\Form\Form
     */
    public $form;

    /**
     * @var \stdClass
     */
    public $item;

    /**
     * Área e tipo da fila, para o título e o diálogo do motivo.
     */
    public string $nome = '';

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var FilaModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form = $model->getForm();
        $this->item = $model->getItem();
        $fonte      = Fontes::dosCampos();
        $area       = (string) $this->item->area;
        $this->nome = ($fonte === null ? $area : $fonte->rotulo('area', $area)) . ' · '
            . Text::_(ColaboradoresComponent::TIPOS_DE_FILA[(string) $this->item->tipo] ?? (string) $this->item->tipo);

        $this->form->addControlField('task');
        $ativos = $this->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile(ColaboradoresComponent::OPCAO);
        $ativos->useScript('keepalive')->useScript('form.validate')->useScript('com_prometheus_colaboradores.fila');
        Text::script('COM_PROMETHEUS_COLABORADORES_POSICAO_MUDOU');
        Text::script('COM_PROMETHEUS_COLABORADORES_RESUMO_POSICAO');
        Text::script('COM_PROMETHEUS_COLABORADORES_RESUMO_SEM_MUDANCA');

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::sprintf('COM_PROMETHEUS_COLABORADORES_REORDENAR_TITULO', $this->nome), 'list');

        $toolbar->standardButton('salvarOrdem', 'COM_PROMETHEUS_COLABORADORES_SALVAR_ORDEM', 'fila.salvarOrdem')
            ->icon('icon-save')
            ->buttonClass('btn btn-success');
        $toolbar->standardButton(
            'ordemAutomatica',
            'COM_PROMETHEUS_COLABORADORES_ORDEM_AUTOMATICA',
            'fila.ordemAutomatica'
        )->icon('icon-refresh');
        $toolbar->cancel('fila.cancel', 'COM_PROMETHEUS_COLABORADORES_CONCLUIR');
    }
}
