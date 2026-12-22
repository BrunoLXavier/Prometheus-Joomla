<?php

namespace Prometheus\Component\Empresas\Administrator\Model;

use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos contratos anteriores de todas as empresas (RF-ORG-004), com a empresa e a sigla da raiz; filtros de origem
 * e de empresa; busca por número, razão social e sigla.
 */
class ContratosModel extends ListaDoCadastro
{
    protected const string TABELA = '#__prometheus_empresas_contrato_anterior';

    protected const BUSCA = ['a.numero', 'e.razao_social', 's.sigla'];

    protected const ORDENAVEIS = ['a.data', 'a.numero', 'e.razao_social', 'a.natureza', 'a.origem', 'a.situacao'];

    protected const DOMINIOS = ['a.natureza' => 'natureza_servico', 'a.origem' => 'origem_contrato'];

    protected const string DIRECAO = 'DESC';

    protected const FILTROS = ['origem', 'empresa_id', 'data_de', 'data_ate'];

    protected function ampliar(QueryInterface $consulta): void
    {
        $db = $this->getDatabase();
        $consulta
            ->select($db->quoteName(['a.numero', 'a.data', 'a.natureza', 'a.origem', 'a.empresa_id', 'e.cnpj']))
            ->select($db->quoteName(['e.razao_social', 's.sigla'], ['empresa', 'sigla']))
            ->join('INNER', $db->quoteName('#__prometheus_empresas_empresa', 'e'), $db->quoteName('e.id') . ' = '
                . $db->quoteName('a.empresa_id'))
            ->join('LEFT', $db->quoteName('#__prometheus_empresas_sigla_raiz', 's'), $db->quoteName('s.raiz') . ' = '
                . $db->quoteName('e.raiz'));

        $origem  = (string) $this->getState('filter.origem');
        $empresa = (int) $this->getState('filter.empresa_id');

        if ($origem !== '') {
            $consulta->where($db->quoteName('a.origem') . ' = :origem')->bind(':origem', $origem);
        }

        if ($empresa > 0) {
            $consulta->where($db->quoteName('a.empresa_id') . ' = :empresa')
                ->bind(':empresa', $empresa, ParameterType::INTEGER);
        }

        $this->periodo($consulta);
    }

    /**
     * O filtro Data (mockup): de e até, cada um opcional. Cada data no formato da tela (DataField).
     */
    private function periodo(QueryInterface $consulta): void
    {
        $db = $this->getDatabase();

        foreach (['data_de' => '>=', 'data_ate' => '<='] as $filtro => $comparacao) {
            $data = DataNaTela::paraBanco((string) $this->getState('filter.' . $filtro));

            if ($data !== null) {
                $consulta->where($db->quoteName('a.data') . ' ' . $comparacao . ' ' . $db->quote($data));
            }
        }
    }
}
