<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Valor fora do formato do tipo do parâmetro. A camada MVC o traduz pela ajuda do tipo, que diz o formato.
 */
final class ValorRecusado extends \DomainException
{
    public function __construct(public readonly TipoDoParametro $tipo)
    {
        parent::__construct('VALOR_' . strtoupper($tipo->value));
    }
}
