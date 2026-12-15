<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * Recusa do registro da demanda ou do questionário, com o código que a tela traduz.
 */
final class DemandaRecusada extends \DomainException
{
    public const SEM_EMPRESA            = 'sem_empresa';
    public const SEM_PORTA              = 'sem_porta';
    public const SEM_ANTERIOR           = 'sem_anterior';
    public const ANTERIOR_INVALIDA      = 'anterior_invalida';
    public const CONTATO_FUTURO         = 'contato_futuro';
    public const SEM_COLABORADOR        = 'sem_colaborador';
    public const LIDER_INDEVIDO         = 'lider_indevido';
    public const LIDER_INVALIDO         = 'lider_invalido';
    public const SEM_VERSAO_EM_USO      = 'sem_versao_em_uso';
    public const VERSAO_MUDOU           = 'versao_mudou';
    public const FALTA_RESPOSTA         = 'falta_resposta';
    public const OPCAO_INEXISTENTE      = 'opcao_inexistente';
    public const FORA_DA_TRIAGEM        = 'fora_da_triagem';
    public const NAO_E_RASCUNHO         = 'nao_e_rascunho';
    public const JA_HA_RASCUNHO         = 'ja_ha_rascunho';
    public const SEM_PERGUNTAS          = 'sem_perguntas';
    public const ENUNCIADO_VAZIO        = 'enunciado_vazio';
    public const OPCAO_VAZIA            = 'opcao_vazia';
    public const POUCAS_OPCOES          = 'poucas_opcoes';
    public const PONTOS_INVALIDOS       = 'pontos_invalidos';
    public const TEXTO_LONGO            = 'texto_longo';
    public const RESULTADO_DESCONHECIDO = 'resultado_desconhecido';
    public const PAPEL_REPETIDO         = 'papel_repetido';
    public const PAPEL_DESCONHECIDO     = 'papel_desconhecido';
    public const INEXISTENTE            = 'inexistente';

    /**
     * @param   string  $codigo   Uma das constantes.
     * @param   int     $posicao  A pergunta (a partir de 1) de que a recusa fala; 0 se não é de uma pergunta.
     */
    public function __construct(public readonly string $codigo, public readonly int $posicao = 0)
    {
        parent::__construct($codigo);
    }
}
