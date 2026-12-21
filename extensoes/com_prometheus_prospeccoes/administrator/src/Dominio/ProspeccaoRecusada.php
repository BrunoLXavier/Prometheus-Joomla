<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * Recusa de um caso de uso da prospecção, com o código que a tela traduz.
 */
final class ProspeccaoRecusada extends \DomainException
{
    public const INEXISTENTE             = 'inexistente';
    public const EMPRESA_INATIVA         = 'empresa_inativa';
    public const SEM_LIDER               = 'sem_lider';
    public const PORTA_VAZIA             = 'porta_vazia';
    public const EM_EDICAO               = 'em_edicao';
    public const TRANSICAO_INVALIDA      = 'transicao_invalida';
    public const TRANSICAO_RECUSADA      = 'transicao_recusada';
    public const JA_ENCERRADA            = 'ja_encerrada';
    public const EXCECAO_SEM_PERMISSAO   = 'excecao_sem_permissao';
    public const RESULTADO_INVALIDO      = 'resultado_invalido';
    public const PESSOA_INVALIDA         = 'pessoa_invalida';
    public const EMPRESA_INVALIDA        = 'empresa_invalida';
    public const PESSOA_INATIVA          = 'pessoa_inativa';
    public const LIDER_INATIVO           = 'lider_inativo';
    public const DATA_FUTURA             = 'data_futura';
    public const REGUA_INVALIDA          = 'regua_invalida';
    public const PONTE_INDISPONIVEL      = 'ponte_indisponivel';
    public const TRANSICAO_NEGADA        = 'transicao_negada';
    public const SO_OBSERVACOES          = 'so_observacoes';
    public const DECISAO_FORA_DA_TRIAGEM = 'decisao_fora_da_triagem';
    public const DECISAO_COM_PENDENCIAS  = 'decisao_com_pendencias';
    public const TAG_INATIVA             = 'tag_inativa';
    public const SO_LIDER_NA_TEMPERATURA = 'so_lider_na_temperatura';
    public const SIMULTANEA              = 'simultanea';
    public const FAIXA_INVERTIDA         = 'faixa_invertida';
    public const FONTE_INVALIDA          = 'fonte_invalida';
    public const PARCEIRO_INVALIDO       = 'parceiro_invalido';
    public const ACEITE_FORA_DA_AVALIACAO = 'aceite_fora_da_avaliacao';
    public const ACEITE_COM_PENDENCIAS   = 'aceite_com_pendencias';
    public const VALOR_NEGATIVO          = 'valor_negativo';
    public const SAIDA_INVALIDA          = 'saida_invalida';
    public const ENCERRAMENTO_COM_PENDENCIAS = 'encerramento_com_pendencias';
    public const CAUSA_INATIVA           = 'causa_inativa';
    public const ACEITA_TRAVADA          = 'aceita_travada';
    public const SO_NA_ACEITA            = 'so_na_aceita';
    public const RECEITA_INVALIDA        = 'receita_invalida';
    public const ITEM_INVALIDO           = 'item_invalido';
    public const ITEM_JA_MARCADO         = 'item_ja_marcado';
    public const ITEM_NAO_MARCADO        = 'item_nao_marcado';
    public const DATA_INVALIDA           = 'data_invalida';
    public const OBSERVACAO_LONGA        = 'observacao_longa';
    public const PASSAGEM_INCOMPLETA     = 'passagem_incompleta';
    public const PARCEIRO_PRINCIPAL      = 'parceiro_principal';
    public const PARCEIRO_VINCULADO      = 'parceiro_vinculado';
    public const VINCULADA_PARCEIRA      = 'vinculada_parceira';
    public const PRINCIPAL_VINCULADA     = 'principal_vinculada';
    public const PRINCIPAL_PARCEIRA      = 'principal_parceira';

    public function __construct(public readonly string $codigo, public readonly string $quem = '')
    {
        parent::__construct($codigo);
    }
}
