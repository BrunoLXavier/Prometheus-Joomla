<?php

namespace Prometheus\Component\Poc\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista de itens com o estágio do fluxo e quem os edita; mostra os ativos ou, pelo filtro, os inativos (RD-10).
 */
class ItensModel extends ModeloDeLista
{
    protected const string OPCAO = PocComponent::OPCAO;

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.situacao'));
    }

    /**
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db       = $this->getDatabase();
        $contexto = PocComponent::CONTEXTO_ITEM;
        $situacao = (Situacao::tryFrom((string) $this->getState('filter.situacao')) ?? Situacao::Ativo)->value;

        return $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.titulo', 'a.checked_out', 'a.checked_out_time']))
            ->select($db->quoteName('s.title', 'estagio'))
            ->select($db->quoteName('u.name', 'editor'))
            ->from($db->quoteName('#__prometheus_poc_itens', 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__workflow_associations', 'wa'),
                $db->quoteName('wa.item_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('wa.extension') . ' = :contexto'
            )
            ->join(
                'LEFT',
                $db->quoteName('#__workflow_stages', 's'),
                $db->quoteName('s.id') . ' = ' . $db->quoteName('wa.stage_id')
            )
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out')
            )
            ->where($db->quoteName('a.situacao') . ' = :situacao')
            ->bind(':contexto', $contexto)
            ->bind(':situacao', $situacao)
            ->order($db->quoteName('a.titulo') . ' ASC');
    }
}
