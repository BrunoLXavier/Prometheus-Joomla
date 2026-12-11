<?php

namespace Prometheus\Component\Regras\Administrator\View\Dispensas;

use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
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

    /** Se quem vê encerra qualquer dispensa (o Administrador); os outros só marcam as que concederam. */
    public bool $encerraQualquer = false;

    /** Se quem vê consulta o requisito (core.manage nas Regras); quem entra só pelo grupo de dispensa vê o texto. */
    public bool $consultaRequisito = false;

    public function display($tpl = null): void
    {
        /** @var DispensasModel $model */
        $model                   = $this->getModel();
        $this->transicoes        = $model->transicoes();
        $regras                  = Factory::getApplication()->bootComponent(RegrasComponent::OPCAO);
        $this->encerraQualquer   = $regras instanceof RegrasComponent && $regras->encerraQualquerDispensa();
        $this->consultaRequisito = $this->getCurrentUser()->authorise('core.manage', RegrasComponent::OPCAO);

        parent::display($tpl);
    }

    protected function botoesProprios(Toolbar $toolbar): void
    {
        $toolbar->standardButton('encerrar', 'COM_PROMETHEUS_REGRAS_ENCERRAR_DISPENSA', 'dispensas.encerrarDispensa')
            ->icon('icon-unpublish')
            ->listCheck(true);
    }
}
