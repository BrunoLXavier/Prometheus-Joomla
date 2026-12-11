<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Recusa de conceder ou de encerrar uma dispensa. Leva um código, que a camada MVC traduz numa chave de idioma.
 */
final class DispensaRecusada extends \DomainException
{
    /** O requisito não existe, está inativo ou não tem grupo que possa dispensá-lo. */
    public const NAO_DISPENSAVEL = 'NAO_DISPENSAVEL';

    /** Quem concede não está no grupo de dispensa do requisito. */
    public const FORA_DO_GRUPO = 'FORA_DO_GRUPO';

    /** O requisito já tem dispensa ativa para o registro. */
    public const JA_DISPENSADO = 'DISPENSADO';

    public const INEXISTENTE = 'INEXISTENTE';

    public const JA_ENCERRADA = 'ENCERRADA';

    /** Só quem concedeu ou o Administrador encerra a dispensa à mão. */
    public const SO_QUEM_CONCEDEU = 'SO_QUEM_CONCEDEU';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
