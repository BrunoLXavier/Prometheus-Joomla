<?php

namespace Prometheus\Biblioteca\ExclusaoDefinitiva;

/**
 * Recusa de exclusão definitiva. Leva um código, que a camada MVC traduz numa chave de idioma, e, quando há, a lista do
 * que depende do registro.
 */
final class ExclusaoRecusada extends \DomainException
{
    public const PROTEGIDO        = 'PROTEGIDO';
    public const TEM_DEPENDENCIAS = 'TEM_DEPENDENCIAS';

    /**
     * @param   string            $codigo         Uma das constantes desta classe.
     * @param   list<Dependencia> $dependencias   O que depende do registro.
     */
    public function __construct(public readonly string $codigo, public readonly array $dependencias = [])
    {
        parent::__construct($codigo);
    }
}
