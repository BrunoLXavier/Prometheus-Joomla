<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao;

use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Prometheus\Component\Prospeccoes\Administrator\Model\ProspeccaoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A edição de uma seção da prospecção (layout secao, na janela da ficha): só os campos da seção, com o bloqueio que a
 * tarefa prospeccao.edit pegou; Salvar e Cancelar voltam à ficha pela página que fecha a janela.
 */
class HtmlView extends BaseHtmlView
{
    public Form $form;

    public \stdClass $item;

    /** A seção que se edita. */
    public string $secao = '';

    /**
     * @param   string|null  $tpl  Sublayout.
     */
    public function display($tpl = null): void
    {
        /** @var ProspeccaoModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $form = $model->getForm();

        if (!$form instanceof Form) {
            throw new \RuntimeException('', 500);
        }

        $this->form  = $form;
        $this->item  = $model->getItem();
        $this->secao = $model->secao();
        $this->setLayout('secao');
        $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

        parent::display($tpl);
    }
}
