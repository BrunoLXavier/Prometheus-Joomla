<?php

namespace Prometheus\Component\Demandas\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;
use Prometheus\Component\Demandas\Administrator\Extension\FormularioDaVersao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da versão do questionário (RF-DEM-008): o check-out pela tabela e o formulário com as perguntas e as opções da
 * versão; a gravação é do caso de uso (VersaoController), nunca do ciclo nativo.
 */
class VersaoModel extends ModeloDeFicha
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
            $this->option . '.versao',
            'versao',
            ['control' => 'jform', 'load_data' => $loadData]
        );
    }

    /**
     * As perguntas e as opções da versão (DemandasComponent::casos()->questionario()), com a situação e o número.
     *
     * @return  array{numero: int, situacao: string, perguntas: list<object>}|null
     */
    public function versao(int $id): ?array
    {
        $versao = $this->componente()->casos()->questionario()->versao($id);

        return $versao === null
            ? null
            : ['numero' => $versao->numero, 'situacao' => $versao->situacao, 'perguntas' => $versao->perguntas];
    }

    /**
     * @return  array<string, mixed>
     */
    protected function loadFormData()
    {
        $app   = Factory::getApplication();
        $dados = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState($this->option . '.edit.versao.data', [])
            : [];

        if (!empty($dados)) {
            return (array) $dados;
        }

        $versao = $this->componente()->casos()->questionario()->versao((int) $this->getState('versao.id'));

        return $versao === null ? [] : FormularioDaVersao::dados($versao);
    }

    private function componente(): DemandasComponent
    {
        /** @var DemandasComponent */
        return Factory::getApplication()->bootComponent($this->option);
    }
}
