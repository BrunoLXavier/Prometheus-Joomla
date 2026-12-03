<?php

namespace Prometheus\Biblioteca\Bloqueio;

/**
 * Escrita pedida por quem não tem o registro aberto para edição. Leva a posse de quem o tem, se alguém tem, para a tela
 * mostrar "Em edição por <nome> desde <hora>".
 */
final class SemBloqueio extends \DomainException
{
    public function __construct(public readonly ?Posse $posse)
    {
        parent::__construct('SEM_BLOQUEIO');
    }
}
