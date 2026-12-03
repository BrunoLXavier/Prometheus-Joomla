<?php

namespace Prometheus\Component\Poc\Administrator\Aplicacao;

use Prometheus\Component\Poc\Administrator\Aplicacao\Porta\RepositorioDeItens;
use Prometheus\Component\Poc\Administrator\Dominio\RegraViolada;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Caso de uso: muda a situação de um item por uma transição do fluxo de trabalho.
 */
final class MudarSituacao
{
    /**
     * @param   RepositorioDeItens  $itens  Porta dos itens.
     */
    public function __construct(private readonly RepositorioDeItens $itens)
    {
    }

    /**
     * @param   ComandoMudarSituacao  $comando  O pedido.
     *
     * @return  void
     *
     * @throws  RegraViolada
     */
    public function executar(ComandoMudarSituacao $comando): void
    {
        $item = $this->itens->buscar($comando->itemId)
            ?? throw new RegraViolada(RegraViolada::ITEM_NAO_ENCONTRADO);

        $item->garantirBloqueioDe($comando->usuarioId);

        if (!$this->itens->aplicarTransicao($item->id, $comando->transicaoId)) {
            throw new RegraViolada(RegraViolada::TRANSICAO_RECUSADA);
        }
    }
}
