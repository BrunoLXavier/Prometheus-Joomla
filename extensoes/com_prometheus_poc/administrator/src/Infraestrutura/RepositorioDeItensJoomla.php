<?php

namespace Prometheus\Component\Poc\Administrator\Infraestrutura;

use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Fluxo\TransicaoComHistorico;
use Prometheus\Component\Poc\Administrator\Aplicacao\Porta\RepositorioDeItens;
use Prometheus\Component\Poc\Administrator\Dominio\Item;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Adaptador da porta sobre o banco do Joomla e o fluxo de trabalho nativo (com_workflow).
 */
final class RepositorioDeItensJoomla implements RepositorioDeItens
{
    /**
     * @param   DatabaseInterface  $db     Banco do Joomla.
     * @param   Workflow           $fluxo  Fluxo de trabalho do contexto do item.
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Workflow $fluxo
    ) {
    }

    /**
     * @inheritDoc
     */
    public function buscar(int $id): ?Item
    {
        $db       = $this->db;
        $contexto = PocComponent::CONTEXTO_ITEM;

        $query = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.titulo', 'a.checked_out']))
            ->select($db->quoteName('s.title', 'situacao'))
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
            ->where($db->quoteName('a.id') . ' = :id')
            ->bind(':contexto', $contexto)
            ->bind(':id', $id, ParameterType::INTEGER);

        $linha = $db->setQuery($query)->loadObject();

        if (!$linha) {
            return null;
        }

        return new Item(
            (int) $linha->id,
            (string) $linha->titulo,
            (string) ($linha->situacao ?? ''),
            $linha->checked_out ? (int) $linha->checked_out : null
        );
    }

    /**
     * @inheritDoc
     */
    public function aplicarTransicao(int $itemId, int $transicaoId): bool
    {
        // O próprio Workflow confere core.execute.transition e dispara onWorkflowBeforeTransition; a transação junta
        // a mudança de estágio e o histórico de status.
        return TransicaoComHistorico::executar($this->fluxo, [$itemId], $transicaoId, $this->db);
    }
}
