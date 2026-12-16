<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos requisitos das transições (RF-REG-002, RN-71), filtrada pela transição, com quem pode dispensar e se a
 * trilha simplificada os dispensa (RN-67).
 */
class RequisitosModel extends ListaDasRegras
{
    protected const string TABELA = '#__prometheus_regras_requisito_transicao';

    protected const BUSCA = ['a.codigo', 'a.componente'];

    protected const ORDENAVEIS = [
        'a.codigo', 'a.componente', 'a.transicao_id', 'grupo', 'a.dispensavel_pela_trilha', 'a.situacao',
    ];

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.transicao'));
    }

    /**
     * O filtro da transição com as transições dos fluxos do Prometheus.
     *
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|null
     */
    public function getFilterForm($data = [], $loadData = true)
    {
        $form  = parent::getFilterForm($data, $loadData);
        $campo = $form?->getField('transicao', 'filter');

        foreach ($this->origens()->transicoes() as $id => $texto) {
            if ($campo instanceof ListField) {
                $campo->addOption($texto, ['value' => (string) $id]);
            }
        }

        return $form;
    }

    /**
     * As transições e os componentes que dão nome às colunas da lista.
     */
    public function origens(): OrigensDosRequisitos
    {
        return new OrigensDosRequisitos($this->getDatabase());
    }

    protected function ampliar(QueryInterface $consulta): void
    {
        $db        = $this->getDatabase();
        $transicao = (int) $this->getState('filter.transicao');

        $consulta->select($db->quoteName([
            'a.transicao_id', 'a.codigo', 'a.componente', 'a.grupo_dispensa', 'a.dispensavel_pela_trilha',
        ]))
            ->select($db->quoteName('g.title', 'grupo'))
            ->join(
                'LEFT',
                $db->quoteName('#__usergroups', 'g'),
                $db->quoteName('g.id') . ' = ' . $db->quoteName('a.grupo_dispensa')
            );

        if ($transicao > 0) {
            $consulta->where($db->quoteName('a.transicao_id') . ' = :transicao')
                ->bind(':transicao', $transicao, ParameterType::INTEGER);
        }
    }
}
