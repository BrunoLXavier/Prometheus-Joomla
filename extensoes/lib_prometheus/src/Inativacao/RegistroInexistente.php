<?php

namespace Prometheus\Biblioteca\Inativacao;

/**
 * O registro pedido não existe (ou já foi excluído).
 */
final class RegistroInexistente extends \DomainException
{
    public function __construct(public readonly int $id)
    {
        parent::__construct('REGISTRO_INEXISTENTE');
    }
}
