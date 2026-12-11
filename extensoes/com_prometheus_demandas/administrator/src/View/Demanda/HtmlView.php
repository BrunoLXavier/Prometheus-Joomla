<?php

namespace Prometheus\Component\Demandas\Administrator\View\Demanda;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;
use Prometheus\Component\Demandas\Administrator\Extension\EmpresaDaDemanda;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Registrar demanda (RF-PRO-001, RF-DEM-001, 002, 007, 009): o formulário, o Líder (quem registra), o bloco da empresa
 * e o questionário, que se responde na janela e volta para gravar junto com a prospecção.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var \Joomla\CMS\Form\Form|null
     */
    public $form;

    /**
     * O nome do Líder (o colaborador de quem registra); vazio sem colaborador ligado ao usuário.
     */
    public string $lider = '';

    /**
     * Endereço da consulta do bloco da empresa, com o token.
     */
    public string $anteriores = '';

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var \Prometheus\Component\Demandas\Administrator\Model\DemandaModel $model */
        $model         = $this->getModel();
        $this->form    = $model->getForm();
        $colaboradores = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');
        $colaborador   = EmpresaDaDemanda::liderDe((int) $this->getCurrentUser()->id);

        if ($colaboradores instanceof ColaboradoresService && $colaborador > 0) {
            $this->lider = (string) ($colaboradores->colaborador($colaborador)['nome'] ?? '');
        }

        $this->anteriores = 'index.php?option=' . DemandasComponent::OPCAO . '&task=demanda.anteriores&'
            . Session::getFormToken() . '=1';

        $this->form->addControlField('task');
        $this->getDocument()->getWebAssetManager()
            ->useScript('keepalive')
            ->useScript('form.validate')
            ->useScript('joomla.dialog-autocreate')
            ->useScript('com_prometheus_demandas.registrar');
        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $toolbar   = $documento->getToolbar();

        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        ToolbarHelper::title(Text::_('COM_PROMETHEUS_DEMANDAS_REGISTRAR_TITULO'), 'pencil');
        $toolbar->save('demanda.save', 'COM_PROMETHEUS_DEMANDAS_REGISTRAR');
        $toolbar->save2new('demanda.save2new', 'COM_PROMETHEUS_DEMANDAS_REGISTRAR_E_NOVO');
        $toolbar->cancel('demanda.cancel', 'JTOOLBAR_CANCEL');
    }
}
