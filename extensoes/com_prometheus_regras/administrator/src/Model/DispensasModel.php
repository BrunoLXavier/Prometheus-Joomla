<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\Database\QueryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispensas concedidas (RF-REG-002, RN-71): o requisito dispensado, o registro, quem dispensou, quando e o motivo. Só
 * leitura: a dispensa se concede na transição, pelo componente do registro.
 */
class DispensasModel extends ListaDasRegras
{
    protected const string TABELA = '#__prometheus_regras_dispensa';

    protected const BUSCA = ['r.codigo', 'a.contexto', 'a.motivo'];

    protected const ORDENAVEIS = ['a.created', 'r.codigo', 'a.contexto', 'quem', 'a.motivo'];

    protected const string DIRECAO = 'DESC';

    protected function ampliar(QueryInterface $consulta): void
    {
        $db = $this->getDatabase();

        $consulta->select($db->quoteName(['a.contexto', 'a.registro_id', 'a.requisito_id', 'a.motivo', 'a.created']))
            ->select($db->quoteName(['r.codigo', 'r.transicao_id'], ['requisito', 'transicao_id']))
            ->select($db->quoteName('q.name', 'quem'))
            ->join(
                'INNER',
                $db->quoteName('#__prometheus_regras_requisito_transicao', 'r'),
                $db->quoteName('r.id') . ' = ' . $db->quoteName('a.requisito_id')
            )
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'q'),
                $db->quoteName('q.id') . ' = ' . $db->quoteName('a.created_by')
            );
    }
}
