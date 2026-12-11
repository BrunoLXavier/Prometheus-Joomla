<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao;

use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Prometheus\Biblioteca\Joomla\Mvc\FichaSoLeitura;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AvaliacaoNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Model\ProspeccaoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A edição de uma seção da prospecção (layout secao, na janela da ficha): só os campos da seção, com o bloqueio que a
 * tarefa prospeccao.edit pegou; Salvar e Cancelar voltam à ficha pela página que fecha a janela. Se outra pessoa
 * tem a posse viva (o check-out da tarefa não a tomou), a seção abre só para leitura, sem Salvar, com a faixa do
 * plg_system_prometheusbloqueio dizendo quem edita e desde quando.
 */
class HtmlView extends BaseHtmlView
{
    public Form $form;

    public \stdClass $item;

    /** A seção que se edita. */
    public string $secao = '';

    /** Se outra pessoa edita a prospecção agora. */
    public bool $soLeitura = false;

    /** Na apresentação, quando as percepções foram gravadas e a marca de atraso, em HTML; vazio nas outras seções. */
    public string $percepcoesGravadas = '';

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
        $dono        = (int) ($this->item->checked_out ?? 0);
        $this->soLeitura = $dono > 0 && $dono !== (int) $this->getCurrentUser()->id;

        if ($this->soLeitura) {
            FichaSoLeitura::travar($form);
        }
        $this->percepcoesGravadas = $this->secao === 'apresentacao'
            ? AvaliacaoNaTela::percepcoesGravadas($this->item) : '';
        $this->setLayout('secao');
        $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

        // O contato novo, criado pelo Novo do campo de relação, já vem ligado à empresa da prospecção.
        if ($this->secao === 'pessoas' && (int) ($this->item->empresa_id ?? 0) > 0) {
            $this->getDocument()->addScriptOptions(
                'prometheus.relacao.novo',
                ['contato' => ['empresa' => (int) $this->item->empresa_id]]
            );
        }

        parent::display($tpl);
    }
}
