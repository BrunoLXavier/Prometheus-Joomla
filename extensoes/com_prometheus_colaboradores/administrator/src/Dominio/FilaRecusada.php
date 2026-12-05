<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Recusa ao mudar a ordem de uma fila (RN-37, ponto de atenção 5): a fila mudou desde que a tela a leu, ou a ordem
 * enviada não tem exatamente as mesmas pessoas da fila.
 */
final class FilaRecusada extends \DomainException
{
    public const VERSAO_DESATUALIZADA = 'VERSAO_DESATUALIZADA';
    public const ORDEM_INVALIDA       = 'ORDEM_INVALIDA';
    public const FILA_INEXISTENTE     = 'FILA_INEXISTENTE';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
