<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Recusa da troca da moeda base (RD-15). Leva um código, que a camada MVC traduz numa chave de idioma.
 */
final class TrocaDaMoedaBaseRecusada extends \DomainException
{
    public const AGENDADA    = 'AGENDADA';
    public const COM_VALORES = 'VALORES_GRAVADOS';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
