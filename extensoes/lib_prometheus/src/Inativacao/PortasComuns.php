<?php

namespace Prometheus\Biblioteca\Inativacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;

/**
 * O que todo caso de uso que escreve num registro usa: o bloqueio de edição, a auditoria e o contexto do registro.
 * Junto num objeto para os casos de uso ficarem no limite de quatro parâmetros (AGENTS.md, seção 7).
 */
final class PortasComuns
{
    /**
     * @param   Bloqueio   $bloqueio   Exige a posse de quem escreve.
     * @param   Auditoria  $auditoria  Trilha.
     * @param   string     $contexto   com_prometheus_<capacidade>.<entidade>.
     */
    public function __construct(
        public readonly Bloqueio $bloqueio,
        public readonly Auditoria $auditoria,
        public readonly string $contexto
    ) {
        if ($contexto === '') {
            throw new \InvalidArgumentException('contexto');
        }
    }
}
