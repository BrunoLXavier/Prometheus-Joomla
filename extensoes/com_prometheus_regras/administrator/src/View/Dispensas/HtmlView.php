<?php

namespace Prometheus\Component\Regras\Administrator\View\Dispensas;

use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Component\Regras\Administrator\Model\DispensasModel;
use Prometheus\Component\Regras\Administrator\View\ListaDasRegras;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispensas concedidas (RN-71, decisão 5B), com Encerrar e o diálogo do motivo. O botão aparece a quem abre a lista;
 * cada dispensa marcada só se encerra por quem a concedeu ou pelo Administrador (o controlador confere).
 */
class HtmlView extends ListaDasRegras
{
    protected const string TITULO = 'COM_PROMETHEUS_REGRAS_DISPENSAS_TITULO';

    /**
     * Transição => "Fluxo: transição", para a coluna do requisito.
     *
     * @var array<int, string>
     */
    public array $transicoes = [];

    public function display($tpl = null): void
    {
        /** @var DispensasModel $model */
        $model            = $this->getModel();
        $this->transicoes = $model->transicoes();

        parent::display($tpl);
    }

    protected function botoesProprios(Toolbar $toolbar): void
    {
        $toolbar->standardButton('encerrar', 'COM_PROMETHEUS_REGRAS_ENCERRAR_DISPENSA', 'dispensas.encerrarDispensa')
            ->icon('icon-unpublish')
            ->listCheck(true);
    }
}
