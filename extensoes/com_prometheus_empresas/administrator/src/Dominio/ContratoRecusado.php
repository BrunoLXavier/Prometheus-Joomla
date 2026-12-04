<?php

namespace Prometheus\Component\Empresas\Administrator\Dominio;

/**
 * Recusa ao gravar ou reativar um contrato anterior (RF-ORG-004). Leva um código, que a camada MVC traduz numa chave
 * de idioma, e, no número repetido, o contrato que já o usa (para o link).
 */
final class ContratoRecusado extends \DomainException
{
    public const DATA_FUTURA      = 'DATA_FUTURA';
    public const DATA_INVALIDA    = 'DATA_INVALIDA';
    public const NUMERO_REPETIDO  = 'NUMERO_REPETIDO';
    public const EMPRESA_INATIVA  = 'EMPRESA_INATIVA';
    public const SEM_EMPRESA      = 'SEM_EMPRESA';

    /**
     * @param   string  $codigo      Uma das constantes desta classe.
     * @param   int     $contratoId  O contrato que já usa o número, no NUMERO_REPETIDO; 0 nos outros.
     */
    public function __construct(public readonly string $codigo, public readonly int $contratoId = 0)
    {
        parent::__construct($codigo);
    }
}
