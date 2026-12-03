<?php

namespace Prometheus\Component\Poc\Administrator\Aplicacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dados já filtrados para mudar a situação de um item.
 */
final class ComandoMudarSituacao
{
    /**
     * @param   int  $itemId       Identificador do item.
     * @param   int  $transicaoId  Transição do fluxo de trabalho pedida.
     * @param   int  $usuarioId    Quem age.
     */
    public function __construct(
        public readonly int $itemId,
        public readonly int $transicaoId,
        public readonly int $usuarioId
    ) {
    }
}
