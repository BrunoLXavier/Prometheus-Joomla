<?php

namespace Prometheus\Component\Configuracao\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Component\Configuracao\Administrator\Extension\ColunaDoIdioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Cotações salvas (RD-17), da mais recente para a mais antiga, com quem as registrou.
 */
class CotacoesModel extends ListaDoCadastro
{
    protected const string TABELA = '#__prometheus_configuracao_cotacao';

    protected const BUSCA = ['a.moeda', 'a.fonte'];

    protected const ORDENAVEIS = ['a.data', 'a.moeda', 'a.valor', 'a.fonte', 'registrada_por'];

    protected const string DIRECAO = 'DESC';

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.moeda'));
    }

    protected function ampliar(QueryInterface $consulta): void
    {
        $db    = $this->getDatabase();
        $moeda = strtoupper(trim((string) $this->getState('filter.moeda')));

        $consulta->select($db->quoteName(['a.moeda', 'a.data', 'a.valor', 'a.fonte']))
            ->select($db->quoteName('r.name', 'registrada_por'))
            ->select(ColunaDoIdioma::expressao('nome', 'm') . ' AS ' . $db->quoteName('nome_da_moeda'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'r'),
                $db->quoteName('r.id') . ' = ' . $db->quoteName('a.created_by')
            )
            ->join(
                'LEFT',
                $db->quoteName('#__prometheus_configuracao_moeda', 'm'),
                $db->quoteName('m.codigo') . ' = ' . $db->quoteName('a.moeda')
            );

        if ($moeda !== '') {
            $consulta->where($db->quoteName('a.moeda') . ' = :moeda')->bind(':moeda', $moeda);
        }
    }
}
