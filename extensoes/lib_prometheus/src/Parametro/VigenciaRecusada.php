<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Recusa de uma vigência (RD-07). Leva um código, que a camada MVC traduz numa chave de idioma.
 */
final class VigenciaRecusada extends \DomainException
{
    public const MOTIVO_VAZIO        = 'MOTIVO_VAZIO';
    public const FIM_ANTES_DO_INICIO = 'FIM_ANTES_DO_INICIO';
    public const INICIO_NO_PASSADO   = 'INICIO_NO_PASSADO';
    public const SOBREPOSICAO        = 'SOBREPOSICAO';
    public const AGENDADA_COM_FIM    = 'AGENDADA_COM_FIM';
    public const SEM_VIGENCIA        = 'SEM_VIGENCIA';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
