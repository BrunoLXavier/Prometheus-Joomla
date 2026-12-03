<?php

namespace Prometheus\Component\Poc\Administrator\Aplicacao\Porta;

use Prometheus\Component\Poc\Administrator\Dominio\Item;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Porta de acesso aos itens e ao fluxo de trabalho deles.
 */
interface RepositorioDeItens
{
    /**
     * @param   int  $id  Identificador do item.
     *
     * @return  Item|null  Null se o item não existe.
     */
    public function buscar(int $id): ?Item;

    /**
     * Aplica uma transição do fluxo de trabalho ao item.
     *
     * @param   int  $itemId       Identificador do item.
     * @param   int  $transicaoId  Identificador da transição.
     *
     * @return  bool  False se o fluxo recusou: outro estágio de origem, sem permissão ou barrada por plugin.
     */
    public function aplicarTransicao(int $itemId, int $transicaoId): bool;
}
