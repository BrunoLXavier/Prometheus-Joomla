<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Relogio\Relogio;

/**
 * O que os casos de uso da dispensa usam além do repositório e das pessoas: a trilha, a transação que junta a gravação
 * e a auditoria, o relógio e o contexto em que a trilha grava a dispensa. Junto num objeto para os casos de uso
 * ficarem no limite de quatro parâmetros.
 */
final class PortasDaDispensa
{
    /**
     * @param   string  $contexto  Contexto da dispensa na trilha (com_prometheus_regras.dispensa).
     */
    public function __construct(
        public readonly Auditoria $auditoria,
        public readonly Transacao $transacao,
        public readonly Relogio $relogio,
        public readonly string $contexto
    ) {
        if ($contexto === '') {
            throw new \InvalidArgumentException('contexto');
        }
    }
}
