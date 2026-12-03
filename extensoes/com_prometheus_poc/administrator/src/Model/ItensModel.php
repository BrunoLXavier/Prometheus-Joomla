<?php

namespace Prometheus\Component\Poc\Administrator\Model;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista de itens com a situação (estágio do fluxo) e quem os edita.
 */
class ItensModel extends ListModel
{
    /**
     * Ver PocComponent::OPCAO.
     *
     * @var string
     */
    protected $option = PocComponent::OPCAO;

    /**
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db       = $this->getDatabase();
        $contexto = PocComponent::CONTEXTO_ITEM;

        return $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.titulo', 'a.checked_out', 'a.checked_out_time']))
            ->select($db->quoteName('s.title', 'situacao'))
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
            ->bind(':contexto', $contexto)
            ->order($db->quoteName('a.titulo') . ' ASC');
    }
}
