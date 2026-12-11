<?php

namespace Prometheus\Component\Demandas\Administrator\View\Versao;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Uma versão do questionário (RF-DEM-008, 011): o rascunho se edita (perguntas, opções, ajuda, sigla, papel e pontos);
 * a publicada e a arquivada só se consultam (layout leitura).
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var \Joomla\CMS\Form\Form|null
     */
    public $form;

    /**
     * @var array{numero: int, situacao: string, perguntas: list<object>}
     */
    public array $versao = ['numero' => 0, 'situacao' => '', 'perguntas' => []];

    public int $id = 0;

    private const SITUACOES = [
        'rascunho'  => 'COM_PROMETHEUS_DEMANDAS_SITUACAO_RASCUNHO',
        'publicada' => 'COM_PROMETHEUS_DEMANDAS_SITUACAO_PUBLICADA',
        'arquivada' => 'COM_PROMETHEUS_DEMANDAS_SITUACAO_ARQUIVADA',
    ];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     *
     * @throws  \Exception  404 sem a versão.
     */
    public function display($tpl = null): void
    {
        /** @var \Prometheus\Component\Demandas\Administrator\Model\VersaoModel $model */
        $model    = $this->getModel();
        $this->id = Factory::getApplication()->getInput()->getInt('id', 0);
        $versao   = $model->versao($this->id);

        if ($versao === null) {
            throw new \Exception(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }

        $this->versao = $versao;

        // O rascunho que se pede só para ler, e a publicada que se pede para editar, abrem como devem.
        $this->setLayout($versao['situacao'] === 'rascunho' && $this->getLayout() === 'edit' ? 'edit' : 'leitura');

        if ($this->getLayout() === 'edit') {
            $model->setState('versao.id', $this->id);
            $this->form = $model->getForm();
            $this->form->addControlField('task');
            $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $toolbar   = $documento->getToolbar();
        $titulo    = Text::sprintf(
            'COM_PROMETHEUS_DEMANDAS_VERSAO_TITULO',
            $this->versao['numero'],
            Text::_(self::SITUACOES[$this->versao['situacao']] ?? $this->versao['situacao'])
        );

        ToolbarHelper::title($titulo, 'list');

        if ($this->getLayout() !== 'edit') {
            $toolbar->linkButton('fechar', 'JTOOLBAR_CLOSE')
                ->url(Route::_('index.php?option=' . DemandasComponent::OPCAO . '&view=versoes', false))
                ->icon('icon-times');

            return;
        }

        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        // O rascunho se salva incompleto; só a publicação exige tudo preenchido (e o servidor confere de novo).
        $toolbar->apply('versao.apply')->formValidation(false);
        $toolbar->save('versao.save')->formValidation(false);
        $toolbar->standardButton('publicar', 'COM_PROMETHEUS_DEMANDAS_PUBLICAR_VERSAO', 'versao.publicar')
            ->icon('icon-publish')
            ->formValidation(true)
            ->listCheck(false);
        $toolbar->cancel('versao.cancel', 'JTOOLBAR_CLOSE');
    }
}
