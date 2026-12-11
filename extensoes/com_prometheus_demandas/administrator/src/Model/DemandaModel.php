<?php

namespace Prometheus\Component\Demandas\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O formulário do registro da demanda (RF-PRO-001): só valida; quem grava é o caso de uso (DemandaController).
 */
class DemandaModel extends ModeloDeFicha
{
    protected const string OPCAO = DemandasComponent::OPCAO;

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form
     */
    public function getForm($data = [], $loadData = true)
    {
        return $this->loadForm(
            $this->option . '.demanda',
            'demanda',
            ['control' => 'jform', 'load_data' => $loadData]
        );
    }

    /**
     * @return  array<string, mixed>
     */
    protected function loadFormData()
    {
        $app = Factory::getApplication();

        return $app instanceof CMSWebApplicationInterface
            ? (array) $app->getUserState($this->option . '.edit.demanda.data', [])
            : [];
    }
}
