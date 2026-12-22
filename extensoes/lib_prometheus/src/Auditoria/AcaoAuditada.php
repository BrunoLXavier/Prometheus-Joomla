<?php

namespace Prometheus\Biblioteca\Auditoria;

/**
 * Ações que entram na trilha de auditoria (RD-05, RF-ACL-003, RF-REG-003), como códigos estáveis gravados no evento.
 */
final class AcaoAuditada
{
    public const CRIACAO                  = 'criacao';
    public const ALTERACAO                = 'alteracao';
    public const INATIVACAO               = 'inativacao';
    public const REATIVACAO               = 'reativacao';
    public const EXCLUSAO_DEFINITIVA      = 'exclusao_definitiva';
    public const ENCERRAMENTO_DE_BLOQUEIO = 'encerramento_de_bloqueio';
    public const MUDANCA_DE_STATUS        = 'mudanca_de_status';
    public const EXCECAO_DE_STATUS        = 'excecao_de_status';
    public const PERMISSAO                = 'permissao';
    public const VIGENCIA                 = 'vigencia';
    public const ANONIMIZACAO             = 'anonimizacao';
    public const ENTRADA_NA_FILA          = 'entrada_na_fila';
    public const SAIDA_DA_FILA            = 'saida_da_fila';
    public const REORDENACAO_DA_FILA      = 'reordenacao_da_fila';
    public const AVISO_POR_EMAIL          = 'aviso_por_email';
    public const TROCA_DO_RESPONSAVEL_PELA_EXECUCAO = 'troca_do_responsavel_pela_execucao';
    public const DELEGACAO_DA_CONDUCAO    = 'delegacao_da_conducao';
    public const EXCECAO_DA_FILA_ESGOTADA = 'excecao_da_fila_esgotada';
    public const MUDANCA_DE_TEMPERATURA   = 'mudanca_de_temperatura';

    /**
     * O recálculo da temperatura que muda só os pontos, sem mudar a temperatura: fica na trilha, mas não no Histórico
     * da ficha (decisão 4B).
     */
    public const RECALCULO_DA_TEMPERATURA = 'recalculo_da_temperatura';

    /**
     * @return  list<string>
     */
    public static function todas(): array
    {
        return array_values((new \ReflectionClass(self::class))->getConstants());
    }
}
