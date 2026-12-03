<?php

namespace Prometheus\Component\Termos\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\FormModel;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Página de importar e exportar o dicionário (RF-I18N-005): o formulário (o que exportar e o arquivo a importar) e a
 * prévia que a tarefa importacao.previa guardou na sessão.
 */
class ImportacaoModel extends FormModel
{
    /**
     * Ver TermosComponent::OPCAO.
     *
     * @var string
     */
    protected $option = TermosComponent::OPCAO;

    /**
     * Mesmo valor de ImportacaoController::ESTADO (o modelo não usa o controlador).
     */
    private const ESTADO = 'com_prometheus_termos.importacao';

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        return $this->loadForm(self::ESTADO, 'importacao', ['control' => 'jform', 'load_data' => false]);
    }

    /**
     * @return  array{novos: array<string, string>, sinonimos: array<string, string>, mantidos: int}|null
     */
    public function getPrevia(): ?array
    {
        $app    = Factory::getApplication();
        $estado = $app instanceof CMSWebApplicationInterface ? $app->getUserState(self::ESTADO) : null;

        return \is_array($estado) && isset($estado['resumo']) ? $estado['resumo'] : null;
    }
}
