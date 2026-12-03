<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Recusa da moeda de um parâmetro (moeda_base ou parâmetro em dinheiro, RD-15). Leva um código, que a camada MVC
 * traduz numa chave de idioma.
 */
final class MoedaRecusada extends \DomainException
{
    public const FORMATO          = 'FORMATO';
    public const FORA_DO_CADASTRO = 'FORA_DO_CADASTRO';
    public const SEM_MOEDA        = 'SEM_MOEDA';
    public const CASAS            = 'CASAS';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
