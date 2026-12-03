<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Recusa do cancelamento de uma vigência. Leva um código, que a camada MVC traduz numa chave de idioma.
 */
final class CancelamentoRecusado extends \DomainException
{
    public const INEXISTENTE = 'INEXISTENTE';
    public const JA_COMECOU  = 'COMECOU';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
