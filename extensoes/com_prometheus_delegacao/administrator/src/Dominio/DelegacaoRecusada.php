<?php

namespace Prometheus\Component\Delegacao\Administrator\Dominio;

/**
 * Recusa de negócio da delegação, com o código da causa; a tela a traduz.
 */
final class DelegacaoRecusada extends \DomainException
{
    public const INEXISTENTE          = 'INEXISTENTE';
    public const ENCERRADA            = 'ENCERRADA';
    public const SEM_AREA             = 'SEM_AREA';
    public const FORA_DA_FILA         = 'FORA_DA_FILA';
    public const SEM_LIMITE           = 'SEM_LIMITE';
    public const SEM_JUSTIFICATIVA    = 'SEM_JUSTIFICATIVA';
    public const SEM_MOTIVO           = 'SEM_MOTIVO';
    public const TEXTO_LONGO          = 'TEXTO_LONGO';
    public const PENDENTE_EXISTENTE   = 'PENDENTE_EXISTENTE';
    public const NAO_PENDENTE         = 'NAO_PENDENTE';
    public const NAO_E_O_DESIGNADO    = 'NAO_E_O_DESIGNADO';
    public const NAO_PODE_CANCELAR    = 'NAO_PODE_CANCELAR';
    public const FILA_NAO_ESGOTADA    = 'FILA_NAO_ESGOTADA';
    public const DECISAO_INVALIDA     = 'DECISAO_INVALIDA';
    public const SUGESTAO_ENCERRADA   = 'SUGESTAO_ENCERRADA';
    public const NAO_APTO             = 'NAO_APTO';
    public const JA_E_LIDER           = 'LIDER_JA';
    public const CARGA_CHEIA          = 'CARGA_CHEIA';
    public const CARGA_MUDOU          = 'CARGA_MUDOU';
    public const SIMULTANEA           = 'SIMULTANEA';
    public const PASSAGEM_INCOMPLETA  = 'PASSAGEM_INCOMPLETA';
    public const SEM_MOTIVO_DA_TROCA  = 'SEM_MOTIVO_DA_TROCA';
    public const JA_E_O_RESPONSAVEL   = 'JA_E_O_RESPONSAVEL';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     * @param   string  $tipo    O tipo da delegação recusada (Delegacao::TIPOS), para a mensagem que o cita.
     */
    public function __construct(public readonly string $codigo, public readonly string $tipo = Delegacao::CONDUCAO)
    {
        parent::__construct($codigo);
    }
}
