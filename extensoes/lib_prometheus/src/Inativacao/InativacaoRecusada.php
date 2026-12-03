<?php

namespace Prometheus\Biblioteca\Inativacao;

/**
 * Recusa de inativação ou reativação. Leva um código, que a camada MVC traduz numa chave de idioma.
 */
final class InativacaoRecusada extends \DomainException
{
    public const PROTEGIDO    = 'PROTEGIDO';
    public const ESTA_INATIVO = 'ESTA_INATIVO';
    public const ESTA_ATIVO   = 'ESTA_ATIVO';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
